<?php
// ============================================================================
// CreditVoucherFullTest.php — Credit Voucher-এর সব scenario-র test
// ============================================================================
// চালানোর আগে:
//   1. Migration চালাও: 2026_11_25_000002_add_paid_amount_payment_status_to_sales.php
//      (sales table-এ paid_amount + payment_status column লাগবে।)
//   2. File-টা tests/Feature/ folder-এ রাখো।
//   3. Laragon terminal-এ চালাও:
//        vendor\bin\phpunit.bat --filter CreditVoucherFullTest
//   (DatabaseTransactions ব্যবহার করা হয়েছে — test-এর data rollback হবে,
//    আসল data-র কিছু হবে না।)
//
// প্রতিটা test function-এর উপরে বাংলায় লেখা আছে কোন scenario check করছে,
// উদাহরণসহ (bill নম্বর, টাকার অংক, কী হওয়া উচিত)।
// ============================================================================

namespace Tests\Feature;

use App\Http\Controllers\Backend\Settings\CreditVoucherController;
use App\Models\AccountTransaction;
use App\Models\ChartOfAccount;
use App\Models\CreditVoucher;
use App\Models\CreditVoucherDetails;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Repositories\Settings\CreditVoucherRepositories;
use App\Services\Settings\CreditVoucherService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CreditVoucherFullTest extends TestCase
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
     * একই customer-এর 3টা sale bill — আসল bill থাকলে সেগুলো reuse করবে,
     * না থাকলে fixture বানাবে (30,000 / 40,000 / 50,000)।
     * Test শেষে rollback হবে।
     */
    private function pickThreeSales(): array
    {
        $customerId = Sale::query()
            ->whereNotNull('invoice_no')
            ->where('grand_total', '>', 0)
            ->whereNotNull('ledger_id')
            ->groupBy('customer_id')
            ->havingRaw('COUNT(*) >= 3')
            ->orderByRaw('COUNT(*) DESC')
            ->value('customer_id');

        if ($customerId) {
            $bills = Sale::query()
                ->where('customer_id', $customerId)
                ->whereNotNull('invoice_no')
                ->where('grand_total', '>', 0)
                ->whereNotNull('ledger_id')
                ->orderBy('date')
                ->limit(3)
                ->get();

            if ($bills->count() === 3) {
                foreach ($bills as $bill) {
                    $this->ensureSaleAt($bill);
                }

                return [(int) $customerId, $bills];
            }
        }

        $customerId = (int) Customer::orderBy('id')->value('id');
        $this->assertGreaterThan(0, $customerId, 'No Customer found — at least 1 Customer is required.');

        $customerLedgerId = $this->customerLedgerId();

        // Fixture bill-এর নম্বর অবশ্যই আসল SV format-এ হতে হবে (SV + সংখ্যা) —
        // repo Guard 3 অন্য format reject করে — আর sale AT row (type 'sale')
        // post করতে হবে, নাহলে share guard share = 0 পড়বে।
        $svNos = [];
        foreach ([30000, 40000, 50000] as $total) {
            $svNo = $this->uniqueSvNo();
            $svNos[] = $svNo;
            $id = DB::table('sales')->insertGetId([
                'date' => now()->format('Y-m-d'),
                'customer_id' => $customerId,
                'ledger_id' => $customerLedgerId,
                'invoice_no' => $svNo,
                'grand_total' => $total,
                'payment_type' => 'Due',
                'paid_amount' => 0,
                'payment_status' => 'Due',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->postSaleAt(Sale::findOrFail($id), $customerLedgerId, $total);
        }

        $bills = Sale::query()
            ->whereIn('invoice_no', $svNos)
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $bills);

        return [$customerId, $bills];
    }

    /** একটা নতুন sale bill বানায় (known amount) + sale AT row post করে। */
    private function makeSale(int $customerId, int $ledgerId, float $total, string $paymentType = 'Due', bool $postAt = true): Sale
    {
        $svNo = $this->uniqueSvNo();
        $id = DB::table('sales')->insertGetId([
            'date' => now()->format('Y-m-d'),
            'customer_id' => $customerId,
            'ledger_id' => $ledgerId,
            'invoice_no' => $svNo,
            'grand_total' => $total,
            'payment_type' => $paymentType,
            'paid_amount' => 0,
            'payment_status' => 'Due',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $bill = Sale::findOrFail($id);
        if ($postAt) {
            $this->postSaleAt($bill, $ledgerId, $total);
        }

        return $bill;
    }

    /**
     * Unique, আসল format-এর sale bill নম্বর (SV + সংখ্যা)।
     * SV9xxxx আসল নম্বরের (SV00001…SV00135…) চেয়ে অনেক উপরে, তাই clash হবে না।
     */
    private function uniqueSvNo(): string
    {
        do {
            $no = 'SV9' . random_int(10000, 99999);
        } while (Sale::where('invoice_no', $no)->exists());

        return $no;
    }

    /**
     * আসল sale যেই AT row তৈরি করে (type 'sale', Dr customer ledger)।
     * এটা না থাকলে share guard share = 0 পড়বে, আর Guard 3 সব payment reject করবে।
     */
    private function postSaleAt(Sale $bill, int $accountId, float $amount): void
    {
        AccountTransaction::create([
            'invoice' => $bill->invoice_no,
            'table_id' => $bill->id,
            'account_id' => $accountId,
            'type' => 'sale',
            'debit' => $amount,
            'credit' => null,
            'branch_id' => null,
            'voucher_date' => now()->format('Y-m-d'),
            'created_at' => now()->format('Y-m-d'),
            'customer_id' => $bill->customer_id,
            'remark' => 'TEST sale fixture',
            'created_by' => auth()->id() ?? 1,
        ]);
    }

    /** Reuse করা sale-এর sale AT row না থাকলে post করে দেয় (থাকলে কিছু করে না)। */
    private function ensureSaleAt(Sale $bill): void
    {
        $exists = AccountTransaction::where('invoice', $bill->invoice_no)
            ->where('account_id', $bill->ledger_id)
            ->where('type', 'sale')
            ->exists();

        if (! $exists) {
            $this->postSaleAt($bill, (int) $bill->ledger_id, (float) $bill->grand_total);
        }
    }

    /** Customer ledger — Accounts Receivable (parent 5)-এর একটা Active account। */
    private function customerLedgerId(): int
    {
        $id = (int) ChartOfAccount::where('parent_id', 5)
            ->where('status', 'Active')
            ->orderBy('id')
            ->value('id');

        $this->assertGreaterThan(0, $id, 'No Active account under Accounts Receivable (parent 5).');

        return $id;
    }

    /** দ্বিতীয় customer ledger (multi-customer test-এর জন্য)। */
    private function secondCustomerLedger(int $excludeId): int
    {
        $id = (int) ChartOfAccount::where('parent_id', 5)
            ->where('status', 'Active')
            ->where('id', '!=', $excludeId)
            ->orderBy('id')
            ->value('id');

        $this->assertGreaterThan(0, $id, 'Need a 2nd customer ledger under Accounts Receivable (parent 5).');

        return $id;
    }

    /** Supplier ledger — Accounts Payable (parent 16)-এর একটা Active account। */
    private function supplierLedgerId(): int
    {
        $id = (int) ChartOfAccount::where('parent_id', 16)
            ->where('status', 'Active')
            ->orderBy('id')
            ->value('id');

        $this->assertGreaterThan(0, $id, 'No Active account under Accounts Payable (parent 16).');

        return $id;
    }

    /** Cash/Bank account — CASH AND CASH EQUIVALENTS (parent 6)-এর একটা Active account। */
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

    /**
     * নাম + parent দিয়ে account খোঁজে; না পেলে fixture account বানায়
     * (test শেষে rollback হবে)। Hardcode id ব্যবহার করা হয়নি।
     * NOTE: chart_of_accounts-এ unique_identifier NOT NULL + UNIQUE,
     * তাই নতুন account-এ random 10-char value বসাতে হয় (যেমন 'VTDSEXLHMO')।
     * আর accountable_type / accountable_id-ও NOT NULL, তাই '' / 0 বসানো হয়।
     */
    private function accountByNameOrCreate(string $name, int $parentId, string $balanceType = 'debit'): int
    {
        $id = (int) ChartOfAccount::where('account_name', $name)
            ->where('parent_id', $parentId)
            ->where('status', 'Active')
            ->value('id');

        if ($id > 0) {
            return $id;
        }

        do {
            $code = 'CA9' . random_int(10000, 99999);
        } while (ChartOfAccount::where('accountCode', $code)->exists());

        // unique_identifier: random 10-char (A-Z + 0-9), DB-তে unique হতে হবে।
        do {
            $uniqueId = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 10);
        } while (ChartOfAccount::where('unique_identifier', $uniqueId)->exists());

        $id = DB::table('chart_of_accounts')->insertGetId([
            'accountCode' => $code,
            'account_code' => $code,
            'account_name' => $name,
            'parent_id' => $parentId,
            'branch_id' => 0,
            'status' => 'Active',
            'opening_balance' => 0,
            'balance_type' => $balanceType,
            'bill_by_bill' => 0,
            'accountable_type' => '',
            'accountable_id' => 0,
            'unique_identifier' => $uniqueId,
            'created_by' => auth()->id() ?? 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) $id;
    }

    /** Bill Due = grand_total − মোট receipt (AT type 6, 8 credit − type 8 debit)। */
    private function billDue(string $invoiceNo): float
    {
        $bill = Sale::where('invoice_no', $invoiceNo)->firstOrFail();
        $receivedCr = (float) AccountTransaction::where('payment_invoice', $invoiceNo)
            ->whereIn('type', [6, 8])
            ->sum('credit');
        $receivedDr = (float) AccountTransaction::where('payment_invoice', $invoiceNo)
            ->where('type', 8)
            ->sum('debit');

        return round((float) $bill->grand_total - ($receivedCr - $receivedDr), 2);
    }

    /** Cash/bank balance = opening balance + AT debit − AT credit। */
    private function cashBalance(int $accountId): float
    {
        $account = ChartOfAccount::findOrFail($accountId);
        $at = AccountTransaction::where('account_id', $accountId)
            ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as bal')
            ->value('bal');
        $opening = (float) ($account->opening_balance ?? 0);
        if (($account->balance_type ?? 'debit') === 'credit') {
            $opening = -$opening;
        }

        return round($opening + (float) $at, 2);
    }

    /** Fixture cash (type 8, rolled back) — bank-এ টাকা দেয়। */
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

    /** Bank-এ $needed টাকা আছে কিনা দেখে, কম থাকলে শুধু ঘাটতি top-up করে। */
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
        $repo = new CreditVoucherRepositories(new CreditVoucher);

        return $repo->store($this->makeRequest($data));
    }

    private function approveVoucher(int $id): void
    {
        $repo = new CreditVoucherRepositories(new CreditVoucher);
        $repo->approve($id);
    }

    /**
     * CV request payload বানায় — প্রতিটা row = একটা voucher line।
     * row: ['account' => id, 'debit' => x, 'credit' => y, 'invoice' => ?string,
     *       'cost' => ?string ('branch'/'project'/''), 'branch' => ?int, 'project' => ?int]
     */
    private function receiptData(array $rows, string $note, ?int $customerId = null, ?int $supplierId = null, ?int $employeeId = null): array
    {
        $accountIds = [];
        $debits = [];
        $credits = [];
        $invoices = [];
        $costTypes = [];
        $branchIds = [];
        $projectIds = [];

        foreach ($rows as $row) {
            $accountIds[] = $row['account'];
            $debits[] = $row['debit'] ?? 0;
            $credits[] = $row['credit'] ?? 0;
            $invoices[] = $row['invoice'] ?? null;
            $costTypes[] = $row['cost'] ?? '';
            $branchIds[] = $row['branch'] ?? null;
            $projectIds[] = $row['project'] ?? null;
        }

        return [
            'date' => now()->format('Y-m-d'),
            'note' => $note,
            'supplier_id' => $supplierId,
            'customer_id' => $customerId,
            'employee_id' => $employeeId,
            'account_id' => $accountIds,
            'debit' => $debits,
            'credit' => $credits,
            'payment_invoice' => $invoices,
            'cost_center_type' => $costTypes,
            'branch_id' => $branchIds,
            'project_id' => $projectIds,
        ];
    }

    /**
     * Standard bill receipt payload: প্রতিটা bill-এর জন্য Cr customer ledger,
     * আর শেষে একটাই Dr bank (মোট টাকা)।
     * allocations: [['invoice' => SV নম্বর, 'amount' => টাকা], ...]
     */
    private function billReceiptData(int $customerLedgerId, int $bankId, array $allocations, string $note, ?int $customerId = null): array
    {
        $rows = [];
        $total = 0;
        foreach ($allocations as $row) {
            $rows[] = ['account' => $customerLedgerId, 'debit' => 0, 'credit' => $row['amount'], 'invoice' => $row['invoice']];
            $total += $row['amount'];
        }
        $rows[] = ['account' => $bankId, 'debit' => $total, 'credit' => 0, 'invoice' => null];

        return $this->receiptData($rows, $note, $customerId);
    }

    /** Voucher store করে return করে (এখনও pending)। */
    private function createPendingVoucher(array $data): CreditVoucher
    {
        return $this->storeVoucher($data);
    }

    /** Store + approve করে return করে। */
    private function createApprovedVoucher(array $data): CreditVoucher
    {
        $voucher = $this->storeVoucher($data);
        $this->approveVoucher((int) $voucher->id);

        return $voucher->fresh();
    }

    private function atForVoucher(int $voucherId)
    {
        return AccountTransaction::where('type', 6)->where('table_id', $voucherId)->get();
    }

    /**
     * show() ডেকে invoice-এর view data return করে (billInfo / billTotal /
     * paidNow / dueAfterTotal)। HTTP route-এর বদলে controller সরাসরি ডাকা
     * হয়েছে যাতে bill-এর status / Due After সংখ্যা হিসেবে check করা যায়।
     * (loginAsFirstUser() আগে ডাকতে হবে — show() Auth::user() ব্যবহার করে।)
     */
    private function invoiceData(int $voucherId): array
    {
        $controller = app(CreditVoucherController::class);
        $view = $controller->show($voucherId);

        return $view->getData();
    }

    // ==================================================================
    // A. STORE / CREATE (repo) — old-style flow + 3 guards
    //    store() শুধু ভাউচার বানায় (pending)। AT post করে না,
    //    sales-এর paid_amount / payment_status বদলায় না।
    // ==================================================================

    /**
     * A1. নতুন ভাউচার save করলে শুধু header + details তৈরি হবে (pending),
     * কোনো account_transactions (AT) row তৈরি হবে না, আর sale-এর
     * paid_amount / payment_status-ও বদলাবে না।
     * উদাহরণ: SV-র 50,000 টাকার bill-এর receipt store করলে ভাউচার pending
     * থাকবে, AT-তে কিছু যাবে না, sale এখনও Due থাকবে।
     *
     * কীভাবে কাজ করে:
     * test store() ডাকে (50,000 টাকার receipt) — তারপর check করে ভাউচার
     * pending হয়েছে কিনা, AT-তে row গেছে কিনা, sale বদলেছে কিনা।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ গিয়ে SV bill-এর 50,000 টাকার receipt
     *    বানিয়ে Save করো।
     * 2. ভাউচার list-এ দেখো — status Pending দেখাবে।
     * 3. Ledger-এ গিয়ে দেখো — এই ভাউচারের কোনো AT row আসেনি।
     * 4. Sale list-এ দেখো — bill এখনও Due, paid_amount 0।
     *
     * Entry কেমন হবে:
     * store-এর পর কোনো entry হয় না। শুধু ভাউচার (header + details) save হয়।
     */
    public function test_a1_store_creates_pending_voucher_without_posting(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $this->assertEqualsWithDelta(50000, $this->billDue($bill->invoice_no), 0.01);

        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-A1-' . uniqid(), $customerId));

        $this->assertNotNull($voucher->id);
        $this->assertEquals(0, (int) $voucher->approve, 'Store-এর পর ভাউচার pending থাকবে।');
        $this->assertCount(0, $this->atForVoucher((int) $voucher->id), 'Store AT post করবে না।');

        $bill->refresh();
        $this->assertEqualsWithDelta(0, (float) $bill->paid_amount, 0.01, 'Store sale-এর paid_amount বদলাবে না।');
        $this->assertEquals('Due', $bill->payment_status, 'Store sale-এর payment_status বদলাবে না।');
    }

    /**
     * A2. এক voucher-এ ৩টা bill-এর টাকা নেওয়া (২টা পুরো + ১টা আংশিক)।
     * উদাহরণ: SV1 30,000 + SV2 40,000 পুরো, SV3 50,000-এর মধ্যে 25,000।
     * Approve-এর পর SV1 আর SV2 Paid হবে, SV3 Partial হবে (Due 25,000)।
     *
     * কীভাবে কাজ করে:
     * test ৩টা bill-এর receipt এক voucher-এ store করে, approve করে —
     * তারপর check করে AT-তে ৪টা row গেছে কিনা (৩টা Cr + ১টা Dr) আর
     * প্রতিটা sale-এর status ঠিক আছে কিনা।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ ৩টা bill যোগ করো — SV1 30,000,
     *    SV2 40,000, SV3 25,000 (SV3-র মোট 50,000, আংশিক নিচ্ছো)।
     * 2. Save করো, তারপর Approve করো।
     * 3. Ledger-এ দেখো — ৪টা AT row (৩টা Cr customer + ১টা Dr Bank 95,000)।
     * 4. Sale list-এ দেখো — SV1 Paid, SV2 Paid, SV3 Partial (Due 25,000)।
     *
     * Entry কেমন হবে:
     * Dr Bank 95,000 / Cr Customer 30,000 (SV1) / Cr Customer 40,000 (SV2)
     * / Cr Customer 25,000 (SV3)।
     * Sale: SV1 Paid, SV2 Paid, SV3 Partial (paid 25,000, Due 25,000)।
     */
    public function test_a2_store_multi_bill_partial_then_approve(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $b1 = $this->billDue($bills[0]->invoice_no);
        $b2 = $this->billDue($bills[1]->invoice_no);
        $b3 = $this->billDue($bills[2]->invoice_no);
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $partial = round($b3 / 2, 2);
        $this->assertGreaterThan(0, $partial);
        $receipt = $b1 + $b2 + $partial;

        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bills[0]->invoice_no, 'amount' => $b1],
            ['invoice' => $bills[1]->invoice_no, 'amount' => $b2],
            ['invoice' => $bills[2]->invoice_no, 'amount' => $partial],
        ], 'TEST-A2-' . uniqid(), $customerId));

        $this->assertCount(0, $this->atForVoucher((int) $voucher->id));

        $this->approveVoucher((int) $voucher->id);

        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(4, $at, '৩টা Cr + ১টা Dr = ৪টা AT row।');
        $this->assertEqualsWithDelta($receipt, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta($receipt, (float) $at->sum('credit'), 0.01);
        $this->assertEqualsCanonicalizing(
            [$bills[0]->invoice_no, $bills[1]->invoice_no, $bills[2]->invoice_no],
            $at->whereNotNull('payment_invoice')->pluck('payment_invoice')->values()->all()
        );

        $bills[0]->refresh();
        $bills[1]->refresh();
        $bills[2]->refresh();
        $this->assertEquals('Paid', $bills[0]->payment_status);
        $this->assertEquals('Paid', $bills[1]->payment_status);
        $this->assertEquals('Partial', $bills[2]->payment_status);
        $this->assertEqualsWithDelta($b3 - $partial, $this->billDue($bills[2]->invoice_no), 0.01);
    }

    /**
     * A3. Guard 1 — Dr total আর Cr total না মিললে ভাউচার save হবে না।
     * উদাহরণ: Dr 100,000 / Cr 90,000 দিলে 'Debit and Credit amount must be
     * equal' error throw করবে, DB-তে কিছু যাবে না।
     *
     * কীভাবে কাজ করে:
     * test Dr 100,000 আর Cr 90,000 দিয়ে store() ডাকে — error throw করে
     * কিনা আর ভাউচার save হয়নি কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ Dr 100,000 আর Cr 90,000 দিয়ে Save করো।
     * 2. Error message আসবে — "Debit and Credit amount must be equal"।
     * 3. ভাউচার list-এ দেখো — নতুন ভাউচার আসেনি।
     *
     * Entry কেমন হবে:
     * কোনো entry হবে না — ভাউচার save-ই হবে না।
     */
    public function test_a3_store_rejects_unbalanced_voucher(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $note = 'TEST-A3-' . uniqid();

        $this->expectException(\InvalidArgumentException::class);

        $this->storeVoucher([
            'date' => now()->format('Y-m-d'),
            'note' => $note,
            'supplier_id' => null,
            'customer_id' => $customerId,
            'employee_id' => null,
            'account_id' => [$customerLedgerId, $bankId],
            'debit' => [0, 100000],
            'credit' => [90000, 0],
            'payment_invoice' => [null, null],
            'cost_center_type' => ['', ''],
            'branch_id' => [null, null],
            'project_id' => [null, null],
        ]);

        $this->assertDatabaseMissing('credit_vouchers', ['note' => $note]);
    }

    /**
     * A4. Guard 3 — একটা bill-এর Due-র চেয়ে বেশি টাকা allocate করলে ভাউচার
     * save হবে না।
     * উদাহরণ: bill-এর Due 50,000, payment 51,000 দিলে error throw করবে।
     *
     * কীভাবে কাজ করে:
     * test bill-এর Due বের করে (50,000), তার চেয়ে 1,000 বেশি (51,000)
     * allocate করে store() ডাকে — error throw করে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. একটা bill-এর Due দেখো (যেমন SV-র Due 50,000)।
     * 2. Credit Voucher create page-এ ওই bill-এ 51,000 allocate করে Save করো।
     * 3. Error আসবে — "Bill SV... Due is 50,000, but allocation requested
     *    is 51,000"।
     * 4. ভাউচার list-এ দেখো — নতুন ভাউচার আসেনি।
     *
     * Entry কেমন হবে:
     * কোনো entry হবে না — ভাউচার save-ই হবে না।
     */
    public function test_a4_store_rejects_over_allocation_on_single_bill(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $note = 'TEST-A4-' . uniqid();

        $due = $this->billDue($bills[0]->invoice_no);
        $this->assertGreaterThan(0, $due);

        $this->expectException(\InvalidArgumentException::class);

        $this->storeVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bills[0]->invoice_no, 'amount' => $due + 1000],
        ], $note, $customerId));

        $this->assertDatabaseMissing('credit_vouchers', ['note' => $note]);
    }

    /**
     * A5. Guard 2 — Cash/Bank account-এর balance-এর চেয়ে বেশি Cr করলে
     * ভাউচার save হবে না।
     * উদাহরণ: Cash-এ 20,000 আছে, 21,000 Cr করতে চাইলে 'Insufficient balance'
     * error আসবে। (Dr side-এর কোনো limit নেই — টাকা আসা unlimited।)
     *
     * কীভাবে কাজ করে:
     * test bank-এর balance বের করে (যেমন 20,000), তার চেয়ে 1,000 বেশি
     * (21,000) Bank Cr করে store() ডাকে — error throw করে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Bank/Cash account-এর balance দেখো (যেমন Cash-এ 20,000 আছে)।
     * 2. Credit Voucher create page-এ Bank Cr 21,000 দিয়ে Save করো।
     * 3. Error আসবে — "Insufficient balance in [Bank]. Available: 20,000,
     *    required: 21,000"।
     * 4. ভাউচার list-এ দেখো — নতুন ভাউচার আসেনি।
     *
     * Entry কেমন হবে:
     * কোনো entry হবে না — ভাউচার save-ই হবে না।
     */
    public function test_a5_store_rejects_credit_exceeding_cash_balance(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $note = 'TEST-A5-' . uniqid();

        $balance = $this->cashBalance($bankId);
        $this->assertGreaterThanOrEqual(0, $balance, 'Bank balance is already negative — pick another bank account for this test.');

        $this->expectException(\InvalidArgumentException::class);

        // Bank Cr = balance + 1000 (overdraw), Dr customer ledger একই টাকা।
        $overdraw = $balance + 1000;
        $this->storeVoucher($this->receiptData([
            ['account' => $customerLedgerId, 'debit' => $overdraw, 'credit' => 0, 'invoice' => null],
            ['account' => $bankId, 'debit' => 0, 'credit' => $overdraw, 'invoice' => null],
        ], $note, $customerId));

        $this->assertDatabaseMissing('credit_vouchers', ['note' => $note]);
    }

    /**
     * A6. সাধারণ receipt ঠিকমতো save হবে (happy path)।
     * উদাহরণ: SV-র 10,000 টাকার bill-এর receipt — Dr Bank 10,000 /
     * Cr Customer 10,000 — ভাউচার pending হিসেবে save হবে, কোনো error না।
     *
     * কীভাবে কাজ করে:
     * test 10,000 টাকার bill-এর receipt store() দিয়ে save করে — ভাউচার
     * তৈরি হয়েছে কিনা আর pending আছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV bill 10,000 দিয়ে Save করো।
     * 2. ভাউচার list-এ দেখো — নতুন ভাউচার Pending হিসেবে আছে।
     * 3. কোনো error আসবে না।
     *
     * Entry কেমন হবে:
     * store-এর পর কোনো AT entry হয় না। শুধু ভাউচার save হয় (pending)।
     * Approve করলে entry হবে: Dr Bank 10,000 / Cr Customer 10,000 (SV)।
     */
    public function test_a6_store_allows_normal_receipt(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 10000, 'Due');

        $voucher = $this->storeVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 10000],
        ], 'TEST-A6-' . uniqid(), $customerId));

        $this->assertNotNull($voucher->id);
        $this->assertEquals(0, (int) $voucher->approve);
    }

    /**
     * A7. Guard 3 — এমন একটা bill নম্বর দিলে যা Sales-এ নেই, ভাউচার save
     * হবে না।
     * উদাহরণ: SV99999 (যা Sales-এ নেই) দিলে 'Bill not found' error আসবে।
     *
     * কীভাবে কাজ করে:
     * test Sales-এ নেই এমন একটা SV নম্বর (যেমন SV99999) দিয়ে store() ডাকে —
     * 'Bill not found' error আসে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ payment_invoice-এ SV99999 লিখো
     *    (যা Sales-এ নেই)।
     * 2. Save করো — error আসবে "Bill not found: SV99999"।
     * 3. ভাউচার list-এ দেখো — নতুন ভাউচার আসেনি।
     *
     * Entry কেমন হবে:
     * কোনো entry হবে না — ভাউচার save-ই হবে না।
     */
    public function test_a7_store_rejects_unknown_sv_bill(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $note = 'TEST-A7-' . uniqid();

        $unknownSv = $this->uniqueSvNo(); // নিশ্চিতভাবে Sales-এ নেই।

        $this->expectException(\InvalidArgumentException::class);

        $this->storeVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $unknownSv, 'amount' => 1000],
        ], $note, $customerId));

        $this->assertDatabaseMissing('credit_vouchers', ['note' => $note]);
    }

    /**
     * A8. Parent-voucher reference (DV/CV/JV/CON) payment_invoice হিসেবে
     * দিলে ভাউচার save হবে — এটা bill না, তাই Guard 3 skip করবে।
     * উদাহরণ: payment_invoice = 'DV00001' দিলে কোনো bill check হবে না।
     *
     * কীভাবে কাজ করে:
     * test payment_invoice-এ 'DV00001' দিয়ে store() ডাকে — Guard 3 এটা
     * skip করে (bill না, parent-voucher ref), ভাউচার save হয় কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ payment_invoice-এ DV00001 লিখো।
     * 2. Save করো — ভাউচার save হবে, কোনো bill error আসবে না।
     * 3. ভাউচার list-এ দেখো — নতুন ভাউচার Pending হিসেবে আছে।
     *
     * Entry কেমন হবে:
     * store-এর পর কোনো AT entry হয় না। Approve করলে entry হবে:
     * Dr Bank 5,000 / Cr Customer 5,000 (payment_invoice = DV00001)।
     * কোনো sale-এর status বদলাবে না (এটা bill না)।
     */
    public function test_a8_store_allows_parent_voucher_reference(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $voucher = $this->storeVoucher($this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 5000, 'invoice' => 'DV00001'],
            ['account' => $bankId, 'debit' => 5000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-A8-' . uniqid(), $customerId));

        $this->assertNotNull($voucher->id);
        $this->assertEquals(0, (int) $voucher->approve);
    }

    /**
     * A9. ভাউচার নম্বর unique হবে আর বাড়তে থাকবে (sequential)।
     * উদাহরণ: পরপর ২টা ভাউচার বানালে নম্বর হবে CV01157 আর CV01158 —
     * দ্বিতীয়টা প্রথমটার চেয়ে বড় হবে, আর দুটো আলাদা হবে।
     * NOTE: নম্বর ঠিক +1 হবে — এটা guarantee করা যায় না। কারণ নম্বর
     * বানানো হয় latest id + 1 দিয়ে, কিন্তু আসল id আসে auto-increment
     * থেকে। আগের test-এ rollback হওয়া ভাউচারের জন্য auto-increment
     * এগিয়ে গেলে নম্বর jump করতে পারে (যেমন 1157-এর পর 1164)।
     * তাই test শুধু check করে: নম্বর আলাদা + দ্বিতীয়টা বড়।
     *
     * কীভাবে কাজ করে:
     * test পরপর ২টা ভাউচার store() দিয়ে বানায় — নম্বর আলাদা কিনা আর
     * দ্বিতীয়টা প্রথমটার চেয়ে বড় কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ ২টা ভাউচার একের পর এক Save করো।
     * 2. ভাউচার list-এ দেখো — নম্বর আলাদা (যেমন CV01157, CV01158)।
     * 3. দ্বিতীয়টার নম্বর প্রথমটার চেয়ে বড় হবে।
     *
     * Entry কেমন হবে:
     * নম্বর ছাড়া আর কিছু না — ২টা ভাউচার save হয় (pending)।
     */
    public function test_a9_voucher_numbers_are_sequential(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 5000, 'Due');

        $v1 = $this->storeVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 2000],
        ], 'TEST-A9-1-' . uniqid(), $customerId));

        $v2 = $this->storeVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 2000],
        ], 'TEST-A9-2-' . uniqid(), $customerId));

        $this->assertNotEquals($v1->voucher_no, $v2->voucher_no, 'দুটো ভাউচারের নম্বর আলাদা হবে।');
        $this->assertGreaterThan(
            (int) substr((string) $v1->voucher_no, 2),
            (int) substr((string) $v2->voucher_no, 2),
            'দ্বিতীয় ভাউচারের নম্বর প্রথমটার চেয়ে বড় হবে।'
        );
    }

    /**
     * A10. Guard 3 — SV ছাড়া অন্য bill নম্বর (যেমন PV...) দিলে ভাউচার
     * save হবে না।
     * উদাহরণ: payment_invoice = 'PV00001' দিলে 'Please enter a valid bill
     * number (SV...)' error আসবে।
     *
     * কীভাবে কাজ করে:
     * test payment_invoice-এ 'PV00001' দিয়ে store() ডাকে — 'valid bill
     * number' error আসে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ payment_invoice-এ PV00001 লিখো।
     * 2. Save করো — error আসবে "Please enter a valid bill number (SV...)"।
     * 3. ভাউচার list-এ দেখো — নতুন ভাউচার আসেনি।
     *
     * Entry কেমন হবে:
     * কোনো entry হবে না — ভাউচার save-ই হবে না।
     */
    public function test_a10_store_rejects_non_sv_bill_number(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $note = 'TEST-A10-' . uniqid();

        $this->expectException(\InvalidArgumentException::class);

        $this->storeVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => 'PV00001', 'amount' => 1000],
        ], $note, $customerId));

        $this->assertDatabaseMissing('credit_vouchers', ['note' => $note]);
    }

    /**
     * A11. Advance receipt — bill ছাড়া অগ্রিম টাকা নেওয়া যাবে।
     * উদাহরণ: customer অগ্রিম 25,000 টাকা দিলো, কোনো bill নেই —
     * Dr Bank 25,000 / Cr Customer 25,000 (payment_invoice খালি)।
     * Approve-এর পর AT post হবে, কিন্তু কোনো sale-এর status বদলাবে না।
     *
     * কীভাবে কাজ করে:
     * test bill ছাড়া 25,000 টাকার receipt store + approve করে — AT-তে
     * ২টা row গেছে কিনা আর কোনো sale বদলায়নি কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ payment_invoice খালি রেখে
     *    Cr Customer 25,000 / Dr Bank 25,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ২টা AT row (Dr Bank 25,000 / Cr Customer 25,000)।
     * 4. Sale list-এ দেখো — কোনো bill-এর status বদলায়নি।
     *
     * Entry কেমন হবে:
     * Dr Bank 25,000 / Cr Customer 25,000 (payment_invoice খালি)।
     * Sale: কোনো change না।
     */
    public function test_a11_store_allows_advance_receipt_without_bill(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $saleBefore = $this->makeSale($customerId, $customerLedgerId, 40000, 'Due');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 25000, 'invoice' => null],
            ['account' => $bankId, 'debit' => 25000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-A11-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEqualsWithDelta(25000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(25000, (float) $at->sum('credit'), 0.01);

        // Advance receipt কোনো bill-এর সাথে যুক্ত না, তাই sale অপরিবর্তিত থাকবে।
        $saleBefore->refresh();
        $this->assertEqualsWithDelta(0, (float) $saleBefore->paid_amount, 0.01);
        $this->assertEquals('Due', $saleBefore->payment_status);
    }

    /**
     * A12. এক voucher-এ দুই customer-এর টাকা নেওয়া যাবে।
     * উদাহরণ: Customer A-র SV 60,000 + Customer B-র SV 40,000 —
     * Dr Bank 100,000 / Cr Customer A 60,000 / Cr Customer B 40,000।
     * Approve-এর পর দুটো bill-ই Paid হবে।
     *
     * কীভাবে কাজ করে:
     * test ২ customer-এর ২ bill এক voucher-এ store + approve করে — AT-তে
     * ৩টা row গেছে কিনা আর দুটো sale-ই Paid হয়েছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ Customer A-র SV 60,000 আর
     *    Customer B-র SV 40,000 যোগ করো।
     * 2. Save করো, তারপর Approve করো।
     * 3. Ledger-এ দেখো — ৩টা AT row (২টা Cr + ১টা Dr Bank 100,000)।
     * 4. Sale list-এ দেখো — দুটো bill-ই Paid।
     *
     * Entry কেমন হবে:
     * Dr Bank 100,000 / Cr Customer A 60,000 (SV-A) / Cr Customer B 40,000 (SV-B)।
     * Sale: দুটোই Paid (paid_amount 60,000 আর 40,000)।
     */
    public function test_a12_store_allows_multi_customer_single_voucher(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $ledgerA = (int) $bills[0]->ledger_id;
        $ledgerB = $this->secondCustomerLedger($ledgerA);
        $bankId = $this->bankAccountId($ledgerA);

        $customerB = (int) Customer::where('id', '!=', $customerId)->orderBy('id')->value('id');
        $this->assertGreaterThan(0, $customerB, 'Need a 2nd Customer.');

        $billA = $this->makeSale($customerId, $ledgerA, 60000, 'Due');
        $billB = $this->makeSale($customerB, $ledgerB, 40000, 'Due');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $ledgerA, 'debit' => 0, 'credit' => 60000, 'invoice' => $billA->invoice_no],
            ['account' => $ledgerB, 'debit' => 0, 'credit' => 40000, 'invoice' => $billB->invoice_no],
            ['account' => $bankId, 'debit' => 100000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-A12-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(3, $at, '২টা Cr + ১টা Dr = ৩টা AT row।');
        $this->assertEqualsWithDelta(100000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(100000, (float) $at->sum('credit'), 0.01);

        $billA->refresh();
        $billB->refresh();
        $this->assertEquals('Paid', $billA->payment_status);
        $this->assertEquals('Paid', $billB->payment_status);
        $this->assertEqualsWithDelta(60000, (float) $billA->paid_amount, 0.01);
        $this->assertEqualsWithDelta(40000, (float) $billB->paid_amount, 0.01);
    }

    // ==================================================================
    // B. APPROVE (repo) — AT post + sales paid_amount / payment_status
    //    approve() AT post করে (type 6) আর প্রতিটা SV bill-এর paid_amount
    //    আর payment_status update করে। payment_type touch করে না।
    // ==================================================================

    /**
     * B1. পুরো bill-এর টাকা একবারে নেওয়া (full receipt)।
     * উদাহরণ: SV 50,000 টাকার bill, receipt 50,000 — approve-এর পর
     * sale Paid হবে, paid_amount 50,000, Due 0।
     *
     * কীভাবে কাজ করে:
     * test 50,000 টাকার bill-এর receipt store করে (pending), approve করে —
     * তারপর check করে AT-তে ২টা row গেছে কিনা আর sale Paid হয়েছে কিনা।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV 50,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — Dr Bank 50,000 / Cr Customer 50,000।
     * 4. Sale list-এ দেখো — bill Paid, paid_amount 50,000, Due 0।
     *
     * Entry কেমন হবে:
     * Dr Bank 50,000 / Cr Customer 50,000 (SV)।
     * Sale: paid_amount 50,000, payment_status 'Paid', Due 0।
     */
    public function test_b1_approve_full_receipt_sets_sale_paid(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $this->assertEquals('Due', $bill->payment_status);

        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-B1-' . uniqid(), $customerId));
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
        $this->assertEquals($voucher->date, $at->first()->voucher_date, 'AT voucher_date হবে header-এর date।');

        $bill->refresh();
        $this->assertEqualsWithDelta(50000, (float) $bill->paid_amount, 0.01);
        $this->assertEquals('Paid', $bill->payment_status, 'পুরো টাকা পেলে payment_status Paid হবে।');
        $this->assertEqualsWithDelta(0, $this->billDue($bill->invoice_no), 0.01);
    }

    /**
     * B2. একই ভাউচার দুইবার approve করলে দ্বিতীয়বার কিছু পোস্ট হবে না।
     * উদাহরণ: 50,000 টাকার ভাউচার approve করার পর আবার approve করলে
     * 'already been approved' error আসবে, নতুন AT row হবে না,
     * paid_amount বাড়বে না।
     *
     * কীভাবে কাজ করে:
     * test একটা ভাউচার approve করে, আবার approve করতে চায় — error আসে
     * কিনা আর AT row / paid_amount বাড়েনি কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. একটা ভাউচার Approve করো (যেমন 50,000 টাকার)।
     * 2. আবার Approve করতে চাও — error আসবে "already been approved"।
     * 3. Ledger-এ দেখো — AT row বাড়েনি (আগে ২টা, এখনও ২টা)।
     * 4. Sale list-এ দেখো — paid_amount বাড়েনি (আগে 50,000, এখনও 50,000)।
     *
     * Entry কেমন হবে:
     * দ্বিতীয় approve-এ কোনো entry হয় না। প্রথম approve-এর entry-ই থাকে:
     * Dr Bank 50,000 / Cr Customer 50,000 (SV)।
     */
    public function test_b2_approve_twice_does_not_double_post(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');

        $voucher = $this->createApprovedVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-B2-' . uniqid(), $customerId));

        $atCount = $this->atForVoucher((int) $voucher->id)->count();
        $bill->refresh();
        $paid = (float) $bill->paid_amount;

        try {
            $this->approveVoucher((int) $voucher->id);
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('already been approved', strtolower($e->getMessage()));
        }

        $this->assertCount($atCount, $this->atForVoucher((int) $voucher->id), 'দ্বিতীয় approve-এ নতুন AT row হবে না।');
        $bill->refresh();
        $this->assertEqualsWithDelta($paid, (float) $bill->paid_amount, 0.01, 'দ্বিতীয় approve-এ paid_amount বাড়বে না।');
    }

    /**
     * B3. আংশিক টাকা নেওয়া (partial receipt)।
     * উদাহরণ: SV 80,000 টাকার bill, receipt 30,000 — approve-এর পর
     * paid_amount 30,000 হবে, payment_status Partial হবে, Due 50,000 থাকবে।
     *
     * কীভাবে কাজ করে:
     * test 80,000 টাকার bill-এ 30,000 টাকার receipt approve করে — sale-এর
     * paid_amount 30,000 আর status Partial হয়েছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV 80,000-এর 30,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — Dr Bank 30,000 / Cr Customer 30,000।
     * 4. Sale list-এ দেখো — paid_amount 30,000, status Partial, Due 50,000।
     *
     * Entry কেমন হবে:
     * Dr Bank 30,000 / Cr Customer 30,000 (SV)।
     * Sale: paid_amount 30,000, payment_status 'Partial', Due 50,000।
     */
    public function test_b3_approve_partial_receipt_sets_status_partial(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 80000, 'Due');

        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 30000],
        ], 'TEST-B3-' . uniqid(), $customerId));
        $this->approveVoucher((int) $voucher->id);

        $bill->refresh();
        $this->assertEqualsWithDelta(30000, (float) $bill->paid_amount, 0.01);
        $this->assertEquals('Partial', $bill->payment_status, 'আংশিক টাকা পেলে payment_status Partial হবে।');
        $this->assertEqualsWithDelta(50000, $this->billDue($bill->invoice_no), 0.01);
    }

    /**
     * B4. Approve করলে AT row-এর voucher_date হবে ভাউচারের header-এর date
     * (যেদিনের ভাউচার), আজকের date না।
     * উদাহরণ: ভাউচারের date 2024-11-13 হলে AT row-তেও 2024-11-13 থাকবে।
     *
     * কীভাবে কাজ করে:
     * test ভাউচারের date 2024-11-13 দিয়ে store + approve করে — AT row-র
     * voucher_date 2024-11-13 হয়েছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ date 2024-11-13 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — AT row-র date 2024-11-13 (আজকের date না)।
     *
     * Entry কেমন হবে:
     * AT row-র voucher_date = 2024-11-13 (ভাউচারের header date)।
     * Dr Bank 10,000 / Cr Customer 10,000 (SV)।
     */
    public function test_b4_approve_uses_header_date_on_transactions(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 10000, 'Due');

        $data = $this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 10000],
        ], 'TEST-B4-' . uniqid(), $customerId);
        $data['date'] = '2024-11-13';
        $voucher = $this->storeVoucher($data);
        $this->approveVoucher((int) $voucher->id);

        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertGreaterThan(0, $at->count());
        foreach ($at as $row) {
            $this->assertEquals('2024-11-13', substr((string) $row->voucher_date, 0, 10));
        }
    }

    /**
     * B5. Discount দিয়ে bill settle করা।
     * উদাহরণ: SV 50,000 টাকার bill, customer দিলো 48,000, 2,000 discount —
     * Dr Bank 48,000 + Dr Sales Discount 2,000 / Cr Customer 50,000।
     * Approve-এর পর bill Paid হবে, paid_amount 50,000।
     *
     * কীভাবে কাজ করে:
     * test 50,000 টাকার bill-এ 48,000 cash + 2,000 discount দিয়ে approve
     * করে — AT-তে ৩টা row গেছে কিনা আর sale Paid হয়েছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV 50,000 — Dr Bank 48,000 +
     *    Dr Sales Discount 2,000 / Cr Customer 50,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ৩টা AT row (Dr Bank 48,000, Dr Discount 2,000,
     *    Cr Customer 50,000)।
     * 4. Sale list-এ দেখো — bill Paid, paid_amount 50,000।
     *
     * Entry কেমন হবে:
     * Dr Bank 48,000 + Dr Sales Discount 2,000 / Cr Customer 50,000 (SV)।
     * Sale: paid_amount 50,000, payment_status 'Paid'।
     */
    public function test_b5_approve_discount_settled_bill_sets_paid(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $discountId = $this->accountByNameOrCreate('Sales Discount', 23, 'debit');

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 50000, 'invoice' => $bill->invoice_no],
            ['account' => $bankId, 'debit' => 48000, 'credit' => 0, 'invoice' => null],
            ['account' => $discountId, 'debit' => 2000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B5-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(3, $at);
        $this->assertEqualsWithDelta(50000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(50000, (float) $at->sum('credit'), 0.01);

        $bill->refresh();
        $this->assertEqualsWithDelta(50000, (float) $bill->paid_amount, 0.01);
        $this->assertEquals('Paid', $bill->payment_status);
    }

    /**
     * B6. TDS কেটে টাকা নেওয়া।
     * উদাহরণ: SV 100,000 টাকার bill, customer TDS কাটলো 10,000, দিলো 90,000 —
     * Dr Bank 90,000 + Dr TDS 10,000 / Cr Customer 100,000।
     * Approve-এর পর bill Paid হবে, paid_amount 100,000।
     *
     * কীভাবে কাজ করে:
     * test 100,000 টাকার bill-এ 90,000 cash + 10,000 TDS দিয়ে approve
     * করে — AT-তে ৩টা row গেছে কিনা আর sale Paid হয়েছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV 100,000 — Dr Bank 90,000 +
     *    Dr TDS 10,000 / Cr Customer 100,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ৩টা AT row (Dr Bank 90,000, Dr TDS 10,000,
     *    Cr Customer 100,000)।
     * 4. Sale list-এ দেখো — bill Paid, paid_amount 100,000।
     *
     * Entry কেমন হবে:
     * Dr Bank 90,000 + Dr TDS 10,000 / Cr Customer 100,000 (SV)।
     * Sale: paid_amount 100,000, payment_status 'Paid'।
     */
    public function test_b6_approve_tds_deducted_receipt_sets_paid(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $tdsId = $this->accountByNameOrCreate('TDS', 23, 'debit');

        $bill = $this->makeSale($customerId, $customerLedgerId, 100000, 'Due');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 100000, 'invoice' => $bill->invoice_no],
            ['account' => $bankId, 'debit' => 90000, 'credit' => 0, 'invoice' => null],
            ['account' => $tdsId, 'debit' => 10000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B6-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(3, $at);
        $this->assertEqualsWithDelta(100000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(100000, (float) $at->sum('credit'), 0.01);

        $bill->refresh();
        $this->assertEqualsWithDelta(100000, (float) $bill->paid_amount, 0.01);
        $this->assertEquals('Paid', $bill->payment_status);
    }

    /**
     * B7. Bad debt লিখে bill settle করা।
     * উদাহরণ: SV 50,000 টাকার bill, customer দিলো 40,000, বাকি 10,000 আর
     * দেবে না — Dr Bank 40,000 + Dr Bad Debt 10,000 / Cr Customer 50,000।
     * Approve-এর পর bill Paid হবে, paid_amount 50,000।
     *
     * কীভাবে কাজ করে:
     * test 50,000 টাকার bill-এ 40,000 cash + 10,000 bad debt দিয়ে approve
     * করে — AT-তে ৩টা row গেছে কিনা আর sale Paid হয়েছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV 50,000 — Dr Bank 40,000 +
     *    Dr Bad Debt 10,000 / Cr Customer 50,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ৩টা AT row (Dr Bank 40,000, Dr Bad Debt 10,000,
     *    Cr Customer 50,000)।
     * 4. Sale list-এ দেখো — bill Paid, paid_amount 50,000।
     *
     * Entry কেমন হবে:
     * Dr Bank 40,000 + Dr Bad Debt 10,000 / Cr Customer 50,000 (SV)।
     * Sale: paid_amount 50,000, payment_status 'Paid'।
     */
    public function test_b7_approve_bad_debt_writeoff_sets_paid(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $badDebtId = $this->accountByNameOrCreate('Bad Debt', 23, 'debit');

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 50000, 'invoice' => $bill->invoice_no],
            ['account' => $bankId, 'debit' => 40000, 'credit' => 0, 'invoice' => null],
            ['account' => $badDebtId, 'debit' => 10000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B7-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(3, $at);
        $this->assertEqualsWithDelta(50000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(50000, (float) $at->sum('credit'), 0.01);

        $bill->refresh();
        $this->assertEqualsWithDelta(50000, (float) $bill->paid_amount, 0.01);
        $this->assertEquals('Paid', $bill->payment_status);
    }

    /**
     * B8. Round-off দিয়ে bill settle করা।
     * উদাহরণ: SV 50,000 টাকার bill, customer দিলো 49,995, ৫ টাকা round-off —
     * Dr Bank 49,995 + Dr Round Off 5 / Cr Customer 50,000।
     * Approve-এর পর bill Paid হবে, paid_amount 50,000।
     *
     * কীভাবে কাজ করে:
     * test 50,000 টাকার bill-এ 49,995 cash + 5 round-off দিয়ে approve
     * করে — AT-তে ৩টা row গেছে কিনা আর sale Paid হয়েছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV 50,000 — Dr Bank 49,995 +
     *    Dr Round Off 5 / Cr Customer 50,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ৩টা AT row (Dr Bank 49,995, Dr Round Off 5,
     *    Cr Customer 50,000)।
     * 4. Sale list-এ দেখো — bill Paid, paid_amount 50,000।
     *
     * Entry কেমন হবে:
     * Dr Bank 49,995 + Dr Round Off 5 / Cr Customer 50,000 (SV)।
     * Sale: paid_amount 50,000, payment_status 'Paid'।
     */
    public function test_b8_approve_roundoff_settled_bill_sets_paid(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $roundOffId = $this->accountByNameOrCreate('Round Off', 23, 'debit');

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 50000, 'invoice' => $bill->invoice_no],
            ['account' => $bankId, 'debit' => 49995, 'credit' => 0, 'invoice' => null],
            ['account' => $roundOffId, 'debit' => 5, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B8-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(3, $at);
        $this->assertEqualsWithDelta(50000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(50000, (float) $at->sum('credit'), 0.01);

        $bill->refresh();
        $this->assertEqualsWithDelta(50000, (float) $bill->paid_amount, 0.01);
        $this->assertEquals('Paid', $bill->payment_status);
    }

    /**
     * B9. Cash আর Bank মিলিয়ে টাকা নেওয়া (split receipt)।
     * উদাহরণ: SV 100,000 টাকার bill — Cash-এ 60,000 + Bank-এ 40,000 —
     * Dr Cash 60,000 + Dr Bank 40,000 / Cr Customer 100,000।
     * Approve-এর পর bill Paid হবে, paid_amount 100,000।
     *
     * কীভাবে কাজ করে:
     * test 100,000 টাকার bill-এ Cash 60,000 + Bank 40,000 দিয়ে approve
     * করে — AT-তে ৩টা row গেছে কিনা আর sale Paid হয়েছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV 100,000 — Dr Cash 60,000 +
     *    Dr Bank 40,000 / Cr Customer 100,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ৩টা AT row (Dr Cash 60,000, Dr Bank 40,000,
     *    Cr Customer 100,000)।
     * 4. Sale list-এ দেখো — bill Paid, paid_amount 100,000।
     *
     * Entry কেমন হবে:
     * Dr Cash 60,000 + Dr Bank 40,000 / Cr Customer 100,000 (SV)।
     * Sale: paid_amount 100,000, payment_status 'Paid'।
     */
    public function test_b9_approve_cash_bank_split_receipt_sets_paid(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $cashId = $this->bankAccountId($bankId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 100000, 'Due');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 100000, 'invoice' => $bill->invoice_no],
            ['account' => $cashId, 'debit' => 60000, 'credit' => 0, 'invoice' => null],
            ['account' => $bankId, 'debit' => 40000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B9-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(3, $at);
        $this->assertEqualsWithDelta(100000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(100000, (float) $at->sum('credit'), 0.01);

        $bill->refresh();
        $this->assertEqualsWithDelta(100000, (float) $bill->paid_amount, 0.01);
        $this->assertEquals('Paid', $bill->payment_status);
    }

    /**
     * B10. চেকের টাকা নেওয়া (cheque receipt)।
     * উদাহরণ: SV 75,000 টাকার bill, customer চেক দিলো 75,000 —
     * Dr Bank 75,000 / Cr Customer 75,000।
     * Approve-এর পর bill Paid হবে, paid_amount 75,000।
     *
     * কীভাবে কাজ করে:
     * test 75,000 টাকার bill-এর receipt (note-এ চেক নম্বর সহ) approve
     * করে — AT-তে ২টা row গেছে কিনা আর sale Paid হয়েছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV 75,000 — Dr Bank 75,000 /
     *    Cr Customer 75,000 দিয়ে Save করো (note-এ চেক নম্বর লিখে)।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — Dr Bank 75,000 / Cr Customer 75,000।
     * 4. Sale list-এ দেখো — bill Paid, paid_amount 75,000।
     *
     * Entry কেমন হবে:
     * Dr Bank 75,000 / Cr Customer 75,000 (SV)।
     * Sale: paid_amount 75,000, payment_status 'Paid'।
     */
    public function test_b10_approve_cheque_receipt_sets_paid(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 75000, 'Due');

        $voucher = $this->createApprovedVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 75000],
        ], 'TEST-B10-Cheque-0134572-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEqualsWithDelta(75000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(75000, (float) $at->sum('credit'), 0.01);

        $bill->refresh();
        $this->assertEqualsWithDelta(75000, (float) $bill->paid_amount, 0.01);
        $this->assertEquals('Paid', $bill->payment_status);
    }

    /**
     * B11. অন্য আয় নেওয়া (other income — bill ছাড়া)।
     * উদাহরণ: অন্য আয় 15,000 টাকা — Dr Bank 15,000 / Cr Other Income 15,000।
     * Approve-এর পর AT post হবে, কিন্তু কোনো sale-এর status বদলাবে না।
     *
     * কীভাবে কাজ করে:
     * test bill ছাড়া 15,000 টাকার other income approve করে — AT-তে ২টা
     * row গেছে কিনা আর কোনো sale বদলায়নি কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ Cr Other Income 15,000 /
     *    Dr Bank 15,000 (bill ছাড়া) দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ২টা AT row (Dr Bank 15,000 / Cr Other Income 15,000)।
     * 4. Sale list-এ দেখো — কোনো bill-এর status বদলায়নি।
     *
     * Entry কেমন হবে:
     * Dr Bank 15,000 / Cr Other Income 15,000।
     * Sale: কোনো change না।
     */
    public function test_b11_approve_other_income_posts_without_touching_sales(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $incomeId = $this->accountByNameOrCreate('Other Income', 20, 'credit');

        $saleBefore = $this->makeSale($customerId, $customerLedgerId, 40000, 'Due');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $incomeId, 'debit' => 0, 'credit' => 15000, 'invoice' => null],
            ['account' => $bankId, 'debit' => 15000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B11-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEqualsWithDelta(15000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(15000, (float) $at->sum('credit'), 0.01);

        $saleBefore->refresh();
        $this->assertEqualsWithDelta(0, (float) $saleBefore->paid_amount, 0.01);
        $this->assertEquals('Due', $saleBefore->payment_status);
    }

    /**
     * B12. ঋণ নেওয়া (loan receipt — bill ছাড়া)।
     * উদাহরণ: ব্যাংক থেকে ঋণ 200,000 টাকা — Dr Bank 200,000 / Cr Loan 200,000।
     * Approve-এর পর AT post হবে, কোনো sale-এর status বদলাবে না।
     *
     * কীভাবে কাজ করে:
     * test 200,000 টাকার loan receipt approve করে — AT-তে ২টা row গেছে
     * কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ Cr Loan 200,000 / Dr Bank 200,000
     *    দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ২টা AT row (Dr Bank 200,000 / Cr Loan 200,000)।
     *
     * Entry কেমন হবে:
     * Dr Bank 200,000 / Cr Loan 200,000।
     * Sale: কোনো change না।
     */
    public function test_b12_approve_loan_receipt_posts(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $loanId = $this->accountByNameOrCreate('Loan', 9, 'credit');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $loanId, 'debit' => 0, 'credit' => 200000, 'invoice' => null],
            ['account' => $bankId, 'debit' => 200000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B12-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEqualsWithDelta(200000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(200000, (float) $at->sum('credit'), 0.01);
    }

    /**
     * B13. মালিকের টাকা নেওয়া (owner capital — bill ছাড়া)।
     * উদাহরণ: মালিক ব্যবসায় 500,000 টাকা দিলো —
     * Dr Bank 500,000 / Cr Capital 500,000।
     * Approve-এর পর AT post হবে, কোনো sale-এর status বদলাবে না।
     *
     * কীভাবে কাজ করে:
     * test 500,000 টাকার capital receipt approve করে — AT-তে ২টা row
     * গেছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ Cr Capital 500,000 / Dr Bank 500,000
     *    দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ২টা AT row (Dr Bank 500,000 / Cr Capital 500,000)।
     *
     * Entry কেমন হবে:
     * Dr Bank 500,000 / Cr Capital 500,000।
     * Sale: কোনো change না।
     */
    public function test_b13_approve_owner_capital_posts(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $capitalId = $this->accountByNameOrCreate('Capital', 10, 'credit');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $capitalId, 'debit' => 0, 'credit' => 500000, 'invoice' => null],
            ['account' => $bankId, 'debit' => 500000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B13-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEqualsWithDelta(500000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(500000, (float) $at->sum('credit'), 0.01);
    }

    /**
     * B14. Supplier advance ফেরত নেওয়া (supplier advance refund — bill ছাড়া)।
     * উদাহরণ: supplier-কে দেওয়া advance 30,000 টাকা ফেরত পেলো —
     * Dr Bank 30,000 / Cr Supplier 30,000।
     * Approve-এর পর AT post হবে, কোনো sale-এর status বদলাবে না।
     *
     * কীভাবে কাজ করে:
     * test 30,000 টাকার supplier advance refund approve করে — AT-তে ২টা
     * row গেছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ Cr Supplier 30,000 / Dr Bank 30,000
     *    দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ২টা AT row (Dr Bank 30,000 / Cr Supplier 30,000)।
     * 4. Supplier ledger-এ দেখো — advance কমেছে।
     *
     * Entry কেমন হবে:
     * Dr Bank 30,000 / Cr Supplier 30,000।
     * Sale: কোনো change না।
     */
    public function test_b14_approve_supplier_advance_refund_posts(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $supplierLedgerId = $this->supplierLedgerId();

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $supplierLedgerId, 'debit' => 0, 'credit' => 30000, 'invoice' => null],
            ['account' => $bankId, 'debit' => 30000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B14-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEqualsWithDelta(30000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(30000, (float) $at->sum('credit'), 0.01);
    }

    /**
     * B15. Security deposit নেওয়া (bill ছাড়া)।
     * উদাহরণ: customer security deposit দিলো 50,000 টাকা —
     * Dr Bank 50,000 / Cr Security Deposit 50,000।
     * এটা income না, liability — approve-এর পর AT post হবে।
     *
     * কীভাবে কাজ করে:
     * test 50,000 টাকার security deposit approve করে — AT-তে ২টা row
     * গেছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ Cr Security Deposit 50,000 /
     *    Dr Bank 50,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ২টা AT row (Dr Bank 50,000 / Cr Security
     *    Deposit 50,000)।
     *
     * Entry কেমন হবে:
     * Dr Bank 50,000 / Cr Security Deposit 50,000।
     * Sale: কোনো change না।
     */
    public function test_b15_approve_security_deposit_posts(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $depositId = $this->accountByNameOrCreate('Security Deposit', 9, 'credit');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $depositId, 'debit' => 0, 'credit' => 50000, 'invoice' => null],
            ['account' => $bankId, 'debit' => 50000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B15-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEqualsWithDelta(50000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(50000, (float) $at->sum('credit'), 0.01);
    }

    /**
     * B16. ভাড়া / AMC / Service income নেওয়া (bill ছাড়া)।
     * উদাহরণ: RO plant-এর monthly AMC 22,000 টাকা —
     * Dr Bank 22,000 / Cr Operation And Service 22,000।
     * Approve-এর পর AT post হবে, কোনো sale-এর status বদলাবে না।
     *
     * কীভাবে কাজ করে:
     * test 22,000 টাকার AMC income approve করে — AT-তে ২টা row গেছে
     * কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ Cr Operation And Service 22,000 /
     *    Dr Bank 22,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ২টা AT row (Dr Bank 22,000 / Cr Operation And
     *    Service 22,000)।
     *
     * Entry কেমন হবে:
     * Dr Bank 22,000 / Cr Operation And Service 22,000।
     * Sale: কোনো change না।
     */
    public function test_b16_approve_amc_service_income_posts(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $serviceId = $this->accountByNameOrCreate('Operation And Service', 20, 'credit');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $serviceId, 'debit' => 0, 'credit' => 22000, 'invoice' => null],
            ['account' => $bankId, 'debit' => 22000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B16-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEqualsWithDelta(22000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(22000, (float) $at->sum('credit'), 0.01);
    }

    /**
     * B17. Late fee / Interest নেওয়া (bill + extra income)।
     * উদাহরণ: SV 80,000 টাকার bill + late fee 2,000 —
     * Dr Bank 82,000 / Cr Customer 80,000 / Cr Interest Income 2,000।
     * Approve-এর পর bill Paid হবে, paid_amount 80,000।
     *
     * কীভাবে কাজ করে:
     * test 80,000 টাকার bill + 2,000 late fee দিয়ে approve করে — AT-তে
     * ৩টা row গেছে কিনা আর sale Paid হয়েছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV 80,000 — Dr Bank 82,000 /
     *    Cr Customer 80,000 / Cr Interest Income 2,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ৩টা AT row (Dr Bank 82,000, Cr Customer 80,000,
     *    Cr Interest Income 2,000)।
     * 4. Sale list-এ দেখো — bill Paid, paid_amount 80,000।
     *
     * Entry কেমন হবে:
     * Dr Bank 82,000 / Cr Customer 80,000 (SV) / Cr Interest Income 2,000।
     * Sale: paid_amount 80,000, payment_status 'Paid'।
     */
    public function test_b17_approve_late_fee_interest_sets_paid(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $interestId = $this->accountByNameOrCreate('Interest Income', 20, 'credit');

        $bill = $this->makeSale($customerId, $customerLedgerId, 80000, 'Due');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 80000, 'invoice' => $bill->invoice_no],
            ['account' => $interestId, 'debit' => 0, 'credit' => 2000, 'invoice' => null],
            ['account' => $bankId, 'debit' => 82000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B17-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(3, $at);
        $this->assertEqualsWithDelta(82000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(82000, (float) $at->sum('credit'), 0.01);

        $bill->refresh();
        $this->assertEqualsWithDelta(80000, (float) $bill->paid_amount, 0.01);
        $this->assertEquals('Paid', $bill->payment_status);
    }

    /**
     * B18. bKash / Nagad-এ টাকা নেওয়া (mobile banking)।
     * উদাহরণ: SV 15,000 টাকার bill, customer bKash-এ দিলো 15,000 —
     * Dr bKash 15,000 / Cr Customer 15,000।
     * Approve-এর পর bill Paid হবে, paid_amount 15,000।
     *
     * কীভাবে কাজ করে:
     * test 15,000 টাকার bill-এর receipt bKash account-এ Dr করে approve
     * করে — Dr bKash account-এ গেছে কিনা আর sale Paid হয়েছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV 15,000 — Dr bKash 15,000 /
     *    Cr Customer 15,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — Dr bKash account-এ 15,000, Cr Customer 15,000।
     * 4. Sale list-এ দেখো — bill Paid, paid_amount 15,000।
     *
     * Entry কেমন হবে:
     * Dr bKash 15,000 / Cr Customer 15,000 (SV)।
     * Sale: paid_amount 15,000, payment_status 'Paid'।
     */
    public function test_b18_approve_bkash_receipt_sets_paid(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bkashId = $this->accountByNameOrCreate('bKash', 6, 'debit');

        $bill = $this->makeSale($customerId, $customerLedgerId, 15000, 'Due');

        $voucher = $this->createApprovedVoucher($this->billReceiptData($customerLedgerId, $bkashId, [
            ['invoice' => $bill->invoice_no, 'amount' => 15000],
        ], 'TEST-B18-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEquals($bkashId, (int) $at->where('debit', '>', 0)->value('account_id'), 'Dr হবে bKash account-এ।');

        $bill->refresh();
        $this->assertEqualsWithDelta(15000, (float) $bill->paid_amount, 0.01);
        $this->assertEquals('Paid', $bill->payment_status);
    }

    /**
     * B19. Employee loan ফেরত নেওয়া (bill ছাড়া)।
     * উদাহরণ: employee loan ফেরত দিলো 10,000 টাকা —
     * Dr Bank 10,000 / Cr Employee Loan 10,000।
     * Approve-এর পর AT post হবে, কোনো sale-এর status বদলাবে না।
     *
     * কীভাবে কাজ করে:
     * test 10,000 টাকার employee loan recovery approve করে — AT-তে ২টা
     * row গেছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ Cr Employee Loan 10,000 /
     *    Dr Bank 10,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ২টা AT row (Dr Bank 10,000 / Cr Employee
     *    Loan 10,000)।
     *
     * Entry কেমন হবে:
     * Dr Bank 10,000 / Cr Employee Loan 10,000।
     * Sale: কোনো change না।
     */
    public function test_b19_approve_employee_loan_recovery_posts(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $empLoanId = $this->accountByNameOrCreate('Employee Loan', 4, 'debit');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $empLoanId, 'debit' => 0, 'credit' => 10000, 'invoice' => null],
            ['account' => $bankId, 'debit' => 10000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B19-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEqualsWithDelta(10000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(10000, (float) $at->sum('credit'), 0.01);
    }

    /**
     * B20. Insurance claim-এর টাকা নেওয়া (bill ছাড়া)।
     * উদাহরণ: insurance company claim-এর 150,000 টাকা দিলো —
     * Dr Bank 150,000 / Cr Insurance Claim Receivable 150,000।
     * Approve-এর পর AT post হবে, কোনো sale-এর status বদলাবে না।
     *
     * কীভাবে কাজ করে:
     * test 150,000 টাকার insurance claim approve করে — AT-তে ২টা row
     * গেছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ Cr Insurance Claim Receivable 150,000 /
     *    Dr Bank 150,000 দিয়ে Save করো।
     * 2. Approve করো।
     * 3. Ledger-এ দেখো — ২টা AT row (Dr Bank 150,000 / Cr Insurance Claim
     *    Receivable 150,000)।
     *
     * Entry কেমন হবে:
     * Dr Bank 150,000 / Cr Insurance Claim Receivable 150,000।
     * Sale: কোনো change না।
     */
    public function test_b20_approve_insurance_claim_posts(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $claimId = $this->accountByNameOrCreate('Insurance Claim Receivable', 3, 'debit');

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $claimId, 'debit' => 0, 'credit' => 150000, 'invoice' => null],
            ['account' => $bankId, 'debit' => 150000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B20-' . uniqid(), $customerId));

        $this->assertEquals(1, (int) $voucher->approve);
        $at = $this->atForVoucher((int) $voucher->id);
        $this->assertCount(2, $at);
        $this->assertEqualsWithDelta(150000, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta(150000, (float) $at->sum('credit'), 0.01);
    }

    /**
     * B21. Branch / Project-wise টাকা নেওয়া (cost center tag)।
     * উদাহরণ: Chemical branch-এর customer-এর SV 30,000 টাকার bill —
     * Cr Customer row-এ cost_center_type 'branch' + branch_id দেওয়া থাকবে।
     * Approve-এর পর AT row-তে সেই branch_id থাকবে, আর bill Paid হবে।
     * Project-এর ক্ষেত্রেও একই — AT row-তে project_id থাকবে।
     *
     * কীভাবে কাজ করে:
     * test branch-tagged receipt approve করে — AT row-তে branch_id আছে
     * কিনা check করে। তারপর project-tagged receipt approve করে — AT row-তে
     * project_id আছে কিনা check করে। দুটো bill-ই Paid হয়।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create page-এ SV 30,000 — Cr Customer row-এ
     *    cost center 'branch' select করে branch (যেমন Chemical) বেছে নাও।
     * 2. Save করো, Approve করো।
     * 3. Ledger-এ দেখো — Cr AT row-তে branch_id আছে।
     * 4. আরেকটা ভাউচারে cost center 'project' select করে project বেছে
     *    একইভাবে check করো — AT row-তে project_id থাকবে।
     * 5. Sale list-এ দেখো — দুটো bill-ই Paid।
     *
     * Entry কেমন হবে:
     * Dr Bank 30,000 / Cr Customer 30,000 (SV, branch_id / project_id সহ)।
     * Sale: paid_amount 30,000, payment_status 'Paid'।
     */
    public function test_b21_approve_branch_and_project_tagged_receipt(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $branchId = (int) DB::table('branches')->orderBy('id')->value('id');
        $this->assertGreaterThan(0, $branchId, 'No Branch found.');
        $projectId = (int) \App\Models\Project::where('status', 'Active')->orderBy('id')->value('id');
        $this->assertGreaterThan(0, $projectId, 'No Active Project found.');

        // Branch-tagged receipt.
        $billBranch = $this->makeSale($customerId, $customerLedgerId, 30000, 'Due');
        $voucherBranch = $this->createApprovedVoucher($this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 30000, 'invoice' => $billBranch->invoice_no, 'cost' => 'branch', 'branch' => $branchId],
            ['account' => $bankId, 'debit' => 30000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B21-Branch-' . uniqid(), $customerId));

        $atBranch = $this->atForVoucher((int) $voucherBranch->id);
        $this->assertCount(2, $atBranch);
        $this->assertEquals($branchId, (int) $atBranch->where('credit', '>', 0)->value('branch_id'), 'Cr AT row-তে branch_id থাকবে।');
        $billBranch->refresh();
        $this->assertEquals('Paid', $billBranch->payment_status);

        // Project-tagged receipt.
        $billProject = $this->makeSale($customerId, $customerLedgerId, 30000, 'Due');
        $voucherProject = $this->createApprovedVoucher($this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 30000, 'invoice' => $billProject->invoice_no, 'cost' => 'project', 'project' => $projectId],
            ['account' => $bankId, 'debit' => 30000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-B21-Project-' . uniqid(), $customerId));

        $atProject = $this->atForVoucher((int) $voucherProject->id);
        $this->assertCount(2, $atProject);
        $this->assertEquals($projectId, (int) $atProject->where('credit', '>', 0)->value('project_id'), 'Cr AT row-তে project_id থাকবে।');
        $billProject->refresh();
        $this->assertEquals('Paid', $billProject->payment_status);
    }

    // ==================================================================
    // C. INVOICE / SHOW (controller show() + blade)
    //    Invoice হলো historical document — Due After + status দেখাবে
    //    ওই ভাউচারের সময়ের হিসাব (frozen as-of), bill-এর বর্তমান
    //    status না। (Tally / SAP / QuickBooks practice।)
    // ==================================================================

    /**
     * C1. Pending voucher-এর invoice-এও bill info দেখায়।
     * উদাহরণ: SV 50,000 টাকার bill-এ 30,000 টাকার receipt (এখনও pending) —
     * invoice-এ bill amount 50,000, Paid Now 30,000, Due After 20,000,
     * status Partial দেখাবে।
     *
     * কীভাবে কাজ করে:
     * test pending voucher বানিয়ে show() ডাকে — billInfo-তে SV-র amount,
     * paid_now, due_after, status ঠিক আছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher create করে SV 50,000-এর 30,000 দিয়ে Save করো
     *    (Approve করো না)।
     * 2. ভাউচারটা খুলে (Show) দেখো — bill amount 50,000, Paid Now 30,000,
     *    Due After 20,000, status Partial।
     *
     * Entry কেমন হবে:
     * Invoice-এ: SV bill — amount 50,000, Paid Now 30,000, Due After 20,000,
     * status Partial। (Pending বলে AT-তে এখনও কিছু যায়নি।)
     */
    public function test_c1_pending_voucher_invoice_shows_bill_info(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');

        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 30000],
        ], 'TEST-C1-' . uniqid(), $customerId));

        $data = $this->invoiceData((int) $voucher->id);

        $this->assertArrayHasKey($bill->invoice_no, $data['billInfo']);
        $info = $data['billInfo'][$bill->invoice_no];
        $this->assertEqualsWithDelta(50000, (float) $info['amount'], 0.01);
        $this->assertEqualsWithDelta(30000, (float) $info['paid_now'], 0.01);
        $this->assertEqualsWithDelta(20000, (float) $info['due_after'], 0.01);
        $this->assertEquals('Partial', $info['status']);
        $this->assertEquals(1, count($data['billInfo']));
        $this->assertEqualsWithDelta(50000, (float) $data['billTotal'], 0.01);
        $this->assertEqualsWithDelta(30000, (float) $data['paidNow'], 0.01);
        $this->assertEqualsWithDelta(20000, (float) $data['dueAfterTotal'], 0.01);
    }

    /**
     * C2. ১ম voucher-এর Partial status ২য় voucher-এর পরেও বদলায় না
     * (frozen as-of — এই fix-এর main regression test)।
     * উদাহরণ: SV 1,000 টাকার bill — CV1-এ 200 টাকা, CV2-এ বাকি 800 টাকা।
     * CV2 approve হওয়ার পরেও CV1-এর invoice-এ SV Partial, Due After 800
     * দেখাবে; CV2-এর invoice-এ SV Paid, Due After 0 দেখাবে।
     *
     * কীভাবে কাজ করে:
     * test ২টা voucher approve করে — তারপর CV1 আর CV2-র invoice data
     * আলাদা করে check করে (status + due_after)।
     *
     * হাতে কীভাবে check করবে:
     * 1. SV 1,000-এর 200 টাকার CV1 বানিয়ে Approve করো — invoice-এ
     *    Partial, Due After 800 দেখবে।
     * 2. SV-র বাকি 800 টাকার CV2 বানিয়ে Approve করো — invoice-এ
     *    Paid, Due After 0 দেখবে।
     * 3. আবার CV1-এর invoice খুলে দেখো — এখনও Partial, Due After 800
     *    (Paid হয়ে যায়নি)। Sale list-এ bill এখন Paid দেখাবে — সেটাই ঠিক,
     *    বর্তমান status sale list-এ দেখা যায়, পুরনো ভাউচারে না।
     *
     * Entry কেমন হবে:
     * CV1 invoice: SV — amount 1,000, Paid Now 200, Due After 800, Partial।
     * CV2 invoice: SV — amount 1,000, Paid Now 800, Due After 0, Paid।
     */
    public function test_c2_first_voucher_stays_partial_after_second_voucher(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 1000, 'Due');

        $cv1 = $this->createApprovedVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 200],
        ], 'TEST-C2-1-' . uniqid(), $customerId));

        $cv2 = $this->createApprovedVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 800],
        ], 'TEST-C2-2-' . uniqid(), $customerId));

        // CV1-এর invoice এখনও Partial, Due After 800 (CV2-র পরেও)।
        $data1 = $this->invoiceData((int) $cv1->id);
        $info1 = $data1['billInfo'][$bill->invoice_no];
        $this->assertEquals('Partial', $info1['status'], 'CV1-এর invoice-এ SV Partial থাকবে।');
        $this->assertEqualsWithDelta(800, (float) $info1['due_after'], 0.01, 'CV1-এর Due After 800 থাকবে।');
        $this->assertEqualsWithDelta(200, (float) $info1['paid_now'], 0.01);

        // CV2-এর invoice Paid, Due After 0।
        $data2 = $this->invoiceData((int) $cv2->id);
        $info2 = $data2['billInfo'][$bill->invoice_no];
        $this->assertEquals('Paid', $info2['status'], 'CV2-এর invoice-এ SV Paid হবে।');
        $this->assertEqualsWithDelta(0, (float) $info2['due_after'], 0.01);
        $this->assertEqualsWithDelta(800, (float) $info2['paid_now'], 0.01);

        // Bill-এর বর্তমান status Paid (sale list-এ) — invoice-এর সঙ্গে মেলানো যাবে না।
        $bill->refresh();
        $this->assertEquals('Paid', $bill->payment_status);
    }

    /**
     * C3. পুরো bill-এর invoice-এ Paid দেখায়।
     * উদাহরণ: SV 50,000 টাকার bill, receipt 50,000 — invoice-এ
     * bill amount 50,000, Paid Now 50,000, Due After 0, status Paid।
     *
     * কীভাবে কাজ করে:
     * test full receipt approve করে show() ডাকে — billInfo-তে Paid আর
     * due_after 0 আছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. SV 50,000-এর পুরো 50,000 টাকার CV বানিয়ে Approve করো।
     * 2. Invoice খুলে দেখো — Paid, Due After 0।
     *
     * Entry কেমন হবে:
     * Invoice-এ: SV — amount 50,000, Paid Now 50,000, Due After 0, Paid।
     */
    public function test_c3_full_receipt_invoice_shows_paid(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');

        $voucher = $this->createApprovedVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-C3-' . uniqid(), $customerId));

        $data = $this->invoiceData((int) $voucher->id);

        $info = $data['billInfo'][$bill->invoice_no];
        $this->assertEquals('Paid', $info['status']);
        $this->assertEqualsWithDelta(0, (float) $info['due_after'], 0.01);
        $this->assertEqualsWithDelta(50000, (float) $info['paid_now'], 0.01);
        $this->assertEqualsWithDelta(50000, (float) $data['billTotal'], 0.01);
        $this->assertEqualsWithDelta(50000, (float) $data['paidNow'], 0.01);
        $this->assertEqualsWithDelta(0, (float) $data['dueAfterTotal'], 0.01);
    }

    /**
     * C4. Multi-bill voucher-এর invoice-এ একটা Paid আর একটা Partial দেখায়।
     * উদাহরণ: SV1 1,000 (পুরো 1,000) + SV2 1,000 (আংশিক 200) — invoice-এ
     * SV1 Paid Due 0, SV2 Partial Due 800; summary: 2 bills, Bill Total
     * 2,000, Paid Now 1,200, Due After 800।
     *
     * কীভাবে কাজ করে:
     * test ২টা bill-এর একটা voucher approve করে show() ডাকে — প্রতিটা
     * bill-এর status + summary-র ৪টা সংখ্যা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. একটা CV-তে ২টা bill দাও — SV1-এর 1,000 আর SV2-র 200।
     * 2. Approve করে invoice খুলে দেখো — SV1 Paid Due 0, SV2 Partial
     *    Due 800; নিচের summary-তে 2 bills, Bill Total 2,000,
     *    Paid Now 1,200, Due After 800।
     *
     * Entry কেমন হবে:
     * Invoice-এ: SV1 — Paid, Due 0। SV2 — Partial, Due 800।
     * Summary: 2 bills, Bill Total 2,000, Paid Now 1,200, Due After 800।
     */
    public function test_c4_multi_bill_invoice_shows_paid_and_partial(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill1 = $this->makeSale($customerId, $customerLedgerId, 1000, 'Due');
        $bill2 = $this->makeSale($customerId, $customerLedgerId, 1000, 'Due');

        $voucher = $this->createApprovedVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill1->invoice_no, 'amount' => 1000],
            ['invoice' => $bill2->invoice_no, 'amount' => 200],
        ], 'TEST-C4-' . uniqid(), $customerId));

        $data = $this->invoiceData((int) $voucher->id);

        $this->assertEquals(2, count($data['billInfo']));
        $this->assertEquals('Paid', $data['billInfo'][$bill1->invoice_no]['status']);
        $this->assertEqualsWithDelta(0, (float) $data['billInfo'][$bill1->invoice_no]['due_after'], 0.01);
        $this->assertEquals('Partial', $data['billInfo'][$bill2->invoice_no]['status']);
        $this->assertEqualsWithDelta(800, (float) $data['billInfo'][$bill2->invoice_no]['due_after'], 0.01);
        $this->assertEqualsWithDelta(2000, (float) $data['billTotal'], 0.01);
        $this->assertEqualsWithDelta(1200, (float) $data['paidNow'], 0.01);
        $this->assertEqualsWithDelta(800, (float) $data['dueAfterTotal'], 0.01);
    }

    /**
     * C5. Advance receipt (bill ছাড়া) voucher-এর invoice-এ bill summary 0 দেখায়।
     * উদাহরণ: Other Income 15,000 টাকা (bill ছাড়া) — invoice-এ কোনো bill
     * থাকবে না, summary: 0 bills, Bill Total 0, Paid Now 0, Due After 0।
     *
     * কীভাবে কাজ করে:
     * test bill ছাড়া receipt approve করে show() ডাকে — billInfo খালি
     * কিনা আর summary 0 কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Credit Voucher-এ bill ছাড়া Cr Other Income 15,000 / Dr Bank 15,000
     *    দিয়ে Save + Approve করো।
     * 2. Invoice খুলে দেখো — "Bills in this voucher" 0, Bill Total 0,
     *    Paid Now 0, Due After 0।
     *
     * Entry কেমন হবে:
     * Invoice-এ কোনো bill row না; summary 0।
     * Dr Bank 15,000 / Cr Other Income 15,000।
     */
    public function test_c5_advance_receipt_invoice_shows_no_bills(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $incomeId = $this->accountByNameOrCreate('Other Income', 20);

        $voucher = $this->createApprovedVoucher($this->receiptData([
            ['account' => $incomeId, 'debit' => 0, 'credit' => 15000, 'invoice' => null],
            ['account' => $bankId, 'debit' => 15000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-C5-' . uniqid(), $customerId));

        $data = $this->invoiceData((int) $voucher->id);

        $this->assertCount(0, $data['billInfo']);
        $this->assertEqualsWithDelta(0, (float) $data['billTotal'], 0.01);
        $this->assertEqualsWithDelta(0, (float) $data['paidNow'], 0.01);
        $this->assertEqualsWithDelta(0, (float) $data['dueAfterTotal'], 0.01);
    }

    /**
     * C6. Invoice page আসলেই load হয় (HTTP route + blade render)।
     * উদাহরণ: SV 50,000-এর full receipt approve করে show page খুললে
     * 200 আসবে, page-এ voucher নম্বর, bill নম্বর আর Paid দেখাবে।
     *
     * কীভাবে কাজ করে:
     * test HTTP GET করে show route-এ — page load হয় কিনা আর ভেতরে
     * voucher নম্বর / bill নম্বর / Paid লেখা আছে কিনা check করে।
     *
     * হাতে কীভাবে check করবে:
     * 1. একটা CV Approve করো।
     * 2. ভাউচার list থেকে Show-তে ক্লিক করো — page খুলবে, ভেতরে
     *    voucher নম্বর, bill নম্বর আর Paid দেখাবে।
     *
     * Entry কেমন হবে:
     * Page-এ: No: CV নম্বর, SV bill, Paid, Due After 0.00।
     */
    public function test_c6_invoice_page_loads_with_bill_and_status(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');

        $voucher = $this->createApprovedVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-C6-' . uniqid(), $customerId));

        $response = $this->get(route('settings.credit.voucher.show', (int) $voucher->id));

        $response->assertOk();
        $response->assertSee($voucher->voucher_no);
        $response->assertSee($bill->invoice_no);
        $response->assertSee('Paid');
        $response->assertSee('50,000.00');
    }

    // ========================================================================
    // Section D — Edit / Update / Destroy (শুধু test function)
    // ========================================================================
    // Edit = controller edit() (page খোলা), Update = repo update() (save),
    // Destroy = controller destroy() + repo destroy() (delete)।
    // D18 (approved delete block) FAIL করবে যতক্ষণ destroy()-এ approved
    // guard না বসে — ওই guard-টা user নিজে বসাবে (repo-তে throw + controller-এ
    // catch করে error response, নাহলে page 500 হবে)।
    // ========================================================================

    private function updateVoucher(int $id, array $data): CreditVoucher
    {
        $repo = new CreditVoucherRepositories(new CreditVoucher);

        return $repo->update($this->makeRequest($data), $id);
    }

    /**
     * D1. Pending ভাউচারের Edit page খুলবে (200)।
     *
     * কীভাবে কাজ করে:
     * Pending CV-র edit route-এ GET করলে page খুলবে, ভেতরে voucher নম্বর
     * আর bill নম্বর দেখাবে।
     *
     * হাতে কীভাবে check করবে:
     * 1. একটা Pending CV বানাও।
     * 2. List থেকে Edit-এ ক্লিক করো — page খুলবে।
     *
     * Entry কেমন হবে:
     * Page-এ: CV নম্বর, SV bill, আগের amount গুলো।
     */
    public function test_d1_edit_opens_pending_voucher(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D1-' . uniqid(), $customerId));

        $response = $this->get(route('settings.credit.voucher.edit', (int) $voucher->id));

        $response->assertOk();
        $response->assertSee($voucher->voucher_no);
        $response->assertSee($bill->invoice_no);
    }

    /**
     * D2. Approved ভাউচারের Edit খুলবে না (block হবে)।
     *
     * কীভাবে কাজ করে:
     * Approved CV-র edit route-এ গেলে redirect হবে + error flash আসবে
     * ("Approved voucher cannot be edited")।
     *
     * হাতে কীভাবে check করবে:
     * 1. একটা CV Approve করো।
     * 2. Edit-এ যেতে চাইলে error দেখাবে, page খুলবে না।
     *
     * Entry কেমন হবে:
     * Redirect + error message, edit form খুলবে না।
     */
    public function test_d2_edit_blocks_approved_voucher(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createApprovedVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D2-' . uniqid(), $customerId));

        $response = $this->get(route('settings.credit.voucher.edit', (int) $voucher->id));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /**
     * D3. Edit-এ ভুল id (non-numeric) দিলে error হবে।
     *
     * কীভাবে কাজ করে:
     * id সংখ্যা না হলে redirect + error flash আসবে।
     *
     * হাতে কীভাবে check করবে:
     * Edit URL-এ id-র জায়গায় অক্ষর লিখে Enter দাও — error আসবে।
     *
     * Entry কেমন হবে:
     * Redirect + "Edit id must be numeric" error।
     */
    public function test_d3_edit_rejects_non_numeric_id(): void
    {
        $this->loginAsFirstUser();

        $response = $this->get(route('settings.credit.voucher.edit', 'abc'));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /**
     * D4. Edit-এ নেই এমন id দিলে error হবে।
     *
     * কীভাবে কাজ করে:
     * id-র কোনো ভাউচার না থাকলে redirect + error flash আসবে।
     *
     * হাতে কীভাবে check করবে:
     * Edit URL-এ 999999 দিয়ে Enter দাও — error আসবে।
     *
     * Entry কেমন হবে:
     * Redirect + "Edit info is invalid" error।
     */
    public function test_d4_edit_rejects_unknown_id(): void
    {
        $this->loginAsFirstUser();

        $response = $this->get(route('settings.credit.voucher.edit', 999999));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /**
     * D5. Edit page-এ SAVED date দেখাবে, আজকের date না (date bug fix)।
     *
     * কীভাবে কাজ করে:
     * 2025-06-15 date-এর ভাউচার edit করলে date field-এ 2025-06-15-ই
     * দেখাবে — আজকের date না।
     *
     * হাতে কীভাবে check করবে:
     * 1. 2025-06-15 date-এর একটা CV বানাও।
     * 2. Edit খোলো — date field-এ 2025-06-15 দেখাবে।
     *
     * Entry কেমন হবে:
     * Date input-এ: 2025-06-15।
     */
    public function test_d5_edit_shows_saved_date_not_today(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $data = $this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D5-' . uniqid(), $customerId);
        $data['date'] = '2025-06-15';
        $voucher = $this->createPendingVoucher($data);

        $response = $this->get(route('settings.credit.voucher.edit', (int) $voucher->id));

        $response->assertOk();
        $response->assertSee('2025-06-15');
    }

    /**
     * D6. Edit-এ শুধু leaf account আসবে (root account না)।
     *
     * কীভাবে কাজ করে:
     * edit() যে accounts পাঠায়, সেগুলোর parent_id সব > 0 আর status Active
     * হবে — root (ASSETS / Equity / INCOME / EXPENSES) থাকবে না।
     *
     * হাতে কীভাবে check করবে:
     * Edit page-এর account dropdown-এ শুধু আসল account দেখাবে, group না।
     *
     * Entry কেমন হবে:
     * Dropdown-এ: customer / bank / cash — কোনো root group না।
     */
    public function test_d6_edit_passes_leaf_accounts_only(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D6-' . uniqid(), $customerId));

        $response = $this->get(route('settings.credit.voucher.edit', (int) $voucher->id));

        $response->assertOk();
        $accounts = $response->viewData('accounts');
        $this->assertNotEmpty($accounts);
        foreach ($accounts as $account) {
            $this->assertGreaterThan(0, (int) $account->parent_id, 'Root account passed to edit view: ' . $account->id);
            $this->assertSame('Active', $account->status);
        }
    }

    /**
     * D7. Pending ভাউচার update করলে amount বদলাবে (happy path)।
     *
     * কীভাবে কাজ করে:
     * 50,000-এর full receipt-কে update করে 30,000 partial করলে — পুরনো
     * details মুছে নতুন details বসবে, date/note বদলাবে।
     *
     * হাতে কীভাবে check করবে:
     * 1. Pending CV edit করে amount 30,000 করো, Save করো।
     * 2. Show-তে দেখো — 30,000 হয়েছে।
     *
     * Entry কেমন হবে:
     * Details: Cr Customer (SV) 30,000 + Dr Bank 30,000। Voucher নম্বর একই।
     */
    public function test_d7_update_pending_voucher_changes_amounts(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D7-' . uniqid(), $customerId));
        $voucherNo = $voucher->voucher_no;

        $data = $this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 30000],
        ], 'TEST-D7-UPDATED-' . uniqid(), $customerId);
        $data['date'] = '2025-07-20';

        $updated = $this->updateVoucher((int) $voucher->id, $data);

        $this->assertSame($voucherNo, $updated->voucher_no);
        $this->assertSame('2025-07-20', $updated->date);
        $this->assertSame(0, (int) $updated->approve);
        $details = CreditVoucherDetails::where('credit_voucher_id', $voucher->id)->get();
        $this->assertCount(2, $details);
        $this->assertEquals(30000, (float) $details->where('payment_invoice', $bill->invoice_no)->first()->credit);
        $this->assertEquals(30000, (float) $details->where('account_id', $bankId)->first()->debit);
    }

    /**
     * D8. REGRESSION (SV01790): একই full allocation দিয়ে update করলেও save হবে।
     *
     * কীভাবে কাজ করে:
     * 50,000-এর bill-এ 50,000 allocation দিয়ে update করলে save হবে।
     * পুরনো bug-এ share `payment_invoice` দিয়ে খুঁজতো বলে share 0 আসতো
     * আর "Allocation exceeds due amount" error দিতো — এখন share `invoice`
     * দিয়ে খোঁজে বলে ঠিক Due পায়।
     *
     * হাতে কীভাবে check করবে:
     * 1. 50,000-এর bill-এ 50,000 receipt-এর Pending CV বানাও।
     * 2. Edit করে কিছু না বদলে Save করো — save হবে, error আসবে না।
     *
     * Entry কেমন হবে:
     * Details আগের মতোই: Cr Customer (SV) 50,000 + Dr Bank 50,000।
     */
    public function test_d8_update_keeps_full_allocation_sv01790_regression(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D8-' . uniqid(), $customerId));

        $data = $this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D8-UPDATED-' . uniqid(), $customerId);

        $updated = $this->updateVoucher((int) $voucher->id, $data);

        $this->assertSame((int) $voucher->id, (int) $updated->id);
        $detail = CreditVoucherDetails::where('credit_voucher_id', $voucher->id)
            ->where('payment_invoice', $bill->invoice_no)->first();
        $this->assertNotNull($detail);
        $this->assertEquals(50000, (float) $detail->credit);
    }

    /**
     * D9. Approved ভাউচার update হবে না (block হবে)।
     *
     * কীভাবে কাজ করে:
     * Approved CV update করতে গেলে InvalidArgumentException আসবে
     * ("Approved voucher cannot be edited") আর details বদলাবে না।
     *
     * হাতে কীভাবে check করবে:
     * 1. একটা CV Approve করো।
     * 2. Edit করে Save করতে চাইলে error আসবে।
     *
     * Entry কেমন হবে:
     * কোনো change হবে না — আগের details-ই থাকবে।
     */
    public function test_d9_update_blocks_approved_voucher(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createApprovedVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D9-' . uniqid(), $customerId));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Approved voucher cannot be edited');

        $data = $this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 30000],
        ], 'TEST-D9-UPDATED-' . uniqid(), $customerId);
        $this->updateVoucher((int) $voucher->id, $data);
    }

    /**
     * D10. Update-এ Dr আর Cr না মিললে reject হবে (Guard 1)।
     *
     * কীভাবে কাজ করে:
     * Dr 50,000 / Cr 30,000 দিয়ে update করলে "Debit and Credit amount
     * must be equal" error আসবে।
     *
     * হাতে কীভাবে check করবে:
     * Edit-এ Dr আর Cr আলাদা টাকা দিয়ে Save করো — error আসবে।
     *
     * Entry কেমন হবে:
     * কোনো change হবে না।
     */
    public function test_d10_update_rejects_unbalanced_voucher(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D10-' . uniqid(), $customerId));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Debit and Credit amount must be equal');

        $data = $this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 30000],
        ], 'TEST-D10-UPDATED-' . uniqid(), $customerId);
        $data['debit'] = [0, 50000];
        $this->updateVoucher((int) $voucher->id, $data);
    }

    /**
     * D11. Update-এ Bank-এর balance-এর বেশি Cr করলে reject হবে (Guard 2)।
     *
     * কীভাবে কাজ করে:
     * Bank-এ Cr করলে সেই টাকা bank-এর balance-এর বেশি হতে পারবে না।
     * Balance + 1000 Cr করলে error আসবে।
     *
     * হাতে কীভাবে check করবে:
     * Edit-এ Bank-এ তার balance-এর বেশি Cr দিয়ে Save করো — error আসবে।
     *
     * Entry কেমন হবে:
     * কোনো change হবে না।
     */
    public function test_d11_update_rejects_credit_exceeding_cash_balance(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);
        $note = 'TEST-D11-' . uniqid();

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D11-' . uniqid(), $customerId));

        $balance = $this->cashBalance($bankId);
        $this->assertGreaterThanOrEqual(0, $balance, 'Bank balance is already negative — pick another bank account for this test.');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('exceeds cash/bank balance');

        $overdraw = $balance + 1000;
        $this->updateVoucher((int) $voucher->id, $this->receiptData([
            ['account' => $customerLedgerId, 'debit' => $overdraw, 'credit' => 0, 'invoice' => null],
            ['account' => $bankId, 'debit' => 0, 'credit' => $overdraw, 'invoice' => null],
        ], $note, $customerId));
    }

    /**
     * D12. Update-এ bill-এর Due-র বেশি allocation করলে reject হবে (Guard 3)।
     *
     * কীভাবে কাজ করে:
     * 50,000-এর bill-এ 60,000 allocation চাইলে error আসবে — message-এ
     * Due আর চাওয়া টাকা দুটোই দেখাবে।
     *
     * হাতে কীভাবে check করবে:
     * Edit-এ bill-এর Due-র বেশি টাকা দিয়ে Save করো — error আসবে।
     *
     * Entry কেমন হবে:
     * কোনো change হবে না — আগের 30,000-ই থাকবে।
     */
    public function test_d12_update_rejects_allocation_exceeding_due(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 30000],
        ], 'TEST-D12-' . uniqid(), $customerId));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Due is');

        $this->updateVoucher((int) $voucher->id, $this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 60000],
        ], 'TEST-D12-UPDATED-' . uniqid(), $customerId));
    }

    /**
     * D13. Update-এ SV ছাড়া অন্য bill নম্বর দিলে reject হবে।
     *
     * কীভাবে কাজ করে:
     * PV00001 (বা SV ছাড়া যেকোনো নম্বর) দিলে "Please enter a valid bill
     * number (SV...)" error আসবে।
     *
     * হাতে কীভাবে check করবে:
     * Edit-এ bill-এর জায়গায় PV নম্বর লিখে Save করো — error আসবে।
     *
     * Entry কেমন হবে:
     * কোনো change হবে না।
     */
    public function test_d13_update_rejects_non_sv_bill_number(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D13-' . uniqid(), $customerId));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Please enter a valid bill number');

        $this->updateVoucher((int) $voucher->id, $this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 10000, 'invoice' => 'PV00001'],
            ['account' => $bankId, 'debit' => 10000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-D13-UPDATED-' . uniqid(), $customerId));
    }

    /**
     * D14. Update-এ নেই এমন SV bill দিলে reject হবে।
     *
     * কীভাবে কাজ করে:
     * যে SV নম্বরের কোনো sale নেই, সেটা দিলে "Bill not found" error আসবে।
     *
     * হাতে কীভাবে check করবে:
     * Edit-এ ভুল SV নম্বর লিখে Save করো — error আসবে।
     *
     * Entry কেমন হবে:
     * কোনো change হবে না।
     */
    public function test_d14_update_rejects_unknown_sv_bill(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D14-' . uniqid(), $customerId));

        $missingSv = $this->uniqueSvNo();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Bill not found: ' . $missingSv);

        $this->updateVoucher((int) $voucher->id, $this->receiptData([
            ['account' => $customerLedgerId, 'debit' => 0, 'credit' => 10000, 'invoice' => $missingSv],
            ['account' => $bankId, 'debit' => 10000, 'credit' => 0, 'invoice' => null],
        ], 'TEST-D14-UPDATED-' . uniqid(), $customerId));
    }

    /**
     * D15. Update-এ date না দিলে validation error হবে।
     *
     * কীভাবে কাজ করে:
     * updateValidation()-এ date required — date ছাড়া payload দিলে
     * validator fail করবে, 'date' key-তে error থাকবে।
     *
     * হাতে কীভাবে check করবে:
     * Edit-এ date খালি রেখে Save করো — validation error আসবে।
     *
     * Entry কেমন হবে:
     * কোনো change হবে না।
     */
    public function test_d15_update_validation_requires_date(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D15-' . uniqid(), $customerId));

        $data = $this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D15-UPDATED-' . uniqid(), $customerId);
        unset($data['date']);

        $service = app(CreditVoucherService::class);
        $rules = $service->updateValidation($this->makeRequest($data), (int) $voucher->id);
        $validator = Validator::make($data, $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('date', $validator->errors()->toArray());
    }

    /**
     * D16. Update করলেও voucher নম্বর আর Pending status বদলাবে না।
     *
     * কীভাবে কাজ করে:
     * Amount বদলালেও voucher_no একই থাকবে, approve 0-ই থাকবে।
     *
     * হাতে কীভাবে check করবে:
     * Pending CV edit করে Save করো — নম্বর আর status একই থাকবে।
     *
     * Entry কেমন হবে:
     * Voucher নম্বর: আগেরটাই। Status: Pending।
     */
    public function test_d16_update_keeps_voucher_number_and_pending_status(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D16-' . uniqid(), $customerId));
        $voucherNo = $voucher->voucher_no;

        $updated = $this->updateVoucher((int) $voucher->id, $this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 30000],
        ], 'TEST-D16-UPDATED-' . uniqid(), $customerId));

        $this->assertSame($voucherNo, $updated->voucher_no);
        $this->assertSame(0, (int) $updated->approve);
    }

    /**
     * D17. Pending ভাউচার delete হবে (header + details)।
     *
     * কীভাবে কাজ করে:
     * Pending CV delete করলে ভাউচার, তার details — সব মুছে যাবে।
     *
     * হাতে কীভাবে check করবে:
     * 1. একটা Pending CV বানাও।
     * 2. List থেকে Delete করো — ভাউচার আর থাকবে না।
     *
     * Entry কেমন হবে:
     * credit_vouchers + credit_voucher_details — দুই জায়গা থেকেই row যাবে।
     */
    public function test_d17_destroy_deletes_pending_voucher(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createPendingVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D17-' . uniqid(), $customerId));
        $voucherId = (int) $voucher->id;

        $this->assertSame(2, CreditVoucherDetails::where('credit_voucher_id', $voucherId)->count());

        $response = $this->get(route('settings.credit.voucher.destroy', $voucherId));

        $response->assertOk();
        $this->assertNull(CreditVoucher::find($voucherId));
        $this->assertSame(0, CreditVoucherDetails::where('credit_voucher_id', $voucherId)->count());
        $this->assertSame(0, $this->atForVoucher($voucherId)->count());
    }

    /**
     * D18. Approved ভাউচার delete হবে না (business rule)।
     *
     * কীভাবে কাজ করে:
     * Approved CV delete করতে গেলে ভাউচার, details, AT entry — কিছুই
     * মুছবে না। এটাই নিয়ম: Approved ভাউচার কখনো delete করা যাবে না।
     *
     * NOTE: এই test এখন FAIL করবে — destroy()-এ এখনো approved guard নেই।
     * Guard বসাতে হবে: repo destroy()-এ approved হলে throw করবে, আর
     * controller destroy() সেটা catch করে error response দেবে (throw না
     * ধরলে page 500 হবে)।
     *
     * হাতে কীভাবে check করবে:
     * 1. একটা CV Approve করো।
     * 2. Delete করতে চাইলে error আসবে, ভাউচার থেকে যাবে।
     *
     * Entry কেমন হবে:
     * কোনো row মুছবে না — ভাউচার, details, AT সব আগের মতো থাকবে।
     */
   public function test_d18_destroy_blocks_approved_voucher(): void
    {
        $this->loginAsFirstUser();
        [$customerId, $bills] = $this->pickThreeSales();
        $customerLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($customerLedgerId);

        $bill = $this->makeSale($customerId, $customerLedgerId, 50000, 'Due');
        $voucher = $this->createApprovedVoucher($this->billReceiptData($customerLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => 50000],
        ], 'TEST-D18-' . uniqid(), $customerId));
        $voucherId = (int) $voucher->id;

        // Destroy-এর আগের অবস্থা ধরে নাও (hardcode 2 না — যা আছে তাই)।
        $atCount = $this->atForVoucher($voucherId)->count();
        $detailCount = CreditVoucherDetails::where('credit_voucher_id', $voucherId)->count();
        $this->assertGreaterThan(0, $atCount, 'Approve-এর পর AT entry থাকতে হবে।');
        $this->assertGreaterThan(0, $detailCount, 'Voucher-এর details থাকতে হবে।');

        // Destroy ডাকো — approved হলে delete হবে না।
        // Guard throw করলে আর controller সেটা catch না করলে এখানে exception
        // আসতে পারে — সেটা ধরে নাও, কারণ delete block করাই আসল কথা।
        try {
            $this->get(route('settings.credit.voucher.destroy', $voucherId));
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Approved', $e->getMessage());
        }

        // ভাউচার, details, AT — সব আগের মতো থাকতে হবে।
        $this->assertNotNull(CreditVoucher::find($voucherId), 'Approved voucher must never be deleted.');
        $this->assertSame($detailCount, CreditVoucherDetails::where('credit_voucher_id', $voucherId)->count());
        $this->assertSame($atCount, $this->atForVoucher($voucherId)->count());
    }
    // php artisan test --filter CreditVoucherFullTest 
}
