<?php

namespace App\Http\Controllers\Backend\Settings;

use App\Http\Controllers\Controller;
use App\Models\AccountTransaction;
use App\Models\Branch;
use App\Models\ChartOfAccount;
use App\Models\Company;
use App\Models\ContraVoucher;
use App\Models\ContraVoucherDetails;
use App\Models\CreditVoucher;
use App\Models\Customer;
use App\Models\DabitVoucher;
use App\Models\DabitVoucherDetails;
use App\Models\Employee;
use App\Models\JournalVoucher;
use App\Models\JournalVoucherDetails;
use App\Models\Project;
use App\Models\Purchases;
use App\Models\Sale;
use App\Models\Supplier;
use App\Services\Settings\DabitVoucherService;
use App\Transformers\ExpenseTransformer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


class TestPaymentVoucherController extends Controller
{
    private $systemService;

    private $systemTransformer;

    public function __construct(DabitVoucherService $DabitVoucherService, ExpenseTransformer $expenseTransformer)
    {
        $this->systemService = $DabitVoucherService;
        $this->systemTransformer = $expenseTransformer;
    }

    public function index()
    {
        $title = 'Test Payment Voucher List';
        $vouchers = DabitVoucher::with('details')->latest('id')->take(50)->get();

        return view('backend.pages.settings.test_payment_voucher.index', get_defined_vars());
    }

    public function create(Request $request)
    {
        $title = 'Add New Test Payment Voucher';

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

        return view('backend.pages.settings.test_payment_voucher.create', get_defined_vars());
    }

 
    public function store(Request $request)
    {
        
        try {
            $this->validate($request, $this->systemService->storeValidation($request));
        } catch (ValidationException $e) {
            session()->flash('error', 'Validation error !!');
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        try {
            DB::beginTransaction();

          
            $totalDr = array_sum(array_map('floatval', $request->debit ?? []));
            $totalCr = array_sum(array_map('floatval', $request->credit ?? []));
            if (abs($totalDr - $totalCr) > 0.01) {
                throw new \InvalidArgumentException('Dr মোট (' . number_format($totalDr, 2) . ') আর Cr মোট (' . number_format($totalCr, 2) . ') মিলছে না।');
            }

            // Cash/Bank (debit-balance) অ্যাকাউন্ট যেন negative না হয়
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
                        throw new \InvalidArgumentException($account->account_name . '-এ যথেষ্ট টাকা নেই। বর্তমান ব্যালান্স ' . number_format($balance, 2) . ' টাকা, দিতে চাইছেন ' . number_format($totalCredit, 2) . ' টাকা।');
                    }
                }


       
            $allocPerInvoice = [];
            foreach (($request->account_id ?? []) as $i => $accountId) {
                $invoiceNo = $request->payment_invoice[$i] ?? null;
                if (empty($invoiceNo)) {
                    continue;
                }
                $alloc = (float) ($request->debit[$i] ?? 0);
                if ($alloc <= 0) {
                    continue;
                }
                $allocPerInvoice[$invoiceNo] = ($allocPerInvoice[$invoiceNo] ?? 0) + $alloc;
            }
            foreach ($allocPerInvoice as $invoiceNo => $totalAlloc) {
                $bill = Purchases::where('invoice_no', $invoiceNo)->first();
                if (! $bill) {
                    throw new \InvalidArgumentException('বিল পাওয়া যায়নি: ' . $invoiceNo);
                }
                $alreadyPaid = (float) AccountTransaction::where('payment_invoice', $invoiceNo)->where('type', 5)->sum('debit');
                $due = (float) $bill->grand_total - $alreadyPaid;
                if ($totalAlloc > $due + 0.01) {
                    throw new \InvalidArgumentException('বিল ' . $invoiceNo . '-এ Due ' . number_format($due, 2) . ' টাকা, কিন্তু allocation চাওয়া হয়েছে ' . number_format($totalAlloc, 2) . ' টাকা।');
                }
            }

          
            $dabitvoucherLastData = DabitVoucher::latest('id')->first();
            $dabitvoucherData = $dabitvoucherLastData ? $dabitvoucherLastData->id + 1 : 1;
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

         
            $debitVoucherDetails = DabitVoucherDetails::where('dabit_voucher_id', $dabitvoucher->id)->get();

            foreach ($debitVoucherDetails as $debitVoucherDetail) {
                $transaction['branch_id'] = $debitVoucherDetail->branch_id;
                $transaction['payment_invoice'] = $debitVoucherDetail->payment_invoice ?? null;
                $transaction['invoice'] = $dabitvoucher->voucher_no;
                $transaction['table_id'] = $dabitvoucher->id;
                $transaction['account_id'] = $debitVoucherDetail->account_id;
                $transaction['type'] = 5; 
                $transaction['credit'] = $debitVoucherDetail->credit;
                $transaction['debit'] = $debitVoucherDetail->debit;
                $transaction['remark'] = $dabitvoucher->note;
                $transaction['created_by'] = Auth::id();
                $transaction['supplier_id'] = $dabitvoucher->supplier_id;
                $transaction['customer_id'] = $dabitvoucher->customer_id;
                $transaction['employee_id'] = $dabitvoucher->employee_id;
                $transaction['project_id'] = $debitVoucherDetail->project_id;
                $transaction['voucher_date'] = $dabitvoucher->date;
                $transaction['created_at'] = $dabitvoucher->date;
                AccountTransaction::create($transaction);
            }

               $paidInvoices = [];
               
                foreach (($request->account_id ?? []) as $i => $accountId) {

                    $invoiceNo = $request->payment_invoice[$i] ?? null;

                    if (empty($invoiceNo)) {
                        continue;
                    }
                    if ((float) ($request->debit[$i] ?? 0) <= 0) {
                        continue;
                    }
                    $paidInvoices[$invoiceNo] = true;
                }
                foreach (array_keys($paidInvoices) as $invoiceNo) {

                    $bill = Purchases::where('invoice_no', $invoiceNo)->first();

                    if (! $bill) {
                        continue;
                    }
                   
                    $totalPaid = (float) AccountTransaction::where('payment_invoice', $invoiceNo)->whereIn('type', [5, 8])->sum('debit') - (float) AccountTransaction::where('payment_invoice', $invoiceNo)->where('type', 8)->sum('credit');
                    $bill->paid_amount = $totalPaid;
                    $bill->due_amount = (float) $bill->grand_total - $totalPaid;
                    $bill->payment_type = ($bill->due_amount <= 0.01) ? 'Paid' : 'Partial';

                    $bill->save();
                }

            $dabitvoucher->approve = 1;
            $dabitvoucher->approved_by = Auth::user()->id;
            $dabitvoucher->save();

            DB::commit();
        } catch (\InvalidArgumentException $e) {
            DB::rollBack();
            session()->flash('error', $e->getMessage());
            return redirect()->back()->withInput();
        } catch (\Throwable $th) {
            DB::rollBack();
            session()->flash('error', $th->getMessage());
            return redirect()->back()->withInput();
        }

        session()->flash('success', 'Test Payment Voucher successfully save & approve!! (' . $dabitvoucher->voucher_no . ')');
        return redirect()->route('test.payment.voucher.index');
    }

 
    public function approve($id)
    {
        $voucher = DabitVoucher::findOrFail($id);

        if ($voucher->approve == 1) {
            session()->flash('error', 'এই ভাউচার আগেই Approve করা হয়েছে — আবার Approve করলে ডাবল পোস্টিং হবে।');
            return redirect()->back();
        }

        $approved = $this->systemService->approve($id);

        if ($approved) {
            session()->flash('success', 'This vourcher approve successfully.');
        }

        return redirect()->back();
    }

   
    public function testLedger(Request $request)
    {
        $title       = 'Test Ledger Report';
        $accounts    = ChartOfAccount::where("parent_id", 0)->where("status", "Active")->get();
        $companyInfo = Company::latest('id')->first();

        $selectedAccountId = $request->input('account_id');
        $startDate         = $request->input('start_date');
        $endDate           = $request->input('end_date');

        $ledgerEntries  = [];
        $openingBalance = 0;
        $runningBalance = 0;
        $account        = null;
        $ledgerSummary  = [];
        $linkAudit = [
            'bill'      => ['cnt' => 0, 'debit' => 0.0, 'credit' => 0.0],
            'ref'       => ['cnt' => 0, 'debit' => 0.0, 'credit' => 0.0],
            'unmatched' => ['cnt' => 0, 'debit' => 0.0, 'credit' => 0.0],
            'empty'     => ['cnt' => 0, 'debit' => 0.0, 'credit' => 0.0],
        ];

        if ($selectedAccountId) {
            $account = ChartOfAccount::findOrFail($selectedAccountId);

            // ── Opening Balance ──
            $debitSumBeforeStartDate = AccountTransaction::where('account_id', $selectedAccountId)
                ->whereDate('created_at', '<', $startDate)
                ->sum('debit');

            $creditSumBeforeStartDate = AccountTransaction::where('account_id', $selectedAccountId)
                ->whereDate('created_at', '<', $startDate)
                ->sum('credit');

            if ($account->balance_type === 'debit') {
                $openingBalance = $account->opening_balance + $debitSumBeforeStartDate - $creditSumBeforeStartDate;
            } else {
                $openingBalance = $account->opening_balance + $creditSumBeforeStartDate - $debitSumBeforeStartDate;
            }

            $runningBalance = $openingBalance;
            $totalDebit     = 0;
            $totalCredit    = 0;

            $transactions = AccountTransaction::with(['supplier', 'customer', 'account'])
                ->where('account_id', $selectedAccountId)
                ->when($startDate, fn($q) => $q->whereDate('created_at', '>=', $startDate))
                ->when($endDate,   fn($q) => $q->whereDate('created_at', '<=', $endDate))
                ->orderBy('created_at')
                ->get();

            // ── Same invoice transaction load ──
            $allInvoices = $transactions->pluck('invoice')->filter()->unique()->values()->toArray();

            $invoiceTransactions = AccountTransaction::with('account')
                ->whereIn('invoice', $allInvoices)
                ->get()
                ->groupBy('invoice');

           
            $refNos = $transactions->pluck('payment_invoice')->filter()->unique()->values()->all();
            $refPurchase = Purchases::whereIn('invoice_no', $refNos)->get(['id', 'invoice_no', 'purchase_type'])->keyBy('invoice_no');
            $refSale = Sale::whereIn('invoice_no', $refNos)->get(['id', 'invoice_no'])->keyBy('invoice_no');
            $refDv = DabitVoucher::whereIn('voucher_no', $refNos)->pluck('id', 'voucher_no');
            $refCv = CreditVoucher::whereIn('voucher_no', $refNos)->pluck('id', 'voucher_no');
            $refJv = JournalVoucher::whereIn('voucher_no', $refNos)->pluck('id', 'voucher_no');
            $refCon = ContraVoucher::whereIn('voucher_no', $refNos)->pluck('id', 'voucher_no');
            $jvHeaderCache = [];
            $conHeaderCache = [];

            foreach ($transactions as $transaction) {

                $oppositeName = 'N/A';

                if ($transaction->invoice && isset($invoiceTransactions[$transaction->invoice])) {

                    $sameInvoiceGroup = $invoiceTransactions[$transaction->invoice];

                    $isDebit = (float)$transaction->debit > 0;
                    $amount  = $isDebit ? (float)$transaction->debit : (float)$transaction->credit;

                    // ── Step 1: Exact amount match ──
                    $opposite = $sameInvoiceGroup
                        ->where('id', '!=', $transaction->id)
                        ->where('account_id', '!=', $transaction->account_id)
                        ->filter(function ($item) use ($transaction) {
                            return $item->created_at->toDateString() === $transaction->created_at->toDateString();
                        })
                        ->first(function ($item) use ($isDebit, $amount) {
                            if ($isDebit) {
                                return (float)$item->credit == $amount && (float)$item->debit == 0;
                            } else {
                                return (float)$item->debit == $amount && (float)$item->credit == 0;
                            }
                        });

                    // ── Step 2: Split entry
                    if (!$opposite) {
                        $opposite = $sameInvoiceGroup
                            ->where('id', '!=', $transaction->id)
                            ->where('account_id', '!=', $transaction->account_id)
                            ->filter(function ($item) use ($transaction) {
                                return $item->created_at->toDateString() === $transaction->created_at->toDateString();
                            })
                            ->first(function ($item) use ($isDebit) {
                                if ($isDebit) {
                                    return (float)$item->credit > 0;
                                } else {
                                    return (float)$item->debit > 0;
                                }
                            });
                    }

                    if ($opposite && $opposite->account) {
                        $oppositeName = $opposite->account->account_name;
                    }
                }

                // ── Opposite fallback ──
                if ($oppositeName === 'N/A') {

                    if (
                        $transaction->party_type === 'supplier' &&
                        (int)$transaction->supplier_id > 0 &&
                        $transaction->supplier
                    ) {
                        $oppositeName = $transaction->supplier->name;
                    } elseif (
                        $transaction->party_type === 'customer' &&
                        (int)$transaction->customer_id > 0
                    ) {
                        if ($transaction->customer && $transaction->customer->name) {
                            $oppositeName = $transaction->customer->name;
                        } else {
                            $customer = \App\Models\Customer::find($transaction->customer_id);
                            $oppositeName = ($customer && $customer->name) ? $customer->name : 'N/A';
                        }
                    } elseif (
                        (int)$transaction->supplier_id > 0 &&
                        $transaction->supplier
                    ) {
                        $oppositeName = $transaction->supplier->name;
                    } elseif ((int)$transaction->customer_id > 0) {
                        if ($transaction->customer && $transaction->customer->name) {
                            $oppositeName = $transaction->customer->name;
                        } else {
                            $customer = \App\Models\Customer::find($transaction->customer_id);
                            $oppositeName = ($customer && $customer->name) ? $customer->name : 'N/A';
                        }
                    }
                }

                
                $typeLabel = match ($transaction->type) {
                    'purchase' => 'Bill',
                    'sale' => 'Sale',
                    'debit_voucher' => 'Payment',
                    'credit_voucher' => 'Receipt',
                    'journal_voucher' => 'Journal',
                    'contra_voucher' => 'Contra',
                    default => ucfirst((string) $transaction->type),
                };

                $debit  = (float) ($transaction->debit  ?? 0);
                $credit = (float) ($transaction->credit ?? 0);

                $totalDebit  += $debit;
                $totalCredit += $credit;

                $runningBalance += $account->balance_type === 'debit'
                    ? ($debit - $credit)
                    : ($credit - $debit);

              
                $voucherUrl = $transaction->voucher_url ?? '';
                if ($transaction->type === 'debit_voucher') {
                    $voucherUrl = route('test.payment.voucher.show', $transaction->table_id);
                } elseif ($transaction->type === 'journal_voucher') {
                    $tid = (int) $transaction->table_id;
                    if (! array_key_exists($tid, $jvHeaderCache)) {
                        $jvHeaderCache[$tid] = JournalVoucherDetails::where('id', $tid)->value('journal_voucher_id');
                    }
                    if ($jvHeaderCache[$tid]) {
                        $voucherUrl = route('settings.journal.voucher.show', $jvHeaderCache[$tid]);
                    }
                } elseif ($transaction->type === 'contra_voucher') {
                    $tid = (int) $transaction->table_id;
                    if (! array_key_exists($tid, $conHeaderCache)) {
                        $conHeaderCache[$tid] = ContraVoucherDetails::where('id', $tid)->value('contra_voucher_id');
                    }
                    if ($conHeaderCache[$tid]) {
                        $voucherUrl = route('settings.contra.voucher.show', $conHeaderCache[$tid]);
                    }
                }

               
                $refNo = trim((string) ($transaction->payment_invoice ?? ''));
                $refKind = 'empty';
                $refUrl = '';
                if ($refNo !== '') {
                    if ($refPurchase->has($refNo)) {
                        $refKind = 'bill';
                        $pur = $refPurchase->get($refNo);
                        $refUrl = $pur->purchase_type === 'Manual'
                            ? route('inventorySetup.purchase.pvinvoice', $pur->id)
                            : route('inventorySetup.purchase.show', $pur->id);
                    } elseif ($refSale->has($refNo)) {
                        $refKind = 'bill';
                        $refUrl = route('sale.sale.show', $refSale->get($refNo)->id);
                    } elseif ($refDv->has($refNo)) {
                        $refKind = 'ref';
                        $refUrl = route('settings.dabit.voucher.show', $refDv->get($refNo));
                    } elseif ($refCv->has($refNo)) {
                        $refKind = 'ref';
                        $refUrl = route('settings.credit.voucher.show', $refCv->get($refNo));
                    } elseif ($refJv->has($refNo)) {
                        $refKind = 'ref';
                        $refUrl = route('settings.journal.voucher.show', $refJv->get($refNo));
                    } elseif ($refCon->has($refNo)) {
                        $refKind = 'ref';
                        $refUrl = route('settings.contra.voucher.show', $refCon->get($refNo));
                    } elseif (preg_match('/^(PV|SV|DV|CV|JV|CON)/', $refNo)) {
                        $refKind = 'ref';
                    } else {
                        $refKind = 'unmatched';
                    }
                }

                
                if (in_array($transaction->type, ['debit_voucher', 'credit_voucher', 'journal_voucher'], true)) {
                    $linkAudit[$refKind]['cnt']++;
                    $linkAudit[$refKind]['debit'] += $debit;
                    $linkAudit[$refKind]['credit'] += $credit;
                }

                $ledgerEntries[] = [
                    'date'         => $transaction->created_at,
                    'invoice'      => $transaction->invoice ?? 'N/A',
                    'voucher_url'    => $voucherUrl,
                    'custom_invoice' => $transaction->custom_invoice,
                    'bill_no'      => $transaction->payment_invoice ?? '',
                    'ref_kind'     => $refKind,
                    'ref_url'      => $refUrl,
                    'type_label'   => $typeLabel,
                    'account_name' => $oppositeName,
                    'description'  => $transaction->remark ?? 'N/A',
                    'debit'        => $debit,
                    'credit'       => $credit,
                    'balance'      => $runningBalance,
                ];
            }

           
            $billSummary = [];
            $seenBillNos = collect($ledgerEntries)->pluck('bill_no')->filter()->unique()->values();
            $purchaseBillNos = $transactions->where('type', 'purchase')->pluck('invoice')->filter()->unique()->values();
            foreach ($seenBillNos->merge($purchaseBillNos)->unique()->values() as $billNo) {
                $bill = Purchases::where('invoice_no', $billNo)->first();
                if (! $bill) {
                    continue;
                }
                
                $shareAmount = (float) AccountTransaction::where('invoice', $billNo)
                    ->where('account_id', $selectedAccountId)
                    ->where('type', 'purchase')->sum('credit');
                
                $paidTotal = (float) AccountTransaction::where('payment_invoice', $billNo)
                        ->where('account_id', $selectedAccountId)
                        ->whereIn('type', [5, 8])->sum('debit')
                    - (float) AccountTransaction::where('payment_invoice', $billNo)
                        ->where('account_id', $selectedAccountId)
                        ->where('type', 8)->sum('credit');
                $paidInPeriod = (float) collect($ledgerEntries)->where('bill_no', $billNo)->sum('debit');
                $due = $shareAmount - $paidTotal;
                $billSummary[] = [
                    'bill_no'     => $billNo,
                    'date'        => $bill->date,
                    'amount'      => $shareAmount,
                    'paid_period' => $paidInPeriod,
                    'paid_total'  => $paidTotal,
                    'due'         => $due,
                    'status'      => $due <= 0.01 ? 'Paid' : ($paidTotal > 0 ? 'Partial' : 'Unpaid'),
                ];
            }

           
            $salesSummary = [];
            $seenSaleBillNos = collect($ledgerEntries)->pluck('bill_no')->filter()->unique()->values();
            $saleBillNos = $transactions->where('type', 'sale')->pluck('invoice')->filter()->unique()->values();
            foreach ($seenSaleBillNos->merge($saleBillNos)->unique()->values() as $billNo) {
                $sale = Sale::where('invoice_no', $billNo)->first();
                if (! $sale) {
                    continue;
                }
                $receivedInPeriod = (float) collect($ledgerEntries)
                    ->where('bill_no', $billNo)->where('type_label', 'Receipt')->sum('credit');
                $receivedTotal = (float) AccountTransaction::where('payment_invoice', $billNo)->where('type', 6)->sum('credit');
                $adjustment = (float) AccountTransaction::where('payment_invoice', $billNo)->where('type', 8)->sum('credit')
                    - (float) AccountTransaction::where('payment_invoice', $billNo)->where('type', 8)->sum('debit');
                $due = (float) $sale->grand_total - $receivedTotal - $adjustment;
                $salesSummary[] = [
                    'bill_no'         => $billNo,
                    'date'            => $sale->date,
                    'amount'          => (float) $sale->grand_total,
                    'received_period' => $receivedInPeriod,
                    'received_total'  => $receivedTotal,
                    'adjustment'      => $adjustment,
                    'due'             => $due,
                    'status'          => $due <= 0.01 ? 'Paid' : (($receivedTotal + $adjustment) > 0 ? 'Partial' : 'Unpaid'),
                ];
            }

            $advancePayments = collect($ledgerEntries)
                ->filter(fn($e) => ($e['type_label'] ?? '') === 'Payment' && empty($e['bill_no']))
                ->map(fn($e) => [
                    'invoice'     => $e['invoice'],
                    'date'        => $e['date'],
                    'amount'      => (float) $e['debit'],
                    'description' => $e['description'],
                ])->values()->all();
            $advanceTotal = collect($advancePayments)->sum('amount');

            $ledgerSummary = [
                'opening_balance' => $openingBalance,
                'total_debit'     => $totalDebit,
                'total_credit'    => $totalCredit,
                'closing_balance' => $runningBalance,
            ];
        }

        return view('backend.pages.settings.test_payment_voucher.test_ledger', get_defined_vars());
    }


    public function testVoucherShow($id)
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

        return view('backend.pages.settings.test_payment_voucher.test_voucher_show', get_defined_vars());
    }

    
    public function checkBillByBill(Request $request)
    {
        
        $accountId = $request->input('account_id');
        $account = ChartOfAccount::find($accountId);

        if (! $account || ! $account->bill_by_bill) {
            return response()->json(['bill_by_bill' => false, 'payment_invoices' => []]);
        }

        $side = $account->balance_type ?? 'credit'; // credit = সাপ্লায়ার, debit = কাস্টমার
        $details = [];

        if ($side === 'credit') {
           
            $supplierIds = DB::table('suppliers')
                ->join('chart_of_accounts', function ($j) {
                    $j->on('chart_of_accounts.accountable_id', '=', 'suppliers.id')
                      ->where('chart_of_accounts.accountable_type', 'App\\Models\\Supplier');
                })
                ->where('chart_of_accounts.id', $accountId)
                ->pluck('suppliers.id')
                ->all();

           $billNosWithShare = AccountTransaction::where('account_id', $accountId)
     ->where('type', 'purchase')
     ->where('credit', '>', 0)
     ->pluck('invoice')->unique()->values()->all();

            $purchases = Purchases::where(function ($q) use ($accountId, $supplierIds, $billNosWithShare) {
                $q->where('ledger_id', $accountId);
                if ($supplierIds) {
                    $q->orWhereIn('supplier_id', $supplierIds);
                }
                if ($billNosWithShare) {
                    $q->orWhereIn('invoice_no', $billNosWithShare);
                }
            })->orderBy('date')->get();

            foreach ($purchases as $bill) {
                
                $share = (float) AccountTransaction::where('invoice', $bill->invoice_no)
                    ->where('account_id', $accountId)
                    ->where('type', 'purchase')->sum('credit');
               
                $paid = (float) AccountTransaction::where('payment_invoice', $bill->invoice_no)
                        ->where('account_id', $accountId)
                        ->whereIn('type', [5, 8])->sum('debit')
                    - (float) AccountTransaction::where('payment_invoice', $bill->invoice_no)
                        ->where('account_id', $accountId)
                        ->where('type', 8)->sum('credit');
                $due = $share - $paid;


                if ($due > 0.01) {
                    $details[] = [
                        'invoice' => $bill->invoice_no,
                        'date'    => $bill->date ? date('Y-m-d', strtotime($bill->date)) : '',
                        'amount'  => round($due, 2),
                    ];
                }
            }
        } else {
            
            $customerIds = DB::table('customers')
                ->join('chart_of_accounts', function ($j) {
                    $j->on('chart_of_accounts.accountable_id', '=', 'customers.id')
                      ->where('chart_of_accounts.accountable_type', 'App\\Models\\Customer');
                })
                ->where('chart_of_accounts.id', $accountId)
                ->pluck('customers.id')
                ->all();

            $sales = Sale::where(function ($q) use ($accountId, $customerIds) {
                $q->where('ledger_id', $accountId);
                if ($customerIds) {
                    $q->orWhereIn('customer_id', $customerIds);
                }
            })->where('payment_type', '!=', 'Cash')->orderBy('date')->get();

            foreach ($sales as $bill) {
                $received = (float) AccountTransaction::where('payment_invoice', $bill->invoice_no)
                    ->where('type', 6)->sum('credit');
                $due = (float) $bill->grand_total - $received;
                if ($due > 0.01) {
                    $details[] = [
                        'invoice' => $bill->invoice_no,
                        'date'    => $bill->date ? date('Y-m-d', strtotime($bill->date)) : '',
                        'amount'  => round($due, 2),
                    ];
                }
            }
        }

        return response()->json([
            'bill_by_bill'     => true,
            'payment_invoices' => $details,
        ]);
    }
}
