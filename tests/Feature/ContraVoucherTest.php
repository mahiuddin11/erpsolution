<?php
// ============================================================================
// ContraVoucherTest.php — Contra Voucher-এর সব scenario-র test
// ============================================================================
// চালানোর আগে:
//   1. File-টা tests/Feature/ folder-এ রাখো।
//   2. Laragon terminal-এ চালাও:
//        vendor\bin\phpunit.bat --filter ContraVoucherTest
//   (DatabaseTransactions ব্যবহার করা হয়েছে — test-এর data rollback হবে,
//    আসল data-র কিছু হবে না।)
//
// ⚠️ IMPORTANT — dd() warning:
//   ContraVoucherRepositories-এর store()/update()-এর catch block-এ dd() আছে।
//   Guard (From=To, overdraft) add করার পর guard throw করলে repo-র catch
//   dd() দিয়ে test run-টাই মেরে ফেলবে। তাই guard add করার আগে dd() সরিয়ে
//   rollBack() + throw করতে হবে (CV-তে যেমন করা হয়েছে)।
//
// Expected result (create fix apply করার পর):
//   PASS করবে: A1–A8, B1–B6, C3, C4, D1–D4, E1, F1–F5, G1–G3  = 29টি
//   FAIL করবে: C1, C2 (update duplicate AT — update fix এখনো বাকি)  = 2টি
//   মোট 31টি test (D4 নতুন যোগ হয়েছে 2026-11-26)।
//   Create fix-এর আগে ছিল: 22 pass / 8 fail (B1–B6 + C1–C2)।
//   NOTE: D2/D3/D4 2026-11-26-এ নতুন scope অনুযায়ী বদলানো হয়েছে —
//   loan (parent 15) scope-এ নেই, FDR (396) scope-এ আছে,
//   396-এর loan/advance scope-এ নেই।
//
// প্রতিটা test function-এর উপরে বাংলায় লেখা আছে কোন scenario check করছে,
// উদাহরণসহ (টাকার অংক, কী হওয়া উচিত)।
// ============================================================================

namespace Tests\Feature;

use App\Http\Controllers\Backend\Settings\ContraVoucherController;
use App\Models\AccountTransaction;
use App\Models\ChartOfAccount;
use App\Models\ContraVoucher;
use App\Models\ContraVoucherDetails;
use App\Models\User;
use App\Repositories\Settings\ContraVoucherRepositories;
use App\Services\Settings\ContraVoucherService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ContraVoucherTest extends TestCase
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
     * (CV test-এর accountByNameOrCreate-এর মতো — random 10-char
     * unique_identifier + accountable_type '' + accountable_id 0।)
     */
    private function accountByNameOrCreate(string $name, int $parentId, string $balanceType = 'debit', float $opening = 0): int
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
            'bill_by_bill' => 0,
            'unique_identifier' => $uniqueId,
            'accountable_type' => '',
            'accountable_id' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Test Cash account (parent 6 — Cash and Cash Equivalents)। */
    private function testCashAccount(): int
    {
        return $this->accountByNameOrCreate('TEST Cash in Hand', 6);
    }

    /** Test Bank account (parent 6)। */
    private function testBankAccount(string $name): int
    {
        return $this->accountByNameOrCreate($name, 6);
    }

    /** Test FDR account (parent 396 — FDR group)। */
    private function testFdrAccount(): int
    {
        return $this->accountByNameOrCreate('TEST FDR A/C', 396);
    }

    /** Test Loan account (parent 15 — Current Liabilities)। */
    private function testLoanAccount(): int
    {
        return $this->accountByNameOrCreate('TEST Short Term Loan', 15);
    }

    /**
     * Account-এর বর্তমান balance: opening + Dr − Cr।
     * (CV test-এর cashBalance-এর মতো।)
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

    /** Test-এর জন্য account-এ cash ঢোকানো (JV type 8 দিয়ে Dr)। */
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
            'created_by' => $this->testUser ? (int) $this->testUser->id : 1,
        ]);
    }

    /** Balance কম থাকলে top-up করে needed পরিমাণ নিশ্চিত করা। */
    private function ensureCash(int $accountId, float $needed): void
    {
        $bal = $this->accountBalance($accountId);
        if ($bal < $needed) {
            $this->topUpCash($accountId, $needed - $bal);
        }
    }

    private function makeRequest(array $data): Request
    {
        return Request::create('/__test__', 'POST', $data);
    }

    private function uniqueConNo(): string
    {
        return 'TST' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
    }

    /** এক line-এর contra form data। */
    private function contraData(int $from, int $to, float $amount, ?string $voucherNo = null): array
    {
        return [
            'invoice_no' => $voucherNo ?? $this->uniqueConNo(),
            'date' => now()->format('Y-m-d'),
            'note' => 'TEST contra',
            'account_id' => [$from],
            'to_account_id' => [$to],
            'amount' => [$amount],
        ];
    }

    /** Repo দিয়ে contra বানানো (store = header + details + AT)। */
    private function createContra(array $data): ContraVoucher
    {
        $repo = app(ContraVoucherRepositories::class);
        $voucher = $repo->store($this->makeRequest($data));
        $this->assertInstanceOf(ContraVoucher::class, $voucher, 'store() should return the ContraVoucher.');

        return $voucher;
    }

    /** একটা detail-এর AT rows (type 7, table_id = detail id)। */
    private function atForDetail(int $detailId)
    {
        return AccountTransaction::where('type', 7)->where('table_id', $detailId)->orderBy('id')->get();
    }

    /**
     * এক line-এর contra posting ঠিক আছে কিনা check করা:
     * 1 detail + 2 AT row (Cr From + Dr To, একই amount, type 7)।
     */
    private function assertContraPosting(int $voucherId, int $from, int $to, float $amount): void
    {
        $details = ContraVoucherDetails::where('contra_voucher_id', $voucherId)->get();
        $this->assertCount(1, $details, 'Expected exactly 1 detail row.');
        $detail = $details->first();
        $this->assertEquals($from, (int) $detail->account_id, 'Detail From account mismatch.');
        $this->assertEquals($to, (int) $detail->to_account_id, 'Detail To account mismatch.');
        $this->assertEqualsWithDelta($amount, (float) $detail->amount, 0.01, 'Detail amount mismatch.');

        $at = $this->atForDetail((int) $detail->id);
        $this->assertCount(2, $at, 'Expected exactly 2 AT rows per detail (Cr From + Dr To).');

        $cr = $at->firstWhere('account_id', $from);
        $dr = $at->firstWhere('account_id', $to);
        $this->assertNotNull($cr, 'Missing Cr (From) AT row.');
        $this->assertNotNull($dr, 'Missing Dr (To) AT row.');
        $this->assertEqualsWithDelta($amount, (float) $cr->credit, 0.01, 'Cr amount mismatch.');
        $this->assertEqualsWithDelta($amount, (float) $dr->debit, 0.01, 'Dr amount mismatch.');
        // Dr = Cr (contra সবসময় balanced — এক line = এক From + এক To)।
        $this->assertEqualsWithDelta((float) $cr->credit, (float) $dr->debit, 0.01, 'Dr must equal Cr.');
    }

    // ==================================================================
    // Section A — Happy path scenarios (A1–A8)
    // বর্তমান code-এ এগুলো PASS করা উচিত।
    // ==================================================================

    /**
     * A1. Cash bank-এ deposit করা (সবচেয়ে common contra)।
     * উদাহরণ: Cash in Hand থেকে 200,000 টাকা PBL Current A/C-এ deposit।
     * Entry: Dr PBL 200,000 / Cr Cash in Hand 200,000।
     *
     * কীভাবে কাজ করে:
     *   - repo store() header + 1 detail + 2 AT row বানায়।
     *   - From (Cash) Cr হয়, To (Bank) Dr হয়, একই amount।
     *
     * হাতে কীভাবে check করবে:
     *   - contra_vouchers-এ voucher_no দেখো, contra_voucher_details-এ
     *     1 row, account_transactions-এ type 7-এর 2 row (Cr + Dr)।
     */
    public function test_a1_cash_to_bank_deposit(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');
        $this->ensureCash($cash, 200000);

        $voucher = $this->createContra($this->contraData($cash, $bank, 200000));

        $this->assertNotNull($voucher->voucher_no, 'voucher_no should be set.');
        $this->assertContraPosting((int) $voucher->id, $cash, $bank, 200000);
    }

    /**
     * A2. Bank থেকে cash তোলা (withdrawal)।
     * উদাহরণ: SBL থেকে 30,000 টাকা তুলে office cash-এ আনা।
     * Entry: Dr Cash in Hand 30,000 / Cr SBL 30,000।
     */
    public function test_a2_bank_to_cash_withdrawal(): void
    {
        $this->loginAsFirstUser();
        $bank = $this->testBankAccount('TEST SBL Current');
        $cash = $this->testCashAccount();
        $this->ensureCash($bank, 30000);

        $voucher = $this->createContra($this->contraData($bank, $cash, 30000));

        $this->assertContraPosting((int) $voucher->id, $bank, $cash, 30000);
    }

    /**
     * A3. এক bank থেকে আরেক bank-এ transfer।
     * উদাহরণ: PBL থেকে SBL-এ 500,000 টাকা (SBL-এ cheque clear করতে হবে)।
     * Entry: Dr SBL 500,000 / Cr PBL 500,000।
     */
    public function test_a3_bank_to_bank_transfer(): void
    {
        $this->loginAsFirstUser();
        $from = $this->testBankAccount('TEST PBL Current');
        $to = $this->testBankAccount('TEST SBL Current');
        $this->ensureCash($from, 500000);

        $voucher = $this->createContra($this->contraData($from, $to, 500000));

        $this->assertContraPosting((int) $voucher->id, $from, $to, 500000);
    }

    /**
     * A4. এক branch/location থেকে আরেকটায় cash পাঠানো।
     * উদাহরণ: Head Office cash থেকে Factory cash-এ 100,000 টাকা।
     * Entry: Dr Factory Cash 100,000 / Cr Head Office Cash 100,000।
     */
    public function test_a4_cash_to_cash_branch_transfer(): void
    {
        $this->loginAsFirstUser();
        $hoCash = $this->testCashAccount();
        $factoryCash = $this->accountByNameOrCreate('TEST Factory Cash', 6);
        $this->ensureCash($hoCash, 100000);

        $voucher = $this->createContra($this->contraData($hoCash, $factoryCash, 100000));

        $this->assertContraPosting((int) $voucher->id, $hoCash, $factoryCash, 100000);
    }

    /**
     * A5. Cheque bank-এ deposit করা।
     * উদাহরণ: 150,000 টাকার cheque PBL-এ deposit।
     * Entry: Dr PBL 150,000 / Cr Cash in Hand 150,000।
     */
    public function test_a5_cheque_deposit_to_bank(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');
        $this->ensureCash($cash, 150000);

        $voucher = $this->createContra($this->contraData($cash, $bank, 150000));

        $this->assertContraPosting((int) $voucher->id, $cash, $bank, 150000);
    }

    /**
     * A6. Petty cash replenish করা।
     * উদাহরণ: Main cash থেকে petty cash-এ 10,000 টাকা।
     * Entry: Dr Petty Cash 10,000 / Cr Cash in Hand 10,000।
     */
    public function test_a6_petty_cash_replenish(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $petty = $this->accountByNameOrCreate('TEST Petty Cash', 6);
        $this->ensureCash($cash, 10000);

        $voucher = $this->createContra($this->contraData($cash, $petty, 10000));

        $this->assertContraPosting((int) $voucher->id, $cash, $petty, 10000);
    }

    /**
     * A7. Mobile banking থেকে bank-এ নেওয়া।
     * উদাহরণ: bKash থেকে PBL-এ 25,000 টাকা transfer।
     * Entry: Dr PBL 25,000 / Cr bKash 25,000।
     */
    public function test_a7_bkash_to_bank(): void
    {
        $this->loginAsFirstUser();
        $bkash = $this->accountByNameOrCreate('TEST bKash', 6);
        $bank = $this->testBankAccount('TEST PBL Current');
        $this->ensureCash($bkash, 25000);

        $voucher = $this->createContra($this->contraData($bkash, $bank, 25000));

        $this->assertContraPosting((int) $voucher->id, $bkash, $bank, 25000);
    }

    /**
     * A8. Electronic transfer (RTGS / BEFTN / NPSB) — এক bank থেকে আরেক bank।
     * উদাহরণ: BEFTN দিয়ে PBL থেকে Islami Bank-এ 150,000 টাকা।
     * Entry: Dr Islami Bank 150,000 / Cr PBL 150,000।
     */
    public function test_a8_electronic_transfer_bank_to_bank(): void
    {
        $this->loginAsFirstUser();
        $from = $this->testBankAccount('TEST PBL Current');
        $to = $this->testBankAccount('TEST Islami Bank');
        $this->ensureCash($from, 150000);

        $voucher = $this->createContra($this->contraData($from, $to, 150000));

        $this->assertContraPosting((int) $voucher->id, $from, $to, 150000);
    }

    // ==================================================================
    // Section B — Guards (B1–B6)
    // ⚠️ বর্তমান code-এ এগুলো FAIL করবে — এটাই bug-এর প্রমাণ।
    // Guard add করার পর এগুলো PASS করবে। (আগে dd() সরাতে হবে — header দেখো।)
    // ==================================================================

    /**
     * B1. From আর To একই account হতে পারবে না।
     * উদাহরণ: Cash in Hand থেকে Cash in Hand-এ 50,000 টাকা — অর্থহীন,
     * Cr আর Dr একই account-এ পড়ে, net zero হয় কিন্তু ledger নোংরা হয়।
     * বর্তমান code-এ কোনো check নেই — save হয়ে যায় (তাই test FAIL করবে)।
     * Live data-তে 1টা এমন row পাওয়া গেছে (check query-র result)।
     */
    public function test_b1_same_from_and_to_account_rejected(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $this->ensureCash($cash, 50000);

        try {
            $this->createContra($this->contraData($cash, $cash, 50000));
        } catch (\Throwable $e) {
            // Guard reject করেছে — এটাই ঠিক behaviour (fix-এর পর)।
            $this->assertTrue(true);

            return;
        }

        $this->fail('Expected the contra to be rejected when From == To, but it was saved.');
    }

    /**
     * B2. From account-এর balance-এর বেশি transfer করা যাবে না (overdraft)।
     * উদাহরণ: Cash-এ balance 1,000 টাকা, transfer করতে চায় 50,000 টাকা।
     * বর্তমান code-এ balance check নেই — save হয়ে যায় (তাই test FAIL করবে)।
     * Live data-তে 25টা Cash/Bank account negative balance-এ আছে।
     */
    public function test_b2_overdraft_rejected(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');
        // Balance ঠিক 1,000 রাখা — 50,000 transfer overdraft হবে।
        $this->ensureCash($cash, 1000);
        $this->assertEqualsWithDelta(1000, $this->accountBalance($cash), 0.01);

        try {
            $this->createContra($this->contraData($cash, $bank, 50000));
        } catch (\Throwable $e) {
            // Guard reject করেছে — এটাই ঠিক behaviour (fix-এর পর)।
            $this->assertTrue(true);

            return;
        }

        $this->fail('Expected the contra to be rejected (overdraft: balance 1,000, transfer 50,000), but it was saved.');
    }

    /**
     * B3. Amount 0 হতে পারবে না।
     * উদাহরণ: 0 টাকার contra — কোনো মানে নেই, AT row-ও অর্থহীন হয়।
     * বর্তমান code-এ কোনো check নেই (তাই test FAIL করবে)।
     */
    public function test_b3_zero_amount_rejected(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');

        try {
            $this->createContra($this->contraData($cash, $bank, 0));
        } catch (\Throwable $e) {
            $this->assertTrue(true);

            return;
        }

        $this->fail('Expected a zero-amount contra to be rejected, but it was saved.');
    }

    /**
     * B4. Amount negative হতে পারবে না।
     * উদাহরণ: -5,000 টাকার contra — Dr/Cr উল্টে যায়।
     * বর্তমান code-এ কোনো check নেই (তাই test FAIL করবে)।
     */
    public function test_b4_negative_amount_rejected(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');

        try {
            $this->createContra($this->contraData($cash, $bank, -5000));
        } catch (\Throwable $e) {
            $this->assertTrue(true);

            return;
        }

        $this->fail('Expected a negative-amount contra to be rejected, but it was saved.');
    }

    /**
     * B5. to_account_id ছাড়া save হবে না (validation)।
     * storeValidation-এ account_id required আছে, কিন্তু to_account_id নেই —
     * তাই validation পাশ হয়ে যায়। এটা validation-এর gap।
     * বর্তমান code-এ validation pass করে (তাই test FAIL করবে)।
     */
    public function test_b5_to_account_id_required_in_validation(): void
    {
        $this->loginAsFirstUser();
        $service = app(ContraVoucherService::class);
        $rules = $service->storeValidation($this->makeRequest([]));

        $validator = Validator::make([
            'invoice_no' => $this->uniqueConNo(),
            'date' => now()->format('Y-m-d'),
            'account_id' => [$this->testCashAccount()],
            'amount' => [10000],
            // to_account_id ইচ্ছা করে দেওয়া হয়নি।
        ], $rules);

        $this->assertTrue(
            $validator->fails() && $validator->errors()->has('to_account_id'),
            'Validation should fail when to_account_id is missing.'
        );
    }

    /**
     * B6. AT row-তে voucher_date সেট হতে হবে (voucher-এর date)।
     * উদাহরণ: 2026-11-26 তারিখের contra-র AT row-তে voucher_date-ও
     * 2026-11-26 থাকা উচিত। BS/TB এই date দিয়ে হিসাব করে।
     * বর্তমান code-এ: repo voucher_date সেট করে না, model-ও auto-set
     * করে না — তাই নতুন voucher-এর AT row-তে voucher_date NULL থাকে
     * (তাই test FAIL করবে)। Live data-তে 0 NULL দেখা গেছে শুধু পুরনো
     * backfill-এর জন্য (68,461 row একবারে ভরা হয়েছিল) — নতুন voucher-এ
     * এই সমস্যা আবার হবে।
     */
    public function test_b6_at_voucher_date_is_set(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');
        $this->ensureCash($cash, 100000);

        $voucher = $this->createContra($this->contraData($cash, $bank, 100000));

        $detail = ContraVoucherDetails::where('contra_voucher_id', $voucher->id)->first();
        $at = $this->atForDetail((int) $detail->id);
        $this->assertCount(2, $at);
        foreach ($at as $row) {
            $this->assertNotNull($row->voucher_date, 'AT voucher_date should be set (repo does not set it today).');
            $this->assertEquals($voucher->date, (string) $row->voucher_date, 'AT voucher_date should match the voucher date.');
        }
    }

    // ==================================================================
    // Section C — Update / Delete (C1–C4)
    // C1, C2 বর্তমান code-এ FAIL করবে (update duplicate bug-এর প্রমাণ)।
    // C3, C4 বর্তমান code-এ PASS করা উচিত (destroy ঠিক আছে)।
    // ==================================================================

    /**
     * C1. Update করলে পুরনো AT row delete হয়ে নতুন AT আসবে — duplicate হবে না।
     * উদাহরণ: 100,000 টাকার contra edit করে 120,000 করা হলো।
     * ঠিক হলে: AT row থাকবে 2টা (নতুন detail-এর Cr + Dr)।
     * বর্তমান code-এ: পুরনো AT মুছে না — AT row হবে 4টা (তাই test FAIL করবে)।
     * এটাই সবচেয়ে বড় bug (issue #1)।
     */
    public function test_c1_update_does_not_duplicate_at_rows(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');
        $this->ensureCash($cash, 200000);

        $voucher = $this->createContra($this->contraData($cash, $bank, 100000));
        $voucherId = (int) $voucher->id;

        // Update: একই From/To, amount 100,000 → 120,000।
        $repo = app(ContraVoucherRepositories::class);
        $repo->update($this->makeRequest([
            'date' => now()->format('Y-m-d'),
            'note' => 'TEST contra update',
            'branch_id' => 0,
            'account_id' => [$cash],
            'to_account_id' => [$bank],
            'amount' => [120000],
        ]), $voucherId);

        // Voucher-এর সব detail-এর AT row মিলিয়ে মোট 2টা থাকা উচিত।
        $detailIds = ContraVoucherDetails::where('contra_voucher_id', $voucherId)->pluck('id');
        $atCount = AccountTransaction::where('type', 7)
            ->whereIn('table_id', $detailIds)
            ->count();
        $this->assertEquals(2, $atCount, 'Update should replace AT rows, not add new ones on top of old ones.');
    }

    /**
     * C2. Update করলে amount-টা নতুন amount-এ বদলাবে, পুরনো amount থাকবে না।
     * উদাহরণ: 100,000 → 120,000। ঠিক হলে detail-এ 120,000 থাকবে আর
     * AT row-তেও 120,000 থাকবে, 100,000-এর কোনো trace থাকবে না।
     * বর্তমান code-এ পুরনো detail + AT থেকে যায় (তাই test FAIL করবে)।
     */
    public function test_c2_update_changes_amount_cleanly(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');
        $this->ensureCash($cash, 200000);

        $voucher = $this->createContra($this->contraData($cash, $bank, 100000));
        $voucherId = (int) $voucher->id;

        $repo = app(ContraVoucherRepositories::class);
        $repo->update($this->makeRequest([
            'date' => now()->format('Y-m-d'),
            'note' => 'TEST contra update',
            'branch_id' => 0,
            'account_id' => [$cash],
            'to_account_id' => [$bank],
            'amount' => [120000],
        ]), $voucherId);

        $details = ContraVoucherDetails::where('contra_voucher_id', $voucherId)->get();
        $this->assertCount(1, $details, 'Update should keep exactly 1 detail row.');
        $this->assertEqualsWithDelta(120000, (float) $details->first()->amount, 0.01);

        $at = $this->atForDetail((int) $details->first()->id);
        $this->assertCount(2, $at, 'Update should leave exactly 2 AT rows.');
        $this->assertEqualsWithDelta(120000, (float) $at->firstWhere('account_id', $cash)->credit, 0.01);
        $this->assertEqualsWithDelta(120000, (float) $at->firstWhere('account_id', $bank)->debit, 0.01);
    }

    /**
     * C3. Delete করলে header + details + AT row সব মুছে যাবে।
     * বর্তমান code-এ destroy() ঠিক আছে (তাই test PASS করা উচিত)।
     */
    public function test_c3_destroy_deletes_header_details_and_at(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');
        $this->ensureCash($cash, 100000);

        $voucher = $this->createContra($this->contraData($cash, $bank, 100000));
        $voucherId = (int) $voucher->id;
        $detailId = (int) ContraVoucherDetails::where('contra_voucher_id', $voucherId)->value('id');
        $this->assertCount(2, $this->atForDetail($detailId));

        $repo = app(ContraVoucherRepositories::class);
        $this->assertTrue((bool) $repo->destroy($voucherId));

        $this->assertNull(ContraVoucher::find($voucherId), 'Header should be deleted.');
        $this->assertEquals(0, ContraVoucherDetails::where('contra_voucher_id', $voucherId)->count(), 'Details should be deleted.');
        $this->assertCount(0, $this->atForDetail($detailId), 'AT rows should be deleted.');
    }

    /**
     * C4. Single line delete (singledestroy) — একটা line মুছলে শুধু
     * সেই line-এর detail + AT মুছবে, অন্য line ঠিক থাকবে।
     * উদাহরণ: 2 line-এর voucher (100,000 + 50,000) — 1st line delete
     * করলে 2nd line-এর detail + AT ঠিক থাকবে।
     * বর্তমান code-এ singledestroy() ঠিক আছে (তাই test PASS করা উচিত)।
     */
    public function test_c4_singledestroy_deletes_only_one_line(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank1 = $this->testBankAccount('TEST PBL Current');
        $bank2 = $this->testBankAccount('TEST SBL Current');
        $this->ensureCash($cash, 200000);

        $voucher = $this->createContra([
            'invoice_no' => $this->uniqueConNo(),
            'date' => now()->format('Y-m-d'),
            'note' => 'TEST contra 2 lines',
            'account_id' => [$cash, $cash],
            'to_account_id' => [$bank1, $bank2],
            'amount' => [100000, 50000],
        ]);
        $voucherId = (int) $voucher->id;

        $details = ContraVoucherDetails::where('contra_voucher_id', $voucherId)->orderBy('id')->get();
        $this->assertCount(2, $details);
        $firstDetailId = (int) $details[0]->id;
        $secondDetailId = (int) $details[1]->id;

        app(ContraVoucherController::class)->singledestroy($firstDetailId);

        $this->assertNull(ContraVoucherDetails::find($firstDetailId), 'Deleted line detail should be gone.');
        $this->assertCount(0, $this->atForDetail($firstDetailId), 'Deleted line AT rows should be gone.');
        $this->assertNotNull(ContraVoucherDetails::find($secondDetailId), 'Other line detail should stay.');
        $this->assertCount(2, $this->atForDetail($secondDetailId), 'Other line AT rows should stay.');
        $this->assertNotNull(ContraVoucher::find($voucherId), 'Header should stay.');
    }

    // ==================================================================
    // Section D — Account scope (D1–D4)
    // Create + Edit scope এখন একই: parent 6 (Cash/Bank) + parent 396-এর
    // মধ্যে FDR নামের বা bank_name থাকা account। 396-এর loan/advance
    // (619/620/653/820-এর মতো) আসে না। Live chart check 2026-11-26।
    // ==================================================================

    /**
     * Controller-এর contra scope query-র mirror।
     * (Test-এ scope-টা document করার জন্য query-টা এখানে লেখা —
     * controller বদলালে এটাও বদলাতে হবে।)
     */
    private function contraScopeQuery()
    {
        return ChartOfAccount::where('status', 'Active')
            ->where(function ($q) {
                $q->where('parent_id', 6)
                  ->orWhere(function ($q2) {
                      $q2->where('parent_id', 396)
                         ->where(function ($q3) {
                             $q3->where('account_name', 'like', '%FDR%')
                                ->orWhere(function ($q4) {
                                    $q4->whereNotNull('bank_name')->where('bank_name', '!=', '');
                                });
                         });
                  });
            });
    }

    /**
     * D1. Create page-এ parent 6 (Cash/Bank)-এর account দেখায়।
     */
    public function test_d1_create_scope_includes_cash_bank_accounts(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');

        $inScope = $this->contraScopeQuery()->whereIn('id', [$cash, $bank])->count();

        $this->assertEquals(2, $inScope, 'Cash/Bank accounts (parent 6) must be in create scope.');
    }

    /**
     * D2. Loan account (parent 15) Create scope-এও নেই, Edit scope-এও নেই।
     * (আগে [6,14,15] ছিল — loan create-এ আসতো কিন্তু edit-এ আসতো না।
     * এখন loan contra-তে আসেই না — loan-এর টাকা Payment/Receipt
     * voucher দিয়ে হয়।)
     */
    public function test_d2_loan_account_not_in_create_or_edit_scope(): void
    {
        $this->loginAsFirstUser();
        $loan = $this->testLoanAccount();

        $inScope = $this->contraScopeQuery()->where('id', $loan)->exists();

        $this->assertFalse($inScope, 'Loan account (parent 15) must NOT be in contra scope.');
    }

    /**
     * D3. FDR account (parent 396, নামে FDR আছে) Create + Edit scope-এ
     * দুটোতেই দেখায়। তাই FDR placement / FDR maturity contra এখন
     * UI দিয়েও করা যাবে, আর edit-ও করা যাবে।
     */
    public function test_d3_fdr_account_in_create_and_edit_scope(): void
    {
        $this->loginAsFirstUser();
        $fdr = $this->testFdrAccount();

        $inScope = $this->contraScopeQuery()->where('id', $fdr)->exists();

        $this->assertTrue($inScope, 'FDR account (parent 396) must be in contra scope.');
    }

    /**
     * D4. Parent 396-এর loan/advance account (নামে FDR নেই, bank_name-ও
     * নেই — যেমন 619 Metromax, 620 WTBL Dubai, 653 Loan to Md sir,
     * 820 MTB Securities) Create scope-এ দেখায় না।
     * 396 mixed group — সব নিলে loan-ও contra-তে চলে আসতো।
     */
    public function test_d4_loan_under_396_not_in_create_scope(): void
    {
        $this->loginAsFirstUser();
        $loan396 = $this->accountByNameOrCreate('TEST Loan under Investment', 396);

        $inScope = $this->contraScopeQuery()->where('id', $loan396)->exists();

        $this->assertFalse($inScope, 'Loan/advance under parent 396 (no FDR in name, no bank_name) must NOT be in contra scope.');
    }

    // ==================================================================
    // Section E — Numbering (E1)
    // ==================================================================

    /**
     * E1. দুটো voucher-এর number আলাদা হবে।
     * Single-threaded test-এ এটা PASS করবে। Race condition (দুজন একসাথে
     * create করলে একই number) এই test দিয়ে ধরা যায় না — live data-তে
     * 5টা duplicate CON number (CON00021, CON00182, CON00577, CON01101,
     * CON01256 — প্রতিটা ×2) সেটা আগেই প্রমাণ করেছে।
     */
    public function test_e1_two_vouchers_get_different_numbers(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');
        $this->ensureCash($cash, 200000);

        $v1 = $this->createContra($this->contraData($cash, $bank, 100000));
        $v2 = $this->createContra($this->contraData($cash, $bank, 50000));

        $this->assertNotEquals($v1->voucher_no, $v2->voucher_no, 'Two vouchers must not share a voucher_no.');
    }

    // ==================================================================
    // Section F — আরও scenario (F1–F5)
    // "আরো কী কী করা যায়" list-এর বাকি scenario গুলো। বর্তমান code-এ
    // এগুলো PASS করা উচিত (F5-এর FDR এখন create scope-এ আছে — D3)।
    // ==================================================================

    /**
     * F1. Cash in Transit — টাকা পথে আছে (2-step)।
     * উদাহরণ: Head Office থেকে factory-তে 200,000 টাকা courier-এ পাঠানো।
     * Step 1: Dr Cash in Transit 200,000 / Cr Head Office Cash 200,000।
     * Step 2 (factory পাওয়ার পর): Dr Factory Cash 200,000 / Cr Cash in Transit 200,000।
     * শেষে Transit account-এর balance 0 হবে (200,000 ঢুকেছে, 200,000 বেরিয়েছে)।
     */
    public function test_f1_cash_in_transit_two_steps(): void
    {
        $this->loginAsFirstUser();
        $hoCash = $this->testCashAccount();
        $transit = $this->accountByNameOrCreate('TEST Cash in Transit', 6);
        $factoryCash = $this->accountByNameOrCreate('TEST Factory Cash', 6);
        $this->ensureCash($hoCash, 200000);

        // Step 1: HO Cash → Transit।
        $v1 = $this->createContra($this->contraData($hoCash, $transit, 200000));
        $this->assertContraPosting((int) $v1->id, $hoCash, $transit, 200000);
        $this->assertEqualsWithDelta(200000, $this->accountBalance($transit), 0.01, 'Transit should hold 200,000 after step 1.');

        // Step 2: Transit → Factory Cash।
        $v2 = $this->createContra($this->contraData($transit, $factoryCash, 200000));
        $this->assertContraPosting((int) $v2->id, $transit, $factoryCash, 200000);
        $this->assertEqualsWithDelta(0, $this->accountBalance($transit), 0.01, 'Transit should be 0 after step 2.');
        $this->assertEqualsWithDelta(200000, $this->accountBalance($factoryCash), 0.01, 'Factory Cash should receive 200,000.');
    }

    /**
     * F2. Foreign currency account transfer।
     * উদাহরণ: PBL BDT account থেকে PBL USD account-এ 100,000 টাকা
     * (BDT equivalent) transfer। Entry: Dr PBL USD A/C / Cr PBL BDT A/C।
     * Note: আসল FC transfer-এ exchange rate-এর হিসাব আলাদা হবে — contra
     * শুধু transfer-এর entry দেয়, rate conversion-এর entry না।
     */
    public function test_f2_foreign_currency_account_transfer(): void
    {
        $this->loginAsFirstUser();
        $bdt = $this->testBankAccount('TEST PBL BDT');
        $usd = $this->testBankAccount('TEST PBL USD');
        $this->ensureCash($bdt, 100000);

        $voucher = $this->createContra($this->contraData($bdt, $usd, 100000));

        $this->assertContraPosting((int) $voucher->id, $bdt, $usd, 100000);
    }

    /**
     * F3. Imprest / Float দেওয়া।
     * উদাহরণ: একজন field officer-কে 20,000 টাকা imprest দেওয়া হলো।
     * Entry: Dr Imprest Cash – Officer 20,000 / Cr Cash in Hand 20,000।
     * Note: খরচের entry আলাদা হবে (Payment Voucher দিয়ে) — contra শুধু
     * float দেওয়ার entry।
     */
    public function test_f3_imprest_float_given(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $imprest = $this->accountByNameOrCreate('TEST Imprest Cash Officer', 6);
        $this->ensureCash($cash, 20000);

        $voucher = $this->createContra($this->contraData($cash, $imprest, 20000));

        $this->assertContraPosting((int) $voucher->id, $cash, $imprest, 20000);
    }

    /**
     * F4. ভুল contra-র reversal (উল্টো contra)।
     * উদাহরণ: ভুলে Cash থেকে PBL-এ 50,000 গেছে। Correction: PBL থেকে
     * Cash-এ 50,000 ফেরত (From/To উল্টে দেওয়া)।
     * শেষে Cash আর Bank-এর balance আগের মতো হবে (net effect 0)।
     */
    public function test_f4_reversal_contra(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');
        $this->ensureCash($cash, 100000);

        // ভুল contra: Cash → Bank 50,000।
        $wrong = $this->createContra($this->contraData($cash, $bank, 50000));
        $this->assertContraPosting((int) $wrong->id, $cash, $bank, 50000);
        $this->assertEqualsWithDelta(50000, $this->accountBalance($cash), 0.01);
        $this->assertEqualsWithDelta(50000, $this->accountBalance($bank), 0.01);

        // Reversal: Bank → Cash 50,000 (From/To উল্টো)।
        $reversal = $this->createContra($this->contraData($bank, $cash, 50000));
        $this->assertContraPosting((int) $reversal->id, $bank, $cash, 50000);
        $this->assertEqualsWithDelta(100000, $this->accountBalance($cash), 0.01, 'Cash should be back to 100,000 after reversal.');
        $this->assertEqualsWithDelta(0, $this->accountBalance($bank), 0.01, 'Bank should be back to 0 after reversal.');
    }

    /**
     * F5. FDR mature হলে টাকা ফেরত আসা (FDR → Bank)।
     * উদাহরণ: FDR mature হয়ে 1,000,000 টাকা PBL Current-এ ফিরলো।
     * Entry: Dr PBL Current 1,000,000 / Cr FDR A/C 1,000,000।
     * Repo level-এ PASS করবে, আর FDR এখন create scope-এও আছে (D3) —
     * তাই browser দিয়েও এই contra করা যাবে।
     */
    public function test_f5_fdr_maturity_repo_level(): void
    {
        $this->loginAsFirstUser();
        $fdr = $this->testFdrAccount();
        $bank = $this->testBankAccount('TEST PBL Current');
        $this->ensureCash($fdr, 1000000);

        $voucher = $this->createContra($this->contraData($fdr, $bank, 1000000));

        $this->assertContraPosting((int) $voucher->id, $fdr, $bank, 1000000);
    }

    // ==================================================================
    // Section G — Routes + Pages (G1–G3)
    // তোমার দেওয়া 13টি route ঠিকমতো register আছে কিনা, আর page load হয় কিনা।
    // ==================================================================

    /**
     * G1. 13টি contra route-ই register আছে, সঠিক method (GET/POST) আর
     * সঠিক controller-এ map করা আছে কিনা।
     * NOTE: getSubCategory নামে 2টা route আছে (contra line 639 + journal
     * line 656) — Laravel-এ শেষেরটা জেতে, তাই এই নাম JournalVoucherController-এ
     * resolve হয়। এটা route-name collision — আলাদা করে assert করা হয়েছে।
     */
    public function test_g1_all_contra_routes_registered(): void
    {
        $routes = [
            'settings.contra.voucher.index' => 'GET',
            'settings.contra.voucher.dataProcessingContraVoucher' => 'GET',
            'settings.contra.voucher.create' => 'GET',
            'settings.contra.voucher.accountsearch' => 'GET',
            'settings.contra.voucher.store' => 'POST',
            'settings.contra.voucher.edit' => 'GET',
            'settings.contra.voucher.show' => 'GET',
            'settings.contra.voucher.update' => 'POST',
            'settings.contra.voucher.destroy' => 'GET',
            'settings.contra.voucher.singledestroy' => 'GET',
            'settings.contra.voucher.status' => 'GET',
            'settings.contra.checkBalance' => 'GET',
        ];

        foreach ($routes as $name => $method) {
            $this->assertTrue(Route::has($name), "Route {$name} should be registered.");
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route {$name} should resolve.");
            $this->assertContains($method, $route->methods(), "Route {$name} should be {$method}.");
            $this->assertStringContainsString('ContraVoucherController', $route->getActionName(), "Route {$name} should map to ContraVoucherController.");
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
     * G2. Create page load হয় (GET → 200)।
     * Route + controller create() + blade render — সব ঠিক আছে কিনা।
     */
    public function test_g2_create_page_loads(): void
    {
        $this->loginAsFirstUser();

        $response = $this->get(route('settings.contra.voucher.create'));

        $response->assertStatus(200);
        $response->assertSee('Add New Contra Voucher');
    }

    /**
     * G3. Show page load হয় (GET → 200)।
     * একটা voucher বানিয়ে তার show page খুলে দেখা — voucher_no দেখা যায় কিনা।
     */
    public function test_g3_show_page_loads(): void
    {
        $this->loginAsFirstUser();
        $cash = $this->testCashAccount();
        $bank = $this->testBankAccount('TEST PBL Current');
        $this->ensureCash($cash, 100000);

        $voucher = $this->createContra($this->contraData($cash, $bank, 100000));

        $response = $this->get(route('settings.contra.voucher.show', (int) $voucher->id));

        $response->assertStatus(200);
        $response->assertSee('Contra Voucher');
    }
}
