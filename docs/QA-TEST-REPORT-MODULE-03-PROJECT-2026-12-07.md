# WTBL ERP — Module 03: Project (End-to-End Purchase Flow) QA টেস্ট রিপোর্ট

**তারিখ:** `2026-12-07`  
**অ্যাপ্লিকেশন:** Water Technology BD Ltd ERP (Laravel 12)  
**টেস্ট করা লোকাল URL:** `http://192.168.0.104:8004` *(লাইভ সাইট `soft.wtbl.com.bd`-তে কোনো হাত দেওয়া হয়নি)*  
**টেস্ট পদ্ধতি:** Visible Headed Chrome + Read-only কোড ও ডাটাবেস (`SELECT`-only) যাচাই — *কোনো কোড বা টেবিল/মাইগ্রেশন পরিবর্তন করা হয়নি*  
**ব্যবসায়িক নিয়ম (Stock Rule):** প্রজেক্টের জন্য কেনা মালামাল সরাসরি ক্লায়েন্ট প্রজেক্টে থাকে, তাই এটি ব্রাঞ্চ/ওয়্যারহাউজের Current Stock / Stock Summary-তে যোগ হবে না; `stocks` (`Project In`/`Project Out`) এবং `stock_summaries` (`type = 'Project'`) টেবিলে কেবল প্রজেক্ট রেকর্ড হিসেবে সংরক্ষিত থাকে।

---

## ১. সারসংক্ষেপ টেবিল (Step 0 – Step 10)

মোট **১১টি ধাপের** মধ্যে মূল হ্যাপি-পাথ চেন (`Setup -> Project -> PR -> PR Approve -> PO -> PO Approve -> PV -> GRN -> Supplier Ledger / Project Summary / Trial Balance`) এন্ড-টু-এন্ড সম্পন্ন হলেও একাধিক গুরুত্বপূর্ণ বাগ ধরা পড়ায় **৪টি PASS** (নোটসহ) এবং **৭টি FAIL / PARTIAL FAIL** হয়েছে:

| Step | কী টেস্ট করা হয়েছে | তৈরি হওয়া রেকর্ড | ফলাফল |
|---|---|---|---|
| **Step 0** | Setup: `QA-TEST-Product-03` (`PP 150`, `SP 250`), `QA-TEST-Supplier-03`, এবং Opening Stock (Current Stock & Product Ledger) | Product: `PR05715` (ID `5715`), Supplier: `SP00002` (ID `2`, COA `3175`) | **PASS** *(Note: `/admin/supplier-supplier-create` ৪0৪, সঠিক রুট `/admin/inventory-setup-supplier-create`)* |
| **Step 1** | Project Setup (`/admin/project-project-create`) — `Budget 100,000`, `Estimate Cost 50,000`, `Estimate Profit` auto-calc ও empty validation | `PRJ00060` (ID `60`, `QA-TEST-Project-03`, Manager: `Lipon Kumar Voumik`, Ledger: `QA-TEST-Customer-02`) | **FAIL** *(Project তৈরি হলেও Typing-এ `calculateActualCosting` JS `TypeError` x11 ও empty Save-এ বাটন চিরতরে disabled হয়)* |
| **Step 2** | Purchase Requisition (PR) Create (`/admin/inventory-purchaserequisition-create`) — Qty `10`, Note `QA-TEST-PR-03` | `PVR00003` (ID `3`, Status: `Pending`) | **PASS** *(ফর্ম সাবমিট ও `pr_details` ID `13406` সেভ ঠিক)* |
| **Step 3** | PR Approve (`/admin/inventorySetup.purchaserequisition.approve/3`) ও PO Create ড্রপডাউনে শুধু `Accepted` PR আসে কিনা | `PVR00003` -> `Accepted` (`approve_by = 1`), `PO Create` ড্রপডাউনে `PVR00003` দৃশ্যমান ও `PVR00002 (Complete)` বাদ | **FAIL** *(Approve পেজে `PVR00003`-এর সাথে অসম্পর্কিত ৬টি পুরনো অরফান প্রোডাক্ট রো লিক হয়)* |
| **Step 4** | PO Create + Supplier Offer Modal (`/admin/inventory-purchaseorder-create`) — Offer `150` ও `140` ও PO Invoice | `PO00002` (ID `2`, Status: `Pending`, Supplier Offers: `150` ও `140`) | **FAIL** *(৬টি অরফান প্রোডাক্ট লিক, `cart_due is not defined` JS এরর, `Sub-Total(BDT)` Qty যোগফল দেখায়; ৬টি রো ম্যানুয়ালি মুছে পরিচ্ছন্ন PO সেভ করা হয়)* |
| **Step 5** | PO Approve (`/admin/inventorySetup/purchaseorder/approve/2`) — `QA-TEST-Supplier-03` (`140`) সিলেক্ট ও PO Invoice | `PO00002` -> `Accepted`, Selected Price `140`, PO Invoice Total `1,400.00` *(DB `purchase_orders.supplier_id = 0`)* | **PASS** *(UI ও Invoice ঠিক; DB কলামে `supplier_id = 0` ও `total_bill = NULL` ফাঁকা থাকে)* |
| **Step 6** | Purchase (PV) from Approved PO (`/admin/inventory-purchase-pvcreate`) — Price `140 -> 145` পরিবর্তন, PV Invoice ও Pre-GRN Stock চেক | `PV00013` (ID `13`, Total `1,450.00`, Due `1,450.00`, Status `Pending`), Current Stock `0`, Product Ledger `0` | **PASS** *(দাম পরিবর্তন, AT পোস্টিং Dr Purchase / Cr Supplier `1,450.00` ও `stocks` না বাড়া সব ঠিক; `purchases.supplier_id = 0 / ledger_id = NULL` নোট)* |
| **Step 7** | Good Receive (GRN) from PV (`/admin/inventory-goodrcvnote-create`), GRN Invoice ও Post-GRN Stock চেক | `GRN01057` (ID `1057`, Qty `10`, Total `1,450`), `PV00013` -> `Active`, `stocks`: `Project In`/`Out` `10`, `stock_summaries`: `type='Project'` Qty `10` | **FAIL** *(Current Stock ব্রাঞ্চ স্টকে লুকানো ঠিক আছে, কিন্তু GRN-এর পর `PV00013` status `'Active'` হওয়া উল্টো লজিক, `Product Ledger` `0` রো দেখায় কারণ `branch_id=0` ফিল্টারে বাদ পড়ে, এবং GRN Invoice-এ `Branch/Supplier: N/A`)* |
| **Step 8** | End-to-End Tie-Out: PR → PO → PV → GRN, Supplier Ledger, Project Summary ও Trial Balance মিল-চেক | Supplier `QA-TEST-Supplier-03`: `1,450.00 Cr`, Project Show Actual Cost: `1,450.00`, TB `389,200.00 = 389,200.00` (Balanced) | **PASS** *(পুরো আর্থিক ও পরিমাণগত চেইন নিখুঁতভাবে মিলেছে)* |
| **Step 9** | Edge Tests: খালি সাবমিট, Qty `0`, PR/PO/PV পুনরাবৃত্তি, Offer ছাড়া Save, Delete/Edit বাটন চেক | আলাদা কোনো ডার্টি রেকর্ড ছাড়াই সব Edge যাচাইকৃত | **FAIL** *(Qty `0` ব্লক না হয়ে `1` হয়; PO-তে PR ছাড়া Save-এ ভুল অ্যালার্ট; `searchpr?id=1`-এ HTTP 500; `Complete` PR/PO-তে Edit/Approve ও PR Delete ঝুঁকি)* |
| **Step 10** | সব List, সার্চ, PR/PO/PV/GRN Invoice এবং Project Requisition (`/admin/project-Productrequisition-list`) যাচাই | সব ৫টি List & Search `Showing 1 of 1` (`HTTP 200`); Project Requisition লিস্ট/ক্রিয়েট খোলে (`HTTP 200`) | **FAIL** *(PR Invoice `/inventorySetup.purchaserequisition.invoice/3`-এও ৬টি অরফান প্রোডাক্ট লিক হয়ে `343.00` Qty দেখায়)* |

---

## ২. প্রাপ্ত Issue তালিকা (Code, DB ও Screenshot প্রমাণসহ)

```
Issue নং: 1
Severity: Critical
Module: Purchase Requisition / Purchase Order / PR Invoice (Orphan Data Leak & Null Crash)
Page / URL: /admin/inventorySetup.purchaserequisition.approve/3, /admin/inventory-purchaseorder-create, /admin/inventorySetup.purchaserequisition.invoice/3
ধাপ (Reproduce):
1. QA-TEST-Product-03 (Qty 10) দিয়ে PR তৈরি করুন (PVR00003, pr_id = 3)।
2. /admin/inventorySetup.purchaserequisition.approve/3 অথবা /admin/inventorySetup.purchaserequisition.invoice/3 খুলুন।
3. PO Create পেজে গিয়ে Purchase Requisition ড্রপডাউনে PVR00003 অথবা PVR00001 (id=1) সিলেক্ট করুন।
দেখাচ্ছে (Shown):
- PR Approve (id=3), PR Invoice (id=3) এবং PO searchpr?id=3-এ QA-TEST-Product-03 (Qty 10)-এর সাথে অসম্পর্কিত ৬টি পুরনো প্রোডাক্ট রো (3" Upvc Elbow 60, 3" UPVC Flange 50, 6" X 3" Reducer 65, 3" UPVC Pipe 100, Solution Gum 50, 6" SS Elbow 8) চলে আসে; PR Invoice-এ মোট Qty 10-এর বদলে 343.00 দেখায়।
- PO Create-এ PVR00001 (id=1) সিলেক্ট করলে GET /admin/inventory-purchaseorder-searchpr?id=1 রুটে HTTP 500 ("Attempt to read property \"name\" on null") ক্র্যাশ করে।
হওয়ার কথা (Expected):
শুধু সংশ্লিষ্ট PR-এর নিজের প্রোডাক্ট (Qty 10) আসা উচিত এবং কোনো ক্যাটাগরি/প্রোডাক্ট অনুপস্থিত থাকলে 500 না হয়ে নিরাপদ নাল হ্যান্ডলিং থাকা উচিত।
Function: PurchaseRequisitionController::approve() / invoice() এবং PurchaseOrderRepositories::getprList()
File Path: app/Http/Controllers/Backend/InventorySetup/PurchaseRequisitionController.php এবং app/Repositories/InventorySetup/PurchaseOrderRepositories.php
Line: PurchaseRequisitionController L135 (এবং PurchaseOrderRepositories L607, L617)
সমস্যা কী:
(১) ডাটাবেজের `purchase_requisitions` রিসেট করা হলেও চাইল্ড টেবিল `pr_details`-এ ৮,২২৩টি পুরনো অরফান রো (যার মধ্যে `id 15-20`-এ `pr_id = 3, project_id = 4` ছিল; `supplier_select_prices`-এ ৭,৬০৯টি ও `grn_details`-এ ৭,০৮৪টি পুরনো রো) রয়ে গেছে; এবং কোডে `PrDetails::where('pr_id', $id)` কেবল `pr_id` দিয়ে ফিল্টার করে (`project_id` বা ডিপেনডেন্সি যাচাই ছাড়া);
(২) `getprList()` L617-এ `$value->category->name`-এ null-safe চেক নেই (`PVR00001` আইডি ১-এর ক্যাটাগরি `34` না থাকায় 500 ক্র্যাশ)।
প্রমাণ: steps\324\media_0.png (PR Approve লিক), steps\359\media_0.png (PO searchpr লিক), steps\994\media_0.png (PR Invoice 343.00 লিক)
```

```
Issue নং: 2
Severity: High
Module: Project Setup (JS TypeError & Save Button Lock)
Page / URL: /admin/project-project-create
ধাপ (Reproduce):
1. খালি ফর্মে Save বাটনে ক্লিক করুন।
2. পেজ রিলোড করে Budget = 100000 ও Estimate Cost = 50000 টাইপ করুন।
দেখাচ্ছে (Shown):
- খালি ফর্মে Save দিলে client validation লাল বর্ডার দেখালেও Save বাটন চিরতরে disabled হয়ে যায় (রিলোড ছাড়া আর সাবমিট করা যায় না; Select2 ড্রপডাউনে লাল হাইলাইট আসে না)।
- Budget ও Estimate Cost টাইপ করার প্রতিটি কী-স্ট্রোকে কনসোলে লাল এরর (১১ বার): Uncaught TypeError: Cannot set properties of null (setting 'textContent') at calculateActualCosting (project-project-create:1893:42)। এছাড়া Estimate Profit-এর নিচে হেল্পার টেক্সটে ভুল লেখা "Auto calculated from Budget − Estimate Profit"।
হওয়ার কথা (Expected):
খালি সাবমিটে validation দেখানোর পর Save বাটন সচল থাকা, DOM এলিমেন্টের টাইপো/ডুপ্লিকেট ID ছাড়া JS চলা এবং হেল্পার টেক্সট "Budget − Estimate Cost" হওয়া উচিত।
Function: calculateActualCosting() (inline script) ও HTML input markup
File Path: resources/views/backend/pages/project/create.blade.php
Line: L291-295, L407-413 (এবং ProjectService.php L69-82-এ `estimate_cost` রুল অনুপস্থিত ও L81 `'estimate_profit'`-এর রুল অসম্পূর্ণ; ProjectRepositories.php L193-এ `customer_id = $request->customer_id ?? ''`)
সমস্যা কী:
`create.blade.php` L294-এ `<small id="estimate_profit">` ডুপ্লিকেট ID দেওয়া হয়েছে, L291-এ `ata-number-words` টাইপো, এবং `#costingWords` নামের কোনো এলিমেন্ট DOM-এ না থাকায় L408 `document.getElementById('costingWords')` `null` রিটার্ন করে L413-এ ক্র্যাশ ঘটায়।
প্রমাণ: steps\171\media_0.png (Empty Save lock), Console TypeError x11 at project-project-create:1893:42
```

```
Issue নং: 3
Severity: High
Module: Purchase Order Create (`cart_due` ReferenceError, Sub-Total Qty যোগফল ও Duplicate PR Alert)
Page / URL: /admin/inventory-purchaseorder-create
ধাপ (Reproduce):
1. Approved PR (`PVR00003`) সিলেক্ট করুন অথবা Row মুছুন।
2. ফর্মের Sub-Total(BDT) কলাম দেখুন এবং PR সিলেক্ট না করে Save ক্লিক করুন।
3. Supplier Offer মডেলে + দিয়ে দ্বিতীয় সাপ্লায়ার রো যোগ করুন।
দেখাচ্ছে (Shown):
- PR লোড ও রো ডিলিটের সময় কনসোলে এরর: Uncaught ReferenceError: cart_due is not defined at findgrandtottal (inventory-purchaseorder-create:1817:17)।
- `Sub-Total(BDT)` ঘরে টাকার বদলে Qty-এর যোগফল (`343` / `10`) দেখায়।
- PR সিলেক্ট না করে Save দিলে "Purchase Requisition can't be empty."-র বদলে আগে দেখায় "The Supplier offer Amount Not Fillup.."।
- Modal-এ Save বাটন নেই (শুধু `Close`), আর + ক্লোন করলে প্রথম রো-এর Select2 নষ্ট হয় ও ২য় রো-এ Amount পূর্বের ১৫০ কপি হয়ে যায়। এছাড়া Supplier ড্রপডাউনে Customer (`CU00001 - QA-TEST-Customer-02`)-ও দেখায়।
হওয়ার কথা (Expected):
`cart_due` এররমুক্ত থাকা, PR ছাড়া Save-এ "Purchase Requisition can't be empty." আসা, Supplier ড্রপডাউনে শুধু বৈধ Supplier থাকা ও Modal ক্লোনিং পরিচ্ছন্ন হওয়া উচিত।
Function: findgrandtottal() ও modal clone script
File Path: resources/views/backend/pages/inventories/po/create.blade.php
Line: L511 (`cart_due.text(cal_due)`), L280-317, L353-393 (এবং L67 `date('YYYY-mm-dd')` টাইপো)
সমস্যা কী:
PO Create পেজে `cart_due` নামের কোনো JS ভেরিয়েবল ডিফাইন না করে L511-এ `.text()` কল করা হয়েছে (`$('.cart_due')` ক্লাস থাকলেও); এছাড়া submit validation-এ PR ফাঁকা চেকের আগেই Offer চেক চলে।
প্রমাণ: steps\359\media_0.png, steps\454\media_0.png | Console: ReferenceError: cart_due is not defined
```

```
Issue নং: 4
Severity: High
Module: GRN (Backwards PV Status, Partial Qty Stock Bug & Product Ledger Missing Row)
Page / URL: /admin/inventory-goodrcvnote-create, /admin/inventorySetup.goodrcvnote.invoice/1057, /admin/report-stock-productledger
ধাপ (Reproduce):
1. PV00013 (Qty 10)-এর বিপরীতে GRN01057 (Qty 10) তৈরি করুন।
2. DB-তে `purchases.status`, `grns.status` ও Product Ledger (`PR05715`) চেক করুন।
3. GRN Invoice খুলুন।
দেখাচ্ছে (Shown):
- সম্পূর্ণ Qty (10/10) রিসিভ হওয়ার পরও `purchases.status` 'Close'-এর বদলে `'Active'` হয়েছে, এবং `grns.status` `'Pending'` রয়ে গেছে। (কোডে আংশিক রিসিভ হলেই কেবল `'Close'` দেয় এবং দ্বিতীয় GRN-এর জন্য PV ড্রপডাউনে `status = 'Pending'` শর্ত থাকায় আর দেখায় না)।
- `Product Ledger` (`/admin/report-stock-productledger`)-এ `PR05715` সার্চ করলে `0` রো দেখায়।
- GRN Invoice (`/admin/inventorySetup.goodrcvnote.invoice/1057`)-এ হেডারে `Branch : N/A` ও `Supplier : N/A` দেখায় এবং কোডে `GrnController::invoice()` `grn.approve` ভিউ রিটার্ন করে।
- `GrnRepositories::destroy()`-তে ডিলিট কোড কমেন্ট-আউট করা (Delete বাটন কাজ করে না)।
হওয়ার কথা (Expected):
সম্পূর্ণ Qty রিসিভ হলে PV `Close` হওয়া, আংশিক হলে পরবর্তী GRN নেওয়া যাওয়া এবং স্টকে `$remainingqty` ব্যবহৃত হওয়া, `ProductLedgerService`-এ `branch_id = 0` থাকা `Manual Project Purchase` (In +10 / Consume -10, Closing 0) লগ হওয়া ও GRN ডিলিট কাজ করা উচিত।
Function: GrnRepositories::store() / destroy(), GrnController::invoice(), ProductLedgerService::getProductLedgerData()
File Path: app/Repositories/InventorySetup/GrnRepositories.php, app/Http/Controllers/Backend/InventorySetup/GrnController.php, app/Services/InventorySetup/ProductLedgerService.php
Line: GrnRepositories L742, L785, L803, L834, L842, L907-914 | GrnController L135 | ProductLedgerService L53-57, L102
সমস্যা কী:
(১) `GrnRepositories::store` L742-এ `array_sum($request->qty) > abs($statuscheck) ? 'Close' : 'Active'` শর্ত উল্টো এবং L785/803/834/842-এ প্রকৃত প্রাপ্ত `$remainingqty[$i]`-এর বদলে মূল `$qty[$i]` ব্যবহার করা হয়েছে;
(২) `ProductLedgerService` L55-এ `$onlyActiveBranch` শুধু `whereNull` বা সক্রিয় `branches.id` অনুমোদন করে, কিন্তু প্রজেক্ট ম্যানুয়াল পারচেজ (`PV00013`) `purchases_details.branch_id = 0` সেভ করে বলে পুরো এন্ট্রি ফিল্টারে বাদ পড়ে যায়;
(৩) `GrnRepositories::destroy` L909-912 কমেন্ট করা।
প্রমাণ: steps\629\media_0.png, steps\635\media_0.png, steps\659\media_0.png | DB: purchases.id=13 status='Active', grns.id=1057 status='Pending'
```

```
Issue নং: 5
Severity: Medium
Module: Purchase Order Approve & PV Header Data Integrity
Page / URL: /admin/inventorySetup/purchaseorder/approve/2 ও /admin/inventory-purchase-pvcreate
ধাপ (Reproduce):
1. PO00002 Approve করার পর DB-তে `purchase_orders` ও `purchase_order_details` দেখুন।
2. PV Create পেজ খুলে `PV00013` তৈরি করুন ও DB `purchases` দেখুন।
দেখাচ্ছে (Shown):
- PO Approve করার পর UI-তে `QA-TEST-Supplier-03` (`140`, Total `1,400.00`) দেখালেও DB-তে `purchase_orders.supplier_id = 0` ও `total_bill = NULL` থাকে, আর `purchase_order_details.supplier_ledger_id = 8179` (`supplier_select_prices.id` PK, অ্যাকাউন্ট/লেজার আইডি নয়)।
- PV Create-এ ড্রপডাউনের লেবেল ভুল লেখা `"Purchase Requistion (PR) * :"` (অথচ ভেতরে PO তালিকা)।
- `PV00013` সেভের পর DB `purchases` হেডারে `supplier_id = 0` ও `ledger_id = NULL` থাকে।
- List পেজগুলোতে `Complete` হয়ে যাওয়া `PVR00003` ও `PO00002`-এর Edit/Approve বাটন এখনো দৃশ্যমান থাকে।
হওয়ার কথা (Expected):
PO টেবিলে নির্বাচিত Supplier/Account ও Total Bill সংরক্ষিত হওয়া, ড্রপডাউন লেবেল "Purchase Order *" হওয়া এবং `Complete`/`Accepted` রেকর্ডে অপ্রয়োজনীয় Edit/Approve/Delete (যেমন `PurchaseRequisitionRepositories::destroy` L347 শুধু `Accepted` ব্লক করে, `Complete` PR ডিলিট ব্লক করে না) বন্ধ থাকা উচিত।
Function: PurchaseOrderController::supplierPurchaseApprove(), PurchaseOrderRepositories::getList(), PurchaseRequisitionRepositories::destroy(), PurchaseRepositories::prstore()
File Path: app/Http/Controllers/Backend/InventorySetup/PurchaseOrderController.php, app/Repositories/InventorySetup/PurchaseOrderRepositories.php, app/Repositories/InventorySetup/PurchaseRequisitionRepositories.php, resources/views/backend/pages/inventories/purchase_pv/create.blade.php
Line: PurchaseOrderController L151, L161 | PurchaseOrderRepositories L62 | PurchaseRequisitionRepositories L347 | purchase_pv/create.blade.php L80
সমস্যা কী:
Approve মেথড `purchase_orders`-এ `supplier_id` ও `total_bill` আপডেট করে না এবং পুনরায় Approve করলে আগের `SupplierSelectPrice.status=1` রিসেট করে না; PV ডিলিট বা PO ডিলিট করলে আগের ধাপের স্ট্যাটাস `'Accepted'`-এর বদলে `'Pending'`-এ ফেরত যায়।
প্রমাণ: steps\510\media_0.png, steps\565\media_0.png | DB: purchase_orders.id=2 supplier_id=0 total_bill=NULL; purchases.id=13 supplier_id=0 ledger_id=NULL
```

```
Issue নং: 6
Severity: Medium
Module: PR Create Qty Validation & Blade `date('YYYY-mm-dd')` / Global JS Errors
Page / URL: /admin/inventory-purchaserequisition-create, PO/PV/GRN Create, All Pages
ধাপ (Reproduce):
1. PR Create-এ Qty `0` দিয়ে `+ Add Item` ক্লিক করুন।
2. PR/PO/PV/GRN Create-এর সোর্স ও সব পেজের Console চেক করুন।
দেখাচ্ছে (Shown):
- PR Create-এ Qty `0` দিয়ে `+ Add Item` দিলে কোনো সতর্কতা না দিয়েই স্বয়ংক্রিয়ভাবে `1` বানিয়ে রো যোগ করে দেয় (ব্লক করে না)।
- ৪টি ব্লেডে (`pr`, `po`, `purchase_pv`, `grn` create) PHP `date('YYYY-mm-dd')` ব্যবহার করা হয়েছে (ফলে JS টেম্পাস ডোমিনাস ওভাররাইট করার আগে র-HTML ভ্যালু বিকৃত থাকে), ও `grn/create` টাইটেলে `"Add New Purchase Requisition"` লেখা।
- প্রতিটি পেজে গ্লোবাল JS এরর (`index.js: classList`, `dashboard3.js: Failed to create chart x2`, এবং Ledger/Project Show/Trial Balance-এ `Uncaught TypeError: Cannot read properties of undefined (reading '_buttons')`) ও Ledger/Report প্রিন্ট/এক্সপোর্ট বাটন ভাঙা।
হওয়ার কথা (Expected):
Qty `0` দিলে সতর্কবার্তা দিয়ে ব্লক হওয়া, `date('Y-m-d')` ব্যবহার ও গ্লোবাল JS কনসোল এররমুক্ত হওয়া উচিত।
File Path: resources/views/backend/pages/inventories/pr/create.blade.php, po/create.blade.php, purchase_pv/create.blade.php, grn/create.blade.php
Line: po/create.blade.php L67, purchase_pv/create.blade.php L68 (এবং scripts.blade.php)
প্রমাণ: steps\814\media_0.png (Qty 0 -> 1)
```

---

## ৩. End-to-End Tie-Out টেবিল (Step 8)

সময়কাল: `2020-01-01` থেকে `2026-12-31` | প্রজেক্ট: `QA-TEST-Project-03` (`PRJ00060`, ID `60`) | প্রোডাক্ট: `QA-TEST-Product-03` (`PR05715`, ID `5715`)

| যাচাইকৃত চেক | Expected | প্রাপ্ত বাস্তব ফলাফল (Actual) | অবস্থান |
|---|---|---|---|
| **PR Qty → PO Qty → PV Qty → GRN Qty** | `10 → 10 → 10 → 10` | `PVR00003 (10) → PO00002 (10) → PV00013 (10) → GRN01057 (10)` | **মিল আছে** |
| **Offer দাম → PO Approved দাম → PV দাম** | `150 / 140 → 140 → 145` | Offer `150` (`SP00001`) ও `140` (`SP00002`) → Approved `140` (`PO00002`: `1,400.00`) → PV-তে বদলে `145` | **মিল আছে** |
| **PV Total (`PV00013`)** | `10 × 145 = 1,450` | `subtotal = 1,450.00`, `grand_total = 1,450.00`, `net_total = 1,450.00`, `due_amount = 1,450.00` | **মিল আছে** |
| **Supplier Ledger (`QA-TEST-Supplier-03`, COA `3175`)** | `Credit 1,450` | `2026-12-07 | PV00013 | Purchase | Credit 1,450.00 | Balance 1,450.00 Cr` | **মিল আছে** |
| **Current Stock / Branch Stock Summary (`PR05715`)** | `0` *(প্রজেক্ট পার্চেজ ব্রাঞ্চ স্টকে আসবে না)* | `"No matching stock found"` (`Total Quantity: 0`); `stocks`-এ `Project In 10` + `Project Out 10` এবং `stock_summaries` (`type='Project'`, `project_id=60`)-এ `10` | **মিল আছে** *(ব্যবসায়িক নিয়ম অনুযায়ী)* |
| **Product Ledger Closing (`PR05715`)** | ইতিহাসের জন্য `Purchase (+10)` / `Project Consume (-10)` = `0` *(বা 0)* | `0` রো দেখায় (`ProductLedgerService` `L55` `branch_id = 0` বাদ দেওয়ায় এন্ট্রি হিডেন) | **আংশিক / নোট** |
| **Project Summary (`/admin/project-project-show/60`)** | PR/PO/PV/GRN দৃশ্যমান ও `1,450` খরচ | `Requisition: 1`, `Order: 1`, `Voucher: 1`, `GRN: 1`; `Actual Cost: 1,450.00` (`2.9%` Progress), `Contract 100,000.00` *(DB `actual_costing = 0.00`, Show পেজ ডায়নামিক গণনা করে)* | **মিল আছে** |
| **Trial Balance (`2020-01-01` – `2026-12-31`)** | `Period Dr = Cr` ও Supplier `1,450.00 Cr` | Opening `100,000.00 = 100,000.00` \| Period **`389,200.00 = 389,200.00`** \| Closing **`366,800.00 = 366,800.00`** (**Balanced**) \| `QA-TEST-Supplier-03`: **`1,450.00 Cr`** | **মিল আছে** |

---

## ৪. যেসব বিষয় সঠিকভাবে কাজ করেছে (Working Correctly)

1. **Setup ও Project Summary ডায়নামিক ট্র্যাকিং:** Product (`PR05715`), Supplier (`SP00002`, অটো COA `3175`) এবং Project (`PRJ00060`) তৈরি হয়ে `Project Summary`-তে PR (`PVR00003`), PO (`PO00002`), PV (`PV00013`), GRN (`GRN01057`) চারটি ধাপ, Progress (`2.9%`) ও Cost (`1,450.00`) সঠিকভাবে প্রদর্শিত হয়েছে।
2. **দাম ও পরিমাণের প্রবাহ (Chain Integrity):** PR (`10`) → PO Offer (`150` বনাম `140`) → PO Approve-এ কম দামের `140` নির্বাচন → PV-তে দাম `140` অটো আসা ও এডিট করে `145` করা (`1,450.00`) → GRN (`1,450.00`) পর্যন্ত সব সংখ্যা ঠিকভাবে ক্যারি হয়েছে।
3. **দ্বৈত স্টক গণনা না হওয়া ও ব্রাঞ্চ স্টক পৃথক রাখা:** `PurchaseRepositories::prstore()` (PV) স্টক না বাড়িয়ে শুধু `GrnRepositories::store()` প্রজেক্ট রেকর্ড লিখেছে; প্রজেক্টের জন্য কেনা মালামাল ব্রাঞ্চের `Current Stock`-এ যোগ হয়নি (`No matching stock found`), বরং `stocks` (`Project In`/`Project Out`) ও `stock_summaries` (`type = 'Project'`, `project_id = 60`, `quantity = 10`)-এ প্রজেক্ট রেকর্ড হিসেবে আলাদা রয়েছে।
4. **ডুপ্লিকেট প্রসেসিং প্রতিরোধ (হ্যাপি পাথ UI ড্রপডাউন):** `Complete` হয়ে যাওয়া `PVR00003` আর `PO Create`-এ দেখায়নি; `Complete` হওয়া `PO00002` আর `PV Create`-এ দেখায়নি; GRN হওয়ার পর `PV00013` আর `GRN Create`-এ দেখায়নি।
5. **অ্যাকাউন্টিং টাই-আউট ও সার্চ:** `PV00013`-এর `Dr Purchase 1,450.00 / Cr QA-TEST-Supplier-03 1,450.00` `account_transactions`-এ পোস্ট হয়ে Supplier Ledger (`1,450.00 Cr`) ও Trial Balance (`389,200.00 = 389,200.00`, **Balanced**)-এ হুবহু মিলেছে; এবং ৫টি List পেজেই সার্চ কাজ করেছে।

---

## ৫. Project Requisition (আলাদা মডিউল) চেক নোট (Step 10)

- `/admin/project-Productrequisition-list`: পেজটি পরিচ্ছন্নভাবে **`HTTP 200`**-এ ওপেন হয় (`0` এন্ট্রি, `project_requisitions` টেবিল)।
- `/admin/project-Productrequisition-create`: পেজটি **`HTTP 200`**-এ ওপেন হয় (`Requisition Code: PPR00001`) এবং এতে **`Project *`** সিলেক্ট ড্রপডাউন রয়েছে (প্ল্যান অনুযায়ী সাবমিট করা হয়নি)।
