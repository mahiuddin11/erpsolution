<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccountTransaction;
use App\Models\ChartOfAccount;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialDashboardApiController extends Controller
{
    private function resolveRange(string $range)
    {
        $now = Carbon::now();
        switch ($range) {
            case 'today':
                $from = $now->copy()->startOfDay();
                $to = $now->copy()->endOfDay();
                $prevFrom = $now->copy()->subDay()->startOfDay();
                $prevTo = $now->copy()->subDay()->endOfDay();
                break;
            case 'month':
                $from = $now->copy()->startOfMonth();
                $to = $now->copy()->endOfMonth();
                $prevFrom = $now->copy()->subMonthNoOverflow()->startOfMonth();
                $prevTo = $now->copy()->subMonthNoOverflow()->endOfMonth();
                break;
            case '30d':
                $from = $now->copy()->subDays(29)->startOfDay();
                $to = $now->copy()->endOfDay();
                $prevFrom = $now->copy()->subDays(59)->startOfDay();
                $prevTo = $now->copy()->subDays(30)->endOfDay();
                break;
            case '90d':
                $from = $now->copy()->subDays(89)->startOfDay();
                $to = $now->copy()->endOfDay();
                $prevFrom = $now->copy()->subDays(179)->startOfDay();
                $prevTo = $now->copy()->subDays(90)->endOfDay();
                break;
            case 'year':
                $from = $now->copy()->startOfYear();
                $to = $now->copy()->endOfYear();
                $prevFrom = $now->copy()->subYear()->startOfYear();
                $prevTo = $now->copy()->subYear()->endOfYear();
                break;
            case 'all':
                $from = Carbon::create(2000, 1, 1)->startOfDay(); // TODO-CONFIRM: earliest txn date diye replace koro
                $to = $now->copy()->endOfDay();
                $prevFrom = null;
                $prevTo = null;
                break;
            case '7d':
            default:
                $from = $now->copy()->subDays(6)->startOfDay();
                $to = $now->copy()->endOfDay();
                $prevFrom = $now->copy()->subDays(13)->startOfDay();
                $prevTo = $now->copy()->subDays(7)->endOfDay();
                break;
        }
        return compact('from', 'to', 'prevFrom', 'prevTo');
    }

    private function accountGroups()
    {
        return [
            'revenue_ids' => array_merge(
                getOldAccount(0, 18)->pluck('id')->toArray(), // Direct Income
                getOldAccount(0, 19)->pluck('id')->toArray()  // Indirect Income
            ),
            'cogs_ids' => array_merge(
                getOldAccount(0, 22)->pluck('id')->toArray(), // Direct Expense
                getOldAccount(0, 24)->pluck('id')->toArray()  // Purchases
            ),
            'opex_ids'          => getOldAccount(0, 23)->pluck('id')->toArray(), // Operating Expenses
            'non_op_income_ids' => getOldAccount(0, 20)->pluck('id')->toArray(), // Non-Operating Income
        ];
    }

    private function applyEffectiveDateRange($query, $from, $to)
    {
        return $query->whereRaw('DATE(COALESCE(voucher_date, created_at)) BETWEEN ? AND ?', [$from, $to]);
    }

    /**
     * Offset any negative (credit/payment/return) aging buckets against positive
     * debt buckets FIFO (oldest first) so overdue never exceeds net unpaid total.
     */
    private function normalizeAgingBucketsFIFO(array $buckets): array
    {
        $creditPool = 0.0;
        foreach ($buckets as $k => $val) {
            if ($val < 0) {
                $creditPool += abs($val);
                $buckets[$k] = 0.0;
            }
        }

        foreach (['d91_plus', 'd61_90', 'd31_60', 'd1_30', 'current'] as $k) {
            if ($creditPool <= 0) {
                break;
            }
            if ($buckets[$k] > 0) {
                $deduct = min($buckets[$k], $creditPool);
                $buckets[$k] -= $deduct;
                $creditPool -= $deduct;
            }
        }

        return $buckets;
    }

    // private function financialSummary($from, $to)
    // {
    //     $g = $this->accountGroups();

    //     $revenue = $this->applyEffectiveDateRange(
    //         AccountTransaction::whereIn('account_id', $g['revenue_ids']),
    //         $from,
    //         $to
    //     )->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')->first();

    //     $cogs = $this->applyEffectiveDateRange(
    //         AccountTransaction::whereIn('account_id', $g['cogs_ids']),
    //         $from,
    //         $to
    //     )->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')->first();

    //     $opex = $this->applyEffectiveDateRange(
    //         AccountTransaction::whereIn('account_id', $g['opex_ids']),
    //         $from,
    //         $to
    //     )->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')->first();

    //     $nonOpIncome = $this->applyEffectiveDateRange(
    //         AccountTransaction::whereIn('account_id', $g['non_op_income_ids']),
    //         $from,
    //         $to
    //     )->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')->first();

    //     $totalRevenue = $revenue->total_credit - $revenue->total_debit;
    //     $totalCOGS    = $cogs->total_debit - $cogs->total_credit;
    //     $grossProfit  = $totalRevenue - $totalCOGS;
    //     $totalOpex    = $opex->total_debit - $opex->total_credit;
    //     $operatingIncome = $grossProfit - $totalOpex;
    //     $totalNonOp   = $nonOpIncome->total_credit - $nonOpIncome->total_debit;
    //     $netIncome    = $operatingIncome + $totalNonOp;

    //     return [
    //         'total_income'   => round($totalRevenue + $totalNonOp, 2),
    //         'total_expenses' => round($totalCOGS + $totalOpex, 2),
    //         'net_profit'     => round($netIncome, 2),
    //     ];
    // }

    private function financialSummary($from, $to)
{
    $g = $this->accountGroups();

    $revenue = $this->applyEffectiveDateRange(
        AccountTransaction::whereIn('account_id', $g['revenue_ids']),
        $from,
        $to
    )->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')->first();

    $cogs = $this->applyEffectiveDateRange(
        AccountTransaction::whereIn('account_id', $g['cogs_ids']),
        $from,
        $to
    )->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')->first();

    $opex = $this->applyEffectiveDateRange(
        AccountTransaction::whereIn('account_id', $g['opex_ids']),
        $from,
        $to
    )->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')->first();

    $nonOpIncome = $this->applyEffectiveDateRange(
        AccountTransaction::whereIn('account_id', $g['non_op_income_ids']),
        $from,
        $to
    )->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')->first();

    $totalRevenue = $revenue->total_credit - $revenue->total_debit;
    // Closing stock adjustment: গুদামে থাকা মাল খরচ না
    $totalCOGS    = ($cogs->total_debit - $cogs->total_credit)
        - $this->stockAdjustment($from, $to);
    $grossProfit  = $totalRevenue - $totalCOGS;
    $totalOpex    = $opex->total_debit - $opex->total_credit;
    $operatingIncome = $grossProfit - $totalOpex;
    $totalNonOp   = $nonOpIncome->total_credit - $nonOpIncome->total_debit;
    $netIncome    = $operatingIncome + $totalNonOp;

    return [
        'total_income'   => round($totalRevenue + $totalNonOp, 2),
        'total_expenses' => round($totalCOGS + $totalOpex, 2),
        'net_profit'     => round($netIncome, 2),
    ];
}

    public function kpis(Request $request)
    {
        $range = $request->input('range', '7d');
        ['from' => $from, 'to' => $to, 'prevFrom' => $prevFrom, 'prevTo' => $prevTo] = $this->resolveRange($range);
        $current = $this->financialSummary($from->format('Y-m-d'), $to->format('Y-m-d'));
        $previous = ($prevFrom && $prevTo)
            ? $this->financialSummary($prevFrom->format('Y-m-d'), $prevTo->format('Y-m-d'))
            : ['total_income' => 0, 'total_expenses' => 0, 'net_profit' => 0];

        $pctChange = function ($current, $previous) {
            if ($previous == 0) return $current > 0 ? 100 : 0;
            return round((($current - $previous) / abs($previous)) * 100, 1);
        };

        // Pending Payments reflects unpaid Accounts Payable (parent 16) + count of overdue suppliers.
        $apAging = $this->buildAgingReport(16, false, 'all');
        $pendingPayments = $apAging['kpis']['unpaid_amount'];
        $overdueCount = collect($apAging['rows'] ?? [])
            ->filter(fn($r) => ($r['d1_30'] + $r['d31_60'] + $r['d61_90'] + $r['d91_plus']) > 0)
            ->count();

        return response()->json([
            'total_income'       => $current['total_income'],
            'income_change'      => $pctChange($current['total_income'], $previous['total_income']),
            'total_expenses'     => $current['total_expenses'],
            'expenses_change'    => $pctChange($current['total_expenses'], $previous['total_expenses']),
            'net_profit'         => $current['net_profit'],
            'net_profit_change'  => $pctChange($current['net_profit'], $previous['net_profit']),
            'pending_payments'   => $pendingPayments,
            'overdue_count'      => $overdueCount,
        ]);
    }

    public function kpiDetails(Request $request)
    {
        $type = $request->input('type');
        $range = $request->input('range', '7d');
        $perPage = (int) $request->input('per_page', 100);
        $all = $request->boolean('all');
        $g = $this->accountGroups();

        ['from' => $rangeFrom, 'to' => $rangeTo] = $this->resolveRange($range);

        $from = null;
        $to = null;

        switch ($type) {
            case 'total_income':
                $accountIds = array_merge($g['revenue_ids'], $g['non_op_income_ids']);
                $from = $rangeFrom;
                $to = $rangeTo;
                $direction = 'income';
                break;

            case 'total_expenses':
                $accountIds = array_merge($g['cogs_ids'], $g['opex_ids']);
                $from = $rangeFrom;
                $to = $rangeTo;
                $direction = 'expense';
                break;

            case 'net_profit':
                $accountIds = array_merge(
                    $g['revenue_ids'],
                    $g['cogs_ids'],
                    $g['opex_ids'],
                    $g['non_op_income_ids']
                );
                $from = $rangeFrom;
                $to = $rangeTo;
                $direction = 'mixed';
                break;

            case 'pending_payments':
                $accountIds = getOldAccount(0, 16)->pluck('id')->toArray(); // AP Payables
                $direction = 'ap';
                break;

            default:
                return response()->json(['message' => 'Invalid KPI type'], 422);
        }

        $query = AccountTransaction::with(['account', 'branch', 'customer'])
            ->whereIn('account_id', $accountIds);

        if ($from && $to) {
            $this->applyEffectiveDateRange($query, $from->format('Y-m-d'), $to->format('Y-m-d'));
        }

        $query->orderByRaw('COALESCE(voucher_date, DATE(created_at)) DESC')->orderByDesc('id');

        if ($all) {
            $collection = $query->get();
        } else {
            $paginated = $query->paginate($perPage);
            $collection = $paginated->getCollection();
        }

        $mapped = $collection->map(function ($t) use ($direction, $g) {

            if ($direction === 'mixed') {
                $isIncome = in_array($t->account_id, array_merge($g['revenue_ids'], $g['non_op_income_ids']));
            } else {
                $isIncome = $direction === 'income';
            }

            // if ($direction === 'ap') {
            //     $amount = $t->credit - $t->debit;
            // } elseif ($direction === 'ar') {
            //     $amount = $t->debit - $t->credit;
            // } else {
            //     $amount = $isIncome ? ($t->credit - $t->debit) : ($t->debit - $t->credit);
            // }

            if ($direction === 'ap') {
                $amount = $t->credit - $t->debit;
            } elseif ($direction === 'ar') {
                $amount = $t->debit - $t->credit;
            } elseif ($direction === 'mixed') {
                // Net profit modal: income positive, expense negative
                $amount = $isIncome ? ($t->credit - $t->debit) : -($t->debit - $t->credit);
            } else {
                $amount = $isIncome ? ($t->credit - $t->debit) : ($t->debit - $t->credit);
            }

            $effDate = $t->voucher_date ?? $t->created_at;

            return [
                'title'   => optional($t->account)->account_name
                    ?? optional($t->customer)->name
                    ?? ucwords(str_replace('_', ' ', $t->type)),
                'branch'  => optional($t->branch)->name ?? '-',
                'voucher' => $t->invoice ?? '-',
                'amount'  => round($amount, 2),
                'date'    => $effDate ? Carbon::parse($effDate)->format('d M Y') : '-',
            ];
        })->values();

       if (in_array($type, ['total_expenses', 'net_profit']) && $from && $to) {
        $stockAdj = $this->stockAdjustment($from->format('Y-m-d'), $to->format('Y-m-d'));
        if (abs($stockAdj) > 0.01) {
            $isProfit = $type === 'net_profit';
            $mapped->push([
                'title'   => $isProfit
                    ? ($stockAdj > 0 ? 'Add: Closing Stock' : 'Less: Stock Decrease')
                    : ($stockAdj > 0 ? 'Less: Closing Stock' : 'Add: Stock Decrease'),
                'branch'  => '-',
                'voucher' => '-',
                'amount'  => round($isProfit ? $stockAdj : -$stockAdj, 2),
                'date'    => $to->format('d M Y'),
            ]);
        }
    }

        if ($all) {
            return response()->json([
                'data'         => $mapped,
                'current_page' => 1,
                'last_page'    => 1,
                'total'        => $mapped->count(),
            ]);
        }

        return response()->json([
            'data'         => $mapped,
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'total'        => $paginated->total(),
        ]);
    }

    public function arApAging(Request $request)
    {
        // FIX: default 'year' → 'all' (aging point-in-time statement)
        $range = $request->input('range', 'all');
        return response()->json([
            'receivable' => $this->buildAgingReport(5, true, $range),
            'payable'    => $this->buildAgingReport(16, false, $range),
        ]);
    }

    private function buildAgingReport($parentId, $isAr, $range = null)
    {
        $from = $to = null;
        if ($range && $range !== 'all') {
            ['from' => $from, 'to' => $to] = $this->resolveRange($range);
        }

        $children = ChartOfAccount::where('parent_id', $parentId)
            ->get(['id', 'account_name']);

        // N+1 fix: descendant ids আগে বের করে মাত্র ৩টা batched query
        $childIds = []; // child_id => [descendant account ids]
        $allIds = [];
        foreach ($children as $acc) {
            $ids = getOldAccount(0, $acc->id)->pluck('id')->toArray();
            $childIds[$acc->id] = $ids;
            $allIds = array_merge($allIds, $ids);
        }
        $allIds = array_values(array_unique($allIds));

        $txnQuery = AccountTransaction::whereIn('account_id', $allIds)
            ->select('account_id', 'debit', 'credit', 'voucher_date', 'created_at');
        if ($from && $to) {
            $this->applyEffectiveDateRange($txnQuery, $from->format('Y-m-d'), $to->format('Y-m-d'));
        }
        $txnsByAccount = $txnQuery->get()->groupBy('account_id');

        // Opening balance (ledger tie-out-এর জন্য)
        $openingByAccount = ChartOfAccount::whereIn('id', $allIds)
            ->get(['id', 'opening_balance', 'balance_type'])
            ->mapWithKeys(fn($o) => [
                $o->id => ($o->balance_type === 'credit' ? -1 : 1) * (float) $o->opening_balance
            ]);

        $now = Carbon::now();
        $rows = [];        // true receivable/payable (total > 0)
        $advanceRows = []; // advance (total < 0) — Balance Sheet-এর মতো আলাদা section

        foreach ($children as $acc) {
            $ids = $childIds[$acc->id];
            $buckets = ['current' => 0, 'd1_30' => 0, 'd31_60' => 0, 'd61_90' => 0, 'd91_plus' => 0];

            // Opening → 91+ bucket (সবচেয়ে পুরনো)
            $openingTotal = 0;
            foreach ($ids as $id) {
                $openingTotal += $openingByAccount[$id] ?? 0;
            }
            $buckets['d91_plus'] += $isAr ? $openingTotal : -$openingTotal;

            foreach ($ids as $id) {
                if (!isset($txnsByAccount[$id])) continue;
                foreach ($txnsByAccount[$id] as $t) {
                    $amount = $isAr ? ($t->debit - $t->credit) : ($t->credit - $t->debit);

                    // voucher_date ভিত্তিক বয়স; future-dated → Current
                    $voucherDate = Carbon::parse($t->voucher_date ?? $t->created_at)->startOfDay();
                    $days = $voucherDate->isFuture() ? 0 : (int) $voucherDate->diffInDays($now, true);

                    if ($days <= 0) {
                        $buckets['current'] += $amount;
                    } elseif ($days <= 30) {
                        $buckets['d1_30'] += $amount;
                    } elseif ($days <= 60) {
                        $buckets['d31_60'] += $amount;
                    } elseif ($days <= 90) {
                        $buckets['d61_90'] += $amount;
                    } else {
                        $buckets['d91_plus'] += $amount;
                    }
                }
            }

            $total = array_sum($buckets);
            if (round($total, 2) == 0) continue; // fully settled

            if ($total > 0) {
                $normalized = $this->normalizeAgingBucketsFIFO($buckets);
                $rows[] = [
                    'id'       => $acc->id,
                    'name'     => $acc->account_name,
                    'current'  => round($normalized['current'], 2),
                    'd1_30'    => round($normalized['d1_30'], 2),
                    'd31_60'   => round($normalized['d31_60'], 2),
                    'd61_90'   => round($normalized['d61_90'], 2),
                    'd91_plus' => round($normalized['d91_plus'], 2),
                    'total'    => round($total, 2),
                ];
            } else {
                // BS-style classification: advance আলাদা section-এ যাবে।
                // Bucket-wise negate (শুধু abs নয়) যাতে bucket-যোগফল total-এর সাথে মেলে।
                $rowsNeg = [];
                foreach (['current', 'd1_30', 'd31_60', 'd61_90', 'd91_plus'] as $b) {
                    $rowsNeg[$b] = -$buckets[$b];
                }
                $normalizedAdv = $this->normalizeAgingBucketsFIFO($rowsNeg);
                $advanceRows[] = [
                    'id'       => $acc->id,
                    'name'     => $acc->account_name,
                    'current'  => round($normalizedAdv['current'], 2),
                    'd1_30'    => round($normalizedAdv['d1_30'], 2),
                    'd31_60'   => round($normalizedAdv['d31_60'], 2),
                    'd61_90'   => round($normalizedAdv['d61_90'], 2),
                    'd91_plus' => round($normalizedAdv['d91_plus'], 2),
                    'total'    => round(-$total, 2),
                ];
            }
        }

        usort($rows, fn($a, $b) => $b['total'] <=> $a['total']);
        usort($advanceRows, fn($a, $b) => $b['total'] <=> $a['total']);

        $sumBuckets = fn($rs) => [
            'current'  => round(array_sum(array_column($rs, 'current')), 2),
            'd1_30'    => round(array_sum(array_column($rs, 'd1_30')), 2),
            'd31_60'   => round(array_sum(array_column($rs, 'd31_60')), 2),
            'd61_90'   => round(array_sum(array_column($rs, 'd61_90')), 2),
            'd91_plus' => round(array_sum(array_column($rs, 'd91_plus')), 2),
            'total'    => round(array_sum(array_column($rs, 'total')), 2),
        ];

        $grand = $sumBuckets($rows);
        $advanceGrand = $sumBuckets($advanceRows);

        $top10 = collect($rows)->take(10)->map(fn($r) => [
            'label'  => $r['name'],
            'amount' => $r['total'],
        ])->values();

        $advanceTop10 = collect($advanceRows)->take(10)->map(fn($r) => [
            'label'  => $r['name'],
            'amount' => $r['total'],
        ])->values();

        return [
            'kpis' => [
                'unpaid_amount'   => $grand['total'],
                'advance_amount'  => $advanceGrand['total'],
                'advance_label'   => $isAr ? 'Customer Advances' : 'Advances to Suppliers',
                'overdue_amount'  => round($grand['d1_30'] + $grand['d31_60'] + $grand['d61_90'] + $grand['d91_plus'], 2),
                'overdue_30_plus' => round($grand['d31_60'] + $grand['d61_90'] + $grand['d91_plus'], 2),
                'overdue_90_plus' => $grand['d91_plus'],
            ],
            'top10' => $top10,
            'advance_top10' => $advanceTop10,
            'rows'  => $rows,
            'advance_rows' => $advanceRows,
            'grand' => $grand,
            'advance_grand' => $advanceGrand,
        ];
    }

    /**
     * Aging drill-down — account name-এ click করলে ওই account-এর
     * transaction গুলো bucket-wise modal-এ দেখাবে (professional ERP pattern)
     *
     * UPDATED 2026-10-24: group-এর নিচের ledger breakdown যোগ করা হয়েছে।
     * Main table-এ group merged-ই থাকবে; modal-এ 'ledgers' array-তে প্রতিটা
     * descendant ledger-এর আলাদা bucket-wise total আসবে, যাতে Advance from
     * Customers / Advance to Suppliers-এর non-zero advance কোন কোন ledger
     * থেকে এসেছে তা দেখা যায়। ledger total-গুলোর যোগফল = net_total (tie-out)।
     */
    public function agingAccountDetails(Request $request)
    {
        $childId = (int) $request->input('child_id');
        $isAr = $request->boolean('is_ar', true);
        $range = $request->input('range', 'all');

        $account = ChartOfAccount::find($childId);
        if (!$account) {
            return response()->json(['message' => 'Account not found'], 404);
        }

        // buildAgingReport-এর মতোই descendant ids
        $ids = getOldAccount(0, $childId)->pluck('id')->toArray();
        if (empty($ids)) {
            $ids = [$childId];
        }

        $from = $to = null;
        if ($range && $range !== 'all') {
            ['from' => $from, 'to' => $to] = $this->resolveRange($range);
        }

        // UPDATED: account_id সহ select — per-ledger breakdown-এর জন্য
        $query = AccountTransaction::whereIn('account_id', $ids)
            ->select('id', 'account_id', 'voucher_date', 'created_at', 'invoice', 'type', 'remark', 'debit', 'credit')
            ->orderByRaw('COALESCE(voucher_date, DATE(created_at)) DESC')
            ->orderByDesc('id');
        if ($from && $to) {
            $this->applyEffectiveDateRange($query, $from->format('Y-m-d'), $to->format('Y-m-d'));
        }
        $txns = $query->get();

        // Opening balance — buildAgingReport-এর মতো 91+ bucket-এ
        $openingByAccount = ChartOfAccount::whereIn('id', $ids)
            ->get(['id', 'opening_balance', 'balance_type'])
            ->mapWithKeys(fn($o) => [
                $o->id => ($o->balance_type === 'credit' ? -1 : 1) * (float) $o->opening_balance
            ]);
        $openingTotal = 0;
        foreach ($ids as $id) {
            $openingTotal += $openingByAccount[$id] ?? 0;
        }
        $openingTotal = $isAr ? $openingTotal : -$openingTotal;

        // NEW: descendant ledger-গুলোর নাম
        $ledgerNames = ChartOfAccount::whereIn('id', $ids)
            ->get(['id', 'account_name'])
            ->mapWithKeys(fn($a) => [$a->id => $a->account_name]);

        $now = Carbon::now();
        $buckets = [
            'current'  => ['key' => 'current',  'label' => 'Current',    'total' => 0, 'transactions' => []],
            'd1_30'    => ['key' => 'd1_30',    'label' => '1-30 Days',  'total' => 0, 'transactions' => []],
            'd31_60'   => ['key' => 'd31_60',   'label' => '31-60 Days', 'total' => 0, 'transactions' => []],
            'd61_90'   => ['key' => 'd61_90',   'label' => '61-90 Days', 'total' => 0, 'transactions' => []],
            'd91_plus' => ['key' => 'd91_plus', 'label' => '91+ Days',   'total' => 0, 'transactions' => []],
        ];

        // NEW: per-ledger bucket totals — opening প্রতিটা ledger-এর নিজের 91+ bucket-এ
        $ledgerBuckets = [];
        foreach ($ids as $id) {
            $ledgerBuckets[$id] = ['current' => 0, 'd1_30' => 0, 'd31_60' => 0, 'd61_90' => 0, 'd91_plus' => 0];
            $op = $openingByAccount[$id] ?? 0;
            $ledgerBuckets[$id]['d91_plus'] += $isAr ? $op : -$op;
        }

        foreach ($txns as $t) {
            $amount = $isAr ? ($t->debit - $t->credit) : ($t->credit - $t->debit);

            $voucherDate = Carbon::parse($t->voucher_date ?? $t->created_at)->startOfDay();
            $days = $voucherDate->isFuture() ? 0 : (int) $voucherDate->diffInDays($now, true);

            if ($days <= 0) {
                $bk = 'current';
            } elseif ($days <= 30) {
                $bk = 'd1_30';
            } elseif ($days <= 60) {
                $bk = 'd31_60';
            } elseif ($days <= 90) {
                $bk = 'd61_90';
            } else {
                $bk = 'd91_plus';
            }

            $effDate = $t->voucher_date ?? $t->created_at;
            $buckets[$bk]['total'] += $amount;
            $buckets[$bk]['transactions'][] = [
                'date'    => $effDate ? Carbon::parse($effDate)->format('d M Y') : '-',
                'voucher' => $t->invoice ?? '-',
                'type'    => ucwords(str_replace('_', ' ', $t->type ?? '')),
                'remark'  => $t->remark ?? '-',
                'debit'   => round((float) $t->debit, 2),
                'credit'  => round((float) $t->credit, 2),
                'amount'  => round($amount, 2),
            ];

            // NEW: একই transaction তার নিজের ledger-এর bucket-এও যোগ হবে
            $ledgerBuckets[$t->account_id][$bk] += $amount;
        }

        if (round($openingTotal, 2) != 0) {
            $buckets['d91_plus']['total'] += $openingTotal;
            array_unshift($buckets['d91_plus']['transactions'], [
                'date'    => '-',
                'voucher' => 'OPENING',
                'type'    => 'Opening Balance',
                'remark'  => 'Opening balance carried forward',
                'debit'   => null,
                'credit'  => null,
                'amount'  => round($openingTotal, 2),
            ]);
        }

        $grand = 0;
        $out = [];
        foreach ($buckets as $b) {
            $b['total'] = round($b['total'], 2);
            $grand += $b['total'];
            $out[] = $b;
        }

        // NEW: ledgers array — শুধু non-zero ledger (Balance Sheet-এর মতো zero skip)।
        // Sign convention modal-এর bucket-গুলোর মতোই signed, তাই
        // sum(ledgers[].total) == net_total (tie-out)।
        $ledgers = [];
        foreach ($ids as $id) {
            $lb = $ledgerBuckets[$id];
            $ltotal = array_sum($lb);
            if (round($ltotal, 2) == 0) continue;
            $ledgers[] = [
                'id'       => $id,
                'name'     => $ledgerNames[$id] ?? ('Account #' . $id),
                'current'  => round($lb['current'], 2),
                'd1_30'    => round($lb['d1_30'], 2),
                'd31_60'   => round($lb['d31_60'], 2),
                'd61_90'   => round($lb['d61_90'], 2),
                'd91_plus' => round($lb['d91_plus'], 2),
                'total'    => round($ltotal, 2),
            ];
        }
        usort($ledgers, fn($a, $b) => abs($b['total']) <=> abs($a['total']));

        return response()->json([
            'account_name' => $account->account_name,
            'is_ar'        => $isAr,
            'is_advance'   => $grand < 0,
            'net_total'    => round($grand, 2),
            'txn_count'    => $txns->count(),
            'buckets'      => $out,
            'ledgers'      => $ledgers, // NEW: group-এর নিচের ledger breakdown
        ]);
    }

    public function bankCashBalance()
    {
        $cashAccounts = $this->buildBankCashRows(7, 'Cash in Hand');
        $bankAccounts = $this->buildBankCashRows(8, 'Bank');

        $allAccounts = $cashAccounts->concat($bankAccounts)->sortByDesc('balance')->values();

        $totalCash  = round($cashAccounts->sum('balance'), 2);
        $totalBank  = round($bankAccounts->sum('balance'), 2);
        $grandTotal = round($totalCash + $totalBank, 2);

        $allIds = array_merge(
            getOldAccount(0, 7)->pluck('id')->toArray(),
            getOldAccount(0, 8)->pluck('id')->toArray()
        );

        $todayTxns = AccountTransaction::whereIn('account_id', $allIds)
            ->whereRaw('DATE(COALESCE(voucher_date, created_at)) = ?', [Carbon::today()->format('Y-m-d')])
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(debit),0)+COALESCE(SUM(credit),0) as amt')
            ->first();

        return response()->json([
            'total_cash'                => $totalCash,
            'total_bank'                => $totalBank,
            'grand_total'               => $grandTotal,
            'cash_accounts_count'       => $cashAccounts->count(),
            'bank_accounts_count'       => $bankAccounts->count(),
            'today_transactions_count'  => (int) $todayTxns->cnt,
            'today_transactions_amount' => round($todayTxns->amt, 2),
            'accounts'                  => $allAccounts,
        ]);
    }

    private function buildBankCashRows($parentId, $type)
    {
        $children = ChartOfAccount::where('parent_id', $parentId)
            ->get(['id', 'account_name', 'account_code', 'status', 'opening_balance', 'balance_type']);

        // if ($children->isEmpty()) {
        //     $parentAcc = ChartOfAccount::find($parentId);
        //     if ($parentAcc) {
        //         $children = collect([$parentAcc]);
        //     }
        // }

        $parentAcc = ChartOfAccount::find($parentId);
        if ($parentAcc) {
            $parentTxnCount = AccountTransaction::where('account_id', $parentId)->count();
            if ($children->isEmpty() || $parentTxnCount > 0 || (float) $parentAcc->opening_balance != 0) {
                $children = collect([$parentAcc])->concat($children);
            }
        }

        // return $children->map(function ($acc) use ($type) {
        //     $ids = getOldAccount(0, $acc->id)->pluck('id')->toArray();
        return $children->map(function ($acc) use ($type, $parentId) {
    
         $ids = $acc->id == $parentId
        ? [$parentId]
        : getOldAccount(0, $acc->id)->pluck('id')->toArray();

            $sum = AccountTransaction::whereIn('account_id', $ids)
                ->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')
                ->first();

            $txnBalance = $sum->total_debit - $sum->total_credit;

            $opening = $acc->balance_type === 'credit'
                ? -1 * $acc->opening_balance
                : $acc->opening_balance;

            return [
                'id'             => $acc->id,
                'name'           => $acc->account_name,
                'account_number' => $acc->account_code ?? '-',
                'type'           => $type,
                'status'         => $acc->status,
                'balance'        => round($opening + $txnBalance, 2),
            ];
        });
    }

    // public function cashFlow(Request $request)
    // {
    //     $range = $request->input('range', 'this_year');

    //     if ($range === 'last_year') {
    //         $year = Carbon::now()->subYear()->year;
    //         $start = Carbon::create($year, 1, 1)->startOfDay();
    //         $end   = Carbon::create($year, 12, 31)->endOfDay();
    //     } elseif ($range === 'last_6_months') {
    //         $start = Carbon::now()->subMonths(5)->startOfMonth();
    //         $end   = Carbon::now()->endOfMonth();
    //     } else { // this_year
    //         $start = Carbon::now()->startOfYear();
    //         $end   = Carbon::now()->endOfYear();
    //     }

    //     $g = $this->accountGroups();
    //     $startStr = $start->format('Y-m-d');
    //     $endStr   = $end->format('Y-m-d');

    //     $income = $this->applyEffectiveDateRange(
    //         AccountTransaction::whereIn('account_id', array_merge($g['revenue_ids'], $g['non_op_income_ids'])),
    //         $startStr,
    //         $endStr
    //     )->selectRaw('YEAR(COALESCE(voucher_date, created_at)) as y, MONTH(COALESCE(voucher_date, created_at)) as m, COALESCE(SUM(credit),0)-COALESCE(SUM(debit),0) as val')
    //         ->groupBy('y', 'm')->get()->keyBy(fn($r) => $r->y . '-' . $r->m);

    //     $expense = $this->applyEffectiveDateRange(
    //         AccountTransaction::whereIn('account_id', array_merge($g['cogs_ids'], $g['opex_ids'])),
    //         $startStr,
    //         $endStr
    //     )->selectRaw('YEAR(COALESCE(voucher_date, created_at)) as y, MONTH(COALESCE(voucher_date, created_at)) as m, COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) as val')
    //         ->groupBy('y', 'm')->get()->keyBy(fn($r) => $r->y . '-' . $r->m);

    //     $labels = [];
    //     $incomeData = [];
    //     $expenseData = [];
    //     $netData = [];

    //     $cursor = $start->copy()->startOfMonth();
    //     while ($cursor <= $end) {
    //         $key = $cursor->year . '-' . $cursor->month;
    //         $inc = round($income[$key]->val ?? 0, 2);
    //         $exp = round($expense[$key]->val ?? 0, 2);

    //         $labels[] = $cursor->format('M');
    //         $incomeData[] = $inc;
    //         $expenseData[] = $exp;
    //         $netData[] = round($inc - $exp, 2);

    //         $cursor->addMonth();
    //     }

    //     return response()->json([
    //         'labels'   => $labels,
    //         'income'   => $incomeData,
    //         'expenses' => $expenseData,
    //         'net'      => $netData,
    //     ]);
    // }

    public function cashFlow(Request $request)
{
    $range = $request->input('range', 'this_year');

    if ($range === 'last_year') {
        $year = Carbon::now()->subYear()->year;
        $start = Carbon::create($year, 1, 1)->startOfDay();
        $end   = Carbon::create($year, 12, 31)->endOfDay();
    } elseif ($range === 'last_6_months') {
        $start = Carbon::now()->subMonths(5)->startOfMonth();
        $end   = Carbon::now()->endOfMonth();
    } else { // this_year
        $start = Carbon::now()->startOfYear();
        $end   = Carbon::now()->endOfYear();
    }

    $g = $this->accountGroups();
    $startStr = $start->format('Y-m-d');
    $endStr   = $end->format('Y-m-d');

    $income = $this->applyEffectiveDateRange(
        AccountTransaction::whereIn('account_id', array_merge($g['revenue_ids'], $g['non_op_income_ids'])),
        $startStr,
        $endStr
    )->selectRaw('YEAR(COALESCE(voucher_date, created_at)) as y, MONTH(COALESCE(voucher_date, created_at)) as m, COALESCE(SUM(credit),0)-COALESCE(SUM(debit),0) as val')
        ->groupBy('y', 'm')->get()->keyBy(fn($r) => $r->y . '-' . $r->m);

    $expense = $this->applyEffectiveDateRange(
        AccountTransaction::whereIn('account_id', array_merge($g['cogs_ids'], $g['opex_ids'])),
        $startStr,
        $endStr
    )->selectRaw('YEAR(COALESCE(voucher_date, created_at)) as y, MONTH(COALESCE(voucher_date, created_at)) as m, COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) as val')
        ->groupBy('y', 'm')->get()->keyBy(fn($r) => $r->y . '-' . $r->m);

    $labels = [];
    $incomeData = [];
    $expenseData = [];
    $netData = [];

    $cursor = $start->copy()->startOfMonth();
    while ($cursor <= $end) {
        $key = $cursor->year . '-' . $cursor->month;
        $inc = round($income[$key]->val ?? 0, 2);
        $exp = round($expense[$key]->val ?? 0, 2);

        // ওই মাসের closing stock adjustment expense থেকে বাদ
        $monthFrom = $cursor->copy()->startOfMonth()->format('Y-m-d');
        $monthTo   = $cursor->copy()->endOfMonth()->format('Y-m-d');
        $exp = round($exp - $this->stockAdjustment($monthFrom, $monthTo), 2);

        $labels[] = $cursor->format('M');
        $incomeData[] = $inc;
        $expenseData[] = $exp;
        $netData[] = round($inc - $exp, 2);

        $cursor->addMonth();
    }

    return response()->json([
        'labels'   => $labels,
        'income'   => $incomeData,
        'expenses' => $expenseData,
        'net'      => $netData,
    ]);
}

    // public function expenseBreakdown(Request $request)
    // {
    //     $range = $request->input('range');

    //     if ($range) {
    //         ['from' => $fromDate, 'to' => $toDate] = $this->resolveRange($range);
    //         $from = $fromDate->format('Y-m-d');
    //         $to   = $toDate->format('Y-m-d');
    //     } else {
    //         $from = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
    //         $to   = $request->input('to_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
    //     }

    //     $colors = ['#059669', '#a3e635', '#ef4444', '#7c3aed', '#f59e0b', '#3b82f6', '#ec4899'];

    //     // Include Indirect Expenses children + Direct Expenses (22) + Purchase/COGS (24)
    //     // so Expense Breakdown matches the Total Expenses KPI card.
    //     $sumRange = function (array $ids) use ($from, $to) {
    //         if (empty($ids)) return 0.0;
    //         $sum = $this->applyEffectiveDateRange(
    //             AccountTransaction::whereIn('account_id', $ids),
    //             $from,
    //             $to
    //         )->selectRaw('COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) as val')->first();
    //         return round((float) ($sum->val ?? 0), 2);
    //     };

    //     $entries = collect();

    //     $opexChildren = \App\Models\Accounts::where('parent_id', 23)->get(['id', 'account_name']);
    //     foreach ($opexChildren as $acc) {
    //         $amt = $sumRange(getOldAccount(0, $acc->id)->pluck('id')->toArray());
    //         if ($amt > 0) {
    //             $entries->push(['label' => $acc->account_name, 'amount' => $amt]);
    //         }
    //     }

    //     $directExpAmt = $sumRange(getOldAccount(0, 22)->pluck('id')->toArray());
    //     if ($directExpAmt > 0) {
    //         $entries->push(['label' => 'Direct Expenses', 'amount' => $directExpAmt]);
    //     }

    //     $purchaseAmt = $sumRange(getOldAccount(0, 24)->pluck('id')->toArray());
    //     if ($purchaseAmt > 0) {
    //         $entries->push(['label' => 'Purchase / COGS', 'amount' => $purchaseAmt]);
    //     }

    //     $data = $entries->sortByDesc('amount')->values()->map(function ($entry, $i) use ($colors) {
    //         return [
    //             'label'  => $entry['label'],
    //             'amount' => $entry['amount'],
    //             'color'  => $colors[$i % count($colors)],
    //         ];
    //     });

    //     return response()->json($data);
    // }

    // public function expenseBreakdown(Request $request)
    // {
    //     $range = $request->input('range');

    //     if ($range) {
    //         ['from' => $fromDate, 'to' => $toDate] = $this->resolveRange($range);
    //         $from = $fromDate->format('Y-m-d');
    //         $to   = $toDate->format('Y-m-d');
    //     } else {
    //         $from = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
    //         $to   = $request->input('to_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
    //     }

    //     $colors = ['#059669', '#a3e635', '#ef4444', '#7c3aed', '#f59e0b', '#3b82f6', '#ec4899'];

    //     // Include Indirect Expenses children + Direct Expenses (22) + Purchase/COGS (24)
    //     // so Expense Breakdown matches the Total Expenses KPI card.
    //     $sumRange = function (array $ids) use ($from, $to) {
    //         if (empty($ids)) return 0.0;
    //         $sum = $this->applyEffectiveDateRange(
    //             AccountTransaction::whereIn('account_id', $ids),
    //             $from,
    //             $to
    //         )->selectRaw('COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) as val')->first();
    //         return round((float) ($sum->val ?? 0), 2);
    //     };

    //     $entries = collect();

    //     $opexChildren = \App\Models\Accounts::where('parent_id', 23)->get(['id', 'account_name']);
    //     foreach ($opexChildren as $acc) {
    //         $amt = $sumRange(getOldAccount(0, $acc->id)->pluck('id')->toArray());
    //         if ($amt > 0) {
    //             $entries->push(['label' => $acc->account_name, 'amount' => $amt]);
    //         }
    //     }

    //     // Purchase Return Direct Expenses (22)-এর child, কিন্তু breakdown-এ
    //     // Purchase থেকে বাদ দিয়ে Net Purchase দেখাতে হবে
    //     $purchaseReturnIds = \App\Models\Accounts::where('account_name', 'Purchase Return')
    //         ->pluck('id')->toArray();

    //     $directExpIds = array_values(array_diff(
    //         getOldAccount(0, 22)->pluck('id')->toArray(),
    //         $purchaseReturnIds
    //     ));
    //     $directExpAmt = $sumRange($directExpIds);
    //     if ($directExpAmt > 0) {
    //         $entries->push(['label' => 'Direct Expenses', 'amount' => $directExpAmt]);
    //     }

    //     $purchaseAmt = $sumRange(getOldAccount(0, 24)->pluck('id')->toArray());
    //     $purchaseReturnAmt = -$sumRange($purchaseReturnIds); // credit balance, তাই minus করে positive
    //     $netPurchaseAmt = $purchaseAmt - $purchaseReturnAmt;
    //     if ($netPurchaseAmt > 0) {
    //         $entries->push(['label' => 'Net Purchase', 'amount' => $netPurchaseAmt]);
    //     }

    //     $data = $entries->sortByDesc('amount')->values()->map(function ($entry, $i) use ($colors) {
    //         return [
    //             'label'  => $entry['label'],
    //             'amount' => $entry['amount'],
    //             'color'  => $colors[$i % count($colors)],
    //         ];
    //     });

    //     return response()->json($data);
    // }

    // public function expenseBreakdown(Request $request)
    // {
    //     $range = $request->input('range');

    //     if ($range) {
    //         ['from' => $fromDate, 'to' => $toDate] = $this->resolveRange($range);
    //         $from = $fromDate->format('Y-m-d');
    //         $to   = $toDate->format('Y-m-d');
    //     } else {
    //         $from = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
    //         $to   = $request->input('to_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
    //     }

    //     $colors = ['#059669', '#a3e635', '#ef4444', '#7c3aed', '#f59e0b', '#3b82f6', '#ec4899'];

    //     $sumRange = function (array $ids) use ($from, $to) {
    //         if (empty($ids)) return 0.0;
    //         $sum = $this->applyEffectiveDateRange(
    //             AccountTransaction::whereIn('account_id', $ids),
    //             $from,
    //             $to
    //         )->selectRaw('COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) as val')->first();
    //         return round((float) ($sum->val ?? 0), 2);
    //     };

    //     $entries = collect();

    //     $opexChildren = \App\Models\Accounts::where('parent_id', 23)->get(['id', 'account_name']);
    //     foreach ($opexChildren as $acc) {
    //         $amt = $sumRange(getOldAccount(0, $acc->id)->pluck('id')->toArray());
    //         if ($amt > 0) {
    //             $entries->push(['label' => $acc->account_name, 'amount' => $amt]);
    //         }
    //     }

    //     $purchaseReturnIds = \App\Models\Accounts::where('account_name', 'Purchase Return')
    //         ->pluck('id')->toArray();

    //     $directExpIds = array_values(array_diff(
    //         getOldAccount(0, 22)->pluck('id')->toArray(),
    //         $purchaseReturnIds
    //     ));
    //     $directExpAmt = $sumRange($directExpIds);
    //     if ($directExpAmt > 0) {
    //         $entries->push(['label' => 'Direct Expenses', 'amount' => $directExpAmt]);
    //     }

    //     $purchaseAmt = $sumRange(getOldAccount(0, 24)->pluck('id')->toArray());
    //     $purchaseReturnAmt = -$sumRange($purchaseReturnIds);
    //     $netPurchaseAmt = $purchaseAmt - $purchaseReturnAmt;
    //     if ($netPurchaseAmt > 0) {
    //         $entries->push(['label' => 'Net Purchase', 'amount' => $netPurchaseAmt]);
    //     }

    //     // Closing stock বাদ: breakdown total যেন expense card-এর সাথে মেলে
    //     $stockAdj = $this->stockAdjustment($from, $to);
    //     if (abs($stockAdj) > 0.01) {
    //         $entries->push([
    //             'label'  => $stockAdj > 0 ? 'Less: Closing Stock' : 'Add: Stock Decrease',
    //             'amount' => -$stockAdj,
    //         ]);
    //     }

    //     $data = $entries->sortByDesc('amount')->values()->map(function ($entry, $i) use ($colors) {
    //         return [
    //             'label'  => $entry['label'],
    //             'amount' => $entry['amount'],
    //             'color'  => $colors[$i % count($colors)],
    //         ];
    //     });

    //     return response()->json($data);
    // }

    public function expenseBreakdown(Request $request)
{
    $range = $request->input('range');

    if ($range) {
        ['from' => $fromDate, 'to' => $toDate] = $this->resolveRange($range);
        $from = $fromDate->format('Y-m-d');
        $to   = $toDate->format('Y-m-d');
    } else {
        $from = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $to   = $request->input('to_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
    }

    $colors = ['#059669', '#a3e635', '#ef4444', '#7c3aed', '#f59e0b', '#3b82f6', '#ec4899'];

    $sumRange = function (array $ids) use ($from, $to) {
        if (empty($ids)) return 0.0;
        $sum = $this->applyEffectiveDateRange(
            AccountTransaction::whereIn('account_id', $ids),
            $from,
            $to
        )->selectRaw('COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) as val')->first();
        return round((float) ($sum->val ?? 0), 2);
    };

    $entries = collect();

    $opexChildren = \App\Models\Accounts::where('parent_id', 23)->get(['id', 'account_name']);
    foreach ($opexChildren as $acc) {
        $amt = $sumRange(getOldAccount(0, $acc->id)->pluck('id')->toArray());
        if ($amt > 0) {
            $entries->push(['label' => $acc->account_name, 'amount' => $amt]);
        }
    }

    $purchaseReturnIds = \App\Models\Accounts::where('account_name', 'Purchase Return')
        ->pluck('id')->toArray();

    $directExpIds = array_values(array_diff(
        getOldAccount(0, 22)->pluck('id')->toArray(),
        $purchaseReturnIds
    ));
    $directExpAmt = $sumRange($directExpIds);
    if ($directExpAmt > 0) {
        $entries->push(['label' => 'Direct Expenses', 'amount' => $directExpAmt]);
    }

    // Net Purchase থেকে closing stock বাদ দিয়ে একটাই COGS entry
    // (আলাদা negative entry থাকলে frontend percentage অদ্ভুত দেখায়: 164% / -64%)
    $purchaseAmt = $sumRange(getOldAccount(0, 24)->pluck('id')->toArray());
    $purchaseReturnAmt = -$sumRange($purchaseReturnIds);
    $netPurchaseAmt = $purchaseAmt - $purchaseReturnAmt;
    $stockAdj = $this->stockAdjustment($from, $to);
    $cogsAmt = round($netPurchaseAmt - $stockAdj, 2);
    if ($cogsAmt > 0) {
        $entries->push(['label' => 'COGS', 'amount' => $cogsAmt]);
    }

    $data = $entries->sortByDesc('amount')->values()->map(function ($entry, $i) use ($colors) {
        return [
            'label'  => $entry['label'],
            'amount' => $entry['amount'],
            'color'  => $colors[$i % count($colors)],
        ];
    });

    return response()->json($data);
}

    public function revenueComparison()
    {
        $g = $this->accountGroups();
        $thisYear = Carbon::now()->year;
        $lastYear = $thisYear - 1;

        $rows = AccountTransaction::whereIn('account_id', array_merge($g['revenue_ids'], $g['non_op_income_ids']))
            ->whereIn(DB::raw('YEAR(COALESCE(voucher_date, created_at))'), [$thisYear, $lastYear])
            ->selectRaw('YEAR(COALESCE(voucher_date, created_at)) as y, MONTH(COALESCE(voucher_date, created_at)) as m, COALESCE(SUM(credit),0)-COALESCE(SUM(debit),0) as val')
            ->groupBy('y', 'm')->get();

        $byYearMonth = [];
        foreach ($rows as $r) {
            $byYearMonth[$r->y][$r->m] = round($r->val, 2);
        }

        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $thisYearData = [];
        $lastYearData = [];
        for ($m = 1; $m <= 12; $m++) {
            $thisYearData[] = $byYearMonth[$thisYear][$m] ?? null;
            $lastYearData[] = $byYearMonth[$lastYear][$m] ?? null;
        }

        return response()->json([
            'labels'    => $months,
            'this_year' => $thisYearData,
            'last_year' => $lastYearData,
        ]);
    }

    public function transactions(Request $request)
    {
        $from   = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $to     = $request->input('to_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $type   = $request->input('type');
        $search = $request->input('search');
        $g = $this->accountGroups();

        $allIncomeIds = array_merge($g['revenue_ids'], $g['non_op_income_ids']);

        $query = $this->applyEffectiveDateRange(
            AccountTransaction::with('account', 'branch', 'project'),
            $from,
            $to
        );

        if ($type === 'income') {
            $query->whereIn('account_id', $allIncomeIds);
        } elseif ($type === 'expense') {
            $query->whereIn('account_id', array_merge($g['cogs_ids'], $g['opex_ids']));
        } else {
            $query->whereIn('account_id', array_merge($allIncomeIds, $g['cogs_ids'], $g['opex_ids']));
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice', 'like', "%{$search}%")
                    ->orWhere('remark', 'like', "%{$search}%");
            });
        }

        $data = $query->orderByRaw('COALESCE(voucher_date, DATE(created_at)) DESC')->orderByDesc('id')->take(200)->get()->map(function ($t) use ($allIncomeIds) {
            $isIncome = in_array($t->account_id, $allIncomeIds);
            $amount = $isIncome ? ($t->credit - $t->debit) : ($t->debit - $t->credit);
            $effDate = $t->voucher_date ?? $t->created_at;

            return [
                'type'      => $t->type,
                'direction' => $isIncome ? 'income' : 'expense',
                'descaption' => $t->remark ?? '-',
                'title'     => optional($t->account)->account_name ?? 'N/A',
                'voucher'   => $t->invoice ?? '-',
                'branch' => $t->branch?->name
                    ?? $t->project?->name
                    ?? '-',
                'amount'    => $amount ?? '',
                'date'      => $effDate ? Carbon::parse($effDate)->format('d M Y') : '-',
            ];
        });

        return response()->json($data);
    }

    public function invoices(Request $request)
    {
        return response()->json([]);
    }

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
        $gl = AccountTransaction::whereIn('account_id', $stockInHandIds)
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

// class FinancialDashboardApiController extends Controller
// {
//     private function resolveRange(string $range)
//     {
//         $now = Carbon::now();
//         switch ($range) {
//             case 'today':
//                 $from = $now->copy()->startOfDay();
//                 $to = $now->copy()->endOfDay();
//                 $prevFrom = $now->copy()->subDay()->startOfDay();
//                 $prevTo = $now->copy()->subDay()->endOfDay();
//                 break;
//             case 'month':
//                 $from = $now->copy()->startOfMonth();
//                 $to = $now->copy()->endOfMonth();
//                 $prevFrom = $now->copy()->subMonthNoOverflow()->startOfMonth();
//                 $prevTo = $now->copy()->subMonthNoOverflow()->endOfMonth();
//                 break;
//             case '30d':
//                 $from = $now->copy()->subDays(29)->startOfDay();
//                 $to = $now->copy()->endOfDay();
//                 $prevFrom = $now->copy()->subDays(59)->startOfDay();
//                 $prevTo = $now->copy()->subDays(30)->endOfDay();
//                 break;
//             case '90d':
//                 $from = $now->copy()->subDays(89)->startOfDay();
//                 $to = $now->copy()->endOfDay();
//                 $prevFrom = $now->copy()->subDays(179)->startOfDay();
//                 $prevTo = $now->copy()->subDays(90)->endOfDay();
//                 break;
//             case 'year':
//                 $from = $now->copy()->startOfYear();
//                 $to = $now->copy()->endOfYear();
//                 $prevFrom = $now->copy()->subYear()->startOfYear();
//                 $prevTo = $now->copy()->subYear()->endOfYear();
//                 break;
//             case 'all':
//                 $from = Carbon::create(2000, 1, 1)->startOfDay(); // TODO-CONFIRM: earliest txn date diye replace koro
//                 $to = $now->copy()->endOfDay();
//                 $prevFrom = null;
//                 $prevTo = null;
//                 break;
//             case '7d':
//             default:
//                 $from = $now->copy()->subDays(6)->startOfDay();
//                 $to = $now->copy()->endOfDay();
//                 $prevFrom = $now->copy()->subDays(13)->startOfDay();
//                 $prevTo = $now->copy()->subDays(7)->endOfDay();
//                 break;
//         }
//         return compact('from', 'to', 'prevFrom', 'prevTo');
//     }

//     private function accountGroups()
//     {
//         return [
//             'revenue_ids' => array_merge(
//                 getOldAccount(0, 18)->pluck('id')->toArray(), // Direct Income
//                 getOldAccount(0, 19)->pluck('id')->toArray()  // Indirect Income
//             ),
//             'cogs_ids' => array_merge(
//                 getOldAccount(0, 22)->pluck('id')->toArray(), // Direct Expense
//                 getOldAccount(0, 24)->pluck('id')->toArray()  // Purchases
//             ),
//             'opex_ids'          => getOldAccount(0, 23)->pluck('id')->toArray(), // Operating Expenses
//             'non_op_income_ids' => getOldAccount(0, 20)->pluck('id')->toArray(), // Non-Operating Income
//         ];
//     }

//     private function financialSummary($from, $to)
//     {
//         $g = $this->accountGroups();

//         $revenue = AccountTransaction::whereIn('account_id', $g['revenue_ids'])
//             ->whereDate('voucher_date', '>=', $from)->whereDate('voucher_date', '<=', $to)
//             ->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')
//             ->first();

//         $cogs = AccountTransaction::whereIn('account_id', $g['cogs_ids'])
//             ->whereDate('voucher_date', '>=', $from)->whereDate('voucher_date', '<=', $to)
//             ->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')
//             ->first();

//         $opex = AccountTransaction::whereIn('account_id', $g['opex_ids'])
//             ->whereDate('voucher_date', '>=', $from)->whereDate('voucher_date', '<=', $to)
//             ->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')
//             ->first();

//         $nonOpIncome = AccountTransaction::whereIn('account_id', $g['non_op_income_ids'])
//             ->whereDate('voucher_date', '>=', $from)->whereDate('voucher_date', '<=', $to)
//             ->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')
//             ->first();

//         $totalRevenue = $revenue->total_credit - $revenue->total_debit;
//         $totalCOGS    = $cogs->total_debit - $cogs->total_credit;
//         $grossProfit  = $totalRevenue - $totalCOGS;
//         $totalOpex    = $opex->total_debit - $opex->total_credit;
//         $operatingIncome = $grossProfit - $totalOpex;
//         $totalNonOp   = $nonOpIncome->total_credit - $nonOpIncome->total_debit;
//         $netIncome    = $operatingIncome + $totalNonOp;

//         return [
//             'total_income'   => round($totalRevenue, 2),
//             'total_expenses' => round($totalCOGS + $totalOpex, 2),
//             'net_profit'     => round($netIncome, 2),
//         ];
//     }

//     public function kpis(Request $request)
//     {
//         $range = $request->input('range', '7d');
//         ['from' => $from, 'to' => $to, 'prevFrom' => $prevFrom, 'prevTo' => $prevTo] = $this->resolveRange($range);
//         $current = $this->financialSummary($from->format('Y-m-d'), $to->format('Y-m-d'));
//         $previous = ($prevFrom && $prevTo)
//             ? $this->financialSummary($prevFrom->format('Y-m-d'), $prevTo->format('Y-m-d'))
//             : ['total_income' => 0, 'total_expenses' => 0, 'net_profit' => 0];

//         $pctChange = function ($current, $previous) {
//             if ($previous == 0) return $current > 0 ? 100 : 0;
//             return round((($current - $previous) / abs($previous)) * 100, 1);
//         };

//         // FIX: "Pending Payments" এখন aging-এর "Unpaid Invoices Amount"-এর সাথে হুবহু মিলবে —
//         // শুধু true receivables (advance বাদ), buildAgingReport-এর split logic reuse করে
//         $pendingPayments = $this->buildAgingReport(5, true, 'all')['kpis']['unpaid_amount'];

//         return response()->json([
//             'total_income'       => $current['total_income'],
//             'income_change'      => $pctChange($current['total_income'], $previous['total_income']),
//             'total_expenses'     => $current['total_expenses'],
//             'expenses_change'    => $pctChange($current['total_expenses'], $previous['total_expenses']),
//             'net_profit'         => $current['net_profit'],
//             'net_profit_change'  => $pctChange($current['net_profit'], $previous['net_profit']),
//             'pending_payments'   => $pendingPayments,
//             'overdue_count'      => 0, // TODO-CONFIRM: invoice/overdue table na thakle 0
//         ]);
//     }

//     public function kpiDetails(Request $request)
//     {
//         $type = $request->input('type');
//         $range = $request->input('range', '7d');
//         $perPage = (int) $request->input('per_page', 100);
//         $all = $request->boolean('all');
//         $g = $this->accountGroups();

//         ['from' => $rangeFrom, 'to' => $rangeTo] = $this->resolveRange($range);

//         $from = null;
//         $to = null;

//         switch ($type) {
//             case 'total_income':
//                 $accountIds = $g['revenue_ids'];
//                 $from = $rangeFrom;
//                 $to = $rangeTo;
//                 $direction = 'income';
//                 break;

//             case 'total_expenses':
//                 $accountIds = array_merge($g['cogs_ids'], $g['opex_ids']);
//                 $from = $rangeFrom;
//                 $to = $rangeTo;
//                 $direction = 'expense';
//                 break;

//             case 'net_profit':
//                 $accountIds = array_merge(
//                     $g['revenue_ids'],
//                     $g['cogs_ids'],
//                     $g['opex_ids'],
//                     $g['non_op_income_ids']
//                 );
//                 $from = $rangeFrom;
//                 $to = $rangeTo;
//                 $direction = 'mixed';
//                 break;

//             case 'pending_payments':
//                 $accountIds = getOldAccount(0, 5)->pluck('id')->toArray(); // AR
//                 $direction = 'ar';
//                 break;

//             default:
//                 return response()->json(['message' => 'Invalid KPI type'], 422);
//         }

//         $query = AccountTransaction::with(['account', 'branch', 'customer'])
//             ->whereIn('account_id', $accountIds);

//         if ($from && $to) {
//             $query->whereBetween('voucher_date', [$from, $to]);
//         }

//         $query->orderByDesc('voucher_date');

//         if ($all) {
//             $collection = $query->get();
//         } else {
//             $paginated = $query->paginate($perPage);
//             $collection = $paginated->getCollection();
//         }

//         $mapped = $collection->map(function ($t) use ($direction, $g) {
//             if ($direction === 'mixed') {
//                 $isIncome = in_array($t->account_id, array_merge($g['revenue_ids'], $g['non_op_income_ids']));
//             } else {
//                 $isIncome = $direction === 'income';
//             }

//             $amount = $direction === 'ar'
//                 ? ($t->debit - $t->credit)
//                 : ($isIncome ? ($t->credit - $t->debit) : ($t->debit - $t->credit));

//             return [
//                 'title'   => optional($t->account)->account_name
//                     ?? optional($t->customer)->name
//                     ?? ucwords(str_replace('_', ' ', $t->type)),
//                 'branch'  => optional($t->branch)->name ?? '-',
//                 'voucher' => $t->invoice ?? '-',
//                 'amount'  => round($amount, 2),
//                 'date'    => $t->voucher_date ? Carbon::parse($t->voucher_date)->format('d M Y') : '-',
//             ];
//         })->values();

//         if ($all) {
//             return response()->json([
//                 'data'         => $mapped,
//                 'current_page' => 1,
//                 'last_page'    => 1,
//                 'total'        => $mapped->count(),
//             ]);
//         }

//         return response()->json([
//             'data'         => $mapped,
//             'current_page' => $paginated->currentPage(),
//             'last_page'    => $paginated->lastPage(),
//             'total'        => $paginated->total(),
//         ]);
//     }

//     public function arApAging(Request $request)
//     {
//         // FIX: default 'year' → 'all' (aging point-in-time statement)
//         $range = $request->input('range', 'all');
//         return response()->json([
//             'receivable' => $this->buildAgingReport(5, true, $range),
//             'payable'    => $this->buildAgingReport(16, false, $range),
//         ]);
//     }

//     private function buildAgingReport($parentId, $isAr, $range = null)
//     {
//         $from = $to = null;
//         if ($range && $range !== 'all') {
//             ['from' => $from, 'to' => $to] = $this->resolveRange($range);
//         }

//         $children = ChartOfAccount::where('parent_id', $parentId)
//             ->get(['id', 'account_name']);

//         // N+1 fix: descendant ids আগে বের করে মাত্র ৩টা batched query
//         $childIds = []; // child_id => [descendant account ids]
//         $allIds = [];
//         foreach ($children as $acc) {
//             $ids = getOldAccount(0, $acc->id)->pluck('id')->toArray();
//             $childIds[$acc->id] = $ids;
//             $allIds = array_merge($allIds, $ids);
//         }
//         $allIds = array_values(array_unique($allIds));

//         $txnQuery = AccountTransaction::whereIn('account_id', $allIds)
//             ->select('account_id', 'debit', 'credit', 'voucher_date', 'created_at');
//         if ($from && $to) {
//             $txnQuery->whereBetween('voucher_date', [$from, $to]);
//         }
//         $txnsByAccount = $txnQuery->get()->groupBy('account_id');

//         // Opening balance (ledger tie-out-এর জন্য)
//         $openingByAccount = ChartOfAccount::whereIn('id', $allIds)
//             ->get(['id', 'opening_balance', 'balance_type'])
//             ->mapWithKeys(fn($o) => [
//                 $o->id => ($o->balance_type === 'credit' ? -1 : 1) * (float) $o->opening_balance
//             ]);

//         $now = Carbon::now();
//         $rows = [];        // true receivable/payable (total > 0)
//         $advanceRows = []; // advance (total < 0) — Balance Sheet-এর মতো আলাদা section

//         foreach ($children as $acc) {
//             $ids = $childIds[$acc->id];
//             $buckets = ['current' => 0, 'd1_30' => 0, 'd31_60' => 0, 'd61_90' => 0, 'd91_plus' => 0];

//             // Opening → 91+ bucket (সবচেয়ে পুরনো)
//             $openingTotal = 0;
//             foreach ($ids as $id) {
//                 $openingTotal += $openingByAccount[$id] ?? 0;
//             }
//             $buckets['d91_plus'] += $isAr ? $openingTotal : -$openingTotal;

//             foreach ($ids as $id) {
//                 if (!isset($txnsByAccount[$id])) continue;
//                 foreach ($txnsByAccount[$id] as $t) {
//                     $amount = $isAr ? ($t->debit - $t->credit) : ($t->credit - $t->debit);

//                     // voucher_date ভিত্তিক বয়স; future-dated → Current
//                     $voucherDate = Carbon::parse($t->voucher_date ?? $t->created_at)->startOfDay();
//                     $days = $voucherDate->isFuture() ? 0 : $voucherDate->diffInDays($now);

//                     if ($days <= 0) {
//                         $buckets['current'] += $amount;
//                     } elseif ($days <= 30) {
//                         $buckets['d1_30'] += $amount;
//                     } elseif ($days <= 60) {
//                         $buckets['d31_60'] += $amount;
//                     } elseif ($days <= 90) {
//                         $buckets['d61_90'] += $amount;
//                     } else {
//                         $buckets['d91_plus'] += $amount;
//                     }
//                 }
//             }

//             $total = array_sum($buckets);
//             if (round($total, 2) == 0) continue; // fully settled

//             $row = [
//                 'id'       => $acc->id, // NEW: drill-down modal-এর জন্য
//                 'name'     => $acc->account_name,
//                 'current'  => round($buckets['current'], 2),
//                 'd1_30'    => round($buckets['d1_30'], 2),
//                 'd31_60'   => round($buckets['d31_60'], 2),
//                 'd61_90'   => round($buckets['d61_90'], 2),
//                 'd91_plus' => round($buckets['d91_plus'], 2),
//                 'total'    => round($total, 2),
//             ];

//             if ($total > 0) {
//                 $rows[] = $row;
//             } else {
//                 // BS-style classification: advance আলাদা section-এ যাবে।
//                 // Bucket-wise negate (শুধু abs নয়) যাতে bucket-যোগফল total-এর সাথে মেলে।
//                 foreach (['current', 'd1_30', 'd31_60', 'd61_90', 'd91_plus'] as $b) {
//                     $row[$b] = -$row[$b];
//                 }
//                 $row['total'] = -$row['total'];
//                 $advanceRows[] = $row;
//             }
//         }

//         usort($rows, fn($a, $b) => $b['total'] <=> $a['total']);
//         usort($advanceRows, fn($a, $b) => $b['total'] <=> $a['total']);

//         $sumBuckets = fn($rs) => [
//             'current'  => round(array_sum(array_column($rs, 'current')), 2),
//             'd1_30'    => round(array_sum(array_column($rs, 'd1_30')), 2),
//             'd31_60'   => round(array_sum(array_column($rs, 'd31_60')), 2),
//             'd61_90'   => round(array_sum(array_column($rs, 'd61_90')), 2),
//             'd91_plus' => round(array_sum(array_column($rs, 'd91_plus')), 2),
//             'total'    => round(array_sum(array_column($rs, 'total')), 2),
//         ];

//         $grand = $sumBuckets($rows);
//         $advanceGrand = $sumBuckets($advanceRows);

//         $top10 = collect($rows)->take(10)->map(fn($r) => [
//             'label'  => $r['name'],
//             'amount' => $r['total'],
//         ])->values();

//         $advanceTop10 = collect($advanceRows)->take(10)->map(fn($r) => [
//             'label'  => $r['name'],
//             'amount' => $r['total'],
//         ])->values();

//         return [
//             'kpis' => [
//                 'unpaid_amount'   => $grand['total'],
//                 'advance_amount'  => $advanceGrand['total'],
//                 'advance_label'   => $isAr ? 'Customer Advances' : 'Advances to Suppliers',
//                 'overdue_amount'  => round($grand['d1_30'] + $grand['d31_60'] + $grand['d61_90'] + $grand['d91_plus'], 2),
//                 'overdue_30_plus' => round($grand['d31_60'] + $grand['d61_90'] + $grand['d91_plus'], 2),
//                 'overdue_90_plus' => $grand['d91_plus'],
//             ],
//             'top10' => $top10,
//             'advance_top10' => $advanceTop10,
//             'rows'  => $rows,
//             'advance_rows' => $advanceRows,
//             'grand' => $grand,
//             'advance_grand' => $advanceGrand,
//         ];
//     }

//     /**
//      * NEW: Aging drill-down — account name-এ click করলে ওই account-এর
//      * transaction গুলো bucket-wise modal-এ দেখাবে (professional ERP pattern)
//      */
//     public function agingAccountDetails(Request $request)
//     {
//         $childId = (int) $request->input('child_id');
//         $isAr = $request->boolean('is_ar', true);
//         $range = $request->input('range', 'all');

//         $account = ChartOfAccount::find($childId);
//         if (!$account) {
//             return response()->json(['message' => 'Account not found'], 404);
//         }

//         // buildAgingReport-এর মতোই descendant ids
//         $ids = getOldAccount(0, $childId)->pluck('id')->toArray();
//         if (empty($ids)) {
//             $ids = [$childId];
//         }

//         $from = $to = null;
//         if ($range && $range !== 'all') {
//             ['from' => $from, 'to' => $to] = $this->resolveRange($range);
//         }

//         $query = AccountTransaction::whereIn('account_id', $ids)
//             ->select('id', 'voucher_date', 'created_at', 'invoice', 'type', 'remark', 'debit', 'credit')
//             ->orderByDesc('voucher_date')
//             ->orderByDesc('id');
//         if ($from && $to) {
//             $query->whereBetween('voucher_date', [$from, $to]);
//         }
//         $txns = $query->get();

//         // Opening balance — buildAgingReport-এর মতো 91+ bucket-এ
//         $openingByAccount = ChartOfAccount::whereIn('id', $ids)
//             ->get(['id', 'opening_balance', 'balance_type'])
//             ->mapWithKeys(fn($o) => [
//                 $o->id => ($o->balance_type === 'credit' ? -1 : 1) * (float) $o->opening_balance
//             ]);
//         $openingTotal = 0;
//         foreach ($ids as $id) {
//             $openingTotal += $openingByAccount[$id] ?? 0;
//         }
//         $openingTotal = $isAr ? $openingTotal : -$openingTotal;

//         $now = Carbon::now();
//         $buckets = [
//             'current'  => ['key' => 'current',  'label' => 'Current',    'total' => 0, 'transactions' => []],
//             'd1_30'    => ['key' => 'd1_30',    'label' => '1-30 Days',  'total' => 0, 'transactions' => []],
//             'd31_60'   => ['key' => 'd31_60',   'label' => '31-60 Days', 'total' => 0, 'transactions' => []],
//             'd61_90'   => ['key' => 'd61_90',   'label' => '61-90 Days', 'total' => 0, 'transactions' => []],
//             'd91_plus' => ['key' => 'd91_plus', 'label' => '91+ Days',   'total' => 0, 'transactions' => []],
//         ];

//         foreach ($txns as $t) {
//             $amount = $isAr ? ($t->debit - $t->credit) : ($t->credit - $t->debit);

//             $voucherDate = Carbon::parse($t->voucher_date ?? $t->created_at)->startOfDay();
//             $days = $voucherDate->isFuture() ? 0 : $voucherDate->diffInDays($now);

//             if ($days <= 0) {
//                 $bk = 'current';
//             } elseif ($days <= 30) {
//                 $bk = 'd1_30';
//             } elseif ($days <= 60) {
//                 $bk = 'd31_60';
//             } elseif ($days <= 90) {
//                 $bk = 'd61_90';
//             } else {
//                 $bk = 'd91_plus';
//             }

//             $buckets[$bk]['total'] += $amount;
//             $buckets[$bk]['transactions'][] = [
//                 'date'    => $t->voucher_date ? Carbon::parse($t->voucher_date)->format('d M Y') : '-',
//                 'voucher' => $t->invoice ?? '-',
//                 'type'    => ucwords(str_replace('_', ' ', $t->type ?? '')),
//                 'remark'  => $t->remark ?? '-',
//                 'debit'   => round((float) $t->debit, 2),
//                 'credit'  => round((float) $t->credit, 2),
//                 'amount'  => round($amount, 2),
//             ];
//         }

//         if (round($openingTotal, 2) != 0) {
//             $buckets['d91_plus']['total'] += $openingTotal;
//             array_unshift($buckets['d91_plus']['transactions'], [
//                 'date'    => '-',
//                 'voucher' => 'OPENING',
//                 'type'    => 'Opening Balance',
//                 'remark'  => 'Opening balance carried forward',
//                 'debit'   => null,
//                 'credit'  => null,
//                 'amount'  => round($openingTotal, 2),
//             ]);
//         }

//         $grand = 0;
//         $out = [];
//         foreach ($buckets as $b) {
//             $b['total'] = round($b['total'], 2);
//             $grand += $b['total'];
//             $out[] = $b;
//         }

//         return response()->json([
//             'account_name' => $account->account_name,
//             'is_ar'        => $isAr,
//             'is_advance'   => $grand < 0,
//             'net_total'    => round($grand, 2),
//             'txn_count'    => $txns->count(),
//             'buckets'      => $out,
//         ]);
//     }

//     public function bankCashBalance()
//     {
//         $cashAccounts = $this->buildBankCashRows(7, 'Cash in Hand');
//         $bankAccounts = $this->buildBankCashRows(8, 'Bank');

//         $allAccounts = $cashAccounts->concat($bankAccounts)->sortByDesc('balance')->values();

//         $totalCash  = round($cashAccounts->sum('balance'), 2);
//         $totalBank  = round($bankAccounts->sum('balance'), 2);
//         $grandTotal = round($totalCash + $totalBank, 2);

//         $allIds = array_merge(
//             getOldAccount(0, 7)->pluck('id')->toArray(),
//             getOldAccount(0, 8)->pluck('id')->toArray()
//         );

//         $todayTxns = AccountTransaction::whereIn('account_id', $allIds)
//             ->whereDate('voucher_date', Carbon::today())
//             ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(debit),0)+COALESCE(SUM(credit),0) as amt')
//             ->first();

//         return response()->json([
//             'total_cash'                => $totalCash,
//             'total_bank'                => $totalBank,
//             'grand_total'               => $grandTotal,
//             'cash_accounts_count'       => $cashAccounts->count(),
//             'bank_accounts_count'       => $bankAccounts->count(),
//             'today_transactions_count'  => (int) $todayTxns->cnt,
//             'today_transactions_amount' => round($todayTxns->amt, 2),
//             'accounts'                  => $allAccounts,
//         ]);
//     }

//     private function buildBankCashRows($parentId, $type)
//     {
//         $children = ChartOfAccount::where('parent_id', $parentId)
//             ->get(['id', 'account_name', 'account_code', 'status', 'opening_balance', 'balance_type']);

//         if ($children->isEmpty()) {
//             $parentAcc = ChartOfAccount::find($parentId);
//             if ($parentAcc) {
//                 $children = collect([$parentAcc]);
//             }
//         }

//         return $children->map(function ($acc) use ($type) {
//             $ids = getOldAccount(0, $acc->id)->pluck('id')->toArray();

//             $sum = AccountTransaction::whereIn('account_id', $ids)
//                 ->selectRaw('COALESCE(SUM(debit),0) as total_debit, COALESCE(SUM(credit),0) as total_credit')
//                 ->first();

//             $txnBalance = $sum->total_debit - $sum->total_credit;

//             $opening = $acc->balance_type === 'credit'
//                 ? -1 * $acc->opening_balance
//                 : $acc->opening_balance;

//             return [
//                 'id'             => $acc->id,
//                 'name'           => $acc->account_name,
//                 'account_number' => $acc->account_code ?? '-',
//                 'type'           => $type,
//                 'status'         => $acc->status,
//                 'balance'        => round($opening + $txnBalance, 2),
//             ];
//         });
//     }

//     public function cashFlow(Request $request)
//     {
//         $range = $request->input('range', 'this_year');

//         if ($range === 'last_year') {
//             $year = Carbon::now()->subYear()->year;
//             $start = Carbon::create($year, 1, 1)->startOfDay();
//             $end   = Carbon::create($year, 12, 31)->endOfDay();
//         } elseif ($range === 'last_6_months') {
//             $start = Carbon::now()->subMonths(5)->startOfMonth();
//             $end   = Carbon::now()->endOfMonth();
//         } else { // this_year
//             $start = Carbon::now()->startOfYear();
//             $end   = Carbon::now()->endOfYear();
//         }

//         $g = $this->accountGroups();

//         $income = AccountTransaction::whereIn('account_id', $g['revenue_ids'])
//             ->whereBetween('voucher_date', [$start, $end])
//             ->selectRaw('YEAR(voucher_date) as y, MONTH(voucher_date) as m, COALESCE(SUM(credit),0)-COALESCE(SUM(debit),0) as val')
//             ->groupBy('y', 'm')->get()->keyBy(fn($r) => $r->y . '-' . $r->m);

//         $expense = AccountTransaction::whereIn('account_id', array_merge($g['cogs_ids'], $g['opex_ids']))
//             ->whereBetween('voucher_date', [$start, $end])
//             ->selectRaw('YEAR(voucher_date) as y, MONTH(voucher_date) as m, COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) as val')
//             ->groupBy('y', 'm')->get()->keyBy(fn($r) => $r->y . '-' . $r->m);

//         $labels = [];
//         $incomeData = [];
//         $expenseData = [];
//         $netData = [];

//         $cursor = $start->copy()->startOfMonth();
//         while ($cursor <= $end) {
//             $key = $cursor->year . '-' . $cursor->month;
//             $inc = round($income[$key]->val ?? 0, 2);
//             $exp = round($expense[$key]->val ?? 0, 2);

//             $labels[] = $cursor->format('M');
//             $incomeData[] = $inc;
//             $expenseData[] = $exp;
//             $netData[] = round($inc - $exp, 2);

//             $cursor->addMonth();
//         }

//         return response()->json([
//             'labels'   => $labels,
//             'income'   => $incomeData,
//             'expenses' => $expenseData,
//             'net'      => $netData,
//         ]);
//     }

//     public function expenseBreakdown(Request $request)
//     {
//         $range = $request->input('range');

//         if ($range) {
//             ['from' => $fromDate, 'to' => $toDate] = $this->resolveRange($range);
//             $from = $fromDate->format('Y-m-d');
//             $to   = $toDate->format('Y-m-d');
//         } else {
//             $from = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
//             $to   = $request->input('to_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
//         }

//         $opexChildren = \App\Models\Accounts::where('parent_id', 23)->get(['id', 'account_name']);

//         $colors = ['#059669', '#a3e635', '#ef4444', '#7c3aed', '#f59e0b', '#3b82f6', '#ec4899'];

//         $data = $opexChildren->map(function ($acc, $i) use ($from, $to, $colors) {
//             $ids = getOldAccount(0, $acc->id)->pluck('id')->toArray();

//             $sum = AccountTransaction::whereIn('account_id', $ids)
//                 ->whereDate('voucher_date', '>=', $from)->whereDate('voucher_date', '<=', $to)
//                 ->selectRaw('COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) as val')
//                 ->first();

//             return [
//                 'label'  => $acc->account_name,
//                 'amount' => round($sum->val ?? 0, 2),
//                 'color'  => $colors[$i % count($colors)],
//             ];
//         })->filter(fn($d) => $d['amount'] > 0)->values();

//         return response()->json($data);
//     }

//     public function revenueComparison()
//     {
//         $g = $this->accountGroups();
//         $thisYear = Carbon::now()->year;
//         $lastYear = $thisYear - 1;

//         $rows = AccountTransaction::whereIn('account_id', $g['revenue_ids'])
//             ->whereIn(DB::raw('YEAR(voucher_date)'), [$thisYear, $lastYear])
//             ->selectRaw('YEAR(voucher_date) as y, MONTH(voucher_date) as m, COALESCE(SUM(credit),0)-COALESCE(SUM(debit),0) as val')
//             ->groupBy('y', 'm')->get();

//         $byYearMonth = [];
//         foreach ($rows as $r) {
//             $byYearMonth[$r->y][$r->m] = round($r->val, 2);
//         }

//         $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
//         $thisYearData = [];
//         $lastYearData = [];
//         for ($m = 1; $m <= 12; $m++) {
//             $thisYearData[] = $byYearMonth[$thisYear][$m] ?? null;
//             $lastYearData[] = $byYearMonth[$lastYear][$m] ?? null;
//         }

//         return response()->json([
//             'labels'    => $months,
//             'this_year' => $thisYearData,
//             'last_year' => $lastYearData,
//         ]);
//     }

//     public function transactions(Request $request)
//     {
//         $from   = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
//         $to     = $request->input('to_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
//         $type   = $request->input('type');
//         $search = $request->input('search');
//         $g = $this->accountGroups();

//         $query = AccountTransaction::with(
//             'account',
//             'branch',
//             'project'
//         )
//             ->whereDate('voucher_date', '>=', $from)->whereDate('voucher_date', '<=', $to);

//         if ($type === 'income') {
//             $query->whereIn('account_id', $g['revenue_ids']);
//         } elseif ($type === 'expense') {
//             $query->whereIn('account_id', array_merge($g['cogs_ids'], $g['opex_ids']));
//         } else {
//             $query->whereIn('account_id', array_merge($g['revenue_ids'], $g['cogs_ids'], $g['opex_ids']));
//         }

//         if ($search) {
//             $query->where(function ($q) use ($search) {
//                 $q->where('invoice', 'like', "%{$search}%")
//                     ->orWhere('remark', 'like', "%{$search}%");
//             });
//         }

//         $data = $query->latest('voucher_date')->take(200)->get()->map(function ($t) use ($g) {
//             $isIncome = in_array($t->account_id, $g['revenue_ids']);
//             $amount = $isIncome ? ($t->credit - $t->debit) : ($t->debit - $t->credit);

//             return [
//                 'type'      => $t->type,
//                 'direction' => $isIncome ? 'income' : 'expense',
//                 'descaption' => $t->remark ?? '-',
//                 'title'     => optional($t->account)->account_name ?? 'N/A',
//                 'voucher'   => $t->invoice ?? '-',
//                 'branch' => $t->branch?->name
//                     ?? $t->project?->name
//                     ?? '-',
//                 'amount'    => $amount ?? '',
//                 'date'      => $t->voucher_date ? Carbon::parse($t->voucher_date)->format('d M Y') : '-',
//             ];
//         });

//         return response()->json($data);
//     }

//     public function invoices(Request $request)
//     {
//         return response()->json([]);
//     }
// }
