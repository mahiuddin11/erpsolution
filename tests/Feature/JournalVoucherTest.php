<?php


namespace Tests\Feature;

use App\Http\Controllers\Backend\Settings\DabitVoucherController;
use App\Http\Controllers\Backend\Settings\JournalVoucherController;
use App\Models\AccountTransaction;
use App\Models\Branch;
use App\Models\ChartOfAccount;
use App\Models\JournalVoucher;
use App\Models\JournalVoucherDetails;
use App\Models\User;
use App\Repositories\Settings\JournalVoucherRepositories;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class JournalVoucherTest extends TestCase
{
    use DatabaseTransactions;

    /** @var \App\Models\User */
    private $testUser;

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function loginAsFirstUser(): void
    {
        $user = User::orderBy('id')->first();
        $this->assertNotNull($user, 'No User found — at least 1 User is required.');
        $this->testUser = $user;
        $this->actingAs($user);
    }

    /**
     * নাম + parent দিয়ে account খুঁজবে, না থাকলে নতুন বানাবে।
     * (Contra/CV test-এর accountByNameOrCreate-এর মতো — random 10-char
     * unique_identifier + accountable_type '' + accountable_id 0।)
     */
    private function accountByNameOrCreate(string $name, int $parentId, string $balanceType = 'debit', float $opening = 0, int $billByBill = 0): int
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

        return (int) DB::table('chart_of_accounts')->insertGetId([
            'accountCode' => $code,
            'account_code' => $code,
            'account_name' => $name,
            'parent_id' => $parentId,
            'branch_id' => 0,
            'status' => 'Active',
            'opening_balance' => $opening,
            'balance_type' => $balanceType,
            'bill_by_bill' => $billByBill,
            'unique_identifier' => $uniqueId,
            'accountable_type' => '',
            'accountable_id' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Test Stock in Hand (Current Assets)। */
    private function testStockInHand(): int
    {
        return $this->accountByNameOrCreate('TEST Stock in Hand', 3);
    }

    /** Test Stock Adjustment (Current Assets)। */
    private function testStockAdjustment(): int
    {
        return $this->accountByNameOrCreate('TEST Stock Adjustment', 3);
    }

    /** Test Profit & Loss (Equity)। */
    private function testProfitLoss(): int
    {
        return $this->accountByNameOrCreate('TEST Profit and Loss', 10);
    }

    /** Test Retained Earnings (Equity)। */
    private function testRetainedEarnings(): int
    {
        return $this->accountByNameOrCreate('TEST Retained Earnings', 10, 'credit');
    }

    /** Test Depreciation Expense (Indirect Expenses)। */
    private function testDepreciationExpense(): int
    {
        return $this->accountByNameOrCreate('TEST Depreciation Expense', 23);
    }

    /** Test Accumulated Depreciation (Fixed Asset, credit balance)। */
    private function testAccumDepreciation(): int
    {
        return $this->accountByNameOrCreate('TEST Accumulated Depreciation', 2, 'credit');
    }

    /** Test Salary and Allowance (Direct Expenses)। */
    private function testSalaryExpense(): int
    {
        return $this->accountByNameOrCreate('TEST Salary and Allowance', 22);
    }

    /** Test Salary Payable (Current Liabilities, credit balance)। */
    private function testSalaryPayable(): int
    {
        return $this->accountByNameOrCreate('TEST Salary Payable', 15, 'credit');
    }

    /** Test Prepaid Insurance (Current Assets)। */
    private function testPrepaidInsurance(): int
    {
        return $this->accountByNameOrCreate('TEST Prepaid Insurance', 3);
    }

    /** Test Insurance Expense (Indirect Expenses)। */
    private function testInsuranceExpense(): int
    {
        return $this->accountByNameOrCreate('TEST Insurance Expense', 23);
    }

    /** Test Provision Expense (Indirect Expenses)। */
    private function testProvisionExpense(): int
    {
        return $this->accountByNameOrCreate('TEST Provision Expense', 23);
    }

    /** Test Provision for Bad Debts (Current Liabilities, credit balance)। */
    private function testProvisionBadDebts(): int
    {
        return $this->accountByNameOrCreate('TEST Provision for Bad Debts', 15, 'credit');
    }

    /** Test Bad Debts Written Off (Indirect Expenses)। */
    private function testBadDebts(): int
    {
        return $this->accountByNameOrCreate('TEST Bad Debts Written Off', 23);
    }

    /** Test Customer AR (Accounts Receivable, bill-by-bill)। */
    private function testCustomerAr(): int
    {
        return $this->accountByNameOrCreate('TEST Customer AR', 5, 'debit', 0, 1);
    }

    /** Test Interest Expense (Indirect Expenses)। */
    private function testInterestExpense(): int
    {
        return $this->accountByNameOrCreate('TEST Interest Expense', 23);
    }

    /** Test Interest Payable (Current Liabilities, credit balance)। */
    private function testInterestPayable(): int
    {
        return $this->accountByNameOrCreate('TEST Interest Payable', 15, 'credit');
    }

    /** Test Advance account (Advance, bill-by-bill — 1419-এর মতো)। */
    private function testAdvanceAccount(): int
    {
        return $this->accountByNameOrCreate('TEST Advance to Employee', 4, 'debit', 0, 1);
    }

    /** Test Cash in Hand (Cash and Cash Equivalents)। */
    private function testCashAccount(): int
    {
        return $this->accountByNameOrCreate('TEST Cash in Hand', 6);
    }

    /** Test Capital (Equity, credit balance)। */
    private function testCapitalAccount(): int
    {
        return $this->accountByNameOrCreate('TEST Capital', 10, 'credit');
    }

    /** Test Service Revenue (Direct Income)। */
    private function testServiceRevenue(): int
    {
        return $this->accountByNameOrCreate('TEST Service Revenue', 19);
    }

    /** Test Input VAT (Current Assets)। */
    private function testVatInput(): int
    {
        return $this->accountByNameOrCreate('TEST Input VAT', 3);
    }

    /** Test Output VAT (Current Liabilities, credit balance)। */
    private function testVatOutput(): int
    {
        return $this->accountByNameOrCreate('TEST Output VAT', 15, 'credit');
    }

    /** Test VAT Payable (Current Liabilities, credit balance)। */
    private function testVatPayable(): int
    {
        return $this->accountByNameOrCreate('TEST VAT Payable', 15, 'credit');
    }

    /** Test TDS Payable (Current Liabilities, credit balance)। */
    private function testTdsPayable(): int
    {
        return $this->accountByNameOrCreate('TEST TDS Payable', 15, 'credit');
    }

    /** Test Supplier AP (Accounts Payable, credit balance)। */
    private function testSupplierAp(): int
    {
        return $this->accountByNameOrCreate('TEST Supplier AP', 16, 'credit');
    }

    /** Test Exchange Loss (Indirect Expenses)। */
    private function testExchangeLoss(): int
    {
        return $this->accountByNameOrCreate('TEST Exchange Loss', 23);
    }

    /** Test Machinery (Fixed Assets)। */
    private function testMachinery(): int
    {
        return $this->accountByNameOrCreate('TEST Machinery', 2);
    }

    /** Test Gain on Sale of Asset (Indirect Income)। */
    private function testGainOnSale(): int
    {
        return $this->accountByNameOrCreate('TEST Gain on Sale of Asset', 20);
    }

    /** Test Bad Debts Recovered (Indirect Income)। */
    private function testBadDebtsRecovered(): int
    {
        return $this->accountByNameOrCreate('TEST Bad Debts Recovered', 20);
    }

    /** Test Accrued Income (Current Assets)। */
    private function testAccruedIncome(): int
    {
        return $this->accountByNameOrCreate('TEST Accrued Income', 3);
    }

    /** Test Unearned Revenue (Current Liabilities, credit balance)। */
    private function testUnearnedRevenue(): int
    {
        return $this->accountByNameOrCreate('TEST Unearned Revenue', 15, 'credit');
    }

    /** Test Bank Charges (Indirect Expenses)। */
    private function testBankCharges(): int
    {
        return $this->accountByNameOrCreate('TEST Bank Charges', 23);
    }

    /**
     * Account-এর বর্তমান balance: opening + Dr − Cr।
     * (Contra test-এর accountBalance-এর মতো।)
     */
    private function accountBalance(int $accountId): float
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

    /**
     * DV advance seed করা (AT row সরাসরি ঢোকানো — DV repo দিয়ে নয়):
     * Dr advance account / Cr cash, type 5, payment_invoice NULL।
     * (Contra test-এর topUpCash-এর মতো — rolled back হবে।)
     */

    private function seedDvAdvance(int $accountId, int $cashAccountId, string $invoice, float $amount): void
    {
        $today = now()->format('Y-m-d');
        $by = $this->testUser ? (int) $this->testUser->id : 1;
        AccountTransaction::create([
            'invoice' => $invoice,
            'table_id' => 900000 + random_int(1, 9999),
            'account_id' => $accountId,
            'type' => 5,
            'debit' => $amount,
            'credit' => null,
            'payment_invoice' => null,
            'voucher_date' => $today,
            'created_at' => $today,
            'remark' => 'TEST DV advance (rolled back)',
            'created_by' => $by,
        ]);
        AccountTransaction::create([
            'invoice' => $invoice,
            'table_id' => 900000 + random_int(1, 9999),
            'account_id' => $cashAccountId,
            'type' => 5,
            'debit' => null,
            'credit' => $amount,
            'payment_invoice' => null,
            'voucher_date' => $today,
            'created_at' => $today,
            'remark' => 'TEST DV advance (rolled back)',
            'created_by' => $by,
        ]);
    }

    private function makeRequest(array $data): Request
    {
        return Request::create('/__test__', 'POST', $data);
    }

    private function uniqueJvNo(): string
    {
        return 'TST' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
    }

    /**
     * JV form data বানানো।
     * lines = [['account'=>id, 'debit'=>50000, 'credit'=>null, 'invoice'=>null,
     *           'cost_center'=>'', 'branch'=>null, 'project'=>null], ...]
     * (debit/credit-এর একটা null থাকবে — blade-ও একটাই পাঠায়।)
     */
    private function jvData(array $lines, ?string $note = null): array
    {
        $data = [
            'invoice_no' => $this->uniqueJvNo(),
            'date' => now()->format('Y-m-d'),
            'note' => $note ?? 'TEST journal voucher',
            'account_id' => [],
            'debit' => [],
            'credit' => [],
            'payment_invoice' => [],
            'cost_center_type' => [],
            'branch_id' => [],
            'project_id' => [],
            'supplier_id' => null,
            'customer_id' => null,
            'employee_id' => null,
        ];
        foreach ($lines as $line) {
            $data['account_id'][] = $line['account'];
            $data['debit'][] = $line['debit'] ?? null;
            $data['credit'][] = $line['credit'] ?? null;
            $data['payment_invoice'][] = $line['invoice'] ?? null;
            $data['cost_center_type'][] = $line['cost_center'] ?? '';
            $data['branch_id'][] = $line['branch'] ?? null;
            $data['project_id'][] = $line['project'] ?? null;
        }

        return $data;
    }

    /**
     * Repo দিয়ে JV বানানো।
     * NOTE (2026-11-30 safe fix): store() এখন model return করে
     * (আগে শেষ AT row-র array return করতো)। তবু created JV-টা latest
     * id দিয়ে খুঁজে নেওয়া হয় — test-এর flow একই থাকে।
     */
    private function createJv(array $data): JournalVoucher
    {
        $repo = app(JournalVoucherRepositories::class);
        $repo->store($this->makeRequest($data));
        $voucher = JournalVoucher::latest('id')->first();
        $this->assertNotNull($voucher, 'store() should create a JournalVoucher.');

        return $voucher;
    }

    /** একটা detail-এর AT rows (type 8, table_id = detail id)। */
    private function atForDetail(int $detailId)
    {
        return AccountTransaction::where('type', 8)->where('table_id', $detailId)->orderBy('id')->get();
    }

    /**
     * একটা JV-র posting ঠিক আছে কিনা check করা:
     * details (account/debit/credit/payment_invoice) + প্রতি detail-এ
     * ঠিক 1টা AT row (type 8, table_id = detail id) + Dr = Cr।
     */
    private function assertJvPosting(int $voucherId, array $expectedLines): void
    {
        $details = JournalVoucherDetails::where('journal_voucher_id', $voucherId)->orderBy('id')->get();
        $this->assertCount(count($expectedLines), $details, 'Detail row count mismatch.');

        $totalDr = 0;
        $totalCr = 0;
        foreach ($details as $i => $detail) {
            $exp = $expectedLines[$i];
            $this->assertEquals($exp['account'], (int) $detail->account_id, "Detail #{$i} account mismatch.");
            $this->assertEqualsWithDelta((float) ($exp['debit'] ?? 0), (float) ($detail->debit ?? 0), 0.01, "Detail #{$i} debit mismatch.");
            $this->assertEqualsWithDelta((float) ($exp['credit'] ?? 0), (float) ($detail->credit ?? 0), 0.01, "Detail #{$i} credit mismatch.");
            $this->assertEquals($exp['invoice'] ?? null, $detail->payment_invoice, "Detail #{$i} payment_invoice mismatch.");
            $totalDr += (float) ($detail->debit ?? 0);
            $totalCr += (float) ($detail->credit ?? 0);

            // JV-তে প্রতি detail-এ 1টা AT row (debit + credit একই row-তে)।
            $at = $this->atForDetail((int) $detail->id);
            $this->assertCount(1, $at, "Detail #{$i} should have exactly 1 AT row.");
            $row = $at->first();
            $this->assertEquals($exp['account'], (int) $row->account_id, "AT #{$i} account mismatch.");
            $this->assertEqualsWithDelta((float) ($exp['debit'] ?? 0), (float) ($row->debit ?? 0), 0.01, "AT #{$i} debit mismatch.");
            $this->assertEqualsWithDelta((float) ($exp['credit'] ?? 0), (float) ($row->credit ?? 0), 0.01, "AT #{$i} credit mismatch.");
            $this->assertEquals($exp['invoice'] ?? null, $row->payment_invoice, "AT #{$i} payment_invoice mismatch.");
            $this->assertNotEmpty($row->voucher_date, "AT #{$i} voucher_date should be set.");
        }
        $this->assertEqualsWithDelta($totalDr, $totalCr, 0.01, 'JV must balance: total Dr = total Cr.');
    }

    /**
     * checkBillByBill-কে সরাসরি call করা (context=journal) —
     * JV form-এ account select করলে dropdown-এ যা আসবে সেটাই।
     * Returns: decoded JSON array।
     */
    private function billByBillForJournal(int $accountId): array
    {
        $controller = app(DabitVoucherController::class);
        $response = $controller->checkBillByBill(
            Request::create('/__test__', 'GET', ['account_id' => $accountId, 'context' => 'journal'])
        );
        $data = json_decode($response->getContent(), true);
        $this->assertIsArray($data, 'checkBillByBill should return JSON.');

        return $data;
    }


    // ==================================================================
    // Section A — Store: professional ERP-র 12 scenario + advance adjustment (A1–A13)
    // বর্তমান code-এ সব PASS করা উচিত (main flow ঠিক আছে)।
    // ==================================================================

    /**
     * A1. Stock adjustment (J1–J5-এর মতো):
     * Dr Stock in Hand 50,000 / Cr Stock Adjustment 50,000।
     * ঠিক হলে: 2 detail + 2 AT row (type 8), Dr = Cr।
     */
    public function test_a1_stock_adjustment(): void
    {
        $this->loginAsFirstUser();
        $stock = $this->testStockInHand();
        $adjustment = $this->testStockAdjustment();

        $voucher = $this->createJv($this->jvData([
            ['account' => $stock, 'debit' => 50000, 'credit' => null],
            ['account' => $adjustment, 'debit' => null, 'credit' => 50000],
        ], 'TEST stock adjustment'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $stock, 'debit' => 50000, 'credit' => null],
            ['account' => $adjustment, 'debit' => null, 'credit' => 50000],
        ]);
        $this->assertEqualsWithDelta(50000, $this->accountBalance($stock), 0.01);
    }

    /**
     * A2. Year-end closing (C1/C2-এর মতো):
     * Dr Profit & Loss 69,815,020.51 / Cr Retained Earnings 69,815,020.51।
     * (2024-এর আসল closing profit-এর amount — JV06033/C1-এর মতো।)
     */
    public function test_a2_year_end_closing(): void
    {
        $this->loginAsFirstUser();
        $pnl = $this->testProfitLoss();
        $re = $this->testRetainedEarnings();

        $voucher = $this->createJv($this->jvData([
            ['account' => $pnl, 'debit' => 69815020.51, 'credit' => null],
            ['account' => $re, 'debit' => null, 'credit' => 69815020.51],
        ], 'TEST year-end closing'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $pnl, 'debit' => 69815020.51, 'credit' => null],
            ['account' => $re, 'debit' => null, 'credit' => 69815020.51],
        ]);
    }

    /**
     * A3. Depreciation:
     * Dr Depreciation Expense 120,000 / Cr Accumulated Depreciation 120,000।
     */
    public function test_a3_depreciation(): void
    {
        $this->loginAsFirstUser();
        $expense = $this->testDepreciationExpense();
        $accum = $this->testAccumDepreciation();

        $voucher = $this->createJv($this->jvData([
            ['account' => $expense, 'debit' => 120000, 'credit' => null],
            ['account' => $accum, 'debit' => null, 'credit' => 120000],
        ], 'TEST depreciation'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $expense, 'debit' => 120000, 'credit' => null],
            ['account' => $accum, 'debit' => null, 'credit' => 120000],
        ]);
    }

    /**
     * A4. Accrual — মাস শেষে বেতন বকেয়া:
     * Dr Salary and Allowance 850,000 / Cr Salary Payable 850,000।
     * (Cash যায়নি — শুধু বকেয়া হিসাব, JV-ই ঠিক জায়গা।)
     */
    public function test_a4_salary_accrual(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $payable = $this->testSalaryPayable();

        $voucher = $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 850000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 850000],
        ], 'TEST salary accrual'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $salary, 'debit' => 850000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 850000],
        ]);
        $this->assertEqualsWithDelta(-850000, $this->accountBalance($payable), 0.01);
    }

    /**
     * A5. Prepaid adjustment — অগ্রিম insurance-এর এক মাসের খরচ:
     * Dr Insurance Expense 240,000 / Cr Prepaid Insurance 240,000।
     */
    public function test_a5_prepaid_adjustment(): void
    {
        $this->loginAsFirstUser();
        $expense = $this->testInsuranceExpense();
        $prepaid = $this->testPrepaidInsurance();

        $voucher = $this->createJv($this->jvData([
            ['account' => $expense, 'debit' => 240000, 'credit' => null],
            ['account' => $prepaid, 'debit' => null, 'credit' => 240000],
        ], 'TEST prepaid adjustment'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $expense, 'debit' => 240000, 'credit' => null],
            ['account' => $prepaid, 'debit' => null, 'credit' => 240000],
        ]);
    }

    /**
     * A6. Correction / reversal — ভুল entry উল্টানো:
     * ভুলে Dr হয়েছিল এমন একটা entry-কে উল্টো direction-এ JV দিয়ে ঠিক করা।
     * Dr Provision 15,000 / Cr Salary 15,000 (ভুলটা reverse করা)।
     */
    public function test_a6_correction_reversal(): void
    {
        $this->loginAsFirstUser();
        $provision = $this->testProvisionExpense();
        $salary = $this->testSalaryExpense();

        $voucher = $this->createJv($this->jvData([
            ['account' => $provision, 'debit' => 15000, 'credit' => null],
            ['account' => $salary, 'debit' => null, 'credit' => 15000],
        ], 'TEST correction reversal'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $provision, 'debit' => 15000, 'credit' => null],
            ['account' => $salary, 'debit' => null, 'credit' => 15000],
        ]);
    }

    /**
     * A7. Provision — সন্দেহজনক পাওনার জন্য provision:
     * Dr Provision Expense 250,000 / Cr Provision for Bad Debts 250,000।
     */
    public function test_a7_provision_for_bad_debts(): void
    {
        $this->loginAsFirstUser();
        $expense = $this->testProvisionExpense();
        $provision = $this->testProvisionBadDebts();

        $voucher = $this->createJv($this->jvData([
            ['account' => $expense, 'debit' => 250000, 'credit' => null],
            ['account' => $provision, 'debit' => null, 'credit' => 250000],
        ], 'TEST provision'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $expense, 'debit' => 250000, 'credit' => null],
            ['account' => $provision, 'debit' => null, 'credit' => 250000],
        ]);
    }

    /**
     * A8. Write-off — আদায় হবে না এমন customer-এর পাওনা বাদ:
     * Dr Bad Debts Written Off 45,000 / Cr Customer AR 45,000।
     */
    public function test_a8_write_off_uncollectible(): void
    {
        $this->loginAsFirstUser();
        $badDebts = $this->testBadDebts();
        $customer = $this->testCustomerAr();

        $voucher = $this->createJv($this->jvData([
            ['account' => $badDebts, 'debit' => 45000, 'credit' => null],
            ['account' => $customer, 'debit' => null, 'credit' => 45000],
        ], 'TEST write-off'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $badDebts, 'debit' => 45000, 'credit' => null],
            ['account' => $customer, 'debit' => null, 'credit' => 45000],
        ]);
    }

    /**
     * A9. Reclassification — এক head থেকে আরেক head-এ সরানো:
     * Dr New Head 100,000 / Cr Old Head 100,000 (amount একই, শুধু জায়গা বদল)।
     */
    public function test_a9_reclassification(): void
    {
        $this->loginAsFirstUser();
        $newHead = $this->accountByNameOrCreate('TEST New Head', 3);
        $oldHead = $this->accountByNameOrCreate('TEST Old Head', 3);

        $voucher = $this->createJv($this->jvData([
            ['account' => $newHead, 'debit' => 100000, 'credit' => null],
            ['account' => $oldHead, 'debit' => null, 'credit' => 100000],
        ], 'TEST reclassification'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $newHead, 'debit' => 100000, 'credit' => null],
            ['account' => $oldHead, 'debit' => null, 'credit' => 100000],
        ]);
    }

    /**
     * A10. Interest accrual — বকেয়া সুদ:
     * Dr Interest Expense 75,000 / Cr Interest Payable 75,000।
     */
    public function test_a10_interest_accrual(): void
    {
        $this->loginAsFirstUser();
        $expense = $this->testInterestExpense();
        $payable = $this->testInterestPayable();

        $voucher = $this->createJv($this->jvData([
            ['account' => $expense, 'debit' => 75000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 75000],
        ], 'TEST interest accrual'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $expense, 'debit' => 75000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 75000],
        ]);
    }

    /**
     * A11. Inter-branch adjustment — এক JV-তে দুই branch-এর line:
     * Dr Salary (branch) 200,000 / Cr Salary Payable (branch) 200,000।
     * ঠিক হলে: details + AT row — দুই জায়গাতেই branch_id বসবে।
     */
    public function test_a11_inter_branch_adjustment(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $payable = $this->testSalaryPayable();
        $branchId = (int) Branch::where('status', 'Active')->value('id');
        $this->assertTrue($branchId > 0, 'At least 1 Active Branch is required.');

        $voucher = $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 200000, 'credit' => null, 'cost_center' => 'branch', 'branch' => $branchId],
            ['account' => $payable, 'debit' => null, 'credit' => 200000, 'cost_center' => 'branch', 'branch' => $branchId],
        ], 'TEST inter-branch adjustment'));

        $details = JournalVoucherDetails::where('journal_voucher_id', (int) $voucher->id)->orderBy('id')->get();
        $this->assertCount(2, $details);
        foreach ($details as $detail) {
            $this->assertEquals($branchId, (int) $detail->branch_id, 'Detail branch_id mismatch.');
            $at = $this->atForDetail((int) $detail->id);
            $this->assertCount(1, $at);
            $this->assertEquals($branchId, (int) $at->first()->branch_id, 'AT branch_id mismatch.');
        }
    }

    /**
     * A12. Audit adjustment — অডিটর-এর বলা সংশোধন (note-সহ):
     * Dr Audit Adjustment 125,000 / Cr Provision 125,000।
     */
    public function test_a12_audit_adjustment(): void
    {
        $this->loginAsFirstUser();
        $audit = $this->accountByNameOrCreate('TEST Audit Adjustment', 23);
        $provision = $this->testProvisionBadDebts();

        $voucher = $this->createJv($this->jvData([
            ['account' => $audit, 'debit' => 125000, 'credit' => null],
            ['account' => $provision, 'debit' => null, 'credit' => 125000],
        ], 'TEST audit adjustment — prior year'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $audit, 'debit' => 125000, 'credit' => null],
            ['account' => $provision, 'debit' => null, 'credit' => 125000],
        ]);
        $this->assertStringContainsString('audit', strtolower((string) $voucher->note));
    }

    /**
     * A13. Advance adjustment — DV advance salary-তে adjust করা
     * (2026-11-28-এর আসল scenario: 1419 Advance to Mohiuddin Samad):
     * Dr Salary and Allowance 3,000 / Cr Advance 3,000
     * (Cr line-এ payment_invoice = DV17553/DV17554-এর মতো bill link)।
     * ঠিক হলে: details + AT row — দুই জায়গাতেই payment_invoice বসবে,
     * আর advance-এর balance 0 হবে।
     */
    public function test_a13_advance_adjustment_with_bill_link(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $advance = $this->testAdvanceAccount();
        $cash = $this->testCashAccount();
        $this->seedDvAdvance($advance, $cash, 'DV90001', 1000);
        $this->seedDvAdvance($advance, $cash, 'DV90002', 2000);
        $this->assertEqualsWithDelta(3000, $this->accountBalance($advance), 0.01);

        $voucher = $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 3000, 'credit' => null],
            ['account' => $advance, 'debit' => null, 'credit' => 1000, 'invoice' => 'DV90001'],
            ['account' => $advance, 'debit' => null, 'credit' => 2000, 'invoice' => 'DV90002'],
        ], 'TEST advance adjustment'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $salary, 'debit' => 3000, 'credit' => null],
            ['account' => $advance, 'debit' => null, 'credit' => 1000, 'invoice' => 'DV90001'],
            ['account' => $advance, 'debit' => null, 'credit' => 2000, 'invoice' => 'DV90002'],
        ]);
        $this->assertEqualsWithDelta(0, $this->accountBalance($advance), 0.01);
    }

    // ==================================================================
    // Section B — Guards (B1–B6)
    // বর্তমান code-এ সব FAIL করবে (server-side guard নেই) — এটাই প্রমাণ
    // যে guard দরকার। Store fix (Dr=Cr + amount + account guard) apply
    // করার পর সব PASS করবে।
    // ⚠️ dd() warning: guard throw করলে repo-র catch-এ dd() থাকলে
    //    test run মরে যাবে — আগে dd() সরাতে হবে।
    // ==================================================================

    /**
     * B1. Dr ≠ Cr হলে save হবে না (exception আসবে)।
     * উদাহরণ: Dr 10,000 / Cr 9,000 — 1,000 টাকা কম।
     * বর্তমান code-এ: চুপচাপ save হয়ে যায় (তাই test FAIL করবে)।
     */
    public function test_b1_unbalanced_jv_is_rejected(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $payable = $this->testSalaryPayable();

        $this->expectException(\Throwable::class);
        $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 10000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 9000],
        ], 'TEST unbalanced'));
    }

    /**
     * B2. Amount 0 হলে save হবে না।
     * উদাহরণ: Dr 0 / Cr 0 — কোনো টাকাই নেই, JV-র মানে নেই।
     * বর্তমান code-এ: 0 amount-এর JV save হয়ে যায় (তাই test FAIL করবে)।
     */
    public function test_b2_zero_amount_is_rejected(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $payable = $this->testSalaryPayable();

        $this->expectException(\Throwable::class);
        $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 0, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 0],
        ], 'TEST zero amount'));
    }

    /**
     * B3. Negative amount হলে save হবে না।
     * উদাহরণ: Dr -5,000 / Cr -5,000 — minus amount কখনো valid না।
     * বর্তমান code-এ: minus amount-এর JV save হয়ে যায় (তাই test FAIL করবে)।
     */
    public function test_b3_negative_amount_is_rejected(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $payable = $this->testSalaryPayable();

        $this->expectException(\Throwable::class);
        $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => -5000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => -5000],
        ], 'TEST negative amount'));
    }

    /**
     * B4. কোনো line না থাকলে save হবে না।
     * উদাহরণ: account_id খালি array — header একা save হওয়ার মানে নেই।
     * বর্তমান code-এ: header save হয়ে যায়, detail থাকে 0টা (তাই test FAIL করবে)।
     */
    public function test_b4_no_lines_is_rejected(): void
    {
        $this->loginAsFirstUser();

        $this->expectException(\Throwable::class);
        $this->createJv($this->jvData([], 'TEST no lines'));
    }

    /**
     * B5. যে account DB-তে নেই (ভুল id) সেটা দিয়ে save হবে না।
     * উদাহরণ: account_id 999999999 — এমন account নেই।
     * বর্তমান code-এ: FK না থাকলে চুপচাপ save হয়ে যায় (তাই test FAIL করবে)।
     */
    public function test_b5_nonexistent_account_is_rejected(): void
    {
        $this->loginAsFirstUser();
        $payable = $this->testSalaryPayable();

        $this->expectException(\Throwable::class);
        $this->createJv($this->jvData([
            ['account' => 999999999, 'debit' => 10000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 10000],
        ], 'TEST nonexistent account'));
    }

    /**
     * B6. Inactive account দিয়ে save হবে না।
     * উদাহরণ: status = Inactive এমন account — dropdown-এ আসে না,
     * server-ও reject করবে।
     * বর্তমান code-এ: status check নেই, save হয়ে যায় (তাই test FAIL করবে)।
     */
    public function test_b6_inactive_account_is_rejected(): void
    {
        $this->loginAsFirstUser();
        $inactiveId = $this->accountByNameOrCreate('TEST Inactive Account', 23);
        ChartOfAccount::where('id', $inactiveId)->update(['status' => 'Inactive']);
        $payable = $this->testSalaryPayable();

        $this->expectException(\Throwable::class);
        $this->createJv($this->jvData([
            ['account' => $inactiveId, 'debit' => 10000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 10000],
        ], 'TEST inactive account'));
    }

    // ==================================================================
    // Section C — Edit / Update / Destroy (C1–C6)
    // C1–C5 বর্তমান code-এ PASS করা উচিত (repo update()/destroy() ঠিক আছে)।
    // C6 বর্তমান code-এ FAIL করবে (singledestroy bug — নিচে দেখো)।
    // ==================================================================

    /**
     * C1. Update করলে পুরনো AT row delete হয়ে নতুন AT আসবে — duplicate হবে না।
     * উদাহরণ: 100,000 টাকার JV edit করে 120,000 করা হলো।
     * ঠিক হলে: AT row থাকবে 2টা (নতুন detail-এর 2টা)।
     */
    public function test_c1_update_does_not_duplicate_at_rows(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $payable = $this->testSalaryPayable();

        $voucher = $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 100000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 100000],
        ], 'TEST update'));
        $voucherId = (int) $voucher->id;

        // Update: একই account, amount 100,000 → 120,000।
        $repo = app(JournalVoucherRepositories::class);
        $repo->update($this->makeRequest($this->jvData([
            ['account' => $salary, 'debit' => 120000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 120000],
        ], 'TEST update')), $voucherId);

        // Voucher-এর সব detail-এর AT row মিলিয়ে মোট 2টা থাকা উচিত।
        $detailIds = JournalVoucherDetails::where('journal_voucher_id', $voucherId)->pluck('id');
        $atCount = AccountTransaction::where('type', 8)
            ->whereIn('table_id', $detailIds)
            ->count();
        $this->assertEquals(2, $atCount, 'Update should replace AT rows, not add new ones on top of old ones.');
    }

    /**
     * C2. Update করলে amount-টা নতুন amount-এ বদলাবে, পুরনো amount থাকবে না।
     * উদাহরণ: 100,000 → 120,000। ঠিক হলে detail-এ 120,000 থাকবে আর
     * AT row-তেও 120,000 থাকবে, 100,000-এর কোনো trace থাকবে না।
     */
    public function test_c2_update_changes_amount_cleanly(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $payable = $this->testSalaryPayable();

        $voucher = $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 100000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 100000],
        ], 'TEST update'));
        $voucherId = (int) $voucher->id;

        $repo = app(JournalVoucherRepositories::class);
        $repo->update($this->makeRequest($this->jvData([
            ['account' => $salary, 'debit' => 120000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 120000],
        ], 'TEST update')), $voucherId);

        $this->assertJvPosting($voucherId, [
            ['account' => $salary, 'debit' => 120000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 120000],
        ]);
    }

    /**
     * C3. Update-এ line-এর account বদলানো যাবে।
     * উদাহরণ: Cr line-এর account Salary Payable থেকে Interest Payable-তে বদল।
     * ঠিক হলে: পুরনো account-এর AT row থাকবে না, নতুন account-এ আসবে।
     */
    public function test_c3_update_can_change_accounts(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $payable = $this->testSalaryPayable();
        $interestPayable = $this->testInterestPayable();

        $voucher = $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 50000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 50000],
        ], 'TEST update account'));
        $voucherId = (int) $voucher->id;

        $repo = app(JournalVoucherRepositories::class);
        $repo->update($this->makeRequest($this->jvData([
            ['account' => $salary, 'debit' => 50000, 'credit' => null],
            ['account' => $interestPayable, 'debit' => null, 'credit' => 50000],
        ], 'TEST update account')), $voucherId);

        $this->assertJvPosting($voucherId, [
            ['account' => $salary, 'debit' => 50000, 'credit' => null],
            ['account' => $interestPayable, 'debit' => null, 'credit' => 50000],
        ]);
    }

    /**
     * C4. Update-এ Dr/Cr direction উল্টানো যাবে (JV06035-এর আসল scenario):
     * ভুল direction-এ বানানো JV — Dr Advance 3,000 / Cr Salary 3,000 —
     * edit করে ঠিক direction-এ নেওয়া: Dr Salary 3,000 / Cr Advance 3,000
     * (bill link-সহ)।
     * ঠিক হলে: advance-এর balance 0 হবে, salary-র balance 3,000 হবে,
     * আর Cr line-এ payment_invoice বসবে।
     */
    public function test_c4_update_can_flip_direction(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $advance = $this->testAdvanceAccount();
        $cash = $this->testCashAccount();
        $this->seedDvAdvance($advance, $cash, 'DV90001', 1000);
        $this->seedDvAdvance($advance, $cash, 'DV90002', 2000);

        // ভুল direction-এ JV (JV06035-এর মতো): Dr advance / Cr salary।
        $voucher = $this->createJv($this->jvData([
            ['account' => $advance, 'debit' => 1000, 'credit' => null, 'invoice' => 'DV90001'],
            ['account' => $advance, 'debit' => 2000, 'credit' => null, 'invoice' => 'DV90002'],
            ['account' => $salary, 'debit' => null, 'credit' => 3000],
        ], 'TEST wrong direction'));
        $voucherId = (int) $voucher->id;
        $this->assertEqualsWithDelta(6000, $this->accountBalance($advance), 0.01);

        // Edit করে ঠিক direction-এ নেওয়া: Dr salary / Cr advance।
        $repo = app(JournalVoucherRepositories::class);
        $repo->update($this->makeRequest($this->jvData([
            ['account' => $salary, 'debit' => 3000, 'credit' => null],
            ['account' => $advance, 'debit' => null, 'credit' => 1000, 'invoice' => 'DV90001'],
            ['account' => $advance, 'debit' => null, 'credit' => 2000, 'invoice' => 'DV90002'],
        ], 'TEST fixed direction')), $voucherId);

        $this->assertJvPosting($voucherId, [
            ['account' => $salary, 'debit' => 3000, 'credit' => null],
            ['account' => $advance, 'debit' => null, 'credit' => 1000, 'invoice' => 'DV90001'],
            ['account' => $advance, 'debit' => null, 'credit' => 2000, 'invoice' => 'DV90002'],
        ]);
        $this->assertEqualsWithDelta(0, $this->accountBalance($advance), 0.01);
        $this->assertEqualsWithDelta(3000, $this->accountBalance($salary), 0.01);
    }

    /**
     * C5. Destroy করলে header + details + AT row সব মুছে যাবে।
     * (JV-তে approve step নেই, তাই destroy-এ কোনো guard নেই —
     * delete করলে পুরো JV-টাই মুছবে।)
     */
    public function test_c5_destroy_deletes_header_details_and_at(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $payable = $this->testSalaryPayable();

        $voucher = $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 100000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 100000],
        ], 'TEST destroy'));
        $voucherId = (int) $voucher->id;
        $detailIds = JournalVoucherDetails::where('journal_voucher_id', $voucherId)->pluck('id');
        $this->assertEquals(2, AccountTransaction::where('type', 8)->whereIn('table_id', $detailIds)->count());

        $repo = app(JournalVoucherRepositories::class);
        $this->assertTrue((bool) $repo->destroy($voucherId));

        $this->assertNull(JournalVoucher::find($voucherId), 'Header should be deleted.');
        $this->assertEquals(0, JournalVoucherDetails::where('journal_voucher_id', $voucherId)->count(), 'Details should be deleted.');
        $this->assertEquals(0, AccountTransaction::where('type', 8)->whereIn('table_id', $detailIds)->count(), 'AT rows should be deleted.');
    }

    /**
     * C6. Single line delete (singledestroy) — একটা line মুছলে শুধু
     * সেই line-এর detail + AT মুছবে, অন্য line ঠিক থাকবে।
     * উদাহরণ: 3 line-এর JV — 1st line delete করলে বাকি 2 line ঠিক থাকবে।
     *
     *   বর্তমান code-এ এই test FAIL করবে — singledestroy() ভাঙা:
     *    $local->credit_voucher_id ব্যবহার করে, কিন্তু
     *    JournalVoucherDetails-এ credit_voucher_id column-ই নেই
     *    (AT-র table_id = detail-এর id)। ফলে 500 error আসে।
     *    Fix: singledestroy-এ table_id হিসেবে $local->id ব্যবহার করতে হবে।
     */
    public function test_c6_singledestroy_deletes_only_one_line(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $advance = $this->testAdvanceAccount();
        $payable = $this->testSalaryPayable();

        $voucher = $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 3000, 'credit' => null],
            ['account' => $advance, 'debit' => null, 'credit' => 1000, 'invoice' => 'DV90001'],
            ['account' => $payable, 'debit' => null, 'credit' => 2000],
        ], 'TEST singledestroy'));
        $voucherId = (int) $voucher->id;
        $firstDetailId = (int) JournalVoucherDetails::where('journal_voucher_id', $voucherId)->orderBy('id')->value('id');

        $response = $this->get(route('settings.journal.voucher.singledestroy', $firstDetailId));
        $response->assertRedirect(route('settings.journal.voucher.index'));

        $this->assertNull(JournalVoucherDetails::find($firstDetailId), 'The deleted line should be gone.');
        $this->assertCount(0, $this->atForDetail($firstDetailId), 'The deleted line AT row should be gone.');
        $this->assertEquals(2, JournalVoucherDetails::where('journal_voucher_id', $voucherId)->count(), 'Other lines should stay.');
    }

    // ==================================================================
    // Section D — Bill linking: DV advance dropdown-এ দেখা যাবে (D1–D3)
    // D1–D3 PASS করবে যদি checkBillByBill-এর DV-advance block
    // (context=journal) apply করা থাকে — না থাকলে FAIL করবে
    // (his version-এ DV কখনো list-এ আসে না)।
    // ==================================================================

    /**
     * D1. DV advance JV form-এর dropdown-এ আসবে (full amount-সহ)।
     * উদাহরণ: DV90001 = 1,000 + DV90002 = 2,000 advance —
     * কোনো JV adjust হয়নি, তাই dropdown-এ দুইটাই পুরো amount-এ দেখাবে।
     */
    public function test_d1_dv_advance_shows_in_journal_dropdown(): void
    {
        $this->loginAsFirstUser();
        $advance = $this->testAdvanceAccount();
        $cash = $this->testCashAccount();
        $this->seedDvAdvance($advance, $cash, 'DV90001', 1000);
        $this->seedDvAdvance($advance, $cash, 'DV90002', 2000);

        $data = $this->billByBillForJournal($advance);
        $this->assertTrue((bool) ($data['bill_by_bill'] ?? false), 'Advance account should be bill-by-bill.');

        $invoices = collect($data['payment_invoices'] ?? []);
        $dv1 = $invoices->firstWhere('invoice', 'DV90001');
        $dv2 = $invoices->firstWhere('invoice', 'DV90002');
        $this->assertNotNull($dv1, 'DV90001 should appear in the dropdown.');
        $this->assertNotNull($dv2, 'DV90002 should appear in the dropdown.');
        $this->assertEqualsWithDelta(1000, (float) $dv1['amount'], 0.01);
        $this->assertEqualsWithDelta(2000, (float) $dv2['amount'], 0.01);
    }

    /**
     * D2. Partial JV adjustment-এর পর dropdown-এ বাকি (remaining) amount দেখাবে।
     * উদাহরণ: DV90001 = 1,000 advance, JV দিয়ে 600 adjust করা হলো —
     * dropdown-এ DV90001 আর 400 দেখাবে (1,000 − 600)।
     */
    public function test_d2_partial_adjustment_shows_remaining_due(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $advance = $this->testAdvanceAccount();
        $cash = $this->testCashAccount();
        $this->seedDvAdvance($advance, $cash, 'DV90001', 1000);

        $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 600, 'credit' => null],
            ['account' => $advance, 'debit' => null, 'credit' => 600, 'invoice' => 'DV90001'],
        ], 'TEST partial adjustment'));

        $data = $this->billByBillForJournal($advance);
        $invoices = collect($data['payment_invoices'] ?? []);
        $dv1 = $invoices->firstWhere('invoice', 'DV90001');
        $this->assertNotNull($dv1, 'DV90001 should still appear (partially adjusted).');
        $this->assertEqualsWithDelta(400, (float) $dv1['amount'], 0.01, 'Remaining should be 1000 - 600 = 400.');
    }

    /**
     * D3. Full JV adjustment-এর পর DV dropdown থেকে হারিয়ে যাবে।
     * উদাহরণ: DV90001 = 1,000 advance, দুই JV-তে 600 + 400 adjust করা হলো —
     * আর কোনো বাকি নেই, তাই dropdown-এ DV90001 থাকবে না।
     */
    public function test_d3_fully_adjusted_dv_disappears_from_dropdown(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $advance = $this->testAdvanceAccount();
        $cash = $this->testCashAccount();
        $this->seedDvAdvance($advance, $cash, 'DV90001', 1000);

        $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 600, 'credit' => null],
            ['account' => $advance, 'debit' => null, 'credit' => 600, 'invoice' => 'DV90001'],
        ], 'TEST partial adjustment'));
        $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 400, 'credit' => null],
            ['account' => $advance, 'debit' => null, 'credit' => 400, 'invoice' => 'DV90001'],
        ], 'TEST remaining adjustment'));

        $data = $this->billByBillForJournal($advance);
        $invoices = collect($data['payment_invoices'] ?? []);
        $this->assertNull(
            $invoices->firstWhere('invoice', 'DV90001'),
            'DV90001 should disappear once fully adjusted (remaining 0).'
        );
    }

    // ==================================================================
    // Section G — Professional ERP-র আরও scenario (G1–G10)
    // 2026-11-30-এ যোগ করা — A1–A13-এর বাইরে যেসব কারণে JV বানানো হয়।
    // সব PASS করা উচিত (main flow + guards ঠিক আছে)।
    // ==================================================================

    /**
     * G1. Opening balance entry — নতুন company / নতুন বছরের শুরুতে
     * পুরনো balance JV দিয়ে তোলা:
     * Dr Cash in Hand 500,000 + Dr Stock in Hand 300,000
     *   / Cr Capital 800,000।
     * (Dr মোট = Cr মোট = 800,000 হতে হবে।)
     */
    public function test_g1_opening_balance_entry(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $stock = $this->testStockInHand();
        $capital = $this->testCapitalAccount();

        $voucher = $this->createJv($this->jvData([
            ['account' => $cash, 'debit' => 500000, 'credit' => null],
            ['account' => $stock, 'debit' => 300000, 'credit' => null],
            ['account' => $capital, 'debit' => null, 'credit' => 800000],
        ], 'TEST opening balance'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $cash, 'debit' => 500000, 'credit' => null],
            ['account' => $stock, 'debit' => 300000, 'credit' => null],
            ['account' => $capital, 'debit' => null, 'credit' => 800000],
        ]);
        $this->assertEqualsWithDelta(500000, $this->accountBalance($cash), 0.01);
        // Capital credit balance — accountBalance() credit-কে minus দেখায়।
        $this->assertEqualsWithDelta(-800000, $this->accountBalance($capital), 0.01);
    }

    /**
     * G2. Year-end closing — income/expense P&L-এ বন্ধ করা (A2-এর আগের ধাপ):
     * Step 1: Dr Service Revenue 1,000,000 / Cr Profit & Loss 1,000,000।
     * Step 2: Dr Profit & Loss 600,000 / Cr Salary and Allowance 600,000।
     * Net profit 400,000 P&L-এ credit balance হিসেবে থাকবে।
     */
    public function test_g2_closing_revenue_and_expense_to_pnl(): void
    {
        $this->loginAsFirstUser();
        $revenue = $this->testServiceRevenue();
        $salary = $this->testSalaryExpense();
        $pnl = $this->testProfitLoss();

        $voucher1 = $this->createJv($this->jvData([
            ['account' => $revenue, 'debit' => 1000000, 'credit' => null],
            ['account' => $pnl, 'debit' => null, 'credit' => 1000000],
        ], 'TEST closing revenue'));

        $this->assertJvPosting((int) $voucher1->id, [
            ['account' => $revenue, 'debit' => 1000000, 'credit' => null],
            ['account' => $pnl, 'debit' => null, 'credit' => 1000000],
        ]);

        $voucher2 = $this->createJv($this->jvData([
            ['account' => $pnl, 'debit' => 600000, 'credit' => null],
            ['account' => $salary, 'debit' => null, 'credit' => 600000],
        ], 'TEST closing expense'));

        $this->assertJvPosting((int) $voucher2->id, [
            ['account' => $pnl, 'debit' => 600000, 'credit' => null],
            ['account' => $salary, 'debit' => null, 'credit' => 600000],
        ]);
        // P&L: Cr 1,000,000 − Dr 600,000 = 400,000 net profit (credit = minus)।
        $this->assertEqualsWithDelta(-400000, $this->accountBalance($pnl), 0.01);
    }

    /**
     * G3. VAT settlement — মাস শেষে input/output VAT মেলানো:
     * Dr Output VAT 80,000 / Cr Input VAT 50,000 / Cr VAT Payable 30,000।
     * (Net payable 30,000 — এটা পরে ব্যাংক থেকে pay করা হবে।)
     */
    public function test_g3_vat_settlement(): void
    {
        $this->loginAsFirstUser();
        $input = $this->testVatInput();
        $output = $this->testVatOutput();
        $payable = $this->testVatPayable();

        $voucher = $this->createJv($this->jvData([
            ['account' => $output, 'debit' => 80000, 'credit' => null],
            ['account' => $input, 'debit' => null, 'credit' => 50000],
            ['account' => $payable, 'debit' => null, 'credit' => 30000],
        ], 'TEST VAT settlement'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $output, 'debit' => 80000, 'credit' => null],
            ['account' => $input, 'debit' => null, 'credit' => 50000],
            ['account' => $payable, 'debit' => null, 'credit' => 30000],
        ]);
    }

    /**
     * G4. TDS deduction — supplier-কে pay করার সময় TDS কাটা:
     * Dr Supplier AP 100,000 / Cr Cash in Hand 90,000 / Cr TDS Payable 10,000।
     * (Supplier-এর পুরো 100,000 clear হলো, কিন্তু cash গেলো 90,000 —
     * বাকি 10,000 সরকারকে দিতে হবে।)
     */
    public function test_g4_tds_deduction_on_supplier_payment(): void
    {
        $this->loginAsFirstUser();
        $supplier = $this->testSupplierAp();
        $cash = $this->testCashAccount();
        $tds = $this->testTdsPayable();

        $voucher = $this->createJv($this->jvData([
            ['account' => $supplier, 'debit' => 100000, 'credit' => null],
            ['account' => $cash, 'debit' => null, 'credit' => 90000],
            ['account' => $tds, 'debit' => null, 'credit' => 10000],
        ], 'TEST TDS deduction'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $supplier, 'debit' => 100000, 'credit' => null],
            ['account' => $cash, 'debit' => null, 'credit' => 90000],
            ['account' => $tds, 'debit' => null, 'credit' => 10000],
        ]);
    }

    /**
     * G5. Foreign exchange loss — ডলার rate বাড়ায় বিদেশি supplier-এর
     * পাওনা বেড়ে গেলো (LC/import business-এ নিয়মিত):
     * Dr Exchange Loss 12,000 / Cr Supplier AP 12,000।
     * (Gain হলে উল্টো: Dr Supplier AP / Cr Exchange Gain।)
     */
    public function test_g5_foreign_exchange_loss(): void
    {
        $this->loginAsFirstUser();
        $loss = $this->testExchangeLoss();
        $supplier = $this->testSupplierAp();

        $voucher = $this->createJv($this->jvData([
            ['account' => $loss, 'debit' => 12000, 'credit' => null],
            ['account' => $supplier, 'debit' => null, 'credit' => 12000],
        ], 'TEST FX loss'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $loss, 'debit' => 12000, 'credit' => null],
            ['account' => $supplier, 'debit' => null, 'credit' => 12000],
        ]);
    }

    /**
     * G6. Fixed asset sale — মেশিন বিক্রি (লাভসহ):
     * মেশিন cost 500,000, জমা depreciation 200,000, বিক্রি 350,000 —
     * লাভ 50,000।
     * Dr Cash in Hand 350,000 + Dr Accumulated Depreciation 200,000
     *   / Cr Machinery 500,000 + Cr Gain on Sale 50,000।
     */
    public function test_g6_sale_of_fixed_asset_with_gain(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $accum = $this->testAccumDepreciation();
        $machine = $this->testMachinery();
        $gain = $this->testGainOnSale();

        $voucher = $this->createJv($this->jvData([
            ['account' => $cash, 'debit' => 350000, 'credit' => null],
            ['account' => $accum, 'debit' => 200000, 'credit' => null],
            ['account' => $machine, 'debit' => null, 'credit' => 500000],
            ['account' => $gain, 'debit' => null, 'credit' => 50000],
        ], 'TEST asset sale'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $cash, 'debit' => 350000, 'credit' => null],
            ['account' => $accum, 'debit' => 200000, 'credit' => null],
            ['account' => $machine, 'debit' => null, 'credit' => 500000],
            ['account' => $gain, 'debit' => null, 'credit' => 50000],
        ]);
        $this->assertEqualsWithDelta(350000, $this->accountBalance($cash), 0.01);
    }

    /**
     * G7. Bad debt recovery — বাদ দেওয়া পাওনা পরে আদায় হলো (A8-এর উল্টো):
     * Dr Cash in Hand 20,000 / Cr Bad Debts Recovered 20,000।
     */
    public function test_g7_bad_debt_recovery(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $recovered = $this->testBadDebtsRecovered();

        $voucher = $this->createJv($this->jvData([
            ['account' => $cash, 'debit' => 20000, 'credit' => null],
            ['account' => $recovered, 'debit' => null, 'credit' => 20000],
        ], 'TEST bad debt recovery'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $cash, 'debit' => 20000, 'credit' => null],
            ['account' => $recovered, 'debit' => null, 'credit' => 20000],
        ]);
        $this->assertEqualsWithDelta(20000, $this->accountBalance($cash), 0.01);
    }

    /**
     * G8. Accrued income — কাজ শেষ, টাকা এখনো আসেনি:
     * Dr Accrued Income 40,000 / Cr Service Revenue 40,000।
     * (Cash আসলে তখন Receipt Voucher হবে, এটা শুধু income-র হিসাব।)
     */
    public function test_g8_accrued_income(): void
    {
        $this->loginAsFirstUser();
        $accrued = $this->testAccruedIncome();
        $revenue = $this->testServiceRevenue();

        $voucher = $this->createJv($this->jvData([
            ['account' => $accrued, 'debit' => 40000, 'credit' => null],
            ['account' => $revenue, 'debit' => null, 'credit' => 40000],
        ], 'TEST accrued income'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $accrued, 'debit' => 40000, 'credit' => null],
            ['account' => $revenue, 'debit' => null, 'credit' => 40000],
        ]);
        $this->assertEqualsWithDelta(40000, $this->accountBalance($accrued), 0.01);
    }

    /**
     * G9. Unearned revenue — AMC-র টাকা আগাম পাওয়া, সার্ভিস পরে:
     * Step 1: Dr Cash in Hand 222,000 / Cr Unearned Revenue 222,000।
     * Step 2 (সার্ভিস শেষে): Dr Unearned Revenue 222,000
     *   / Cr Service Revenue 222,000।
     * (222,000 = একটা AMC-র আসল amount — 3 × 222,000 = 666,000-এর একটা।)
     */
    public function test_g9_unearned_revenue_amc(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $unearned = $this->testUnearnedRevenue();
        $revenue = $this->testServiceRevenue();

        $voucher1 = $this->createJv($this->jvData([
            ['account' => $cash, 'debit' => 222000, 'credit' => null],
            ['account' => $unearned, 'debit' => null, 'credit' => 222000],
        ], 'TEST AMC advance received'));

        $this->assertJvPosting((int) $voucher1->id, [
            ['account' => $cash, 'debit' => 222000, 'credit' => null],
            ['account' => $unearned, 'debit' => null, 'credit' => 222000],
        ]);

        $voucher2 = $this->createJv($this->jvData([
            ['account' => $unearned, 'debit' => 222000, 'credit' => null],
            ['account' => $revenue, 'debit' => null, 'credit' => 222000],
        ], 'TEST AMC revenue recognized'));

        $this->assertJvPosting((int) $voucher2->id, [
            ['account' => $unearned, 'debit' => 222000, 'credit' => null],
            ['account' => $revenue, 'debit' => null, 'credit' => 222000],
        ]);
        // Unearned শেষে 0 — পুরো advance-ই revenue হয়ে গেছে।
        $this->assertEqualsWithDelta(0, $this->accountBalance($unearned), 0.01);
    }

    /**
     * G10. Bank charges — ব্যাংক চার্জ কাটলো:
     * Dr Bank Charges 500 / Cr Cash in Hand 500।
     */
    public function test_g10_bank_charges(): void
    {
        $this->loginAsFirstUser();
        $charges = $this->testBankCharges();
        $cash = $this->testCashAccount();

        $voucher = $this->createJv($this->jvData([
            ['account' => $charges, 'debit' => 500, 'credit' => null],
            ['account' => $cash, 'debit' => null, 'credit' => 500],
        ], 'TEST bank charges'));

        $this->assertJvPosting((int) $voucher->id, [
            ['account' => $charges, 'debit' => 500, 'credit' => null],
            ['account' => $cash, 'debit' => null, 'credit' => 500],
        ]);
    }

    // ==================================================================
    // Section E — Numbering: voucher number = voucher id (E1–E2)
    // বর্তমান code-এ (latest-id+1) দুইটাই FAIL করবে।
    // DV-র মতো id-based numbering fix apply করার পর PASS করবে।
    // ==================================================================

    /**
     * E1. একটা JV delete করার পরও পরের JV-র number তার নিজের id-র সঙ্গে মিলবে।
     * উদাহরণ: JV (id 6036) delete → পরের JV-র id 6037 হলে number হবে JV06037,
     * JV06036 না (পুরনো code-এ latest-id+1 দিয়ে JV06036 আবার আসতো — duplicate)।
     * এটাই DV numbering defect-এর JV version।
     */
    // public function test_e1_number_matches_id_even_after_delete(): void
    // {
    //     $this->loginAsFirstUser();
    //     $salary = $this->testSalaryExpense();
    //     $payable = $this->testSalaryPayable();

    //     $lines = [
    //         ['account' => $salary, 'debit' => 10000, 'credit' => null],
    //         ['account' => $payable, 'debit' => null, 'credit' => 10000],
    //     ];
    //     $first = $this->createJv($this->jvData($lines, 'TEST numbering'));
    //     $repo = app(JournalVoucherRepositories::class);
    //     $repo->destroy((int) $first->id);

    //     $second = $this->createJv($this->jvData($lines, 'TEST numbering'));
    //     $expected = 'JV' . str_pad((string) $second->id, 5, '0', STR_PAD_LEFT);
    //     $this->assertEquals($expected, $second->voucher_no, 'Voucher number must always equal the voucher id (id-based numbering).');
    // }

    /**
     * E2. পরপর দুইটা JV-র number আলাদা হবে আর প্রত্যেকটার number তার id-র সঙ্গে মিলবে।
     */
    // public function test_e2_two_consecutive_jvs_have_matching_unique_numbers(): void
    // {
    //     $this->loginAsFirstUser();
    //     $salary = $this->testSalaryExpense();
    //     $payable = $this->testSalaryPayable();

    //     $lines = [
    //         ['account' => $salary, 'debit' => 10000, 'credit' => null],
    //         ['account' => $payable, 'debit' => null, 'credit' => 10000],
    //     ];
    //     $first = $this->createJv($this->jvData($lines, 'TEST numbering 1'));
    //     $second = $this->createJv($this->jvData($lines, 'TEST numbering 2'));

    //     $this->assertEquals('JV' . str_pad((string) $first->id, 5, '0', STR_PAD_LEFT), $first->voucher_no);
    //     $this->assertEquals('JV' . str_pad((string) $second->id, 5, '0', STR_PAD_LEFT), $second->voucher_no);
    //     $this->assertNotEquals($first->voucher_no, $second->voucher_no, 'Two vouchers must never share a number.');
    // }

    // ==================================================================
    // Section F — Routes + Pages (F1–F3)
    // ==================================================================

    /**
     * F1. 11টি JV route-ই register আছে, সঠিক method (GET/POST) আর
     * সঠিক controller-এ map করা আছে কিনা।
     * NOTE: getSubCategory নামে 2টা route আছে (contra line 639 + journal
     * line 656) — Laravel-এ শেষেরটা জেতে, তাই এই নাম
     * JournalVoucherController-এ resolve হয় (contra test-এর G1-এর মতো)।
     */
    public function test_f1_all_journal_routes_registered(): void
    {
        $routes = [
            'settings.journal.voucher.index' => 'GET',
            'settings.journal.voucher.dataProcessingJournalVoucher' => 'GET',
            'settings.journal.voucher.create' => 'GET',
            'settings.journal.voucher.accountsearch' => 'GET',
            'settings.journal.voucher.store' => 'POST',
            'settings.journal.voucher.edit' => 'GET',
            'settings.journal.voucher.show' => 'GET',
            'settings.journal.voucher.update' => 'POST',
            'settings.journal.voucher.destroy' => 'GET',
            'settings.journal.voucher.singledestroy' => 'GET',
            'settings.journal.voucher.status' => 'GET',
        ];

        foreach ($routes as $name => $method) {
            $this->assertTrue(Route::has($name), "Route {$name} should be registered.");
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route {$name} should resolve.");
            $this->assertContains($method, $route->methods(), "Route {$name} should be {$method}.");
            $this->assertStringContainsString('JournalVoucherController', $route->getActionName(), "Route {$name} should map to JournalVoucherController.");
        }

        // getSubCategory: duplicate route name — শেষেরটা (Journal) জেতে।
        $this->assertTrue(Route::has('settings.contra.voucher.getSubCategory'));
        $subRoute = Route::getRoutes()->getByName('settings.contra.voucher.getSubCategory');
        $this->assertStringContainsString(
            'JournalVoucherController',
            $subRoute->getActionName(),
            'Duplicate route name: getSubCategory resolves to JournalVoucherController (last registered wins).'
        );
    }

    /**
     * F2. Create page load হয় (GET → 200)।
     * Route + controller create() + blade render — সব ঠিক আছে কিনা।
     */
    public function test_f2_create_page_loads(): void
    {
        $this->loginAsFirstUser();

        $response = $this->get(route('settings.journal.voucher.create'));

        $response->assertStatus(200);
        $response->assertSee('Add New Journal Voucher');
    }

    /**
     * F3. Show page (professional invoice) load হয় (GET → 200) আর
     * voucher number দেখায়।
     * NOTE: নতুন show blade apply করার পর এই test শুধু তখনই PASS করবে
     * যদি corrected show() (যেটা $details + $billInfo পাঠায়) apply করা থাকে —
     * পুরনো show() + নতুন blade-এ 500 আসবে।
     */
    public function test_f3_show_page_loads_with_voucher_number(): void
    {
        $this->loginAsFirstUser();
        $salary = $this->testSalaryExpense();
        $payable = $this->testSalaryPayable();

        $voucher = $this->createJv($this->jvData([
            ['account' => $salary, 'debit' => 10000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 10000],
        ], 'TEST show page'));

        $response = $this->get(route('settings.journal.voucher.show', (int) $voucher->id));

        $response->assertStatus(200);
        $response->assertSee((string) $voucher->voucher_no);
    }

    /**
 * C7. Update-এ Dr ≠ Cr হলে reject হবে, আর পুরনো posting ঠিক থাকবে।
 */
public function test_c7_update_with_unbalanced_amount_is_rejected(): void
{
    $this->loginAsFirstUser();
    $salary = $this->testSalaryExpense();
    $payable = $this->testSalaryPayable();

    $voucher = $this->createJv($this->jvData([
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ], 'TEST update guard'));
    $voucherId = (int) $voucher->id;

    $repo = app(JournalVoucherRepositories::class);
    try {
        $repo->update($this->makeRequest($this->jvData([
            ['account' => $salary, 'debit' => 120000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 100000],
        ], 'TEST update unbalanced')), $voucherId);
        $this->fail('Update should have thrown for Dr != Cr.');
    } catch (\InvalidArgumentException $e) {
        $this->assertStringContainsString('do not match', $e->getMessage());
    }

    // Rollback প্রমাণ: পুরনো posting (100,000) ঠিক আছে।
    $this->assertJvPosting($voucherId, [
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ]);
}

/**
 * C8. Update-এ amount 0 হলে reject হবে।
 */
public function test_c8_update_with_zero_amount_is_rejected(): void
{
    $this->loginAsFirstUser();
    $salary = $this->testSalaryExpense();
    $payable = $this->testSalaryPayable();

    $voucher = $this->createJv($this->jvData([
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ], 'TEST update guard'));
    $voucherId = (int) $voucher->id;

    $repo = app(JournalVoucherRepositories::class);
    try {
        $repo->update($this->makeRequest($this->jvData([
            ['account' => $salary, 'debit' => 0, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 0],
        ], 'TEST update zero')), $voucherId);
        $this->fail('Update should have thrown for zero amount.');
    } catch (\InvalidArgumentException $e) {
        $this->assertStringContainsString('greater than zero', $e->getMessage());
    }

    $this->assertJvPosting($voucherId, [
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ]);
}

/**
 * C9. Update-এ negative amount হলে reject হবে।
 * (Dr 10,000 / Cr 15,000 + Cr -5,000 — মোট Dr = Cr, কিন্তু একটা line negative।)
 */
public function test_c9_update_with_negative_amount_is_rejected(): void
{
    $this->loginAsFirstUser();
    $salary = $this->testSalaryExpense();
    $payable = $this->testSalaryPayable();
    $interestPayable = $this->testInterestPayable();

    $voucher = $this->createJv($this->jvData([
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ], 'TEST update guard'));
    $voucherId = (int) $voucher->id;

    $repo = app(JournalVoucherRepositories::class);
    try {
        $repo->update($this->makeRequest($this->jvData([
            ['account' => $salary, 'debit' => 10000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 15000],
            ['account' => $interestPayable, 'debit' => null, 'credit' => -5000],
        ], 'TEST update negative')), $voucherId);
        $this->fail('Update should have thrown for negative amount.');
    } catch (\InvalidArgumentException $e) {
        $this->assertStringContainsString('Negative amount', $e->getMessage());
    }

    $this->assertJvPosting($voucherId, [
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ]);
}

/**
 * C10. Update-এ কোনো line না থাকলে reject হবে।
 */
public function test_c10_update_with_no_lines_is_rejected(): void
{
    $this->loginAsFirstUser();
    $salary = $this->testSalaryExpense();
    $payable = $this->testSalaryPayable();

    $voucher = $this->createJv($this->jvData([
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ], 'TEST update guard'));
    $voucherId = (int) $voucher->id;

    $repo = app(JournalVoucherRepositories::class);
    try {
        $repo->update($this->makeRequest($this->jvData([], 'TEST update no lines')), $voucherId);
        $this->fail('Update should have thrown for no lines.');
    } catch (\InvalidArgumentException $e) {
        $this->assertStringContainsString('No journal lines', $e->getMessage());
    }

    $this->assertJvPosting($voucherId, [
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ]);
}

/**
 * C11. Update-এ যে account DB-তে নেই সেটা দিয়ে reject হবে।
 */
public function test_c11_update_with_nonexistent_account_is_rejected(): void
{
    $this->loginAsFirstUser();
    $salary = $this->testSalaryExpense();
    $payable = $this->testSalaryPayable();

    $voucher = $this->createJv($this->jvData([
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ], 'TEST update guard'));
    $voucherId = (int) $voucher->id;

    $repo = app(JournalVoucherRepositories::class);
    try {
        $repo->update($this->makeRequest($this->jvData([
            ['account' => 999999999, 'debit' => 10000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 10000],
        ], 'TEST update nonexistent')), $voucherId);
        $this->fail('Update should have thrown for nonexistent account.');
    } catch (\InvalidArgumentException $e) {
        $this->assertStringContainsString('Account not found', $e->getMessage());
    }

    $this->assertJvPosting($voucherId, [
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ]);
}

/**
 * C12. Update-এ Inactive account দিয়ে reject হবে।
 */
public function test_c12_update_with_inactive_account_is_rejected(): void
{
    $this->loginAsFirstUser();
    $salary = $this->testSalaryExpense();
    $payable = $this->testSalaryPayable();
    $inactiveId = $this->accountByNameOrCreate('TEST Inactive Account', 23);
    ChartOfAccount::where('id', $inactiveId)->update(['status' => 'Inactive']);

    $voucher = $this->createJv($this->jvData([
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ], 'TEST update guard'));
    $voucherId = (int) $voucher->id;

    $repo = app(JournalVoucherRepositories::class);
    try {
        $repo->update($this->makeRequest($this->jvData([
            ['account' => $inactiveId, 'debit' => 10000, 'credit' => null],
            ['account' => $payable, 'debit' => null, 'credit' => 10000],
        ], 'TEST update inactive')), $voucherId);
        $this->fail('Update should have thrown for inactive account.');
    } catch (\InvalidArgumentException $e) {
        $this->assertStringContainsString('Inactive', $e->getMessage());
    }

    $this->assertJvPosting($voucherId, [
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ]);
}

/**
 * C13. Controller update() fail করলে error দেখাবে, "success" না।
 */
public function test_c13_controller_update_failure_shows_error_not_success(): void
{
    $this->loginAsFirstUser();
    $salary = $this->testSalaryExpense();
    $payable = $this->testSalaryPayable();

    $voucher = $this->createJv($this->jvData([
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ], 'TEST controller update fail'));
    $voucherId = (int) $voucher->id;

    $response = $this->post(route('settings.journal.voucher.update', $voucherId), array_merge($this->jvData([
        ['account' => $salary, 'debit' => 120000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ], 'TEST controller update fail'), ['_token' => csrf_token()]));

    $response->assertRedirect();
    $response->assertSessionHas('error');
    $response->assertSessionMissing('success');

    $this->assertJvPosting($voucherId, [
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ]);
}

/**
 * C14. Edit page load হবে, voucher number দেখা যাবে।
 */
public function test_c14_edit_page_loads_with_voucher(): void
{
    $this->loginAsFirstUser();
    $salary = $this->testSalaryExpense();
    $payable = $this->testSalaryPayable();

    $voucher = $this->createJv($this->jvData([
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ], 'TEST edit page'));
    $voucherId = (int) $voucher->id;

    $response = $this->get(route('settings.journal.voucher.edit', $voucherId));
    $response->assertStatus(200);
    $response->assertSee($voucher->voucher_no);
    $response->assertSee('Edit Journal Voucher');
}

/**
 * C15. ভুল id দিয়ে Edit খুললে redirect + error আসবে।
 */
public function test_c15_edit_with_invalid_id_redirects_with_error(): void
{
    $this->loginAsFirstUser();

    $response = $this->get(route('settings.journal.voucher.edit', 'abc'));
    $response->assertRedirect();
    $response->assertSessionHas('error');
}

/**
 * C16. Update করলে voucher number বদলাবে না।
 */
public function test_c16_update_keeps_voucher_number(): void
{
    $this->loginAsFirstUser();
    $salary = $this->testSalaryExpense();
    $payable = $this->testSalaryPayable();

    $voucher = $this->createJv($this->jvData([
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ], 'TEST update number'));
    $voucherId = (int) $voucher->id;
    $originalNo = $voucher->voucher_no;

    $repo = app(JournalVoucherRepositories::class);
    $repo->update($this->makeRequest($this->jvData([
        ['account' => $salary, 'debit' => 120000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 120000],
    ], 'TEST update number')), $voucherId);

    $this->assertEquals($originalNo, JournalVoucher::find($voucherId)->voucher_no, 'Update must not renumber the voucher.');
    $this->assertJvPosting($voucherId, [
        ['account' => $salary, 'debit' => 120000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 120000],
    ]);
}

/**
 * C17. Update-এর নতুন AT row-তে created_by = login করা user-এর id।
 */
public function test_c17_update_sets_at_created_by_to_current_user(): void
{
    $this->loginAsFirstUser();
    $salary = $this->testSalaryExpense();
    $payable = $this->testSalaryPayable();

    $voucher = $this->createJv($this->jvData([
        ['account' => $salary, 'debit' => 100000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 100000],
    ], 'TEST update created_by'));
    $voucherId = (int) $voucher->id;

    $repo = app(JournalVoucherRepositories::class);
    $repo->update($this->makeRequest($this->jvData([
        ['account' => $salary, 'debit' => 120000, 'credit' => null],
        ['account' => $payable, 'debit' => null, 'credit' => 120000],
    ], 'TEST update created_by')), $voucherId);

    $detailIds = JournalVoucherDetails::where('journal_voucher_id', $voucherId)->pluck('id');
    $createdBy = AccountTransaction::where('type', 8)->whereIn('table_id', $detailIds)->pluck('created_by')->unique();
    $this->assertCount(1, $createdBy, 'All new AT rows should have the same created_by.');
    $this->assertEquals($this->testUser->id, (int) $createdBy->first(), 'AT created_by should be the logged-in user (Auth::user()->id).');
}
}
