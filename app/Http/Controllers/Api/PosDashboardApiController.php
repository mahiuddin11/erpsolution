<?php
// Rebuilt: 2025-08-08 -- Quick action fix (Admin fallback), paginated 
// print/export modal for products+receivables+supplier due, single-sale
// invoice modal, product consumption search+code, sales performance -> 
// "Top Seller" placeholder-aware panel

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class PosDashboardApiController extends Controller
{
    protected string $salesTable           = 'sales';
    protected string $saleDetailsTable     = 'sales__details';
    protected string $saleReturnsTable     = 'sale_returns';
    protected string $purchaseTable        = 'purchases';
    protected string $purchaseDetailsTable = 'purchases_details';
    protected string $purchaseReturnsTable = 'purchase_returns';
    protected string $transactionsTable    = 'account_transactions';
    protected string $accountsTable        = 'chart_of_accounts';
    protected string $projectsTable        = 'projects';
    protected string $suppliersTable       = 'suppliers';
    protected string $productsTable        = 'products';

    /**
     * Approved sale returns keyed by original_sale_id -> total return amount,
     * plus total return amount per ledger/account within optional date range.
     */
    protected function approvedSaleReturnsBySale(array $saleIds): array
    {
        if (empty($saleIds)) return [];
        return DB::table($this->saleReturnsTable)
            ->whereIn('original_sale_id', $saleIds)
            ->where('status', 'approved')
            ->whereNull('deleted_at')
            ->groupBy('original_sale_id')
            ->select('original_sale_id', DB::raw('COALESCE(SUM(grand_total), 0) as returned'))
            ->pluck('returned', 'original_sale_id')
            ->map(fn($v) => (float) $v)
            ->all();
    }

    /**
     * Approved purchase returns keyed by original_purchase_id -> total return amount.
     */
    protected function approvedPurchaseReturnsByPurchase(array $purchaseIds): array
    {
        if (empty($purchaseIds)) return [];
        return DB::table($this->purchaseReturnsTable)
            ->whereIn('original_purchase_id', $purchaseIds)
            ->where('status', 'approved')
            ->whereNull('deleted_at')
            ->groupBy('original_purchase_id')
            ->select('original_purchase_id', DB::raw('COALESCE(SUM(grand_total), 0) as returned'))
            ->pluck('returned', 'original_purchase_id')
            ->map(fn($v) => (float) $v)
            ->all();
    }

    /**
     * Compute per-account receivables and per-invoice unpaid amounts (deducting credit vouchers & sale returns).
     */
    // protected function computeReceivableState(array $range): array
    // {
    //     $salesRows = DB::table($this->salesTable . ' as s')
    //         ->join($this->transactionsTable . ' as t', function ($j) {
    //             $j->on('t.invoice', '=', 's.invoice_no')
    //               ->where('t.type', '=', 'sale')
    //               ->whereNotNull('t.debit');
    //         })
    //         ->whereBetween('t.created_at', [$range['start'], $range['end']])
    //         ->select('s.id as sale_id', 's.invoice_no', 's.created_at', 't.account_id', 't.debit')
    //         ->get();

    //     $saleInvoiceNos = $salesRows->pluck('invoice_no')->filter()->unique()->values()->all();
    //     $saleIds = $salesRows->pluck('sale_id')->filter()->unique()->values()->all();

    //     $paidByInvoice = !empty($saleInvoiceNos)
    //         ? DB::table($this->transactionsTable)
    //             ->where('type', 'credit_voucher')
    //             ->whereNotNull('credit')
    //             ->whereIn('payment_invoice', $saleInvoiceNos)
    //             ->groupBy('payment_invoice')
    //             ->select('payment_invoice', DB::raw('SUM(credit) as paid'))
    //             ->pluck('paid', 'payment_invoice')
    //             ->map(fn($v) => (float) $v)
    //             ->all()
    //         : [];

    //     $returnedBySale = $this->approvedSaleReturnsBySale($saleIds);

    //     // Also include any unlinked approved sale returns in period by ledger_id
    //     $unlinkedReturnsByAccount = DB::table($this->saleReturnsTable)
    //         ->whereNull('original_sale_id')
    //         ->where('status', 'approved')
    //         ->whereNull('deleted_at')
    //         ->whereBetween('return_date', [$range['start']->toDateString(), $range['end']->toDateString()])
    //         ->groupBy('ledger_id')
    //         ->select('ledger_id', DB::raw('COALESCE(SUM(grand_total), 0) as returned'))
    //         ->pluck('returned', 'ledger_id')
    //         ->map(fn($v) => (float) $v)
    //         ->all();

    //     $totalGross = 0.0;
    //     $totalReceived = 0.0;
    //     $totalReturned = 0.0;
    //     $dueByAccount = [];
    //     $invoicesByAccount = [];

    //     foreach ($salesRows as $row) {
    //         $debit = (float) $row->debit;
    //         $paid = $paidByInvoice[$row->invoice_no] ?? 0.0;
    //         $ret = $returnedBySale[$row->sale_id] ?? 0.0;
    //         $due = $debit - $paid - $ret;

    //         $totalGross += $debit;
    //         $totalReceived += $paid;
    //         $totalReturned += $ret;

    //         if ($due > 0.01) {
    //             $dueByAccount[$row->account_id] = ($dueByAccount[$row->account_id] ?? 0.0) + $due;
    //             $invoicesByAccount[$row->account_id][] = (object) [
    //                 'invoice'    => $row->invoice_no,
    //                 'debit'      => round($due, 2),
    //                 'created_at' => $row->created_at,
    //             ];
    //         }
    //     }

    //     foreach ($unlinkedReturnsByAccount as $accId => $retAmt) {
    //         $totalReturned += $retAmt;
    //         if (isset($dueByAccount[$accId])) {
    //             $dueByAccount[$accId] = max(0.0, $dueByAccount[$accId] - $retAmt);
    //         }
    //     }

    //     $totalDue = array_sum($dueByAccount);

    //     return [
    //         'total_gross'         => $totalGross,
    //         'total_received'      => $totalReceived,
    //         'total_returned'      => $totalReturned,
    //         'total_due'           => $totalDue,
    //         'due_by_account'      => array_filter($dueByAccount, fn($v) => $v > 0.01),
    //         'invoices_by_account' => $invoicesByAccount,
    //     ];
    // }

    // protected function computeReceivableState(array $range): array
    // {
    //     $salesRows = DB::table($this->salesTable . ' as s')
    //         ->join($this->transactionsTable . ' as t', function ($j) {
    //             $j->on('t.invoice', '=', 's.invoice_no')
    //             ->where('t.type', '=', 'sale')
    //             ->whereNotNull('t.debit');
    //         })
    //         ->whereBetween('t.created_at', [$range['start'], $range['end']])
    //         ->select('s.id as sale_id', 's.invoice_no', 's.created_at', 't.account_id', 't.debit')
    //         ->get();

    //     $saleInvoiceNos = $salesRows->pluck('invoice_no')->filter()->unique()->values()->all();
    //     $saleIds = $salesRows->pluck('sale_id')->filter()->unique()->values()->all();

    //     $paidByInvoice = !empty($saleInvoiceNos)
    //         ? DB::table($this->transactionsTable)
    //             ->where('type', 'credit_voucher')
    //             ->whereNotNull('credit')
    //             ->whereIn('payment_invoice', $saleInvoiceNos)
    //             ->groupBy('payment_invoice')
    //             ->select('payment_invoice', DB::raw('SUM(credit) as paid'))
    //             ->pluck('paid', 'payment_invoice')
    //             ->map(fn($v) => (float) $v)
    //             ->all()
    //         : [];

    //     $returnedBySale = $this->approvedSaleReturnsBySale($saleIds);

    //     // Also include any unlinked approved sale returns in period by ledger_id
    //     $unlinkedReturnsByAccount = DB::table($this->saleReturnsTable)
    //         ->whereNull('original_sale_id')
    //         ->where('status', 'approved')
    //         ->whereNull('deleted_at')
    //         ->whereBetween('return_date', [$range['start']->toDateString(), $range['end']->toDateString()])
    //         ->groupBy('ledger_id')
    //         ->select('ledger_id', DB::raw('COALESCE(SUM(grand_total), 0) as returned'))
    //         ->pluck('returned', 'ledger_id')
    //         ->map(fn($v) => (float) $v)
    //         ->all();

    //     $totalGross = 0.0;
    //     $totalReceived = 0.0;
    //     $totalReturned = 0.0;
    //     $dueByAccount = [];
    //     $invoicesByAccount = [];

    //     foreach ($salesRows as $row) {
    //         $debit = (float) $row->debit;
    //         $paid = $paidByInvoice[$row->invoice_no] ?? 0.0;
    //         $ret = $returnedBySale[$row->sale_id] ?? 0.0;
    //         $due = $debit - $paid - $ret;

    //         $totalGross += $debit;
    //         $totalReceived += $paid;
    //         $totalReturned += $ret;

    //         if ($due > 0.01) {
    //             $dueByAccount[$row->account_id] = ($dueByAccount[$row->account_id] ?? 0.0) + $due;
    //             $invoicesByAccount[$row->account_id][] = (object) [
    //                 'invoice'    => $row->invoice_no,
    //                 'debit'      => round($due, 2),
    //                 'created_at' => $row->created_at,
    //             ];
    //         }
    //     }

    //     foreach ($unlinkedReturnsByAccount as $accId => $retAmt) {
    //         $totalReturned += $retAmt;
    //         if (isset($dueByAccount[$accId])) {
    //             $dueByAccount[$accId] = max(0.0, $dueByAccount[$accId] - $retAmt);
    //         }
    //     }

    //     // Cross-party offset: customer-er kach theke purchase thakle due theke bad
    //     // (ledger net due-r sathe milbe, Finance AR-er moto)
    //     if (!empty($dueByAccount)) {
    //         $offsets = DB::table($this->transactionsTable)
    //             ->where('type', 'purchase')
    //             ->whereNotNull('credit')
    //             ->whereIn('account_id', array_keys($dueByAccount))
    //             ->groupBy('account_id')
    //             ->select('account_id', DB::raw('SUM(credit) as amt'))
    //             ->pluck('amt', 'account_id');
    //         foreach ($offsets as $accId => $amt) {
    //             $dueByAccount[$accId] = max(0.0, $dueByAccount[$accId] - (float) $amt);
    //         }
    //     }

    //     $totalDue = array_sum($dueByAccount);

    //     return [
    //         'total_gross'         => $totalGross,
    //         'total_received'      => $totalReceived,
    //         'total_returned'      => $totalReturned,
    //         'total_due'           => $totalDue,
    //         'due_by_account'      => array_filter($dueByAccount, fn($v) => $v > 0.01),
    //         'invoices_by_account' => $invoicesByAccount,
    //     ];
    // }

    protected function computeReceivableState(array $range): array
    {
        $salesRows = DB::table($this->salesTable . ' as s')
            ->join($this->transactionsTable . ' as t', function ($j) {
                $j->on('t.invoice', '=', 's.invoice_no')
                ->where('t.type', '=', 'sale')
                ->whereNotNull('t.debit');
            })
            ->whereBetween('t.created_at', [$range['start'], $range['end']])
            ->select('s.id as sale_id', 's.invoice_no', 's.created_at', 't.account_id', 't.debit')
            ->get();

        $saleInvoiceNos = $salesRows->pluck('invoice_no')->filter()->unique()->values()->all();
        $saleIds = $salesRows->pluck('sale_id')->filter()->unique()->values()->all();

        $paidByInvoice = !empty($saleInvoiceNos)
            ? DB::table($this->transactionsTable)
                ->where('type', 'credit_voucher')
                ->whereNotNull('credit')
                ->whereIn('payment_invoice', $saleInvoiceNos)
                ->groupBy('payment_invoice')
                ->select('payment_invoice', DB::raw('SUM(credit) as paid'))
                ->pluck('paid', 'payment_invoice')
                ->map(fn($v) => (float) $v)
                ->all()
            : [];

        $returnedBySale = $this->approvedSaleReturnsBySale($saleIds);

        $unlinkedReturnsByAccount = DB::table($this->saleReturnsTable)
            ->whereNull('original_sale_id')
            ->where('status', 'approved')
            ->whereNull('deleted_at')
            ->whereBetween('return_date', [$range['start']->toDateString(), $range['end']->toDateString()])
            ->groupBy('ledger_id')
            ->select('ledger_id', DB::raw('COALESCE(SUM(grand_total), 0) as returned'))
            ->pluck('returned', 'ledger_id')
            ->map(fn($v) => (float) $v)
            ->all();

        $totalGross = 0.0;
        $totalReceived = 0.0;
        $totalReturned = 0.0;
        $dueByAccount = [];
        $invoicesByAccount = [];

        foreach ($salesRows as $row) {
            $debit = (float) $row->debit;
            $paid = $paidByInvoice[$row->invoice_no] ?? 0.0;
            $ret = $returnedBySale[$row->sale_id] ?? 0.0;
            $due = $debit - $paid - $ret;

            $totalGross += $debit;
            $totalReceived += $paid;
            $totalReturned += $ret;

            if ($due > 0.01) {
                $dueByAccount[$row->account_id] = ($dueByAccount[$row->account_id] ?? 0.0) + $due;
                $invoicesByAccount[$row->account_id][] = (object) [
                    'invoice'    => $row->invoice_no,
                    'debit'      => round($due, 2),
                    'created_at' => $row->created_at,
                ];
            }
        }

        foreach ($unlinkedReturnsByAccount as $accId => $retAmt) {
            $totalReturned += $retAmt;
            if (isset($dueByAccount[$accId])) {
                $dueByAccount[$accId] = max(0.0, $dueByAccount[$accId] - $retAmt);
            }
        }

        // Cross-party offset: customer-er kach theke purchase thakle due theke bad,
        // modal-e offset row-o dekhabe jate modal sum list-er sathe mile
        if (!empty($dueByAccount)) {
            $offsets = DB::table($this->transactionsTable)
                ->where('type', 'purchase')
                ->whereNotNull('credit')
                ->whereIn('account_id', array_keys($dueByAccount))
                ->select('account_id', 'invoice', 'credit', 'created_at')
                ->get();
            foreach ($offsets as $off) {
                $dueByAccount[$off->account_id] = max(0.0, $dueByAccount[$off->account_id] - (float) $off->credit);
                $invoicesByAccount[$off->account_id][] = (object) [
                    'invoice'    => ($off->invoice ?? 'Purchase') . ' (Offset)',
                    'debit'      => round(-1 * (float) $off->credit, 2),
                    'created_at' => $off->created_at,
                ];
            }
        }

        $totalDue = array_sum($dueByAccount);

        return [
            'total_gross'         => $totalGross,
            'total_received'      => $totalReceived,
            'total_returned'      => $totalReturned,
            'total_due'           => $totalDue,
            'due_by_account'      => array_filter($dueByAccount, fn($v) => $v > 0.01),
            'invoices_by_account' => $invoicesByAccount,
        ];
    }

    /**
     * Compute per-account supplier payables and per-voucher unpaid amounts (using account_id, deducting payments & purchase returns).
     */
    // protected function computePayableState(array $range): array
    // {
    //     $purchaseRows = DB::table($this->purchaseTable . ' as p')
    //         ->join($this->transactionsTable . ' as t', function ($j) {
    //             $j->on('t.invoice', '=', 'p.invoice_no')
    //               ->where('t.type', '=', 'purchase')
    //               ->whereNotNull('t.credit');
    //         })
    //         ->whereBetween('t.created_at', [$range['start'], $range['end']])
    //         ->select('p.id as purchase_id', 'p.invoice_no', 'p.created_at', 't.account_id', 't.supplier_id', 't.credit')
    //         ->get();

    //     $purchaseInvoiceNos = $purchaseRows->pluck('invoice_no')->filter()->unique()->values()->all();
    //     $purchaseIds = $purchaseRows->pluck('purchase_id')->filter()->unique()->values()->all();

    //     $paidByInvoice = !empty($purchaseInvoiceNos)
    //         ? DB::table($this->transactionsTable)
    //             ->whereIn('type', ['debit_voucher', 'journal_voucher'])
    //             ->whereNotNull('debit')
    //             ->whereIn('payment_invoice', $purchaseInvoiceNos)
    //             ->groupBy('payment_invoice')
    //             ->select('payment_invoice', DB::raw('SUM(debit) as paid'))
    //             ->pluck('paid', 'payment_invoice')
    //             ->map(fn($v) => (float) $v)
    //             ->all()
    //         : [];

    //     $returnedByPurchase = $this->approvedPurchaseReturnsByPurchase($purchaseIds);

    //     // Unlinked purchase returns (like PRT00003 where original_purchase_id is NULL) keyed by ledger_id
    //     $unlinkedReturnsByAccount = DB::table($this->purchaseReturnsTable)
    //         ->whereNull('original_purchase_id')
    //         ->where('status', 'approved')
    //         ->whereNull('deleted_at')
    //         ->whereBetween('return_date', [$range['start']->toDateString(), $range['end']->toDateString()])
    //         ->groupBy('ledger_id')
    //         ->select('ledger_id', DB::raw('COALESCE(SUM(grand_total), 0) as returned'))
    //         ->pluck('returned', 'ledger_id')
    //         ->map(fn($v) => (float) $v)
    //         ->all();

    //     $totalCredit = 0.0;
    //     $totalPaid = 0.0;
    //     $totalReturned = 0.0;
    //     $dueByAccount = [];
    //     $invoicesByAccount = [];

    //     foreach ($purchaseRows as $row) {
    //         $credit = (float) $row->credit;
    //         $paid = $paidByInvoice[$row->invoice_no] ?? 0.0;
    //         $ret = $returnedByPurchase[$row->purchase_id] ?? 0.0;
    //         $due = $credit - $paid - $ret;

    //         $totalCredit += $credit;
    //         $totalPaid += $paid;
    //         $totalReturned += $ret;

    //         if ($due > 0.01) {
    //             $accKey = (int) $row->account_id;
    //             $dueByAccount[$accKey] = ($dueByAccount[$accKey] ?? 0.0) + $due;
    //             $invoicesByAccount[$accKey][] = (object) [
    //                 'invoice'    => $row->invoice_no,
    //                 'credit'     => round($due, 2),
    //                 'created_at' => $row->created_at,
    //             ];
    //         }
    //     }

    //     // Offset unlinked purchase returns against that supplier account's due (FIFO across its invoices)
    //     foreach ($unlinkedReturnsByAccount as $accId => $retAmt) {
    //         $accId = (int) $accId;
    //         $totalReturned += $retAmt;
    //         if (!isset($dueByAccount[$accId])) {
    //             continue;
    //         }
    //         $dueByAccount[$accId] = max(0.0, $dueByAccount[$accId] - $retAmt);
    //         $rem = $retAmt;
    //         if (!empty($invoicesByAccount[$accId])) {
    //             foreach ($invoicesByAccount[$accId] as $inv) {
    //                 if ($rem <= 0) break;
    //                 $deduct = min($inv->credit, $rem);
    //                 $inv->credit = round($inv->credit - $deduct, 2);
    //                 $rem -= $deduct;
    //             }
    //             $invoicesByAccount[$accId] = array_values(array_filter(
    //                 $invoicesByAccount[$accId],
    //                 fn($inv) => $inv->credit > 0.01
    //             ));
    //         }
    //     }

    //     $totalDue = array_sum($dueByAccount);

    //     return [
    //         'total_credit'        => $totalCredit,
    //         'total_paid'          => $totalPaid,
    //         'total_returned'      => $totalReturned,
    //         'total_due'           => $totalDue,
    //         'due_by_account'      => array_filter($dueByAccount, fn($v) => $v > 0.01),
    //         'invoices_by_account' => $invoicesByAccount,
    //     ];
    // }

    // protected function computePayableState(array $range): array
    // {
    //     $purchaseRows = DB::table($this->purchaseTable . ' as p')
    //         ->join($this->transactionsTable . ' as t', function ($j) {
    //             $j->on('t.invoice', '=', 'p.invoice_no')
    //             ->where('t.type', '=', 'purchase')
    //             ->whereNotNull('t.credit');
    //         })
    //         ->whereBetween('t.created_at', [$range['start'], $range['end']])
    //         ->select('p.id as purchase_id', 'p.invoice_no', 'p.created_at', 't.account_id', 't.supplier_id', 't.credit')
    //         ->get();

    //     $purchaseInvoiceNos = $purchaseRows->pluck('invoice_no')->filter()->unique()->values()->all();
    //     $purchaseIds = $purchaseRows->pluck('purchase_id')->filter()->unique()->values()->all();

    //     $paidByInvoice = !empty($purchaseInvoiceNos)
    //         ? DB::table($this->transactionsTable)
    //             ->whereIn('type', ['debit_voucher', 'journal_voucher'])
    //             ->whereNotNull('debit')
    //             ->whereIn('payment_invoice', $purchaseInvoiceNos)
    //             ->groupBy('payment_invoice')
    //             ->select('payment_invoice', DB::raw('SUM(debit) as paid'))
    //             ->pluck('paid', 'payment_invoice')
    //             ->map(fn($v) => (float) $v)
    //             ->all()
    //         : [];

    //     $returnedByPurchase = $this->approvedPurchaseReturnsByPurchase($purchaseIds);

    //     // Unlinked purchase returns (like PRT00003 where original_purchase_id is NULL) keyed by ledger_id
    //     $unlinkedReturnsByAccount = DB::table($this->purchaseReturnsTable)
    //         ->whereNull('original_purchase_id')
    //         ->where('status', 'approved')
    //         ->whereNull('deleted_at')
    //         ->whereBetween('return_date', [$range['start']->toDateString(), $range['end']->toDateString()])
    //         ->groupBy('ledger_id')
    //         ->select('ledger_id', DB::raw('COALESCE(SUM(grand_total), 0) as returned'))
    //         ->pluck('returned', 'ledger_id')
    //         ->map(fn($v) => (float) $v)
    //         ->all();

    //     $totalCredit = 0.0;
    //     $totalPaid = 0.0;
    //     $totalReturned = 0.0;
    //     $dueByAccount = [];
    //     $invoicesByAccount = [];

    //     foreach ($purchaseRows as $row) {
    //         $credit = (float) $row->credit;
    //         $paid = $paidByInvoice[$row->invoice_no] ?? 0.0;
    //         $ret = $returnedByPurchase[$row->purchase_id] ?? 0.0;
    //         $due = $credit - $paid - $ret;

    //         $totalCredit += $credit;
    //         $totalPaid += $paid;
    //         $totalReturned += $ret;

    //         if ($due > 0.01) {
    //             $accKey = (int) $row->account_id;
    //             $dueByAccount[$accKey] = ($dueByAccount[$accKey] ?? 0.0) + $due;
    //             $invoicesByAccount[$accKey][] = (object) [
    //                 'invoice'    => $row->invoice_no,
    //                 'credit'     => round($due, 2),
    //                 'created_at' => $row->created_at,
    //             ];
    //         }
    //     }

    //     // Offset unlinked purchase returns against that supplier account's due (FIFO across its invoices)
    //     foreach ($unlinkedReturnsByAccount as $accId => $retAmt) {
    //         $accId = (int) $accId;
    //         $totalReturned += $retAmt;
    //         if (!isset($dueByAccount[$accId])) {
    //             continue;
    //         }
    //         $dueByAccount[$accId] = max(0.0, $dueByAccount[$accId] - $retAmt);
    //         $rem = $retAmt;
    //         if (!empty($invoicesByAccount[$accId])) {
    //             foreach ($invoicesByAccount[$accId] as $inv) {
    //                 if ($rem <= 0) break;
    //                 $deduct = min($inv->credit, $rem);
    //                 $inv->credit = round($inv->credit - $deduct, 2);
    //                 $rem -= $deduct;
    //             }
    //             $invoicesByAccount[$accId] = array_values(array_filter(
    //                 $invoicesByAccount[$accId],
    //                 fn($inv) => $inv->credit > 0.01
    //             ));
    //         }
    //     }

    //     // Cross-party offset: supplier-er kache sale thakle due theke bad
    //     // (ledger net due-r sathe milbe, Finance AP-er moto)
    //     if (!empty($dueByAccount)) {
    //         $offsets = DB::table($this->transactionsTable)
    //             ->where('type', 'sale')
    //             ->whereNotNull('debit')
    //             ->whereIn('account_id', array_keys($dueByAccount))
    //             ->groupBy('account_id')
    //             ->select('account_id', DB::raw('SUM(debit) as amt'))
    //             ->pluck('amt', 'account_id');
    //         foreach ($offsets as $accId => $amt) {
    //             $dueByAccount[$accId] = max(0.0, $dueByAccount[$accId] - (float) $amt);
    //         }
    //     }

    //     $totalDue = array_sum($dueByAccount);

    //     return [
    //         'total_credit'        => $totalCredit,
    //         'total_paid'          => $totalPaid,
    //         'total_returned'      => $totalReturned,
    //         'total_due'           => $totalDue,
    //         'due_by_account'      => array_filter($dueByAccount, fn($v) => $v > 0.01),
    //         'invoices_by_account' => $invoicesByAccount,
    //     ];
    // }

    protected function computePayableState(array $range): array
    {
        $purchaseRows = DB::table($this->purchaseTable . ' as p')
            ->join($this->transactionsTable . ' as t', function ($j) {
                $j->on('t.invoice', '=', 'p.invoice_no')
                ->where('t.type', '=', 'purchase')
                ->whereNotNull('t.credit');
            })
            ->whereBetween('t.created_at', [$range['start'], $range['end']])
            ->select('p.id as purchase_id', 'p.invoice_no', 'p.created_at', 't.account_id', 't.supplier_id', 't.credit')
            ->get();

        $purchaseInvoiceNos = $purchaseRows->pluck('invoice_no')->filter()->unique()->values()->all();
        $purchaseIds = $purchaseRows->pluck('purchase_id')->filter()->unique()->values()->all();

        $paidByInvoice = !empty($purchaseInvoiceNos)
            ? DB::table($this->transactionsTable)
                ->whereIn('type', ['debit_voucher', 'journal_voucher'])
                ->whereNotNull('debit')
                ->whereIn('payment_invoice', $purchaseInvoiceNos)
                ->groupBy('payment_invoice')
                ->select('payment_invoice', DB::raw('SUM(debit) as paid'))
                ->pluck('paid', 'payment_invoice')
                ->map(fn($v) => (float) $v)
                ->all()
            : [];

        $returnedByPurchase = $this->approvedPurchaseReturnsByPurchase($purchaseIds);

        $unlinkedReturnsByAccount = DB::table($this->purchaseReturnsTable)
            ->whereNull('original_purchase_id')
            ->where('status', 'approved')
            ->whereNull('deleted_at')
            ->whereBetween('return_date', [$range['start']->toDateString(), $range['end']->toDateString()])
            ->groupBy('ledger_id')
            ->select('ledger_id', DB::raw('COALESCE(SUM(grand_total), 0) as returned'))
            ->pluck('returned', 'ledger_id')
            ->map(fn($v) => (float) $v)
            ->all();

        $totalCredit = 0.0;
        $totalPaid = 0.0;
        $totalReturned = 0.0;
        $dueByAccount = [];
        $invoicesByAccount = [];

        foreach ($purchaseRows as $row) {
            $credit = (float) $row->credit;
            $paid = $paidByInvoice[$row->invoice_no] ?? 0.0;
            $ret = $returnedByPurchase[$row->purchase_id] ?? 0.0;
            $due = $credit - $paid - $ret;

            $totalCredit += $credit;
            $totalPaid += $paid;
            $totalReturned += $ret;

            if ($due > 0.01) {
                $accKey = (int) $row->account_id;
                $dueByAccount[$accKey] = ($dueByAccount[$accKey] ?? 0.0) + $due;
                $invoicesByAccount[$accKey][] = (object) [
                    'invoice'    => $row->invoice_no,
                    'credit'     => round($due, 2),
                    'created_at' => $row->created_at,
                ];
            }
        }

        foreach ($unlinkedReturnsByAccount as $accId => $retAmt) {
            $accId = (int) $accId;
            $totalReturned += $retAmt;
            if (!isset($dueByAccount[$accId])) {
                continue;
            }
            $dueByAccount[$accId] = max(0.0, $dueByAccount[$accId] - $retAmt);
            $rem = $retAmt;
            if (!empty($invoicesByAccount[$accId])) {
                foreach ($invoicesByAccount[$accId] as $inv) {
                    if ($rem <= 0) break;
                    $deduct = min($inv->credit, $rem);
                    $inv->credit = round($inv->credit - $deduct, 2);
                    $rem -= $deduct;
                }
                $invoicesByAccount[$accId] = array_values(array_filter(
                    $invoicesByAccount[$accId],
                    fn($inv) => $inv->credit > 0.01
                ));
            }
        }

        // Cross-party offset: supplier-er kache sale thakle due theke bad,
        // modal-e offset row-o dekhabe jate modal sum list-er sathe mile
        if (!empty($dueByAccount)) {
            $offsets = DB::table($this->transactionsTable)
                ->where('type', 'sale')
                ->whereNotNull('debit')
                ->whereIn('account_id', array_keys($dueByAccount))
                ->select('account_id', 'invoice', 'debit', 'created_at')
                ->get();
            foreach ($offsets as $off) {
                $dueByAccount[$off->account_id] = max(0.0, $dueByAccount[$off->account_id] - (float) $off->debit);
                $invoicesByAccount[$off->account_id][] = (object) [
                    'invoice'    => ($off->invoice ?? 'Sale') . ' (Offset)',
                    'credit'     => round(-1 * (float) $off->debit, 2),
                    'created_at' => $off->created_at,
                ];
            }
        }

        $totalDue = array_sum($dueByAccount);

        return [
            'total_credit'        => $totalCredit,
            'total_paid'          => $totalPaid,
            'total_returned'      => $totalReturned,
            'total_due'           => $totalDue,
            'due_by_account'      => array_filter($dueByAccount, fn($v) => $v > 0.01),
            'invoices_by_account' => $invoicesByAccount,
        ];
    }

    protected function resolveDateRange(Request $request): array
    {
        $filter = $request->query('filter', 'today');

        switch ($filter) {
            case 'week':
                $start = Carbon::now()->startOfWeek();
                $end   = Carbon::now()->endOfWeek();
                break;
            case 'month':
                $start = Carbon::now()->startOfMonth();
                $end   = Carbon::now()->endOfMonth();
                break;
            case 'year':
                $start = Carbon::now()->startOfYear();
                $end   = Carbon::now()->endOfYear();
                break;
            case 'today':
            default:
                $start  = Carbon::now()->startOfDay();
                $end    = Carbon::now()->endOfDay();
                $filter = 'today';
                break;
        }

        return ['start' => $start, 'end' => $end, 'filter' => $filter];
    }

    /**
     * Generic paginator -- 'all' hole full data, na hole page/per_page onujayi slice
     */
    protected function paginateBuilder($query, Request $request, int $defaultPerPage = 100): array
    {
        $perPageParam = $request->query('per_page', $defaultPerPage);
        $page = max(1, (int) $request->query('page', 1));

        $total = (clone $query)->count();

        if ($perPageParam === 'all') {
            $rows = $query->get();
            return ['data' => $rows, 'total' => $total, 'page' => 1, 'per_page' => max($total, 1)];
        }

        $perPage = (int) $perPageParam ?: $defaultPerPage;
        $rows = $query->forPage($page, $perPage)->get();

        return ['data' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function quickActions(): JsonResponse
    {
        $user = Auth::user();
        $isAdmin = ($user->type ?? null) === 'Admin';
        $actions = [];

        $canSale = $isAdmin;
        $canPurchase = $isAdmin;

        if (!$isAdmin && method_exists($user, 'can')) {
            try {
                $canSale = $user->can('sale-create');
            } catch (\Throwable $e) {
            }
            try {
                $canPurchase = $user->can('purchase-create');
            } catch (\Throwable $e) {
            }
        }

        if ($canSale) {
            try {
                $actions[] = ['label' => 'New Sale', 'icon' => 'fa-cart-plus', 'url' => route('sale.sale.create')];
            } catch (\Throwable $e) {
            }
        }

        if ($canPurchase) {
            try {
                $actions[] = ['label' => 'New Purchase', 'icon' => 'fa-shopping-bag', 'url' => route('inventorySetup.purchase.create')];
            } catch (\Throwable $e) {
            }
        }

        return response()->json($actions);
    }

    // public function kpis(Request $request): JsonResponse
    // {
    //     $range = $this->resolveDateRange($request);

    //     $sales = DB::table($this->salesTable)
    //         ->whereBetween('created_at', [$range['start'], $range['end']])
    //         ->selectRaw('COUNT(id) as cnt, COALESCE(SUM(net_total),0) as amount')
    //         ->first();

    //     $purchases = DB::table($this->purchaseTable)
    //         ->whereBetween('created_at', [$range['start'], $range['end']])
    //         ->selectRaw('COUNT(id) as cnt, COALESCE(SUM(net_total),0) as amount')
    //         ->first();

    //     $recState = $this->computeReceivableState($range);
    //     $payState = $this->computePayableState($range);

    //     return response()->json([
    //         'filter' => $range['filter'],
    //         'total_sales_count'     => (int) $sales->cnt,
    //         'total_sales_amount'    => round((float) $sales->amount, 2),
    //         'total_purchase_count'  => (int) $purchases->cnt,
    //         'total_purchase_amount' => round((float) $purchases->amount, 2),
    //         'received_amount'       => round($recState['total_received'], 2),
    //         'receivable_amount'     => round($recState['total_due'], 2),
    //         'supplier_paid_amount'  => round($payState['total_paid'], 2),
    //         'supplier_due_amount'   => round($payState['total_due'], 2),
    //     ]);
    // }

    public function kpis(Request $request): JsonResponse
    {
        $range = $this->resolveDateRange($request);

        $sales = DB::table($this->salesTable)
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->selectRaw('COUNT(id) as cnt, COALESCE(SUM(net_total),0) as amount')
            ->first();

        $purchases = DB::table($this->purchaseTable)
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->selectRaw('COUNT(id) as cnt, COALESCE(SUM(net_total),0) as amount')
            ->first();

        $recState = $this->computeReceivableState($range);
        $payState = $this->computePayableState($range);

        // Net amount: approved return বাদ, Finance/IS-এর সাথে মিলবে
        $netSalesAmount    = max(0.0, (float) $sales->amount - $recState['total_returned']);
        $netPurchaseAmount = max(0.0, (float) $purchases->amount - $payState['total_returned']);

        return response()->json([
            'filter' => $range['filter'],
            'total_sales_count'     => (int) $sales->cnt,
            'total_sales_amount'    => round($netSalesAmount, 2),
            'total_purchase_count'  => (int) $purchases->cnt,
            'total_purchase_amount' => round($netPurchaseAmount, 2),
            'received_amount'       => round($recState['total_received'], 2),
            'receivable_amount'     => round($recState['total_due'], 2),
            'supplier_paid_amount'  => round($payState['total_paid'], 2),
            'supplier_due_amount'   => round($payState['total_due'], 2),
        ]);
    }

    // public function salesPurchaseTrend(Request $request): JsonResponse
    // {
    //     $year = (int) $request->query('year', Carbon::now()->year);
    //     $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    //     $salesRows = DB::table($this->salesTable)
    //         ->whereYear('created_at', $year)
    //         ->selectRaw('MONTH(created_at) as m, COALESCE(SUM(net_total),0) as amount')
    //         ->groupBy(DB::raw('MONTH(created_at)'))
    //         ->pluck('amount', 'm');

    //     $purchaseRows = DB::table($this->purchaseTable)
    //         ->whereYear('created_at', $year)
    //         ->selectRaw('MONTH(created_at) as m, COALESCE(SUM(net_total),0) as amount')
    //         ->groupBy(DB::raw('MONTH(created_at)'))
    //         ->pluck('amount', 'm');

    //     $labels = [];
    //     $salesData = [];
    //     $purchaseData = [];
    //     for ($m = 1; $m <= 12; $m++) {
    //         $labels[] = $monthNames[$m - 1];
    //         $salesData[] = isset($salesRows[$m]) ? (float) $salesRows[$m] : 0;
    //         $purchaseData[] = isset($purchaseRows[$m]) ? (float) $purchaseRows[$m] : 0;
    //     }

    //     return response()->json(['year' => $year, 'labels' => $labels, 'sales' => $salesData, 'purchases' => $purchaseData]);
    // }

    public function salesPurchaseTrend(Request $request): JsonResponse
    {
        $year = (int) $request->query('year', Carbon::now()->year);
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        $salesRows = DB::table($this->salesTable)
            ->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as m, COALESCE(SUM(net_total),0) as amount')
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->pluck('amount', 'm');

        $saleReturnRows = DB::table($this->saleReturnsTable)
            ->where('status', 'approved')
            ->whereNull('deleted_at')
            ->whereYear('return_date', $year)
            ->selectRaw('MONTH(return_date) as m, COALESCE(SUM(grand_total),0) as amount')
            ->groupBy(DB::raw('MONTH(return_date)'))
            ->pluck('amount', 'm');

        $purchaseRows = DB::table($this->purchaseTable)
            ->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as m, COALESCE(SUM(net_total),0) as amount')
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->pluck('amount', 'm');

        $purchaseReturnRows = DB::table($this->purchaseReturnsTable)
            ->where('status', 'approved')
            ->whereNull('deleted_at')
            ->whereYear('return_date', $year)
            ->selectRaw('MONTH(return_date) as m, COALESCE(SUM(grand_total),0) as amount')
            ->groupBy(DB::raw('MONTH(return_date)'))
            ->pluck('amount', 'm');

        $labels = [];
        $salesData = [];
        $purchaseData = [];
        for ($m = 1; $m <= 12; $m++) {
            $labels[] = $monthNames[$m - 1];
            $salesData[] = round(max(0.0,
                (isset($salesRows[$m]) ? (float) $salesRows[$m] : 0)
                - (isset($saleReturnRows[$m]) ? (float) $saleReturnRows[$m] : 0)
            ), 2);
            $purchaseData[] = round(max(0.0,
                (isset($purchaseRows[$m]) ? (float) $purchaseRows[$m] : 0)
                - (isset($purchaseReturnRows[$m]) ? (float) $purchaseReturnRows[$m] : 0)
            ), 2);
        }

        return response()->json(['year' => $year, 'labels' => $labels, 'sales' => $salesData, 'purchases' => $purchaseData]);
    }

    public function paymentBreakdown(Request $request): JsonResponse
    {
        $range = $this->resolveDateRange($request);
        $recState = $this->computeReceivableState($range);

        $paid = $recState['total_received'];
        $due = $recState['total_due'];
        $netTotal = max(0.0, $recState['total_gross'] - $recState['total_returned']);

        $paidPercent = $netTotal > 0 ? round(($paid / $netTotal) * 100, 1) : 0;

        return response()->json([
            'paid'         => round($paid, 2),
            'due'          => round($due, 2),
            'total'        => round($netTotal, 2),
            'paid_percent' => $paidPercent,
        ]);
    }

    // public function topProducts(Request $request): JsonResponse
    // {
    //     $range = $this->resolveDateRange($request);

    //     // sales__details.price already holds qty * rate (line total)
    //     $products = DB::table($this->saleDetailsTable)
    //         ->join($this->salesTable, $this->salesTable . '.id', '=', $this->saleDetailsTable . '.sale_id')
    //         ->join($this->productsTable, $this->productsTable . '.id', '=', $this->saleDetailsTable . '.product_id')
    //         ->whereBetween($this->salesTable . '.created_at', [$range['start'], $range['end']])
    //         ->select(
    //             $this->productsTable . '.id',
    //             DB::raw('TRIM(' . $this->productsTable . '.name) as name'),
    //             DB::raw('COALESCE(SUM(' . $this->saleDetailsTable . '.qty), 0) as total_qty'),
    //             DB::raw('COALESCE(SUM(' . $this->saleDetailsTable . '.price), 0) as total_amount')
    //         )
    //         ->groupBy($this->productsTable . '.id', $this->productsTable . '.name')
    //         ->orderByDesc('total_amount')
    //         ->limit(10)
    //         ->get();

    //     return response()->json($products);
    // }

    public function topProducts(Request $request): JsonResponse
    {
        $range = $this->resolveDateRange($request);

        // sales__details.price already holds qty * rate (line total)
        $products = DB::table($this->saleDetailsTable)
            ->join($this->salesTable, $this->salesTable . '.id', '=', $this->saleDetailsTable . '.sale_id')
            ->join($this->productsTable, $this->productsTable . '.id', '=', $this->saleDetailsTable . '.product_id')
            ->whereBetween($this->salesTable . '.created_at', [$range['start'], $range['end']])
            ->select(
                $this->productsTable . '.id',
                DB::raw('TRIM(' . $this->productsTable . '.name) as name'),
                DB::raw('COALESCE(SUM(' . $this->saleDetailsTable . '.qty), 0) as total_qty'),
                DB::raw('COALESCE(SUM(' . $this->saleDetailsTable . '.price), 0) as total_amount')
            )
            ->groupBy($this->productsTable . '.id', $this->productsTable . '.name')
            ->orderByDesc('total_amount')
            ->limit(10)
            ->get();

        // Approved sale return-এর qty/amount বাদ (stocks-এ Sale Return status)
        $returns = DB::table('stocks')
            ->where('status', 'Sale Return')
            ->whereNull('deleted_at')
            ->whereBetween('date', [$range['start']->toDateString(), $range['end']->toDateString()])
            ->groupBy('product_id')
            ->selectRaw('product_id, COALESCE(SUM(quantity),0) as qty, COALESCE(SUM(quantity * unit_price),0) as amount')
            ->get()
            ->keyBy('product_id');

        $products->transform(function ($p) use ($returns) {
            $ret = $returns->get($p->id);
            if ($ret) {
                $p->total_qty    = max(0, (float) $p->total_qty - (float) $ret->qty);
                $p->total_amount = max(0, (float) $p->total_amount - (float) $ret->amount);
            }
            return $p;
        });

        return response()->json($products->sortByDesc('total_amount')->values());
    }

    /**
     * Modified: pagination (100/page or 'all') + sales__details.price is already line_total
     */
    // public function productInvoices(Request $request, $productId): JsonResponse
    // {
    //     $range = $this->resolveDateRange($request);

    //     $query = DB::table($this->saleDetailsTable)
    //         ->join($this->salesTable, $this->salesTable . '.id', '=', $this->saleDetailsTable . '.sale_id')
    //         ->where($this->saleDetailsTable . '.product_id', $productId)
    //         ->whereBetween($this->salesTable . '.created_at', [$range['start'], $range['end']])
    //         ->select(
    //             $this->salesTable . '.id as sale_id',
    //             $this->salesTable . '.invoice_no',
    //             $this->salesTable . '.created_at',
    //             $this->saleDetailsTable . '.qty',
    //             DB::raw('COALESCE(NULLIF(' . $this->saleDetailsTable . '.rate, 0), ROUND(' . $this->saleDetailsTable . '.price / NULLIF(' . $this->saleDetailsTable . '.qty, 0), 2)) as price'),
    //             DB::raw($this->saleDetailsTable . '.price as line_total')
    //         )
    //         ->orderByDesc($this->salesTable . '.created_at');

    //     $result = $this->paginateBuilder($query, $request);

    //     $result['data']->transform(function ($r) {
    //         try {
    //             $r->print_url = route('sale.sale.show', $r->sale_id);
    //         } catch (\Throwable $e) {
    //             $r->print_url = null;
    //         }
    //         return $r;
    //     });

    //     return response()->json($result);
    // }

    public function productInvoices(Request $request, $productId): JsonResponse
    {
        $range = $this->resolveDateRange($request);

        $query = DB::table($this->saleDetailsTable)
            ->join($this->salesTable, $this->salesTable . '.id', '=', $this->saleDetailsTable . '.sale_id')
            ->where($this->saleDetailsTable . '.product_id', $productId)
            ->whereBetween($this->salesTable . '.created_at', [$range['start'], $range['end']])
            ->select(
                $this->salesTable . '.id as sale_id',
                $this->salesTable . '.invoice_no',
                $this->salesTable . '.created_at',
                $this->saleDetailsTable . '.qty',
                DB::raw('COALESCE(NULLIF(' . $this->saleDetailsTable . '.rate, 0), ROUND(' . $this->saleDetailsTable . '.price / NULLIF(' . $this->saleDetailsTable . '.qty, 0), 2)) as price'),
                DB::raw($this->saleDetailsTable . '.price as line_total')
            )
            ->orderByDesc($this->salesTable . '.created_at');

        $result = $this->paginateBuilder($query, $request);

        // Sale return row modal-e jog, jate modal sum card-er sathe mile
        $returnRows = DB::table('stocks')
            ->where('status', 'Sale Return')
            ->where('product_id', $productId)
            ->whereNull('deleted_at')
            ->whereBetween('date', [$range['start']->toDateString(), $range['end']->toDateString()])
           ->select('date', 'quantity', 'unit_price')
            ->get();
            foreach ($returnRows as $ret) {
            $result['data']->push((object) [
                'sale_id'    => null,
                'invoice_no' => 'Sale Return',
                'created_at' => $ret->date,
                'qty'        => -1 * (float) $ret->quantity,
                'price'      => (float) $ret->unit_price,
                'line_total' => -1 * (float) $ret->quantity * (float) $ret->unit_price,
            ]);
        }
        $result['total'] = $result['data']->count();

        $result['data']->transform(function ($r) {
            try {
                $r->print_url = $r->sale_id ? route('sale.sale.show', $r->sale_id) : null;
            } catch (\Throwable $e) {
                $r->print_url = null;
            }
            return $r;
        });

        return response()->json($result);
    }

    /**
     * Added: Single sale er full invoice detail (Recent Transactions row click)
     */
    public function saleInvoiceDetail($saleId): JsonResponse
    {
        $sale = DB::table($this->salesTable)->where('id', $saleId)->first();
        if (!$sale) {
            return response()->json(['message' => 'Sale not found'], 404);
        }

        $items = DB::table($this->saleDetailsTable)
            ->leftJoin($this->productsTable, $this->productsTable . '.id', '=', $this->saleDetailsTable . '.product_id')
            ->where($this->saleDetailsTable . '.sale_id', $saleId)
            ->select(
                DB::raw($this->productsTable . '.name as product_name'),
                $this->saleDetailsTable . '.qty',
                $this->saleDetailsTable . '.price',
                DB::raw($this->saleDetailsTable . '.qty * ' . $this->saleDetailsTable . '.price as line_total')
            )
            ->get();

        $ledger = DB::table($this->transactionsTable)
            ->where('type', 'sale')
            ->whereNotNull('debit')
            ->where('invoice', $sale->invoice_no)
            ->select('payment_invoice', 'account_id')
            ->first();

        $customerName = 'Walk-in Customer';
        $paymentStatus = 'Due';

        if ($ledger) {
            $paymentStatus = !empty(trim((string) $ledger->payment_invoice)) ? 'Paid' : 'Due';
            if ($ledger->account_id) {
                $acc = DB::table($this->accountsTable)->where('id', $ledger->account_id)->first();
                $customerName = $acc->account_name ?? $customerName;
            }
        }

        try {
            $printUrl = route('sale.sale.show', $sale->id);
        } catch (\Throwable $e) {
            $printUrl = null;
        }

        return response()->json([
            'sale'           => $sale,
            'items'          => $items,
            'customer_name'  => $customerName,
            'payment_status' => $paymentStatus,
            'print_url'      => $printUrl,
        ]);
    }

   
    public function recentPurchaseSales(Request $request): JsonResponse
    {
        $range = $this->resolveDateRange($request);
        $search = trim((string) $request->query('search', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, (int) $request->query('per_page', 15));
        $fetchLimit = 300;

        // ---- Sales ----
        $salesQuery = DB::table($this->salesTable)
            ->whereBetween('created_at', [$range['start'], $range['end']]);
        $sales = $salesQuery->select('id', 'invoice_no', 'grand_total', 'net_total', 'created_at')
            ->orderByDesc('created_at')
            ->limit($fetchLimit)
            ->get();

        $saleInvoiceNos = $sales->pluck('invoice_no')->filter()->all();
        $saleIds = $sales->pluck('id')->filter()->all();

        $saleLedgerMap = DB::table($this->transactionsTable)
            ->where('type', 'sale')
            ->whereNotNull('debit')
            ->whereIn('invoice', $saleInvoiceNos)
            ->select('invoice', 'account_id')
            ->get()
            ->keyBy('invoice');

        $saleAccountIds = $saleLedgerMap->pluck('account_id')->filter()->unique()->all();
        $saleAccountNames = DB::table($this->accountsTable)->whereIn('id', $saleAccountIds)->pluck('account_name', 'id');

        $salePaidByInvoice = !empty($saleInvoiceNos)
            ? DB::table($this->transactionsTable)
                ->where('type', 'credit_voucher')
                ->whereNotNull('credit')
                ->whereIn('payment_invoice', $saleInvoiceNos)
                ->groupBy('payment_invoice')
                ->select('payment_invoice', DB::raw('SUM(credit) as paid'))
                ->pluck('paid', 'payment_invoice')
                ->map(fn($v) => (float) $v)
                ->all()
            : [];

        $saleReturnedBySale = $this->approvedSaleReturnsBySale($saleIds);

        $salesFormatted = $sales->map(function ($s) use ($saleLedgerMap, $saleAccountNames, $salePaidByInvoice, $saleReturnedBySale) {
            $ledgerRow = $saleLedgerMap->get($s->invoice_no);
            $partyName = 'Walk-in Customer';

            if ($ledgerRow && $ledgerRow->account_id && isset($saleAccountNames[$ledgerRow->account_id])) {
                $partyName = $saleAccountNames[$ledgerRow->account_id];
            }

            $payableTarget = (float) ($s->net_total ?? $s->grand_total);
            $settled = ($salePaidByInvoice[$s->invoice_no] ?? 0.0) + ($saleReturnedBySale[$s->id] ?? 0.0);

            if ($payableTarget <= 0 || $settled >= ($payableTarget - 0.01)) {
                $paymentStatus = 'Paid';
            } elseif ($settled > 0.01) {
                $paymentStatus = 'Partial';
            } else {
                $paymentStatus = 'Due';
            }

            try {
                $printUrl = route('sale.sale.show', $s->id);
            } catch (\Throwable $e) {
                $printUrl = null;
            }

            return (object) [
                'id'             => $s->id,
                'type'           => 'sale',
                'invoice_no'     => $s->invoice_no,
                'party_name'     => $partyName,
                'grand_total'    => $s->net_total ?? $s->grand_total,
                'payment_status' => $paymentStatus,
                'created_at'     => $s->created_at,
                'print_url'      => $printUrl,
            ];
        });

        // ---- Purchases ----
        $purchaseQuery = DB::table($this->purchaseTable)
            ->whereBetween('created_at', [$range['start'], $range['end']]);
        $purchases = $purchaseQuery->select('id', 'invoice_no', 'grand_total', 'net_total', 'created_at', 'purchase_type')
            ->orderByDesc('created_at')
            ->limit($fetchLimit)
            ->get();

        $purchaseInvoiceNos = $purchases->pluck('invoice_no')->filter()->all();
        $purchaseIds = $purchases->pluck('id')->filter()->all();

        // Party name -- use account_id first (purchases commonly store supplier_id=0 and account_id=COA)
        $purchaseLedgerMap = DB::table($this->transactionsTable)
            ->where('type', 'purchase')
            ->whereNotNull('credit')
            ->whereIn('invoice', $purchaseInvoiceNos)
            ->select('invoice', 'account_id', 'supplier_id')
            ->get()
            ->keyBy('invoice');

        $purchaseAccountIds = $purchaseLedgerMap->pluck('account_id')->filter()->unique()->all();
        $purchaseAccountNames = DB::table($this->accountsTable)->whereIn('id', $purchaseAccountIds)->pluck('account_name', 'id');

        $purchaseSupplierIds = $purchaseLedgerMap->pluck('supplier_id')->filter()->unique()->all();
        $purchaseSupplierNames = DB::table($this->suppliersTable)->whereIn('id', $purchaseSupplierIds)->pluck('name', 'id');

        $purchasePaidByInvoice = !empty($purchaseInvoiceNos)
            ? DB::table($this->transactionsTable)
                ->whereIn('type', ['debit_voucher', 'journal_voucher'])
                ->whereNotNull('debit')
                ->whereIn('payment_invoice', $purchaseInvoiceNos)
                ->groupBy('payment_invoice')
                ->select('payment_invoice', DB::raw('SUM(debit) as paid'))
                ->pluck('paid', 'payment_invoice')
                ->map(fn($v) => (float) $v)
                ->all()
            : [];

        $purchaseReturnedByPurchase = $this->approvedPurchaseReturnsByPurchase($purchaseIds);

        $purchasesFormatted = $purchases->map(function ($p) use ($purchaseLedgerMap, $purchaseAccountNames, $purchaseSupplierNames, $purchasePaidByInvoice, $purchaseReturnedByPurchase) {
            $ledgerRow = $purchaseLedgerMap->get($p->invoice_no);
            $partyName = '-';

            if ($ledgerRow && $ledgerRow->account_id && isset($purchaseAccountNames[$ledgerRow->account_id])) {
                $partyName = $purchaseAccountNames[$ledgerRow->account_id];
            } elseif ($ledgerRow && $ledgerRow->supplier_id && isset($purchaseSupplierNames[$ledgerRow->supplier_id])) {
                $partyName = $purchaseSupplierNames[$ledgerRow->supplier_id];
            }

            $payableTarget = (float) ($p->net_total ?? $p->grand_total);
            $settled = ($purchasePaidByInvoice[$p->invoice_no] ?? 0.0) + ($purchaseReturnedByPurchase[$p->id] ?? 0.0);

            if ($payableTarget <= 0 || $settled >= ($payableTarget - 0.01)) {
                $paymentStatus = 'Paid';
            } elseif ($settled > 0.01) {
                $paymentStatus = 'Partial';
            } else {
                $paymentStatus = 'Due';
            }

            try {
                $printUrl = $p->purchase_type === 'Manual'
                    ? route('inventorySetup.purchase.pvinvoice', $p->id)
                    : route('inventorySetup.purchase.show', $p->id);
            } catch (\Throwable $e) {
                $printUrl = null;
            }

            return (object) [
                'id'             => $p->id,
                'type'           => 'purchase',
                'invoice_no'     => $p->invoice_no,
                'party_name'     => $partyName,
                'grand_total'    => $p->net_total ?? $p->grand_total,
                'payment_status' => $paymentStatus,
                'created_at'     => $p->created_at,
                'print_url'      => $printUrl,
            ];
        });

        $combined = $salesFormatted->concat($purchasesFormatted)->sortByDesc('created_at')->values();

        if ($search !== '') {
            $combined = $combined->filter(function ($row) use ($search) {
                return stripos($row->invoice_no, $search) !== false || stripos($row->party_name, $search) !== false;
            })->values();
        }

        $total = $combined->count();
        $paged = $combined->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json([
            'data'     => $paged,
            'page'     => $page,
            'per_page' => $perPage,
            'total'    => $total,
            'has_more' => ($page * $perPage) < $total,
        ]);
    }

    public function productConsumption(Request $request): JsonResponse
    {


        $range = $this->resolveDateRange($request);
        $projectId = $request->query('project_id');
        $productId = $request->query('product_id');
        $search = trim((string) $request->query('search', ''));

        $query = DB::table($this->purchaseDetailsTable)
            ->join($this->purchaseTable, $this->purchaseTable . '.id', '=', $this->purchaseDetailsTable . '.purchases_id')
            ->leftJoin($this->projectsTable, $this->projectsTable . '.id', '=', $this->purchaseDetailsTable . '.project_id')
            ->leftJoin($this->productsTable, $this->productsTable . '.id', '=', $this->purchaseDetailsTable . '.product_id')
            ->whereNotNull($this->purchaseDetailsTable . '.project_id')
            ->whereBetween($this->purchaseTable . '.created_at', [$range['start'], $range['end']]);

        if ($projectId) $query->where($this->purchaseDetailsTable . '.project_id', $projectId);
        if ($productId) $query->where($this->purchaseDetailsTable . '.product_id', $productId);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where($this->productsTable . '.name', 'like', "%{$search}%")
                    ->orWhere($this->productsTable . '.productCode', 'like', "%{$search}%")
                    ->orWhere($this->projectsTable . '.name', 'like', "%{$search}%")
                    ->orWhere($this->purchaseTable . '.invoice_no', 'like', "%{$search}%");
            });
        }

        $rows = $query->select(
            $this->projectsTable . '.name as project_name',
            $this->productsTable . '.name as product_name',
            $this->productsTable . '.productCode as product_code',
            $this->purchaseTable . '.invoice_no',
            $this->purchaseTable . '.created_at',
            DB::raw('COALESCE(SUM(' . $this->purchaseDetailsTable . '.quantity), 0) as total_qty'),
            DB::raw('COALESCE(SUM(' . $this->purchaseDetailsTable . '.total_price), 0) as total_amount')
        )
            ->groupBy(
                $this->projectsTable . '.name',
                $this->productsTable . '.name',
                $this->productsTable . '.productCode',
                $this->purchaseTable . '.invoice_no',
                $this->purchaseTable . '.created_at'
            )
            ->orderByDesc($this->purchaseTable . '.created_at')
            ->limit(100)
            ->get();

        return response()->json($rows);
    }

    public function projectOptions(): JsonResponse
    {
        return response()->json(DB::table($this->projectsTable)->select('id', 'name')->orderBy('name')->get());
    }


    public function productOptions(): JsonResponse
    {
        return response()->json(
            // DB::table($this->productsTable)->select('id', 'name', 'productCode')->orderBy('name')->get() // TODO-CONFIRM: code column
            DB::table($this->productsTable)->whereNull('deleted_at')->select('id', 'name', 'productCode')->orderBy('name')->get()
        );
    }

    /**
     * Modified: Renamed conceptually to "Top Seller" -- future e target,
     * commission, incentive track hobe. Ekhon shudhu sale volume onujayi rank.
     */
    // public function salesPerformance(Request $request): JsonResponse
    // {
    //     $range = $this->resolveDateRange($request);

    //     $performance = DB::table($this->salesTable)

    //         ->leftJoin('employees', 'employees.id', '=', $this->salesTable . '.sales_person_id')
    //         ->whereBetween($this->salesTable . '.created_at', [$range['start'], $range['end']])
    //         ->select(
    //             DB::raw($this->salesTable . '.sales_person_id as id'),
    //             DB::raw('COALESCE(employees.name, "Unassigned") as name'),
    //             DB::raw('COUNT(' . $this->salesTable . '.id) as txn_count'),
    //             DB::raw('COALESCE(SUM(' . $this->salesTable . '.grand_total), 0) as total_sales')
    //         )
    //         ->groupBy($this->salesTable . '.sales_person_id', 'employees.name')
    //         ->orderByDesc('total_sales')
    //         ->limit(10)
    //         ->get();

    //     return response()->json($performance);
    // }

   public function salesPerformance(Request $request): JsonResponse
    {
        $range = $this->resolveDateRange($request);

        $performance = DB::table($this->salesTable)
            ->leftJoin('employees', 'employees.id', '=', $this->salesTable . '.sales_person_id')
            ->whereBetween($this->salesTable . '.created_at', [$range['start'], $range['end']])
            ->select(
                DB::raw($this->salesTable . '.sales_person_id as id'),
                DB::raw('COALESCE(employees.name, "Unassigned") as name'),
                DB::raw('COUNT(' . $this->salesTable . '.id) as txn_count'),
                DB::raw('COALESCE(SUM(' . $this->salesTable . '.net_total), 0) as total_sales')
            )
            ->groupBy($this->salesTable . '.sales_person_id', 'employees.name')
            ->orderByDesc('total_sales')
            ->limit(10)
            ->get();

        // Approved sale return মূল sale-এর sales person থেকে বাদ
        $returnsByPerson = DB::table($this->saleReturnsTable)
            ->join($this->salesTable, $this->salesTable . '.id', '=', $this->saleReturnsTable . '.original_sale_id')
            ->where($this->saleReturnsTable . '.status', 'approved')
            ->whereNull($this->saleReturnsTable . '.deleted_at')
            ->whereBetween($this->saleReturnsTable . '.return_date', [$range['start']->toDateString(), $range['end']->toDateString()])
            ->groupBy($this->salesTable . '.sales_person_id')
            ->selectRaw($this->salesTable . '.sales_person_id as person_id, COALESCE(SUM(' . $this->saleReturnsTable . '.grand_total),0) as returned')
            ->pluck('returned', 'person_id');

        $performance->transform(function ($row) use ($returnsByPerson) {
            $ret = (float) ($returnsByPerson[$row->id] ?? 0);
            $row->total_sales = round(max(0.0, (float) $row->total_sales - $ret), 2);
            return $row;
        });

        return response()->json($performance->sortByDesc('total_sales')->values());
    }

    public function topReceivables(Request $request): JsonResponse
    {
        $range = $this->resolveDateRange($request);
        $recState = $this->computeReceivableState($range);
        $dueByAccount = $recState['due_by_account'];

        if (empty($dueByAccount)) {
            return response()->json([]);
        }

        arsort($dueByAccount);
        $dueByAccount = array_slice($dueByAccount, 0, 10, true);

        $accountNames = DB::table($this->accountsTable)
            ->whereIn('id', array_keys($dueByAccount))
            ->pluck('account_name', 'id');

        $rows = collect($dueByAccount)->map(function ($due, $accountId) use ($accountNames) {
            return [
                'id'         => $accountId,
                'name'       => $accountNames[$accountId] ?? 'Unknown',
                'due_amount' => round($due, 2),
            ];
        })->values();

        return response()->json($rows);
    }

    public function receivableInvoices(Request $request, $accountId): JsonResponse
    {
        $range = $this->resolveDateRange($request);
        $recState = $this->computeReceivableState($range);
        $allInvoices = collect($recState['invoices_by_account'][(int) $accountId] ?? [])
            ->sortByDesc('created_at')
            ->values();

        $perPageParam = $request->query('per_page', 100);
        $page = max(1, (int) $request->query('page', 1));
        $total = $allInvoices->count();

        if ($perPageParam === 'all') {
            return response()->json(['data' => $allInvoices, 'total' => $total, 'page' => 1, 'per_page' => max($total, 1)]);
        }

        $perPage = (int) $perPageParam ?: 100;
        $rows = $allInvoices->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json(['data' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage]);
    }

    public function supplierDue(Request $request): JsonResponse
    {
        $range = $this->resolveDateRange($request);
        $payState = $this->computePayableState($range);
        $dueByAccount = $payState['due_by_account'];

        if (empty($dueByAccount)) {
            return response()->json([]);
        }

        arsort($dueByAccount);
        $dueByAccount = array_slice($dueByAccount, 0, 10, true);

        $accountNames = DB::table($this->accountsTable)
            ->whereIn('id', array_keys($dueByAccount))
            ->pluck('account_name', 'id');

        $rows = collect($dueByAccount)->map(function ($due, $accountId) use ($accountNames) {
            return [
                'id'         => $accountId,
                'name'       => $accountNames[$accountId] ?? 'Unknown',
                'due_amount' => round($due, 2),
            ];
        })->values();

        return response()->json($rows);
    }

    public function supplierDueInvoices(Request $request, $supplierId): JsonResponse
    {
        $range = $this->resolveDateRange($request);
        $payState = $this->computePayableState($range);
        $allInvoices = collect($payState['invoices_by_account'][(int) $supplierId] ?? [])
            ->sortByDesc('created_at')
            ->values();

        $perPageParam = $request->query('per_page', 100);
        $page = max(1, (int) $request->query('page', 1));
        $total = $allInvoices->count();

        if ($perPageParam === 'all') {
            return response()->json(['data' => $allInvoices, 'total' => $total, 'page' => 1, 'per_page' => max($total, 1)]);
        }

        $perPage = (int) $perPageParam ?: 100;
        $rows = $allInvoices->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json(['data' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage]);
    }
}
