<?php

namespace App\Repositories\Settings;

use App\Helpers\Helper;
use App\Models\AccountTransaction;
use App\Models\ChartOfAccount;
use App\Models\CreditVoucher;
use App\Models\CreditVoucherDetails;
use App\Models\DabitVoucher;
use App\Models\DabitVoucherDetails;
use Illuminate\Support\Facades\Auth;
use App\Models\Opening;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class CreditVoucherRepositories
{
    /**
     * @var user_id
     */
    private $user_id;
    /**
     * @var creditVoucher
     */
    private $creditVoucher;
    /**
     * CourseRepository constructor.
     * @param opening $opening
     */
    public function __construct(CreditVoucher $CreditVoucher)
    {
        $this->creditVoucher = $CreditVoucher;
        //$this->middleware(function ($request, $next) {
        $this->user_id = 1; //auth()->user()->id;
        //  return $next($request);
        //});
    }

    /**
     * @param $request
     * @return mixed
     */
    public function getAllOpening()
    {
        return  $this->creditVoucher::get();
    }

    /**
     * @param $request
     * @return mixed
     */

    public function getList($request)
    {
        $columns = array(
            0 => 'id',
            1 => 'amount',
        );

        $edit = Helper::roleAccess('settings.credit.voucher.edit') ? 1 : 0;
        $delete = Helper::roleAccess('settings.credit.voucher.destroy') ? 1 : 0;
        $view = Helper::roleAccess('settings.credit.voucher.show') ? 1 : 0;
        $approve = Helper::roleAccess('settings.credit.voucher.approve') ? 1 : 0;
        $ced = $edit + $delete + $view;
        $totalData = $this->creditVoucher::count();
        // dd($totalData);
        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = 'desc';
        $auth = Auth::user();

        if (empty($request->input('search.value'))) {
            $creditVoucher = $this->creditVoucher::offset($start);
            $creditVoucher = $creditVoucher->limit($limit)
                ->orderBy($order, $dir)
                ->get();
            $totalFiltered = $this->creditVoucher::count();
        } else {
            $search = $request->input('search.value');
            $creditVoucher = $this->creditVoucher->where('voucher_no', 'like', "%{$search}%");

            $creditVoucher = $creditVoucher->orWhere('date', 'like', "%{$search}%")->offset($start)
                ->limit($limit)
                ->orderBy($order, $dir)
                ->get();
            $totalFiltered = $this->creditVoucher::count();
        }

        $data = array();
        if ($creditVoucher) {
            foreach ($creditVoucher as $key => $item) {
                $nestedData['id'] = $key + 1;
                $nestedData['voucher_no'] = $item->voucher_no;
                $nestedData['amount'] = $item->details->sum("debit") ?? "N/A";
                $branchNames = $item->details->pluck('branch.name')->filter()->unique()->implode(', ');
                $projectNames = $item->details->pluck('project.name')->filter()->unique()->implode(', ');
                $nestedData['branch'] = $branchNames ?: ($projectNames ?: "-");
                $nestedData['approved_by'] = $item->user->name ?? "Admin still not view";
                $nestedData['viewed'] = $item->viewed == 1 ? "Viewed" : "N/A";
                $nestedData['updated_by'] = $item->updatedBy->name ?? "N/A";
                $nestedData['date'] = $item->date ?? "N/A";
                $nestedData['note'] = $item->note ?? "N/A";

                if ($ced != 0) :
                    if ($edit != 0 && $item->approve != 1)
                        $edit_data = '<a href="' . route('settings.credit.voucher.edit', $item->id) . '" class="btn btn-xs btn-default"><i class="fa fa-edit" aria-hidden="true"></i></a>';
                    else
                        $edit_data = '';
                    if ($view != 0 && $item->approve == 1)
                        $view_data = '<a href="' . route('settings.credit.voucher.show', $item->id) . '" class="btn btn-xs btn-default"><i class="fa fa-eye" aria-hidden="true"></i></a>';
                    else
                        $view_data = '';
                    if ($delete != 0)
                        $delete_data = '<a delete_route="' . route('settings.credit.voucher.destroy', $item->id) . '" delete_id="' . $item->id . '" title="Delete" class="btn btn-xs btn-default delete_row uniqueid' . $item->id . '"><i class="fa fa-times"></i></a>';
                    else
                        $delete_data = '';
                    if ($approve != 0 && $item->approve != 1)
                        $approve_data = '<a href="' . route('settings.credit.voucher.approve', $item->id) . '" onclick="return confirm(`Are You Sure!`)" class="btn btn-xs btn-default"><i class="fa fa-check" aria-hidden="true"></i></a>';
                    else
                        $approve_data = '';
                    $nestedData['action'] = $edit_data . ' ' . $view_data . ' ' . $delete_data . ' ' . $approve_data;
                else :
                    $nestedData['action'] = '';
                endif;

                $data[] = $nestedData;
            }
        }
        $json_data = array(
            "draw" => intval($request->input('draw')),
            "recordsTotal" => intval($totalData),
            "recordsFiltered" => intval($totalFiltered),
            "data" => $data
        );

        return $json_data;
    }

    /**
     * @param $request
     * @return mixed
     */
    public function details($id)
    {
        $result = $this->creditVoucher::find($id);
        return $result;
    }

    // public function store($request)
    // {


    //     DB::beginTransaction();
    //     try {

    //         $creditvoucherLastData = CreditVoucher::latest('id')->first();
    //         if ($creditvoucherLastData) :
    //             $creditvoucherData = $creditvoucherLastData->id + 1;
    //         else :
    //             $creditvoucherData = 1;
    //         endif;

    //         $invoice_no = 'CV' . str_pad($creditvoucherData, 5, "0", STR_PAD_LEFT);
    //         $creditVoucher = new CreditVoucher();
    //         $creditVoucher->voucher_no = $invoice_no;
    //         // $creditVoucher->branch_id = $request->branch_id ?? 0;
    //         // $creditVoucher->project_id = $request->project_id;
    //         $creditVoucher->supplier_id = $request->supplier_id;
    //         $creditVoucher->customer_id = $request->customer_id;
    //         $creditVoucher->employee_id = $request->employee_id;
    //         $creditVoucher->date = $request->date;
    //         $creditVoucher->note = $request->note;
    //         $creditVoucher->created_by = Auth::user()->id;
    //         $creditVoucher->save();



    //         for ($i = 0; $i < count($request->account_id); $i++) {
    //             $creditVoucherdetails = new CreditVoucherDetails();
    //             $creditVoucherdetails->payment_invoice = $request->payment_invoice[$i] ?? null;
    //             $creditVoucherdetails->credit_voucher_id = $creditVoucher->id;


    //             if ($request->cost_center_type[$i] == "project") {
    //                 $creditVoucherdetails->project_id = $request->project_id[$i];
    //             } elseif ($request->cost_center_type[$i] == "branch") {
    //                 $creditVoucherdetails->branch_id = $request->branch_id[$i];
    //             }

    //             $creditVoucherdetails->debit = $request->debit[$i];
    //             $creditVoucherdetails->credit = $request->credit[$i];
    //             $creditVoucherdetails->account_id = $request->account_id[$i];
    //             $creditVoucherdetails->amount =  $request->debit[$i] ?? $request->credit[$i];
    //             $creditVoucherdetails->save();
    //         }

    //         DB::commit();
    //         return $creditVoucher;
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         dd($th->getMessage(), $th->getLine());
    //         return $th->getMessage();
    //     }
    // }

            public function store($request)
            {
                DB::beginTransaction();
                try {
                    // ---------- Guard 1: Dr = Cr ----------
                    $totalDr = array_sum(array_map('floatval', $request->debit ?? []));
                    $totalCr = array_sum(array_map('floatval', $request->credit ?? []));
                    if (abs($totalDr - $totalCr) > 0.01) {
                        throw new \InvalidArgumentException('Debit and Credit amount must be equal.');
                    }

                    // ---------- Guard 2: Cash/Bank balance (Cr side only) ----------
                    // Only cash/bank accounts (parent 6 = CASH AND CASH EQUIVALENTS) can run
                    // negative. Dr (receipt in) has no limit. The customer Cr is checked by
                    // Guard 3 (per-bill Due), not here — so advance receipts are allowed.
                    $crByAccount = [];
                    foreach (($request->account_id ?? []) as $i => $accountId) {
                        $cr = (float) ($request->credit[$i] ?? 0);
                        if ($cr > 0) {
                            $crByAccount[$accountId] = ($crByAccount[$accountId] ?? 0) + $cr;
                        }
                    }
                    foreach ($crByAccount as $accountId => $crAmount) {
                        $account = ChartOfAccount::find($accountId);
                        if (! $account || (int) $account->parent_id !== 6) {
                            continue; // not a cash/bank account
                        }
                        $at = AccountTransaction::where('account_id', $accountId)
                            ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as bal')
                            ->value('bal');
                        $opening = (float) ($account->opening_balance ?? 0);
                        if (($account->balance_type ?? 'debit') === 'credit') {
                            $opening = -$opening;
                        }
                        $balance = round($opening + (float) $at, 2);
                        if ($crAmount > $balance + 0.01) {
                            throw new \InvalidArgumentException('Insufficient balance in ' . $account->account_name . '. Available: ' . number_format($balance, 2) . ', required: ' . number_format($crAmount, 2) . '.');
                        }
                    }

                    // ---------- Guard 3: per-bill Due (SV) ----------
                    $allocByBill = [];
                    foreach (($request->account_id ?? []) as $i => $accountId) {
                        $invoiceNo = $request->payment_invoice[$i] ?? null;
                        if (empty($invoiceNo)) {
                            continue;
                        }
                        $alloc = (float) ($request->credit[$i] ?? 0);
                        if ($alloc <= 0) {
                            continue;
                        }
                        $key = $invoiceNo . '|' . $accountId;
                        $allocByBill[$key] = ($allocByBill[$key] ?? 0) + $alloc;
                    }
                    foreach ($allocByBill as $key => $alloc) {
                        [$invoiceNo, $accountId] = explode('|', $key);
                        // Parent-voucher reference (DV/CV/JV/CON) is not a bill — skip
                        if (preg_match('/^(DV|CV|JV|CON)/', $invoiceNo)) {
                            continue;
                        }
                        if (! str_starts_with($invoiceNo, 'SV')) {
                            throw new \InvalidArgumentException('Please enter a valid bill number (SV...).');
                        }
                        $bill = \App\Models\Sale::where('invoice_no', $invoiceNo)->first();
                        if (! $bill) {
                            throw new \InvalidArgumentException('Bill not found: ' . $invoiceNo);
                        }
                        // Share of this bill on this account = AT sale debit
                        $share = (float) AccountTransaction::where('account_id', $accountId)
                            ->where('invoice', $invoiceNo)
                            ->where('type', 'sale')
                            ->sum('debit');
                        // Already received = AT (type 6, 8) credit - (type 8) debit
                        $receivedCr = (float) AccountTransaction::where('account_id', $accountId)
                            ->where('payment_invoice', $invoiceNo)
                            ->whereIn('type', [6, 8])
                            ->sum('credit');
                        $receivedDr = (float) AccountTransaction::where('account_id', $accountId)
                            ->where('payment_invoice', $invoiceNo)
                            ->where('type', 8)
                            ->sum('debit');
                        $alreadyReceived = $receivedCr - $receivedDr;
                        $due = $share - $alreadyReceived;
                        if ($alloc > $due + 0.01) {
                            throw new \InvalidArgumentException('Bill ' . $invoiceNo . ' Due is ' . number_format($due, 2) . ', but allocation requested is ' . number_format($alloc, 2) . '.');
                        }
                    }

                    // ---------- Numbering (locked, no duplicate CV number) ----------
                    $creditvoucherLastData = CreditVoucher::lockForUpdate()->latest('id')->first();
                    if ($creditvoucherLastData) :
                        $creditvoucherData = $creditvoucherLastData->id + 1;
                    else :
                        $creditvoucherData = 1;
                    endif;

                    $invoice_no = 'CV' . str_pad($creditvoucherData, 5, "0", STR_PAD_LEFT);
                    $creditVoucher = new CreditVoucher();
                    $creditVoucher->voucher_no = $invoice_no;
                    // $creditVoucher->branch_id = $request->branch_id ?? 0;
                    // $creditVoucher->project_id = $request->project_id;
                    $creditVoucher->supplier_id = $request->supplier_id;
                    $creditVoucher->customer_id = $request->customer_id;
                    $creditVoucher->employee_id = $request->employee_id;
                    $creditVoucher->date = $request->date;
                    $creditVoucher->note = $request->note;
                    $creditVoucher->created_by = Auth::user()->id;
                    $creditVoucher->save();

                    for ($i = 0; $i < count($request->account_id ?? []); $i++) {
                        $debitVal = (float) ($request->debit[$i] ?? 0);
                        $creditVal = (float) ($request->credit[$i] ?? 0);
                        $creditVoucherdetails = new CreditVoucherDetails();
                        $creditVoucherdetails->payment_invoice = $request->payment_invoice[$i] ?? null;
                        $creditVoucherdetails->credit_voucher_id = $creditVoucher->id;

                        if (($request->cost_center_type[$i] ?? null) == "project") {
                            $creditVoucherdetails->project_id = $request->project_id[$i];
                        } elseif (($request->cost_center_type[$i] ?? null) == "branch") {
                            $creditVoucherdetails->branch_id = $request->branch_id[$i];
                        }

                        $creditVoucherdetails->debit = $debitVal > 0 ? $debitVal : null;
                        $creditVoucherdetails->credit = $creditVal > 0 ? $creditVal : null;
                        $creditVoucherdetails->account_id = $request->account_id[$i];
                        $creditVoucherdetails->amount = $debitVal > 0 ? $debitVal : $creditVal;
                        $creditVoucherdetails->save();
                    }

                    DB::commit();
                    return $creditVoucher;
                } catch (\Throwable $th) {
                    DB::rollBack();
                    throw $th;
                }
            }

    // public function update($request, $id)
    // {
    //     DB::beginTransaction();
    //     try {


    //         $creditvoucher = CreditVoucher::find($id);
    //         $creditvoucher->branch_id = $request->branch_id ?? 0;
    //         // $creditvoucher->account_id = $request->credit_account_id;
    //         $creditvoucher->project_id = $request->project_id;
    //         $creditvoucher->date = $request->date;
    //         $creditvoucher->note = $request->note;
    //         $creditvoucher->updated_by = auth()->id();
    //         $creditvoucher->save();

    //         $creditvoucher->details()->delete();

    //         if (!empty($request->debit) || !empty($request->credit)) {
    //             for ($i = 0; $i < count($request->account_id); $i++) {
    //                 $creditvoucherdetails = new CreditVoucherDetails();
    //                 $creditvoucherdetails->payment_invoice = $request->payment_invoice[$i] ?? "";
    //                 $creditvoucherdetails->credit_voucher_id = $creditvoucher->id;


    //                 if ($request->cost_center_type[$i] == "project") {
    //                     $creditvoucherdetails->project_id = $request->project_id[$i];
    //                 } elseif ($request->cost_center_type[$i] == "branch") {
    //                     $creditvoucherdetails->branch_id = $request->branch_id[$i];
    //                 }

    //                 $creditvoucherdetails->account_id = $request->account_id[$i];
    //                 $creditvoucherdetails->debit = $request->debit[$i];
    //                 $creditvoucherdetails->credit = $request->credit[$i];
    //                 $creditvoucherdetails->amount = $request->debit[$i] ?? $request->credit[$i];
    //                 $creditvoucherdetails->save();
    //             }
    //         }
  
    //         DB::commit();
    //         return $creditvoucherdetails;
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         dd($th->getMessage());
    //         return $creditvoucherdetails;
    //     }
    // }

        public function update($request, $id)
        {
            DB::beginTransaction();
            try {
                $creditvoucher = CreditVoucher::find($id);
                if (! $creditvoucher) {
                    throw new \InvalidArgumentException('Voucher not found.');
                }

                // Approved voucher can never be edited (business rule).
                if ((int) $creditvoucher->approve === 1) {
                    throw new \InvalidArgumentException('Approved voucher cannot be edited.');
                }

                $accountIds = $request->account_id ?? [];
                $debits = $request->debit ?? [];
                $credits = $request->credit ?? [];
                $invoices = $request->payment_invoice ?? [];
                $costTypes = $request->cost_center_type ?? [];
                $branchIds = $request->branch_id ?? [];
                $projectIds = $request->project_id ?? [];
                $count = count($accountIds);
                if ($count === 0) {
                    throw new \InvalidArgumentException('Please add at least one row.');
                }

                // ---------- Guard 1: Dr must equal Cr ----------
                $totalDebit = 0;
                $totalCredit = 0;
                for ($i = 0; $i < $count; $i++) {
                    $totalDebit += (float) ($debits[$i] ?? 0);
                    $totalCredit += (float) ($credits[$i] ?? 0);
                }
                if (abs($totalDebit - $totalCredit) > 0.01) {
                    throw new \InvalidArgumentException('Debit and Credit amount must be equal.');
                }

                // ---------- Guard 2: Cr on Cash/Bank cannot exceed balance ----------
                $crByAccount = [];
                for ($i = 0; $i < $count; $i++) {
                    $cr = (float) ($credits[$i] ?? 0);
                    if ($cr > 0) {
                        $aid = (int) $accountIds[$i];
                        $crByAccount[$aid] = ($crByAccount[$aid] ?? 0) + $cr;
                    }
                }
                foreach ($crByAccount as $aid => $crTotal) {
                    $account = ChartOfAccount::find($aid);
                    if (! $account || (int) $account->parent_id !== 6) {
                        continue;
                    }
                    $opening = (float) $account->opening_balance;
                    if ($account->balance_type === 'credit') {
                        $opening = -$opening;
                    }
                    $atDebit = (float) AccountTransaction::where('account_id', $aid)->sum('debit');
                    $atCredit = (float) AccountTransaction::where('account_id', $aid)->sum('credit');
                    $balance = $opening + $atDebit - $atCredit;
                    if ($crTotal > $balance + 0.01) {
                        throw new \InvalidArgumentException('Credit amount exceeds cash/bank balance for account: ' . $account->account_name);
                    }
                }

                // ---------- Guard 3: per-bill Due (SV bills only) ----------
                $crByBill = [];
                for ($i = 0; $i < $count; $i++) {
                    $cr = (float) ($credits[$i] ?? 0);
                    $inv = $invoices[$i] ?? '';
                    if ($cr > 0 && ! empty($inv)) {
                        $key = $inv . '|' . (int) $accountIds[$i];
                        $crByBill[$key] = ($crByBill[$key] ?? 0) + $cr;
                    }
                }
                foreach ($crByBill as $key => $alloc) {
                    [$inv, $aid] = explode('|', $key);
                    // DV/CV/JV/CON = parent-voucher reference, not a bill — skip.
                    if (preg_match('/^(DV|CV|JV|CON)/', $inv)) {
                        continue;
                    }
                    if (! str_starts_with($inv, 'SV')) {
                        throw new \InvalidArgumentException('Please enter a valid bill number (SV...).');
                    }
                    $sale = Sale::where('invoice_no', $inv)->first();
                    if (! $sale) {
                        throw new \InvalidArgumentException('Bill not found: ' . $inv);
                    }
                    $share = (float) AccountTransaction::where('invoice', $inv)
                        ->where('account_id', $aid)
                        ->where('type', 'sale')
                        ->sum('debit');
                    $receivedCr = (float) AccountTransaction::where('payment_invoice', $inv)
                        ->where('account_id', $aid)
                        ->whereIn('type', [6, 8])
                        ->sum('credit');
                    $receivedDr = (float) AccountTransaction::where('payment_invoice', $inv)
                        ->where('account_id', $aid)
                        ->where('type', 8)
                        ->sum('debit');
                    $alreadyReceived = $receivedCr - $receivedDr;
                    $due = $share - $alreadyReceived;
                    if ($alloc > $due + 0.01) {
                        throw new \InvalidArgumentException('Bill ' . $inv . ' Due is ' . number_format($due, 2) . ', but allocation requested is ' . number_format($alloc, 2) . '.');
                    }
                }

                // ---------- Save header + details ----------
                $creditvoucher->date = $request->date;
                $creditvoucher->note = $request->note;
                $creditvoucher->updated_by = Auth::user()->id;
                $creditvoucher->save();

                $creditvoucher->details()->delete();

                for ($i = 0; $i < $count; $i++) {
                    $debit = (float) ($debits[$i] ?? 0);
                    $credit = (float) ($credits[$i] ?? 0);

                    $detail = new CreditVoucherDetails();
                    $detail->payment_invoice = $invoices[$i] ?? '';
                    $detail->credit_voucher_id = $creditvoucher->id;
                    $detail->account_id = (int) $accountIds[$i];
                    $detail->debit = $debit > 0 ? $debit : null;
                    $detail->credit = $credit > 0 ? $credit : null;
                    $detail->amount = $debit > 0 ? $debit : $credit;

                    $costType = $costTypes[$i] ?? null;
                    if ($costType === 'project') {
                        $detail->project_id = ! empty($projectIds[$i]) ? (int) $projectIds[$i] : null;
                    } elseif ($costType === 'branch') {
                        $detail->branch_id = ! empty($branchIds[$i]) ? (int) $branchIds[$i] : null;
                    }

                    $detail->save();
                }

                DB::commit();
                return $creditvoucher;
            } catch (\Throwable $th) {
                DB::rollBack();
                throw $th;
            }
        }

    public function statusUpdate($id, $status)
    {
        $opening = $this->creditVoucher::find($id);
        $opening->status = $status;
        $opening->save();
        return $opening;
    }

    // public function destroy($id)
    // {
    //     $opening = $this->creditVoucher::find($id);
    //     CreditVoucherDetails::where('credit_voucher_id', $id)->delete();
    //     AccountTransaction::where('type', 6)->where('table_id', $id)->delete();
    //     $opening->delete();
    //     return true;
    // }

        public function destroy($id)
    {
        $creditVoucher = $this->creditVoucher::findOrFail($id);

      
        if ((int) $creditVoucher->approve === 1) {
            throw new \InvalidArgumentException('Approved voucher cannot be deleted!!');
        }

        DB::beginTransaction();
        try {
            CreditVoucherDetails::where('credit_voucher_id', $id)->delete();
            AccountTransaction::where('type', 6)->where('table_id', $id)->delete();
            $creditVoucher->delete();

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }


    /**
     * Approved Credit Voucher
     *
     * @author itwaybd
     * @contributor Sajjad <sajjad.develpr@gmail.com>
     * @param $id
     *
     * @return true
     */

        public function approve($id)
    {
        DB::beginTransaction();
        try {
            $creditVoucher = CreditVoucher::findOrFail($id);

            // ---------- Already-approved guard (double approve = double AT posting) ----------
            if ((int) $creditVoucher->approve === 1) {
                throw new \InvalidArgumentException('Voucher has already been approved. Approving it again will result in duplicate posting.');
            }

            $creditVoucherDetails = CreditVoucherDetails::where('credit_voucher_id', $id)->get();

            foreach ($creditVoucherDetails as $creditVoucherDetail) {
                $transaction['payment_invoice'] = $creditVoucherDetail->payment_invoice ?? null;
                $transaction['branch_id'] = $creditVoucherDetail->branch_id ?? 0;
                $transaction['invoice'] = $creditVoucher->voucher_no;
                $transaction['table_id'] = $creditVoucher->id;
                $transaction['account_id'] = $creditVoucherDetail->account_id;
                $transaction['type'] = 6;
                $transaction['credit'] = $creditVoucherDetail->credit;
                $transaction['debit'] = $creditVoucherDetail->debit;
                $transaction['remark'] = $creditVoucher->note;
                $transaction['created_by'] = Auth::id();
                $transaction['supplier_id'] = $creditVoucher->supplier_id;
                $transaction['customer_id'] = $creditVoucher->customer_id;
                $transaction['employee_id'] = $creditVoucher->employee_id;
                $transaction['project_id'] = $creditVoucherDetail->project_id;
                $transaction['voucher_date'] = $creditVoucher->date;
                $transaction['created_at'] = $creditVoucher->date;
                AccountTransaction::create($transaction);
            }

            // ---------- Sales paid amount + payment_status update (per unique SV bill) ----------
            $invoices = [];
            foreach ($creditVoucherDetails as $detail) {
                $inv = $detail->payment_invoice;
                if (empty($inv)) {
                    continue;
                }
                // Parent-voucher reference (DV/CV/JV/CON) is not a bill — skip
                if (preg_match('/^(DV|CV|JV|CON)/', $inv)) {
                    continue;
                }
                if (! str_starts_with($inv, 'SV')) {
                    continue;
                }
                $invoices[$inv] = true;
            }
            foreach (array_keys($invoices) as $inv) {
                $sale = \App\Models\Sale::where('invoice_no', $inv)->first();
                if (! $sale) {
                    continue;
                }
                $receivedCr = (float) AccountTransaction::where('payment_invoice', $inv)
                    ->whereIn('type', [6, 8])
                    ->sum('credit');
                $receivedDr = (float) AccountTransaction::where('payment_invoice', $inv)
                    ->where('type', 8)
                    ->sum('debit');
                $totalReceived = $receivedCr - $receivedDr;
                $due = (float) $sale->grand_total - $totalReceived;
                $sale->paid_amount = $totalReceived;
                $sale->payment_status = $due <= 0.01 ? 'Paid' : 'Partial';
                $sale->save();
            }

            $creditVoucher->approve = 1;
            $creditVoucher->approved_by = Auth::user()->id;
            $creditVoucher->save();
            DB::commit();
            return true;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

}
