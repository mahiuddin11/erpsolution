<?php

namespace Tests\Feature;

use App\Models\AccountTransaction;
use App\Models\ChartOfAccount;
use App\Models\DabitVoucher;
use App\Models\Purchases;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Supplier 404 — automated check SCRIPT (read-only, nothing is changed).
 *
 * Chart account 1564 | Supplier 488
 * Change the two constants below to check another supplier/account.
 *
 * Run:  php artisan test --filter=Supplier404CheckTest
 *        (or: vendor\bin\phpunit.bat --filter=Supplier404CheckTest)
 * DB: .env DB MUST be the LOCAL / TEST copy — NEVER run on LIVE.
 *     No DatabaseTransactions here — this test only READS, it writes nothing.
 *
 * What it checks (one test method = one check, so the output reads like
 * a checklist — a failing method names the exact problem):
 *   1. Account 1564 really is the supplier404 ledger (parent 16, bill_by_bill).
 *   2. Supplier 488 exists.
 *   3. All of supplier 488's bills use ledger 1564 (no split/share).
 *   4. Bill-wise reconciliation: stored paid/due == ledger paid/due, per bill.
 *   5. No over-paid bill (Due never negative).
 *   6. Ledger balance is fully explained by bills + advances + JV adjustments.
 *   7. Approved DVs have matching AT rows; pending DVs have none (old-style flow).
 *   8. No payment for these bills went through another account (share case).
 *
 * TROUBLESHOOTING — if tests 3, 4, 6, 7, 8 fail with "Supplier 488 has no
 * purchase bills", it means THIS database has no bill for supplier 488.
 * It does NOT mean the checks are broken. Find the real supplier with:
 *   SELECT DISTINCT supplier_id FROM purchases WHERE ledger_id = 1564 AND deleted_at IS NULL;
 *   SELECT invoice_no, supplier_id, ledger_id FROM purchases
 *     WHERE invoice_no IN ('PV01502','PV01503','PV01504','PV01505','PV01506','PV01507');
 * Then set SUPPLIER_ID below to that supplier_id and re-run. If the first
 * query returns no row at all, the bills are in a different database
 * (LIVE, not this TEST copy) — do not change the test, change the DB.
 */
class Supplier404CheckTest extends TestCase
{
    private const ACCOUNT_ID = 1564;
    private const SUPPLIER_ID = 488;

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** All (non-deleted) purchase bills of supplier 488, oldest first. */
    private function supplierBills()
    {
        return Purchases::where('supplier_id', self::SUPPLIER_ID)
            ->whereNull('deleted_at')
            ->orderBy('date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Bill-level paid from the ledger (same formula approve() uses):
     * DV debit (type 5) + JV debit (type 8) − JV credit (type 8),
     * across ALL accounts for this bill.
     */
    private function paidFromLedger(string $invoiceNo): float
    {
        $row = AccountTransaction::where('payment_invoice', $invoiceNo)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = 5 THEN debit ELSE 0 END), 0) ' .
                '+ COALESCE(SUM(CASE WHEN type = 8 THEN debit ELSE 0 END), 0) ' .
                '- COALESCE(SUM(CASE WHEN type = 8 THEN credit ELSE 0 END), 0) AS paid'
            )
            ->first();

        return round((float) ($row->paid ?? 0), 2);
    }

    /** Ledger balance of an account: total credit − total debit. */
    private function ledgerBalance(int $accountId): float
    {
        $row = AccountTransaction::where('account_id', $accountId)
            ->selectRaw('COALESCE(SUM(credit), 0) - COALESCE(SUM(debit), 0) AS bal')
            ->first();

        return round((float) ($row->bal ?? 0), 2);
    }

    // ------------------------------------------------------------------
    // 1. Account identity
    // ------------------------------------------------------------------

    public function test_1_account_1564_is_supplier404_ledger(): void
    {
        $account = ChartOfAccount::find(self::ACCOUNT_ID);
        $this->assertNotNull($account, 'Chart account 1564 does not exist.');

        $this->assertStringContainsStringIgnoringCase(
            '404',
            (string) $account->account_name,
            'Account 1564 name is "' . $account->account_name . '" — expected supplier404.'
        );
        $this->assertEquals(16, (int) $account->parent_id, 'Account 1564 must sit under Accounts Payable (parent 16).');
        $this->assertEquals(1, (int) $account->bill_by_bill, 'Account 1564 must be bill_by_bill = 1.');
        $this->assertEquals('Active', (string) $account->status, 'Account 1564 must be Active.');
    }

    // ------------------------------------------------------------------
    // 2. Supplier identity
    // ------------------------------------------------------------------

    public function test_2_supplier_488_exists(): void
    {
        $supplier = Supplier::find(self::SUPPLIER_ID);
        $this->assertNotNull($supplier, 'Supplier 488 does not exist.');
        $this->assertNotEmpty($supplier->name, 'Supplier 488 has no name.');
        $this->assertEquals('Active', (string) $supplier->status, 'Supplier 488 must be Active.');
    }

    // ------------------------------------------------------------------
    // 3. All bills use ledger 1564 (no split/share)
    // ------------------------------------------------------------------

    public function test_3_all_bills_use_ledger_1564(): void
    {
        $ledgers = Purchases::where('supplier_id', self::SUPPLIER_ID)
            ->whereNull('deleted_at')
            ->distinct()
            ->pluck('ledger_id')
            ->values()
            ->all();

        $this->assertNotEmpty($ledgers, 'Supplier 488 has no purchase bills at all in THIS database. ' .
            'Find the real supplier: SELECT DISTINCT supplier_id FROM purchases WHERE ledger_id = 1564 AND deleted_at IS NULL; ' .
            'then set SUPPLIER_ID in this file to that id and re-run.');
        $this->assertEquals(
            [self::ACCOUNT_ID],
            $ledgers,
            'Supplier 488 bills use ledger(s) [' . implode(', ', $ledgers) . '] — expected only 1564. ' .
            'More than one ledger means a split/share bill (PV00069 case).'
        );
    }

    // ------------------------------------------------------------------
    // 4. Bill-wise reconciliation: stored paid/due == ledger paid/due
    // ------------------------------------------------------------------

    public function test_4_bill_wise_reconciliation(): void
    {
        $bills = $this->supplierBills();
        $this->assertNotEmpty($bills, 'Supplier 488 has no purchase bills to reconcile.');

        $mismatches = [];
        foreach ($bills as $bill) {
            $paid = $this->paidFromLedger($bill->invoice_no);
            $due = round((float) $bill->grand_total - $paid, 2);
            if (abs((float) $bill->paid_amount - $paid) > 0.01
                || abs((float) $bill->due_amount - $due) > 0.01) {
                $mismatches[] = $bill->invoice_no
                    . ' (stored paid ' . $bill->paid_amount . ' vs ledger ' . $paid
                    . '; stored due ' . $bill->due_amount . ' vs computed ' . $due . ')';
            }
        }

        $this->assertEmpty($mismatches, 'Bill-wise mismatch: ' . implode(' | ', $mismatches));
    }

    // ------------------------------------------------------------------
    // 5. No over-paid bill
    // ------------------------------------------------------------------

    public function test_5_no_overpaid_bills(): void
    {
        $overpaid = [];
        foreach ($this->supplierBills() as $bill) {
            $due = round((float) $bill->grand_total - $this->paidFromLedger($bill->invoice_no), 2);
            if ($due < -0.01) {
                $overpaid[] = $bill->invoice_no . ' (Due ' . $due . ')';
            }
        }

        $this->assertEmpty($overpaid, 'Over-paid bills (Due negative): ' . implode(' | ', $overpaid));
    }

    // ------------------------------------------------------------------
    // 6. Ledger balance fully explained by bills + advances + JV
    //    balance = purchase credits (type 1, this supplier's bills)
    //            − bill payments (DV/JV, this supplier's bills)
    //            − advance payments (DV, empty payment_invoice)
    //            + JV adjustments not tied to these bills
    //    If this fails, the difference is unexplained activity on 1564
    //    (another supplier's bill, a CV/Contra row, or a wrong link).
    // ------------------------------------------------------------------

    public function test_6_ledger_balance_is_explained(): void
    {
        $billNos = $this->supplierBills()->pluck('invoice_no')->all();
        $this->assertNotEmpty($billNos, 'Supplier 488 has no purchase bills.');

        // P: purchase credits posted to 1564 for these bills.
        $purchaseCredit = (float) AccountTransaction::where('account_id', self::ACCOUNT_ID)
            ->where('type', 1)
            ->whereIn('invoice', $billNos)
            ->sum('credit');

        // Q: payments for these bills through 1564 (DV debit + JV debit − JV credit).
        $billPayments = (float) AccountTransaction::where('account_id', self::ACCOUNT_ID)
            ->whereIn('payment_invoice', $billNos)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type IN (5, 8) THEN debit ELSE 0 END), 0) ' .
                '- COALESCE(SUM(CASE WHEN type = 8 THEN credit ELSE 0 END), 0) AS paid'
            )
            ->value('paid');

        // A: advance payments through 1564 (DV, no bill linked).
        $advances = (float) AccountTransaction::where('account_id', self::ACCOUNT_ID)
            ->where('type', 5)
            ->where(function ($q) {
                $q->whereNull('payment_invoice')->orWhere('payment_invoice', '');
            })
            ->sum('debit');

        // J: JV adjustments on 1564 NOT tied to these bills (credit − debit).
        $jvNet = (float) AccountTransaction::where('account_id', self::ACCOUNT_ID)
            ->where('type', 8)
            ->where(function ($q) use ($billNos) {
                $q->whereNull('payment_invoice')
                    ->orWhere('payment_invoice', '')
                    ->orWhereNotIn('payment_invoice', $billNos);
            })
            ->selectRaw('COALESCE(SUM(credit), 0) - COALESCE(SUM(debit), 0) AS net')
            ->value('net');

        $expected = round($purchaseCredit - $billPayments - $advances + $jvNet, 2);
        $actual = $this->ledgerBalance(self::ACCOUNT_ID);

        $this->assertEqualsWithDelta(
            $expected,
            $actual,
            0.01,
            'Ledger balance of 1564 is ' . $actual . ' but bills+advances+JV explain only ' . $expected .
            ' (purchase credit ' . $purchaseCredit . ', bill payments ' . $billPayments .
            ', advances ' . $advances . ', JV net ' . $jvNet . '). ' .
            'Difference ' . round($actual - $expected, 2) . ' = unexplained activity on 1564.'
        );
    }

    // ------------------------------------------------------------------
    // 7. Approved DVs have matching AT rows; pending DVs have none
    // ------------------------------------------------------------------

    public function test_7_approved_dvs_have_matching_at_rows_pending_have_none(): void
    {
        $billNos = $this->supplierBills()->pluck('invoice_no')->all();
        $this->assertNotEmpty($billNos, 'Supplier 488 has no purchase bills.');

        $problems = [];
        $details = DB::table('dabit_voucher_details as dd')
            ->join('dabit_vouchers as d', 'd.id', '=', 'dd.dabit_voucher_id')
            ->whereIn('dd.payment_invoice', $billNos)
            ->select('d.id as voucher_id', 'd.voucher_no', 'd.approve', 'dd.payment_invoice', 'dd.debit')
            ->get();

        foreach ($details as $row) {
            $atCount = AccountTransaction::where('type', 5)
                ->where('table_id', $row->voucher_id)
                ->where('payment_invoice', $row->payment_invoice)
                ->where('debit', $row->debit)
                ->count();

            if ((int) $row->approve === 1 && $atCount === 0) {
                $problems[] = $row->voucher_no . ' is APPROVED but has no AT row for ' . $row->payment_invoice . ' (' . $row->debit . ').';
            }
            if ((int) $row->approve !== 1 && $atCount > 0) {
                $problems[] = $row->voucher_no . ' is PENDING but already has AT rows for ' . $row->payment_invoice . ' (posted before approve).';
            }
        }

        $this->assertEmpty($problems, implode(' | ', $problems));
    }

    // ------------------------------------------------------------------
    // 8. No payment for these bills went through another account
    // ------------------------------------------------------------------

    public function test_8_no_payment_went_through_another_account(): void
    {
        $billNos = $this->supplierBills()->pluck('invoice_no')->all();
        $this->assertNotEmpty($billNos, 'Supplier 488 has no purchase bills.');

        $others = AccountTransaction::where('type', 5)
            ->where('account_id', '!=', self::ACCOUNT_ID)
            ->whereIn('payment_invoice', $billNos)
            ->selectRaw('payment_invoice, account_id, SUM(COALESCE(debit, 0)) AS paid')
            ->groupBy('payment_invoice', 'account_id')
            ->get();

        $this->assertCount(
            0,
            $others,
            'Payments through another account (share case): ' . $others->map(function ($r) {
                return $r->payment_invoice . ' via account ' . $r->account_id . ' (' . $r->paid . ')';
            })->implode(' | ')
        );
    }
}
