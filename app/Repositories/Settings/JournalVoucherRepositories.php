<?php

namespace App\Repositories\Settings;

use App\Helpers\Helper;
use App\Models\AccountTransaction;
use App\Models\ChartOfAccount;
use App\Models\JournlVoucher;
use App\Models\JournalVoucherDetails;
use App\Models\DabitVoucher;
use App\Models\DabitVoucherDetails;
use App\Models\JournalVoucher;
use Illuminate\Support\Facades\Auth;
use App\Models\Opening;
use App\Models\Purchases;
use Illuminate\Support\Facades\DB;

class JournalVoucherRepositories
{
    /**
     * @var user_id
     */
    private $user_id;
    /**
     * @var journalVoucher
     */
    private $journalVoucher;
    /**
     * CourseRepository constructor.
     * @param opening $opening
     */
    public function __construct(JournalVoucher $JournalVoucher)
    {
        $this->journalVoucher = $JournalVoucher;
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
        return  $this->journalVoucher::get();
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

        $edit = Helper::roleAccess('settings.journal.voucher.edit') ? 1 : 0;
        $delete = Helper::roleAccess('settings.journal.voucher.destroy') ? 1 : 0;
        $view = Helper::roleAccess('settings.journal.voucher.show') ? 1 : 0;
        $ced = $edit + $delete + $view;
        $totalData = $this->journalVoucher::count();
        // dd($totalData);
        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = "desc";

        $auth = Auth::user();
        if (empty($request->input('search.value'))) {
            $journalvoucher = $this->journalVoucher::offset($start);
            // if ($auth->branch_id !== null) {
            //     $journalvoucher = $journalvoucher->where('branch_id', $auth->branch_id);
            // }
            $journalvoucher = $journalvoucher->limit($limit)
                ->orderBy($order, $dir)
                ->get();
            $totalFiltered = $this->journalVoucher::count();
        } else {
            $search = $request->input('search.value');
            $journalvoucher = $this->journalVoucher->where('voucher_no', 'like', "%{$search}%")->orWhere('date', 'like', "%{$search}%");

            $journalvoucher = $journalvoucher->offset($start)
                ->limit($limit)
                ->orderBy($order, $dir)
                ->get();
            $totalFiltered = $this->journalVoucher::count();
        }

        $data = array();
        if ($journalvoucher) {
            foreach ($journalvoucher as $key => $item) {
                $nestedData['id'] = $key + 1;
                $nestedData['voucher_no'] = $item->voucher_no;
                $nestedData['amount'] = $item->details->sum("debit") ?? "N/A";
                $branchNames = $item->details->pluck('branch.name')->filter()->unique()->implode(', ');
                $projectNames = $item->details->pluck('project.name')->filter()->unique()->implode(', ');
                $nestedData['branch'] = $branchNames ?: ($projectNames ?: "-");

                $nestedData['updated_by'] = $item->updatedBy->name ?? "N/A";
                $nestedData['date'] = $item->date ?? "N/A";
                $nestedData['note'] = $item->note ?? "N/A";

                if ($ced != 0) :
                    if ($edit != 0)
                        $edit_data = '<a href="' . route('settings.journal.voucher.edit', $item->id) . '" class="btn btn-xs btn-default"><i class="fa fa-edit" aria-hidden="true"></i></a>';
                    else
                        $edit_data = '';
                    if ($view != 0)
                        $view_data = '<a href="' . route('settings.journal.voucher.show', $item->id) . '" class="btn btn-xs btn-default"><i class="fa fa-eye" aria-hidden="true"></i></a>';
                    else
                        $view_data = '';
                    if ($delete != 0)
                        $delete_data = '<a delete_route="' . route('settings.journal.voucher.destroy', $item->id) . '" delete_id="' . $item->id . '" title="Delete" class="btn btn-xs btn-default delete_row uniqueid' . $item->id . '"><i class="fa fa-times"></i></a>';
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
        $result = $this->journalVoucher::find($id);
        return $result;
    }

    // public function store($request)
    // {
        
    //     try {
    //         DB::beginTransaction();
    //         $creditvoucherLastData = JournalVoucher::latest('id')->first();
    //         if ($creditvoucherLastData) :
    //             $creditvoucherData = $creditvoucherLastData->id + 1;
    //         else :
    //             $creditvoucherData = 1;
    //         endif;
    //         $invoice_no = 'JV' . str_pad($creditvoucherData, 5, "0", STR_PAD_LEFT);

    //         $journalVoucher = new JournalVoucher();
    //         // $journalVoucher->branch_id = $request->branch_id ?? 0;
    //         $journalVoucher->voucher_no = $invoice_no;
    //         // $journalVoucher->project_id = $request->project_id;
    //         $journalVoucher->supplier_id = $request->supplier_id;
    //         $journalVoucher->customer_id = $request->customer_id;
    //         $journalVoucher->employee_id = $request->employee_id;
    //         $journalVoucher->date = $request->date;
    //         $journalVoucher->note = $request->note;
    //         $journalVoucher->created_by = Auth::user()->id;
    //         $journalVoucher->save();

    //         $accountIds = $request->account_id;
    //         $debits = $request->debit;
    //         $credits = $request->credit;
    //         $paymentInvoices = $request->payment_invoice ?? [];

    //         foreach ($accountIds as $i => $accountId) {
    //             $journalVoucherDetails = new JournalVoucherDetails();
    //             $journalVoucherDetails->payment_invoice = $paymentInvoices[$i] ?? null;
    //             $journalVoucherDetails->journal_voucher_id = $journalVoucher->id;
    //             $journalVoucherDetails->account_id = $accountId;

    //             if ($request->cost_center_type[$i] == "project") {
    //                 $journalVoucherDetails->project_id = $request->project_id[$i];
    //             } elseif ($request->cost_center_type[$i] == "branch") {
    //                 $journalVoucherDetails->branch_id = $request->branch_id[$i];
    //             }

    //             $journalVoucherDetails->amount = $debits[$i] ?? $credits[$i];
    //             $journalVoucherDetails->debit = $debits[$i];
    //             $journalVoucherDetails->credit = $credits[$i];
    //             $journalVoucherDetails->save();

    //             $transaction = [
    //                 'payment_invoice' => $journalVoucherDetails->payment_invoice ?? null,
    //                 'branch_id' => 0,
    //                 'invoice' => $journalVoucher->voucher_no,
    //                 'table_id' => $journalVoucherDetails->id,
    //                 'account_id' => $accountId,
    //                 'type' => 8,
    //                 'credit' => $credits[$i],
    //                 'debit' => $debits[$i],
    //                 'remark' => $request->note,
    //                 'created_by' => Auth::id(),
    //                 'project_id' => 0,
    //                 'voucher_date' => $request->date,
    //                 'created_at' => $request->date,
    //             ];

    //             // Set cost center dynamically
    //             if ($request->cost_center_type[$i] === 'project') {
    //                 $transaction['project_id'] = $request->project_id[$i] ?? null;
    //             } elseif ($request->cost_center_type[$i] === 'branch') {
    //                 $transaction['branch_id'] = $request->branch_id[$i] ?? 0;
    //             }

    //             AccountTransaction::create($transaction);
    //         }
    //         DB::commit();
    //         return $transaction;
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         dd($th->getMessage(), $th->getFile());
    //         return $th->getMessage();
    //     }
    // }

    // public function store($request)
    // {
    //     try {
    //         DB::beginTransaction();

    //         // Guard 0: কোনো line না থাকলে header একা save হবে না (B4)।
    //         if (empty($request->account_id) || ! is_array($request->account_id)) {
    //             throw new \InvalidArgumentException('No journal lines found. Add at least one Dr/Cr line.');
    //         }

    //         // Guard 1: Dr = Cr হতে হবে (B1)।
    //         $totalDr = array_sum(array_map('floatval', $request->debit ?? []));
    //         $totalCr = array_sum(array_map('floatval', $request->credit ?? []));
    //         if (abs($totalDr - $totalCr) > 0.01) {
    //             throw new \InvalidArgumentException('Dr total (' . number_format($totalDr, 2) . ') and Cr total (' . number_format($totalCr, 2) . ') do not match.');
    //         }

    //         // Guard 2: amount 0 হলে JV-র মানে নেই (B2)।
    //         if ($totalDr <= 0.01) {
    //             throw new \InvalidArgumentException('Total amount must be greater than zero.');
    //         }

    //         // Guard 3: প্রতি line — negative amount না (B3), account আছে কিনা (B5), account Active কিনা (B6)।
    //         foreach (($request->account_id ?? []) as $i => $accountId) {
    //             $debit = (float) ($request->debit[$i] ?? 0);
    //             $credit = (float) ($request->credit[$i] ?? 0);
    //             if ($debit < 0 || $credit < 0) {
    //                 throw new \InvalidArgumentException('Negative amount is not allowed.');
    //             }
    //             $account = ChartOfAccount::find($accountId);
    //             if (! $account) {
    //                 throw new \InvalidArgumentException('Account not found: ' . $accountId);
    //             }
    //             if ($account->status === 'Inactive') {
    //                 throw new \InvalidArgumentException('Account is Inactive: ' . $account->account_name);
    //             }
    //         }

    //         $creditvoucherLastData = JournalVoucher::latest('id')->first();
    //         if ($creditvoucherLastData) :
    //             $creditvoucherData = $creditvoucherLastData->id + 1;
    //         else :
    //             $creditvoucherData = 1;
    //         endif;
    //         $invoice_no = 'JV' . str_pad($creditvoucherData, 5, "0", STR_PAD_LEFT);

    //         $journalVoucher = new JournalVoucher();
    //         $journalVoucher->voucher_no =  $invoice_no; 
    //         $journalVoucher->supplier_id = $request->supplier_id;
    //         $journalVoucher->customer_id = $request->customer_id;
    //         $journalVoucher->employee_id = $request->employee_id;
    //         $journalVoucher->date = $request->date;
    //         $journalVoucher->note = $request->note;
    //         $journalVoucher->created_by = Auth::user()->id;
    //         $journalVoucher->save();

           
         

    //         $accountIds = $request->account_id;
    //         $debits = $request->debit;
    //         $credits = $request->credit;
    //         $paymentInvoices = $request->payment_invoice ?? [];

    //         foreach ($accountIds as $i => $accountId) {
    //             $journalVoucherDetails = new JournalVoucherDetails();
    //             $journalVoucherDetails->payment_invoice = $paymentInvoices[$i] ?? null;
    //             $journalVoucherDetails->journal_voucher_id = $journalVoucher->id;
    //             $journalVoucherDetails->account_id = $accountId;

    //             if ($request->cost_center_type[$i] == "project") {
    //                 $journalVoucherDetails->project_id = $request->project_id[$i];
    //             } elseif ($request->cost_center_type[$i] == "branch") {
    //                 $journalVoucherDetails->branch_id = $request->branch_id[$i];
    //             }

    //             $journalVoucherDetails->amount = $debits[$i] ?? $credits[$i];
    //             $journalVoucherDetails->debit = $debits[$i];
    //             $journalVoucherDetails->credit = $credits[$i];
    //             $journalVoucherDetails->save();

    //             $transaction = [
    //                 'payment_invoice' => $journalVoucherDetails->payment_invoice ?? null,
    //                 'branch_id' => 0,
    //                 'invoice' => $journalVoucher->voucher_no,
    //                 'table_id' => $journalVoucherDetails->id,
    //                 'account_id' => $accountId,
    //                 'type' => 8,
    //                 'credit' => $credits[$i],
    //                 'debit' => $debits[$i],
    //                 'remark' => $request->note,
    //                 'created_by' => Auth::user()->id, // Auth::id() নয় — L12 rule
    //                 'project_id' => 0,
    //                 'voucher_date' => $request->date,
    //                 'created_at' => $request->date,
    //             ];

    //             if ($request->cost_center_type[$i] === 'project') {
    //                 $transaction['project_id'] = $request->project_id[$i] ?? null;
    //             } elseif ($request->cost_center_type[$i] === 'branch') {
    //                 $transaction['branch_id'] = $request->branch_id[$i] ?? 0;
    //             }

    //             AccountTransaction::create($transaction);
    //         }
    //         DB::commit();
    //         return $journalVoucher;
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         throw $th; // dd() removed
    //     }
    // }

    public function store($request)
    {
        try {
            DB::beginTransaction();

            // Guard 0: কোনো line না থাকলে header একা save হবে না (B4)।
            if (empty($request->account_id) || ! is_array($request->account_id)) {
                throw new \InvalidArgumentException('No journal lines found. Add at least one Dr/Cr line.');
            }

            // Guard 1: Dr = Cr হতে হবে (B1)।
            $totalDr = array_sum(array_map('floatval', $request->debit ?? []));
            $totalCr = array_sum(array_map('floatval', $request->credit ?? []));
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new \InvalidArgumentException('Dr total (' . number_format($totalDr, 2) . ') and Cr total (' . number_format($totalCr, 2) . ') do not match.');
            }

            // Guard 2: amount 0 হলে JV-র মানে নেই (B2)।
            if ($totalDr <= 0.01) {
                throw new \InvalidArgumentException('Total amount must be greater than zero.');
            }

            // Guard 3: প্রতি line — negative amount না (B3), account আছে কিনা (B5), account Active কিনা (B6)।
            foreach (($request->account_id ?? []) as $i => $accountId) {
                $debit = (float) ($request->debit[$i] ?? 0);
                $credit = (float) ($request->credit[$i] ?? 0);
                if ($debit < 0 || $credit < 0) {
                    throw new \InvalidArgumentException('Negative amount is not allowed.');
                }
                $account = ChartOfAccount::find($accountId);
                if (! $account) {
                    throw new \InvalidArgumentException('Account not found: ' . $accountId);
                }
                if ($account->status === 'Inactive') {
                    throw new \InvalidArgumentException('Account is Inactive: ' . $account->account_name);
                }
            }

            $creditvoucherLastData = JournalVoucher::latest('id')->first();
            if ($creditvoucherLastData) :
                $creditvoucherData = $creditvoucherLastData->id + 1;
            else :
                $creditvoucherData = 1;
            endif;
            $invoice_no = 'JV' . str_pad($creditvoucherData, 5, "0", STR_PAD_LEFT);

            $journalVoucher = new JournalVoucher();
            $journalVoucher->voucher_no =  $invoice_no;
            $journalVoucher->supplier_id = $request->supplier_id;
            $journalVoucher->customer_id = $request->customer_id;
            $journalVoucher->employee_id = $request->employee_id;
            $journalVoucher->date = $request->date;
            $journalVoucher->note = $request->note;
            $journalVoucher->created_by = Auth::user()->id;
            $journalVoucher->save();

            $accountIds = $request->account_id;
            $debits = $request->debit;
            $credits = $request->credit;
            $paymentInvoices = $request->payment_invoice ?? [];

            foreach ($accountIds as $i => $accountId) {
                $journalVoucherDetails = new JournalVoucherDetails();
                $journalVoucherDetails->payment_invoice = $paymentInvoices[$i] ?? null;
                $journalVoucherDetails->journal_voucher_id = $journalVoucher->id;
                $journalVoucherDetails->account_id = $accountId;

                if ($request->cost_center_type[$i] == "project") {
                    $journalVoucherDetails->project_id = $request->project_id[$i];
                } elseif ($request->cost_center_type[$i] == "branch") {
                    $journalVoucherDetails->branch_id = $request->branch_id[$i];
                }

                $journalVoucherDetails->amount = $debits[$i] ?? $credits[$i];
                $journalVoucherDetails->debit = $debits[$i];
                $journalVoucherDetails->credit = $credits[$i];
                $journalVoucherDetails->save();

                $transaction = [
                    'payment_invoice' => $journalVoucherDetails->payment_invoice ?? null,
                    'branch_id' => 0,
                    'invoice' => $journalVoucher->voucher_no,
                    'table_id' => $journalVoucherDetails->id,
                    'account_id' => $accountId,
                    'type' => 8,
                    'credit' => $credits[$i],
                    'debit' => $debits[$i],
                    'remark' => $request->note,
                    'created_by' => Auth::user()->id, // Auth::id() নয় — L12 rule
                    'project_id' => 0,
                    'voucher_date' => $request->date,
                    'created_at' => $request->date,
                ];

                if ($request->cost_center_type[$i] === 'project') {
                    $transaction['project_id'] = $request->project_id[$i] ?? null;
                } elseif ($request->cost_center_type[$i] === 'branch') {
                    $transaction['branch_id'] = $request->branch_id[$i] ?? 0;
                }

                AccountTransaction::create($transaction);
            }

            // Journal diye purchase bill adjust hole purchase paid/status recalculate
            $adjustedInvoices = [];
            foreach ($accountIds as $i => $accountId) {
                $invoiceNo = $paymentInvoices[$i] ?? null;
                if (empty($invoiceNo) || (float) ($debits[$i] ?? 0) <= 0) {
                    continue;
                }
                if (strpos($invoiceNo, 'PV') === 0) {
                    $adjustedInvoices[$invoiceNo] = true;
                }
            }
            foreach (array_keys($adjustedInvoices) as $invoiceNo) {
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

            // Journal diye sale bill adjust hole sale paid/status recalculate
            $adjustedSales = [];
            foreach ($accountIds as $i => $accountId) {
                $invoiceNo = $paymentInvoices[$i] ?? null;
                if (empty($invoiceNo) || (float) ($credits[$i] ?? 0) <= 0) {
                    continue;
                }
                if (strpos($invoiceNo, 'SV') === 0) {
                    $adjustedSales[$invoiceNo] = true;
                }
            }
            foreach (array_keys($adjustedSales) as $invoiceNo) {
                $sale = \App\Models\Sale::where('invoice_no', $invoiceNo)->first();
                if (! $sale) {
                    continue;
                }
                $receivedCr = (float) AccountTransaction::where('payment_invoice', $invoiceNo)
                    ->whereIn('type', [6, 8])
                    ->sum('credit');
                $receivedDr = (float) AccountTransaction::where('payment_invoice', $invoiceNo)
                    ->where('type', 8)
                    ->sum('debit');
                $totalReceived = $receivedCr - $receivedDr;
                $due = (float) $sale->grand_total - $totalReceived;
                $sale->paid_amount = $totalReceived;
                $sale->payment_status = $due <= 0.01 ? 'Paid' : 'Partial';
                $sale->save();
            }

            DB::commit();
            return $journalVoucher;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th; // dd() removed
        }
    }

    // public function update($request, $id)
    // {
    //     // dd($request->all());
    //     try {
    //         DB::beginTransaction();
    //         // Find the Journal Voucher by ID
    //         $journalVoucher = JournalVoucher::findOrFail($id);
    //         // $journalVoucher->branch_id = $request->branch_id ?? 0;
    //         // $journalVoucher->project_id = $request->project_id;
    //         $journalVoucher->supplier_id = $request->supplier_id;
    //         $journalVoucher->customer_id = $request->customer_id;
    //         $journalVoucher->employee_id = $request->employee_id;
    //         $journalVoucher->date = $request->date;
    //         $journalVoucher->note = $request->note;
    //         $journalVoucher->updated_by = Auth::user()->id;
    //         $journalVoucher->save();

    //         // Delete existing JournalVoucherDetails and AccountTransactions
    //         JournalVoucherDetails::where('journal_voucher_id', $journalVoucher->id)->delete();
    //         AccountTransaction::where('invoice', $journalVoucher->voucher_no)->delete();

    //         $accountIds = $request->account_id;
    //         $debits = $request->debit;
    //         $credits = $request->credit;
    //         $paymentInvoices = $request->payment_invoice ?? [];

    //         // Recreate JournalVoucherDetails and AccountTransactions
    //         foreach ($accountIds as $i => $accountId) {
    //             $journalVoucherDetails = new JournalVoucherDetails();
    //             $journalVoucherDetails->payment_invoice = $paymentInvoices[$i] ?? "";
    //             $journalVoucherDetails->journal_voucher_id = $journalVoucher->id;
    //             $journalVoucherDetails->account_id = $accountId;

    //             if ($request->cost_center_type[$i] == "project") {
    //                 $journalVoucherDetails->project_id = $request->project_id[$i];
    //             } elseif ($request->cost_center_type[$i] == "branch") {
    //                 $journalVoucherDetails->branch_id = $request->branch_id[$i];
    //             }

    //             $journalVoucherDetails->amount = $debits[$i] ?? $credits[$i];
    //             $journalVoucherDetails->debit = $debits[$i];
    //             $journalVoucherDetails->credit = $credits[$i];
    //             $journalVoucherDetails->save();

    //             $transaction = [
    //                 'payment_invoice' => $journalVoucherDetails->payment_invoice ?? "",
    //                 'branch_id' => 0,
    //                 'invoice' => $journalVoucher->voucher_no,
    //                 'table_id' => $journalVoucherDetails->id,
    //                 'account_id' => $accountId,
    //                 'type' => 8,
    //                 'credit' => $credits[$i],
    //                 'debit' => $debits[$i],
    //                 'remark' => $request->note,
    //                 'created_by' => Auth::id(),
    //                 'project_id' => 0,
    //                 'voucher_date' => $request->date,
    //                 'created_at' => $request->date,
    //             ];

    //             // Set cost center dynamically
    //             if ($request->cost_center_type[$i] === 'project') {
    //                 $transaction['project_id'] = $request->project_id[$i] ?? null;
    //             } elseif ($request->cost_center_type[$i] === 'branch') {
    //                 $transaction['branch_id'] = $request->branch_id[$i] ?? 0;
    //             }

    //             AccountTransaction::create($transaction);
    //         }
    //         DB::commit();
    //         return $transaction;
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         return $th->getMessage();
    //     }
    // }

        public function update($request, $id)
        {
            try {
                DB::beginTransaction();

                // Guard 0: কোনো line না থাকলে update হবে না।
                if (empty($request->account_id) || ! is_array($request->account_id)) {
                    throw new \InvalidArgumentException('No journal lines found. Add at least one Dr/Cr line.');
                }

                // Guard 1: Dr = Cr হতে হবে।
                $totalDr = array_sum(array_map('floatval', $request->debit ?? []));
                $totalCr = array_sum(array_map('floatval', $request->credit ?? []));
                if (abs($totalDr - $totalCr) > 0.01) {
                    throw new \InvalidArgumentException('Dr total (' . number_format($totalDr, 2) . ') and Cr total (' . number_format($totalCr, 2) . ') do not match.');
                }

                // Guard 2: amount 0 হলে JV-র মানে নেই।
                if ($totalDr <= 0.01) {
                    throw new \InvalidArgumentException('Total amount must be greater than zero.');
                }

                // Guard 3: প্রতি line — negative amount না, account আছে কিনা, Active কিনা।
                foreach (($request->account_id ?? []) as $i => $accountId) {
                    $debit = (float) ($request->debit[$i] ?? 0);
                    $credit = (float) ($request->credit[$i] ?? 0);
                    if ($debit < 0 || $credit < 0) {
                        throw new \InvalidArgumentException('Negative amount is not allowed.');
                    }
                    $account = ChartOfAccount::find($accountId);
                    if (! $account) {
                        throw new \InvalidArgumentException('Account not found: ' . $accountId);
                    }
                    if ($account->status === 'Inactive') {
                        throw new \InvalidArgumentException('Account is Inactive: ' . $account->account_name);
                    }
                }

                // Find the Journal Voucher by ID
                $journalVoucher = JournalVoucher::findOrFail($id);
                // $journalVoucher->branch_id = $request->branch_id ?? 0;
                // $journalVoucher->project_id = $request->project_id;
                $journalVoucher->supplier_id = $request->supplier_id;
                $journalVoucher->customer_id = $request->customer_id;
                $journalVoucher->employee_id = $request->employee_id;
                $journalVoucher->date = $request->date;
                $journalVoucher->note = $request->note;
                $journalVoucher->updated_by = Auth::user()->id;
                $journalVoucher->save();

                // Delete existing JournalVoucherDetails and AccountTransactions
                JournalVoucherDetails::where('journal_voucher_id', $journalVoucher->id)->delete();
                AccountTransaction::where('invoice', $journalVoucher->voucher_no)->where('type', 8)->delete();

                $accountIds = $request->account_id;
                $debits = $request->debit;
                $credits = $request->credit;
                $paymentInvoices = $request->payment_invoice ?? [];

                // Recreate JournalVoucherDetails and AccountTransactions
                foreach ($accountIds as $i => $accountId) {
                    $journalVoucherDetails = new JournalVoucherDetails();
                    $journalVoucherDetails->payment_invoice = $paymentInvoices[$i] ?? null;
                    $journalVoucherDetails->journal_voucher_id = $journalVoucher->id;
                    $journalVoucherDetails->account_id = $accountId;

                    if ($request->cost_center_type[$i] == "project") {
                        $journalVoucherDetails->project_id = $request->project_id[$i];
                    } elseif ($request->cost_center_type[$i] == "branch") {
                        $journalVoucherDetails->branch_id = $request->branch_id[$i];
                    }

                    $journalVoucherDetails->amount = $debits[$i] ?? $credits[$i];
                    $journalVoucherDetails->debit = $debits[$i];
                    $journalVoucherDetails->credit = $credits[$i];
                    $journalVoucherDetails->save();

                    $transaction = [
                        'payment_invoice' => $journalVoucherDetails->payment_invoice ?? null,
                        'branch_id' => 0,
                        'invoice' => $journalVoucher->voucher_no,
                        'table_id' => $journalVoucherDetails->id,
                        'account_id' => $accountId,
                        'type' => 8,
                        'credit' => $credits[$i],
                        'debit' => $debits[$i],
                        'remark' => $request->note,
                        'created_by' => Auth::user()->id,
                        'project_id' => 0,
                        'voucher_date' => $request->date,
                        'created_at' => $request->date,
                    ];

                    // Set cost center dynamically
                    if ($request->cost_center_type[$i] === 'project') {
                        $transaction['project_id'] = $request->project_id[$i] ?? null;
                    } elseif ($request->cost_center_type[$i] === 'branch') {
                        $transaction['branch_id'] = $request->branch_id[$i] ?? 0;
                    }

                    AccountTransaction::create($transaction);
                }
                DB::commit();
                return $journalVoucher;
            } catch (\Throwable $th) {
                DB::rollBack();
                throw $th;
            }
        }

    public function statusUpdate($id, $status)
    {
        $opening = $this->journalVoucher::find($id);
        $opening->status = $status;
        $opening->save();
        return $opening;
    }

    // public function destroy($id)
    // {

    //     DB::transaction(function () use ($id) {
        
    //         $journalVoucher = JournalVoucher::findOrFail($id);
    //         JournalVoucherDetails::where('journal_voucher_id', $journalVoucher->id)->delete();
    //         AccountTransaction::where('invoice', $journalVoucher->voucher_no)->delete();
    //         $journalVoucher->delete();
    //     });

    //     return true;
    // }

        public function destroy($id)
        {

            DB::transaction(function () use ($id) {
            
                $journalVoucher = JournalVoucher::findOrFail($id);
                JournalVoucherDetails::where('journal_voucher_id', $journalVoucher->id)->delete();
                AccountTransaction::where('invoice', $journalVoucher->voucher_no)->where('type', 8)->delete();
                $journalVoucher->delete();
            });

            return true;
        }

}
