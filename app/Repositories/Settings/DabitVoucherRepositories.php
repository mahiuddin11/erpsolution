<?php

namespace App\Repositories\Settings;

use App\Helpers\Helper;
use App\Models\AccountTransaction;
use App\Models\ChartOfAccount;
use App\Models\DabitVoucher;
use App\Models\DabitVoucherDetails;
use Illuminate\Support\Facades\Auth;
use App\Models\Opening;
use App\Models\Purchases;
use Illuminate\Support\Facades\DB;

class DabitVoucherRepositories
{
    /**
     * @var user_id
     */
    private $user_id;
    /**
     * @var dabitVoucher
     */
    private $dabitVoucher;
    /**
     * CourseRepository constructor.
     * @param opening $opening
     */
    public function __construct(DabitVoucher $DabitVoucher)
    {
        $this->dabitVoucher = $DabitVoucher;
        //$this->middleware(function ($request, $next) {
        $this->user_id = 1; //auth()->user()->id;
        //  return $next($request);
        //});
    }


    public function getAllOpening()
    {
        return  $this->dabitVoucher::get();
    }


    public function getList($request)
    {
        $columns = array(
            0 => 'id',
            1 => 'amount',
        );

        $edit = Helper::roleAccess('settings.dabit.voucher.edit') ? 1 : 0;
        $delete = Helper::roleAccess('settings.dabit.voucher.destroy') ? 1 : 0;
        $view = Helper::roleAccess('settings.dabit.voucher.show') ? 1 : 0;
        $approve = Helper::roleAccess('settings.dabit.voucher.approve') ? 1 : 0;
        $ced = $edit + $delete + $view + $approve;
        $totalData = $this->dabitVoucher::count();
        // dd($totalData);
        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = 'desc';
        $auth = Auth::user();

        if (empty($request->input('search.value'))) {
            $dabitvoucher = $this->dabitVoucher::offset($start);
            // if ($auth->branch_id !== null) {
            //     $dabitvoucher = $dabitvoucher->where('branch_id', $auth->branch_id);
            // }
            $dabitvoucher = $dabitvoucher->limit($limit)
                ->orderBy($order, $dir)
                ->get();
            $totalFiltered = $this->dabitVoucher::count();
        } else {
            $search = $request->input('search.value');
            $dabitvoucher = $this->dabitVoucher->where('voucher_no', 'like', "%{$search}%")->orWhere('date', 'like', "%{$search}%");

            $dabitvoucher = $dabitvoucher->offset($start)
                ->limit($limit)
                ->orderBy($order, $dir)
                ->get();
            $totalFiltered = $this->dabitVoucher::count();
        }

        $data = array();
        if ($dabitvoucher) {
            foreach ($dabitvoucher as $key => $item) {

     
                $nestedData['id'] = $key + 1;
                $nestedData['voucher_no'] = $item->voucher_no;
                // $nestedData['amount'] = $item->details->sum("debit") ?? "N/A";
                $nestedData['amount'] = number_format($item->details->sum("debit"), 2) ?? "N/A";
                $branchNames = $item->details->pluck('branch.name')->filter()->unique()->implode(', ');
                $projectNames = $item->details->pluck('project.name')->filter()->unique()->implode(', ');
                $nestedData['branch'] = $branchNames ?: ($projectNames ?: "—");
                $nestedData['approved_by'] = $item->user->name  ?? "Admin still not view";
                $nestedData['viewed'] = $item->viewed == 1 ? "Viewed" : "—";
                $nestedData['updated_by'] = $item->updatedBy->name ?? "—";

                $nestedData['date'] = $item->date;
                $nestedData['note'] = $item->note;

                if ($ced != 0) :
                    if ($edit != 0 && $item->approve != 1)
                        $edit_data = '<a href="' . route('settings.dabit.voucher.edit', $item->id) . '" class="btn btn-xs btn-default"><i class="fa fa-edit" aria-hidden="true"></i></a>';
                    else
                        $edit_data = '';
                    if ($view != 0 && $item->approve == 1)
                        $view_data = '<a href="' . route('settings.dabit.voucher.show', $item->id) . '" class="btn btn-xs btn-default"><i class="fa fa-eye" aria-hidden="true"></i></a>';
                    else
                        $view_data = '';
                    if ($delete != 0)
                        $delete_data = '<a delete_route="' . route('settings.dabit.voucher.destroy', $item->id) . '" delete_id="' . $item->id . '" title="Delete" class="btn btn-xs btn-default delete_row uniqueid' . $item->id . '"><i class="fa fa-times"></i></a>';
                    else
                        $delete_data = '';

                    if ($approve != 0 && $item->approve != 1)
                        $approve_data = '<a href="' . route('settings.dabit.voucher.approve', $item->id) . '" onclick="return confirm(`Are You Sure!`)" class="btn btn-xs btn-default"><i class="fa fa-check" aria-hidden="true"></i></a>';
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
        $result = $this->dabitVoucher::find($id);
        return $result;
    }

    // public function store($request)
    // {

      

    //     try {
    //         DB::beginTransaction();

    //         $dabitvoucherLastData = DabitVoucher::latest('id')->first();
    //         if ($dabitvoucherLastData) :
    //             $dabitvoucherData = $dabitvoucherLastData->id + 1;
    //         else :
    //             $dabitvoucherData = 1;
    //         endif;
    //         $invoice_no = 'DV' . str_pad($dabitvoucherData, 5, "0", STR_PAD_LEFT);

    //         $dabitvoucher = new DabitVoucher();
    //         $dabitvoucher->voucher_no = $invoice_no;
    //         // $dabitvoucher->branch_id = $request->branch_id ?? null;
    //         // $dabitvoucher->project_id = $request->project_id ?? null;
    //         $dabitvoucher->supplier_id = $request->supplier_id;
    //         $dabitvoucher->customer_id = $request->customer_id;
    //         $dabitvoucher->employee_id = $request->employee_id;
    //         $dabitvoucher->date = $request->date;
    //         $dabitvoucher->note = $request->note;
    //         $dabitvoucher->created_by = Auth::user()->id;
    //         $dabitvoucher->save();


    //         for ($i = 0; $i < count($request->account_id); $i++) {
    //             $dabitvoucherdetails = new DabitVoucherDetails();
    //             $dabitvoucherdetails->payment_invoice = $request->payment_invoice[$i] ?? null;
    //             // $dabitvoucherdetails->payment_invoice =  null;
    //             $dabitvoucherdetails->dabit_voucher_id = $dabitvoucher->id;

    //             if ($request->cost_center_type[$i] == "project") {
    //                 $dabitvoucherdetails->project_id = $request->project_id[$i];
    //             } elseif ($request->cost_center_type[$i] == "branch") {
    //                 $dabitvoucherdetails->branch_id = $request->branch_id[$i];
    //             }

    //             $dabitvoucherdetails->check_number = isset($request->voucher_number[$i]) ? $request->voucher_number[$i] : null;
    //             $dabitvoucherdetails->check_date = isset($request->voucher_date[$i]) ? $request->voucher_date[$i] : null;
    //             $dabitvoucherdetails->debit = $request->debit[$i];
    //             $dabitvoucherdetails->credit = $request->credit[$i];
    //             $dabitvoucherdetails->account_id = $request->account_id[$i];
    //             $dabitvoucherdetails->amount = $request->debit[$i] ?? $request->credit[$i];
    //             $dabitvoucherdetails->save();
    //         }


    //         DB::commit();
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         dd($th->getMessage(), $th->getFile(), $th->getLine());
    //         return $th->getMessage();
    //     }

    //     return $dabitvoucher;
    // }

        public function store($request)
    {

        try {
            DB::beginTransaction();

            // Guard 1: Dr = Cr
            $totalDr = array_sum(array_map('floatval', $request->debit ?? []));
            $totalCr = array_sum(array_map('floatval', $request->credit ?? []));
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new \InvalidArgumentException('Dr total (' . number_format($totalDr, 2) . ') and Cr total (' . number_format($totalCr, 2) . ') do not match.');
            }

            // Guard 2: Cash/Bank (debit-balance) অ্যাকাউন্ট যেন negative না হয়
            $creditPerAccount = [];
            foreach (($request->account_id ?? []) as $i => $accountId) {
                $credit = (float) ($request->credit[$i] ?? 0);
                if ($credit <= 0) {
                    continue;
                }
                $creditPerAccount[$accountId] = ($creditPerAccount[$accountId] ?? 0) + $credit;
            }
            foreach ($creditPerAccount as $accountId => $totalCredit) {
                $account = ChartOfAccount::find($accountId);
                if (! $account || $account->balance_type !== 'debit') {
                    continue;
                }
                $balance = (float) $account->opening_balance
                    + (float) AccountTransaction::where('account_id', $accountId)->sum('debit')
                    - (float) AccountTransaction::where('account_id', $accountId)->sum('credit');
                if ($balance - $totalCredit < -0.01) {
                    throw new \InvalidArgumentException('Insufficient balance in ' . $account->account_name . '. Current balance ' . number_format($balance, 2) . ', you are trying to pay ' . number_format($totalCredit, 2) . '.');
                }
            }

            // Guard 3: বিল ধরে Due (share + DV/JV, invoice+account ধরে) — শুধু PV বিলের ক্ষেত্রে
            $allocPerInvoiceAccount = [];
            foreach (($request->account_id ?? []) as $i => $accountId) {
                $invoiceNo = $request->payment_invoice[$i] ?? null;
                if (empty($invoiceNo)) {
                    continue;
                }
                $alloc = (float) ($request->debit[$i] ?? 0);
                if ($alloc <= 0) {
                    continue;
                }
                $key = $invoiceNo . '|' . $accountId;
                $allocPerInvoiceAccount[$key] = ($allocPerInvoiceAccount[$key] ?? 0) + $alloc;
            }
            foreach ($allocPerInvoiceAccount as $key => $totalAlloc) {
                [$invoiceNo, $accountId] = explode('|', $key);
                
                if (preg_match('/^(DV|CV|JV|CON)/', $invoiceNo)) {
                    continue;
                }
                if (! preg_match('/^PV[0-9]+$/', $invoiceNo)) {
                    throw new \InvalidArgumentException('Please enter a valid bill number (PV...): ' . $invoiceNo);
                }
                $bill = Purchases::where('invoice_no', $invoiceNo)->first();
                if (! $bill) {
                    throw new \InvalidArgumentException('Bill not found: ' . $invoiceNo);
                }
                $share = (float) AccountTransaction::where('invoice', $invoiceNo)
                    ->where('account_id', $accountId)
                    ->where('type', 'purchase')->sum('credit');
                $alreadyPaid = (float) AccountTransaction::where('payment_invoice', $invoiceNo)
                        ->where('account_id', $accountId)
                        ->whereIn('type', [5, 8])->sum('debit')
                    - (float) AccountTransaction::where('payment_invoice', $invoiceNo)
                        ->where('account_id', $accountId)
                        ->where('type', 8)->sum('credit');
                $due = $share - $alreadyPaid;
                if ($totalAlloc > $due + 0.01) {
                    throw new \InvalidArgumentException('Bill ' . $invoiceNo . ' has Due ' . number_format($due, 2) . ', but allocation requested is ' . number_format($totalAlloc, 2) . '.');
                }
            }

            $dabitvoucherLastData = DabitVoucher::lockForUpdate()->latest('id')->first();
            if ($dabitvoucherLastData) :
                $dabitvoucherData = $dabitvoucherLastData->id + 1;
            else :
                $dabitvoucherData = 1;
            endif;
            $invoice_no = 'DV' . str_pad($dabitvoucherData, 5, "0", STR_PAD_LEFT);

            

            $dabitvoucher = new DabitVoucher();


            $dabitvoucher->voucher_no = $invoice_no;
            $dabitvoucher->supplier_id = $request->supplier_id;
            $dabitvoucher->customer_id = $request->customer_id;
            $dabitvoucher->employee_id = $request->employee_id;
            $dabitvoucher->date = $request->date;
            $dabitvoucher->note = $request->note;
            $dabitvoucher->created_by = Auth::user()->id;
            $dabitvoucher->save();

            for ($i = 0; $i < count($request->account_id); $i++) {
                $dabitvoucherdetails = new DabitVoucherDetails();
                $dabitvoucherdetails->payment_invoice = $request->payment_invoice[$i] ?? null;
                $dabitvoucherdetails->dabit_voucher_id = $dabitvoucher->id;

                if ($request->cost_center_type[$i] == "project") {
                    $dabitvoucherdetails->project_id = $request->project_id[$i];
                } elseif ($request->cost_center_type[$i] == "branch") {
                    $dabitvoucherdetails->branch_id = $request->branch_id[$i];
                }

                $dabitvoucherdetails->check_number = isset($request->voucher_number[$i]) ? $request->voucher_number[$i] : null;
                $dabitvoucherdetails->check_date = isset($request->voucher_date[$i]) ? $request->voucher_date[$i] : null;
                $dabitvoucherdetails->debit = $request->debit[$i];
                $dabitvoucherdetails->credit = $request->credit[$i];
                $dabitvoucherdetails->account_id = $request->account_id[$i];
                $dabitvoucherdetails->amount = $request->debit[$i] ?? $request->credit[$i];
                $dabitvoucherdetails->save();
            }

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }

        return $dabitvoucher;
    }



    // public function update($request, $id)
    // {
    //     $dabitvoucher = DabitVoucher::find($id);
    //     $dabitvoucher->branch_id = $request->branch_id ?? 0;
    //     // $dabitvoucher->account_id = $request->credit_account_id;
    //     $dabitvoucher->project_id = $request->project_id;
    //     $dabitvoucher->date = $request->date;
    //     $dabitvoucher->note = $request->note;
    //     $dabitvoucher->updated_by = auth()->id();
    //     $dabitvoucher->save();

    //     $dabitvoucher->details()->delete();

    //     if (!empty($request->debit) || !empty($request->credit)) {
    //         for ($i = 0; $i < count($request->account_id); $i++) {
    //             $dabitvoucherdetails = new DabitVoucherDetails();
    //             $dabitvoucherdetails->payment_invoice = $request->payment_invoice[$i] ?? null;
    //             $dabitvoucherdetails->dabit_voucher_id = $dabitvoucher->id;

    //             if ($request->cost_center_type[$i] == "project") {
    //                 $dabitvoucherdetails->project_id = $request->project_id[$i];
    //             } elseif ($request->cost_center_type[$i] == "branch") {
    //                 $dabitvoucherdetails->branch_id = $request->branch_id[$i];
    //             }

    //             $dabitvoucherdetails->check_number = isset($request->voucher_number[$i]) ? $request->voucher_number[$i] : null;
    //             $dabitvoucherdetails->check_date = isset($request->voucher_date[$i]) ? $request->voucher_date[$i] : null;


    //             $dabitvoucherdetails->account_id = $request->account_id[$i];
    //             $dabitvoucherdetails->debit = $request->debit[$i];
    //             $dabitvoucherdetails->credit = $request->credit[$i];
    //             $dabitvoucherdetails->amount = $request->debit[$i] ?? $request->credit[$i];
    //             $dabitvoucherdetails->save();
    //         }
    //     }

    //     return $dabitvoucher;
    // }

    // public function update($request, $id)
    // {
    //     return DB::transaction(function () use ($request, $id) {
    //         $dabitvoucher = DabitVoucher::find($id);

    //         if ((int) $dabitvoucher->approve === 1) {
    //             throw new \InvalidArgumentException('This voucher is already approved — it cannot be edited.');
    //         }
    //         $dabitvoucher->branch_id = $request->branch_id ?? 0;
    //         $dabitvoucher->project_id = $request->project_id;
    //         $dabitvoucher->date = $request->date;
    //         $dabitvoucher->note = $request->note;
    //         $dabitvoucher->updated_by = Auth::user()->id;
    //         $dabitvoucher->save();

    //         $dabitvoucher->details()->delete();

    //         if (!empty($request->debit) || !empty($request->credit)) {
    //             for ($i = 0; $i < count($request->account_id); $i++) {
    //                 $dabitvoucherdetails = new DabitVoucherDetails();
    //                 $dabitvoucherdetails->payment_invoice = $request->payment_invoice[$i] ?? null;
    //                 $dabitvoucherdetails->dabit_voucher_id = $dabitvoucher->id;

    //                 $costCenterType = $request->cost_center_type[$i] ?? null;
    //                 if ($costCenterType == "project") {
    //                     $dabitvoucherdetails->project_id = $request->project_id[$i] ?? null;
    //                 } elseif ($costCenterType == "branch") {
    //                     $dabitvoucherdetails->branch_id = $request->branch_id[$i] ?? null;
    //                 }

    //                 $dabitvoucherdetails->check_number = $request->voucher_number[$i] ?? null;
    //                 $dabitvoucherdetails->check_date = $request->voucher_date[$i] ?? null;

    //                 $dabitvoucherdetails->account_id = $request->account_id[$i];

    //                 $debitVal = $request->debit[$i] ?? null;
    //                 $creditVal = $request->credit[$i] ?? null;

    //                 $dabitvoucherdetails->debit = !empty($debitVal) ? $debitVal : 0;
    //                 $dabitvoucherdetails->credit = !empty($creditVal) ? $creditVal : 0;
    //                 $dabitvoucherdetails->amount = !empty($debitVal) ? $debitVal : $creditVal;

    //                 $dabitvoucherdetails->save();
    //             }
    //         }

    //         return $dabitvoucher;
    //     });
    // }

        public function update($request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $dabitvoucher = DabitVoucher::find($id);

            if ((int) $dabitvoucher->approve === 1) {
                throw new \InvalidArgumentException('This voucher is already approved — it cannot be edited.');
            }

            // Guard 1: Dr = Cr
            $totalDr = array_sum(array_map('floatval', $request->debit ?? []));
            $totalCr = array_sum(array_map('floatval', $request->credit ?? []));
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new \InvalidArgumentException('Dr total (' . number_format($totalDr, 2) . ') and Cr total (' . number_format($totalCr, 2) . ') do not match.');
            }

            // Guard 2: Cash/Bank (debit-balance) account jeno negative na hoy
            $creditPerAccount = [];
            foreach (($request->account_id ?? []) as $i => $accountId) {
                $credit = (float) ($request->credit[$i] ?? 0);
                if ($credit <= 0) {
                    continue;
                }
                $creditPerAccount[$accountId] = ($creditPerAccount[$accountId] ?? 0) + $credit;
            }
            foreach ($creditPerAccount as $accountId => $totalCredit) {
                $account = ChartOfAccount::find($accountId);
                if (! $account || $account->balance_type !== 'debit') {
                    continue;
                }
                $balance = (float) $account->opening_balance
                    + (float) AccountTransaction::where('account_id', $accountId)->sum('debit')
                    - (float) AccountTransaction::where('account_id', $accountId)->sum('credit');
                if ($balance - $totalCredit < -0.01) {
                    throw new \InvalidArgumentException('Insufficient balance in ' . $account->account_name . '. Current balance ' . number_format($balance, 2) . ', you are trying to pay ' . number_format($totalCredit, 2) . '.');
                }
            }

            // Guard 3: per-bill Due (same as store())
            $allocPerInvoiceAccount = [];
            foreach (($request->account_id ?? []) as $i => $accountId) {
                $invoiceNo = $request->payment_invoice[$i] ?? null;
                if (empty($invoiceNo)) {
                    continue;
                }
                $alloc = (float) ($request->debit[$i] ?? 0);
                if ($alloc <= 0) {
                    continue;
                }
                $key = $invoiceNo . '|' . $accountId;
                $allocPerInvoiceAccount[$key] = ($allocPerInvoiceAccount[$key] ?? 0) + $alloc;
            }
            foreach ($allocPerInvoiceAccount as $key => $totalAlloc) {
                [$invoiceNo, $accountId] = explode('|', $key);
                if (preg_match('/^(DV|CV|JV|CON)/', $invoiceNo)) {
                    continue;
                }
                if (! preg_match('/^PV[0-9]+$/', $invoiceNo)) {
                    throw new \InvalidArgumentException('Please enter a valid bill number (PV...): ' . $invoiceNo);
                }
                $bill = Purchases::where('invoice_no', $invoiceNo)->first();
                if (! $bill) {
                    throw new \InvalidArgumentException('Bill not found: ' . $invoiceNo);
                }
                $share = (float) AccountTransaction::where('invoice', $invoiceNo)
                    ->where('account_id', $accountId)
                    ->where('type', 'purchase')->sum('credit');
                $alreadyPaid = (float) AccountTransaction::where('payment_invoice', $invoiceNo)
                        ->where('account_id', $accountId)
                        ->whereIn('type', [5, 8])->sum('debit')
                    - (float) AccountTransaction::where('payment_invoice', $invoiceNo)
                        ->where('account_id', $accountId)
                        ->where('type', 8)->sum('credit');
                $due = $share - $alreadyPaid;
                if ($totalAlloc > $due + 0.01) {
                    throw new \InvalidArgumentException('Bill ' . $invoiceNo . ' has Due ' . number_format($due, 2) . ', but allocation requested is ' . number_format($totalAlloc, 2) . '.');
                }
            }

            $dabitvoucher->branch_id = $request->branch_id ?? 0;
            $dabitvoucher->project_id = $request->project_id;
            $dabitvoucher->date = $request->date;
            $dabitvoucher->note = $request->note;
            $dabitvoucher->updated_by = Auth::user()->id;
            $dabitvoucher->save();

            $dabitvoucher->details()->delete();

            if (!empty($request->debit) || !empty($request->credit)) {
                for ($i = 0; $i < count($request->account_id); $i++) {
                    $dabitvoucherdetails = new DabitVoucherDetails();
                    $dabitvoucherdetails->payment_invoice = $request->payment_invoice[$i] ?? null;
                    $dabitvoucherdetails->dabit_voucher_id = $dabitvoucher->id;

                    $costCenterType = $request->cost_center_type[$i] ?? null;
                    if ($costCenterType == "project") {
                        $dabitvoucherdetails->project_id = $request->project_id[$i] ?? null;
                    } elseif ($costCenterType == "branch") {
                        $dabitvoucherdetails->branch_id = $request->branch_id[$i] ?? null;
                    }

                    $dabitvoucherdetails->check_number = $request->voucher_number[$i] ?? null;
                    $dabitvoucherdetails->check_date = $request->voucher_date[$i] ?? null;

                    $dabitvoucherdetails->account_id = $request->account_id[$i];

                    $debitVal = $request->debit[$i] ?? null;
                    $creditVal = $request->credit[$i] ?? null;

                    $dabitvoucherdetails->debit = !empty($debitVal) ? $debitVal : 0;
                    $dabitvoucherdetails->credit = !empty($creditVal) ? $creditVal : 0;
                    $dabitvoucherdetails->amount = !empty($debitVal) ? $debitVal : $creditVal;

                    $dabitvoucherdetails->save();
                }
            }

            return $dabitvoucher;
        });
    }

    public function statusUpdate($id, $status)
    {
        $opening = $this->dabitVoucher::find($id);
        $opening->status = $status;
        $opening->save();
        return $opening;
    }

    public function destroy($id)
    {
        $opening = $this->dabitVoucher::find($id);
        if ($opening && (int) $opening->approve === 1) {
            throw new \InvalidArgumentException('This voucher is already approved — it cannot be deleted.');
        }
        DabitVoucherDetails::where('dabit_voucher_id', $id)->delete();
        AccountTransaction::where('type', 5)->where('table_id', $id)->delete();
        $opening->delete();
        return true;
    }

    /**
     * Approve debit voucher to store account information
     * @param int $id
     */

    // public function approve($id)
    // {

    //     try {
            
    //         DB::beginTransaction();
    //         $debitVoucher = DabitVoucher::findOrFail($id);
            
           
    //         $debitVoucherDetails = DabitVoucherDetails::where('dabit_voucher_id', $id)->get();

    //         foreach ($debitVoucherDetails as  $debitVoucherDetail) {
    //             $transaction['branch_id'] = $debitVoucherDetail->branch_id;
    //             $transaction['payment_invoice'] = $debitVoucherDetail->payment_invoice ?? null;
    //             $transaction['invoice'] = $debitVoucher->voucher_no;
    //             $transaction['table_id'] = $debitVoucher->id;
    //             $transaction['account_id'] = $debitVoucherDetail->account_id;
    //             $transaction['type'] = 5;
    //             $transaction['credit'] = $debitVoucherDetail->credit;
    //             $transaction['debit'] = $debitVoucherDetail->debit;
    //             $transaction['remark'] = $debitVoucher->note;
    //             $transaction['created_by'] = Auth::id();
    //             $transaction['supplier_id'] = $debitVoucher->supplier_id;
    //             $transaction['customer_id'] = $debitVoucher->customer_id;
    //             $transaction['employee_id'] = $debitVoucher->employee_id;
    //             $transaction['project_id'] = $debitVoucherDetail->project_id;
    //             $transaction['voucher_date'] = $debitVoucher->date;
    //             $transaction['created_at'] = $debitVoucher->date;
    //             AccountTransaction::create($transaction);

    //             // $transactionPay['payment_invoice'] = $debitVoucherDetail->payment_invoice;
    //             // $transactionPay['invoice'] = $debitVoucher->voucher_no;
    //             // $transactionPay['table_id'] = $debitVoucher->id;
    //             // $transactionPay['account_id'] = $debitVoucherDetail->account_id; // ->purchase
    //             // $transactionPay['type'] = 5;
    //             // $transactionPay['debit'] =   $debitVoucherDetail->amount;
    //             // $transactionPay['remark'] = $debitVoucher->note;
    //             // $transactionPay['created_by'] = Auth::id();
    //             // $transactionPay['supplier_id'] = $debitVoucher->supplier_id;
    //             // $transactionPay['customer_id'] = $debitVoucher->customer_id;
    //             // $transactionPay['employee_id'] = $debitVoucher->employee_id;
    //             // $transactionPay['project_id'] = $debitVoucher->project_id;
    //             // $transactionPay['created_at'] = $debitVoucher->date;
    //             // AccountTransaction::create($transactionPay);
    //         }

    //         $debitVoucher->approve = 1;
    //         $debitVoucher->approved_by = Auth::user()->id;
    //         $debitVoucher->save();
    //         DB::commit();
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         dd($th->getMessage());
    //         return $th->getMessage();
    //     }

    //     return true;
    // }


    public function approve($id)
    {

        try {
            DB::beginTransaction();
            $debitVoucher = DabitVoucher::findOrFail($id);

        
            if ($debitVoucher->approve == 1) {
                throw new \InvalidArgumentException('Voucher has already been approved. Approving it again will result in duplicate posting.');
            }

            $debitVoucherDetails = DabitVoucherDetails::where('dabit_voucher_id', $id)->get();

            foreach ($debitVoucherDetails as $debitVoucherDetail) {
                $transaction['branch_id'] = $debitVoucherDetail->branch_id;
                $transaction['payment_invoice'] = $debitVoucherDetail->payment_invoice ?? null;
                $transaction['invoice'] = $debitVoucher->voucher_no;
                $transaction['table_id'] = $debitVoucher->id;
                $transaction['account_id'] = $debitVoucherDetail->account_id;
                $transaction['type'] = 5;
                $transaction['credit'] = $debitVoucherDetail->credit;
                $transaction['debit'] = $debitVoucherDetail->debit;
                $transaction['remark'] = $debitVoucher->note;
                $transaction['created_by'] = Auth::id();
                $transaction['supplier_id'] = $debitVoucher->supplier_id;
                $transaction['customer_id'] = $debitVoucher->customer_id;
                $transaction['employee_id'] = $debitVoucher->employee_id;
                $transaction['project_id'] = $debitVoucherDetail->project_id;
                $transaction['voucher_date'] = $debitVoucher->date;
                $transaction['created_at'] = $debitVoucher->date;
                AccountTransaction::create($transaction);
            }

            
            $paidInvoices = [];
            foreach ($debitVoucherDetails as $detail) {
                $invoiceNo = $detail->payment_invoice ?? null;
                if (empty($invoiceNo) || (float) ($detail->debit ?? 0) <= 0) {
                    continue;
                }
                $paidInvoices[$invoiceNo] = true;
            }
            foreach (array_keys($paidInvoices) as $invoiceNo) {
                $bill = Purchases::where('invoice_no', $invoiceNo)->first();
                if (! $bill) {
                    continue;
                }
                $totalPaid = (float) AccountTransaction::where('payment_invoice', $invoiceNo)
                        ->whereIn('type', [5, 8])->sum('debit')
                    - (float) AccountTransaction::where('payment_invoice', $invoiceNo)
                        ->where('type', 8)->sum('credit');

                $bill->paid_amount = $totalPaid;
                
                $bill->due_amount = (float) $bill->grand_total - (float) $bill->discount - $totalPaid;
                $bill->payment_type = ($bill->due_amount <= 0.01) ? 'Paid' : 'Partial';
                $bill->save();
            }

            $debitVoucher->approve = 1;
            $debitVoucher->approved_by = Auth::user()->id;
            $debitVoucher->save();
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }

        return true;
    }


}
