<?php

namespace App\Repositories\Settings;

use App\Helpers\Helper;
use App\Models\AccountTransaction;
use App\Models\ChartOfAccount;
use App\Models\ContraVoucher;
use App\Models\ContraVoucherDetails;
use App\Models\DabitVoucher;
use App\Models\DabitVoucherDetails;
use Illuminate\Support\Facades\Auth;
use App\Models\Opening;
use Illuminate\Support\Facades\DB;

class ContraVoucherRepositories
{
    /**
     * @var user_id
     */
    private $user_id;
    /**
     * @var contraVoucher
     */
    private $contraVoucher;
    /**
     * CourseRepository constructor.
     * @param opening $opening
     */
    public function __construct(ContraVoucher $ContraVoucher)
    {
        $this->contraVoucher = $ContraVoucher;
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
        return  $this->contraVoucher::get();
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

        $edit = Helper::roleAccess('settings.contra.voucher.edit') ? 1 : 0;
        $delete = Helper::roleAccess('settings.contra.voucher.destroy') ? 1 : 0;
        $view = Helper::roleAccess('settings.contra.voucher.show') ? 1 : 0;
        $ced = $edit + $delete + $view;
        $totalData = $this->contraVoucher::count();
        // dd($totalData);
        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = "desc";
        $auth = Auth::user();

        if (empty($request->input('search.value'))) {
            $contravoucher = $this->contraVoucher::offset($start);
            // if ($auth->branch_id !== null) {
            //     $contravoucher = $contravoucher->where('branch_id', $auth->branch_id);
            // }
            $contravoucher = $contravoucher->limit($limit)
                ->orderBy($order, $dir)
                ->get();
            $totalFiltered = $this->contraVoucher::count();
        } else {
            $search = $request->input('search.value');
            $contravoucher = $this->contraVoucher;

            $contravoucher = $contravoucher->where('voucher_no', 'like', "%{$search}%")->orWhere('date', 'like', "%{$search}%")->offset($start)
                ->limit($limit)
                ->orderBy($order, $dir)
                ->get();
            $totalFiltered = $this->contraVoucher::count();
        }

        $data = array();
        if ($contravoucher) {
            foreach ($contravoucher as $key => $item) {
                $nestedData['id'] = $key + 1;
                $nestedData['voucher_no'] = $item->voucher_no;
                // $nestedData['account_id'] = $item->account->account_name ?? "N/A";
                $nestedData['date'] = $item->date;
                $nestedData['cheque_no'] = $item->check_number ?? '';
                $nestedData['cheque_date'] = $item->check_date ?? $item->date;

                $nestedData['note'] = $item->note;

                if ($ced != 0) :
                    if ($edit != 0)
                        $edit_data = '<a href="' . route('settings.contra.voucher.edit', $item->id) . '" class="btn btn-xs btn-default"><i class="fa fa-edit" aria-hidden="true"></i></a>';
                    else
                        $edit_data = '';
                    if ($view != 0)
                        $view_data = '<a href="' . route('settings.contra.voucher.show', $item->id) . '" class="btn btn-xs btn-default"><i class="fa fa-eye" aria-hidden="true"></i></a>';
                    else
                        $view_data = '';
                    if ($delete != 0)
                        $delete_data = '<a delete_route="' . route('settings.contra.voucher.destroy', $item->id) . '" delete_id="' . $item->id . '" title="Delete" class="btn btn-xs btn-default delete_row uniqueid' . $item->id . '"><i class="fa fa-times"></i></a>';
                    else
                        $delete_data = '';
                    $nestedData['action'] = $edit_data . ' ' . $view_data . ' ' . $delete_data;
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
        $result = $this->contraVoucher::find($id);
        return $result;
    }

    // public function store($request)
    // {
    //     DB::beginTransaction();
    //     try {
    //         $contravoucher = new ContraVoucher();
    //         $contravoucher->voucher_no = $request->invoice_no;
    //         $contravoucher->date = $request->date;
    //         $contravoucher->note = $request->note;
    //         $contravoucher->created_by = Auth::user()->id;
    //         $contravoucher->save();


    //         for ($i = 0; $i < count($request->account_id); $i++) {
    //             $contravoucherdetails = new ContraVoucherDetails();
    //             $contravoucherdetails->contra_voucher_id = $contravoucher->id;
    //             $contravoucherdetails->account_id = $request->account_id[$i];
    //             $contravoucherdetails->to_account_id = $request->to_account_id[$i];
    //             $contravoucherdetails->amount = $request->amount[$i];
    //             $contravoucherdetails->save();

    //             $lastaccount = getFirstAccount($request->account_id[$i]);

    //             $transaction['invoice'] = $contravoucher->voucher_no;
    //             $transaction['table_id'] = $contravoucherdetails->id;
    //             $transaction['account_id'] = $request->account_id[$i]; // from account
    //             $transaction['type'] = 7;
    //             $transaction["credit"] = $request->amount[$i];
    //             $transaction['remark'] = $request->note;
    //             $transaction['created_by'] = Auth::id();
    //             $transaction['created_at'] = $request->date;
    //             // $transaction['supplier_id'] = $request->supplier_id;
    //             AccountTransaction::create($transaction);

    //             $transactionPay['invoice'] = $contravoucher->voucher_no;
    //             $transactionPay['table_id'] = $contravoucherdetails->id;
    //             $transactionPay['account_id'] = $request->to_account_id[$i]; // to account
    //             $transactionPay['type'] = 7;
    //             $transactionPay["debit"] =   $request->amount[$i];
    //             $transactionPay['remark'] = $request->note;
    //             $transactionPay['created_by'] = Auth::id();
    //             $transactionPay['created_at'] = $request->date;
    //             // $transactionPay['supplier_id'] = $request->supplier_id;
    //             // dd($transactionPay);
    //             AccountTransaction::create($transactionPay);
    //         }
    //         DB::commit();
    //         return $contravoucher;
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         dd($th->getMessage());
    //         session()->flash('error', $th->getMessage());
    //         return redirect()->route('settings.contra.voucher.index');
    //     }
    // }

        public function store($request)
        {
            DB::beginTransaction();
            try {
                // Numbering with lock — duplicate CON number হবে না।
                $last = ContraVoucher::lockForUpdate()->orderBy('id', 'desc')->first();
                $nextId = $last ? ((int) $last->id + 1) : 1;

                $contravoucher = new ContraVoucher();
                $contravoucher->voucher_no = 'CON' . str_pad($nextId, 5, '0', STR_PAD_LEFT);
                $contravoucher->date = $request->date;
                $contravoucher->check_number = $request->check_number ?? null;
                $contravoucher->check_date = $request->check_date ?? null;
                $contravoucher->note = $request->note;
                $contravoucher->created_by = Auth::user()->id;
                $contravoucher->save();


                for ($i = 0; $i < count($request->account_id); $i++) {
                    $fromId = (int) $request->account_id[$i];
                    $toId = (int) $request->to_account_id[$i];
                    $amount = (float) $request->amount[$i];
                    // Per-line branch (table-এর Branch column থেকে আসে; না দিলে 0 = Unassigned)।
                    $lineBranchId = (int) ($request->branch_id[$i] ?? 0);

                    // Guard 1: From আর To একই account হতে পারবে না।
                    if ($fromId === $toId) {
                        throw new \InvalidArgumentException('From and To account cannot be the same.');
                    }

                    // Guard 2: amount 0 বা negative হতে পারবে না।
                    if ($amount <= 0) {
                        throw new \InvalidArgumentException('Amount must be greater than zero.');
                    }

                    // Guard 3: From account-এর balance check (overdraft হবে না)।
                    $fromAccount = ChartOfAccount::find($fromId);
                    if ($fromAccount && in_array((int) $fromAccount->parent_id, [6, 396], true)) {
                        $balance = (float) ($fromAccount->opening_balance ?? 0);
                        if (($fromAccount->balance_type ?? 'debit') === 'credit') {
                            $balance = -$balance;
                        }
                        $sums = AccountTransaction::where('account_id', $fromAccount->id)
                            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
                            ->first();
                        $balance += (float) ($sums->total_debit ?? 0) - (float) ($sums->total_credit ?? 0);
                        if ($amount > $balance + 0.01) {
                            throw new \InvalidArgumentException('Insufficient balance in ' . $fromAccount->account_name . '. Available: ' . number_format($balance, 2) . ', requested: ' . number_format($amount, 2) . '.');
                        }
                    }

                    $contravoucherdetails = new ContraVoucherDetails();
                    $contravoucherdetails->contra_voucher_id = $contravoucher->id;
                    $contravoucherdetails->account_id = $fromId;
                    $contravoucherdetails->to_account_id = $toId;
                    $contravoucherdetails->branch_id = $lineBranchId;
                    $contravoucherdetails->amount = $amount;
                    $contravoucherdetails->save();

                    $transaction['invoice'] = $contravoucher->voucher_no;
                    $transaction['table_id'] = $contravoucherdetails->id;
                    $transaction['account_id'] = $fromId; // from account
                    $transaction['type'] = 7;
                    $transaction['voucher_date'] = $request->date;
                    $transaction['branch_id'] = $lineBranchId;
                    $transaction["credit"] = $amount;
                    $transaction['remark'] = $request->note;
                    $transaction['created_by'] = Auth::user()->id;
                    $transaction['created_at'] = $request->date;
                    AccountTransaction::create($transaction);

                    $transactionPay['invoice'] = $contravoucher->voucher_no;
                    $transactionPay['table_id'] = $contravoucherdetails->id;
                    $transactionPay['account_id'] = $toId; // to account
                    $transactionPay['type'] = 7;
                    $transactionPay['voucher_date'] = $request->date;
                    $transactionPay['branch_id'] = $lineBranchId;
                    $transactionPay["debit"] = $amount;
                    $transactionPay['remark'] = $request->note;
                    $transactionPay['created_by'] = Auth::user()->id;
                    $transactionPay['created_at'] = $request->date;
                    AccountTransaction::create($transactionPay);
                }
                DB::commit();
                return $contravoucher;
            } catch (\Throwable $th) {
                DB::rollBack();
                throw $th;
            }
        }
    // public function update($request, $id)
    // {
    //     DB::beginTransaction();
    //     try {
    //         $contravoucher = ContraVoucher::find($id);
    //         $contravoucher->date = $request->date;
    //         $contravoucher->note = $request->note;
    //         $contravoucher->save();


    //         for ($i = 0; $i < count($request->account_id); $i++) {
    //             $contravoucherdetails = new ContraVoucherDetails();
    //             $contravoucherdetails->contra_voucher_id = $contravoucher->id;
    //             $contravoucherdetails->account_id = $request->account_id[$i];
    //             $contravoucherdetails->to_account_id = $request->to_account_id[$i];
    //             $contravoucherdetails->amount = $request->amount[$i];
    //             $contravoucherdetails->save();

    //             $transaction['invoice'] = $contravoucher->voucher_no;
    //             $transaction['table_id'] = $contravoucherdetails->id;
    //             $transaction['account_id'] = $request->account_id[$i]; // from account
    //             $transaction['type'] = 7;
    //             $transaction['branch_id'] = $request->branch_id ?? 0;
    //             $transaction['credit'] = $request->amount[$i];
    //             $transaction['remark'] = $request->note;
    //             $transaction['created_by'] = Auth::id();
    //             $transaction['created_at'] = $request->date;
    //             AccountTransaction::create($transaction);

    //             $transactionPay['invoice'] = $contravoucher->voucher_no;
    //             $transactionPay['table_id'] = $contravoucherdetails->id;
    //             $transactionPay['account_id'] = $request->to_account_id[$i]; // to account
    //             $transactionPay['type'] = 7;
    //             $transactionPay['branch_id'] = $request->branch_id ?? 0;
    //             $transactionPay['debit'] =   $request->amount[$i];
    //             $transactionPay['remark'] = $request->note;
    //             $transactionPay['created_by'] = Auth::id();
    //             $transactionPay['created_at'] = $request->date;
    //             AccountTransaction::create($transactionPay);
    //         }
    //         DB::commit();
    //         return $contravoucher;
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         dd($th->getMessage(), $th->getLine(), $th->getFile());
    //         return 0;
    //     }
    // }

        public function update($request, $id)
        {
            DB::beginTransaction();
            try {
                $contravoucher = ContraVoucher::find($id);
                $contravoucher->date = $request->date;
                $contravoucher->note = $request->note;
                $contravoucher->check_number = $request->check_number ?? null;
                $contravoucher->check_date = $request->check_date ?? null;
                $contravoucher->save();

              
                $oldDetailIds = ContraVoucherDetails::where('contra_voucher_id', $contravoucher->id)->pluck('id');
                AccountTransaction::where('type', 7)->whereIn('table_id', $oldDetailIds)->delete();
                ContraVoucherDetails::where('contra_voucher_id', $contravoucher->id)->delete();

                for ($i = 0; $i < count($request->account_id); $i++) {
                    $fromId = (int) $request->account_id[$i];
                    $toId = (int) $request->to_account_id[$i];
                    $amount = (float) $request->amount[$i];
                   
                    $lineBranchId = (int) ($request->branch_id[$i] ?? 0);

                    
                    if ($fromId === $toId) {
                        throw new \InvalidArgumentException('From and To account cannot be the same.');
                    }

                   
                    if ($amount <= 0) {
                        throw new \InvalidArgumentException('Amount must be greater than zero.');
                    }

                   
                    $fromAccount = ChartOfAccount::find($fromId);
                    if ($fromAccount && in_array((int) $fromAccount->parent_id, [6, 396], true)) {
                        $balance = (float) ($fromAccount->opening_balance ?? 0);
                        if (($fromAccount->balance_type ?? 'debit') === 'credit') {
                            $balance = -$balance;
                        }
                        $sums = AccountTransaction::where('account_id', $fromAccount->id)
                            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
                            ->first();
                        $balance += (float) ($sums->total_debit ?? 0) - (float) ($sums->total_credit ?? 0);
                        if ($amount > $balance + 0.01) {
                            throw new \InvalidArgumentException('Insufficient balance in ' . $fromAccount->account_name . '. Available: ' . number_format($balance, 2) . ', requested: ' . number_format($amount, 2) . '.');
                        }
                    }

                    $contravoucherdetails = new ContraVoucherDetails();
                    $contravoucherdetails->contra_voucher_id = $contravoucher->id;
                    $contravoucherdetails->account_id = $fromId;
                    $contravoucherdetails->to_account_id = $toId;
                    $contravoucherdetails->branch_id = $lineBranchId;
                    $contravoucherdetails->amount = $amount;
                    $contravoucherdetails->save();

                    $transaction['invoice'] = $contravoucher->voucher_no;
                    $transaction['table_id'] = $contravoucherdetails->id;
                    $transaction['account_id'] = $fromId; // from account
                    $transaction['type'] = 7;
                    $transaction['voucher_date'] = $request->date;
                    $transaction['branch_id'] = $lineBranchId;
                    $transaction["credit"] = $amount;
                    $transaction['remark'] = $request->note;
                    $transaction['created_by'] = Auth::user()->id;
                    $transaction['created_at'] = $request->date;
                    AccountTransaction::create($transaction);

                    $transactionPay['invoice'] = $contravoucher->voucher_no;
                    $transactionPay['table_id'] = $contravoucherdetails->id;
                    $transactionPay['account_id'] = $toId; // to account
                    $transactionPay['type'] = 7;
                    $transactionPay['voucher_date'] = $request->date;
                    $transactionPay['branch_id'] = $lineBranchId;
                    $transactionPay["debit"] = $amount;
                    $transactionPay['remark'] = $request->note;
                    $transactionPay['created_by'] = Auth::user()->id;
                    $transactionPay['created_at'] = $request->date;
                    AccountTransaction::create($transactionPay);
                }
                DB::commit();
                return $contravoucher;
            } catch (\Throwable $th) {
                DB::rollBack();
                throw $th;
            }
        }

        
    public function statusUpdate($id, $status)
    {
        $opening = $this->contraVoucher::find($id);
        $opening->status = $status;
        $opening->save();
        return $opening;
    }

    public function destroy($id)
    {
        $opening = $this->contraVoucher::find($id);
        AccountTransaction::where('type', 7)->whereIn('table_id', $opening->details->pluck("id"))->delete();
        ContraVoucherDetails::where('contra_voucher_id', $id)->delete();
        $opening->delete();
        return true;
    }
}
