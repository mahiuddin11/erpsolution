<?php

namespace App\Repositories\InventorySetup;

use App\Helpers\Helper;
use App\Http\Controllers\Backend\Chart\ChartController;
use App\Models\AccountTransaction;
use Illuminate\Support\Facades\Auth;
use App\Models\Brand;
use App\Models\ChartOfAccount;
use App\Models\PurchaseOrder;
use App\Models\Purchases;
use App\Models\PurchasesDetails;
use App\Models\Stock;
use App\Models\StockSummary;
use App\Models\Supplier;
use App\Models\supplierLedger;
use App\Models\SupplierSelectPrice;
use App\Models\Transection;
use Illuminate\Support\Facades\DB;

class PurchaseRepositories
{

    private $user_id;

    /**
     * @var Brand
     */
    private $purchases;


    public function __construct(purchases $purchases)
    {
        $this->purchases = $purchases;
        //$this->middleware(function ($request, $next) {
        $this->user_id = 1; //auth()->user()->id;
        //  return $next($request);
        //});
    }

    /**
     * @param $request
     * @return mixed
     */
    public function getAllList()
    {
        $result = $this->purchases::latest()->get();
        return $result;
    }

    /**
     * @param $request
     * @return mixed
     */

    // public function getList($request)
    // {

    //     $columns = array(
    //         0 => 'id',
    //         1 => 'invoice_no',
    //     );

    //     $edit = Helper::roleAccess('inventorySetup.purchase.edit') ? 1 : 0;
    //     $delete = Helper::roleAccess('inventorySetup.purchase.destroy') ? 1 : 0;
    //     $view = Helper::roleAccess('inventorySetup.purchase.show') ? 1 : 0;
    //     $ced = $edit + $delete + $view;

    //     $totalData = $this->purchases::count();

    //     $limit = $request->input('length');
    //     $start = $request->input('start');
    //     $order = $columns[$request->input('order.0.column')];
    //     $dir = $request->input('order.0.dir');

    //     $auth = Auth::user();

    //     if (empty($request->input('search.value'))) {
    //         $purchases = $this->purchases::where('purchase_type', 'Direct')->offset($start);

    //         $purchases =  $purchases->limit($limit)
    //             ->orderBy($order, $dir);
    //         if ($request->date) {
    //             $purchases = $purchases->whereDate('date', $request->date);
    //         }
    //         $purchases = $purchases->get();
    //         $totalFiltered = $this->purchases::count();
    //     } else {
    //         $search = $request->input('search.value');

    //         $purchases = $this->purchases::where(function ($query) use ($search) {
    //                 $query->where('invoice_no', 'like', "%{$search}%")
    //                       ->orWhereHas("supplier", function ($q) use ($search) {
    //                           $q->where("name", 'like', "%{$search}%");
    //                       })
    //                         ->orWhereHas("branch", function ($q) use ($search) {
    //                             $q->where("name", 'like', "%{$search}%");
    //                         })
    //                       ->orWhere('date', 'like' , "%{$search}%")
    //                       ->orWhere('payment_type', 'like' , "%{$search}%");
    //             });

    //         $purchases = $purchases->where('purchase_type', 'Direct')
    //             ->offset($start)
    //             ->limit($limit)
    //             ->orderBy($order, $dir)
    //             ->get();

    //         $totalFiltered = $this->purchases::where('invoice_no', 'like', "%{$search}%")->count();
    //     }


    //     $data = array();
    //     if ($purchases) {
    //         foreach ($purchases as $key => $purchase) {
    //             // dd($purchase->branch);
    //             $nestedData['id'] = $key + 1;
    //             $nestedData['invoice_no'] = $purchase->invoice_no;
    //             $nestedData['date'] = $purchase->date;
    //             $nestedData['branch'] = $purchase->branch->name ?? 'N/A';
    //             $nestedData['supplier'] = $purchase->supplier->name ?? 'N/A';
    //             $nestedData['payment_type'] = $purchase->payment_type;
    //             $nestedData['quantity'] = $purchase->quantity;
    //             $nestedData['subtotal'] = $purchase->subtotal;
    //             $nestedData['discount'] = $purchase->discount;
    //             $nestedData['grand_total'] = $purchase->grand_total;
    //             if ($purchase->status == 'Active') :
    //                 $status = '<input class="status_row" status_route="' . route('inventorySetup.purchase.status', [$purchase->id, 'Inactive']) . '"   id="toggle-demo" type="checkbox" name="my-checkbox" checked data-bootstrap-switch data-off-color="danger" data-on-color="success">';
    //             else :
    //                 $status = '<input  class="status_row" status_route="' . route('inventorySetup.purchase.status', [$purchase->id, 'Active']) . '"  id="toggle-demo" type="checkbox" name="my-checkbox"  data-bootstrap-switch data-off-color="danger" data-on-color="success">';
    //             endif;
    //             $nestedData['status'] = $status;
    //             if ($ced != 0) :
    //                 if ($edit != 0)
    //                     $edit_data = '<a href="' . route('inventorySetup.purchase.edit', $purchase->id) . '" class="btn btn-xs btn-default"><i class="fa fa-edit" aria-hidden="true"></i></a>';
    //                 else
    //                     $edit_data = '';
    //                 if ($view = !0)
    //                     $view_data = '<a href="' . route('inventorySetup.purchase.show', $purchase->id) . '" class="btn btn-xs btn-default"><i class="fa fa-eye" aria-hidden="true"></i></a>';
    //                 else
    //                     $view_data = '';
    //                 if ($delete != 0)
    //                     $delete_data = '<a delete_route="' . route('inventorySetup.purchase.destroy', $purchase->id) . '" delete_id="' . $purchase->id . '" title="Delete" class="btn btn-xs btn-default delete_row uniqueid' . $purchase->id . '"><i class="fa fa-times"></i></a>';
    //                 else
    //                     $delete_data = '';
    //                 $nestedData['action'] = $edit_data . ' ' . $view_data . ' ' . $delete_data;
    //             else :
    //                 $nestedData['action'] = '';
    //             endif;
    //             $data[] = $nestedData;
    //         }
    //     }
    //     $json_data = array(
    //         "draw" => intval($request->input('draw')),
    //         "recordsTotal" => intval($totalData),
    //         "recordsFiltered" => intval($totalFiltered),
    //         "data" => $data
    //     );

    //     return $json_data;
    // }

    public function getList($request)
    {

        $columns = array(
            0 => 'id',
            1 => 'invoice_no'
        );

        //  Permission
        $edit = Helper::roleAccess('inventorySetup.purchase.edit') ? 1 : 0;
        $delete = Helper::roleAccess('inventorySetup.purchase.destroy') ? 1 : 0;
        $view = Helper::roleAccess('inventorySetup.purchase.show') ? 1 : 0;
        $ced = $edit + $delete + $view;

        $totalData = $this->purchases::count();

        // Datatable params
        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = $request->input('order.0.dir');


        $query = $this->purchases::with(['branch', 'supplier', 'ledger'])
            ->whereIn('purchase_type', ['Direct']); //->whereIn('purchase_type', ['Direct', 'Manual']);

        // Date Filter
        if ($request->date) {
            $query->whereDate('date', $request->date);
        }

        if (!empty($request->input('search.value'))) {

            $search = $request->input('search.value');

            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhere('date', 'like', "%{$search}%")
                    ->orWhere('payment_type', 'like', "%{$search}%")

                    // supplier search
                    ->orWhereHas('supplier', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    })

                    // ledger search
                    ->orWhereHas('ledger', function ($lq) use ($search) {
                        $lq->where('account_name', 'like', "%{$search}%");
                    })

                    // branch search
                    ->orWhereHas('branch', function ($bq) use ($search) {
                        $bq->where('name', 'like', "%{$search}%");
                    });
            });
        }


        $totalFiltered = $query->count();

        $purchases = $query->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->get();
        $data = array();

        foreach ($purchases as $key => $purchase) {

            $nestedData['id'] = $start + $key + 1;
            $nestedData['invoice_no'] = $purchase->invoice_no;
            $nestedData['date'] = $purchase->date;
            $nestedData['branch'] = $purchase->branch->name ?? '–';
            $nestedData['warehouse'] = $purchase->warehouse->name ?? '–';

            $partyName = 'N/A';

            if (!empty($purchase->supplier_id) && $purchase->supplier) {
                $partyName = $purchase->supplier->name;
            } elseif (!empty($purchase->ledger_id) && $purchase->ledger) {
                $partyName = $purchase->ledger->account_name;
            }

            $nestedData['supplier'] = $partyName;
            $nestedData['payment_type'] = $purchase->payment_type;
            $nestedData['quantity'] = $purchase->quantity;
            $nestedData['subtotal'] = $purchase->subtotal;
            $nestedData['discount'] = $purchase->discount;
            $nestedData['grand_total'] = $purchase->grand_total;
            $nestedData['net_total'] = $purchase->net_total;
            $nestedData['payment'] = $purchase->paid_amount;


            if ($purchase->status == 'Active') :
                $status = '<input class="status_row" status_route="' . route('inventorySetup.purchase.status', [$purchase->id, 'Inactive']) . '"   id="toggle-demo" type="checkbox" name="my-checkbox" checked data-bootstrap-switch data-off-color="danger" data-on-color="success">';
            else :
                $status = '<input  class="status_row" status_route="' . route('inventorySetup.purchase.status', [$purchase->id, 'Active']) . '"  id="toggle-demo" type="checkbox" name="my-checkbox"  data-bootstrap-switch data-off-color="danger" data-on-color="success">';
            endif;
            $nestedData['status'] = $status;
            $nestedData['created_by'] = $purchase->createBy->name ?? '';
            



            /* =========================
           ACTION BUTTON (FIXED BUG)
        ========================= */
            if ($ced != 0) {

                $edit_data = ($edit != 0)
                    ? '<a href="' . route('inventorySetup.purchase.edit', $purchase->id) . '" class="btn btn-xs btn-default"><i class="fa fa-edit"></i></a>'
                    : '';

                $view_data = ($view != 0)
                    ? '<a href="' . route('inventorySetup.purchase.show', $purchase->id) . '" class="btn btn-xs btn-default"><i class="fa fa-eye"></i></a>'
                    : '';

                $delete_data = ($delete != 0)
                    ? '<a delete_route="' . route('inventorySetup.purchase.destroy', $purchase->id) . '" delete_id="' . $purchase->id . '" class="btn btn-xs btn-default delete_row"><i class="fa fa-times"></i></a>'
                    : '';

                $nestedData['action'] = $edit_data . ' ' . $view_data . ' ' . $delete_data;
            } else {
                $nestedData['action'] = '';
            }

            $data[] = $nestedData;
        }


        return [
            "draw" => intval($request->input('draw')),
            "recordsTotal" => intval($totalData),
            "recordsFiltered" => intval($totalFiltered),
            "data" => $data
        ];
    }

    // public function getpvList($request)
    // {
    //     $columns = array(
    //         0 => 'id',
    //         1 => 'invoice_no',
    //     );


    //     $edit = Helper::roleAccess('inventorySetup.purchase.edit') ? 1 : 0;
    //     $delete = Helper::roleAccess('inventorySetup.purchase.destroy') ? 1 : 0;
    //     $view = Helper::roleAccess('inventorySetup.purchase.show') ? 1 : 0;
    //     $ced = $edit + $delete + $view;

    //     $totalData = $this->purchases::count();


    //     $limit = $request->input('length');
    //     $start = $request->input('start');
    //     $order = $columns[$request->input('order.0.column')];
    //     $dir = $request->input('order.0.dir');
    //     $auth = Auth::user();


    //     if (empty($request->input('search.value'))) {
    //         $purchases = $this->purchases::where('purchase_type', 'Manual')
    //         ->with(['branch', 'supplier'])
    //         ->offset($start);
    //         $purchases = $purchases->limit($limit)
    //             ->orderBy($order, $dir)
    //             //->orderBy('status', 'desc')
    //             ->get();
    //         $totalFiltered = $this->purchases::count();


    //     } else {
    //         $search = $request->input('search.value');
    //         $purchases = $this->purchases::where('invoice_no', 'like', "%{$search}%");

    //         $purchases = $purchases->where('purchase_type', 'Manual')
    //         ->with(['branch', 'supplier'])
    //             ->offset($start)
    //             ->limit($limit)
    //             ->orderBy($order, $dir)
    //             ->get();


    //         $totalFiltered = $this->purchases::where('invoice_no', 'like', "%{$search}%")->count();
    //     }

    //     $data = array();
    //     if ($purchases) {

    //         foreach ($purchases as $key => $purchase) {

    //             $nestedData['id'] = $key + 1;
    //             $nestedData['invoice_no'] = $purchase->invoice_no;
    //             $nestedData['date'] = $purchase->date;
    //             $nestedData['branch'] = $purchase->branch->name ?? 'N/A';
    //             $nestedData['supplier'] = $purchase->supplier->name ?? 'N/A';
    //             // $nestedData['supplier'] = $purchase->supplier->account_name ?? 'N/A';
    //             $nestedData['payment_type'] = $purchase->payment_type;
    //             $nestedData['subtotal'] = $purchase->subtotal;
    //             $nestedData['discount'] = $purchase->discount;
    //             $nestedData['grand_total'] = $purchase->grand_total;

    //             if ($purchase->status == 'Active') :
    //                 $nestedData['status'] = 'Accepted';
    //             else :
    //                 $nestedData['status'] = 'Pending';
    //             endif;

    //             if ($ced != 0) :
    //                 if ($edit != 0)
    //                     $edit_data = '<a href="' . route('inventorySetup.purchase.pvedit', $purchase->id) . '" class="btn btn-xs btn-default"><i class="fa fa-edit" aria-hidden="true"></i></a>';
    //                 else
    //                     $edit_data = '';
    //                 if ($view = !0)
    //                     $view_data = '<a href="' . route('inventorySetup.purchase.pvinvoice', $purchase->id) . '" class="btn btn-xs btn-default"><i class="fa fa-eye" aria-hidden="true"></i></a>';
    //                 else
    //                     $view_data = '';
    //                 if ($delete != 0)
    //                     $delete_data = '<a delete_route="' . route('inventorySetup.purchase.pvdestroy', $purchase->id) . '" delete_id="' . $purchase->id . '" title="Delete" class="btn btn-xs btn-default delete_row uniqueid' . $purchase->id . '"><i class="fa fa-times"></i></a>';
    //                 else
    //                     $delete_data = '';
    //                 $nestedData['action'] = $edit_data . ' ' . $view_data . ' ' . $delete_data;
    //             else :
    //                 $nestedData['action'] = '';
    //             endif;
    //             $data[] = $nestedData;
    //         }
    //     }
    //     $json_data = array(
    //         "draw" => intval($request->input('draw')),
    //         "recordsTotal" => intval($totalData),
    //         "recordsFiltered" => intval($totalFiltered),
    //         "data" => $data
    //     );

    //     return $json_data;
    // }


    public function getpvList($request)
    {

        $columns = [
            0 => 'id',
            1 => 'invoice_no',
        ];

        $edit = Helper::roleAccess('inventorySetup.purchase.edit') ? 1 : 0;
        $delete = Helper::roleAccess('inventorySetup.purchase.destroy') ? 1 : 0;
        $view = Helper::roleAccess('inventorySetup.purchase.show') ? 1 : 0;
        $ced = $edit + $delete + $view;

        $totalData = $this->purchases::where('purchase_type', 'Manual')->count();

        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = $request->input('order.0.dir');


        $query = $this->purchases::where('purchase_type', 'Manual')
            ->with([
                'branch',
                'project',
                'details.supplier',
                'details.ledger'
            ]);


        if (!empty($request->input('search.value'))) {
            $search = $request->input('search.value');

            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhere('date', 'like', "%{$search}%")

                    ->orWhereHas('project', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $totalFiltered = $query->count();

        $purchases = $query->offset($start)
            ->limit($limit)
            // ->orderBy($order, $dir)
            ->orderBy('id', 'desc')
            ->get();


        $data = [];
        foreach ($purchases as $key => $purchase) {

            $nestedData['id'] = $key + 1;
            $nestedData['invoice_no'] = $purchase->invoice_no;
            $nestedData['date'] = $purchase->date;
            // $nestedData['branch'] = $purchase->branch->name ?? 'N/A';
            $nestedData['project'] = $purchase->project->name ?? 'N/A';


            $supplyerNames = [];
            foreach ($purchase->details as $detail) {
                if (!empty($detail->supplier)) {
                    $supplyerNames[] = $detail->supplier->name;
                } elseif (!empty($detail->ledger)) {
                    $supplyerNames[] = $detail->ledger->account_name;
                }
            }

            $supplyerNames = array_unique($supplyerNames);
            $supplierHtml = '';


            if (count($supplyerNames) > 1) {
                foreach ($supplyerNames as $name) {
                    $supplierHtml .= '<span class="badge badge-success mr-1">' . $name . '</span>';
                }
            } else {
                $supplierHtml = implode(', ', $supplyerNames);
            }

            $nestedData['supplier'] = $supplierHtml ?: 'N/A';
            $nestedData['payment_type'] = $purchase->payment_type;
            $nestedData['quantity'] = $purchase->quantity;
            $nestedData['subtotal'] = $purchase->subtotal;
            $nestedData['discount'] = $purchase->discount;
            $nestedData['grand_total'] = $purchase->grand_total;
            $nestedData['net_total'] = $purchase->net_total;
            $nestedData['status'] = $purchase->status == 'Active' ? 'Accepted' : 'Pending';

            if ($ced != 0) {

                $edit_data = $edit
                    ? '<a href="' . route('inventorySetup.purchase.pvedit', $purchase->id) . '" class="btn btn-xs btn-default"><i class="fa fa-edit"></i></a>'
                    : '';

                $view_data = $view
                    ? '<a href="' . route('inventorySetup.purchase.pvinvoice', $purchase->id) . '" class="btn btn-xs btn-default"><i class="fa fa-eye"></i></a>'
                    : '';

                $delete_data = $delete
                    ? '<a delete_route="' . route('inventorySetup.purchase.pvdestroy', $purchase->id) . '" delete_id="' . $purchase->id . '" class="btn btn-xs btn-default delete_row"><i class="fa fa-times"></i></a>'
                    : '';

                $nestedData['action'] = $edit_data . ' ' . $view_data . ' ' . $delete_data;
            } else {
                $nestedData['action'] = '';
            }

            $data[] = $nestedData;
        }

        return [
            "draw" => intval($request->input('draw')),
            "recordsTotal" => intval($totalData),
            "recordsFiltered" => intval($totalFiltered),
            "data" => $data
        ];
    }




    /**
     * @param $request
     * @return mixed
     */
    public function details($id)
    {
        $result = $this->purchases::find($id);

        return $result;
    }

    public function store($request)
    {
        //   dd($request->all());
      
        DB::beginTransaction();
        try {

            $invoice_no = $request->invoice_no;

            $exists = Purchases::where('invoice_no', $invoice_no)->select('invoice_no')->exists();
            if ($exists) {
                $lastPurchase = Purchases::latest('id')->first();
                if ($lastPurchase) {
                    $nextCode = $lastPurchase->id + 1;
                } else {
                    $nextCode = 1;
                }
                $invoice_no = 'PV' . str_pad($nextCode, 5, "0", STR_PAD_LEFT);
            }

            // $branch_id = $request->branch_id;
            // $request->branch_id = $request->sub_warehouse_id ?? $request->branch_id;
            $purchase = new $this->purchases();
            $purchase->invoice_no =  $invoice_no ?? $request->invoice_no;
            $purchase->custom_invoice = $request->custom_invoice;
            $purchase->date = $request->date;
            $purchase->ledger_id = $request->ledger_id ?? 0;
            $purchase->branch_id = $request->branch_id ?? 0;
            $purchase->warehouse_id = $request->sub_warehouse_id ?? null;
            $purchase->supplier_id = $request->supplier_id ?? 0;
            $purchase->quantity = array_sum($request->qty);
            $purchase->purchase_type = 'Direct';
            $purchase->subtotal = array_sum($request->unitprice);
            $purchase->grand_total = array_sum($request->total);
            $purchase->status = 'Active';
            $purchase->payment_type = $request->payment_type;
            $purchase->discount = $request->discount;
            $purchase->paid_amount = $request->paid_amount;
            $purchase->due_amount = $request->cart_due;
            $purchase->created_by = Auth::user()->id;
            $purchase->narration = $request->narration;


            if ($request->has('chart_of_account_id')) {
                $purchase->chart_of_account_id = $request->chart_of_account_id;
            }
            if ($request->has('account_number')) {
                $purchase->account_number = $request->account_number;
            }
            if ($request->has('check_number')) {
                $purchase->check_number = $request->check_number;
            }
            if ($request->has('bank')) {
                $purchase->bank = $request->bank;
            }
            if ($request->has('bank_branch')) {
                $purchase->bank_branch = $request->bank_branch;
            }
            if ($request->has('input_net_total')) {
                $purchase->net_total = $request->input_net_total;
            }
            $purchase->save();
            $purchases_id = $purchase->id;

            // $supplierName = ChartOfAccount::find($request->ledger_id)?->account_name ?? 'N/A';

            $account = ChartOfAccount::find($request->ledger_id);
            $supplierName = $account ? $account->account_name : 'N/A';


            activity_log(
                'create',
                'derect_purchase',
                $purchase->toArray(),
                [],
                "Direct Purchase created (Invoice: {$request->invoice_no}) — Supplier: {$supplierName}, Total: {$purchase->grand_total}, Payment: {$request->payment_type} , "
            );

            $category_id = $request->catName;
            $proName = $request->proName;
            $subtotal = $request->unitprice;
            $grand_total = $request->total;
            $qty = $request->qty;


            for ($i = 0; $i < count($category_id); $i++) {

                $purchaseDetail = new PurchasesDetails();
                $purchaseDetail->product_id = $proName[$i];
                $purchaseDetail->category_id = $category_id[$i];
                $purchaseDetail->quantity = $qty[$i];
                $purchaseDetail->purchasetype = $request->purchasetype[$i];
                $purchaseDetail->branch_id = $request->branch_id ?? 0;
                $purchaseDetail->warehouse_id = $request->sub_warehouse_id ?? null;
                $purchaseDetail->unit_price = $subtotal[$i];
                $purchaseDetail->total_price = $grand_total[$i];
                $purchaseDetail->purchases_id = $purchases_id;
                $purchaseDetail->date = $request->date;
                $purchaseDetail->created_by = Auth::user()->id;
                $purchaseDetail->warehouse_id = $request->sub_warehouse_id ?? null;
                $purchaseDetail->save();

                
                $stock = new Stock();
                $stock->product_id   = $proName[$i];
                $stock->quantity     = $qty[$i];
                $stock->branch_id    = $request->branch_id;
                $stock->warehouse_id = $request->sub_warehouse_id ?? null;
                $stock->unit_price   = $subtotal[$i];
                $stock->total_price  = $grand_total[$i];
                $stock->general_id   = $purchases_id;
                $stock->date         = $request->date;
                $stock->status       = 'Purchase';
                $stock->invoice_no   = $request->invoice_no;
                $stock->created_by   = Auth::user()->id;
                $stock->save();

               
                $ptype = $request->purchasetype[$i] ?? null;

                $summary = StockSummary::where('product_id', $proName[$i])
                    ->where('warehouse_id', $request->sub_warehouse_id)
                    ->where('purchasetype', $ptype) 
                    ->where('type', 'Branch')
                    ->lockForUpdate()
                    ->first();

                if ($summary) {
                   
                    $summary->quantity = $summary->quantity + $qty[$i];
                    $summary->save();
                } else {
                   
                    $summary = new StockSummary();
                    $summary->branch_id    = $request->branch_id;
                    $summary->warehouse_id = $request->sub_warehouse_id ?? null;
                    $summary->product_id   = $proName[$i];
                    $summary->purchasetype = $ptype;
                    $summary->quantity     = $qty[$i];
                    $summary->type         = 'Branch';
                    $summary->save();
                }
            }

            // $invoice = AccountTransaction::accountInvoice();

            // $invoice = (new AccountTransaction())->accountInvoice();
            // $transactionPay['payment_invoice'] = $request->invoice_no;
            $transactionPay['invoice'] = $invoice_no ?? $request->invoice_no;
            $transactionPay['table_id'] = $purchases_id;
            $transactionPay['account_id'] = getAccountByUniqueID(22)->id; // ->purchase
            $transactionPay['type'] = 1;
            $transactionPay['branch_id'] = $request->branch_id ?? null;
            $transactionPay['warehouse_id'] = $request->sub_warehouse_id ?? null;
            $transactionPay['debit'] = array_sum($request->total);
            if(!empty($request->discount)){
                 $transactionPay['debit'] = $request->input_net_total;
            }
            $transactionPay['remark'] = $request->narration;
            $transactionPay['voucher_date'] = $request->date;
            $transactionPay['created_by'] = Auth::user()->id;
            $transactionPay['supplier_id'] = $request->supplier_id ?? 0;
            $transactionPay['created_at'] = $request->date;
            AccountTransaction::create($transactionPay);

            // $transaction['payment_invoice'] = $request->invoice_no;
            $transaction['invoice'] = $request->invoice_no;
            $transaction['table_id'] = $purchases_id;
            $transaction['account_id'] = $request->ledger_id; // account payable
            $transaction['type'] = 1;
            $transaction['branch_id'] = $request->branch_id ?? null;
            $transaction['warehouse_id'] = $request->sub_warehouse_id ?? null;
            $transaction['credit'] = (array_sum($request->total));
            if(!empty($request->discount)){
                 $transaction['credit'] = $request->input_net_total;
            }
            $transaction['remark'] = $request->narration;
            $transaction['voucher_date'] = $request->date;
            $transaction['created_by'] = Auth::user()->id;
            $transaction['supplier_id'] = $request->supplier_id ?? 0;
            $transaction['created_at'] = $request->date;
            AccountTransaction::create($transaction);

            // dd([
            //     'REQUEST DATA' => $request->all(),
            //     'PURCHASE' => $purchase,
            //     'PURCHASE DETAIL' => $purchaseDetail,
            //     'STOCK' => $stock,
            //     'EXISTING CHECK' => $existingCheck,
            //     'TRANSACTION PAY' => $transactionPay,
            //     'TRANSACTION' => $transaction,
            // ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();

            // dd([
            //     'ERROR MESSAGE' => $e->getMessage(),
            //     'ERROR FILE' => $e->getFile(),
            //     'ERROR LINE' => $e->getLine(),
            //     'ERROR CODE' => $e->getCode(),
            //     'STACK TRACE' => $e->getTraceAsString(),
            // ]);
            redirect('inventory-purchase-create')->with('error', 'Something Wrong Please try again');
        }
        return $purchase;
    }
   

    // public function store($request)
    // {

    
    //     DB::beginTransaction();
    //     try {

    //         $invoice_no = $request->invoice_no;

    //         $exists = Purchases::where('invoice_no', $invoice_no)->select('invoice_no')->exists();
    //         if ($exists) {
    //             $lastPurchase = Purchases::latest('id')->first();
    //             if ($lastPurchase) {
    //                 $nextCode = $lastPurchase->id + 1;
    //             } else {
    //                 $nextCode = 1;
    //             }
    //             $invoice_no = 'PV' . str_pad($nextCode, 5, "0", STR_PAD_LEFT);
    //         }

    //         // $branch_id = $request->branch_id;
    //         // $request->branch_id = $request->sub_warehouse_id ?? $request->branch_id;
    //         $purchase = new $this->purchases();
    //         $purchase->invoice_no =  $invoice_no ?? $request->invoice_no;
    //         $purchase->custom_invoice = $request->custom_invoice;
    //         $purchase->date = $request->date;
    //         $purchase->ledger_id = $request->ledger_id ?? 0;
    //         $purchase->branch_id = $request->branch_id ?? 0;
    //         $purchase->warehouse_id = $request->sub_warehouse_id ?? 0;
    //         $purchase->supplier_id = $request->supplier_id ?? 0;
    //         $purchase->quantity = array_sum($request->qty);
    //         $purchase->purchase_type = 'Direct';
    //         $purchase->subtotal = array_sum($request->unitprice);
    //         $purchase->grand_total = array_sum($request->total);
    //         $purchase->status = 'Active';
    //         $purchase->payment_type = $request->payment_type;
    //         $purchase->discount = $request->discount;
    //         $purchase->paid_amount = $request->paid_amount;
    //         $purchase->due_amount = $request->cart_due;
    //         $purchase->created_by = Auth::user()->id;
    //         $purchase->narration = $request->narration;

    //         $purchase->warehouse_id = $request->sub_warehouse_id ?? null;


    //         if ($request->has('chart_of_account_id')) {
    //             $purchase->chart_of_account_id = $request->chart_of_account_id;
    //         }
    //         if ($request->has('account_number')) {
    //             $purchase->account_number = $request->account_number;
    //         }
    //         if ($request->has('check_number')) {
    //             $purchase->check_number = $request->check_number;
    //         }
    //         if ($request->has('bank')) {
    //             $purchase->bank = $request->bank;
    //         }
    //         if ($request->has('bank_branch')) {
    //             $purchase->bank_branch = $request->bank_branch;
    //         }
    //         if ($request->has('input_net_total')) {
    //             $purchase->net_total = $request->input_net_total;
    //         }
    //         $purchase->save();
    //         $purchases_id = $purchase->id;

    //         // $supplierName = ChartOfAccount::find($request->ledger_id)?->account_name ?? 'N/A';

    //         $account = ChartOfAccount::find($request->ledger_id);
    //         $supplierName = $account ? $account->account_name : 'N/A';


    //         activity_log(
    //             'create',
    //             'derect_purchase',
    //             $purchase->toArray(),
    //             [],
    //             "Direct Purchase created (Invoice: {$request->invoice_no}) — Supplier: {$supplierName}, Total: {$purchase->grand_total}, Payment: {$request->payment_type} , "
    //         );

    //         $category_id = $request->catName;
    //         $proName = $request->proName;
    //         $subtotal = $request->unitprice;
    //         $grand_total = $request->total;
    //         $qty = $request->qty;


    //         for ($i = 0; $i < count($category_id); $i++) {

    //             $purchaseDetail = new PurchasesDetails();
    //             $purchaseDetail->product_id = $proName[$i];
    //             $purchaseDetail->category_id = $category_id[$i];
    //             $purchaseDetail->quantity = $qty[$i];
    //             $purchaseDetail->purchasetype = $request->purchasetype[$i];
    //             $purchaseDetail->branch_id = $request->branch_id ?? 0;
    //             $purchaseDetail->warehouse_id = $request->sub_warehouse_id ?? 0;
    //             $purchaseDetail->unit_price = $subtotal[$i];
    //             $purchaseDetail->total_price = $grand_total[$i];
    //             $purchaseDetail->purchases_id = $purchases_id;
    //             $purchaseDetail->date = $request->date;
    //             $purchaseDetail->created_by = Auth::user()->id;
    //             $purchaseDetail->warehouse_id = $request->sub_warehouse_id ?? null;
    //             $purchaseDetail->save();

    //             $stock = new Stock();
    //             $stock->product_id = $proName[$i];
    //             $stock->quantity = $qty[$i];
    //             $stock->branch_id = $request->branch_id;
    //             $stock->warehouse_id = $request->sub_warehouse_id;
    //             $stock->unit_price = $subtotal[$i];
    //             $stock->total_price = $grand_total[$i];
    //             $stock->general_id = $purchases_id;
    //             $stock->date = $request->date;
    //             $stock->status = 'Purchase';
    //             $stock->invoice_no = $request->invoice_no;
    //             $stock->created_by = Auth::user()->id;
    //             $stock->warehouse_id = $request->sub_warehouse_id ?? null;
    //             $stock->save();

    //             $existingCheck = StockSummary::where('product_id', $proName[$i])->where('branch_id', $request->branch_id)->where('warehouse_id', $request->sub_warehouse_id)->where('purchasetype', $request->purchasetype[$i])->where('type', "Branch")->first();
    //             if (!empty($existingCheck)) :
    //                 $newQty = $existingCheck->quantity + $qty[$i];
    //                 StockSummary::where('product_id', $proName[$i])->where('branch_id', $request->branch_id)->where('warehouse_id', $request->sub_warehouse_id)->where('purchasetype', $request->purchasetype[$i])->where('type', "Branch")
    //                     ->update([
    //                         'quantity' => $newQty,
    //                         'warehouse_id' => $request->sub_warehouse_id ?? null,
    //                     ]);
    //             else :
    //                 $stockSummary = new StockSummary();
    //                 $stockSummary->branch_id = $request->branch_id;
    //                 $stockSummary->warehouse_id = $request->sub_warehouse_id;
    //                 $stockSummary->product_id = $proName[$i];
    //                 $stockSummary->purchasetype = $request->purchasetype[$i];
    //                 $stockSummary->quantity = $qty[$i];
    //                 $stockSummary->type = "Branch";
    //                 $stockSummary->warehouse_id = $request->sub_warehouse_id ?? null;
    //                 $stockSummary->save();
    //             endif;
    //         }

    //         // $invoice = AccountTransaction::accountInvoice();

    //         // $invoice = (new AccountTransaction())->accountInvoice();
    //         // $transactionPay['payment_invoice'] = $request->invoice_no;
    //         $transactionPay['invoice'] = $invoice_no ?? $request->invoice_no;
    //         $transactionPay['table_id'] = $purchases_id;
    //         $transactionPay['account_id'] = getAccountByUniqueID(22)->id; // ->purchase
    //         $transactionPay['type'] = 1;
    //         $transactionPay['branch_id'] = $request->branch_id ?? null;
    //         $transactionPay['warehouse_id'] = $request->sub_warehouse_id ?? null;
    //         $transactionPay['debit'] =  array_sum($request->total);
    //         $transactionPay['remark'] = $request->narration;
    //         $transactionPay['created_by'] = Auth::user()->id;
    //         $transactionPay['supplier_id'] = $request->supplier_id ?? 0;
    //         $transactionPay['created_at'] = $request->date;
    //         AccountTransaction::create($transactionPay);

    //         // $transaction['payment_invoice'] = $request->invoice_no;
    //         $transaction['invoice'] = $request->invoice_no;
    //         $transaction['table_id'] = $purchases_id;
    //         $transaction['account_id'] = $request->ledger_id; // account payable
    //         $transaction['type'] = 1;
    //         $transaction['branch_id'] = $request->branch_id ?? null;
    //         $transaction['warehouse_id'] = $request->sub_warehouse_id ?? null;
    //         $transaction['credit'] = (array_sum($request->total));
    //         $transaction['remark'] = $request->narration;
    //         $transaction['created_by'] = Auth::user()->id;
    //         $transaction['supplier_id'] = $request->supplier_id ?? 0;
    //         $transaction['created_at'] = $request->date;
    //         AccountTransaction::create($transaction);

    //         // dd([
    //         //     'REQUEST DATA' => $request->all(),
    //         //     'PURCHASE' => $purchase,
    //         //     'PURCHASE DETAIL' => $purchaseDetail,
    //         //     'STOCK' => $stock,
    //         //     'EXISTING CHECK' => $existingCheck,
    //         //     'TRANSACTION PAY' => $transactionPay,
    //         //     'TRANSACTION' => $transaction,
    //         // ]);

    //         DB::commit();
    //     } catch (\Exception $e) {
    //         DB::rollback();

    //         // dd([
    //         //     'ERROR MESSAGE' => $e->getMessage(),
    //         //     'ERROR FILE' => $e->getFile(),
    //         //     'ERROR LINE' => $e->getLine(),
    //         //     'ERROR CODE' => $e->getCode(),
    //         //     'STACK TRACE' => $e->getTraceAsString(),
    //         // ]);
    //         redirect('inventory-purchase-create')->with('error', 'Something Wrong Please try again');
    //     }
    //     return $purchase;
    // }



    // public function store($request)
    // {


    //     DB::beginTransaction();
    //     try {

    //         $invoice_no = $request->invoice_no;

    //         $exists = Purchases::where('invoice_no', $invoice_no)->select('invoice_no')->exists();
    //         if ($exists) {
    //             $lastPurchase = Purchases::latest('id')->first();
    //             if ($lastPurchase) {
    //                 $nextCode = $lastPurchase->id + 1;
    //             } else {
    //                 $nextCode = 1;
    //             }
    //             $invoice_no = 'PV' . str_pad($nextCode, 5, "0", STR_PAD_LEFT);
    //         }

    //         $branch_id = $request->branch_id;
    //         $request->branch_id = $request->sub_warehouse_id ?? $request->branch_id;
    //         $purchase = new $this->purchases();
    //         $purchase->invoice_no =  $invoice_no ?? $request->invoice_no;
    //         $purchase->custom_invoice = $request->custom_invoice;
    //         $purchase->date = $request->date;
    //         $purchase->ledger_id = $request->ledger_id ?? 0;
    //         $purchase->branch_id = $request->branch_id ?? 0;
    //         $purchase->supplier_id = $request->supplier_id ?? 0;
    //         $purchase->quantity = array_sum($request->qty);
    //         $purchase->purchase_type = 'Direct';
    //         $purchase->subtotal = array_sum($request->unitprice);
    //         $purchase->grand_total = array_sum($request->total);
    //         $purchase->status = 'Active';
    //         $purchase->payment_type = $request->payment_type;
    //         $purchase->discount = $request->discount;
    //         $purchase->paid_amount = $request->paid_amount;
    //         $purchase->due_amount = $request->cart_due;
    //         $purchase->created_by = Auth::user()->id;
    //         $purchase->narration = $request->narration;


    //         if ($request->has('chart_of_account_id')) {
    //             $purchase->chart_of_account_id = $request->chart_of_account_id;
    //         }
    //         if ($request->has('account_number')) {
    //             $purchase->account_number = $request->account_number;
    //         }
    //         if ($request->has('check_number')) {
    //             $purchase->check_number = $request->check_number;
    //         }
    //         if ($request->has('bank')) {
    //             $purchase->bank = $request->bank;
    //         }
    //         if ($request->has('bank_branch')) {
    //             $purchase->bank_branch = $request->bank_branch;
    //         }
    //         if ($request->has('input_net_total')) {
    //             $purchase->net_total = $request->input_net_total;
    //         }
    //         $purchase->save();
    //         $purchases_id = $purchase->id;

    //         // $supplierName = ChartOfAccount::find($request->ledger_id)?->account_name ?? 'N/A';

    //         $account = ChartOfAccount::find($request->ledger_id);
    //         $supplierName = $account ? $account->account_name : 'N/A';


    //         activity_log(
    //             'create',
    //             'derect_purchase',
    //             $purchase->toArray(),
    //             [],
    //             "Direct Purchase created (Invoice: {$request->invoice_no}) — Supplier: {$supplierName}, Total: {$purchase->grand_total}, Payment: {$request->payment_type} , "
    //         );

    //         $category_id = $request->catName;
    //         $proName = $request->proName;
    //         $subtotal = $request->unitprice;
    //         $grand_total = $request->total;
    //         $qty = $request->qty;


    //         for ($i = 0; $i < count($category_id); $i++) {
    //             $purchaseDetail = new PurchasesDetails();
    //             $purchaseDetail->product_id = $proName[$i];
    //             $purchaseDetail->category_id = $category_id[$i];
    //             $purchaseDetail->quantity = $qty[$i];
    //             $purchaseDetail->purchasetype = $request->purchasetype[$i];
    //             $purchaseDetail->branch_id = $request->branch_id ?? 0;
    //             $purchaseDetail->unit_price = $subtotal[$i];
    //             $purchaseDetail->total_price = $grand_total[$i];
    //             $purchaseDetail->purchases_id = $purchases_id;
    //             $purchaseDetail->date = $request->date;
    //             $purchaseDetail->created_by = Auth::user()->id;
    //             $purchaseDetail->save();

    //             $stock = new Stock();
    //             $stock->product_id = $proName[$i];
    //             $stock->quantity = $qty[$i];
    //             $stock->branch_id = $request->branch_id;
    //             $stock->unit_price = $subtotal[$i];
    //             $stock->total_price = $grand_total[$i];
    //             $stock->general_id = $purchases_id;
    //             $stock->date = $request->date;
    //             $stock->status = 'Purchase';
    //             $stock->invoice_no = $request->invoice_no;
    //             $stock->created_by = Auth::user()->id;
    //             $stock->save();

    //             $existingCheck = StockSummary::where('product_id', $proName[$i])->where('branch_id', $request->branch_id)->where('purchasetype', $request->purchasetype[$i])->where('type', "Branch")->first();
    //             if (!empty($existingCheck)) :
    //                 $newQty = $existingCheck->quantity + $qty[$i];
    //                 StockSummary::where('product_id', $proName[$i])->where('branch_id', $request->branch_id)->where('purchasetype', $request->purchasetype[$i])->where('type', "Branch")->update(array('quantity' => $newQty));

    //             else :
    //                 $stockSummary = new StockSummary();
    //                 $stockSummary->branch_id = $request->branch_id;
    //                 $stockSummary->product_id = $proName[$i];
    //                 $stockSummary->purchasetype = $request->purchasetype[$i];
    //                 $stockSummary->quantity = $qty[$i];
    //                 $stockSummary->type = "Branch";
    //                 $stockSummary->save();
    //             endif;
    //         }

    //         // $invoice = AccountTransaction::accountInvoice();

    //         $invoice = (new AccountTransaction())->accountInvoice();
    //         // $transactionPay['payment_invoice'] = $request->invoice_no;
    //         $transactionPay['invoice'] = $invoice_no ?? $request->invoice_no;
    //         $transactionPay['table_id'] = $purchases_id;
    //         $transactionPay['account_id'] = getAccountByUniqueID(22)->id; // ->purchase
    //         $transactionPay['type'] = 1;
    //         $transactionPay['branch_id'] = $branch_id ?? 0;
    //         $transactionPay['debit'] =  array_sum($request->total);
    //         $transactionPay['remark'] = $request->narration;
    //         $transactionPay['created_by'] = Auth::user()->id;
    //         $transactionPay['supplier_id'] = $request->supplier_id ?? 0;
    //         $transactionPay['created_at'] = $request->date;
    //         AccountTransaction::create($transactionPay);

    //         // $transaction['payment_invoice'] = $request->invoice_no;
    //         $transaction['invoice'] = $request->invoice_no;
    //         $transaction['table_id'] = $purchases_id;
    //         $transaction['account_id'] = $request->ledger_id; // account payable
    //         $transaction['type'] = 1;
    //         $transaction['branch_id'] = $branch_id ?? 0;
    //         $transaction['credit'] = (array_sum($request->total));
    //         $transaction['remark'] = $request->narration;
    //         $transaction['created_by'] = Auth::user()->id;
    //         $transaction['supplier_id'] = $request->supplier_id ?? 0;
    //         $transaction['created_at'] = $request->date;
    //         AccountTransaction::create($transaction);

    //         DB::commit();
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         redirect('inventory-purchase-create')->with('error', 'Something Wrong Please try again');
    //     }
    //     return $purchase;
    // }

    /*   public function prstore($request)
    {

        DB::beginTransaction();

        try {
            $request->branch_id = $request->sub_warehouse_id ?? $request->branch_id;
            $purchase = new $this->purchases();
            $purchase->invoice_no = $request->invoice_no;
            $purchase->date = $request->date;
            $purchase->purchase_order_id = $request->purchase_order_id;
            $purchase->type =  'Project';
            $purchase->branch_id =  0;
            $purchase->project_id = $request->project_id;
            $purchase->supplier_id = $request->supplier_id ?? 0;
            $purchase->quantity = array_sum($request->qty);
            $purchase->purchase_type = 'Manual';
            $purchase->subtotal = array_sum($request->unitprice);
            $purchase->grand_total = array_sum($request->total);
            $purchase->status = 'Pending';
            $purchase->payment_type = $request->payment_type;
            $purchase->discount = $request->discount;
            $purchase->paid_amount = $request->paid_amount + $request->advance_payment; // payment and advance pay addition
            $purchase->due_amount = $request->cart_due;
            $purchase->created_by = Auth::user()->id;
            $purchase->narration = $request->narration;


            if ($request->has('chart_of_account_id')) {
                $purchase->chart_of_account_id = $request->chart_of_account_id;
            }
            if ($request->has('account_number')) {
                $purchase->account_number = $request->account_number;
            }
            if ($request->has('check_number')) {
                $purchase->check_number = $request->check_number;
            }
            if ($request->has('bank')) {
                $purchase->bank = $request->bank;
            }
            if ($request->has('bank_branch')) {
                $purchase->bank_branch = $request->bank_branch;
            }
            if ($request->has('input_net_total')) {
                $purchase->net_total = $request->input_net_total;
            }
            $purchase->save();
            $purchases_id = $purchase->id;

            $category_id = $request->category_nm;
            $supplier_id = $request->supplier_nm;
            $proName = $request->product_nm;
            $subtotal = $request->unitprice;
            $grand_total = $request->total;
            $qty = $request->qty;



            for ($i = 0; $i < count($supplier_id); $i++) {
                $purchaseDetail = new PurchasesDetails();
                $purchaseDetail->product_id = $proName[$i];
                $purchaseDetail->supplier_id = $supplier_id[$i];
                $purchaseDetail->category_id = $category_id[$i];
                $purchaseDetail->purchasetype = $request->purchasetype[$i];
                $purchaseDetail->quantity = $qty[$i];
                $purchaseDetail->project_id = $request->project_id;
                $purchaseDetail->unit_price = $subtotal[$i];
                $purchaseDetail->total_price = $grand_total[$i];
                $purchaseDetail->purchases_id = $purchases_id;
                $purchaseDetail->date = $request->date;
                $purchaseDetail->created_by = Auth::user()->id;
                $purchaseDetail->save();
            }

            $purchaseorder['approved_by'] = Auth::user()->id;
            $purchaseorder['approved_at'] = date('Y-m-d');
            $purchaseorder['status'] = 'Complete';
            PurchaseOrder::where('id', $request->purchase_order_id)->update($purchaseorder);

            // $invoice = AccountTransaction::accountInvoice();

            $invoice = (new AccountTransaction())->accountInvoice();

            // old function
            foreach ($supplier_id as $key => $id) {

                $supplier = Supplier::find($id);
                $debit = AccountTransaction::where([
                    'payment_invoice' => $request->invoice_no,
                    'invoice'       => $invoice,
                    'table_id'      => $purchases_id,
                    'account_id'    => getAccountByUniqueID(22)->id, //purchase
                    'project_id'    => $request->project_id,
                    'supplier_id'   => $id
                ])->first();

                $debitAmnt = isset($debit->debit) ? $debit->debit : 0;
                $totalDebit = $debitAmnt + $request->total[$key];


                AccountTransaction::updateOrCreate([
                    'payment_invoice' => $request->invoice_no,
                    'invoice'       => $invoice,
                    'table_id'      => $purchases_id,
                    'account_id'    => getAccountByUniqueID(22)->id,
                    'project_id'    => $request->project_id,
                    'supplier_id'   => $id
                ], [
                    'type' => 1,
                    'branch_id' => $request->branch_id ?? 0,
                    'debit' =>  $totalDebit,
                    'remark' => $request->narration,
                    'created_at' => $request->date,
                    'created_by' => Auth::user()->id,
                ]);
                $credit = AccountTransaction::where([
                    'payment_invoice' => $request->invoice_no,
                    'invoice'       => $invoice,
                    'table_id'      => $purchases_id,
                    'account_id'    => $supplier->account->id,
                    'project_id'    => $request->project_id,
                    'supplier_id'   => $id
                ])->first();

                $credit = isset($credit->credit) ? $credit->credit : 0;
                $totalCredit = $credit + $request->total[$key];


                AccountTransaction::updateOrCreate(
                    [
                        'payment_invoice' => $request->invoice_no,
                        'invoice'       => $invoice,
                        'table_id'      => $purchases_id,
                        'account_id'    => $supplier->account->id,
                        'project_id'    => $request->project_id,
                        'supplier_id'   => $id
                    ],
                    [
                        'type' => 1,
                        'branch_id' => $request->branch_id ?? 0,
                        'credit' =>  $totalCredit,
                        'created_at' => $request->date,
                        'remark' => $request->narration,
                        'created_by' => Auth::user()->id,
                    ]
                );
            }

            if ($request->payment_type == 'cash') {
                $transection = new Transection();
                $transection->date = $request->date;
                $transection->account_id = $request->chart_of_account_id;
                $transection->payment_id = $purchases_id;
                $transection->branch_id = $request->supplier_id;
                $transection->type =  11;
                $transection->note = $request->note;
                $transection->amount =  array_sum($request->total) - $request->discount;
                $transection->credit = array_sum($request->total) - $request->discount;
                $transection->save();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            dd($e->getMessage());
            redirect('inventory-purchase-create')->with('error', 'Something Wrong Please try again');
        }
        return $purchase;
    }
 */


    /*     public function prstore($request)
    {


        DB::beginTransaction();

        try {

            $request->branch_id = $request->sub_warehouse_id ?? $request->branch_id;

            // =========================
            // 1. PURCHASE HEADER
            // =========================
            $purchase = new $this->purchases();
            $purchase->invoice_no       = $request->invoice_no;
            $purchase->date             = $request->date;
            $purchase->purchase_order_id = $request->purchase_order_id;
            $purchase->type             = 'Project';
            $purchase->branch_id        = 0;
            $purchase->project_id       = $request->project_id;
            $purchase->supplier_id      = $request->supplier_id ?? 0;
            $purchase->quantity         = array_sum($request->qty);
            $purchase->purchase_type    = 'Manual';
            $purchase->subtotal         = array_sum($request->unitprice);
            $purchase->grand_total      = array_sum($request->total);
            $purchase->status           = 'Pending';
            $purchase->payment_type     = $request->payment_type;
            $purchase->discount         = $request->discount;
            $purchase->paid_amount      = ($request->paid_amount ?? 0) + ($request->advance_payment ?? 0);
            $purchase->due_amount       = $request->cart_due;
            $purchase->created_by       = Auth::user()->id;
            $purchase->narration        = $request->narration;

            // Optional fields (old system compatible)
            if ($request->has('chart_of_account_id')) {
                $purchase->chart_of_account_id = $request->chart_of_account_id;
            }
            if ($request->has('account_number')) {
                $purchase->account_number = $request->account_number;
            }
            if ($request->has('check_number')) {
                $purchase->check_number = $request->check_number;
            }
            if ($request->has('bank')) {
                $purchase->bank = $request->bank;
            }
            if ($request->has('bank_branch')) {
                $purchase->bank_branch = $request->bank_branch;
            }
            if ($request->has('input_net_total')) {
                $purchase->net_total = $request->input_net_total;
            }

            $purchase->save();
            $purchaseId = $purchase->id;

            // =========================
            // 2. PURCHASE DETAILS + PARTY GROUPING
            // =========================
            $category_id = $request->category_nm;
            $supplier_nm = $request->supplier_nm ?? [];
            $ledger_nm   = $request->ledger_nm   ?? [];
            $products    = $request->product_nm;
            $qty         = $request->qty;
            $unitprice   = $request->unitprice;
            $total       = $request->total;

            $partyTotals = [];


            for ($i = 0; $i < count($products); $i++) {

                $supplierId = $supplier_nm[$i] ?? null;
                $ledgerId   = $ledger_nm[$i]   ?? null;
                $amount     = $total[$i];

                // --- Purchase Detail row ---
                $purchaseDetail                = new PurchasesDetails();
                $purchaseDetail->product_id    = $products[$i];
                $purchaseDetail->category_id   = $category_id[$i];
                $purchaseDetail->project_id    = $request->project_id;
                $purchaseDetail->quantity      = $qty[$i];
                $purchaseDetail->unit_price    = $unitprice[$i];
                $purchaseDetail->total_price   = $amount;
                $purchaseDetail->purchases_id  = $purchaseId;
                $purchaseDetail->date          = $request->date;
                $purchaseDetail->created_by    = Auth::user()->id;


                $purchaseDetail->supplier_id   = !empty($supplierId) ? $supplierId : 0;
                $purchaseDetail->ledger_id     = !empty($ledgerId)   ? $ledgerId   : 0;


                // purchasetype থাকলে সেট করুন (old system)
                if (isset($request->purchasetype[$i])) {
                    $purchaseDetail->purchasetype = $request->purchasetype[$i];
                }
                $purchaseDetail->save();


                if (!empty($supplierId)) {

                    // Supplier থেকে purchase
                    $supplier  = Supplier::find($supplierId);
                    $accountId = $supplier->account_id ?? ($supplier->account->id ?? 0);

                    if ($accountId) {
                        $key = 'supplier_' . $supplierId;

                        if (isset($partyTotals[$key])) {
                            $partyTotals[$key]['amount'] += $amount;
                        } else {
                            $partyTotals[$key] = [
                                'account_id'  => $accountId,
                                'supplier_id' => $supplierId,
                                'ledger_id'   => null,
                                'amount'      => $amount,
                            ];
                        }
                    }
                } elseif (!empty($ledgerId)) {

                    // Customer / Ledger party থেকে purchase
                    // ledger_id সরাসরি chart_of_account id হিসেবে ব্যবহার হচ্ছে
                    $key = 'ledger_' . $ledgerId;

                    if (isset($partyTotals[$key])) {
                        $partyTotals[$key]['amount'] += $amount;
                    } else {
                        $partyTotals[$key] = [
                            'account_id'  => $ledgerId,
                            'supplier_id' => null,
                            'ledger_id'   => $ledgerId,
                            'amount'      => $amount,
                        ];
                    }
                }
            }

            // =========================
            // 3. PURCHASE ORDER UPDATE
            // =========================


            if ($request->purchase_order_id) {
                PurchaseOrder::where('id', $request->purchase_order_id)->update([
                    'approved_by' => Auth::user()->id,
                    'approved_at' => now()->toDateString(),
                    'status'      => 'Complete',
                ]);
            }


            foreach ($partyTotals as $key => $party) {

                if (empty($party['amount']) || $party['amount'] <= 0) continue;

                $ledger = ChartOfAccount::where('id', $party['account_id'])->first();


                if (!$ledger) continue;

                $supId = null;
                $cusId = null;


                switch ($ledger->accountable_type) {
                    case 'App\Models\Supplier':
                        $supId = $ledger->accountable_id;
                        break;

                    case 'App\Models\Customer':
                        $cusId = $ledger->accountable_id;
                        break;
                }

                // dd($ledger, $party['account_id'] , $cusId , $supId);



                $invoice = (new AccountTransaction())->accountInvoice();
                // ---- DEBIT: Purchase A/C (party-tagged) ----
                $debit = AccountTransaction::where([
                    'payment_invoice' => $request->invoice_no,
                    'invoice'       =>   $request->invoice_no,
                    'table_id'      => $purchaseId,
                    'account_id'    => getAccountByUniqueID(22)->id, //purchase
                    'project_id'    => $request->project_id,
                    'supplier_id'   => $supId ?? '',
                    'customer_id'   => $cusId ?? ''
                ])->first();

                $debitAmnt = isset($debit->debit) ? $debit->debit : 0;
                $totalDebit = $debitAmnt + $party['amount'];


                AccountTransaction::updateOrCreate(
                    [
                        'payment_invoice' => $request->invoice_no,
                        'invoice'       =>  $request->invoice_no,
                        'table_id'      => $purchaseId,
                        'account_id'    => getAccountByUniqueID(22)->id,
                        'project_id'    => $request->project_id,
                        'supplier_id'   => $supId ?? '',
                        'customer_id'   => $cusId ?? ''
                    ],
                    [
                        'type' => 1,
                        'branch_id' => $request->branch_id ?? 0,
                        'debit' =>  $totalDebit,
                        'remark' => $request->narration,
                        'created_at' => $request->date,
                        'created_by' => Auth::user()->id,
                    ]
                );

                dd($debit, $debitAmnt,  $totalDebit);

                // ---- CREDIT: Party A/C (supplier / ledger) ----
                $credit = AccountTransaction::where([
                    'payment_invoice' => $request->invoice_no,
                    'invoice'       =>   $request->invoice_no,
                    'table_id'      => $purchaseId,
                    'account_id'    => $party['account_id'],
                    'project_id'    => $request->project_id,
                    'supplier_id'   => $supId ?? '',
                    'customer_id'   => $cusId ?? ''
                ])->first();

                $credit = isset($credit->credit) ? $credit->credit : 0;
                $totalCredit = $credit + $party['amount'];

                AccountTransaction::updateOrCreate(
                    [
                        'payment_invoice' => $request->invoice_no,
                        'invoice'       =>   $invoice,
                        'table_id'      => $purchaseId,
                        'account_id'    => $party['account_id'],
                        'project_id'    => $request->project_id,
                        'supplier_id'   => $supId ?? '',
                        'customer_id'   => $cusId ?? ''
                    ],
                    [
                        'type' => 1,
                        'branch_id' => $request->branch_id ?? 0,
                        'credit' =>  $totalCredit,
                        'created_at' => $request->date,
                        'remark' => $request->narration,
                        'created_by' => Auth::user()->id,
                    ]
                );
            }




            // =========================
            // 6. CASH PAYMENT TRANSACTION (old system compatible)
            // =========================
            if ($request->payment_type == 'cash') {

                $transection             = new Transection();
                $transection->date       = $request->date;
                $transection->account_id = $request->chart_of_account_id;
                $transection->payment_id = $purchaseId;
                $transection->branch_id  = $request->supplier_id ?? 0;
                $transection->type       = 11;
                $transection->note       = $request->note ?? $request->narration;
                $transection->amount     = array_sum($request->total) - ($request->discount ?? 0);
                $transection->credit     = array_sum($request->total) - ($request->discount ?? 0);
                $transection->save();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            dd($e->getMessage(), $e->getLine(), $e->getFile());

            return redirect()->back()->with('error', 'Something went wrong. Please try again.');
        }

        return $purchase;
    }
 */

    public function prstore($request)
    {

        DB::beginTransaction();

        try {

            $invoice_no = $request->invoice_no;

            $exists = Purchases::where('invoice_no', $invoice_no)->select('invoice_no')->exists();

            if ($exists) {
                $lastPurchaseOrder = Purchases::latest('id')->first();
                if ($lastPurchaseOrder) {
                    $nextCode = $lastPurchaseOrder->id + 1;
                } else {
                    $nextCode = 1;
                }
                $invoice_no = 'PV' . str_pad($nextCode, 5, "0", STR_PAD_LEFT);
            }

            $request->branch_id = $request->sub_warehouse_id ?? $request->branch_id;

            // =========================
            // 1. PURCHASE HEADER
            // =========================
            $purchase = new $this->purchases();
            $purchase->invoice_no       = $invoice_no;
            $purchase->date             = $request->date;
            $purchase->purchase_order_id = $request->purchase_order_id;
            $purchase->type             = 'Project';
            $purchase->branch_id        = 0;
            $purchase->project_id       = $request->project_id;
            $purchase->supplier_id      = $request->supplier_id ?? 0;
            $purchase->quantity         = array_sum($request->qty);
            $purchase->purchase_type    = 'Manual';
            // $purchase->subtotal         = array_sum($request->unitprice);
            $purchase->subtotal         = array_sum($request->total);
            $purchase->grand_total      = array_sum($request->total);
            $purchase->status           = 'Pending';
            $purchase->payment_type     = $request->payment_type;
            $purchase->discount         = $request->discount;
            $purchase->paid_amount      = ($request->paid_amount ?? 0) + ($request->advance_payment ?? 0);
            $purchase->due_amount       = $request->cart_due;
            $purchase->created_by       = Auth::user()->id;
            $purchase->narration        = $request->narration;

            // Optional fields (old system compatible)
            if ($request->has('chart_of_account_id')) {
                $purchase->chart_of_account_id = $request->chart_of_account_id;
            }
            if ($request->has('account_number')) {
                $purchase->account_number = $request->account_number;
            }
            if ($request->has('check_number')) {
                $purchase->check_number = $request->check_number;
            }
            if ($request->has('bank')) {
                $purchase->bank = $request->bank;
            }
            if ($request->has('bank_branch')) {
                $purchase->bank_branch = $request->bank_branch;
            }
            if ($request->has('input_net_total')) {
                $purchase->net_total = $request->input_net_total;
            }

            $purchase->save();
            $purchaseId = $purchase->id;

            activity_log(
                'create',
                'menual_purchase',
                $purchase->toArray(),
                [],
                "Menual Purchase created (Invoice: {$request->invoice_no}) — Total: {$purchase->grand_total}, Payment: {$request->payment_type} , "
            );

            // =========================
            // 2. PURCHASE DETAILS + PARTY GROUPING
            // =========================
            $category_id = $request->category_nm;
            $supplier_nm = $request->supplier_nm ?? [];
            $ledger_nm   = $request->ledger_nm   ?? [];
            $products    = $request->product_nm;
            $qty         = $request->qty;
            $unitprice   = $request->unitprice;
            $total       = $request->total;

            $partyTotals = [];


            for ($i = 0; $i < count($products); $i++) {

                $supplierId = $supplier_nm[$i] ?? null;
                $ledgerId   = $ledger_nm[$i]   ?? null;
                $amount     = $total[$i];

                // --- Purchase Detail row ---
                $purchaseDetail                = new PurchasesDetails();
                $purchaseDetail->product_id    = $products[$i];
                $purchaseDetail->category_id   = $category_id[$i];
                $purchaseDetail->project_id    = $request->project_id;
                $purchaseDetail->quantity      = $qty[$i];
                $purchaseDetail->unit_price    = $unitprice[$i];
                $purchaseDetail->total_price   = $amount;
                $purchaseDetail->purchases_id  = $purchaseId;
                $purchaseDetail->date          = $request->date;
                $purchaseDetail->created_by    = Auth::user()->id;


                $purchaseDetail->supplier_id   = !empty($supplierId) ? $supplierId : 0;
                $purchaseDetail->ledger_id     = !empty($ledgerId)   ? $ledgerId   : 0;


                // purchasetype  (old system)
                if (isset($request->purchasetype[$i])) {
                    $purchaseDetail->purchasetype = $request->purchasetype[$i];
                }
                $purchaseDetail->save();


                if (!empty($supplierId)) {

                    // Supplier purchase
                    $supplier  = Supplier::find($supplierId);
                    $accountId = $supplier->account_id ?? ($supplier->account->id ?? 0);

                    if ($accountId) {
                        $key = 'supplier_' . $supplierId;

                        if (isset($partyTotals[$key])) {
                            $partyTotals[$key]['amount'] += $amount;
                        } else {
                            $partyTotals[$key] = [
                                'account_id'  => $accountId,
                                'supplier_id' => $supplierId,
                                'ledger_id'   => null,
                                'amount'      => $amount,
                            ];
                        }
                    }
                } elseif (!empty($ledgerId)) {

                    // ledger_id chart_of_account id 
                    $key = 'ledger_' . $ledgerId;

                    if (isset($partyTotals[$key])) {
                        $partyTotals[$key]['amount'] += $amount;
                    } else {
                        $partyTotals[$key] = [
                            'account_id'  => $ledgerId,
                            'supplier_id' => null,
                            'ledger_id'   => $ledgerId,
                            'amount'      => $amount,
                        ];
                    }
                }
            }

            // =========================
            // 3. PURCHASE ORDER UPDATE
            // =========================


            if ($request->purchase_order_id) {
                PurchaseOrder::where('id', $request->purchase_order_id)->update([
                    'approved_by' => Auth::user()->id,
                    'approved_at' => now()->toDateString(),
                    'status'      => 'Complete',
                ]);
            }

            // foreach ($partyTotals as $key => $party) {

            //     if (empty($party['amount']) || $party['amount'] <= 0) continue;
            //     $ledger = ChartOfAccount::where('id', $party['account_id'])->first();
            //     if (!$ledger) continue;

            //     $supId = null;
            //     $cusId = null;

            //     switch ($ledger->accountable_type) {
            //         case 'App\Models\Supplier':
            //             $supId = $ledger->accountable_id;
            //             $partyType = 'supplier';
            //             break;

            //         case 'App\Models\Customer':
            //             $cusId = $ledger->accountable_id;
            //             $partyType = 'customer';
            //             break;

            //         default:
            //             $partyType = null;
            //     }

            //     // dd($ledger, $party['account_id'] , $cusId , $supId);

            //     $invoice = (new AccountTransaction())->accountInvoice();
            //     // ---- DEBIT: Purchase A/C (party-tagged) ----
            //     $debit = AccountTransaction::where([
            //         'payment_invoice' => $request->invoice_no,
            //         'invoice'       =>  $invoice,
            //         'table_id'      => $purchaseId,
            //         'account_id'    => getAccountByUniqueID(22)->id, //purchase
            //         'project_id'    => $request->project_id,
            //         'supplier_id'   => $supId ?? '',
            //         'customer_id'   => $cusId ?? ''
            //     ])->first();

            //     $debitAmnt = isset($debit->debit) ? $debit->debit : 0;
            //     $totalDebit = $debitAmnt + $party['amount'];


            //     AccountTransaction::updateOrCreate(
            //         [
            //             'payment_invoice' => $request->invoice_no,
            //             'invoice'       =>  $invoice,
            //             'table_id'      => $purchaseId,
            //             'account_id'    => getAccountByUniqueID(22)->id,
            //             'project_id'    => $request->project_id,
            //             'supplier_id'   => $supId ?? '',
            //             'party_type' => $partyType,
            //             'customer_id'   => $cusId ?? ''
            //         ],
            //         [
            //             'type' => 1,
            //             'branch_id' => $request->branch_id ?? 0,
            //             'debit' =>  $totalDebit,
            //             'remark' => $request->narration,
            //             'created_at' => $request->date,
            //             'party_type' => $partyType,
            //             'created_by' => Auth::user()->id,
            //         ]
            //     );

            //     // ---- CREDIT: Party A/C (supplier / ledger) ----
            //     $credit = AccountTransaction::where([
            //         'payment_invoice' => $request->invoice_no,
            //         'invoice'       =>  $invoice,
            //         'table_id'      => $purchaseId,
            //         'account_id'    => $party['account_id'],
            //         'project_id'    => $request->project_id,
            //         'supplier_id'   => $supId ?? '',
            //         'customer_id'   => $cusId ?? ''
            //     ])->first();

            //     $credit = isset($credit->credit) ? $credit->credit : 0;
            //     $totalCredit = $credit + $party['amount'];

            //     AccountTransaction::updateOrCreate(
            //         [
            //             'payment_invoice' => $request->invoice_no,
            //             'invoice'       =>  $invoice,
            //             'table_id'      => $purchaseId,
            //             'account_id'    => $party['account_id'],
            //             'project_id'    => $request->project_id,
            //             'party_type' => $partyType,
            //             'supplier_id'   => $supId ?? '',
            //             'customer_id'   => $cusId ?? ''
            //         ],
            //         [
            //             'type' => 1,
            //             'branch_id' => $request->branch_id ?? 0,
            //             'credit' =>  $totalCredit,
            //             'created_at' => $request->date,
            //             'party_type' => $partyType,
            //             'remark' => $request->narration,
            //             'created_by' => Auth::user()->id,
            //         ]
            //     );
            // }

            // Discount: only single party
            if (count($partyTotals) == 1 && !empty($request->discount)) {
                $k = array_key_first($partyTotals);
                $partyTotals[$k]['amount'] -= $request->discount;
            } elseif (count($partyTotals) > 1) {
                $request->discount = 0;
                $purchase->discount = 0;
                $purchase->save();
            }

            foreach ($partyTotals as $key => $party) {

               

                if (empty($party['amount']) || $party['amount'] <= 0) continue;

                $ledger = ChartOfAccount::where('id', $party['account_id'])->first();
                if (!$ledger) continue;

                $supId = null;
                $cusId = null;
                $partyType = null;

                // Party Type Detection 
                if (!empty($party['supplier_id'])) {
                    $supId = $party['supplier_id'];
                    $partyType = 'supplier';
                } elseif ($ledger->accountable_type == 'App\Models\Supplier') {
                    $supId = $ledger->accountable_id;
                    $partyType = 'supplier';
                } elseif ($ledger->accountable_type == 'App\Models\Customer') {
                    $cusId = $ledger->accountable_id;
                    $partyType = 'customer';
                }

                // $invoice = (new AccountTransaction())->accountInvoice();
                $invoice = $invoice_no;
                // ---- DEBIT: Purchase A/C ----
                AccountTransaction::updateOrCreate(
                    [
                        // 'payment_invoice' => $invoice_no,
                        'invoice'         => $invoice,
                        'table_id'        => $purchaseId,
                        'account_id'      => getAccountByUniqueID(22)->id, // Purchase Account
                        'project_id'      => $request->project_id,
                        'supplier_id'     => $supId ?? '',
                        'customer_id'     => $cusId ?? '',
                    ],
                    [
                        'type'        => 1,
                        'branch_id'   => $request->branch_id ?? 0,
                        'debit'       => $party['amount'],           //  Debit
                        'remark'      => $request->narration,
                        'created_at'  => $request->date,
                        'created_by'  => Auth::user()->id,
                        'party_type'  => $partyType,
                    ]
                );

                // ---- CREDIT: Party A/C (Supplier or Customer) ----
                AccountTransaction::updateOrCreate(
                    [
                        // 'payment_invoice' => $invoice_no,
                        'invoice'         => $invoice,
                        'table_id'        => $purchaseId,
                        'account_id'      => $party['account_id'],
                        'project_id'      => $request->project_id,
                        'supplier_id'     => $supId ?? '',
                        'customer_id'     => $cusId ?? '',
                    ],
                    [
                        'type'        => 1,
                        'branch_id'   => $request->branch_id ?? 0,
                        'credit'      => $party['amount'],           // Credit
                        'remark'      => $request->narration,
                        'created_at'  => $request->date,
                        'created_by'  => Auth::user()->id,
                        'party_type'  => $partyType,
                    ]
                );
            }



            // =========================
            // 6. CASH PAYMENT TRANSACTION (old system compatible)
            // =========================
            if ($request->payment_type == 'cash') {

                $transection             = new Transection();
                $transection->date       = $request->date;
                $transection->account_id = $request->chart_of_account_id;
                $transection->payment_id = $purchaseId;
                $transection->branch_id  = $request->supplier_id ?? 0;
                $transection->type       = 11;
                $transection->note       = $request->note ?? $request->narration;
                $transection->amount     = array_sum($request->total) - ($request->discount ?? 0);
                $transection->credit     = array_sum($request->total) - ($request->discount ?? 0);
                $transection->save();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            dd($e->getMessage(), $e->getLine(), $e->getFile());

            return redirect()->back()->with('error', 'Something went wrong. Please try again.');
        }

        return $purchase;
    }




    // public function pvupdate($request, $id)
    // {
    //     // dd($request->all());
    //     DB::beginTransaction();
    //     try {
    //         $purchase =  $this->purchases::find($id);
    //         $purchase->date = $request->date;
    //         $purchase->purchase_order_id = $request->purchase_order_id;
    //         $purchase->project_id = $request->project_id;
    //         $purchase->supplier_id = $request->supplier_id;
    //         $purchase->quantity = array_sum($request->qty);
    //         $purchase->purchase_type = 'Manual';
    //         $purchase->subtotal = array_sum($request->unitprice);
    //         $purchase->grand_total = array_sum($request->total);
    //         $purchase->status = 'Close';
    //         $purchase->payment_type = $request->payment_type;
    //         $purchase->discount = $request->discount;
    //         $purchase->paid_amount = $request->paid_amount + $request->advance_payment; // payment and advance pay addition
    //         $purchase->due_amount = $request->cart_due;
    //         $purchase->updated_by = Auth::user()->id;
    //         $purchase->narration = $request->narration;

    //         if ($request->has('chart_of_account_id')) {
    //             $purchase->chart_of_account_id = $request->chart_of_account_id;
    //         }
    //         if ($request->has('account_number')) {
    //             $purchase->account_number = $request->account_number;
    //         }
    //         if ($request->has('check_number')) {
    //             $purchase->check_number = $request->check_number;
    //         }
    //         if ($request->has('bank')) {
    //             $purchase->bank = $request->bank;
    //         }
    //         if ($request->has('bank_branch')) {
    //             $purchase->bank_branch = $request->bank_branch;
    //         }
    //         if ($request->has('input_net_total')) {
    //             $purchase->net_total = $request->input_net_total;
    //         }
    //         $purchase->save();
    //         $purchases_id = $purchase->id;

    //         $category_id = $request->category_nm;
    //         $proName = $request->product_nm;
    //         $subtotal = $request->unitprice;
    //         $grand_total = $request->total;
    //         $qty = $request->qty;

    //         PurchasesDetails::where('purchases_id', $id)->forceDelete();

    //         for ($i = 0; $i < count($category_id); $i++) {
    //             $purchaseDetail = new PurchasesDetails();
    //             $purchaseDetail->product_id = $proName[$i];
    //             $purchaseDetail->category_id = $category_id[$i];
    //             $purchaseDetail->quantity = $qty[$i];
    //             $purchaseDetail->purchasetype = $request->purchasetype[$i];
    //             $purchaseDetail->project_id = $request->project_id;
    //             $purchaseDetail->unit_price = $subtotal[$i];
    //             $purchaseDetail->total_price = $grand_total[$i];
    //             $purchaseDetail->purchases_id = $purchases_id;
    //             $purchaseDetail->date = $request->date;
    //             $purchaseDetail->updated_by = Auth::user()->id;
    //             $purchaseDetail->save();
    //         }

    //         supplierLedger::where('purchase_id', $purchases_id)->delete();
    //         AccountTransaction::where('type', 1)->where('table_id', $purchases_id)->delete();
    //         if ($request->payment_type == 'cash' || $request->payment_type == 'check') {
    //             $supplierLedger = new SupplierLedger();
    //             $supplierLedger->date = $request->date;
    //             $supplierLedger->purchase_id = $purchases_id;
    //             $supplierLedger->supplier_id = $request->supplier_id;
    //             $supplierLedger->branch_id =  $request->branch_id ?? 0;
    //             $supplierLedger->account_id =  $request->chart_of_account_id;
    //             $supplierLedger->payment_type = $request->payment_type;
    //             $supplierLedger->debit = array_sum($request->total);
    //             $supplierLedger->created_by = Auth::user()->id;
    //             $supplierLedger->save();

    //             $supplierLedger = new SupplierLedger();
    //             $supplierLedger->date = $request->date;
    //             $supplierLedger->purchase_id = $purchases_id;
    //             $supplierLedger->supplier_id = $request->supplier_id;
    //             $supplierLedger->branch_id =  $request->branch_id ?? 0;
    //             $supplierLedger->account_id =  $request->chart_of_account_id;
    //             $supplierLedger->payment_type = $request->payment_type;
    //             $supplierLedger->credit = $request->paid_amount;
    //             $supplierLedger->created_by = Auth::user()->id;
    //             $supplierLedger->save();

    //             // $invoice = AccountTransaction::accountInvoice();
    //             $invoice = (new AccountTransaction())->accountInvoice();
    //             $transactionPay['invoice'] = $invoice;
    //             $transactionPay['table_id'] = $purchases_id;
    //             $transactionPay['account_id'] = 7; // ->purchase
    //             $transactionPay['type'] = 1;
    //             $transactionPay['branch_id'] = $request->branch_id ?? 0;
    //             $transactionPay['debit'] =  array_sum($request->total);
    //             $transactionPay['remark'] = $request->narration;
    //             $transactionPay['created_by'] = Auth::user()->id;
    //             $transactionPay['supplier_id'] = $request->supplier_id;
    //             AccountTransaction::create($transactionPay);

    //             $transaction['invoice'] = $invoice;
    //             $transaction['table_id'] = $purchases_id;
    //             $transaction['account_id'] = $request->chart_of_account_id;
    //             $transaction['type'] = 1;
    //             $transaction['branch_id'] = $request->branch_id ?? 0;
    //             $transaction['credit'] = $request->paid_amount;
    //             $transaction['remark'] = $request->narration;
    //             $transaction['supplier_id'] = $request->supplier_id;
    //             $transaction['created_by'] = Auth::user()->id;
    //             AccountTransaction::create($transaction);
    //         } else {

    //             $supplierLedger = new SupplierLedger();
    //             $supplierLedger->date = $request->date;
    //             $supplierLedger->purchase_id = $purchases_id;
    //             $supplierLedger->supplier_id = $request->supplier_id;
    //             $supplierLedger->branch_id =  $request->branch_id ?? 0;
    //             $supplierLedger->account_id =  $request->chart_of_account_id;
    //             $supplierLedger->payment_type = $request->payment_type;
    //             $supplierLedger->debit = array_sum($request->total);
    //             $supplierLedger->updated_by = Auth::user()->id;
    //             $supplierLedger->save();

    //             // $invoice = AccountTransaction::accountInvoice();
    //             $invoice = (new AccountTransaction())->accountInvoice();

    //             $transactionPay['invoice'] = $invoice;
    //             $transactionPay['table_id'] = $purchases_id;
    //             $transactionPay['account_id'] = 7; // ->purchase
    //             $transactionPay['type'] = 1;
    //             $transactionPay['branch_id'] = $request->branch_id ?? 0;
    //             $transactionPay['debit'] =  array_sum($request->total);
    //             $transactionPay['remark'] = $request->narration;
    //             $transactionPay['created_by'] = Auth::user()->id;
    //             $transactionPay['supplier_id'] = $request->supplier_id;
    //             $transactionPay['created_at'] = $request->date;
    //             AccountTransaction::create($transactionPay);

    //             $transaction['invoice'] = $invoice;
    //             $transaction['table_id'] = $purchases_id;
    //             $transaction['account_id'] = 14; // account payable
    //             $transaction['type'] = 1;
    //             $transaction['branch_id'] = $request->branch_id ?? 0;
    //             $transaction['credit'] = array_sum($request->total);
    //             $transaction['remark'] = $request->narration;
    //             $transaction['created_by'] = Auth::user()->id;
    //             $transaction['supplier_id'] = $request->supplier_id;
    //             $transaction['created_at'] = $request->date;
    //             AccountTransaction::create($transaction);
    //         }


    //         if ($request->payment_type == 'cash') {
    //             $transection['date'] = $request->date;
    //             $transection['account_id'] = $request->chart_of_account_id;
    //             $transection['payment_id'] = $purchases_id;
    //             $transection['branch_id'] = $request->branch_id;
    //             $transection['type'] =  11;
    //             $transection['note'] = $request->note;
    //             $transection['amount'] =  array_sum($request->total) - $request->discount;
    //             $transection['credit'] = array_sum($request->total) - $request->discount;
    //             Transection::where('payment_id', $purchases_id)->where('type', 11)->update($transection);
    //         }

    //         DB::commit();
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         redirect('inventory-purchase-create')->with('error', 'Something Wrong Please try again');
    //     }
    //     return $purchase;
    // }


    //   public function pvupdate($request, $id)
    // {
    //     // dd($request->all());
    //     DB::beginTransaction();
    //     try {
    //         $purchase =  $this->purchases::find($id);
 
    //         $oldPurchaseData = $purchase->toArray(); // activity log-এর জন্য পুরোনো ডাটা
 
    //         $purchase->date = $request->date;
    //         $purchase->purchase_order_id = $request->purchase_order_id;
    //         $purchase->project_id = $request->project_id;
    //         $purchase->supplier_id = $request->supplier_id ?? 0; // store-এর মতো
    //         $purchase->quantity = array_sum($request->qty);
    //         $purchase->purchase_type = 'Manual';
    //         $purchase->subtotal = array_sum($request->unitprice);
    //         $purchase->grand_total = array_sum($request->total);
    //         $purchase->status = 'Close'; // 
    //         $purchase->payment_type = $request->payment_type;
    //         $purchase->discount = $request->discount;
    //         $purchase->paid_amount = ($request->paid_amount ?? 0) + ($request->advance_payment ?? 0); // payment and advance pay addition
    //         $purchase->due_amount = $request->cart_due;
    //         $purchase->updated_by = Auth::user()->id;
    //         $purchase->narration = $request->narration;
 
    //         if ($request->has('chart_of_account_id')) {
    //             $purchase->chart_of_account_id = $request->chart_of_account_id;
    //         }
          
    //         elseif ($request->filled('accounts')) {
    //             $purchase->chart_of_account_id = $request->accounts;
    //         }
    //         if ($request->has('account_number')) {
    //             $purchase->account_number = $request->account_number;
    //         }
    //         if ($request->has('check_number')) {
    //             $purchase->check_number = $request->check_number;
    //         }
    //         if ($request->has('bank')) {
    //             $purchase->bank = $request->bank;
    //         }
    //         if ($request->has('bank_branch')) {
    //             $purchase->bank_branch = $request->bank_branch;
    //         }
    //         if ($request->has('input_net_total')) {
    //             $purchase->net_total = $request->input_net_total;
    //         }
    //         $purchase->save();
    //         $purchases_id = $purchase->id;
 
           
    //         activity_log(
    //             'update',
    //             'menual_purchase',
    //             $purchase->toArray(),
    //             $oldPurchaseData,
    //             "Menual Purchase updated (Invoice: {$purchase->invoice_no}) — Total: {$purchase->grand_total}, Payment: {$request->payment_type}"
    //         );
           
 
    //         $category_id = $request->category_nm;
    //         $proName = $request->product_nm;
    //         $subtotal = $request->unitprice;
    //         $grand_total = $request->total;
    //         $qty = $request->qty;
 
        
    //         $supplier_nm = $request->supplier_nm ?? [];
    //         $ledger_nm   = $request->ledger_nm   ?? [];
 
    //         // delete-এর আগে পুরোনো detail রেখে দেওয়া হলো — supplier_id, ledger_id, created_by, created_at ফিরিয়ে আনার জন্য
    //         $oldDetails = PurchasesDetails::where('purchases_id', $id)->get()->keyBy('product_id');
 
    //         $partyTotals = [];
            
 
    //         PurchasesDetails::where('purchases_id', $id)->forceDelete();
 
    //         for ($i = 0; $i < count($category_id); $i++) {
 
               
    //             $old        = $oldDetails->get($proName[$i]);
    //             $supplierId = !empty($supplier_nm[$i]) ? $supplier_nm[$i] : ($old->supplier_id ?? 0);
    //             $ledgerId   = !empty($ledger_nm[$i])   ? $ledger_nm[$i]   : ($old->ledger_id   ?? 0);
            
 
    //             $purchaseDetail = new PurchasesDetails();
    //             $purchaseDetail->product_id = $proName[$i];
    //             $purchaseDetail->category_id = $category_id[$i];
    //             $purchaseDetail->quantity = $qty[$i];
          
    //             if (isset($request->purchasetype[$i])) { // store-এর মতো isset চেক
    //                 $purchaseDetail->purchasetype = $request->purchasetype[$i];
    //             }
                
    //             $purchaseDetail->project_id = $request->project_id;
    //             $purchaseDetail->unit_price = $subtotal[$i];
    //             $purchaseDetail->total_price = $grand_total[$i];
    //             $purchaseDetail->purchases_id = $purchases_id;
    //             $purchaseDetail->date = $request->date;
    //             $purchaseDetail->updated_by = Auth::user()->id;
 
             
    //             $purchaseDetail->supplier_id = $supplierId;
    //             $purchaseDetail->ledger_id   = $ledgerId;
    //             $purchaseDetail->created_by  = $old->created_by ?? Auth::user()->id;
    //             if ($old && $old->created_at) {
    //                 $purchaseDetail->created_at = $old->created_at;
    //             }
                
 
    //             $purchaseDetail->save();
 
               
    //             $amount = $grand_total[$i];
 
    //             if (!empty($supplierId)) {
 
    //                 $supplier  = Supplier::find($supplierId);
    //                 $accountId = $supplier->account_id ?? ($supplier->account->id ?? 0);
 
    //                 if ($accountId) {
    //                     $key = 'supplier_' . $supplierId;
 
    //                     if (isset($partyTotals[$key])) {
    //                         $partyTotals[$key]['amount'] += $amount;
    //                     } else {
    //                         $partyTotals[$key] = [
    //                             'account_id'  => $accountId,
    //                             'supplier_id' => $supplierId,
    //                             'ledger_id'   => null,
    //                             'amount'      => $amount,
    //                         ];
    //                     }
    //                 }
    //             } elseif (!empty($ledgerId)) {
 
    //                 $key = 'ledger_' . $ledgerId;
 
    //                 if (isset($partyTotals[$key])) {
    //                     $partyTotals[$key]['amount'] += $amount;
    //                 } else {
    //                     $partyTotals[$key] = [
    //                         'account_id'  => $ledgerId,
    //                         'supplier_id' => null,
    //                         'ledger_id'   => $ledgerId,
    //                         'amount'      => $amount,
    //                     ];
    //                 }
    //             }
                
    //         }
 
    //         supplierLedger::where('purchase_id', $purchases_id)->delete();
           
    //         AccountTransaction::where('type', 1)->where('table_id', $purchases_id)->delete();
 
           
    //         foreach ($partyTotals as $key => $party) {
 
    //             if (empty($party['amount']) || $party['amount'] <= 0) continue;
 
    //             $ledger = ChartOfAccount::where('id', $party['account_id'])->first();
    //             if (!$ledger) continue;
 
    //             $supId = null;
    //             $cusId = null;
    //             $partyType = null;
 
    //             // Party Type Detection
    //             if (!empty($party['supplier_id'])) {
    //                 $supId = $party['supplier_id'];
    //                 $partyType = 'supplier';
    //             } elseif ($ledger->accountable_type == 'App\Models\Supplier') {
    //                 $supId = $ledger->accountable_id;
    //                 $partyType = 'supplier';
    //             } elseif ($ledger->accountable_type == 'App\Models\Customer') {
    //                 $cusId = $ledger->accountable_id;
    //                 $partyType = 'customer';
    //             }
 
    //             $invoice = $purchase->invoice_no;
 
    //             // ---- DEBIT: Purchase A/C ----
    //             AccountTransaction::updateOrCreate(
    //                 [
    //                     'invoice'         => $invoice,
    //                     'table_id'        => $purchases_id,
    //                     'account_id'      => getAccountByUniqueID(22)->id, // Purchase Account
    //                     'project_id'      => $request->project_id,
    //                     'supplier_id'     => $supId ?? '',
    //                     'customer_id'     => $cusId ?? '',
    //                 ],
    //                 [
    //                     'type'        => 1,
    //                     'branch_id'   => $request->branch_id ?? 0,
    //                     'debit'       => $party['amount'],
    //                     'remark'      => $request->narration,
    //                     'created_at'  => $request->date,
    //                     'created_by'  => Auth::user()->id,
    //                     'party_type'  => $partyType,
    //                 ]
    //             );
 
    //             // ---- CREDIT: Party A/C (Supplier or Customer) ----
    //             AccountTransaction::updateOrCreate(
    //                 [
    //                     'invoice'         => $invoice,
    //                     'table_id'        => $purchases_id,
    //                     'account_id'      => $party['account_id'],
    //                     'project_id'      => $request->project_id,
    //                     'supplier_id'     => $supId ?? '',
    //                     'customer_id'     => $cusId ?? '',
    //                 ],
    //                 [
    //                     'type'        => 1,
    //                     'branch_id'   => $request->branch_id ?? 0,
    //                     'credit'      => $party['amount'],
    //                     'remark'      => $request->narration,
    //                     'created_at'  => $request->date,
    //                     'created_by'  => Auth::user()->id,
    //                     'party_type'  => $partyType,
    //                 ]
    //             );
    //         }
    //         // <<< END FIX
 
    //         /* ===== OLD (replaced by the FIX block above) =====
    //         if ($request->payment_type == 'cash' || $request->payment_type == 'check') {
    //             $supplierLedger = new SupplierLedger();
    //             $supplierLedger->date = $request->date;
    //             $supplierLedger->purchase_id = $purchases_id;
    //             $supplierLedger->supplier_id = $request->supplier_id;
    //             $supplierLedger->branch_id =  $request->branch_id ?? 0;
    //             $supplierLedger->account_id =  $request->chart_of_account_id;
    //             $supplierLedger->payment_type = $request->payment_type;
    //             $supplierLedger->debit = array_sum($request->total);
    //             $supplierLedger->created_by = Auth::user()->id;
    //             $supplierLedger->save();
 
    //             $supplierLedger = new SupplierLedger();
    //             $supplierLedger->date = $request->date;
    //             $supplierLedger->purchase_id = $purchases_id;
    //             $supplierLedger->supplier_id = $request->supplier_id;
    //             $supplierLedger->branch_id =  $request->branch_id ?? 0;
    //             $supplierLedger->account_id =  $request->chart_of_account_id;
    //             $supplierLedger->payment_type = $request->payment_type;
    //             $supplierLedger->credit = $request->paid_amount;
    //             $supplierLedger->created_by = Auth::user()->id;
    //             $supplierLedger->save();
 
    //             // $invoice = AccountTransaction::accountInvoice();
    //             $invoice = (new AccountTransaction())->accountInvoice();
    //             $transactionPay['invoice'] = $invoice;
    //             $transactionPay['table_id'] = $purchases_id;
    //             $transactionPay['account_id'] = 7; // ->purchase
    //             $transactionPay['type'] = 1;
    //             $transactionPay['branch_id'] = $request->branch_id ?? 0;
    //             $transactionPay['debit'] =  array_sum($request->total);
    //             $transactionPay['remark'] = $request->narration;
    //             $transactionPay['created_by'] = Auth::user()->id;
    //             $transactionPay['supplier_id'] = $request->supplier_id;
    //             AccountTransaction::create($transactionPay);
 
    //             $transaction['invoice'] = $invoice;
    //             $transaction['table_id'] = $purchases_id;
    //             $transaction['account_id'] = $request->chart_of_account_id;
    //             $transaction['type'] = 1;
    //             $transaction['branch_id'] = $request->branch_id ?? 0;
    //             $transaction['credit'] = $request->paid_amount;
    //             $transaction['remark'] = $request->narration;
    //             $transaction['supplier_id'] = $request->supplier_id;
    //             $transaction['created_by'] = Auth::user()->id;
    //             AccountTransaction::create($transaction);
    //         } else {
 
    //             $supplierLedger = new SupplierLedger();
    //             $supplierLedger->date = $request->date;
    //             $supplierLedger->purchase_id = $purchases_id;
    //             $supplierLedger->supplier_id = $request->supplier_id;
    //             $supplierLedger->branch_id =  $request->branch_id ?? 0;
    //             $supplierLedger->account_id =  $request->chart_of_account_id;
    //             $supplierLedger->payment_type = $request->payment_type;
    //             $supplierLedger->debit = array_sum($request->total);
    //             $supplierLedger->updated_by = Auth::user()->id;
    //             $supplierLedger->save();
 
    //             // $invoice = AccountTransaction::accountInvoice();
    //             $invoice = (new AccountTransaction())->accountInvoice();
 
    //             $transactionPay['invoice'] = $invoice;
    //             $transactionPay['table_id'] = $purchases_id;
    //             $transactionPay['account_id'] = 7; // ->purchase
    //             $transactionPay['type'] = 1;
    //             $transactionPay['branch_id'] = $request->branch_id ?? 0;
    //             $transactionPay['debit'] =  array_sum($request->total);
    //             $transactionPay['remark'] = $request->narration;
    //             $transactionPay['created_by'] = Auth::user()->id;
    //             $transactionPay['supplier_id'] = $request->supplier_id;
    //             $transactionPay['created_at'] = $request->date;
    //             AccountTransaction::create($transactionPay);
 
    //             $transaction['invoice'] = $invoice;
    //             $transaction['table_id'] = $purchases_id;
    //             $transaction['account_id'] = 14; // account payable
    //             $transaction['type'] = 1;
    //             $transaction['branch_id'] = $request->branch_id ?? 0;
    //             $transaction['credit'] = array_sum($request->total);
    //             $transaction['remark'] = $request->narration;
    //             $transaction['created_by'] = Auth::user()->id;
    //             $transaction['supplier_id'] = $request->supplier_id;
    //             $transaction['created_at'] = $request->date;
    //             AccountTransaction::create($transaction);
    //         }
    //         ===== END OLD ===== */
 
    //         // >>> FIX
    //         // Cash payment Transection — store-এর মতোই। আগে শুধু update() ছিল, তাই due→cash করলে কিছুই তৈরি হতো না,
    //         // আর cash→due করলে পুরোনোটি থেকে যেত।
    //         if ($request->payment_type == 'cash') {
    //             $cashAmount = array_sum($request->total) - ($request->discount ?? 0);
 
    //             $transection = Transection::where('payment_id', $purchases_id)->where('type', 11)->first() ?? new Transection();
    //             $transection->date       = $request->date;
    //             $transection->account_id = $request->chart_of_account_id ?? $request->accounts ?? $purchase->chart_of_account_id;
    //             $transection->payment_id = $purchases_id;
    //             $transection->branch_id  = $request->supplier_id ?? 0; // TODO-CONFIRM: store-এও branch_id-তে supplier_id বসানো হয়
    //             $transection->type       = 11;
    //             $transection->note       = $request->note ?? $request->narration;
    //             $transection->amount     = $cashAmount;
    //             $transection->credit     = $cashAmount;
    //             $transection->save();
    //         } else {
    //             Transection::where('payment_id', $purchases_id)->where('type', 11)->delete();
    //         }
            
 
    //         DB::commit();
    //     } catch (\Exception $e) {
    //         DB::rollback();
           
    //         \Log::error('pvupdate failed: ' . $e->getMessage(), ['line' => $e->getLine(), 'file' => $e->getFile()]);
    //         return redirect()->back()->with('error', 'Something Wrong Please try again');
           
    //     }
    //     return $purchase;
    // }


     public function pvupdate($request, $id)
    {
       

        DB::beginTransaction();
        try {
            $purchase =  $this->purchases::find($id);

            $oldPurchaseData = $purchase->toArray(); // activity log

            $purchase->date = $request->date;
            $purchase->purchase_order_id = $request->purchase_order_id;
            $purchase->project_id = $request->project_id;
            $purchase->supplier_id = $request->supplier_id ?? 0; // store
            $purchase->quantity = array_sum($request->qty);
            $purchase->purchase_type = 'Manual';
            $purchase->subtotal = array_sum($request->total); // FIX: unitprice-
            $purchase->grand_total = array_sum($request->total);
            // $purchase->status = 'Close'; // FIX: edit-এ status 
            $purchase->payment_type = $request->payment_type;
            $purchase->discount = $request->discount;
            $purchase->paid_amount = ($request->paid_amount ?? 0) + ($request->advance_payment ?? 0); // payment and advance pay addition
            $purchase->due_amount = $request->cart_due;
            $purchase->updated_by = Auth::user()->id;
            $purchase->narration = $request->narration;

            if ($request->has('chart_of_account_id')) {
                $purchase->chart_of_account_id = $request->chart_of_account_id;
            } elseif ($request->filled('accounts')) {
                $purchase->chart_of_account_id = $request->accounts;
            }
            if ($request->has('account_number')) {
                $purchase->account_number = $request->account_number;
            }
            if ($request->has('check_number')) {
                $purchase->check_number = $request->check_number;
            }
            if ($request->has('bank')) {
                $purchase->bank = $request->bank;
            }
            if ($request->has('bank_branch')) {
                $purchase->bank_branch = $request->bank_branch;
            }
            if ($request->has('input_net_total')) {
                $purchase->net_total = $request->input_net_total;
            }
            $purchase->save();
            $purchases_id = $purchase->id;

            activity_log(
                'update',
                'menual_purchase',
                $purchase->toArray(),
                $oldPurchaseData,
                "Menual Purchase updated (Invoice: {$purchase->invoice_no}) — Total: {$purchase->grand_total}, Payment: {$request->payment_type}"
            );

            $category_id = $request->category_nm;
            $proName = $request->product_nm;
            $subtotal = $request->unitprice;
            $grand_total = $request->total;
            $qty = $request->qty;

            $supplier_nm = $request->supplier_nm ?? [];
            $ledger_nm   = $request->ledger_nm   ?? [];

            // delete-এর আগে পুরোনো detail রেখে দেওয়া হলো — supplier_id, ledger_id, created_by, created_at ফিরিয়ে আনার জন্য
            $oldDetails = PurchasesDetails::where('purchases_id', $id)->get()->keyBy('product_id');

            $partyTotals = [];

            PurchasesDetails::where('purchases_id', $id)->forceDelete();

            for ($i = 0; $i < count($category_id); $i++) {

                $old        = $oldDetails->get($proName[$i]);
                $supplierId = !empty($supplier_nm[$i]) ? $supplier_nm[$i] : ($old->supplier_id ?? 0);
                $ledgerId   = !empty($ledger_nm[$i])   ? $ledger_nm[$i]   : ($old->ledger_id   ?? 0);

                $purchaseDetail = new PurchasesDetails();
                $purchaseDetail->product_id = $proName[$i];
                $purchaseDetail->category_id = $category_id[$i];
                $purchaseDetail->quantity = $qty[$i];

                if (isset($request->purchasetype[$i])) { // store- isset 
                    $purchaseDetail->purchasetype = $request->purchasetype[$i];
                }

                $purchaseDetail->project_id = $request->project_id;
                $purchaseDetail->unit_price = $subtotal[$i];
                $purchaseDetail->total_price = $grand_total[$i];
                $purchaseDetail->purchases_id = $purchases_id;
                $purchaseDetail->date = $request->date;
                $purchaseDetail->updated_by = Auth::user()->id;

                $purchaseDetail->supplier_id = $supplierId;
                $purchaseDetail->ledger_id   = $ledgerId;
                $purchaseDetail->created_by  = $old->created_by ?? Auth::user()->id;
                if ($old && $old->created_at) {
                    $purchaseDetail->created_at = $old->created_at;
                }

                $purchaseDetail->save();

                $amount = $grand_total[$i];

                if (!empty($supplierId)) {

                    $supplier  = Supplier::find($supplierId);
                    $accountId = $supplier->account_id ?? ($supplier->account->id ?? 0);

                    if ($accountId) {
                        $key = 'supplier_' . $supplierId;

                        if (isset($partyTotals[$key])) {
                            $partyTotals[$key]['amount'] += $amount;
                        } else {
                            $partyTotals[$key] = [
                                'account_id'  => $accountId,
                                'supplier_id' => $supplierId,
                                'ledger_id'   => null,
                                'amount'      => $amount,
                            ];
                        }
                    }
                } elseif (!empty($ledgerId)) {

                    $key = 'ledger_' . $ledgerId;

                    if (isset($partyTotals[$key])) {
                        $partyTotals[$key]['amount'] += $amount;
                    } else {
                        $partyTotals[$key] = [
                            'account_id'  => $ledgerId,
                            'supplier_id' => null,
                            'ledger_id'   => $ledgerId,
                            'amount'      => $amount,
                        ];
                    }
                }
            }

            // FIX: supplier payment-এর Collect row একই table-এ থাকে, edit-এ মুছলে payment হারাবে
            // supplierLedger::where('purchase_id', $purchases_id)->delete();

            // FIX: পুরোনো row type 1 আর 'purchase' দুটোই থাকতে পারে, দুটোই মুছতে হবে
            AccountTransaction::whereIn('type', ['purchase', 1])->where('table_id', $purchases_id)->delete();

                // Discount: only single party
                // if (count($partyTotals) == 1 && !empty($request->discount)) {
                //     $k = array_key_first($partyTotals);
                //     $partyTotals[$k]['amount'] -= $request->discount;
                // } elseif (count($partyTotals) > 1) {
                //     $request->discount = 0;
                //     $purchase->discount = 0;
                //     $purchase->save();
                // }

                $partyKeys = [];
            foreach (($request->supplier_nm ?? []) as $i => $sid) {
                $lid = $request->ledger_nm[$i] ?? 0;
                $partyKeys[] = !empty($sid) ? 's' . $sid : 'l' . $lid;
            }
            $partyCount = count(array_unique(array_filter($partyKeys, function ($v) {
                return $v !== 's0' && $v !== 'l0' && $v !== 'l';
            })));

            if ($partyCount == 1 && count($partyTotals) == 1 && !empty($request->discount)) {
                $k = array_key_first($partyTotals);
                $partyTotals[$k]['amount'] -= $request->discount;
            } elseif ($partyCount > 1 || count($partyTotals) > 1) {
                $request->discount = 0;
                $purchase->discount = 0;
                $purchase->save();
            }

            foreach ($partyTotals as $key => $party) {

                if (empty($party['amount']) || $party['amount'] <= 0) continue;

                $ledger = ChartOfAccount::where('id', $party['account_id'])->first();
                if (!$ledger) continue;

                $supId = null;
                $cusId = null;
                $partyType = null;

                // Party Type Detection
                if (!empty($party['supplier_id'])) {
                    $supId = $party['supplier_id'];
                    $partyType = 'supplier';
                } elseif ($ledger->accountable_type == 'App\Models\Supplier') {
                    $supId = $ledger->accountable_id;
                    $partyType = 'supplier';
                } elseif ($ledger->accountable_type == 'App\Models\Customer') {
                    $cusId = $ledger->accountable_id;
                    $partyType = 'customer';
                }

                $invoice = $purchase->invoice_no;

                // ---- DEBIT: Purchase A/C ----
                AccountTransaction::updateOrCreate(
                    [
                        'invoice'         => $invoice,
                        'table_id'        => $purchases_id,
                        'account_id'      => getAccountByUniqueID(22)->id, // Purchase Account
                        'project_id'      => $request->project_id,
                        'supplier_id'     => $supId ?? '',
                        'customer_id'     => $cusId ?? '',
                    ],
                    [
                        'type'         => 'purchase', 
                        'branch_id'    => $request->branch_id ?? 0,
                        'debit'        => $party['amount'],
                        'remark'       => $request->narration,
                        'voucher_date' => $request->date, // FIX: date বসবে
                        'created_at'   => $request->date,
                        'created_by'   => Auth::user()->id,
                        'party_type'   => $partyType,
                    ]
                );

                // ---- CREDIT: Party A/C (Supplier or Customer) ----
                AccountTransaction::updateOrCreate(
                    [
                        'invoice'         => $invoice,
                        'table_id'        => $purchases_id,
                        'account_id'      => $party['account_id'],
                        'project_id'      => $request->project_id,
                        'supplier_id'     => $supId ?? '',
                        'customer_id'     => $cusId ?? '',
                    ],
                    [
                        'type'         => 'purchase', 
                        'branch_id'    => $request->branch_id ?? 0,
                        'credit'       => $party['amount'],
                        'remark'       => $request->narration,
                        'voucher_date' => $request->date, 
                        'created_at'   => $request->date,
                        'created_by'   => Auth::user()->id,
                        'party_type'   => $partyType,
                    ]
                );
            }

            if ($request->payment_type == 'cash') {
                $cashAmount = array_sum($request->total) - ($request->discount ?? 0);

                $transection = Transection::where('payment_id', $purchases_id)->where('type', 11)->first() ?? new Transection();
                $transection->date       = $request->date;
                $transection->account_id = $request->chart_of_account_id ?? $request->accounts ?? $purchase->chart_of_account_id;
                $transection->payment_id = $purchases_id;
                $transection->branch_id  = $request->supplier_id ?? 0; // TODO-CONFIRM: store-এও branch_id-তে supplier_id বসানো হয়
                $transection->type       = 11;
                $transection->note       = $request->note ?? $request->narration;
                $transection->amount     = $cashAmount;
                $transection->credit     = $cashAmount;
                $transection->save();
            } else {
                Transection::where('payment_id', $purchases_id)->where('type', 11)->delete();
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();

            \Log::error('pvupdate failed: ' . $e->getMessage(), ['line' => $e->getLine(), 'file' => $e->getFile()]);
            return redirect()->back()->with('error', 'Something Wrong Please try again');
        }
        return $purchase;
    }

    // public function update($request, $id)
    // {

    //     dd($request->all());

    //     DB::beginTransaction();
    //     try {
    //         $purchase = $this->purchases::findOrFail($id);

    //         $purchase->date = $request->date;
    //         $purchase->branch_id = $request->branch_id;
    //         $purchase->ledger_id = $request->ledger_id;
    //         $purchase->supplier_id = $request->supplier_id;
    //         $purchase->quantity = array_sum($request->qty);
    //         $purchase->subtotal = array_sum($request->unitprice);
    //         $purchase->grand_total = array_sum($request->total);
    //         $purchase->payment_type = $request->payment_type;
    //         $purchase->discount = $request->discount;
    //         $purchase->paid_amount = $request->paid_amount;
    //         $purchase->due_amount = $request->cart_due;
    //         $purchase->created_by = Auth::user()->id;
    //         $purchase->narration = $request->narration;


    //         if ($request->has('chart_of_account_id')) {
    //             $purchase->chart_of_account_id = $request->chart_of_account_id;
    //         }
    //         if ($request->has('account_number')) {
    //             $purchase->account_number = $request->account_number;
    //         }
    //         if ($request->has('check_number')) {
    //             $purchase->check_number = $request->check_number;
    //         }
    //         if ($request->has('bank')) {
    //             $purchase->bank = $request->bank;
    //         }
    //         if ($request->has('bank_branch')) {
    //             $purchase->bank_branch = $request->bank_branch;
    //         }
    //         if ($request->has('input_net_total')) {
    //             $purchase->net_total = $request->input_net_total;
    //         }


    //         $purchase->save();
    //         $purchases_id = $purchase->id;


    //         $category_id = $request->catName;
    //         $oldproName =  $request->oldproName;
    //         $oldqty =  $request->oldqty;
    //         $proName = $request->proName;
    //         $subtotal = $request->unitprice;
    //         $grand_total = $request->total;
    //         $qty = $request->qty;

    //         for ($w = 0; $w < count($oldproName); $w++) {
    //             // echo $oldproName[$i];
    //             $mywhereCondition = array(
    //                 'branch_id' => $request->old_branch_id,
    //                 'product_id' => $oldproName[$w],
    //                 'type' => 'Branch',
    //             );

    //             $oldstockupdate = StockSummary::where($mywhereCondition)->first();
    //             // dd($oldstockupdate);

    //             DB::table('stock_summaries')
    //                 ->where($mywhereCondition)
    //                 ->update(
    //                     ['quantity' => ($oldstockupdate->quantity ?? 0) - $oldqty[$w]],
    //                 );
    //         }

    //         PurchasesDetails::where('purchases_id', $purchase->id)->forceDelete();
    //         Stock::where('general_id', $purchase->id)->where('status', 'Purchase')->forceDelete();

    //         for ($i = 0; $i < count($category_id); $i++) {
    //             $purchaseDetail = new PurchasesDetails();
    //             $purchaseDetail->product_id = $proName[$i];
    //             $purchaseDetail->quantity = $qty[$i];
    //             $purchaseDetail->purchasetype = $request->purchasetype[$i];
    //             $purchaseDetail->branch_id = $request->branch_id;
    //             $purchaseDetail->unit_price = $subtotal[$i];
    //             $purchaseDetail->total_price = $grand_total[$i];
    //             $purchaseDetail->purchases_id = $purchases_id;
    //             $purchaseDetail->date = $request->date;
    //             $purchaseDetail->created_by = Auth::user()->id;
    //             $purchaseDetail->save();

    //             $stock = new Stock();
    //             $stock->product_id = $proName[$i];
    //             $stock->quantity = $qty[$i];
    //             $stock->branch_id = $request->branch_id;
    //             $stock->unit_price = $subtotal[$i];
    //             $stock->total_price = $grand_total[$i];
    //             $stock->general_id = $purchases_id;
    //             $stock->date = $request->date;
    //             $stock->status = 'Purchase';
    //             $stock->created_by = Auth::user()->id;
    //             $stock->save();

    //             $existingCheck = StockSummary::where('product_id', $proName[$i])->where('branch_id', $request->branch_id)->where('purchasetype', $request->purchasetype[$i])->where('type', 'Branch')->first();

    //             if (!empty($existingCheck) && $existingCheck->quantity >= 0) :
    //                 $newQty = $existingCheck->quantity + $qty[$i];
    //                 StockSummary::where('product_id', $proName[$i])->where('branch_id', $request->branch_id)->where('purchasetype', $request->purchasetype[$i])->where('type', 'Branch')->update(array('quantity' => $newQty));
    //             else :
    //                 $stockSummary = new StockSummary();
    //                 $stockSummary->branch_id = $request->branch_id;
    //                 $stockSummary->product_id = $proName[$i];
    //                 $stockSummary->purchasetype = $request->purchasetype[$i];
    //                 $stockSummary->quantity = $qty[$i];
    //                 $stockSummary->type = 'Branch';
    //                 $stockSummary->save();
    //             endif;
    //         }

    //         supplierLedger::where('purchase_id', $purchases_id)->delete();
    //         AccountTransaction::where('table_id', $purchases_id)->where('type', 1)->delete();

    //         // $invoice = AccountTransaction::accountInvoice();
    //         $invoice = (new AccountTransaction())->accountInvoice();

    //         $transactionPay['payment_invoice'] = null;
    //         $transactionPay['invoice'] = $purchase->invoice_no;
    //         $transactionPay['table_id'] = $purchases_id;
    //         $transactionPay['account_id'] = getAccountByUniqueID(22)->id; // ->purchase
    //         $transactionPay['type'] = 1;
    //         $transactionPay['branch_id'] = $request->branch_id ?? 0;
    //         $transactionPay['debit'] =  array_sum($request->total);
    //         $transactionPay['remark'] = $request->narration;
    //         $transactionPay['created_by'] = Auth::user()->id;
    //         $transactionPay['supplier_id'] = $request->supplier_id ?? 0;
    //         $transactionPay['created_at'] = $request->date;
    //         AccountTransaction::create($transactionPay);

    //         $transaction['payment_invoice'] = null;
    //         $transaction['invoice'] = $purchase->invoice_no;
    //         $transaction['table_id'] = $purchases_id;
    //         $transaction['account_id'] = $request->ledger_id; // account payable
    //         $transaction['type'] = 1;
    //         $transaction['branch_id'] = $request->branch_id ?? 0;
    //         $transaction['credit'] = (array_sum($request->total));
    //         $transaction['remark'] = $request->narration;
    //         $transaction['created_by'] = Auth::user()->id;
    //         $transaction['supplier_id'] = $request->supplier_id ?? 0;
    //         $transaction['created_at'] = $request->date;
    //         AccountTransaction::create($transaction);

    //         DB::commit();
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         dd($e->getMessage(), $e->getLine());
    //         redirect('inventory-purchase-create')->with('error', 'Something Wrong Please try again' . $e->getMessage());
    //     }
    //     return $purchase;
    // }

    // public function update($request, $id)
    // {

    

    //     DB::beginTransaction();
    //     try {
    //         $purchase = $this->purchases::findOrFail($id);

    //         // $branch_id = $request->branch_id; //new add
    //         // $request->branch_id = $request->sub_warehouse_id ?? $request->branch_id; //new add

    //         $purchase->date = $request->date;
    //         $purchase->branch_id = $request->branch_id;
    //         $purchase->warehouse_id = $request->sub_warehouse_id ?? null;
    //         $purchase->ledger_id = $request->ledger_id;
    //         $purchase->supplier_id = $request->supplier_id;
    //         $purchase->quantity = array_sum($request->qty);
    //         $purchase->subtotal = array_sum($request->unitprice);
    //         $purchase->grand_total = array_sum($request->total);
    //         $purchase->payment_type = $request->payment_type;
    //         $purchase->discount = $request->discount;
    //         $purchase->paid_amount = $request->paid_amount;
    //         $purchase->due_amount = $request->cart_due;
    //         $purchase->created_by = Auth::user()->id;
    //         $purchase->narration = $request->narration;


    //         if ($request->has('chart_of_account_id')) {
    //             $purchase->chart_of_account_id = $request->chart_of_account_id;
    //         }
    //         if ($request->has('account_number')) {
    //             $purchase->account_number = $request->account_number;
    //         }
    //         if ($request->has('check_number')) {
    //             $purchase->check_number = $request->check_number;
    //         }
    //         if ($request->has('bank')) {
    //             $purchase->bank = $request->bank;
    //         }
    //         if ($request->has('bank_branch')) {
    //             $purchase->bank_branch = $request->bank_branch;
    //         }
    //         if ($request->has('input_net_total')) {
    //             $purchase->net_total = $request->input_net_total;
    //         }


    //         $purchase->save();
    //         $purchases_id = $purchase->id;


    //         $category_id = $request->catName;
    //         $oldproName =  $request->oldproName;
    //         $oldqty =  $request->oldqty;
    //         $proName = $request->proName;
    //         $subtotal = $request->unitprice;
    //         $grand_total = $request->total;
    //         $qty = $request->qty;

    //         for ($w = 0; $w < count($oldproName); $w++) {
    //             // echo $oldproName[$i];
    //             $mywhereCondition = array(
    //                 'branch_id' => $request->branch_id,
    //                 'warehouse_id' => $request->sub_warehouse_id,
    //                 'product_id' => $oldproName[$w],
    //                 'type' => 'Branch',
    //             );

    //             $oldstockupdate = StockSummary::where($mywhereCondition)->first();


    //             DB::table('stock_summaries')
    //                 ->where($mywhereCondition)
    //                 ->update(
    //                     ['quantity' => ($oldstockupdate->quantity ?? 0) - $oldqty[$w]],
    //                 );
    //         }

    //         PurchasesDetails::where('purchases_id', $purchase->id)->forceDelete();
    //         Stock::where('general_id', $purchase->id)->where('status', 'Purchase')->forceDelete();

    //         for ($i = 0; $i < count($category_id); $i++) {
    //             $purchaseDetail = new PurchasesDetails();
    //             $purchaseDetail->product_id = $proName[$i];
    //             $purchaseDetail->quantity = $qty[$i];
    //             $purchaseDetail->purchasetype = $request->purchasetype[$i];
    //             $purchaseDetail->branch_id = $request->branch_id;
    //             $purchaseDetail->warehouse_id = $request->sub_warehouse_id ?? null;
    //             $purchaseDetail->unit_price = $subtotal[$i];
    //             $purchaseDetail->total_price = $grand_total[$i];
    //             $purchaseDetail->purchases_id = $purchases_id;
    //             $purchaseDetail->date = $request->date;
    //             $purchaseDetail->created_by = Auth::user()->id;
    //             $purchaseDetail->save();

    //             $stock = new Stock();
    //             $stock->product_id = $proName[$i];
    //             $stock->quantity = $qty[$i];
    //             $stock->branch_id = $request->branch_id;
    //             $stock->warehouse_id = $request->sub_warehouse_id ?? null;
    //             $stock->unit_price = $subtotal[$i];
    //             $stock->total_price = $grand_total[$i];
    //             $stock->general_id = $purchases_id;
    //             $stock->date = $request->date;
    //             $stock->status = 'Purchase';
    //             $stock->created_by = Auth::user()->id;
    //             $stock->warehouse_id = $request->sub_warehouse_id ?? null;
    //             $stock->save();

    //             $existingCheck = StockSummary::where('product_id', $proName[$i])->where('branch_id', $request->branch_id)->where('warehouse_id', $request->sub_warehouse_id)->where('purchasetype', $request->purchasetype[$i])->where('type', 'Branch')->first();

    //             if (!empty($existingCheck) && $existingCheck->quantity >= 0) :
    //                 $newQty = $existingCheck->quantity + $qty[$i];
    //                 StockSummary::where('product_id', $proName[$i])->where('branch_id', $request->branch_id)->where('warehouse_id', $request->sub_warehouse_id)->where('purchasetype', $request->purchasetype[$i])->where('type', 'Branch')
    //                     ->update([
    //                         'quantity' => $newQty,
    //                         'warehouse_id' => $request->sub_warehouse_id ?? null,
    //                     ]);
    //             else :
    //                 $stockSummary = new StockSummary();
    //                 $stockSummary->branch_id = $request->branch_id;
    //                 $stockSummary->warehouse_id = $request->sub_warehouse_id ?? null;
    //                 $stockSummary->product_id = $proName[$i];
    //                 $stockSummary->purchasetype = $request->purchasetype[$i];
    //                 $stockSummary->quantity = $qty[$i];
    //                 $stockSummary->type = 'Branch';
    //                 $stockSummary->save();
    //             endif;
    //         }

    //         supplierLedger::where('purchase_id', $purchases_id)->delete();
    //         AccountTransaction::where('table_id', $purchases_id)->where('type', 1)->delete();

    //         // $invoice = AccountTransaction::accountInvoice();
    //         // $invoice = (new AccountTransaction())->accountInvoice();

    //         $transactionPay['payment_invoice'] = null;
    //         $transactionPay['invoice'] = $purchase->invoice_no;
    //         $transactionPay['table_id'] = $purchases_id;
    //         $transactionPay['account_id'] = getAccountByUniqueID(22)->id; // ->purchase
    //         $transactionPay['type'] = 1;
    //         $transactionPay['branch_id'] = $request->branch_id ?? 0;
    //         $transactionPay['warehouse_id'] = $request->sub_warehouse_id ?? null;
    //         $transactionPay['debit'] =  array_sum($request->total);
    //         $transactionPay['remark'] = $request->narration;
    //         $transactionPay['created_by'] = Auth::user()->id;
    //         $transactionPay['supplier_id'] = $request->supplier_id ?? 0;
    //         $transactionPay['created_at'] = $request->date;
    //         AccountTransaction::create($transactionPay);

    //         $transaction['payment_invoice'] = null;
    //         $transaction['invoice'] = $purchase->invoice_no;
    //         $transaction['table_id'] = $purchases_id;
    //         $transaction['account_id'] = $request->ledger_id; // account payable
    //         $transaction['type'] = 1;
    //         $transaction['branch_id'] = $request->branch_id ?? 0;
    //         $transaction['warehouse_id'] = $request->sub_warehouse_id ?? null;
    //         $transaction['credit'] = (array_sum($request->total));
    //         $transaction['remark'] = $request->narration;
    //         $transaction['created_by'] = Auth::user()->id;
    //         $transaction['supplier_id'] = $request->supplier_id ?? 0;
    //         $transaction['created_at'] = $request->date;
    //         AccountTransaction::create($transaction);

    //         DB::commit();
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         dd($e->getMessage(), $e->getLine());
    //         redirect('inventory-purchase-create')->with('error', 'Something Wrong Please try again' . $e->getMessage());
    //     }
    //     return $purchase;
    // }

    public function update($request, $id)
    {
        

        DB::beginTransaction();
        try {
            $purchase = $this->purchases::findOrFail($id);

         
            $oldWarehouseId = $purchase->warehouse_id;

            $purchase->date = $request->date;
            $purchase->branch_id = $request->branch_id;
            $purchase->warehouse_id = $request->sub_warehouse_id ?? null;
            $purchase->ledger_id = $request->ledger_id;
            $purchase->supplier_id = $request->supplier_id ?? 0;
            $purchase->quantity = array_sum($request->qty);
            $purchase->subtotal = array_sum($request->unitprice);
            $purchase->grand_total = array_sum($request->total);
            $purchase->payment_type = $request->payment_type;
            $purchase->discount = $request->discount;
            $purchase->paid_amount = $request->paid_amount;
            $purchase->due_amount = $request->cart_due;
            $purchase->created_by = Auth::user()->id;
            $purchase->narration = $request->narration;

            if ($request->has('chart_of_account_id')) {
                $purchase->chart_of_account_id = $request->chart_of_account_id;
            }
            if ($request->has('account_number')) {
                $purchase->account_number = $request->account_number;
            }
            if ($request->has('check_number')) {
                $purchase->check_number = $request->check_number;
            }
            if ($request->has('bank')) {
                $purchase->bank = $request->bank;
            }
            if ($request->has('bank_branch')) {
                $purchase->bank_branch = $request->bank_branch;
            }
            if ($request->has('input_net_total')) {
                $purchase->net_total = $request->input_net_total;
            }

            $purchase->save();
            $purchases_id = $purchase->id;

            $category_id = $request->catName;
            $proName     = $request->proName;
            $subtotal    = $request->unitprice;
            $grand_total = $request->total;
            $qty         = $request->qty;

            // ---------- ১) পুরনো stock ফেরত (StockSummary থেকে বিয়োগ) ----------
            $oldDetails = PurchasesDetails::where('purchases_id', $purchase->id)->get();

            foreach ($oldDetails as $old) {
                $oldSummary = StockSummary::where('product_id', $old->product_id)
                    ->where('warehouse_id', $old->warehouse_id ?? $oldWarehouseId)
                    ->where('purchasetype', $old->purchasetype) // null হলে IS NULL
                    ->where('type', 'Branch')
                    ->lockForUpdate()
                    ->first();

                if ($oldSummary) {
                    $oldSummary->quantity = $oldSummary->quantity - $old->quantity;
                    $oldSummary->save();
                }
            }

            
            PurchasesDetails::where('purchases_id', $purchase->id)->forceDelete();
            Stock::where('general_id', $purchase->id)->where('status', 'Purchase')->forceDelete();

            for ($i = 0; $i < count($category_id); $i++) {

                $purchaseDetail = new PurchasesDetails();
                $purchaseDetail->product_id   = $proName[$i];
                $purchaseDetail->category_id  = $category_id[$i];
                $purchaseDetail->quantity     = $qty[$i];
                $purchaseDetail->purchasetype = $request->purchasetype[$i];
                $purchaseDetail->branch_id    = $request->branch_id;
                $purchaseDetail->warehouse_id = $request->sub_warehouse_id ?? null;
                $purchaseDetail->unit_price   = $subtotal[$i];
                $purchaseDetail->total_price  = $grand_total[$i];
                $purchaseDetail->purchases_id = $purchases_id;
                $purchaseDetail->date         = $request->date;
                $purchaseDetail->created_by   = Auth::user()->id;
                $purchaseDetail->save();

                // Stock (ledger row)
                $stock = new Stock();
                $stock->product_id   = $proName[$i];
                $stock->quantity     = $qty[$i];
                $stock->branch_id    = $request->branch_id;
                $stock->warehouse_id = $request->sub_warehouse_id ?? null;
                $stock->unit_price   = $subtotal[$i];
                $stock->total_price  = $grand_total[$i];
                $stock->general_id   = $purchases_id;
                $stock->date         = $request->date;
                $stock->status       = 'Purchase';
                $stock->invoice_no   = $purchase->invoice_no;
                $stock->created_by   = Auth::user()->id;
                $stock->save();

                // StockSummary: product + warehouse + purchasetype + type 
                $ptype = $request->purchasetype[$i] ?? null;

                $summary = StockSummary::where('product_id', $proName[$i])
                    ->where('warehouse_id', $request->sub_warehouse_id)
                    ->where('purchasetype', $ptype)
                    ->where('type', 'Branch')
                    ->lockForUpdate()
                    ->first();

                if ($summary) {
                    
                    $summary->quantity = $summary->quantity + $qty[$i];
                    $summary->save();
                } else {
                    
                    $summary = new StockSummary();
                    $summary->branch_id    = $request->branch_id;
                    $summary->warehouse_id = $request->sub_warehouse_id ?? null;
                    $summary->product_id   = $proName[$i];
                    $summary->purchasetype = $ptype;
                    $summary->quantity     = $qty[$i];
                    $summary->type         = 'Branch';
                    $summary->save();
                }
            }

            supplierLedger::where('purchase_id', $purchases_id)->delete();
            AccountTransaction::where('table_id', $purchases_id)->where('type', 1)->delete();

            $transactionPay['payment_invoice'] = null;
            $transactionPay['invoice'] = $purchase->invoice_no;
            $transactionPay['table_id'] = $purchases_id;
            $transactionPay['account_id'] = getAccountByUniqueID(22)->id; // ->purchase
            $transactionPay['type'] = 1;
            $transactionPay['branch_id'] = $request->branch_id ?? 0;
            $transactionPay['warehouse_id'] = $request->sub_warehouse_id ?? null;
            $transactionPay['debit'] =  array_sum($request->total);
            if(!empty($request->discount)){
                $transactionPay['debit'] = $request->input_net_total;
            }
            $transactionPay['remark'] = $request->narration;
            $transactionPay['created_by'] = Auth::user()->id;
            $transactionPay['supplier_id'] = $request->supplier_id ?? 0;
            $transactionPay['voucher_date'] = $request->date;
            $transactionPay['created_at'] = $request->date;
            AccountTransaction::create($transactionPay);

         

            $transaction['payment_invoice'] = null;
            $transaction['invoice'] = $purchase->invoice_no;
            $transaction['table_id'] = $purchases_id;
            $transaction['account_id'] = $request->ledger_id; // account payable
            $transaction['type'] = 1;
            $transaction['branch_id'] = $request->branch_id ?? 0;
            $transaction['warehouse_id'] = $request->sub_warehouse_id ?? null;
            $transaction['credit'] = (array_sum($request->total));
            if(!empty($request->discount)){
                $transaction['credit'] = $request->input_net_total;
            }
            $transaction['remark'] = $request->narration;
            $transaction['created_by'] = Auth::user()->id;
            $transaction['supplier_id'] = $request->supplier_id ?? 0;
            $transaction['voucher_date'] = $request->date;
            $transaction['created_at'] = $request->date;
            AccountTransaction::create($transaction);

           

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            \Log::error('Purchase update failed: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            throw $e;
        }
        return $purchase;
    }

    public function statusUpdate($id, $status)
    {
        $purchase = $this->purchases::find($id);
        $purchase->status = $status;
        $purchase->save();
        return $purchase;
    }

    // public function destroy($id)
    // {
    //     DB::beginTransaction();
    //     try {
    //         $purchase = $this->purchases::find($id);

    //         dd($purchase);
    //         if ($purchase->status == "Accepted") {
    //             session()->flash('error', "Sorry, you couldn't delete!!");
    //             DB::commit();
    //             return false;
    //         } else {

    //             $purchase->forceDelete();
    //             AccountTransaction::where('table_id', $id)->where('type', 1)->delete();
    //             $purchasedetails =  PurchasesDetails::where('purchases_id', $id)->get();

    //             foreach ($purchasedetails as  $val) {
    //                 $mywhereCondition = array(
    //                     'branch_id' => $val->branch_id,
    //                     'product_id' => $val->product_id,
    //                     'type' => 'Branch',
    //                 );

    //                 // $oldstockupdate = StockSummary::where($mywhereCondition)->first();

    //                 // DB::table('stock_summaries')
    //                 //     ->where($mywhereCondition)
    //                 //     ->update(
    //                 //         ['quantity' => $oldstockupdate->quantity ? - $val->quantity],
    //                 //     );

    //                 $val->forceDelete();
    //             }

    //             SupplierLedger::where('purchase_id', $id)->delete();
    //             Transection::where('payment_id', $id)->where('type', 11)->forceDelete();
    //             Stock::where('general_id', $purchase->id)->where('status', 'Purchase')->forceDelete();
    //             $purchaseorder['status'] = "Pending";
    //             PurchaseOrder::where('id', $purchase->purchase_order_id)->update($purchaseorder);
    //             DB::commit();
    //             return true;
    //         }
    //     } catch (\Throwable $e) {
    //         DB::rollBack();

    //         redirect('inventory-purchase-create')->with('error', 'Something Wrong Please try again' . $e->getMessage());
    //     }
    //     return true;
    // }

    // public function destroy($id)
    // {
    //     DB::beginTransaction();
    //     try {
    //         $purchase = $this->purchases::find($id);

    //         if (!$purchase) {
    //             session()->flash('error', 'Purchase not found!');
    //             return false;
    //         }

    //         if ($purchase->status == "Accepted") {
    //             session()->flash('error', "Sorry, you couldn't delete!!");
    //             DB::commit();
    //             return false;
    //         }

    //         $oldData = $purchase->toArray();

    //         // Step 1: Detail 
    //         $purchasedetails = PurchasesDetails::where('purchases_id', $id)->get();

    //         foreach ($purchasedetails as $val) {

    //             //  Step 2: Stock Summary Reverse 
    //             $mywhereCondition = [
    //                 'branch_id'    => $val->branch_id,
    //                 'warehouse_id'    => $val->warehouse_id,
    //                 'product_id'   => $val->product_id,
    //                 'purchasetype' => $val->purchasetype,
    //                 'type'         => 'Branch',
    //             ];


    //             $oldStockSummary = StockSummary::where($mywhereCondition)->first();

    //             if ($oldStockSummary) {
    //                 $newQty = $oldStockSummary->quantity - $val->quantity;

    //                 if ($newQty <= 0) {
    //                     // Quantity 0 
    //                     StockSummary::where($mywhereCondition)->update(['quantity' => 0]);
    //                 } else {
    //                     StockSummary::where($mywhereCondition)->update(['quantity' => $newQty]);
    //                 }
    //             }


    //             $val->forceDelete();
    //         }


    //         AccountTransaction::where('table_id', $id)->where('type', 1)->delete();


    //         Stock::where('general_id', $purchase->id)
    //             ->where('status', 'Purchase')
    //             ->forceDelete();


    //         SupplierLedger::where('purchase_id', $id)->delete();
    //         Transection::where('payment_id', $id)->where('type', 11)->forceDelete();
    //         PurchaseOrder::where('id', $purchase->purchase_order_id)
    //             ->update(['status' => 'Pending']);

    //         $purchase->forceDelete();

    //         // Step 10: Activity Log
    //         activity_log(
    //             'delete',
    //             'direct_purchase',
    //             [],
    //             $oldData,
    //             "Direct Purchase deleted (Invoice: {$oldData['invoice_no']})"
    //         );

    //         DB::commit();
    //         return true;
    //     } catch (\Throwable $e) {
    //         DB::rollBack();
    //         session()->flash('error', 'Something went wrong: ' . $e->getMessage());
    //         return false;
    //     }
    // }

    //     public function destroy($id)
    // {
    //     DB::beginTransaction();
    //     try {
    //         $purchase = $this->purchases::find($id);

    //         if (!$purchase) {
    //             session()->flash('error', 'Purchase not found!');
    //             return false;
    //         }

    //         if ($purchase->status == "Accepted") {
    //             session()->flash('error', "Sorry, you couldn't delete!!");
    //             DB::commit();
    //             return false;
    //         }

    //         $oldData = $purchase->toArray();

    //         // Step 1: Detail
    //         $purchasedetails = PurchasesDetails::where('purchases_id', $id)->get();

    //         foreach ($purchasedetails as $val) {

    //             $summary = StockSummary::where('product_id', $val->product_id)
    //                 ->where('warehouse_id', $val->warehouse_id ?? $purchase->warehouse_id)
    //                 ->where('purchasetype', $val->purchasetype) 
    //                 ->where('type', 'Branch')
    //                 ->lockForUpdate()
    //                 ->first();

    //             if ($summary) {
    //                 $newQty = $summary->quantity - $val->quantity;
    //                 $summary->quantity = $newQty > 0 ? $newQty : 0;
    //                 $summary->save();
    //             }

    //             $val->forceDelete();
    //         }

    //         // AccountTransaction::where('table_id', $id)->where('type', 1)->delete();
    //         AccountTransaction::where('table_id', $id)->whereIn('type', ['purchase', 1])->delete();

    //         Stock::where('general_id', $purchase->id)
    //             ->where('status', 'Purchase')
    //             ->forceDelete();

    //         SupplierLedger::where('purchase_id', $id)->delete();
    //         Transection::where('payment_id', $id)->where('type', 11)->forceDelete();
    //         PurchaseOrder::where('id', $purchase->purchase_order_id)
    //             ->update(['status' => 'Pending']);

    //         $purchase->forceDelete();

    //         // Step 10: Activity Log
    //         activity_log(
    //             'delete',
    //             'purchase_delete',
    //             [],
    //             $oldData,
    //             "Direct Purchase deleted (Invoice: {$oldData['invoice_no']})"
    //         );

    //         DB::commit();
    //         return true;
    //     } catch (\Throwable $e) {
    //         DB::rollBack();
    //         session()->flash('error', 'Something went wrong: ' . $e->getMessage());
    //         return false;
    //     }
    // }

      public function destroy($id)
        {
            DB::beginTransaction();
            try {
                $purchase = $this->purchases::find($id);

                if (!$purchase) {
                    session()->flash('error', 'Purchase not found!');
                    return false;
                }

                if ($purchase->status == "Accepted") {
                    session()->flash('error', "Sorry, you couldn't delete!!");
                    DB::commit();
                    return false;
                }

                $oldData = $purchase->toArray();

                // Step 1: Detail
                $purchasedetails = PurchasesDetails::where('purchases_id', $id)->get();

                foreach ($purchasedetails as $val) {

                    $summary = StockSummary::where('product_id', $val->product_id)
                        ->where('warehouse_id', $val->warehouse_id ?? $purchase->warehouse_id)
                        ->where('purchasetype', $val->purchasetype)
                        ->where('type', 'Branch')
                        ->lockForUpdate()
                        ->first();

                    if ($summary) {
                        $newQty = $summary->quantity - $val->quantity;
                        $summary->quantity = $newQty > 0 ? $newQty : 0;
                        $summary->save();
                    }

                    $val->forceDelete();
                }

                
                AccountTransaction::where('table_id', $id)->where('type', 'purchase')->delete();

                Stock::where('general_id', $purchase->id)
                    ->where('status', 'Purchase')
                    ->forceDelete();

                
                if ($purchase->purchase_type != 'Manual') {
                    SupplierLedger::where('purchase_id', $id)->delete();
                }

                Transection::where('payment_id', $id)->where('type', 11)->forceDelete();
                PurchaseOrder::where('id', $purchase->purchase_order_id)
                    ->update(['status' => 'Pending']);

                $purchase->forceDelete();

                // Step 10: Activity Log
                activity_log(
                    'delete',
                    $purchase->purchase_type == 'Manual' ? 'menual_purchase' : 'direct_purchase',
                    [],
                    $oldData,
                    "Purchase deleted (Invoice: {$oldData['invoice_no']})"
                );

                DB::commit();
                return true;
            } catch (\Throwable $e) {
                DB::rollBack();
                session()->flash('error', 'Something went wrong: ' . $e->getMessage());
                return false;
            }
        }
}
