<?php

namespace App\Http\Controllers\Backend\Settings;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\AccountTransaction;
use App\Models\Branch;
use App\Models\ChartOfAccount;
use App\Models\Company;
use App\Models\Customer;
use App\Models\JournalVoucher;
use App\Models\JournalVoucherDetails;
use App\Models\DabitVoucher;
use App\Models\DabitVoucherDetails;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Project;
use App\Models\Supplier;
use App\Models\Transection;
use App\Services\Settings\JournalVoucherService;
use helper;
use App\Services\Settings\DabitVoucherService;
use App\Transformers\ExpenseTransformer;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;

class JournalVoucherController extends Controller
{
    /**
     * @var JournalVoucherService
     */
    private $systemService;
    /**
     * @var ExpenseTransformer
     */
    private $systemTransformer;

    /**
     * CategoryController constructor.
     * @param JournalVoucherService $systemService
     * @param ExpenseTransformer $systemTransformer
     */
    public function __construct(JournalVoucherService $JournalVoucherService, ExpenseTransformer $expenseTransformer)
    {
        $this->systemService = $JournalVoucherService;
        $this->systemTransformer = $expenseTransformer;
    }

    /**
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function index(Request $request)
    {
        $title = 'Journal Voucher List';
        return view('backend.pages.settings.journal_voucher.index', get_defined_vars());
    }

    public function dataProcessing(Request $request)
    {
        $json_data = $this->systemService->getList($request);
        return json_encode($this->systemTransformer->dataTable($json_data));
    }

    /**
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    // public function create()
    // {
    //     $title = 'Add New Journal Voucher';
    //     $branches = Branch::where('status', 'Active')->where('parent_id', 0)->get();
    //     $creditaccountheas = ChartOfAccount::whereIn('id', [16, 17])->get();
    //     $accounts = ChartOfAccount::where('parent_id', 0)->get();

        
    //     $creditvoucher = JournalVoucher::get();

    //     $creditvoucherLastData = JournalVoucher::latest('id')->first();
    //     if ($creditvoucherLastData) :
    //         $creditvoucherData = $creditvoucherLastData->id + 1;
    //     else :
    //         $creditvoucherData = 1;
    //     endif;
    //     $invoice_no = 'JV' . str_pad($creditvoucherData, 5, "0", STR_PAD_LEFT);
    //     $projects = Project::all();
    //     $customers = Customer::all();
    //     $suppliers = Supplier::all();
    //     $employees = Employee::all();
    //     return view('backend.pages.settings.journal_voucher.create', get_defined_vars());
    // }

    public function create()
    {
        $title = 'Add New Journal Voucher';
        $branches = Branch::where('status', 'Active')->where('parent_id', 0)->get();
        // $accounts = ChartOfAccount::where('parent_id', 0)->orderBy('account_name')->get();

        $accounts = ChartOfAccount::whereNotIn('parent_id', [0,1,9])
        ->where('status', 'Active')
        ->get();

        $creditvoucherLastData = JournalVoucher::latest('id')->first();
        if ($creditvoucherLastData) :
            $creditvoucherData = $creditvoucherLastData->id + 1;
        else :
            $creditvoucherData = 1;
        endif;
        $invoice_no = 'JV' . str_pad($creditvoucherData, 5, "0", STR_PAD_LEFT);
        $projects = Project::where('status', 'Active')->get();
        return view('backend.pages.settings.journal_voucher.create', get_defined_vars());
    }
    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        // dd($request->all());
        try {
            $this->validate($request, $this->systemService->storeValidation($request));
        } catch (ValidationException $e) {
            session()->flash('error', 'Validation error !!');
            return redirect()->back()->withErrors($e->errors())->withInput();
        }
        $this->systemService->store($request);
        session()->flash('success', 'Data successfully save!!');
        return redirect()->route('settings.journal.voucher.index');
    }
    /**
     * @param $slug
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */

    // public function show($id)
    // {

    //     $title = "Journal Voucher";
    //     $journalVoucher = JournalVoucher::findOrFail($id);
    //     $account_transactions = AccountTransaction::whereIn('table_id', $journalVoucher->details->pluck("id"))->where('type', 8)->get();

    //     $companyInfo = Company::latest('id')->first();


    //     return view('backend.pages.settings.journal_voucher.show', get_defined_vars());
    // }

    public function show($id)
    {
        $title = "Journal Voucher";
        $journalVoucher = JournalVoucher::findOrFail($id);
        $details = JournalVoucherDetails::where('journal_voucher_id', $id)->get();
        $companyInfo = Company::latest('id')->first();

      
        $billInfo = [];
        $billTotal = 0;
        $paidNow = 0;
        $dueAfterTotal = 0;
        $seen = [];
        foreach ($details as $detail) {
            $inv = $detail->payment_invoice;
            if (empty($inv)) {
                continue;
            }
            $key = $detail->account_id . '|' . $inv;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $accountId = $detail->account_id;
            $paidNowBill = 0;
            $amount = 0;
            $paidBefore = 0;

            if (str_starts_with($inv, 'DV')) {
                // Advance voucher: the advance amount on this account.
                $amount = (float) AccountTransaction::where('account_id', $accountId)
                    ->where('invoice', $inv)
                    ->where('type', 5)
                    ->whereNull('payment_invoice')
                    ->selectRaw('SUM(COALESCE(debit, 0)) - SUM(COALESCE(credit, 0)) as net')
                    ->value('net');
                if ($amount <= 0.01) {
                    continue;
                }
                // This JV's adjustment for the bill (Cr reduces the advance).
                $paidNowBill = (float) $details->where('payment_invoice', $inv)
                        ->where('account_id', $accountId)->sum('credit')
                    - (float) $details->where('payment_invoice', $inv)
                        ->where('account_id', $accountId)->sum('debit');
                // Earlier JV adjustments only (frozen as-of).
                $adjustedBeforeCr = (float) AccountTransaction::where('account_id', $accountId)
                    ->where('payment_invoice', $inv)
                    ->where('type', 8)
                    ->where('voucher_date', '<', $journalVoucher->date)
                    ->sum('credit');
                $adjustedBeforeDr = (float) AccountTransaction::where('account_id', $accountId)
                    ->where('payment_invoice', $inv)
                    ->where('type', 8)
                    ->where('voucher_date', '<', $journalVoucher->date)
                    ->sum('debit');
                $paidBefore = $adjustedBeforeCr - $adjustedBeforeDr;
            } elseif (str_starts_with($inv, 'PV')) {
                // Purchase bill: the share posted on this account.
                $amount = (float) AccountTransaction::where('account_id', $accountId)
                    ->where('invoice', $inv)
                    ->where('type', 'purchase')
                    ->sum('credit');
                if ($amount <= 0.01) {
                    continue;
                }
                // This JV's payment toward the bill (Dr on the supplier account).
                $paidNowBill = (float) $details->where('payment_invoice', $inv)
                        ->where('account_id', $accountId)->sum('debit')
                    - (float) $details->where('payment_invoice', $inv)
                        ->where('account_id', $accountId)->sum('credit');
                // Earlier payments only (DV + JV, dated before this JV).
                $paidBefore = (float) AccountTransaction::where('account_id', $accountId)
                        ->where('payment_invoice', $inv)
                        ->whereIn('type', [5, 8])
                        ->where('voucher_date', '<', $journalVoucher->date)
                        ->sum('debit')
                    - (float) AccountTransaction::where('account_id', $accountId)
                        ->where('payment_invoice', $inv)
                        ->where('type', 8)
                        ->where('voucher_date', '<', $journalVoucher->date)
                        ->sum('credit');
            } elseif (str_starts_with($inv, 'SV')) {
                // Sale bill: the sale's grand total.
                $sale = \App\Models\Sale::where('invoice_no', $inv)->first();
                if (! $sale) {
                    continue;
                }
                $amount = (float) $sale->grand_total;
                // This JV's receipt for the bill (Cr on the customer account).
                $paidNowBill = (float) $details->where('payment_invoice', $inv)
                        ->where('account_id', $accountId)->sum('credit')
                    - (float) $details->where('payment_invoice', $inv)
                        ->where('account_id', $accountId)->sum('debit');
                // Earlier receipts only (CV + JV, dated before this JV).
                $paidBefore = (float) AccountTransaction::where('payment_invoice', $inv)
                        ->where('type', 6)
                        ->where('voucher_date', '<', $journalVoucher->date)
                        ->sum('credit')
                    + (float) AccountTransaction::where('account_id', $accountId)
                        ->where('payment_invoice', $inv)
                        ->where('type', 8)
                        ->where('voucher_date', '<', $journalVoucher->date)
                        ->sum('credit')
                    - (float) AccountTransaction::where('account_id', $accountId)
                        ->where('payment_invoice', $inv)
                        ->where('type', 8)
                        ->where('voucher_date', '<', $journalVoucher->date)
                        ->sum('debit');
            } else {
                continue;
            }

            $dueAfter = $amount - $paidBefore - $paidNowBill;
            $status = $dueAfter <= 0.01 ? 'Paid' : (($paidBefore + $paidNowBill) > 0.01 ? 'Partial' : 'Due');

            $billInfo[$inv] = [
                'amount' => $amount,
                'paid_now' => $paidNowBill,
                'due_after' => $dueAfter,
                'status' => $status,
            ];
            $billTotal += $amount;
            $paidNow += $paidNowBill;
            $dueAfterTotal += $dueAfter;
        }

        return view('backend.pages.settings.journal_voucher.show', get_defined_vars());
    }

    // public function edit($id)
    // {
    //     if (!is_numeric($id)) {
    //         session()->flash('error', 'Edit id must be numeric!!');
    //         return redirect()->back();
    //     }

    //     $editInfo =   $this->systemService->details($id);
    //     if (!$editInfo) {
    //         session()->flash('error', 'Edit info is invalid!!');
    //         return redirect()->back();
    //     }

    //     $title = 'Edit Journal Voucher';
    //     $branches = Branch::get()->where('status', 'Active');
    //     $creditaccountheas = ChartOfAccount::whereIn('id', [16, 17])->get();
    //     $accounts = ChartOfAccount::where('parent_id', 0)->whereNotIn('id', [16, 17])->get();
    //     $projects = Project::all();
    //     $customers = Customer::all();
    //     $suppliers = Supplier::all();
    //     $employees = Employee::all();
    //     return view('backend.pages.settings.journal_voucher.edit', get_defined_vars());
    // }

    public function edit($id)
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

        $title = 'Edit Journal Voucher';
        $branches = Branch::where('status', 'Active')->where('parent_id', 0)->get();
        $accounts = ChartOfAccount::whereNotIn('parent_id', [0, 1, 9])
            ->where('status', 'Active')
            ->get();
        $projects = Project::where('status', 'Active')->get();
        return view('backend.pages.settings.journal_voucher.edit', get_defined_vars());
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
            try {
                $this->systemService->update($request, $id);
            } catch (\Throwable $th) {
                session()->flash('error', $th->getMessage());
                return redirect()->back()->withInput();
            }
            session()->flash('success', 'Data successfully updated!!');
            return redirect()->route('settings.journal.voucher.index');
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
    // public function destroy($id)
    // {
    //     if (!is_numeric($id)) {
    //         return response()->json($this->systemTransformer->invalidId($id), 200);
    //     }
    //     $detailsInfo =   $this->systemService->details($id);
    //     if (!$detailsInfo) {
    //         return response()->json($this->systemTransformer->notFound($detailsInfo), 200);
    //     }
    //     $deleteInfo =  $this->systemService->destroy($id);
    //     if ($deleteInfo) {
    //         return response()->json($this->systemTransformer->delete($deleteInfo), 200);
    //     }
    // }

        public function destroy($id)
        {
            if (!is_numeric($id)) {
                return response()->json($this->systemTransformer->invalidId($id), 200);
            }
            $detailsInfo =   $this->systemService->details($id);
            if (!$detailsInfo) {
                return response()->json($this->systemTransformer->notFound($detailsInfo), 200);
            }
            try {
                $deleteInfo =  $this->systemService->destroy($id);
            } catch (\Throwable $th) {
            
                return response()->json(['code' => 403, 'success' => false, 'message' => $th->getMessage()], 200);
            }
            if ($deleteInfo) {
                return response()->json($this->systemTransformer->delete($deleteInfo), 200);
            }
            
            return response()->json(['code' => 403, 'success' => false, 'message' => 'Failed to delete journal voucher.'], 200);
        }


    // public function singledestroy($id)
    // {
    //     $local = JournalVoucherDetails::find($id);
    //     // dd($local);
    //     $accountsdf =  AccountTransaction::where('type', 8)->where('table_id', $local->credit_voucher_id)->whereNull('credit')->first();

    //     $account =   AccountTransaction::where('type', 8)->where('table_id', $local->credit_voucher_id)
    //         ->where('account_id', $local->account_id)->where('credit', $local->amount)->first();

    //     $accountsdf->debit = $accountsdf->debit - $account->credit;
    //     // dd($accountsdf);
    //     $accountsdf->save();

    //     $account->delete();
    //     $local->delete();
    //     session()->flash('success', 'Data successfully Delete!!');
    //     return redirect()->route('settings.journal.voucher.index');
    // }

        public function singledestroy($id)
    {
        $local = JournalVoucherDetails::find($id);
        if (! $local) {
            session()->flash('error', 'Line not found.');
            return redirect()->route('settings.journal.voucher.index');
        }
    
        AccountTransaction::where('type', 8)->where('table_id', $local->id)->delete();
        $local->delete();
        session()->flash('success', 'Data successfully Delete!!');
        return redirect()->route('settings.journal.voucher.index');
    }


    public function getSubCategory(Request $request)
    {
        $category_id = $request->catId;
        $subcetegoris = ExpenseCategory::get()->where('status', 'Active')->where('parent_id', $category_id);
        if ($subcetegoris) {
            return view('backend.pages.settings.journal_voucher.subcategory', get_defined_vars());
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
}
