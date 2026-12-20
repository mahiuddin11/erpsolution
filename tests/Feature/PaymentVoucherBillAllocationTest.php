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
use Tests\TestCase;

/**
 * Payment Voucher — Bill-wise allocation test.
 *
 * যাচাই করে:
 *  ১. ৩টা Purchase বিলের বিপরীতে ১টা Payment Voucher — শেষ বিলে Partial, Due থাকে।
 *  ২. Dr মোট != Cr মোট হলে ভাউচার সেভ হয় না।
 *  ৩. কোনো বিলে তার Due-র চেয়ে বেশি allocation দিলে সেভ হয় না।
 *  ৪. প্রথম পেমেন্টের পর বাকি Due-র চেয়ে বেশি দ্বিতীয় পেমেন্ট দিলে সেভ হয় না;
 *     ঠিক বাকি টাকাটা দিলে Due ০ হয়।
 *
 * চালানো: php artisan test --filter=PaymentVoucherBillAllocationTest
 * DB: DatabaseTransactions — সব change টেস্ট শেষে rollback হয়, আসল ডাটা নষ্ট হয় না।
 * তবে .env-এর DB যেন LOCAL / TEST কপির হয় — LIVE-এ কখনো চালাবে না।
 * Fixture: একই supplier-এর ৩টা বিল আগে থাকলে সেগুলো ব্যবহার করে, না থাকলে
 * টেস্ট নিজেই ৩টা fixture বিল বানায় (৩০,০০০ / ৪০,০০০ / ৫০,০০০) — rollback-এ মুছে যায়।
 *
 * বর্তমান কোডে (2026-11-10) store()-এ Dr=Cr চেক নেই, allocation চেক নেই,
 * আর catch-এ dd() আছে। তাই এখন শুধু টেস্ট ১ পাস করবে, ২-৪ ফেল করবে
 * (ভাউচার সেভ হয়ে যাবে — এটাই প্রমাণ যে চেকটা নেই)।
 * guard-snippet.txt-এর Edit A + B বসানোর পর ৪টাই পাস করবে।
 */
class PaymentVoucherBillAllocationTest extends TestCase
{
    use DatabaseTransactions;

    private function loginAsFirstUser(): void
    {
        $user = User::orderBy('id')->first();
        $this->assertNotNull($user, 'কোনো User পাওয়া যায়নি — অন্তত ১ জন User থাকতে হবে।');
        $this->actingAs($user);
    }

    /**
     * একই supplier-এর ৩টা Purchase বিল নেয় — আগে থাকলে সেগুলোই ব্যবহার করে,
     * না থাকলে টেস্টের ভেতরেই ৩টা fixture বিল বানায় (DatabaseTransactions-এ
     * টেস্ট শেষে rollback হয়ে যাবে, আসল ডাটায় কিছু থাকবে না)।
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

        // আগে থেকে ৩টা বিল নেই — fixture বানাও।
        $supplierId = (int) \App\Models\Supplier::orderBy('id')->value('id');
        $this->assertGreaterThan(0, $supplierId, 'কোনো Supplier-ই পাওয়া যায়নি — অন্তত ১ জন Supplier থাকতে হবে।');

        // Supplier লেজার: Accounts Payable (16)-এর নিচে প্রথম Active অ্যাকাউন্ট।
        $supplierLedgerId = (int) ChartOfAccount::where('parent_id', 16)
            ->where('status', 'Active')
            ->orderBy('id')
            ->value('id');
        $this->assertGreaterThan(0, $supplierLedgerId, 'Accounts Payable (parent 16)-এর নিচে কোনো Active অ্যাকাউন্ট পাওয়া যায়নি।');

        $tag = 'TEST-' . uniqid();
        $totals = [30000, 40000, 50000];
        foreach ($totals as $i => $total) {
            \Illuminate\Support\Facades\DB::table('purchases')->insert([
                'date' => now()->format('Y-m-d'),
                'supplier_id' => $supplierId,
                'type' => 'Branch',
                'project_id' => 0,
                'branch_id' => 0,
                'invoice_no' => $tag . '-PUR-' . ($i + 1),
                'custom_invoice' => $tag . '-CUST-' . ($i + 1),
                'grand_total' => $total,
                'ledger_id' => $supplierLedgerId,
                'status' => 'Active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $bills = Purchases::query()
            ->where('invoice_no', 'like', $tag . '-%')
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $bills);

        return [$supplierId, $bills];
    }

    private function bankAccountId(int $excludeId): int
    {
        // 6 = CASH AND CASH EQUIVALENTS — তার নিচে প্রথম Active অ্যাকাউন্ট।
        $bank = ChartOfAccount::where('parent_id', 6)
            ->where('status', 'Active')
            ->where('id', '!=', $excludeId)
            ->first();

        if (! $bank) {
            $bank = ChartOfAccount::where('status', 'Active')
                ->where('id', '!=', $excludeId)
                ->first();
        }

        $this->assertNotNull($bank, 'কোনো Bank/Cash অ্যাকাউন্ট পাওয়া যায়নি।');

        return (int) $bank->id;
    }

    /** বিলের Due = grand_total − ওই বিলে type-5 (Payment Voucher) দিয়ে যা দেওয়া হয়েছে। */
    private function billDue(string $invoiceNo): float
    {
        $bill = Purchases::where('invoice_no', $invoiceNo)->firstOrFail();
        $paid = (float) AccountTransaction::where('payment_invoice', $invoiceNo)
            ->where('type', 5)
            ->sum('debit');

        return round((float) $bill->grand_total - $paid, 2);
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

    private function paymentData(int $supplierId, int $supplierLedgerId, int $bankId, array $allocations, string $note): array
    {
        // $allocations = [['invoice' => 'PUR-001', 'amount' => 30000], ...]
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

        // শেষ লাইন: Bank/Cash — Cr = মোট পেমেন্ট।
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
        ];
    }

    /** ১. Happy path: ৩ বিল, শেষ বিলে Partial — Due থাকে। */
    public function test_balanced_payment_against_three_bills_partial_on_last(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();

        $b1 = (float) $bills[0]->grand_total;
        $b2 = (float) $bills[1]->grand_total;
        $b3 = (float) $bills[2]->grand_total;
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        // শেষ বিলের অর্ধেক দেবো — Partial হবে, Due থাকবে।
        $partial = round($b3 / 2, 2);
        $this->assertGreaterThan(0, $partial, '৩য় বিলের টাকা এত ছোট যে Partial পরীক্ষা করা যাবে না।');
        $payment = $b1 + $b2 + $partial;

        $voucher = $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bills[0]->invoice_no, 'amount' => $b1],
            ['invoice' => $bills[1]->invoice_no, 'amount' => $b2],
            ['invoice' => $bills[2]->invoice_no, 'amount' => $partial],
        ], 'TEST-BILL-ALLOC-' . uniqid()));

        $this->assertNotNull($voucher->id);

        // Details-এ Dr মোট = Cr মোট।
        $this->assertEqualsWithDelta($payment, (float) $voucher->details()->sum('debit'), 0.01);
        $this->assertEqualsWithDelta($payment, (float) $voucher->details()->sum('credit'), 0.01);

        $this->approveVoucher((int) $voucher->id);

        // Approve-এর পর AccountTransaction-এ Dr = Cr, payment_invoice ঠিক আছে।
        $at = AccountTransaction::where('type', 5)->where('table_id', $voucher->id)->get();
        $this->assertCount(4, $at);
        $this->assertEqualsWithDelta($payment, (float) $at->sum('debit'), 0.01);
        $this->assertEqualsWithDelta($payment, (float) $at->sum('credit'), 0.01);
        $this->assertEqualsCanonicalizing(
            [$bills[0]->invoice_no, $bills[1]->invoice_no, $bills[2]->invoice_no],
            $at->whereNotNull('payment_invoice')->pluck('payment_invoice')->values()->all()
        );

        // Due: ১ম-২য় বিল ০, ৩য় বিলে অর্ধেক বাকি।
        $this->assertEqualsWithDelta(0, $this->billDue($bills[0]->invoice_no), 0.01);
        $this->assertEqualsWithDelta(0, $this->billDue($bills[1]->invoice_no), 0.01);
        $this->assertEqualsWithDelta($b3 - $partial, $this->billDue($bills[2]->invoice_no), 0.01);
    }

    /** ২. Dr != Cr হলে ভাউচার সেভ হবে না। */
    public function test_unbalanced_voucher_is_rejected(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-UNBALANCED-' . uniqid();

        $this->expectException(\InvalidArgumentException::class);

        // Dr ১,০০,০০০ / Cr ৯০,০০০ — বিলের allocation ছাড়া, শুধু ব্যালান্স চেক।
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
        ]);

        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /** ৩. এক বিলে তার Due-র চেয়ে বেশি allocation দিলে সেভ হবে না। */
    public function test_over_allocation_on_single_bill_is_rejected(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);
        $note = 'TEST-OVERALLOC-' . uniqid();

        $due = $this->billDue($bills[0]->invoice_no);
        $this->assertGreaterThan(0, $due);

        $this->expectException(\InvalidArgumentException::class);

        $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bills[0]->invoice_no, 'amount' => $due + 1000],
        ], $note));

        $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note]);
    }

    /** ৪. বাকি Due-র চেয়ে বেশি ২য় পেমেন্ট হবে না; ঠিক বাকিটা দিলে Due ০। */
    public function test_second_payment_cannot_exceed_remaining_due(): void
    {
        $this->loginAsFirstUser();
        [$supplierId, $bills] = $this->pickThreeBills();
        $supplierLedgerId = (int) $bills[0]->ledger_id;
        $bankId = $this->bankAccountId($supplierLedgerId);

        $bill = $bills[2];
        $total = (float) $bill->grand_total;
        $firstPay = round($total / 2, 2);
        $this->assertGreaterThan(0, $firstPay);

        // ১ম পেমেন্ট: অর্ধেক।
        $v1 = $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => $firstPay],
        ], 'TEST-PART1-' . uniqid()));
        $this->approveVoucher((int) $v1->id);
        $remaining = $this->billDue($bill->invoice_no);
        $this->assertEqualsWithDelta($total - $firstPay, $remaining, 0.01);

        // ২য় পেমেন্ট বাকির চেয়ে বেশি চাইলে reject হবে।
        $note2 = 'TEST-PART2-OVER-' . uniqid();
        try {
            $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
                ['invoice' => $bill->invoice_no, 'amount' => $remaining + 1000],
            ], $note2));
            $this->fail('বাকি Due-র চেয়ে বেশি পেমেন্ট সেভ হয়ে গেল — reject হওয়ার কথা ছিল।');
        } catch (\InvalidArgumentException $e) {
            $this->assertDatabaseMissing('dabit_vouchers', ['note' => $note2]);
        }

        // ঠিক বাকিটা দিলে Due ০।
        $v3 = $this->storeVoucher($this->paymentData($supplierId, $supplierLedgerId, $bankId, [
            ['invoice' => $bill->invoice_no, 'amount' => $remaining],
        ], 'TEST-PART2-EXACT-' . uniqid()));
        $this->approveVoucher((int) $v3->id);
        $this->assertEqualsWithDelta(0, $this->billDue($bill->invoice_no), 0.01);
    }
}