<?php

namespace App\Http\Controllers\Backend\Settings;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\AccountTransaction;
use App\Models\Branch;
use App\Models\ChartOfAccount;
use App\Models\Company;
use App\Models\Customer;
use App\Models\DabitVoucher;
use App\Models\DabitVoucherDetails;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Project;
use App\Models\Purchases;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\Transection;
use helper;
use App\Services\Settings\DabitVoucherService;
use App\Transformers\ExpenseTransformer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;

class DabitVoucherController extends Controller
{


    private $systemService;


    private $systemTransformer;

    /**
     * CategoryController constructor.
     * @param DabitVoucherService $systemService
     * @param ExpenseTransformer $systemTransformer
     */
    public function __construct(DabitVoucherService $DabitVoucherService, ExpenseTransformer $expenseTransformer)
    {
        $this->systemService = $DabitVoucherService;
        $this->systemTransformer = $expenseTransformer;
    }

    /**
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function index(Request $request)
    {
        // dd($request->all());
        $title = 'Debit Voucher List';
        return view('backend.pages.settings.dabit_voucher.index', get_defined_vars());
    }

    public function dataProcessing(Request $request)
    {
        $json_data = $this->systemService->getList($request);
        return json_encode($this->systemTransformer->dataTable($json_data));
    }

    /**
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    
    public function create(Request $request)
    {
        $title = 'Add Payment Voucher';

        $selectedAccountId = $request->input('account_id');

        $branches = Branch::where('status', 'Active')->where('parent_id', 0)->get();
        $creditaccountheas = ChartOfAccount::whereIn('id', [16, 17])->get();
           
        $accounts = ChartOfAccount::whereNotIn('parent_id', [0,1,9])->get();

        $dabitvoucher = DabitVoucher::get();
        $projects = Project::all();
        $customers = Customer::all();
        $suppliers = Supplier::all();
        $employees = Employee::all();
        $supplierLedgers = ChartOfAccount::where('parent_id', 16)->where('status', 'Active')->get();
        $bankAccounts = ChartOfAccount::where('parent_id', 6)->where('status', 'Active')->get();
        $purchaseBills = Purchases::whereNotNull('invoice_no')
            ->where('grand_total', '>', 0)
            ->orderBy('date', 'desc')
            ->limit(100)
            ->get(['id', 'invoice_no', 'supplier_id', 'grand_total', 'ledger_id']);

       
        $dabitvoucherLastData = DabitVoucher::lockForUpdate()->latest('id')->first();
        $dabitvoucherData = $dabitvoucherLastData ? $dabitvoucherLastData->id + 1 : 1;
        $invoice_no = 'DV' . str_pad($dabitvoucherData, 5, "0", STR_PAD_LEFT);
        
        // dd($dabitvoucherData , $invoice_no);

        return view('backend.pages.settings.dabit_voucher.create', get_defined_vars());
    }
    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
        public function store(Request $request)
        {
            try {
                $this->validate($request, $this->systemService->storeValidation($request));
            } catch (ValidationException $e) {
                session()->flash('error', 'Validation error !!');
                return redirect()->back()->withErrors($e->errors())->withInput();
            }

            try {
                $this->systemService->store($request);
            } catch (\InvalidArgumentException $e) {
                session()->flash('error', $e->getMessage());
                return redirect()->back()->withInput();
            } catch (\Throwable $e) {
                session()->flash('error', $e->getMessage());
                return redirect()->back()->withInput();
            }

            session()->flash('success', 'Data successfully save!!');
            return redirect()->route('settings.dabit.voucher.index');
        }
    /**
     * @param $slug
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function edit($id)
    {
        if (!is_numeric($id)) {
            session()->flash('error', 'Edit id must be numeric!!');
            return redirect()->back();
        }

        $editInfo =   $this->systemService->details($id);
        if (!$editInfo) {
            session()->flash('error', 'Edit info is invalid!!');
            return redirect()->back();
        }

        $title = 'Edit Debit Voucher';
        $branches = Branch::get()->where('status', 'Active');
        $creditaccountheas = ChartOfAccount::whereIn('id', [16, 17])->get();
        $accounts = ChartOfAccount::where('parent_id', 0)->whereNotIn('id', [7])->get();
        $dabitvoucher = DabitVoucher::get();
        $projects = Project::all();
        $customers = Customer::all();
        $suppliers = Supplier::all();
        $employees = Employee::all();
        return view('backend.pages.settings.dabit_voucher.edit', get_defined_vars());
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        if (!is_numeric($id)) {
            session()->flash('error', 'Edit id must be numeric!!');
            return redirect()->back();
        }
        $editInfo = $this->systemService->details($id);
        if (!$editInfo) {
            session()->flash('error', 'Edit info is invalid!!');
            return redirect()->back();
        }
        try {
            $this->validate($request, $this->systemService->updateValidation($request, $id));
        } catch (ValidationException $e) {
            session()->flash('error', 'Validation error !!');
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
        $this->systemService->update($request, $id);
        session()->flash('success', 'Data successfully updated!!');
        return redirect()->back();
    }

    /**
     * @param $slug
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function statusUpdate($id, $status)
    {
        if (!is_numeric($id)) {
            return response()->json($this->systemTransformer->invalidId($id), 200);
        }
        $detailsInfo =   $this->systemService->details($id);
        if (!$detailsInfo) {
            return response()->json($this->systemTransformer->notFound($detailsInfo), 200);
        }
        $statusInfo =  $this->systemService->statusUpdate($id, $status);
        if ($statusInfo) {
            return response()->json($this->systemTransformer->statusUpdate($statusInfo), 200);
        }
    }


    /**
     * @param $slug
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function destroy($id)
    {
        if (!is_numeric($id)) {
            return response()->json($this->systemTransformer->invalidId($id), 200);
        }
        $detailsInfo =   $this->systemService->details($id);
        if (!$detailsInfo) {
            return response()->json($this->systemTransformer->notFound($detailsInfo), 200);
        }
        $deleteInfo =  $this->systemService->destroy($id);
        if ($deleteInfo) {
            return response()->json($this->systemTransformer->delete($deleteInfo), 200);
        }
    }

    public function singledestroy($id)
    {
        $local = DabitVoucherDetails::find($id);
        $accountsdf =  AccountTransaction::where('type', 5)->where('table_id', $local->dabit_voucher_id)->whereNull('debit')->first();

        $account =   AccountTransaction::where('type', 5)->where('table_id', $local->dabit_voucher_id)
            ->where('account_id', $local->account_id)->where('debit', $local->amount)->first();

        $accountsdf->credit = $accountsdf->credit - $account->debit;
        $accountsdf->save();

        $account->delete();
        $local->delete();
        session()->flash('success', 'Data successfully Delete!!');
        return redirect()->route('settings.dabit.voucher.index');
    }

    public function getSubCategory(Request $request)
    {
        $category_id = $request->catId;
        $subcetegoris = ExpenseCategory::get()->where('status', 'Active')->where('parent_id', $category_id);
        if ($subcetegoris) {
            return view('backend.pages.settings.dabit_voucher.subcategory', get_defined_vars());
        } else {
            echo '<option> No Data Records</option>';
        }
    }

    public function accountsearch(Request $request)
    {
        // dd($request->all());
        $data = "";
        $account = ChartOfAccount::where('branch_id', $request->branch_id)->get();

        if (!$account->isEmpty()) {
            $data .= '<option selected disabled>Select Account</option>';
            foreach ($account as $value) {
                $data .= '<option value="' . $value->id . '">' . $value->accountCode . ' - ' . $value->account_name . '</option>';
            }
        } else {
            $data .= '<option selected disabled>No account found</option>';
        }

        echo $data;
    }

    public function purchasevoucher(Request $request)
    {
        $supplier_id = $request->supplier_id;
        $account_id = ChartOfAccount::where('bill_by_bill', 1)->pluck('id');
        $paymentid = getOldAccount([4]);
        $supplierLedger = new AccountTransaction();
        $invoice = $supplierLedger->whereIn('account_id', $account_id)->pluck('invoice');
        $supplierLedger = $supplierLedger->whereIn('account_id', $paymentid)->where('type', '!=', 5)->whereIn('invoice', $invoice)->selectRaw('SUM(debit) as debit,SUM(credit) as credit,account_id,payment_invoice,invoice');
        $supplierLedger =  $supplierLedger->where('supplier_id', $supplier_id);
        $supplierLedger =  $supplierLedger->groupBy('invoice')->get();
        $data = "";

        if (!$supplierLedger->isEmpty()) {
            $data .= '<option selected disabled>Select Voucher</option>';
            foreach ($supplierLedger as $value) {
                $payinvouce = AccountTransaction::where('payment_invoice', $value->invoice)->selectRaw('invoice')->first();
                $total = AccountTransaction::where('invoice', $payinvouce->invoice ?? "")->whereIn('account_id', $paymentid)->selectRaw('SUM(credit) as credit')->first();
                $checkamount = $value->debit - $total->credit;

                if ($checkamount > 0) {
                    $accountid = AccountTransaction::where('invoice', $value->invoice)->whereNotIn('account_id', $paymentid)->first()->account;
                    $data .= '<option amount="' . $checkamount . '" accountid="' . $accountid->id . '" accountname="' . $accountid->account_name . '"  value="' . $value->invoice . '">' . $value->invoice . ' - ' . $checkamount . '</option>';
                }
            }
        } else {
            $data .= '<option selected disabled>No account found</option>';
        }

        return $data;
    }

    public function employeevoucher(Request $request)
    {
        $employee_id = $request->employee_id;
        $account_id = ChartOfAccount::where('bill_by_bill', 1)->pluck('id');
        $paymentid = getOldAccount([4]);
        $employeeedger = new AccountTransaction();
        $invoice = $employeeedger->whereIn('account_id', $account_id)->pluck('invoice');
        $employeeedger = $employeeedger->whereIn('account_id', $paymentid)->where('type', '!=', 5)->whereIn('invoice', $invoice)->selectRaw('SUM(debit) as debit,SUM(credit) as credit,account_id,payment_invoice,invoice');
        $employeeedger =  $employeeedger->where('employee_id', $employee_id);
        $employeeedger =  $employeeedger->groupBy('invoice')->get();
        $data = "";

        if (!$employeeedger->isEmpty()) {
            $data .= '<option selected disabled>Select Voucher</option>';
            foreach ($employeeedger as $value) {
                $payinvouce = AccountTransaction::where('payment_invoice', $value->invoice)->selectRaw('invoice')->first();
                $total = AccountTransaction::where('invoice', $payinvouce->invoice ?? "")->whereIn('account_id', $paymentid)->selectRaw('SUM(credit) as credit')->first();
                $checkamount = $value->debit - $total->credit;
                if ($checkamount > 0) {
                    $accountid = AccountTransaction::where('invoice', $value->invoice)->whereNotIn('account_id', $paymentid)->first()->account;
                    $data .= '<option amount="' . $checkamount . '" accountid="' . $accountid->id . '" accountname="' . $accountid->account_name . '"  value="' . $value->invoice . '">' . $value->invoice . ' - ' . $checkamount . '</option>';
                }
            }
        } else {
            $data .= '<option selected disabled>No account found</option>';
        }

        return $data;
    }

    public function customervoucher(Request $request)
    {
        $customer_id = $request->customer_id;
        $account_id = ChartOfAccount::where('bill_by_bill', 1)->pluck('id');
        $paymentid = getOldAccount([4]);
        $customerLedger = new AccountTransaction();
        $invoice = $customerLedger->whereIn('account_id', $account_id)->pluck('invoice');
        $customerLedger = $customerLedger->whereIn('account_id', $paymentid)->where('type', '!=', 5)->whereIn('invoice', $invoice)->selectRaw('SUM(debit) as debit,SUM(credit) as credit,account_id,payment_invoice,invoice');
        $customerLedger =  $customerLedger->where('customer_id', $customer_id);
        $customerLedger =  $customerLedger->groupBy('invoice')->get();
        $data = "";

        if (!$customerLedger->isEmpty()) {
            $data .= '<option selected disabled>Select Voucher</option>';
            foreach ($customerLedger as $value) {
                $payinvouce = AccountTransaction::where('payment_invoice', $value->invoice)->selectRaw('invoice')->first();
                $total = AccountTransaction::where('invoice', $payinvouce->invoice ?? "")->whereIn('account_id', $paymentid)->selectRaw('SUM(credit) as credit')->first();
                $checkamount = $value->debit - $total->credit;

                if ($checkamount > 0) {
                    $accountid = AccountTransaction::where('invoice', $value->invoice)->whereNotIn('account_id', $paymentid)->first()->account;
                    $data .= '<option amount="' . $checkamount . '" accountid="' . $accountid->id . '" accountname="' . $accountid->account_name . '"  value="' . $value->invoice . '">' . $value->invoice . ' - ' . $checkamount . '</option>';
                }
            }
        } else {
            $data .= '<option selected disabled>No account found</option>';
        }
        return $data;
    }

    /**
     * Approve Debit Voucher
     *
     * @author itwaybd
     * @contributor Sajjad
     * @param int $id
     */
    public function approve($id)
    {
        $voucher = DabitVoucher::find($id);
        if ($voucher && (int) $voucher->approve === 1) {
            session()->flash('error', 'This voucher is already approved.');
            return redirect()->back();
        }

        try {
            $this->systemService->approve($id);
        } catch (\InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
            return redirect()->back();
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
            return redirect()->back();
        }

        session()->flash('success', 'Data successfully approved!!');
        return redirect()->route('settings.dabit.voucher.index');
    }

    // public function show($id)
    // {
    //     $account_transactions = AccountTransaction::where('table_id', $id)->where('type', 5)->get();
    //     $title = "Debit Voucher";
    //     $debitVoucher = DabitVoucher::findOrFail($id);
    //     if ($debitVoucher && count($account_transactions) != 0 && Auth::user()->type == 'Admin') {
    //         if ($debitVoucher->viewed == 0) {
    //             $debitVoucher->viewed = 1;
    //             $debitVoucher->save();
    //         }
    //     }

    //     $companyInfo = Company::latest('id')->first();
    //     return view('backend.pages.settings.dabit_voucher.debit_voucher_show', get_defined_vars());
    // }

        public function show($id)
    {
       $account_transactions = AccountTransaction::where('table_id', $id)->where('type', 5)->get();
        $title = "Test Payment Voucher";
        $debitVoucher = DabitVoucher::findOrFail($id);
        $companyInfo = Company::latest('id')->first();

      
        $billInfo = [];
        $billTotal = 0;
        $dueAfterTotal = 0;
        
        $voucherAccountIds = $account_transactions->pluck('account_id')->unique()->values()->all();
        foreach ($account_transactions as $transaction) {
            $inv = $transaction->payment_invoice;
            if (empty($inv) || isset($billInfo[$inv])) {
                continue;
            }
            $bill = Purchases::where('invoice_no', $inv)->first();
            if (! $bill) {
                continue;
            }
            
            $share = (float) AccountTransaction::where('invoice', $inv)
                ->whereIn('account_id', $voucherAccountIds)
                ->where('type', 'purchase')->sum('credit');
           
            $paidUpToVoucher = (float) AccountTransaction::where('payment_invoice', $inv)
                    ->whereIn('account_id', $voucherAccountIds)
                    ->whereIn('type', [5, 8])->sum('debit')
                - (float) AccountTransaction::where('payment_invoice', $inv)
                    ->whereIn('account_id', $voucherAccountIds)
                    ->where('type', 8)->sum('credit');
            $dueAfter = $share - $paidUpToVoucher;
            $billInfo[$inv] = [
                'amount'    => $share,
                'date'      => $bill->date,
                'paid_upto' => $paidUpToVoucher,
                'due_after' => $dueAfter,
                'status'    => $dueAfter <= 0.01 ? 'Paid' : ($paidUpToVoucher > 0 ? 'Partial' : 'Unpaid'),
            ];
            $billTotal += $share;
            $dueAfterTotal += $dueAfter;
        }

       
        $paidNow = (float) $account_transactions->whereNotNull('payment_invoice')->sum('debit');
        return view('backend.pages.settings.dabit_voucher.debit_voucher_show', get_defined_vars());
    }

    /*   public function checkBillByBill(Request $request)
    {
        $accountId = $request->input('account_id');
        $account = ChartOfAccount::find($accountId);

        $type = "debit";

        if (in_array(getFirstAccount($account->parent_id) ?? 0, [getAccountByUniqueID(9)->id ?? 9, getAccountByUniqueID(17)->id ?? 17])) {
            $type = "credit";
        }

        $anothertype =  $type == "debit" ? "credit" : "debit";

        if ($account) {
            $billByBill = $account->bill_by_bill;
            $paymentInvoicesDetails = [];
            if ($billByBill) {
                $paymentInvoices = AccountTransaction::where('account_id', $accountId);
                if ($type) {
                    $paymentInvoices = $paymentInvoices->whereNotNull($type);
                }
                $paymentInvoices = $paymentInvoices->get(['id', 'invoice', 'created_at', $type]);
            }

            foreach ($paymentInvoices as $item) {

                $trans = AccountTransaction::where('account_id', $accountId)->where("payment_invoice", $item->invoice);
                if ($type) {
                    $trans = $trans->whereNotNull($anothertype);
                }
                $trans = $trans->sum($anothertype);
                if ($item->$type > $trans) {
                    $paymentInvoicesDetails[] = [
                        "invoice" => $item->invoice,
                        "date" => date("Y-m-d", strtotime($item->created_at)),
                        "amount" => $item->$type - $trans,
                    ];
                }
            }
            
            return response()->json([
                'bill_by_bill' => $billByBill,
                'payment_invoices' => $paymentInvoicesDetails
            ]);
        }

        return response()->json(['bill_by_bill' => false, 'payment_invoices' => []]);
    } */

    // public function checkBillByBill(Request $request)
    // {
        
    //     $accountId = $request->input('account_id');
    //     $account = ChartOfAccount::find($accountId);

    //     if (! $account || ! $account->bill_by_bill) {
    //         return response()->json(['bill_by_bill' => false, 'payment_invoices' => []]);
    //     }

    //     $side = $account->balance_type ?? 'credit'; // credit = সাপ্লায়ার, debit = কাস্টমার
    //     $details = [];

    //     if ($side === 'credit') {
           
    //         $supplierIds = DB::table('suppliers')
    //             ->join('chart_of_accounts', function ($j) {
    //                 $j->on('chart_of_accounts.accountable_id', '=', 'suppliers.id')
    //                   ->where('chart_of_accounts.accountable_type', 'App\\Models\\Supplier');
    //             })
    //             ->where('chart_of_accounts.id', $accountId)
    //             ->pluck('suppliers.id')
    //             ->all();

    //        $billNosWithShare = AccountTransaction::where('account_id', $accountId)
    //         ->where('type', 'purchase')
    //         ->where('credit', '>', 0)
    //         ->pluck('invoice')->unique()->values()->all();

    //         $purchases = Purchases::where(function ($q) use ($accountId, $supplierIds, $billNosWithShare) {
    //             $q->where('ledger_id', $accountId);
    //             if ($supplierIds) {
    //                 $q->orWhereIn('supplier_id', $supplierIds);
    //             }
    //             if ($billNosWithShare) {
    //                 $q->orWhereIn('invoice_no', $billNosWithShare);
    //             }
    //         })->orderBy('date')->get();

    //         foreach ($purchases as $bill) {
                
    //             $share = (float) AccountTransaction::where('invoice', $bill->invoice_no)
    //                 ->where('account_id', $accountId)
    //                 ->where('type', 'purchase')->sum('credit');
               
    //             $paid = (float) AccountTransaction::where('payment_invoice', $bill->invoice_no)
    //                     ->where('account_id', $accountId)
    //                     ->whereIn('type', [5, 8])->sum('debit')
    //                 - (float) AccountTransaction::where('payment_invoice', $bill->invoice_no)
    //                     ->where('account_id', $accountId)
    //                     ->where('type', 8)->sum('credit');
    //             $due = $share - $paid;


    //             if ($due > 0.01) {
    //                 $details[] = [
    //                     'invoice' => $bill->invoice_no,
    //                     'date'    => $bill->date ? date('Y-m-d', strtotime($bill->date)) : '',
    //                     'amount'  => round($due, 2),
    //                 ];
    //             }
    //         }
    //     } else {
            
    //         $customerIds = DB::table('customers')
    //             ->join('chart_of_accounts', function ($j) {
    //                 $j->on('chart_of_accounts.accountable_id', '=', 'customers.id')
    //                   ->where('chart_of_accounts.accountable_type', 'App\\Models\\Customer');
    //             })
    //             ->where('chart_of_accounts.id', $accountId)
    //             ->pluck('customers.id')
    //             ->all();

    //         $sales = Sale::where(function ($q) use ($accountId, $customerIds) {
    //             $q->where('ledger_id', $accountId);
    //             if ($customerIds) {
    //                 $q->orWhereIn('customer_id', $customerIds);
    //             }
    //         })->where('payment_type', '!=', 'Cash')->orderBy('date')->get();

    //         foreach ($sales as $bill) {
    //             $received = (float) AccountTransaction::where('payment_invoice', $bill->invoice_no)
    //                 ->where('type', 6)->sum('credit');
    //             $due = (float) $bill->grand_total - $received;
    //             if ($due > 0.01) {
    //                 $details[] = [
    //                     'invoice' => $bill->invoice_no,
    //                     'date'    => $bill->date ? date('Y-m-d', strtotime($bill->date)) : '',
    //                     'amount'  => round($due, 2),
    //                 ];
    //             }
    //         }
    //     }

    //     if ($request->input('context') === 'journal') {

        
    //         $dvInvoices = AccountTransaction::where('account_id', $accountId)
    //             ->where('invoice', 'like', 'DV%')
    //             ->where('type', 5)
    //             ->whereNull('payment_invoice')
    //             ->selectRaw("invoice, MIN(created_at) as created_at, SUM(COALESCE(debit, 0)) - SUM(COALESCE(credit, 0)) as advance_amount")
    //             ->groupBy('invoice')
    //             ->get();

    //         foreach ($dvInvoices as $dv) {
                
    //             $adjusted = (float) AccountTransaction::where('account_id', $accountId)
    //                     ->where('payment_invoice', $dv->invoice)
    //                     ->where('type', 8)->sum('credit')
    //                 - (float) AccountTransaction::where('account_id', $accountId)
    //                     ->where('payment_invoice', $dv->invoice)
    //                     ->where('type', 8)->sum('debit');
    //             $remaining = (float) $dv->advance_amount - $adjusted;
    //             if ($remaining > 0.01) {
    //                 $details[] = [
    //                     'invoice' => $dv->invoice,
    //                     'date'    => $dv->created_at ? date('Y-m-d', strtotime($dv->created_at)) : '',
    //                     'amount'  => round($remaining, 2),
    //                 ];
    //             }
    //         }
    //     }



    //     return response()->json([
    //         'bill_by_bill'     => true,
    //         'payment_invoices' => $details,
    //     ]);
    // }

    // public function checkBillByBill(Request $request)
    // {
    //     $accountId = $request->input('account_id');
    //     $account   = ChartOfAccount::find($accountId);

    //     if (!$account || !$account->bill_by_bill) {
    //         return response()->json(['bill_by_bill' => false, 'payment_invoices' => []]);
    //     }


    //     $type        = $account->balance_type ?? 'credit'; // supplier=credit, customer=debit
    //     $anotherType = $type == 'credit' ? 'debit' : 'credit';

    //     $details = [];


    //     $invoices = AccountTransaction::where('account_id', $accountId)
    //         ->whereNotNull('invoice')
    //         ->where('invoice', '!=', '')
    //         ->whereNull('payment_invoice')
    //         ->whereRaw('(COALESCE(credit, 0) + COALESCE(debit, 0)) > 0') // side এ value
    //         ->selectRaw("
    //         invoice,
    //         MIN(created_at) as created_at,
    //         SUM(COALESCE(credit, 0)) as total_credit,
    //         SUM(COALESCE(debit, 0))  as total_debit
    //     ")
    //         ->groupBy('invoice')
    //         ->get();



    //     foreach ($invoices as $inv) {

    //         // net = credit - debit (positive = credit side bill, negative = debit side bill)
    //         $netOriginal = $inv->total_credit - $inv->total_debit;

    //         $settled = AccountTransaction::where('payment_invoice', $inv->invoice)
    //             ->where('account_id', $accountId)
    //             ->selectRaw('
    //         SUM(COALESCE(credit, 0)) as paid_credit,
    //         SUM(COALESCE(debit, 0))  as paid_debit
    //     ')
    //             ->first();

    //         $settledNet = ($settled->paid_credit ?? 0) - ($settled->paid_debit ?? 0);
    //         $due        = $netOriginal + $settledNet;

    //         if (abs($due) > 0.01) {
    //             $details[] = [
    //                 'invoice' => $inv->invoice,
    //                 'date'    => date('Y-m-d', strtotime($inv->created_at)),
    //                 'amount'  => round(abs($due), 2),
    //             ];
    //         }
    //     }


    //     return response()->json([
    //         'bill_by_bill'     => true,
    //         'payment_invoices' => $details,
    //     ]);
    // }

    /*  public function checkBillByBill(Request $request)
    {
        $accountId = $request->input('account_id');
        $account   = ChartOfAccount::find($accountId);

        if (!$account || !$account->bill_by_bill) {
            return response()->json(['bill_by_bill' => false, 'payment_invoices' => []]);
        }

        $details = [];

        $invoices = AccountTransaction::where('account_id', $accountId)
            ->whereNotNull('invoice')
            ->where('invoice', '!=', '')
            ->whereNull('payment_invoice')
            ->selectRaw('
        invoice,
        MIN(created_at) as created_at,
        SUM(COALESCE(credit, 0)) as total_credit,
        SUM(COALESCE(debit, 0))  as total_debit
    ')
            ->groupBy('invoice')
            ->get();

        foreach ($invoices as $inv) {

            $netOriginal = $inv->total_credit - $inv->total_debit;

            $settled = AccountTransaction::where('payment_invoice', $inv->invoice)
                ->where('account_id', $accountId)
                ->selectRaw('
                SUM(COALESCE(credit, 0)) as paid_credit,
                SUM(COALESCE(debit, 0))  as paid_debit
            ')
                ->first();

            $settledNet = ($settled->paid_credit ?? 0) - ($settled->paid_debit ?? 0);
            $due        = $netOriginal + $settledNet;

            if (abs($due) > 0.01) {
                $details[] = [
                    'invoice' => $inv->invoice,
                    'date'    => date('Y-m-d', strtotime($inv->created_at)),
                    'amount'  => round(abs($due), 2),
                ];
            }
        }

        

        return response()->json([
            'bill_by_bill'     => true,
            'payment_invoices' => $details,
        ]);
    } */

    // date 12/10/2026
        public function checkBillByBill(Request $request)
        {
            $accountId = $request->input('account_id');
            $account   = ChartOfAccount::find($accountId);

            if (!$account || !$account->bill_by_bill) {
                return response()->json(['bill_by_bill' => false, 'payment_invoices' => []]);
            }


            $type        = $account->balance_type ?? 'credit'; // supplier=credit, customer=debit
            $anotherType = $type == 'credit' ? 'debit' : 'credit';

            $details = [];


            $invoices = AccountTransaction::where('account_id', $accountId)
                ->whereNotNull('invoice')
                ->where('invoice', '!=', '')
                ->whereNull('payment_invoice')
                ->whereRaw('(COALESCE(credit, 0) + COALESCE(debit, 0)) > 0') // side ржП value
                ->selectRaw("
                invoice,
                MIN(created_at) as created_at,
                SUM(COALESCE(credit, 0)) as total_credit,
                SUM(COALESCE(debit, 0))  as total_debit
            ")
                ->groupBy('invoice')
                ->get();



            foreach ($invoices as $inv) {

                // net = credit - debit (positive = credit side bill, negative = debit side bill)
                $netOriginal = $inv->total_credit - $inv->total_debit;

                $settled = AccountTransaction::where('payment_invoice', $inv->invoice)
                    ->where('account_id', $accountId)
                    ->selectRaw('
                SUM(COALESCE(credit, 0)) as paid_credit,
                SUM(COALESCE(debit, 0))  as paid_debit
            ')
                    ->first();

                $settledNet = ($settled->paid_credit ?? 0) - ($settled->paid_debit ?? 0);
                $due        = $netOriginal + $settledNet;

                if (abs($due) > 0.01) {
                    $details[] = [
                        'invoice' => $inv->invoice,
                        'date'    => date('Y-m-d', strtotime($inv->created_at)),
                        'amount'  => round(abs($due), 2),
                    ];
                }
            }


            return response()->json([
                'bill_by_bill'     => true,
                'payment_invoices' => $details,
            ]);
        }
}
