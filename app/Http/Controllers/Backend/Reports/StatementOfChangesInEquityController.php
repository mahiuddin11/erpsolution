<?php

namespace App\Http\Controllers\Backend\Reports;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatementOfChangesInEquityController extends Controller
{
    // public function changesInEquity(Request $request)
    // {
    //     $title       = 'Statement of Changes in Equity';
    //     $companyInfo = Company::first();

    //     $from_date = $request->from_date;
    //     $to_date   = $request->to_date;

    //     if ($request->method() != 'POST' || !$from_date) {
    //         return view('backend.pages.reports.soce', get_defined_vars());
    //     }

    //     $request->validate([
    //         'from_date' => 'required|date',
    //         'to_date'   => 'required|date|after_or_equal:from_date',
    //     ]);

    //     $equityMap = [
    //         'share_capital'       => ['label' => 'Share Capital',       'account_id' => 11],
    //         'reserve_and_surplus' => ['label' => 'Reserve and Surplus', 'account_id' => 12],
    //     ];
    //     $equityRootId  = 10;
    //     $incomeRootId  = 17;
    //     $expenseRootId = 21;

    //     $components   = [];
    //     $openingTotal = 0;
    //     $closingTotal = 0;

    //     foreach ($equityMap as $key => $meta) {
    //         $treeIds = $this->collectAccountTree($meta['account_id']);

    //         $opening = $this->getAccountTreeBalanceAsOf($treeIds, $from_date, false);
    //         $closing = $this->getAccountTreeBalanceAsOf($treeIds, $to_date, true);

    //         $components[$key] = [
    //             'label'   => $meta['label'],
    //             'opening' => $opening,
    //             'closing' => $closing,
    //         ];

    //         $openingTotal += $opening;
    //         $closingTotal += $closing;
    //     }

    //     // ============================================================
    //     // Movement rows = ACTUAL posted transactions in the Reserve and
    //     // Surplus tree during the period (e.g. JV05000 profit transfer).
    //     // This replaces the disconnected accrual figure so that
    //     // Opening + Movements = Closing always holds true.
    //     // Added: 2026-07-11
    //     // ============================================================
    //     $reserveTreeIds  = $this->collectAccountTree($equityMap['reserve_and_surplus']['account_id']);
    //     $actualMovements = $this->getYearlyProfitLossRows($reserveTreeIds, $from_date, $to_date); // ← function বদলানো হলো

    //     $movementRows = [];
    //     foreach ($actualMovements as $m) {
    //         $movementRows[] = [
    //             'label'               => $m['label'],
    //             'share_capital'       => 0,
    //             'reserve_and_surplus' => $m['amount'],
    //         ];
    //     }

    //     // Additional Share Capital injected during the period
    //     $shareCapitalTreeIds = $this->collectAccountTree($equityMap['share_capital']['account_id']);
    //     $capitalMovement     = $this->getAccountTreeMovement($shareCapitalTreeIds, $from_date, $to_date);

    //     if ($capitalMovement != 0) {
    //         $movementRows[] = [
    //             'label'               => 'Additional Capital Injected',
    //             'share_capital'       => $capitalMovement,
    //             'reserve_and_surplus' => 0,
    //         ];
    //     }

    //     // ============================================================
    //     // Memo only — accrued (unposted) Net Profit for the period,
    //     // NOT included in the movement rows / table math above.
    //     // Shown separately in the view as a footnote.
    //     // Added: 2026-07-11
    //     // ============================================================
    //     $accruedNetProfit = $this->calculateNetProfit($from_date, $to_date, $incomeRootId, $expenseRootId);

    //     // Reconciliation against Balance Sheet Equity section (id=10 tree)
    //     $balanceSheetEquityTreeIds = $this->collectAccountTree($equityRootId);
    //     $balanceSheetEquityTotal   = $this->getAccountTreeBalanceAsOf($balanceSheetEquityTreeIds, $to_date, true);
    //     $reconDifference           = $closingTotal - $balanceSheetEquityTotal;

    //     return view('backend.pages.reports.soce', get_defined_vars());
    // }

    // public function changesInEquity(Request $request)
    // {
    //     $title       = 'Statement of Changes in Equity';
    //     $companyInfo = Company::first();

    //     $from_date = $request->from_date;
    //     $to_date   = $request->to_date;

    //     if ($request->method() != 'POST' || !$from_date) {
    //         return view('backend.pages.reports.soce', get_defined_vars());
    //     }

    //     $request->validate([
    //         'from_date' => 'required|date',
    //         'to_date'   => 'required|date|after_or_equal:from_date',
    //     ]);

    //     $equityMap = [
    //         'share_capital'       => ['label' => 'Share Capital',       'account_id' => 11],
    //         'reserve_and_surplus' => ['label' => 'Reserve and Surplus', 'account_id' => 12],
    //     ];
    //     $equityRootId  = 10;
    //     $incomeRootId  = 17;
    //     $expenseRootId = 21;

    //     $components   = [];
    //     $openingTotal = 0;
    //     $closingTotal = 0;

    //     foreach ($equityMap as $key => $meta) {
    //         $treeIds = $this->collectAccountTree($meta['account_id']);

    //         $opening = $this->getAccountTreeBalanceAsOf($treeIds, $from_date, false);
    //         $closing = $this->getAccountTreeBalanceAsOf($treeIds, $to_date, true);

    //         $components[$key] = [
    //             'label'   => $meta['label'],
    //             'opening' => $opening,
    //             'closing' => $closing,
    //         ];

    //         $openingTotal += $opening;
    //         $closingTotal += $closing;
    //     }

    //     // Movement rows = ACTUAL posted transactions in the Reserve and
    //     // Surplus tree during the period (e.g. profit transfer JV)
    //     $reserveTreeIds  = $this->collectAccountTree($equityMap['reserve_and_surplus']['account_id']);
    //     $actualMovements = $this->getYearlyProfitLossRows($reserveTreeIds, $from_date, $to_date);

    //     $movementRows = [];
    //     foreach ($actualMovements as $m) {
    //         $movementRows[] = [
    //             'label'               => $m['label'],
    //             'share_capital'       => 0,
    //             'reserve_and_surplus' => $m['amount'],
    //         ];
    //     }

    //     // Additional Share Capital injected during the period
    //     $shareCapitalTreeIds = $this->collectAccountTree($equityMap['share_capital']['account_id']);
    //     $capitalMovement     = $this->getAccountTreeMovement($shareCapitalTreeIds, $from_date, $to_date);

    //     if ($capitalMovement != 0) {
    //         $movementRows[] = [
    //             'label'               => 'Additional Capital Injected',
    //             'share_capital'       => $capitalMovement,
    //             'reserve_and_surplus' => 0,
    //         ];
    //     }

        
    //     $accruedNetProfit = $this->calculateNetProfit($from_date, $to_date, $incomeRootId, $expenseRootId);

       
    //     $postedProfitMovement = array_sum(array_column($movementRows, 'reserve_and_surplus'));
    //     $unpostedProfit = round($accruedNetProfit - $postedProfitMovement, 2);

    //     if (abs($unpostedProfit) > 0.01) {
    //         $movementRows[] = [
    //             'label'               => $unpostedProfit >= 0 ? 'Profit for the Period' : 'Loss for the Period',
    //             'share_capital'       => 0,
    //             'reserve_and_surplus' => $unpostedProfit,
    //         ];
    //         $components['reserve_and_surplus']['closing'] += $unpostedProfit;
    //         $closingTotal += $unpostedProfit;
    //     }

    //     // Reconciliation: BS equity = ledger equity + period profit
    //     $balanceSheetEquityTreeIds = $this->collectAccountTree($equityRootId);
    //     $balanceSheetEquityTotal   = $this->getAccountTreeBalanceAsOf($balanceSheetEquityTreeIds, $to_date, true)
    //         + $unpostedProfit;
    //     $reconDifference           = $closingTotal - $balanceSheetEquityTotal;

    //     return view('backend.pages.reports.soce', get_defined_vars());
    // }

    public function changesInEquity(Request $request)
    {
        $title       = 'Statement of Changes in Equity';
        $companyInfo = Company::first();

        $from_date = $request->from_date;
        $to_date   = $request->to_date;

        if ($request->method() != 'POST' || !$from_date) {
            return view('backend.pages.reports.soce', get_defined_vars());
        }

        $request->validate([
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
        ]);

        $equityMap = [
            'share_capital'       => ['label' => 'Share Capital',       'account_id' => 11],
            'reserve_and_surplus' => ['label' => 'Reserve and Surplus', 'account_id' => 12],
        ];
        $equityRootId  = 10;
        $incomeRootId  = 17;
        $expenseRootId = 21;

        $components   = [];
        $openingTotal = 0;
        $closingTotal = 0;

        foreach ($equityMap as $key => $meta) {
            $treeIds = $this->collectAccountTree($meta['account_id']);

            $opening = $this->getAccountTreeBalanceAsOf($treeIds, $from_date, false);
            $closing = $this->getAccountTreeBalanceAsOf($treeIds, $to_date, true);

            $components[$key] = [
                'label'   => $meta['label'],
                'opening' => $opening,
                'closing' => $closing,
            ];

            $openingTotal += $opening;
            $closingTotal += $closing;
        }

        // Movement rows = ACTUAL posted transactions in the Reserve and
        // Surplus tree during the period (e.g. profit transfer JV)
        $reserveTreeIds  = $this->collectAccountTree($equityMap['reserve_and_surplus']['account_id']);
        $actualMovements = $this->getYearlyProfitLossRows($reserveTreeIds, $from_date, $to_date);

        $movementRows = [];
        foreach ($actualMovements as $m) {
            $movementRows[] = [
                'label'               => $m['label'],
                'share_capital'       => 0,
                'reserve_and_surplus' => $m['amount'],
            ];
        }

        // Additional Share Capital injected during the period
        $shareCapitalTreeIds = $this->collectAccountTree($equityMap['share_capital']['account_id']);
        $capitalMovement     = $this->getAccountTreeMovement($shareCapitalTreeIds, $from_date, $to_date);

        if ($capitalMovement != 0) {
            $movementRows[] = [
                'label'               => 'Additional Capital Injected',
                'share_capital'       => $capitalMovement,
                'reserve_and_surplus' => 0,
            ];
        }

        $accruedNetProfit = $this->calculateNetProfit($from_date, $to_date, $incomeRootId, $expenseRootId);

        // Opening-এর আগের জমা profit — BS Equity-তে Current Year Profit
        // আর আগের বছরের profit থাকে, SOCE opening-এও থাকতে হবে
        $dayBeforeFrom      = date('Y-m-d', strtotime($from_date . ' -1 day'));
        $profitBeforePeriod = $this->calculateNetProfit('1900-01-01', $dayBeforeFrom, $incomeRootId, $expenseRootId);
        $profitUpToClosing  = $this->calculateNetProfit('1900-01-01', $to_date, $incomeRootId, $expenseRootId);

        $postedProfitMovement = array_sum(array_column($movementRows, 'reserve_and_surplus'));
        $unpostedProfit = round($accruedNetProfit - $postedProfitMovement, 2);

        if (abs($unpostedProfit) > 0.01) {
            $movementRows[] = [
                'label'               => $unpostedProfit >= 0 ? 'Profit for the Period' : 'Loss for the Period',
                'share_capital'       => 0,
                'reserve_and_surplus' => $unpostedProfit,
            ];
        }

        // Opening/Closing = equity tree + cumulative unposted profit
        $components['reserve_and_surplus']['opening'] += $profitBeforePeriod;
        $components['reserve_and_surplus']['closing'] += $profitUpToClosing - $postedProfitMovement;
        $openingTotal += $profitBeforePeriod;
        $closingTotal += $profitUpToClosing - $postedProfitMovement;

        // Reconciliation: BS equity = ledger equity + cumulative profit
        $balanceSheetEquityTreeIds = $this->collectAccountTree($equityRootId);
        $balanceSheetEquityTotal   = $this->getAccountTreeBalanceAsOf($balanceSheetEquityTreeIds, $to_date, true)
            + $profitUpToClosing - $postedProfitMovement;
        $reconDifference           = round($closingTotal - $balanceSheetEquityTotal, 2);

        return view('backend.pages.reports.soce', get_defined_vars());
    }

    private function collectAccountTree($rootId)
    {
        $ids = [$rootId];
        $children = ChartOfAccount::where('parent_id', $rootId)->pluck('id');

        foreach ($children as $childId) {
            $ids = array_merge($ids, $this->collectAccountTree($childId));
        }

        return $ids;
    }

    /**
     * STOCK balance as of a given date — account.opening_balance + all
     * transactions up to that date, direction resolved per balance_type.
     */
    private function getAccountTreeBalanceAsOf(array $accountIds, $toDate, $inclusive = false)
    {
        $accounts = ChartOfAccount::whereIn('id', $accountIds)->get(['id', 'opening_balance', 'balance_type']);

        $total = 0.0;
        $operator = $inclusive ? '<=' : '<';

        foreach ($accounts as $acc) {
            $row = DB::table('account_transactions')
                ->where('account_id', $acc->id)
                ->whereDate('created_at', $operator, $toDate)
                ->selectRaw('COALESCE(SUM(debit),0) as d, COALESCE(SUM(credit),0) as c')
                ->first();

            $debit   = (float) $row->d;
            $credit  = (float) $row->c;
            $opening = (float) ($acc->opening_balance ?? 0);

            $balance = ($acc->balance_type === 'debit')
                ? ($opening + $debit - $credit)
                : ($opening + $credit - $debit);

            $total += $balance;
        }

        return $total;
    }

    /**
     * FLOW (movement only, no opening_balance) within a date range.
     */
    private function getAccountTreeMovement(array $accountIds, $fromDate, $toDate)
    {
        $accounts = ChartOfAccount::whereIn('id', $accountIds)->get(['id', 'balance_type']);

        $total = 0.0;

        foreach ($accounts as $acc) {
            $row = DB::table('account_transactions')
                ->where('account_id', $acc->id)
                ->whereDate('created_at', '>=', $fromDate)
                ->whereDate('created_at', '<=', $toDate)
                ->selectRaw('COALESCE(SUM(debit),0) as d, COALESCE(SUM(credit),0) as c')
                ->first();

            $debit  = (float) $row->d;
            $credit = (float) $row->c;

            $balance = ($acc->balance_type === 'debit')
                ? ($debit - $credit)
                : ($credit - $debit);

            $total += $balance;
        }

        return $total;
    }

    /**
     * Actual posted transactions grouped by voucher, within the period,
     * for a given account tree. Each distinct voucher becomes its own
     * labeled movement row — this IS the true equity movement.
     */
    private function getYearlyProfitLossRows(array $accountIds, $fromDate, $toDate)
    {
        $rows = DB::table('account_transactions')
            ->whereIn('account_id', $accountIds)
            ->whereDate('created_at', '>=', $fromDate)
            ->whereDate('created_at', '<=', $toDate)
            ->select('invoice', 'remark', 'credit', 'debit', 'created_at')
            ->orderBy('created_at')
            ->get();

        $yearly = []; // [fiscal_year => net_amount]

        foreach ($rows as $row) {
            $net = (float) $row->credit - (float) $row->debit;

            if ($net == 0) {
                continue;
            }

            $postingDate = \Carbon\Carbon::parse($row->created_at);

            // Closing JV posted on Jan 1 represents the PRIOR year's result.
            // If posted exactly on Jan 1, represented year = posting year - 1.
            // (If posted mid-year for some other reason, treat as current year.)
            $representedYear = ($postingDate->month == 1 && $postingDate->day == 1)
                ? $postingDate->year - 1
                : $postingDate->year;

            if (!isset($yearly[$representedYear])) {
                $yearly[$representedYear] = 0;
            }

            $yearly[$representedYear] += $net;
        }

        ksort($yearly); // chronological order

        $movements = [];
        foreach ($yearly as $year => $amount) {
            $label = $amount >= 0
                ? "Profit for Fiscal Year {$year}"
                : "Loss for Fiscal Year {$year}";

            $movements[] = [
                'label'  => $label,
                'amount' => $amount,
                'year'   => $year,
            ];
        }

        return $movements;
    }

    /**
     * Memo-only accrued Net Profit (Income - Expense) for the period.
     * NOT posted to the ledger yet — used purely as an informational
     * footnote in the view, separate from the actual movement rows.
     */
    // private function calculateNetProfit($from_date, $to_date, $incomeRootId, $expenseRootId)
    // {
    //     $incomeTreeIds  = $this->collectAccountTree($incomeRootId);
    //     $expenseTreeIds = $this->collectAccountTree($expenseRootId);

    //     $totalIncome  = $this->getAccountTreeMovement($incomeTreeIds, $from_date, $to_date);
    //     $totalExpense = $this->getAccountTreeMovement($expenseTreeIds, $from_date, $to_date);

    //     return $totalIncome - $totalExpense;
    // }

    private function calculateNetProfit($from_date, $to_date, $incomeRootId, $expenseRootId)
    {
        $incomeTreeIds  = $this->collectAccountTree($incomeRootId);
        $expenseTreeIds = array_diff($this->collectAccountTree($expenseRootId), [25]);

        // Income = credit - debit, Expense = debit - credit
        
        $incomeRow = DB::table('account_transactions')
            ->whereIn('account_id', $incomeTreeIds)
            ->whereDate(DB::raw('COALESCE(voucher_date, created_at)'), '>=', $from_date)
            ->whereDate(DB::raw('COALESCE(voucher_date, created_at)'), '<=', $to_date)
            ->selectRaw('COALESCE(SUM(credit),0)-COALESCE(SUM(debit),0) as val')
            ->first();

        $expenseRow = DB::table('account_transactions')
            ->whereIn('account_id', $expenseTreeIds)
            ->whereDate(DB::raw('COALESCE(voucher_date, created_at)'), '>=', $from_date)
            ->whereDate(DB::raw('COALESCE(voucher_date, created_at)'), '<=', $to_date)
            ->selectRaw('COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) as val')
            ->first();

        $totalIncome  = (float) ($incomeRow->val ?? 0);
        $totalExpense = (float) ($expenseRow->val ?? 0);

        // Closing stock adjustment: গুদামে থাকা মাল খরচ না
        return ($totalIncome - $totalExpense)
            + $this->stockAdjustment($from_date, $to_date);
    }

    // IS/BS-এর একই rule-এ closing stock value
    private function stockValueAsOf($date)
    {
        $inStatuses  = ['Opening', 'Purchase', 'Manual Purchase', 'Production',
                        'Sale Return', 'Project Transfer In', 'Project to Branch', 'Gain'];
        $outStatuses = ['Sale', 'Purchase Return', 'Damage', 'Lost',
                        'Project Out', 'Project Use', 'Project To Project Out', 'Project Transfer Out'];
        $costStatuses = ['Opening', 'Purchase', 'Manual Purchase', 'Production'];

        $rows = DB::table('stocks')
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereNull('project_id')->orWhere('project_id', 0);
            })
            ->whereDate('date', '<=', $date)
            ->selectRaw("
                product_id,
                SUM(CASE WHEN status IN ('" . implode("','", $inStatuses) . "') THEN quantity ELSE 0 END) as qty_in,
                SUM(CASE WHEN status IN ('" . implode("','", $outStatuses) . "') THEN quantity ELSE 0 END) as qty_out,
                SUM(CASE WHEN status IN ('" . implode("','", $costStatuses) . "') AND unit_price IS NOT NULL THEN quantity ELSE 0 END) as cost_qty,
                SUM(CASE WHEN status IN ('" . implode("','", $costStatuses) . "') AND unit_price IS NOT NULL THEN quantity * unit_price ELSE 0 END) as cost_value,
                SUM(CASE WHEN status = 'Purchase Return' AND unit_price IS NOT NULL THEN quantity ELSE 0 END) as return_qty,
                SUM(CASE WHEN status = 'Purchase Return' AND unit_price IS NOT NULL THEN quantity * unit_price ELSE 0 END) as return_value
            ")
            ->groupBy('product_id')
            ->get();

        $total = 0;
        foreach ($rows as $r) {
            $balanceQty = (float) $r->qty_in - (float) $r->qty_out;
            if ($balanceQty <= 0) {
                continue;
            }
            $netCostQty   = (float) $r->cost_qty - (float) $r->return_qty;
            $netCostValue = (float) $r->cost_value - (float) $r->return_value;
            $avg = $netCostQty > 0 ? $netCostValue / $netCostQty : 0;
            $total += $balanceQty * $avg;
        }

        return round($total, 2);
    }

    private function stockAdjustment($from, $to)
    {
        $stockInHandIds = ChartOfAccount::where('account_name', 'Stock in Hand')
            ->pluck('id')->toArray();

        $glAsOf = function ($date) use ($stockInHandIds) {
            if (empty($stockInHandIds)) {
                return 0;
            }
            $gl = DB::table('account_transactions')
                ->whereIn('account_id', $stockInHandIds)
                ->whereDate(DB::raw('COALESCE(voucher_date, created_at)'), '<=', $date)
                ->selectRaw('COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) as bal')
                ->first();
            return (float) ($gl->bal ?? 0);
        };

        $dayBeforeFrom = date('Y-m-d', strtotime($from . ' -1 day'));
        $opening = $this->stockValueAsOf($dayBeforeFrom) - $glAsOf($dayBeforeFrom);
        $closing = $this->stockValueAsOf($to) - $glAsOf($to);

        return round($closing - $opening, 2);
    }
}
