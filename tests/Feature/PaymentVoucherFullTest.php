<?php

namespace Tests\Feature;

use App\Models\AccountTransaction;
use App\Models\ChartOfAccount;
use App\Models\DabitVoucher;
use App\Models\Purchases;
use App\Models\User;
use App\Repositories\Settings\DabitVoucherRepositories;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Payment Voucher (Debit Voucher) — FULL test suite.
 *
 * Covers every face of a payment voucher:
 *   A. Store / Create (repo) — old-style flow, all 3 guards, numbering, share rule
 *   B. Approve (repo) — posting, purchases paid/due, no double posting
 *   C. Update / Edit (repo) — replace details, approved blocked, guards
 *   D. Validation (HTTP) — storeValidation rules, one by one
 *   E. HTTP flows — store, approve, edit-approved, show
 *   F. checkBillByBill (HTTP) — Due list, non-bill account, fully-paid bill
 *   G. Delete — pending removed cleanly; approved delete is a KNOWN GAP
 *   H. List — index page + DataTables endpoint
 *
 * Run:  php artisan test --filter=PaymentVoucherFullTest
 *        (or: vendor\bin\phpunit.bat --filter=PaymentVoucherFullTest)
 * DB: DatabaseTransactions — every change rolls back, real data is safe.
 *     .env DB MUST be the LOCAL / TEST copy — NEVER run on LIVE.
 *
 * PREREQUISITES (the ported code, delivered 2026-11-23):
 *   - Repository store(): Guard 1 Dr=Cr, Guard 2 cash/bank never negative,
 *     Guard 3 per-bill Due (share-aware, DV/CV/JV/CON skipped as reference),
 *     lockForUpdate numbering, header+details ONLY (no AT, no purchase update),
 *     dd() removed, InvalidArgumentException on guard failure.
 *   - Repository approve(): already-approved guard, AT posting (type 5,
 *     payment_invoice preserved, voucher_date = header date), paid_amount /
 *     due_amount update per bill, dd() removed.
 *   - Repository update(): approved-voucher block + the same 3 guards.
 *   - Controller store()/approve(): try/catch -> redirect back with error flash.
 *   - Service storeValidation(): array rules (account_id, debit, credit,
 *     payment_invoice, cost_center_type, branch_id, project_id) + date rule,
 *     dd() removed.
 *
 * If a test fails, read its message first — most failures point at exactly
 * one missing piece above (the test name says which).
 */
class PaymentVoucherFullTest extends TestCase
{
    use DatabaseTransactions;

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function loginAsFirstUser(): void
    {
        $user = User::orderBy('id')->first();
        $this->assertNotNull($user, 'No User found — at least 1 User is required.');
        $this->actingAs($user);
    }

    /**
     * 3 purchase bills of one supplier — reuse existing ones, else create
     * fixtures (30,000 / 40,000 / 50,000). Rolled back after the test.
     */
    private function pickThreeBills(): array
    {
        $supplierId = Purchases::query()
            ->whereNotNull('invoice_no')
            ->where('grand_total', '>', 0)
            ->whereNotNull('ledger_id')
            ->groupBy('supplier_id')
            ->havingRaw('COUNT(*) >= 3')
            ->orderByRaw('COUNT(*) DESC')
            ->value('supplier_id');

        if ($supplierId) {
            $bills = Purchases::query()
                ->where('supplier_id', $supplierId)
                ->whereNotNull('invoice_no')
                ->where('grand_total', '>', 0)
                ->whereNotNull('ledger_id')
                ->orderBy('date')
                ->limit(3)
                ->get();

            if ($bills->count() === 3) {
                return [(int) $supplierId, $bills];
            }
        }

        $supplierId = (int) \App\Models\Supplier::orderBy('id')->value('id');
        $this->assertGreaterThan(0, $supplierId, 'No Supplier found — at least 1 Supplier is required.');

        $supplierLedgerId = (int) ChartOfAccount::where('parent_id', 16)
            ->where('status', 'Active')
            ->orderBy('id')
            ->value('id');
        $this->assertGreaterThan(0, $supplierLedgerId, 'No Active account under Accounts Payable (parent 16).');

        // Fixture bills MUST use a real PV number (PV + digits) — the repo
        // Guard 3 rejects any other format — and MUST post the purchase AT
        // row (type 1, Cr supplier ledger), otherwise the share guard reads
        // share = 0 and checkBillByBill never sees the bill.
        $pvNos = [];
        foreach ([30000, 40000, 50000] as $total) {
            $pvNo = $this->uniquePvNo();
            $pvNos[] = $pvNo;
            $id = DB::table('purchases')->insertGetId([
                'date' => now()->format('Y-m-d'),
                'supplier_id' => $supplierId,
                'type' => 'Branch',
                'project_id' => 0,
                'branch_id' => 0,
                'invoice_no' => $pvNo,
                'custom_invoice' => $pvNo . '-C',
                'grand_total' => $total,
                'ledger_id' => $supplierLedgerId,
                'payment_type' => 'Cash',
                'paid_amount' => 0,
                'due_amount' => $total,
                'status' => 'Active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->postPurchaseAt(Purchases::findOrFail($id), $supplierLedgerId, $total);
        }

        $bills = Purchases::query()
            ->whereIn('invoice_no', $pvNos)
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $bills);

        return [$supplierId, $bills];
    }

    /** One fresh purchase bill with a known payment_type (Cash/Credit). */
    private function makePurchase(int $supplierId, int $ledgerId, float $total, string $paymentType = 'Cash', bool $postAt = true): Purchases
    {
        $pvNo = $this->uniquePvNo();
        $id = DB::table('purchases')->insertGetId([
            'date' => now()->format('Y-m-d'),
            'supplier_id' => $supplierId,
            'type' => 'Branch',
            'project_id' => 0,
            'branch_id' => 0,
            'invoice_no' => $pvNo,
            'custom_invoice' => $pvNo . '-C',
            'grand_total' => $total,
            'ledger_id' => $ledgerId,
            'payment_type' => $paymentType,
            'paid_amount' => 0,
            'due_amount' => $total,
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $bill = Purchases::findOrFail($id);
        if ($postAt) {
            $this->postPurchaseAt($bill, $ledgerId, $total);
        }

        return $bill;
    }

    /**
     * A unique, real-format purchase bill number (PV + digits).
     * The repo Guard 3 rejects anything that is not /^PV[0-9]+$/.
     * PV9xxxx is far above real numbers (PV00001…PV01507…), so no clash.
     */
    private function uniquePvNo(): string
    {
        do {
            $no = 'PV9' . random_int(10000, 99999);
        } while (Purchases::where('invoice_no', $no)->exists());

        return $no;
    }

    /**
     * Post the purchase AT row a real purchase creates (type 1, Cr supplier
     * ledger). Without it the share guard reads share = 0 and
     * checkBillByBill never sees the bill.
     */
    private function postPurchaseAt(Purchases $bill, int $accountId, float $amount): void
    {
        AccountTransaction::create([
            'invoice' => $bill->invoice_no,
            'table_id' => $bill->id,
            'account_id' => $accountId,
            'type' => 1,
            'credit' => $amount,
            'debit' => null,
            'branch_id' => null,
            'voucher_date' => now()->format('Y-m-d'),
            'created_at' => now()->format('Y-m-d'),
            'supplier_id' => $bill->supplier_id,
            'remark' => 'TEST purchase fixture',
            'created_by' => auth()->id() ?? 1,
        ]);
    }

    /**
     * A bill whose grand_total is split across TWO supplier accounts
     * (like PV00069: one bill, several supplier ledgers).
     * Posts the purchase AT rows (type 1) that the share guard reads.
     */
    private function makeSplitBill(int $supplierId, int $accountA, int $accountB, float $shareA, float $shareB): Purchases
    {
        $bill = $this->makePurchase($supplierId, $accountA, $shareA + $shareB, 'Cash', false);

        foreach ([[$accountA, $shareA], [$accountB, $shareB]] as [$acct, $amt]) {
            AccountTransaction::create([
                'invoice' => $bill->invoice_no,
                'table_id' => $bill->id,
                'account_id' => $acct,
                'type' => 1,
                'credit' => $amt,
                'debit' => null,
                'branch_id' => null,
                'voucher_date' => now()->format('Y-m-d'),
                'created_at' => now()->format('Y-m-d'),
                'supplier_id' => $supplierId,
                'remark' => 'TEST split-bill fixture',
                'created_by' => auth()->id() ?? 1,
            ]);
        }

        return $bill;
    }

    private function bankAccountId(int $excludeId): int
    {
        $bank = ChartOfAccount::where('parent_id', 6)
            ->where('status', 'Active')
            ->where('id', '!=', $excludeId)
            ->first();

        if (! $bank) {
            $bank = ChartOfAccount::where('status', 'Active')
                ->where('id', '!=', $excludeId)
                ->first();
        }

        $this->assertNotNull($bank, 'No Bank/Cash account found.');

        return (int) $bank->id;
    }

    private function secondSupplierLedger(int $excludeId): int
    {
        $acct = ChartOfAccount::where('parent_id', 16)
            ->where('status', 'Active')
            ->where('id', '!=', $excludeId)
            ->orderBy('id')
            ->value('id');

        $this->assertNotNull($acct, 'Need a 2nd supplier ledger under Accounts Payable (parent 16).');

        return (int) $acct;
    }

    /** Bill Due = grand_total − type-5 (Payment Voucher) debits against it. */
    private function billDue(string $invoiceNo): float
    {
        $bill = Purchases::where('invoice_no', $invoiceNo)->firstOrFail();
        $paid = (float) AccountTransaction::where('payment_invoice', $invoiceNo)
            ->where('type', 5)
            ->sum('debit');

        return round((float) $bill->grand_total - $paid, 2);
    }

    /** Cash/bank debit balance = AT debit − AT credit for the account. */
    private function cashBalance(int $accountId): float
    {
        $account = ChartOfAccount::findOrFail($accountId);
        $at = AccountTransaction::where('account_id', $accountId)
            ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as bal')
            ->value('bal');
        // True balance = opening balance + AT net. v1 missed opening_balance,
        // so a small overdraw (balance+1000) was not blocked — the guard counts it.
        $opening = (float) ($account->opening_balance ?? 0);
        if (($account->balance_type ?? 'debit') === 'credit') {
            $opening = -$opening;
        }

        return round($opening + (float) $at, 2);
    }

    /** Fixture cash opening (type 8, rolled back) — gives a bank funds. */
    private function topUpCash(int $accountId, float $amount): void
    {
        AccountTransaction::create([
            'invoice' => 'TEST-CASH-' . uniqid(),
            'table_id' => 0,
            'account_id' => $accountId,
            'type' => 8,
            'debit' => $amount,
            'credit' => null,
            'voucher_date' => now()->format('Y-m-d'),
            'created_at' => now()->format('Y-m-d'),
            'remark' => 'TEST cash top-up (rolled back)',
            'created_by' => auth()->id() ?? 1,
        ]);
    }

    /** Make sure the bank can cover $needed (top up only the shortfall). */
    private function ensureCash(int $accountId, float $needed): void
    {
        $bal = $this->cashBalance($accountId);
        if ($bal < $needed) {
            $this->topUpCash($accountId, $needed - $bal);
        }
    }

    private function makeRequest(array $data): Request
    {
        return Request::create('/__test__', 'POST', $data);
    }

    private function storeVoucher(array $data)
    {
        $repo = new DabitVoucherRepositories(new DabitVoucher);

        return $repo->store($this->makeRequest($data));
    }

    private function approveVoucher(int $id): void
    {
        $repo = new DabitVoucherRepositories(new DabitVoucher);
        $repo->approve($id);
    }

    private function updateVoucher(array $data, int $id)
    {
        $repo = new DabitVoucherRepositories(new DabitVoucher);

        return $repo->update($this->makeRequest($data), $id);
    }

    private function paymentData(int $supplierId, int $supplierLedgerId, int $bankId, array $allocations, string $note): array
    {
        $accountIds = [];
        $debits = [];
        $credits = [];
        $invoices = [];
        $costTypes = [];
        $total = 0;

        foreach ($allocations as $row) {
            $accountIds[] = $supplierLedgerId;
            $debits[] = $row['amount'];
            $credits[] = 0;
            $invoices[] = $row['invoice'];
            $costTypes[] = '';
            $total += $row['amount'];
        }

        $accountIds[] = $bankId;
        $debits[] = 0;
        $credits[] = $total;
        $invoices[] = null;
        $costTypes[] = '';

        return [
            'date' => now()->format('Y-m-d'),
            'note' => $note,
            'supplier_id' => $supplierId,
            'customer_id' => null,
            'employee_id' => null,
            'account_id' => $accountIds,
            'debit' => $debits,
            'credit' => $credits,
            'payment_invoice' => $invoices,
            'cost_center_type' => $costTypes,
            'branch_id' => array_fill(0, count($accountIds), null),
            'project_id' => array_fill(0, count($accountIds), null),
        ];
    }

    /** A valid HTTP payload for POST settings.dabit.voucher.store. */
    private function httpPayload(int $supplierId, int $supplierLedgerId, int $bankId, array $allocations, string $note): array
    {
        $data = $this->paymentData($supplierId, $supplierLedgerId, $bankId, $allocations, $note);
        $data['invoice_no'] = 'DV' . str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT);

        return $data;
    }

    /** Store a voucher and return it (still pending). */
    private function createPendingVoucher(int $supplierId, int $supplierLedgerId, int $bankId, array $allocations, string $note): DabitVoucher
    {
        $total = array_sum(array_column($allocations, 'amount'));
        $this->ensureCash($bankId, $total);

        return $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, $allocations, $note));
    }

    /** Store + approve a voucher and return it. */
    private function createApprovedVoucher(int $supplierId, int $supplierLedgerId, int $bankId, array $allocations, string $note): DabitVoucher
    {
        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, $allocations, $note);
        $this->approveVoucher((int) $voucher->id);

        return $voucher->fresh();
    }

    private function atForVoucher(int $voucherId)
    {
        return AccountTransaction::where('type', 5)->where('table_id', $voucherId)->get();
    }

    // ==================================================================
    // A. STORE / CREATE (repo) — old-style flow + all 3 guards
    // ==================================================================

    /**
     * A1. নতুন ভাউচার save করলে শুধু header + details তৈরি হবে (pending),
     * কোনো account_transactions (AT) row তৈরি হবে না। অর্থাৎ store() শুধু
     * ভাউচার বানায়, ledger-এ কিছু পোস্ট করে না।
     */
    public function test_a1_store_creates_pending_voucher_without_posting(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $bill = $bills[0];
        $due = $this->billDue($bill->invoice_no);
        $this->assertGreaterThan(0, $due);

        $paidBefore = (float) $bill->paid_amount;
        $dueBefore = (float) $bill->due_amount;

        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => $due],
        ], 'TEST-A1-' . uniqid());

        $this->assertNotNull($voucher->id);
        $this->assertMatchesRegularExpression('/^DV\d{5}$/', $voucher->voucher_no);
        $this->assertEquals(0, (int) $voucher->approve, 'New voucher must be pending (approve = 0).');
        $this->assertCount(2, $voucher->details);
        $this->assertEqualsWithDelta($due, (float) $voucher->details()->sum('debit'), 0.01);
        $this->assertEqualsWithDelta($due, (float) $voucher->details()->sum('credit'), 0.01);

        // OLD STYLE: nothing posted yet.
        $this->assertCount(0, $this->atForVoucher((int) $voucher->id), 'Store must NOT post AccountTransaction rows.');
        $bill->refresh();
        $this->assertEqualsWithDelta($paidBefore, (float) $bill->paid_amount, 0.01, 'Store must NOT change paid_amount.');
        $this->assertEqualsWithDelta($dueBefore, (float) $bill->due_amount, 0.01, 'Store must NOT change due_amount.');
    }

    /**
     * A2. একটা ভাউচারে একাধিক বিলের আংশিক payment (multi-bill partial) দিয়ে
     * save করা যায়, তারপর approve করলে প্রতিটা বিলের paid_amount / due_amount
     * ঠিকমতো আপডেট হয়।
     */
    public function test_a2_store_multi_bill_partial_then_approve(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $b1 = (float) $bills[0]->grand_total;
        $b2 = (float) $bills[1]->grand_total;
        $b3 = (float) $bills[2]->grand_total;
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $partial = round($b3 / 2, 2);
        $this->assertGreaterThan(0, $partial);
        $payment = $b1 + $b2 + $partial;

        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bills[0]->invoice_no, 'amount' => $b1],
            ['invoice' => $bills[1]->invoice_no, 'amount' => $b2],
            ['invoice' => $bills[2]->invoice_no, 'amount' => $partial],
        ], 'TEST-A2-' . uniqid());

        $this->assertCount(0, $this->atForVoucher((int) $voucher->id));

        $this->approveVoucher((int) $voucher->id);

        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(4, $at);
        $this->assertEqualsWithDelta($payment, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta($payment, (float) $at->sum('credit'), 0.01);
        $this->assertEqualsCanonicalizing(
            [$bills[0]->invoice_no, $bills[1]->invoice_no, $bills[2]->invoice_no],
            $at->whereNotNull('payment_invoice')->pluck('payment_invoice')->values()->all()
        );

        $this->assertEqualsWithDelta(0, $this->billDue($bills[0]->invoice_no), 0.01);
        $this->assertEqualsWithDelta(0, $this->billDue($bills[1]->invoice_no), 0.01);
        $this->assertEqualsWithDelta($b3 - $partial, $this->billDue($bills[2]->invoice_no), 0.01);
    }

    /**
     * A3. Dr total আর Cr total না মিললে (যেমন Dr ২,০০০ / Cr ১,০০০) ভাউচার
     * save হবে না — InvalidArgumentException throw করবে, DB-তে কিছু যাবে না।
     */
    public function test_a3_store_rejects_unbalanced_voucher(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-A3-' . uniqid();

        $this->expectException(\InvalidArgumentException::class);

        $this->storeVoucher([
            'date' => now()->format('Y-m-d'),
            'note' => $note,
            'supplier_id' => $supplierId,
            'customer_id' => null,
            'employee_id' => null,
            'account_id' => [$supplierLedgerId, $bankId],
            'debit' => [100000, 0],
            'credit' => [0, 90000],
            'payment_invoice' => [null, null],
            'cost_center_type' => ['', ''],
            'branch_id' => [null, null],
            'project_id' => [null, null],
        ]);

        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /**
     * A4. একটা বিলের Due-র চেয়ে বেশি টাকা allocate করলে (যেমন বিলের Due
     * ৫০,০০০, payment ৬০,০০০) ভাউচার save হবে না — error throw করবে।
     */
    public function test_a4_store_rejects_over_allocation_on_single_bill(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-A4-' . uniqid();

        $due = $this->billDue($bills[0]->invoice_no);
        $this->assertGreaterThan(0, $due);

        $this->expectException(\InvalidArgumentException::class);

        $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bills[0]->invoice_no, 'amount' => $due + 1000],
        ], $note));

        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /**
     * A5. Cash account-এর balance-এর চেয়ে বেশি টাকা payment করলে (যেমন Cash-এ
     * ২০,০০০ আছে, ২১,০০০ দিতে চাইলে) ভাউচার save হবে না —
     * 'Insufficient balance' error আসবে।
     */
    public function test_a5_store_rejects_payment_exceeding_cash_balance(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-A5-' . uniqid();

        $balance = $this->cashBalance($bankId);
        $this->assertGreaterThanOrEqual(0, $balance, 'Bank balance is already negative — pick another bank account for this test.');

        $this->expectException(\InvalidArgumentException::class);

        // Advance-style payment (no bill): Dr supplier, Cr cash = balance + 1000.
        // cashBalance() now includes opening_balance, so this is a true overdraw.
        $overdraw = $balance + 1000;
        $this->storeVoucher([
            'date' => now()->format('Y-m-d'),
            'note' => $note,
            'supplier_id' => $supplierId,
            'customer_id' => null,
            'employee_id' => null,
            'account_id' => [$supplierLedgerId, $bankId],
            'debit' => [$overdraw, 0],
            'credit' => [0, $overdraw],
            'payment_invoice' => [null, null],
            'cost_center_type' => ['', ''],
            'branch_id' => [null, null],
            'project_id' => [null, null],
        ]);

        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /**
     * A5b. Cash account id 7-এর balance-এর চেয়ে বেশি payment করলেও ভাউচার
     * save হবে না। A5-এর মতোই, তবে নির্দিষ্টভাবে Cash account (id 7) দিয়ে
     * পরীক্ষা করা হয়।
     */
    public function test_a5b_store_rejects_payment_exceeding_cash_account_balance(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $cashId = 7;
        if (! ChartOfAccount::find($cashId)) {
            $this->markTestSkipped('Cash account id 7 not found.');
        }
        $note = 'TEST-A5B-' . uniqid();

        $balance = $this->cashBalance($cashId);
        $this->assertGreaterThanOrEqual(0, $balance, 'Cash balance is already negative.');
        $overdraw = $balance + 1000;

        $this->expectException(\InvalidArgumentException::class);

        $this->storeVoucher([
            'date' => now()->format('Y-m-d'),
            'note' => $note,
            'supplier_id' => $supplierId,
            'customer_id' => null,
            'employee_id' => null,
            'account_id' => [$supplierLedgerId, $cashId],
            'debit' => [$overdraw, 0],
            'credit' => [0, $overdraw],
            'payment_invoice' => [null, null],
            'cost_center_type' => ['', ''],
            'branch_id' => [null, null],
            'project_id' => [null, null],
        ]);

        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /**
     * A6. Cash account-এর balance-এর ভেতরে payment করলে (যেমন Cash-এ ২০,০০০
     * আছে, ১৫,০০০ দিলে) ভাউচার ঠিকমতো save হবে — কোনো error আসবে না।
     */
    public function test_a6_store_allows_payment_within_cash_balance(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $amount = 1000;
        $this->ensureCash($bankId, $amount);

        $voucher = $this->storeVoucher([
            'date' => now()->format('Y-m-d'),
            'note' => 'TEST-A6-' . uniqid(),
            'supplier_id' => $supplierId,
            'customer_id' => null,
            'employee_id' => null,
            'account_id' => [$supplierLedgerId, $bankId],
            'debit' => [$amount, 0],
            'credit' => [0, $amount],
            'payment_invoice' => [null, null],
            'cost_center_type' => ['', ''],
            'branch_id' => [null, null],
            'project_id' => [null, null],
        ]);

        $this->assertNotNull($voucher->id);
        $this->assertEquals(0, (int) $voucher->approve);
    }

    /**
     * A7. এমন একটা বিল নম্বর (যেমন PV99999) দিলে যা Purchases-এ নেই, ভাউচার
     * save হবে না — 'Bill not found' error আসবে।
     */
    public function test_a7_store_rejects_unknown_pv_bill(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-A7-' . uniqid();

        $this->ensureCash($bankId, 1000);

        $this->expectException(\InvalidArgumentException::class);

        $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => 'PV99999', 'amount' => 1000],
        ], $note));

        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /**
     * A8. payment_invoice-এ DV / CV / JV / CON দিয়ে শুরু হওয়া নম্বর (যেমন
     * DV00123) দিলে সেটা বিল হিসেবে ধরা হয় না, reference হিসেবে skip করা হয় —
     * ভাউচার ঠিকমতো save হবে।
     */
    public function test_a8_store_allows_dv_reference_payment_invoice(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $amount = 1000;
        $this->ensureCash($bankId, $amount);

        $voucher = $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => 'DV00001', 'amount' => $amount],
        ], 'TEST-A8-' . uniqid()));

        $this->assertNotNull($voucher->id);
        $this->assertEquals('DV00001', $voucher->details()->whereNotNull('payment_invoice')->value('payment_invoice'));
    }

    /**
     * A9. পরপর ভাউচার বানালে voucher_no ক্রমান্বয়ে বাড়বে (যেমন DV00001,
     * DV00002) এবং কোনো দুইটা ভাউচারের নম্বর এক হবে না — duplicate নম্বর
     * তৈরি হবে না।
     */
    public function test_a9_voucher_numbers_are_sequential(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $this->ensureCash($bankId, 2000);

        $v1 = $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], 'TEST-A9-1-' . uniqid()));
        $v2 = $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], 'TEST-A9-2-' . uniqid()));

        $n1 = (int) substr($v1->voucher_no, 2);
        $n2 = (int) substr($v2->voucher_no, 2);
        $this->assertMatchesRegularExpression('/^DV\d{5}$/', $v1->voucher_no);
        $this->assertMatchesRegularExpression('/^DV\d{5}$/', $v2->voucher_no);
        // Numbers are unique and increasing. They are NOT always +1: the number
        // comes from max(id)+1, but rolled-back inserts consume auto-increment
        // ids, so gaps are normal. Duplicates are the real bug — not gaps.
        $this->assertGreaterThan($n1, $n2, 'Voucher numbers must increase.');
        $this->assertNotEquals($v1->voucher_no, $v2->voucher_no);
        $this->assertEquals(1, DabitVoucher::where('voucher_no', $v1->voucher_no)->count(), 'Voucher number must be unique.');
        $this->assertEquals(1, DabitVoucher::where('voucher_no', $v2->voucher_no)->count(), 'Voucher number must be unique.');
    }

    /**
     * A10. একটা বিল একাধিক supplier account-এ ভাগ করা থাকলে (split bill),
     * কোনো একটা account-এর share-এর চেয়ে বেশি payment করলে ভাউচার save হবে
     * না। যেমন PV00069-এর Alam Trading (account 166) share ৮৬,৭০০ হলে,
     * ৯০,০০০ দেওয়া যাবে না।
     */
    public function test_a10_store_share_guard_blocks_over_share_payment(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $accountA = (int) $bills[0]->ledger_id;
        $accountB = $this->secondSupplierLedger($accountA);
        $bankId = $this->bankAccountId($accountA);

        $bill = $this->makeSplitBill($supplierId, $accountA, $accountB, 60000, 40000);
        $this->ensureCash($bankId, 70000);
        $note = 'TEST-A10-' . uniqid();

        $this->expectException(\InvalidArgumentException::class);

        // 70,000 via account A — A's share is only 60,000.
        $this->storeVoucher($this->paymentData($supplierId, $accountA, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 70000],
        ], $note));

        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /**
     * A11. Split bill-এর কোনো একটা account-এর share-এর ঠিক সমান টাকা payment
     * করলে ভাউচার save হবে — share-এর সমান হলে আটকাবে না, শুধু বেশি হলে
     * আটকাবে।
     */
    public function test_a11_store_share_guard_allows_exact_share_payment(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $accountA = (int) $bills[0]->ledger_id;
        $accountB = $this->secondSupplierLedger($accountA);
        $bankId = $this->bankAccountId($accountA);

        $bill = $this->makeSplitBill($supplierId, $accountA, $accountB, 60000, 40000);
        $this->ensureCash($bankId, 60000);

        $voucher = $this->storeVoucher($this->paymentData($supplierId, $accountA, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 60000],
        ], 'TEST-A11-' . uniqid()));

        $this->assertNotNull($voucher->id);
        $this->approveVoucher((int) $voucher->id);
        $this->assertEqualsWithDelta(40000, $this->billDue($bill->invoice_no), 0.01, 'Only B\'s share (40,000) should remain Due.');
    }

    /**
     * A12. একটা বিলের একবার আংশিক payment করার পর, দ্বিতীয়বার payment করলে
     * সেটা বাকি Due-র বেশি হতে পারবে না। যেমন বিল ৮০,০০০, প্রথমে ৩০,০০০
     * দিলে, দ্বিতীয়বার ৬০,০০০ দেওয়া যাবে না (বাকি Due ৫০,০০০)।
     */
    public function test_a12_second_payment_cannot_exceed_remaining_due(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $bill = $bills[2];
        $total = (float) $bill->grand_total;
        $firstPay = round($total / 2, 2);
        $this->assertGreaterThan(0, $firstPay);
        $this->ensureCash($bankId, $total);

        $v1 = $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => $firstPay],
        ], 'TEST-A12-1-' . uniqid()));
        $this->approveVoucher((int) $v1->id);
        $remaining = $this->billDue($bill->invoice_no);
        $this->assertEqualsWithDelta($total - $firstPay, $remaining, 0.01);

        $note2 = 'TEST-A12-OVER-' . uniqid();
        try {
            $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
                ['invoice' => $bill->invoice_no, 'amount' => $remaining + 1000],
            ], $note2));
            $this->fail('Paying more than the remaining Due must be rejected.');
        } catch (\InvalidArgumentException $e) {
            $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note2]);
        }

        $v3 = $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => $remaining],
        ], 'TEST-A12-EXACT-' . uniqid()));
        $this->approveVoucher((int) $v3->id);
        $this->assertEqualsWithDelta(0, $this->billDue($bill->invoice_no), 0.01);
    }

    // ==================================================================
    // B. APPROVE (repo)
    // ==================================================================

    /**
     * B1. ভাউচার approve করলে AT row তৈরি হবে (Dr / Cr সমান), বিলের
     * paid_amount বাড়বে, due_amount শূন্য হবে, আর payment_type 'Paid' হবে।
     * অর্থাৎ পুরো payment হলে বিলের status Paid হয়।
     */
    public function test_b1_approve_posts_and_updates_purchases_and_sets_payment_type_paid(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $bill = $this->makePurchase($supplierId, $supplierLedgerId, 50000, 'Cash');
        $this->assertEquals('Cash', $bill->payment_type);
        $this->ensureCash($bankId, 50000);

        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-B1-' . uniqid());
        $this->assertCount(0, $this->atForVoucher((int) $voucher->id));

        $this->approveVoucher((int) $voucher->id);

        $voucher->refresh();
        $this->assertEquals(1, (int) $voucher->approve);
        $this->assertNotNull($voucher->approved_by);

        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEqualsWithDelta(50000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(50000, (float) $at->sum('credit'), 0.01);
        $this->assertEquals($bill->invoice_no, $at->whereNotNull('payment_invoice')->value('payment_invoice'));
        $this->assertEquals($voucher->date, $at->first()->voucher_date, 'AT voucher_date must be the header date.');

        $bill->refresh();
        $this->assertEqualsWithDelta(50000, (float) $bill->paid_amount, 0.01);
        $this->assertEqualsWithDelta(0, (float) $bill->due_amount, 0.01);
        $this->assertEquals('Paid', $bill->payment_type, 'Full payment must set payment_type to Paid (status: Due → Paid).');
    }

    /**
     * B2. একই ভাউচার দুইবার approve করলে দ্বিতীয়বার কিছু পোস্ট হবে না — নতুন
     * AT row তৈরি হবে না, paid_amount বাড়বে না। 'already been approved'
     * error throw করবে।
     */
    public function test_b2_approve_twice_does_not_double_post(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $bill = $bills[0];
        $due = $this->billDue($bill->invoice_no);
        $this->assertGreaterThan(0, $due);

        $voucher = $this->createApprovedVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => $due],
        ], 'TEST-B2-' . uniqid());

        $atCount = $this->atForVoucher((int) $voucher->id)->count();
        $bill->refresh();
        $paid = (float) $bill->paid_amount;

        try {
            $this->approveVoucher((int) $voucher->id);
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('already been approved', strtolower($e->getMessage()));
        }

        $this->assertCount($atCount, $this->atForVoucher((int) $voucher->id), 'Second approve must not add AT rows.');
        $bill->refresh();
        $this->assertEqualsWithDelta($paid, (float) $bill->paid_amount, 0.01, 'Second approve must not change paid_amount.');
    }

    /**
     * B3. আংশিক payment-এর ভাউচার approve করলে বিলের paid_amount যত দেওয়া
     * হয়েছে তত হবে, due_amount হবে বাকি টাকা, আর payment_type 'Partial' হবে।
     */
    public function test_b3_approve_partial_payment_sets_correct_due(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $bill = $this->makePurchase($supplierId, $supplierLedgerId, 80000, 'Credit');
        $this->ensureCash($bankId, 30000);

        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 30000],
        ], 'TEST-B3-' . uniqid());
        $this->approveVoucher((int) $voucher->id);

        $bill->refresh();
        $this->assertEqualsWithDelta(30000, (float) $bill->paid_amount, 0.01);
        $this->assertEqualsWithDelta(50000, (float) $bill->due_amount, 0.01);
        $this->assertEquals('Partial', $bill->payment_type, 'Partial payment must set payment_type to Partial (status: Due → Partial).');
    }

    /**
     * B4. Approve করলে AT row-এর voucher_date হবে ভাউচারের header-এর date
     * (যেদিনের ভাউচার), আজকের date না।
     */
    public function test_b4_approve_uses_header_date_on_transactions(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $this->ensureCash($bankId, 1000);

        $data = $this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], 'TEST-B4-' . uniqid());
        $data['date'] = '2024-11-13';
        $voucher = $this->storeVoucher($data);
        $this->approveVoucher((int) $voucher->id);

        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertGreaterThan(0, $at->count());
        foreach ($at as $row) {
            $this->assertEquals('2024-11-13', substr((string) $row->voucher_date, 0, 10));
        }
    }

    // ==================================================================
    // C. UPDATE / EDIT (repo)
    //    NOTE: the payloads below send branch_id[] / project_id[] as ARRAYS,
    //    exactly like the edit form does. If an update test fails with
    //    "Array to string conversion" / "Incorrect integer value", the header
    //    assignment `$dabitvoucher->branch_id = $request->branch_id ?? 0`
    //    is receiving the DETAILS array — update() must not assign the
    //    request array to the single header column.
    // ==================================================================

    /**
     * C1. Pending (approve হয়নি) ভাউচার edit করলে পুরনো details মুছে নতুন
     * details বসবে — header আর details দুটোই আপডেট হবে।
     */
    public function test_c1_update_pending_voucher_replaces_details(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $this->ensureCash($bankId, 1500);

        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], 'TEST-C1-' . uniqid());
        $this->assertCount(2, $voucher->details);

        $updated = $this->updateVoucher([
            'date' => now()->format('Y-m-d'),
            'note' => 'TEST-C1-UPDATED-' . uniqid(),
            'supplier_id' => $supplierId,
            'customer_id' => null,
            'employee_id' => null,
            'account_id' => [$supplierLedgerId, $supplierLedgerId, $bankId],
            'debit' => [1000, 500, 0],
            'credit' => [0, 0, 1500],
            'payment_invoice' => [null, null, null],
            'cost_center_type' => ['', '', ''],
            'branch_id' => [null, null, null],
            'project_id' => [null, null, null],
        ], (int) $voucher->id);

        $updated->refresh();
        $this->assertCount(3, $updated->details, 'Update must replace details with the submitted rows (new row included).');
        $this->assertEqualsWithDelta(1500, (float) $updated->details()->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(1500, (float) $updated->details()->sum('credit'), 0.01);
        $this->assertEquals(0, (int) $updated->approve, 'Update must not auto-approve.');
        $this->assertCount(0, $this->atForVoucher((int) $voucher->id), 'Update must not post AT rows.');
    }

    /**
     * C2. Approved ভাউচার edit করতে গেলে error throw করবে — 'already approved,
     * cannot be edited'। Approved ভাউচারের details বদলানো যাবে না (business
     * policy)।
     */
    public function test_c2_update_approved_voucher_is_blocked(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $voucher = $this->createApprovedVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], 'TEST-C2-' . uniqid());
        $detailCount = $voucher->details()->count();
        $atCount = $this->atForVoucher((int) $voucher->id)->count();

        $this->expectException(\InvalidArgumentException::class);

        $this->updateVoucher([
            'date' => now()->format('Y-m-d'),
            'note' => 'TEST-C2-EDIT-' . uniqid(),
            'account_id' => [$supplierLedgerId, $bankId],
            'debit' => [2000, 0],
            'credit' => [0, 2000],
            'payment_invoice' => [null, null],
            'cost_center_type' => ['', ''],
            'branch_id' => [null, null],
            'project_id' => [null, null],
        ], (int) $voucher->id);

        $this->assertCount($detailCount, $voucher->fresh()->details, 'Approved voucher details must not change.');
        $this->assertCount($atCount, $this->atForVoucher((int) $voucher->id), 'Approved voucher AT rows must not change.');
    }

    /**
     * C3. Pending ভাউচার edit করার সময় নতুন details-এ Dr total আর Cr total
     * না মিললে (যেমন Dr ২,০০০ / Cr ১,৫০০) update হবে না — error throw করবে,
     * পুরনো details ঠিক থাকবে।
     */
    public function test_c3_update_rejects_unbalanced(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], 'TEST-C3-' . uniqid());
        $before = $voucher->details()->orderBy('id')->get()->map(function ($d) {
            return [$d->account_id, (float) $d->debit, (float) $d->credit, $d->payment_invoice];
        })->all();

        try {
            $this->updateVoucher([
                'date' => now()->format('Y-m-d'),
                'note' => 'TEST-C3-' . uniqid(),
                'account_id' => [$supplierLedgerId, $bankId],
                'debit' => [2000, 0],
                'credit' => [0, 1500],
                'payment_invoice' => [null, null],
                'cost_center_type' => ['', ''],
                'branch_id' => [null, null],
                'project_id' => [null, null],
            ], (int) $voucher->id);
            $this->fail('Unbalanced update must be rejected.');
        } catch (\InvalidArgumentException $e) {
            // Expected — update() has no Dr=Cr guard yet, so this fails until it is added.
        }

        $after = $voucher->fresh()->details()->orderBy('id')->get()->map(function ($d) {
            return [$d->account_id, (float) $d->debit, (float) $d->credit, $d->payment_invoice];
        })->all();
        $this->assertEquals($before, $after, 'Rejected update must leave details untouched.');
    }

    /**
     * C4. Pending ভাউচার edit করার সময় কোনো বিলের Due-র চেয়ে বেশি টাকা
     * allocate করলে update হবে না — error throw করবে।
     */
    public function test_c4_update_rejects_over_allocation(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $bill = $bills[0];
        $due = $this->billDue($bill->invoice_no);
        $this->assertGreaterThan(0, $due);

        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => $due],
        ], 'TEST-C4-' . uniqid());

        $this->expectException(\InvalidArgumentException::class);

        $this->updateVoucher([
            'date' => now()->format('Y-m-d'),
            'note' => 'TEST-C4-' . uniqid(),
            'account_id' => [$supplierLedgerId, $bankId],
            'debit' => [$due + 5000, 0],
            'credit' => [0, $due + 5000],
            'payment_invoice' => [$bill->invoice_no, null],
            'cost_center_type' => ['', ''],
            'branch_id' => [null, null],
            'project_id' => [null, null],
        ], (int) $voucher->id);
    }

    /**
     * C5. Pending ভাউচার edit করে শুধু date আর note বদলালে সেটা ঠিকমতো save
     * হবে — header-এর date / note আপডেট হবে।
     */
    public function test_c5_update_changes_date_and_note(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], 'TEST-C5-' . uniqid());

        $updated = $this->updateVoucher([
            'date' => '2024-11-13',
            'note' => 'TEST-C5-NEWNOTE-' . uniqid(),
            'account_id' => [$supplierLedgerId, $bankId],
            'debit' => [1000, 0],
            'credit' => [0, 1000],
            'payment_invoice' => [null, null],
            'cost_center_type' => ['', ''],
            'branch_id' => [null, null],
            'project_id' => [null, null],
        ], (int) $voucher->id);

        $updated->refresh();
        $this->assertEquals('2024-11-13', substr((string) $updated->date, 0, 10));
        $this->assertStringStartsWith('TEST-C5-NEWNOTE-', (string) $updated->note);
        $this->assertEquals(0, (int) $updated->approve);
    }

    /**
     * C6. Edit করার সময় নতুন একটা row যোগ করলে (আগে ছিল ২টা, এখন ৩টা) সেটাও
     * save হবে — নতুন row-টা details-এ তৈরি হবে।
     */
    public function test_c6_update_saves_new_row_added_in_edit(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $bill = $bills[1];
        $due = $this->billDue($bill->invoice_no);
        $this->assertGreaterThan(0, $due);
        $this->ensureCash($bankId, $due);

        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], 'TEST-C6-' . uniqid());
        $this->assertCount(2, $voucher->details);

        $updated = $this->updateVoucher([
            'date' => now()->format('Y-m-d'),
            'note' => 'TEST-C6-' . uniqid(),
            'account_id' => [$supplierLedgerId, $supplierLedgerId, $bankId],
            'debit' => [1000, $due, 0],
            'credit' => [0, 0, 1000 + $due],
            'payment_invoice' => [null, $bill->invoice_no, null],
            'cost_center_type' => ['', '', ''],
            'branch_id' => [null, null, null],
            'project_id' => [null, null, null],
        ], (int) $voucher->id);

        $updated->refresh();
        $this->assertCount(3, $updated->details);
        $this->assertEquals($bill->invoice_no, $updated->details()->where('payment_invoice', $bill->invoice_no)->value('payment_invoice'));
        $this->assertEqualsWithDelta(1000 + $due, (float) $updated->details()->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(1000 + $due, (float) $updated->details()->sum('credit'), 0.01);
    }

    // ==================================================================
    // D. VALIDATION (HTTP) — storeValidation rules, one by one
    // ==================================================================

    private function postStore(array $payload)
    {
        return $this->post(route('settings.dabit.voucher.store'), $payload);
    }

    private function baseHttpData(int $supplierId, int $supplierLedgerId, int $bankId, array $allocations, string $note): array
    {
        return $this->httpPayload($supplierId, $supplierLedgerId, $bankId, $allocations, $note);
    }

    /**
     * D1. ভাউচার save করার form-এ invoice_no (ভাউচার নম্বর) খালি রাখলে
     * validation error আসবে — ভাউচার save হবে না।
     */
    public function test_d1_store_requires_invoice_no(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-D1-' . uniqid();

        $payload = $this->baseHttpData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], $note);
        unset($payload['invoice_no']);

        $response = $this->postStore($payload);
        $response->assertSessionHasErrors('invoice_no');
        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /**
     * D2. Date খালি রাখলে বা ভুল date দিলে (যেমন 2026-13-45) validation error
     * আসবে — ভাউচার save হবে না।
     */
    public function test_d2_store_requires_valid_date(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $note1 = 'TEST-D2A-' . uniqid();
        $payload = $this->baseHttpData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], $note1);
        $payload['date'] = '';
        $this->postStore($payload)->assertSessionHasErrors('date');
        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note1]);

        $note2 = 'TEST-D2B-' . uniqid();
        $payload = $this->baseHttpData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], $note2);
        $payload['date'] = '2026-13-45';
        $this->postStore($payload)->assertSessionHasErrors('date');
        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note2]);
    }

    /**
     * D3. কোনো account row ছাড়া (account_id খালি) ভাউচার save করতে গেলে
     * validation error আসবে — অন্তত একটা row লাগবে।
     */
    public function test_d3_store_requires_at_least_one_row(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-D3-' . uniqid();

        $payload = $this->baseHttpData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], $note);
        $payload['account_id'] = [];
        $payload['debit'] = [];
        $payload['credit'] = [];
        $payload['payment_invoice'] = [];

        $this->postStore($payload)->assertSessionHasErrors('account_id');
        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /**
     * D4. এমন একটা account_id দিলে যা chart_of_accounts-এ নেই (যেমন 999999)
     * validation error আসবে — ভাউচার save হবে না।
     */
    public function test_d4_store_rejects_unknown_account(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-D4-' . uniqid();

        $payload = $this->baseHttpData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], $note);
        $payload['account_id'][0] = 999999;

        $this->postStore($payload)->assertSessionHasErrors('account_id.0');
        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /**
     * D5. Debit বা Credit-এ negative টাকা (যেমন -৫০০) দিলে validation error
     * আসবে — negative amount দিয়ে ভাউচার save হবে না।
     */
    public function test_d5_store_rejects_negative_amount(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-D5-' . uniqid();

        $payload = $this->baseHttpData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], $note);
        $payload['debit'] = [-500, 0];
        $payload['credit'] = [0, -500];

        $this->postStore($payload)->assertSessionHasErrors('debit.0');
        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /**
     * D6. Debit-এ সংখ্যার বদলে লেখা (যেমন 'abc') দিলে validation error আসবে —
     * ভাউচার save হবে না।
     */
    public function test_d6_store_rejects_non_numeric_debit(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-D6-' . uniqid();

        $payload = $this->baseHttpData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], $note);
        $payload['debit'] = ['abc', 0];
        $payload['credit'] = [0, 1000];

        $this->postStore($payload)->assertSessionHasErrors('debit.0');
        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /**
     * D7. Browser থেকে (HTTP) Dr / Cr না মিলিয়ে ভাউচার save করতে গেলে ৫০০
     * error-এর বদলে form-এ ফিরে যাবে আর error message দেখাবে। অর্থাৎ
     * controller try / catch দিয়ে error ধরে redirect করে।
     */
    public function test_d7_http_unbalanced_voucher_redirects_with_error(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-D7-' . uniqid();

        $payload = $this->baseHttpData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], $note);
        $payload['debit'] = [2000, 0];
        $payload['credit'] = [0, 1000];

        $response = $this->postStore($payload);
        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    // ==================================================================
    // E. HTTP FLOWS — store, approve, edit-approved, show
    // ==================================================================

    /**
     * E1. Browser থেকে (HTTP) ঠিকমতো ভাউচার save করলে index page-এ redirect
     * হবে আর success message দেখাবে।
     */
    public function test_e1_http_store_happy_path(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $bill = $bills[0];
        $due = $this->billDue($bill->invoice_no);
        $this->assertGreaterThan(0, $due);
        $this->ensureCash($bankId, $due);
        $note = 'TEST-E1-' . uniqid();

        $response = $this->postStore($this->baseHttpData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => $due],
        ], $note));

        $response->assertRedirect(route('settings.dabit.voucher.index'));
        $response->assertSessionHas('success');
        $voucher = DabitVoucher::where('note', $note)->firstOrFail();
        $this->assertEquals(0, (int) $voucher->approve);
        $this->assertCount(0, $this->atForVoucher((int) $voucher->id));
    }

    /**
     * E2. Browser থেকে (HTTP) ভাউচার approve করলে approve হবে, AT row তৈরি
     * হবে, আর index page-এ redirect হবে।
     */
    public function test_e2_http_approve_approves_and_posts(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $bill = $bills[0];
        $due = $this->billDue($bill->invoice_no);
        $this->assertGreaterThan(0, $due);

        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => $due],
        ], 'TEST-E2-' . uniqid());

        $response = $this->get(route('settings.dabit.voucher.approve', $voucher->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $voucher->refresh();
        $this->assertEquals(1, (int) $voucher->approve);
        $this->assertGreaterThan(0, $this->atForVoucher((int) $voucher->id)->count());
        $this->assertEqualsWithDelta(0, $this->billDue($bill->invoice_no), 0.01);
    }

    /**
     * E3. Browser থেকে (HTTP) একই ভাউচার দুইবার approve করলে দ্বিতীয়বার
     * ৫০০-র বদলে redirect + error দেখাবে, আর নতুন AT row তৈরি হবে না।
     */
    public function test_e3_http_approve_twice_does_not_double_post(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $bill = $bills[0];
        $due = $this->billDue($bill->invoice_no);
        $this->assertGreaterThan(0, $due);

        $voucher = $this->createApprovedVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => $due],
        ], 'TEST-E3-' . uniqid());
        $atCount = $this->atForVoucher((int) $voucher->id)->count();

        $response = $this->get(route('settings.dabit.voucher.approve', $voucher->id));
        $response->assertRedirect();
        $this->assertCount($atCount, $this->atForVoucher((int) $voucher->id), 'Second HTTP approve must not add AT rows.');
    }

    /**
     * E5. Browser থেকে (HTTP) ভাউচারের show / invoice page খুললে সেটা
     * ঠিকমতো load হবে আর ভাউচার নম্বর দেখাবে।
     */
    public function test_e5_http_show_displays_voucher(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $voucher = $this->createApprovedVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], 'TEST-E5-' . uniqid());

        $response = $this->get(route('settings.dabit.voucher.show', $voucher->id));
        $response->assertOk();
        $response->assertSee($voucher->voucher_no);
    }

    // ==================================================================
    // F. checkBillByBill (HTTP)
    // ==================================================================

    /**
     * F1. কোনো supplier account-এর জন্য checkBillByBill কল করলে যেসব বিলের
     * টাকা বাকি (Due) আছে সেগুলো ফেরত আসবে, প্রতিটার Due amount-সহ।
     */
    public function test_f1_check_bill_by_bill_returns_unpaid_bills_with_due(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;

        $account = ChartOfAccount::findOrFail($supplierLedgerId);
        if (! $account->bill_by_bill) {
            $this->markTestSkipped('Ledger ' . $supplierLedgerId . ' is not bill_by_bill=1 — use a bill_by_bill supplier ledger for this test.');
        }

        $bill = $bills[0];
        $due = $this->billDue($bill->invoice_no);
        $this->assertGreaterThan(0, $due);

        $response = $this->get(route('settings.dabit.voucher.checkBillByBill', ['account_id' => $supplierLedgerId]));
        $response->assertOk();
        $json = $response->json();
        $this->assertTrue((bool) $json['bill_by_bill']);
        $found = collect($json['payment_invoices'])->firstWhere('invoice', $bill->invoice_no);
        $this->assertNotNull($found, 'Unpaid bill must be listed.');
        $this->assertEqualsWithDelta($due, (float) $found['amount'], 0.01);
    }

    /**
     * F2. এমন একটা account-এর জন্য checkBillByBill কল করলে যা bill-wise নয়
     * (যেমন Cash account), সেটা false ফেরত দেবে — বিলের তালিকা আসবে না।
     */
    public function test_f2_check_bill_by_bill_false_for_non_bill_account(): void
    {
        $this->loginAsFirstUser();
        $accountId = ChartOfAccount::where('status', 'Active')
            ->where(function ($q) {
                $q->where('bill_by_bill', 0)->orWhereNull('bill_by_bill');
            })
            ->orderBy('id')
            ->value('id');
        $this->assertNotNull($accountId, 'No non-bill_by_bill account found.');

        $response = $this->get(route('settings.dabit.voucher.checkBillByBill', ['account_id' => $accountId]));
        $response->assertOk();
        $json = $response->json();
        $this->assertFalse((bool) $json['bill_by_bill']);
        $this->assertEmpty($json['payment_invoices']);
    }

    /**
     * F3. যেসব বিল পুরোপুরি paid হয়ে গেছে, checkBillByBill-এর তালিকায়
     * সেগুলো আসবে না — শুধু Due থাকা বিলগুলোই আসবে।
     */
    public function test_f3_check_bill_by_bill_excludes_fully_paid_bill(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;

        $account = ChartOfAccount::findOrFail($supplierLedgerId);
        if (! $account->bill_by_bill) {
            $this->markTestSkipped('Ledger ' . $supplierLedgerId . ' is not bill_by_bill=1.');
        }

        $bill = $bills[0];
        $due = $this->billDue($bill->invoice_no);
        $this->assertGreaterThan(0, $due);

        $this->createApprovedVoucher($supplierId, $supplierLedgerId, $this->bankAccountId($supplierLedgerId), [
            ['invoice' => $bill->invoice_no, 'amount' => $due],
        ], 'TEST-F3-' . uniqid());
        $this->assertEqualsWithDelta(0, $this->billDue($bill->invoice_no), 0.01);

        $response = $this->get(route('settings.dabit.voucher.checkBillByBill', ['account_id' => $supplierLedgerId]));
        $response->assertOk();
        $json = $response->json();
        $found = collect($json['payment_invoices'])->firstWhere('invoice', $bill->invoice_no);
        $this->assertNull($found, 'A fully-paid bill must not be listed.');
    }

    // ==================================================================
    // G. DELETE
    // ==================================================================

    /**
     * G1. Pending (approve হয়নি) ভাউচার delete করলে header, details — সব
     * মুছে যাবে, আর কোনো AT row থাকবে না (কারণ pending ভাউচারের AT তৈরি
     * হয়নি)।
     */
    public function test_g1_destroy_pending_voucher_removes_it_cleanly(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $voucher = $this->createPendingVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => null, 'amount' => 1000],
        ], 'TEST-G1-' . uniqid());
        $id = (int) $voucher->id;

        $response = $this->get(route('settings.dabit.voucher.destroy', $id));
        $response->assertOk();

        $this->assertDatabaseMissing('dabit_vouchers', ['id' => $id]);
        $this->assertDatabaseMissing('dabit_voucher_details', ['dabit_voucher_id' => $id]);
        $this->assertCount(0, $this->atForVoucher($id));
    }

    /**
     * G2. Approved ভাউচার delete করতে গেলে error আসবে — delete হবে না।
     * Approved ভাউচার কখনো delete করা যায় না (business policy), তাই header,
     * details, AT আর বিলের paid / due সব ঠিক থাকবে।
     */
    public function test_g2_destroy_approved_voucher_is_blocked__known_gap(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $bill = $bills[0];
        $due = $this->billDue($bill->invoice_no);
        $this->assertGreaterThan(0, $due);

        $voucher = $this->createApprovedVoucher($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => $due],
        ], 'TEST-G2-' . uniqid());
        $id = (int) $voucher->id;

        $this->get(route('settings.dabit.voucher.destroy', $id));

        $this->assertNotNull(DabitVoucher::find($id), 'Approved voucher must NOT be deletable.');
        $this->assertGreaterThan(0, $this->atForVoucher($id)->count(), 'Approved voucher AT rows must stay.');
        $bill->refresh();
        $this->assertEqualsWithDelta($due, (float) $bill->paid_amount, 0.01, 'Bill paid_amount must stay — the payment still exists.');
    }

    // ==================================================================
    // H. LIST
    // ==================================================================

    /**
     * H1. ভাউচারের list / index page আর DataTable (AJAX) ঠিকমতো load হবে —
     * ২০০ status আসবে।
     */
    public function test_h1_index_and_datatable_load(): void
    {
        $this->loginAsFirstUser();

        $this->get(route('settings.dabit.voucher.index'))->assertOk();

        $response = $this->get(route('settings.dabit.voucher.dataProcessingDabitVoucher', [
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'order' => [['column' => 0, 'dir' => 'desc']],
            'search' => ['value' => ''],
        ]));
        $response->assertOk();
        $data = $response->json();
        $this->assertIsArray($data, 'DataTables endpoint must return JSON.');
        $this->assertArrayHasKey('data', $data);
    }

    /**
     * H2. নতুন ভাউচার বানানোর create page ঠিকমতো load হবে — ২০০ status
     * আসবে।
     */
    public function test_h2_create_page_loads(): void
    {
        $this->loginAsFirstUser();

        $response = $this->get(route('settings.dabit.voucher.create'));
        $response->assertOk();
        $response->assertSee('Payment Voucher');
    }
}
