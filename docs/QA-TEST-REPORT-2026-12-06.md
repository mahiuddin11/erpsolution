# WTBL ERP — পূর্ণাঙ্গ QA টেস্ট রিপোর্ট (`2026-12-06`)

**অ্যাপ্লিকেশন:** Water Technology BD Ltd ERP (Laravel 12)  
**টেস্ট করা লোকাল URL:** `http://192.168.0.104:8004` *(সার্ভার রিস্টার্টের পর `http://127.0.0.1:8000` বন্ধ থাকায় ইউজারের দেওয়া লোকাল URL-এ চলমান একই ডাটাবেসে টেস্ট সম্পন্ন হয়েছে; লাইভ সাইট `soft.wtbl.com.bd`-তে কোনো হাত দেওয়া হয়নি)*  
**টেস্ট পদ্ধতি:** Visible Headed Chrome + Read-only কোড ও ডাটাবেস (`SELECT`-only) যাচাই  
**নোট:** ইউজারের নির্দেশ অনুযায়ী Module 10-এ `Stock Detail` ও `Stock Summary` বাদ দিয়ে বাকি সব রিপোর্ট যাচাই করা হয়েছে (তবে Module 5-এ এগুলোর পাওয়া ত্রুটি আগেই নথিবদ্ধ করা হয়েছে)।

---

## ১. কী কী টেস্ট করা হয়েছে (Phase 0 Workflow ও Module-wise সারসংক্ষেপ)

### Phase 0 — কোড অ্যানালাইসিস ও ওয়ার্কফ্লো প্ল্যান
- `routes/*.php`, `app/Http/Controllers/Backend/`, `app/Repositories/`, `app/Services/`, `app/Models/`, `resources/views/backend/`, এবং `public/backend/assets/` পড়ে সম্পূর্ণ মডিউল ওয়ার্কফ্লো ম্যাপ `docs/QA-WORKFLOW-PLAN-2026-12-05.md`-এ সংরক্ষণ করা হয়েছে।
- **Voucher Types (`account_transactions.type` ENUM):** Purchase = `1`, Sale = `2`, DV = `5` (Approve লাগে), CV = `6` (Approve লাগে), Contra = `7` (Save-এ সরাসরি post), JV = `8` (Save-এ সরাসরি post), Sale Return = `28` (Approve লাগে), Purchase Return = `'purchase_return'` / `30` (Approve লাগে)।

### Phase 1 — মডিউল-ভিত্তিক ব্রাউজার টেস্ট সারসংক্ষেপ

| ক্রম | মডিউল / ধাপ | তৈরি হওয়া টেস্ট রেকর্ড ও সংখ্যা | ফলাফল |
|---|---|---|---|
| **০** | **Initial State & Setup** | `QA-TEST-Supplier-02` (`SP00001`, ID `1`, COA `3173`), `QA-TEST-Customer-02` (`CU00001`, ID `2`, COA `3174`), `QA-TEST-Brand`, `QA-TEST-Product-02` (`PR05709`, ID `5714`, PP `120`, SP `200`); Opening Cash `100,000.00` | **PASS** *(কোড রিস্ক নোটসহ)* |
| **১** | **Purchase** | `PV00001` (`100 @ 120 - 100 = 11,900`, Supplier), `PV00007` (`50 @ 120 - 100 = 5,900`, Customer), Edit (`100->105->100`), Delete (`PV00008`), Edge (`0` দাম, খালি Save) | **FAIL** *(ইনপুট readonly, 500 ক্র্যাশ, বাটন lock, 0->1)* |
| **২** | **Sale** | `SV00001` (`3 @ 200 = 600`, Customer Due), Edit (`2->3`), Delete (`SV00004`), Edge (`0` দাম ও ওভার-স্টক ব্লক হয়েছে) | **PASS** *(Delete বাটন a11y ও `Swal` কনসোল এররসহ)* |
| **৩** | **Purchase Return** | `PRT00003` (`2 @ 150 = 300`, Supplier, Pending -> Approved একবারে) | **PARTIAL FAIL** *(Pending->Approve ও লেজার ঠিক; Stock Summary-তে IN হয়েছে, Dedicated রিপোর্ট নেই)* |
| **৪** | **Sale Return** | `SVR00001` (`1 @ 200`, Good, Approved) ও `SVR00004` (`1 @ 200`, Damaged, Approved) | **FAIL** *(Damaged Product Ledger বাড়িয়েছে `147`, `voucher_date=NULL`, Dedicated রিপোর্ট নেই)* |
| **—** | **Vouchers (DV / CV / JV)** | `DV00001` (`5,950` on `PV00001`, Approved), `CV00001` (`200` on `SV00001`, Approved), `JV00001` (`Office Staff Lunch 100` from Cash) | **PARTIAL FAIL** *(Approve কাজ করেছে, তবে `PV00001` Due `6,050` দেখায়)* |
| **৫** | **Stock Summary (Cross-check)** | Current Stock (`146` / `17,520`), Product Ledger (`147`), Stock Summary (`148` / `17,760`), Stock Detail (`148`) | **FAIL** *(৩ জায়গায় ৩ সংখ্যা: `146` vs `147` vs `148`, Grand Total `0`)* |
| **৬** | **Product Ledger** | `PR05709` (`0 + 152 - 5 = 147`), Branch ফিল্টার টেস্ট (`BR00003 - RO Trading`) | **FAIL** *(Branch ফিল্টার সম্পূর্ণ অকার্যকর, Damaged `+1`, Price/Value কলাম নেই)* |
| **৭** | **Supplier Ledger** | `QA-TEST-Supplier-02`: `11,900 Cr - 300 Dr - 5,950 Dr = 5,650.00 Cr` (TB-এর সাথে মিল আছে) | **PASS** |
| **৮** | **Customer Ledger** | `QA-TEST-Customer-02`: `5,900 Cr (PV7) + 600 Dr (SV1) - 400 Cr (SVR) - 200 Cr (CV1) = 5,900.00 Cr` | **PASS** *(Balance Sheet-এ Advance from Customers হয়েছে)* |
| **৯** | **Dashboards (5টি)** | Main/HRM, Inventory, Finance, POS, Procurement (`/admin/dashboard/procurement`) | **FAIL** *(Procurement 500, Finance/POS/Inventory গণনা ও চার্ট ত্রুটি)* |
| **১০** | **Reports (14টি গ্রুপ)** | TB, IS, BS, Day Book, Cash Book, Bank Book, Group Ledger, Purchase, Sale, Direct/Indirect CF, Retained Earnings, SOCE, Notes, Empty Reports *(Stock Detail ও Stock Summary বাদ)* | **FAIL** *(RE, SOCE, Group Ledger, IS, Notes, Purchase Report-এ ত্রুটি)* |

### চূড়ান্ত টাই-আউট ও Ground Truth (`2020-01-01` – `2026-12-31` / `as_of 2026-12-31`)
- **Cash in Hand Closing:** `94,150.00 Dr` (`100,000 + 200 - 100 - 5,950`) | **Bank:** `0.00`
- **Trial Balance:** Opening `100,000.00 = 100,000.00` | Period `25,350.00 = 25,350.00` | Closing `112,450.00 Dr = 112,450.00 Cr` (**Balanced**)
- **Income Statement Net Profit:** `197.35` *(Closing Stock `17,597.35`, Purchase `17,800`, Net Sales `200`, Office Exp `100`, Purchase Return `300`; TB মিল-চেক **মিলেনি**, পার্থক্য `17,597.35`)*
- **Balance Sheet:** Assets `94,150.00` = Liabilities `11,550.00` (`Supplier 5,650` + `Advance from Customers 5,900`) + Equity `82,600.00` (`Retained earnings 100,000` − `Current Year Loss 17,400`)
- **Direct & Indirect Cash Flow Closing:** `94,150.00` (**Reconciled**)
- **True Physical Stock (`stock_summaries`):** `146` units (`৳17,520.00`)

---

## ২. Issue List (সব Defect ও Finding)

```
Issue নং: 1
Status: PASS (UI Fixed — Backend Validation Note)
Severity: Critical
Module: Purchase
Page / URL: /admin/inventory-purchase-create
ধাপ (Reproduce): 1. Direct Purchase Create পেজে Branch, Warehouse, Ledger ও Custom Invoice "QA-TEST-EMPTY" পূরণ করুন। 2. কোনো প্রোডাক্ট আইটেম যোগ না করে সরাসরি "Save" বাটনে ক্লিক করুন।
দেখাচ্ছে (Shown): HTTP 500 Internal Server Error — TypeError: array_sum(): Argument #1 ($array) must be of type array, null given
হওয়ার কথা (Expected): কমপক্ষে ১টি প্রোডাক্ট যোগ করার জন্য ভ্যালিডেশন মেসেজ দেখিয়ে ফর্মেই আটকে দেওয়া।
Function: PurchaseRepositories::store() / PurchaseService::storeValidation()
File Path: app/Repositories/InventorySetup/PurchaseRepositories.php (এবং app/Services/InventorySetup/PurchaseService.php)
Line: 567 (এবং 67-79)
সমস্যা কী: storeValidation()-এ qty/unitprice/total/proName অ্যারে ফিল্ডের ভ্যালিডেশন না থাকায় null অ্যারেতে array_sum($request->qty) কল হয়ে সার্ভার ক্র্যাশ করে।
প্রমাণ: steps\1266\media_0.png | Network: POST /admin/inventory-purchase-store [500]
পুনঃযাচাই (2026-12-06): PASS (UI) — create.blade.php:469-478-এ ক্লায়েন্ট-সাইড চেক যুক্ত হওয়ায় প্রোডাক্ট ছাড়া Save ক্লিক করলে "Please add at least one product item before saving." SweetAlert দেখায়, POST /admin/inventory-purchase-store ফায়ার হয় না, এবং Save বাটন সচল থাকে। (নোট: সার্ভার-সাইড PurchaseService::storeValidation() ও PurchaseRepositories::store() L568-এ এখনো qty/proName অ্যারে ভ্যালিডেশন যোগ করা হয়নি।)
```

```
Issue নং: 2
Status: PASS (Route & Menu Disabled)
Severity: Critical
Module: Dashboard (Procurement)
Page / URL: /admin/dashboard/procurement
ধাপ (Reproduce): 1. সাইডবার বা সরাসরি ব্রাউজারে /admin/dashboard/procurement URL ওপেন করুন।
দেখাচ্ছে (Shown): HTTP 500 BadMethodCallException: Method App\Http\Controllers\Backend\Dashboard\ProcurementDashboardController::index does not exist.
হওয়ার কথা (Expected): বৈধ Procurement Dashboard প্রদর্শন করা (বা অকার্যকর রুট না রাখা)।
Function: ProcurementDashboardController::index()
File Path: app/Http/Controllers/Backend/Dashboard/ProcurementDashboardController.php (এবং routes/web.php)
Line: 8-11 (এবং routes/web.php:409)
সমস্যা কী: ওয়েব রুটে ProcurementDashboardController::index নির্ধারিত থাকলেও কন্ট্রোলার ক্লাস ও এর blade ফাইলটি সম্পূর্ণ ফাঁকা।
প্রমাণ: steps\89\media_0.png | Network: GET /admin/dashboard/procurement [500] | Regression #11
পুনঃযাচাই (2026-12-06): PASS — routes/web.php:409-এ /dashboard/procurement রুটটি কমেন্ট-আউট করা হয়েছে এবং Sidebar থেকেও লিংক সরানো হয়েছে। সরাসরি URL ওপেন করলে 500-এর বদলে 404 NOT FOUND আসে।
```

```
Issue নং: 3
Severity: Critical
Module: Stock Summary & Stock Detail Reports
Page / URL: /admin/report-stock-stocksummery এবং /admin/report-stock-stock
ধাপ (Reproduce): 1. Purchase (150), Sale (3), Purchase Return PRT00003 (2), Sale Return Good SVR00001 (1) ও Damaged SVR00004 (1) অনুমোদন করুন। 2. Current Stock, Stock Summary এবং Stock Detail মিলিয়ে দেখুন।
দেখাচ্ছে (Shown): Stock Summary-তে Stock In: 152, Stock Out: 4, Current Stock: 148, Total Value: 17,760.00 এবং Grand Total সারি 0 | 0 | 0 | 0 | 0.00। Stock Detail-ও 148 দেখায়।
হওয়ার কথা (Expected): Purchase Return (-2) Stock Out ও Sale Return Good (+1) Stock In হয়ে প্রকৃত স্টক 146 (ভ্যালু 17,520.00) এবং Grand Total সারিতে সব কলামের যোগফল দেখাবে।
Function: ReportController::stocksummery() এবং ReportController::stock()
File Path: app/Http/Controllers/Backend/Reports/ReportController.php (এবং resources/views/backend/pages/reports/stocksummery.blade.php)
Line: 6613, 6618, 6626-6627, 6670, 6683 (এবং blade 323-329)
সমস্যা কী: স্টক রিপোর্টের SQL CASE-এ "Purchase Return"-কে total_in এবং "Sale Return"-কে total_out ধরা হয়েছে; আর Grand Total ভেরিয়েবলগুলো blade-এ ক্যালকুলেট/পাসই করা হয়নি।
প্রমাণ: steps\934\media_0.png, steps\1374\media_0.png | Regression #5
```

```
Issue নং: 4
Status: PASS (Fixed)
Severity: Critical
Module: Product Ledger / Sale Return (Damaged)
Page / URL: /admin/report-stock-productledger
ধাপ (Reproduce): 1. SV00001-এর বিপরীতে Condition: "Damaged" দিয়ে Sale Return SVR00004 (Qty 1) তৈরি ও Approve করুন। 2. PR05709-এর Product Ledger ও Current Stock চেক করুন।
দেখাচ্ছে (Shown): Current Stock 146 থাকলেও Product Ledger-এ "SVR00004 | Sale Return (Damaged) - Local | In: +1 | Balance: 147" যোগ হয়ে Closing Stock 147 দেখায়।
হওয়ার কথা (Expected): Damaged Sale Return ভালো স্টকে যোগ না হয়ে Product Ledger-এর Closing Stock 146-ই থাকবে।
Function: ProductLedgerService::getProductLedgerData()
File Path: app/Services/InventorySetup/ProductLedgerService.php
Line: 418-464
সমস্যা কী: sale_return_details কোয়েরিতে sr.status = 'Approved' চেক করা হলেও srd.condition = 'good' ফিল্টার নেই, ফলে Damaged রিটার্নও স্টক IN হিসেবে গণনা হয়।
প্রমাণ: steps\918\media_0.png, steps\1259\media_0.png
পুনঃযাচাই (2026-12-06): PASS — ProductLedgerService.php:460-এ ($item->condition === 'good') ? (int) $item->returned_qty : 0 করা হয়েছে। ব্রাউজারে PR05709 চেক করে দেখা গেছে SVR00004 (Damaged) রোতে In: —, Out: — দেখিয়ে Balance 146-ই থাকে এবং চূড়ান্ত Closing Stock (101) DB stock_summaries (101)-এর সাথে মিলেছে।
```

```
Issue নং: 5
Status: PASS (Fixed)
Severity: Critical
Module: Retained Earnings Report
Page / URL: /admin/report-retained-earning
ধাপ (Reproduce): 1. Purchase 17,800 ও JV Office Staff Lunch 100 পোস্টিংয়ের পর Report -> Retained Earning ওপেন করুন।
দেখাচ্ছে (Shown): হেডার "Company Name", Opening Balance (100,000) অনুপস্থিত, Income: 500.00, Expenses: 0.00, Retained Earnings: 500.00।
হওয়ার কথা (Expected): কোম্পানি নাম "Water Technology BD Limited", Opening 100,000.00, Expenses 17,900.00 (বা Office Expenses 100.00 + COGS) সঠিকভাবে প্রদর্শন করা।
Function: ReportController::retainedearning()
File Path: app/Http/Controllers/Backend/Reports/ReportController.php (এবং resources/views/backend/pages/reports/retainedearning.blade.php)
Line: 2774 (এবং blade 90, 109-116)
সমস্যা কী: SQL-এ SUM(debit) - SUM(credit) লেখায় credit কলাম NULL থাকলে পুরো বিয়োগফল NULL হয় (COALESCE না থাকায় blade-এ 0.00 আসে); আর blade-এ company_name-এর বদলে name পড়া হয়।
প্রমাণ: steps\419\media_0.png | Regression #7
পুনঃযাচাই (2026-12-06): PASS — ReportController.php:2809-2829-এ COALESCE ও বছর merge এবং retainedearning.blade.php:92, 111-118-এ কোম্পানি নাম ও Opening Balance যুক্ত হয়েছে। ব্রাউজারে: Water Technology BD Limited | Opening Balance: 100,000.00 | 2026 (Income 12,500.00, Expenses 18,000.00, Retained Earnings 94,500.00)।
```

```
Issue নং: 6
Status: PASS (Fixed)
Severity: High
Module: Purchase & Debit Voucher (Due vs Discount)
Page / URL: /admin/inventory-purchase-show/6
ধাপ (Reproduce): 1. PV00001 (Gross 12,000, Discount 100, Net 11,900) তৈরি করুন। 2. DV00001 দিয়ে 5,950 টাকা পেমেন্ট ও Approve করুন। 3. PV00001-এর Show Invoice পেজ খুলুন।
দেখাচ্ছে (Shown): Subtotal: 12,000.00, Discount: 100.00, Net Total: 11,900.00, Paid: 5,950.00, কিন্তু Due: 6,050.00 দেখাচ্ছে।
হওয়ার কথা (Expected): Net Total 11,900 - Paid 5,950 = Due 5,950.00 হওয়া উচিত।
Function: DabitVoucherRepositories::approve()
File Path: app/Repositories/Settings/DabitVoucherRepositories.php
Line: 691
সমস্যা কী: $bill->due_amount = (float) $bill->grand_total - $totalPaid; হিসাব করায় discount বাদ দেওয়া হয় না।
প্রমাণ: steps\1082\media_0.png | Regression #1
পুনঃযাচাই (2026-12-06): PASS — DabitVoucherRepositories.php:693-694-এ $bill->due_amount = (float) $bill->grand_total - (float) $bill->discount - $totalPaid; করা হয়েছে। ব্রাউজার ও DB (purchases)-এ PV00001 (Net 11,900, Paid 5,950) -> Due: 5,950.00 (Partial) এবং PV00008 (Net 100, Paid 100) -> Due: 0.00 (Paid)।
```

```
Issue নং: 7
Status: PASS (Fixed)
Severity: High
Module: Purchase (Unit Price Readonly & Subtotal Bug)
Page / URL: /admin/inventory-purchase-create এবং PurchaseRepositories::store()
ধাপ (Reproduce): 1. Direct Purchase Create পেজে QA-TEST-Product-02 (PP 120) সিলেক্ট করে Unit Price 150 লেখার চেষ্টা করুন। 2. DB-তে purchases.subtotal চেক করুন।
দেখাচ্ছে (Shown): Unit Price ইনপুট readonly থাকায় 150 লেখা যায় না (120-এ সেভ হয়); আর DB-তে purchases.subtotal = 120.00 (ইউনিট প্রাইস, লাইন টোটাল নয়) সেভ হয়।
হওয়ার কথা (Expected): ক্রয় মূল্য এডিটযোগ্য হওয়া উচিত এবং subtotal-এ লাইন টোটালের যোগফল সেভ হওয়া উচিত।
Function: PurchaseRepositories::store()
File Path: resources/views/backend/pages/inventories/purchase/create.blade.php (এবং app/Repositories/InventorySetup/PurchaseRepositories.php)
Line: 259 (এবং Repo 569, 650, 703)
সমস্যা কী: #unitprice ইনপুটে readonly হার্ডকোড করা এবং store()-এ $purchase->subtotal = array_sum($request->unitprice) লেখা; এছাড়া invoice রিজেনারেট হলে Credit রো-তে পুরনো $request->invoice_no পড়ে।
প্রমাণ: steps\751\media_0.png
পুনঃযাচাই (2026-12-07): PASS — (১) create.blade.php (L257-259, L951-961) ও edit.blade.php-এ #unitprice থেকে readonly ও getUnitPrice() AJAX-এর readonly লক সরানো হয়েছে (purchase_price=850 > 0 এলেও এডিট করে 900x2=1800.00 হিসাব হয়েছে); (২) PurchaseRepositories.php-এ Direct Create (L572), Manual Create (L1608), Manual Update (L2141) ও Direct Update (L2824)-এ subtotal = array_sum($request->total) করা হয়েছে এবং store()-এ $finalInvoiceNo (L558) দিয়ে purchases, activity_log (L615), stocks (L653) ও AccountTransaction Debit/Credit (L688, L706)-এ একই ইনভয়েস নম্বর নিশ্চিত করা হয়েছে; (৩) লাইভ Create->DB->Edit->Show টেস্টে PV00011 (subtotal=1800.00, grand_total=1800.00, net_total=1700.00, Edit Discount->1750.00) ও পরে ক্লিন Delete সব যাচাইকৃত।
```

```
Issue নং: 8
Status: PASS (Fixed)
Severity: High
Module: Group Ledger
Page / URL: /admin/group-ledger-list
ধাপ (Reproduce): 1. Group Ledger-এ "- ASSETS", "- Equity & Liabilities", "- Current Liabilities", ও "- Reserve and Surplus" সিলেক্ট করে দেখুন।
দেখাচ্ছে (Shown): ASSETS Closing -11,750.00 (Cash 100,000 opening বাদ), Equity & Liabilities Row 5,650.00 কিন্তু Group Total -5,650.00, Reserve and Surplus Group Total 0.00 (Retained earnings 100,000 থাকা সত্ত্বেও)।
হওয়ার কথা (Expected): সব ডেসেন্ড্যান্ট অ্যাকাউন্টের opening_balance যোগ করে সঠিক চিহ্নসহ Group Total-এ সারির যোগফল দেখানো।
Function: ReportController::groupLedgerData() ও Group Ledger JS
File Path: app/Http/Controllers/Backend/Reports/ReportController.php (এবং resources/views/backend/pages/reports/legergrouplist.blade.php)
Line: 3600-3604 (এবং blade 334, 394)
সমস্যা কী: Controller শুধু প্যারেন্ট নোডের opening_balance নেয় (সাব-লেজারের opening বাদ পড়ে), এবং Blade Group Total-এ total_debit - total_credit হিসাব করে।
প্রমাণ: steps\279\media_0.png, steps\324\media_0.png, steps\346\media_0.png | Regression #3 & #4
পুনঃযাচাই (2026-12-06): PASS — ReportController.php:3758-3852-এ সব descendant opening_balance, balance_type সাইন, total_opening_balance/total_closing এবং single-ledger মোড ঠিক হয়েছে; এবং legergrouplist.blade.php-তে single hidden #selected_account_id + getSelectedAccountId() (সবশেষ non-empty মান) ও fetchSubGroups() ফিক্সের পর ব্রাউজারে পুনঃযাচাই সম্পন্ন হয়েছে। ক্যাসকেডিং ফিল্টারিং অপরিবর্তিত থেকে এখন - Accounts Payable (account_id=16) ও - Equity (account_id=10)-এ Search বাটন রিসেট না হয়ে সঠিক Date Range ও পরের Sub Group ড্রপডাউনসহ ডেটা লোড করে, Start Date বদলালে (2021-01-01) অটো-রিলোড হয়, এবং - Reserve and Surplus -> - Retained earnings (account_id=13) single-ledger মোডেও Search সঠিকভাবে কাজ করে (Opening/Closing 100,000.00)।
```

```
Issue নং: 9
Severity: High
Module: SOCE (Statement of Changes in Equity)
Page / URL: /admin/changes-in-equity
ধাপ (Reproduce): 1. 2020-01-01 থেকে 2026-12-31 সময়ের SOCE রিপোর্ট খুলুন এবং Balance Sheet Total Equity (82,600.00)-এর সাথে তুলনা করুন।
দেখাচ্ছে (Shown): Closing Total Equity: 100,000 (Current Year Loss -17,400 বা Net Profit 197.35-এর কোনো সারি নেই), তবুও ব্যানার দেখাচ্ছে "✓ Reconciled — Closing Total Equity matches the Balance Sheet."
হওয়ার কথা (Expected): Current Year Profit/Loss রো যুক্ত করে Closing Equity 82,600.00 (বা প্রকৃত Profit সহ) দেখানো এবং অসত্য Reconciled ব্যানার না দেখানো।
Function: StatementOfChangesInEquityController::changesInEquity()
File Path: app/Http/Controllers/Backend/Reports/StatementOfChangesInEquityController.php (এবং resources/views/backend/pages/reports/soce.blade.php)
Line: 95-100 (এবং blade 235)
সমস্যা কী: ব্যালেন্স শিট ইকুইটি চেক করার সময় শুধুমাত্র COA ID 10-এর লেজার ব্যালেন্স ধরা হয়, Balance Sheet-এর $currentYearProfit যোগ করা হয় না; আর $accruedNetProfit view-তে রেন্ডারই করা হয়নি।
প্রমাণ: steps\435\media_0.png | Regression #8
```

```
Issue নং: 10
Severity: High
Module: Income Statement & Balance Sheet Reconciliation
Page / URL: /admin/report-incomestatement-incomestatement এবং /admin/report-balancesheet-balancesheet
ধাপ (Reproduce): 1. Income Statement (2020-01-01 – 2026-12-31) ও Balance Sheet (2026-12-31) খুলুন এবং Profit তুলনা করুন।
দেখাচ্ছে (Shown): Income Statement Net Profit: +197.35 (TB মিল-চেক ✗ মিলেনি: পার্থক্য 17,597.35), Balance Sheet Current Year Loss: -17,400.00 (Total Assets 94,150.00 — ইনভেন্টরি 17,520/17,597.35 নেই), Finance Dashboard Net Profit: -17,000.00, Retained Earnings: 500.00।
হওয়ার কথা (Expected): সব আর্থিক রিপোর্টে লাভ ও স্টক অ্যাসেট সামঞ্জস্যপূর্ণ থাকা।
Function: ReportController::incomestatement() / balancesheet() ও PurchaseRepositories::store()
File Path: app/Http/Controllers/Backend/Reports/ReportController.php
Line: 4488-4489 (এবং 5596-5635)
সমস্যা কী: Purchase খরচ (ID 24)-এ ডেবিট হওয়ায় Inventory Asset লেজারে থাকে না; আবার incomestatement()-এ স্টক সমন্বয়বিহীন TB লাভের সাথে Net Profit বিয়োগ করায় সর্বদা Closing Stock সমান অমিল দেখায় (আর balancesheet()-এ priorYearAdjustment কমেন্ট আউট করা)।
প্রমাণ: steps\129\media_0.png, steps\145\media_0.png | Regression #2
```

```
Issue নং: 11
Status: PASS (Fixed & Responsive Updated)
Severity: High
Module: Finance Dashboard
Page / URL: /admin/dashboard/finance
ধাপ (Reproduce): 1. Finance Dashboard ওপেন করুন এবং প্রতিটি KPI কার্ড লেজার ও নিজের ব্রেকডাউনের সাথে মিলিয়ে দেখুন।
দেখাচ্ছে (Shown): Total Income: ৳600 (Sale Return 400 বাদ পড়েনি), Total Expenses: ৳17,900 (অথচ Expense Breakdown দেখায় ৳100), Net Profit: ৳-17,000, Pending Payments: ৳0 (অথচ AP Unpaid Bills ৳5,650), AP Overdue: ৳11,900।
হওয়ার কথা (Expected): Net Income ৳200, Expenses ৳100, Pending Payments ৳5,650 (বা মোট payable 11,550), এবং শিরোনাম "Finance Dashboard"।
Function: FinancialDashboardApiController::financialSummary() / kpis() ও FinanceDashboardController::index()
File Path: app/Http/Controllers/Api/FinancialDashboardApiController.php (এবং FinanceDashboardController.php)
Line: 85-117, 136 (এবং FinanceDashboardController.php:14)
সমস্যা কী: voucher_date ফিল্টারে COALESCE না থাকায় voucher_date=NULL থাকা Sale Return বাদ পড়ে; COGS/Purchase expenses কার্ডে যোগ হয়; Pending Payments-এ Payables (16)-এর বদলে Receivables (5) কল করা হয়েছে।
প্রমাণ: steps\48\media_0.png | Regression #10
পুনঃযাচাই (2026-12-07): PASS — (১) FinanceDashboardController.php:14-এ শিরোনাম 'Finance Dashboard' করা হয়েছে; (২) FinancialDashboardApiController.php-তে সব ডেট ফিল্টারে COALESCE(voucher_date, created_at) যোগ করায় voucher_date=NULL থাকা Sale Return (SVR00001, SVR00004) অন্তর্ভুক্ত হয়েছে, Total Income-এ Non-Op Income ও Expense Breakdown-এ Direct Expenses + Purchase/COGS যুক্ত করায় Total Income (৳236,800) - Total Expenses (৳143,900) = Net Profit (৳92,900) এবং Expense Breakdown ডোনাট (৳143,900) হুবহু মিলেছে; (৩) Pending Payments AP (parent 16)-এ নেওয়ায় ৳28,150 (1 Overdue) = AP Unpaid Bills ৳28,150 এবং FIFO aging সমন্বয়ের পর AP Overdue (৳28,150 <= ৳28,150) ও AR Overdue (৳124,700 <= ৳127,000) সঠিকভাবে মিলছে; (৪) finance.blade.php-তে Quirks Mode দূর, সব FontAwesome ৫ আইকন, রেঞ্জ সুইচ (Today -> All Time -> 7 Days) রিকভারি, Transactions -৳200 ফরম্যাটিং, 375x812 মোবাইলে Bank/Cash ও AR/AP Aging কার্ড লেআউট এবং 2025 vs 2026 Revenue Comparison স্ট্যাকড বার সব Desktop ও Mobile ভিউতে যাচাইকৃত।
```

```
Issue নং: 12
Status: PASS (Fixed & Responsive Updated)
Severity: High
Module: POS Dashboard
Page / URL: /admin/dashboard/pos
ধাপ (Reproduce): 1. POS Dashboard-এ Today, This Month এবং This Year ফিল্টার সিলেক্ট করে সব কার্ড ও চার্ট দেখুন।
দেখাচ্ছে (Shown): Top Selling Products: 1,800 (3*600 ডাবল গুণ); Customer Due: 400 ও Top Receivables: 400 (AR আসলে 0); Supplier Due KPI: 11,850 (Return 300 বাদ দেয়নি); নিচের Supplier Due উইজেট: "No supplier dues found"; PV-তে party "-" ও PV00001-এ "Paid" ব্যাজ; Sales vs Purchase চার্ট খালি।
হওয়ার কথা (Expected): Top Selling Products 600, Customer Due 0, Supplier Due 11,550 (বা 5,650), সঠিক পার্টি নাম ও সচল চার্ট।
Function: PosDashboardApiController::topProducts() / kpis() / supplierDue() / salesPurchaseTrend()
File Path: app/Http/Controllers/Api/PosDashboardApiController.php
Line: 150-168, 260, 883-940
সমস্যা কী: topProducts()-এ আগে থেকেই qty*rate থাকা price কলামকে আবার qty দিয়ে গুণ করা হয়; kpis()-এ purchase_return বাদ পড়ে; supplierDue() supplier_id=0 জয়েন করায় খালি হয়; Chart.js v3.9.1-এ v2 xAxes/yAxes কনফিগ ক্র্যাশ করে।
প্রমাণ: steps\64\media_0.png, steps\76\media_0.png, steps\82\media_0.png | Console: Invalid scale configuration for scale: yAxes / xAxes
পুনঃযাচাই (2026-12-07): PASS — (১) PosDashboardApiController.php-এ topProducts() (L424) ও productInvoices() (L450)-এ আগে থেকেই qty*rate সংরক্ষিত sales__details.price সরাসরি যোগ করা হয়েছে (This Month: QA-TEST-Product-02 = Qty 99 / 119,855 ও UF Membrane- MSFUF1070C = Qty 70 / 117,300; Today: 2,300 = Total Sales 2,300); (২) approvedSaleReturnsBySale() (L34), approvedPurchaseReturnsByPurchase() (L51), computeReceivableState() (L68) ও computePayableState() (L157) যুক্ত করে অনুমোদিত Sale/Purchase Return ও account_id->chart_of_accounts সমন্বয় করায় This Month & This Year-এ Customer Due (236,300) = Top Receivables (132,900 + 103,400 = 236,300) = Paid vs Due (236,300 Due, 200 Paid / 0.1%) এবং Supplier Due KPI (137,450) = Supplier Due উইজেট (131,550 + 5,900 = 137,450) ও সব Detail Modal হুবহু মিলেছে; (৩) recentPurchaseSales() (L718)-এ PV* ইনভয়েসের প্রকৃত পার্টি নাম, পার্টি-নাম সার্চ ফিল্টার এবং PV00001-এ 'Partial' ও SV00001-এ 'Paid' ব্যাজ এবং salesPurchaseTrend() (L376)-এ net_total (Dec Purchase 143,800) সচল হয়েছে; (৪) pos.blade.php-এ সব ভাঙা bi-* আইকন বদলে FontAwesome 5 (fas fa-*), Partial ব্যাজ (badge-warning), escHtml এবং 375x812 Mobile ও 1366x768 Desktop-এ শূন্য ওভারফ্লো রেসপন্সিভ লেআউট ও ১৮৮টি HTTP 200 রিকোয়েস্ট লাইভ ক্রোমে যাচাইকৃত।
```

```
Issue নং: 13
Severity: High
Module: Product Ledger (Branch Filter & Value)
Page / URL: /admin/report-stock-productledger
ধাপ (Reproduce): 1. Product Ledger-এ PR05709 সিলেক্ট করে Branch ড্রপডাউনে "BR00003 - RO Trading" দিয়ে Search দিন।
দেখাচ্ছে (Shown): BR00002 (Chemical Trading)-এরই সব 6টি রো (Closing 147) দেখায় এবং কোনো Unit Price/Value কলাম নেই।
হওয়ার কথা (Expected): RO Trading-এ কোনো লেনদেন না থাকায় 0টি রো দেখাবে এবং প্রতিটি রো-তে রেট/ভ্যালু কলাম থাকবে।
Function: ProductLedgerService::getProductLedgerData()
File Path: app/Services/InventorySetup/ProductLedgerService.php
Line: 14-16
সমস্যা কী: কন্ট্রোলার ৬টি প্যারামিটার পাঠালেও getProductLedgerData() মাত্র ৫টি প্যারামিটার নেয় এবং লাইন ১৬-তে $branch_id = 'all' হার্ডকোড করা।
প্রমাণ: steps\1297\media_0.png
```

```
Issue নং: 14
Severity: High
Module: Notes to Financial Statements
Page / URL: /admin/notes-to-financial-statements
ধাপ (Reproduce): 1. Notes to Financial Statements (as of 2026-12-31) ওপেন করে Note 2, Note 5 (AR Ageing) ও Note 6 (AP) দেখুন।
দেখাচ্ছে (Shown): Note 5 AR Ageing-এ 0-30 days: (5,900) নেগেটিভ; Note 6 AP: 5,650 (কাস্টমার-পার্টি 5,900 আলাদা দেখানো নেই); Note 2 Reserve & Surplus Closing 100,000 (চলতি বছরের ক্ষতি -17,400 নেই)।
হওয়ার কথা (Expected): AR Ageing নেগেটিভ না হয়ে Customer Advance আলাদা দেখানো এবং Reserve/AP নোট সম্পূর্ণ হওয়া।
Function: FinancialStatementController::notesToFinancialStatements() / buildAgeingSchedule()
File Path: app/Http/Controllers/Backend/Reports/FinancialStatementController.php
Line: 77-160, 403-433
সমস্যা কী: AR Ageing-এ Advance-কে Liabilities-এ রি-ক্লাসিফাই করা হয় না ও COA opening_balance উপেক্ষিত; AP Ageing নেই; Reserve & Surplus চলতি বছরের P&L আনে না।
প্রমাণ: steps\450\media_0.png | Regression #9
```

```
Issue নং: 15
Status: PASS (Fixed — Purchase Create)
Severity: Medium
Module: Purchase & Sale Create (Validation Lock & 0-Price Coercion)
Page / URL: /admin/inventory-purchase-create (এবং Purchase Return Create)
ধাপ (Reproduce): 1. Purchase Create-এ খালি ফর্মে Save ক্লিক করুন। 2. পুনরায় পেজ লোড করে 0 দামের প্রোডাক্ট (DuPont RO Membrane, Last PP:0) সিলেক্ট করে Qty 1 লিখে + Add Item দিন।
দেখাচ্ছে (Shown): (ক) খালি Save-এর পর Save বাটন চিরতরে disabled থাকে; (খ) Unit Price 0 ব্লক না করে নীরবে 1 বানিয়ে আইটেম যোগ করে ফেলে।
হওয়ার কথা (Expected): ভ্যালিডেশন ফেইলের পর Save বাটন সচল থাকবে এবং Unit Price 0 দিলে এরর দিয়ে ব্লক করবে।
Function: Global submit handler ও Purchase Create JS
File Path: resources/views/backend/layouts/partials/scripts.blade.php (এবং resources/views/backend/pages/inventories/purchase/create.blade.php)
Line: scripts.blade.php:317-319 (এবং create.blade.php:776-780)
সমস্যা কী: $('form').submit() নিঃশর্তভাবে submit বাটন disable করে (validation fail-এ re-enable করে না); আর qty input হ্যান্ডলার unitPrice <= 0 পেলে জোর করে 1 সেট করে দেয়।
প্রমাণ: steps\1225\media_0.png, steps\1326\media_0.png
পুনঃযাচাই (2026-12-06): PASS — (ক) scripts.blade.php:321-326 ও purchase/create.blade.php:471-478-এর পর খালি ফর্মে Save ক্লিক করলে "Please add at least one product item before saving." SweetAlert আসে ও Save বাটন সচল থাকে (নোট: master.blade.php:45-48-এ partials.scripts আগে লোড হওয়ায় create.blade.php:479-488-এ আইটেমসহ Branch/Warehouse খালি রাখলে সাবমিট লক হওয়ার মাইনর রিস্ক থাকে); (খ) purchase/create.blade.php:785-809-এ .qty ও .unitprice ইনপুট হ্যান্ডলারে unitPrice = 1 ওভাররাইট বন্ধ করায় Last PP:0 বা ম্যানুয়ালি Unit Price 0 লিখলেও 0-ই থাকে এবং + Add Item-এ "Unit price cannot be zero. Please enter a valid price." SweetAlert দেখিয়ে আইটেম যোগ হওয়া ব্লক করে (150 দিলে স্বাভাবিকভাবে যোগ হয়)।
```

```
Issue নং: 16
Status: PASS (Fixed — Summary Card Note)
Severity: Medium
Module: Purchase Report
Page / URL: /admin/report-purchase-purchase
ধাপ (Reproduce): 1. 2026-12-05 তারিখের জন্য Purchase Report রান করুন (PV00001 ও PV00007 প্রতিটিতে 100 টাকা করে Discount আছে)।
দেখাচ্ছে (Shown): Total Purchase Amount: 18,000.00 (Gross) এবং টেবিলে কোনো Discount কলাম নেই।
হওয়ার কথা (Expected): Discount কলামসহ Net Purchase Total 17,800.00 দেখানো (যাতে Trial Balance 17,800-এর সাথে মেলে)।
Function: ReportController::purchase()
File Path: app/Http/Controllers/Backend/Reports/ReportController.php (এবং resources/views/backend/pages/reports/purchase.blade.php)
Line: 334-441 (এবং blade 151-164)
সমস্যা কী: রিপোর্ট শুধুমাত্র purchases_details.total_price (gross) যোগ করে এবং header discount প্রদর্শন করে না; এছাড়া পেজিনেশন ও এক্সেল এক্সপোর্ট শুধু বর্তমান পেজের ডেটা নেয়।
প্রমাণ: steps\1197\media_0.png | Regression #14
পুনঃযাচাই (2026-12-06): PASS — ReportController.php:369 ও purchase.blade.php:162-166, 382-487-এ Discount ও Net Amount কলাম যোগ হয়েছে। ব্রাউজারে সব ৪টি PV (PV00010, PV00008, PV00001, PV00007)-এর ফুটার Total: Quantity 301.00 | Total Price 144,120.00 | Discount 320.00 | Net Amount 143,800.00 সঠিকভাবে দেখায়। (ছোট নোট: উপরের Total Purchase Amount কার্ডটি এখনো Gross 144,120.00 দেখায় এবং একাধিক পেজ হলে $totalDiscount বর্তমান পেজের রো থেকেই নেয়।)
```

```
Issue নং: 17
Severity: Medium
Module: Purchase Return & Sale Return (Missing Dedicated Reports & Invoice Link)
Page / URL: Sidebar -> Report, /admin/inventory-purchase-return-create
ধাপ (Reproduce): 1. Report মেনুতে Purchase Return বা Sale Return রিপোর্ট খুঁজুন। 2. Purchase Return Create ফর্মে PV00001 সিলেক্ট করার চেষ্টা করুন।
দেখাচ্ছে (Shown): Purchase Return ও Sale Return-এর কোনো ডেডিকেটেড রিপোর্ট নেই; Purchase Return ফর্মে মূল PV ইনভয়েস সিলেক্ট করার সুযোগ নেই এবং আংশিক রিটার্নও "Full" সেভ হয়।
হওয়ার কথা (Expected): উভয় রিটার্নের ডেডিকেটেড রিপোর্ট থাকা এবং মূল PV-র বিপরীতে রিটার্ন লিংক হওয়া।
Function: PurchaseReturnRepositories::store() / ReportController
File Path: app/Repositories/InventorySetup/PurchaseReturnRepositories.php (এবং routes/reports.php)
Line: 190, 197, 217
সমস্যা কী: original_purchase_id = null ও return_type = 'Full' হার্ডকোড করা এবং routes/reports.php-তে রিটার্ন রিপোর্ট রুট অনুপস্থিত।
প্রমাণ: steps\659\media_0.png | Regression #12
```

```
Issue নং: 18
Severity: Medium
Module: Purchase & Sale Edit / Delete & CV Bill-by-Bill
Page / URL: /admin/inventory-purchase-edit/6, /admin/inventory-purchase-list, /admin/sale-sale-list, /admin/settings-credit-voucher-create
ধাপ (Reproduce): 1. Purchase Edit-এ রো রিমুভ করে নতুন Qty 105 যোগ করুন। 2. Purchase/Sale List-এ Delete বাটনের অ্যাক্সেসিবিলিটি দেখুন। 3. Sale Return 400 অনুমোদনের পর CV Create-এ SV00001-এর Due দেখুন।
দেখাচ্ছে (Shown): (ক) Purchase Edit Sub-Total Qty 100+105=205 দেখায়; (খ) Delete `<a>` ট্যাগে href/role/tabindex না থাকায় কীবোর্ড/a11y-তে অদৃশ্য এবং CSRF ছাড়া GET-এ ডিলিট হয়; (গ) CV-তে SV00001-এর Due 600 দেখাচ্ছে (400 Return বাদ পড়েনি)।
হওয়ার কথা (Expected): Edit-এ সঠিক Qty 105, Delete বাটন accessible + POST/CSRF সুরক্ষিত, এবং CV-তে নিট Due 200 দেখানো।
Function: PurchaseRepositories::getList() / SaleRepositories::getList() / CreditVoucherController::checkBillByBill
File Path: app/Repositories/InventorySetup/PurchaseRepositories.php (এবং SaleReturnController.php, routes/inventory.php)
Line: 280 (এবং routes/inventory.php:271, routes/sale.php:22)
সমস্যা কী: ডিলিট লিংকে href না থাকায় accessibility tree উপেক্ষা করে; আর CV bill-by-bill কোয়েরিতে sales_return (`type=28`) ক্রেডিট বিয়োগ করে না।
প্রমাণ: steps\849\media_0.png, steps\1147\media_0.png
```

```
Issue নং: 19
Status: PASS (Fixed & UI Updated)
Severity: Medium
Module: Inventory Dashboard
Page / URL: /admin/dashboard/inventory
ধাপ (Reproduce): 1. Inventory Dashboard খুলে KPI কার্ড ও Distribution উইজেট দেখুন।
দেখাচ্ছে (Shown): Branches ও Warehouses কার্ডে "undefined" সাবটাইটেল; Branch-wise Stock Value-তে Chemical Trading "0% / ৳0"; Stock Movement Today ড্রপডাউনে "All Branches" লেবেলের ভেতর Warehouse তালিকা।
হওয়ার কথা (Expected): পরিচ্ছন্ন সাবটাইটেল, Chemical Trading-এ 100% / ৳17,520, এবং সঠিক Branch/Warehouse ফিল্টার।
Function: StoreDashboardApiController::branchDistribution() এবং store.blade.php
File Path: app/Http/Controllers/Api/StoreDashboardApiController.php (এবং resources/views/backend/pages/dashboard/store.blade.php)
Line: 288-291 (এবং blade 244-257, 614-618)
সমস্যা কী: branchDistribution()-এ whereNull('warehouse_id')->orWhere('warehouse_id', 0) ফিল্টার করায় ওয়্যারহাউজে থাকা স্টক বাদ পড়ে; আর blade-এ sub:'' না দেওয়ায় undefined রেন্ডার হয়।
প্রমাণ: steps\41\media_0.png
পুনঃযাচাই (2026-12-06): PASS — (১) store.blade.php-এ metricCard()-এ default sub='' এবং Branches ('Active branches') ও Warehouses ('Active warehouses') সাবটাইটেল যোগ করায় "undefined" দূর হয়েছে; (২) StoreDashboardApiController::branchDistribution() ও branchStockDetails() থেকে whereNull('warehouse_id') বাদ দেওয়া হয়েছে এবং পরবর্তীতে ইউজারের চাহিদা অনুযায়ী store.blade.php থেকে Branch-wise Stock Value সেকশন হাইড করে Warehouse-wise Stock Value কার্ডে মোট Products / Qty ('2 Products · 151 Qty'), Stock Value ('৳72,120'), প্রগ্রেস বারসহ Total Stock Share ('100%') এবং নিচে Warehouse Name ('TONGI 01') দেখানো হয়েছে (ক্লিক করলে TONGI 01 - Stock Breakdown মোডালে Grand Total ৳72,120 দেখায়); (৩) Stock Movement Today ড্রপডাউনে "All Warehouses" লেবেল ও stockMovement()-এ warehouse_id ফিল্টার ঠিক করা হয়েছে (80/80 রিকোয়েস্ট HTTP 200)।
```

```
Issue নং: 20
Severity: Medium
Module: Indirect Cash Flow
Page / URL: /admin/report-indirect-cashflow
ধাপ (Reproduce): 1. 2026-12-05 – 2026-12-06 সময়ের Indirect Cash Flow রিপোর্ট দেখুন।
দেখাচ্ছে (Shown): Net Profit (Loss): -17,400, (Increase)/Decrease in Inventories: "-", "fainancing Activities" বানান ভুল; Reconciliation দেখালেও Net Profit Income Statement (197.35)-এর সাথে মেলে না।
হওয়ার কথা (Expected): Income Statement-এর Net Profit ও Inventories পরিবর্তন (-17,597.35 বা -17,520) ব্যবহার করে Operating Cash Flow বের করা।
Function: ReportController::indirectcashflow()
File Path: app/Http/Controllers/Backend/Reports/ReportController.php
Line: 2367-2370, 2568-2574
সমস্যা কী: কোডে আগে inventory change হিসাব করেও লাইন 2367-2370-এ $inventoryChange = ['current' => 0, 'previous' => 0] দিয়ে হার্ডকোড ০ করে দেওয়া হয়েছে।
প্রমাণ: steps\403\media_0.png, steps\412\media_0.png | Regression #6
```

```
Issue নং: 21
Severity: Medium
Module: Global JavaScript & Bank Book
Page / URL: প্রায় সব Admin/Report পেজ এবং /admin/report-bank-book
ধাপ (Reproduce): 1. যেকোনো অ্যাডমিন বা রিপোর্ট পেজে DevTools Console দেখুন। 2. Bank Book পেজে Account ড্রপডাউন খুলুন।
দেখাচ্ছে (Shown): কনসোলে প্রতিটি পেজে লাল এরর (Cannot read properties of null 'classList', Failed to create chart x2, _buttons undefined, IndexSizeError, Sale Create-এ Swal is not defined, COA-তে mdbTreeview is not defined); Bank Book ড্রপডাউনে শুধু "Cash at Bank" থাকে, কোনো সাব-ব্যাংক অ্যাকাউন্ট নেই।
হওয়ার কথা (Expected): কনসোল এররমুক্ত থাকা এবং Bank Book-এ সব ব্যাংক অ্যাকাউন্ট নির্বাচন করা যাওয়া।
Function: scripts.blade.php / ReportController::bankbook()
File Path: resources/views/backend/layouts/partials/scripts.blade.php (এবং ReportController.php)
Line: scripts.blade.php:77, 314 (এবং ReportController.php:2788)
সমস্যা কী: dashboard3.js ও Stepper সব পেজে নিঃশর্তভাবে চালানো হয়; আর bankbook() শুধু parent ID 6 (বা 8) রিটার্ন করে সাব-অ্যাকাউন্ট আনে না।
প্রমাণ: steps\229\media_0.png | Console red errors across all tested pages
```

```
Issue নং: 22
Severity: Low
Module: Customer Code Generation & Misc UI Typos
Page / URL: /admin/inventory-setup-customer-create, Finance Dashboard, GRN Report, Check Register
ধাপ (Reproduce): 1. Customer তৈরি করার পর DB ID ও generated Customer Code তুলনা করুন। 2. Finance Dashboard, GRN Report ও Check Register-এর টেক্সট দেখুন।
দেখাচ্ছে (Shown): (ক) Customer DB ID 2 হলেও code জেনারেট হয়েছে CU00001 (পূর্বে সফট-ডিলিট থাকলে ডুপ্লিকেট code তৈরির ঝুঁকি); (খ) "Financ Dashbord", "Good Recive Note Report", "fainancing Activities", Check Register ব্রেডক্রাম্ব ভুল।
হওয়ার কথা (Expected): withTrashed() + ইউনিকনেস চেকসহ ইউনিক কোড জেনারেশন এবং সঠিক বানান/ব্রেডক্রাম্ব।
Function: CustomerController::create() / CustomerRepositories::store()
File Path: app/Http/Controllers/Backend/InventorySetup/CustomerController.php
Line: 62-68 (এবং SaleController.php:79-85)
সমস্যা কী: latest('id') কোয়েরিতে withTrashed() ব্যবহার না করায় সফট-ডিলিটেড কাস্টমারের পর একই কোড পুনরায় তৈরি হওয়ার ঝুঁকি থাকে।
প্রমাণ: steps\282\media_0.png (ID 2 -> CU00001) | Regression #15
```

```
Issue নং: 23
Severity: Medium (FINDING — মানবিক সিদ্ধান্ত প্রয়োজন)
Module: Purchase / Customer Ledger / Balance Sheet
Page / URL: /admin/inventory-purchase-create, /admin/report-ledger-ledger, /admin/report-balancesheet-balancesheet
ধাপ (Reproduce): 1. Direct Purchase-এ পার্টি হিসেবে Customer (QA-TEST-Customer-02) সিলেক্ট করে PV00007 (5,900) সেভ করুন।
দেখাচ্ছে (Shown): Purchase ফর্মে Customer সিলেক্ট করা যায় (এবং Invoice-এ "Supplier: QA-TEST-Customer-02" লেবেল দেখায়); Customer লেজার Credit 5,900.00 দেখায়, Group Ledger AR-এ লাল রঙে -5,900.00 দেখায়, এবং Balance Sheet সেটিকে "ADVANCE FROM CUSTOMERS" (5,900.00) হিসেবে Liabilities-এ দেখায়।
হওয়ার কথা (Expected): ব্যবসায়িক নীতি অনুযায়ী কাস্টমার থেকে ক্রয় অনুমোদিত হলে সেটিকে আলাদা Payable বা ক্লিয়ারিং হিসেবে দেখানো, নাকি Purchase ফর্মে শুধু Supplier-এ সীমাবদ্ধ রাখা — সিদ্ধান্ত প্রয়োজন।
Function: PurchaseController::getLedgers() / ReportController::balancesheet()
File Path: app/Http/Controllers/Backend/Reports/ReportController.php
Line: 5512-5525
সমস্যা কী: কাস্টমার অ্যাকাউন্ট (AR)-এর ক্রেডিট ব্যালেন্সকে Balance Sheet স্বয়ংক্রিয়ভাবে Advance from Customers ধরে নেয়, যদিও এটি মূলত Purchase Payable।
প্রমাণ: steps\1351\media_0.png, steps\145\media_0.png
```

```
Issue নং: 24
Status: PASS (Fixed & Responsive Updated)
Severity: High
Module: HRM Dashboard
Page / URL: /admin/dashboard/hrm
ধাপ (Reproduce): 1. HRM Dashboard ওপেন করে KPI কার্ড ও ক্লিক মডাল, Position Distribution, Quick Actions, Attendance Search, Calendar ও Mobile (375x812) ভিউ পরীক্ষা করুন।
দেখাচ্ছে (Shown): (১) dashboard-style.css <link> @section('styles')-এর বাইরে থাকায় পেজ Quirks Mode-এ লোড হতো; (২) Total Employees KPI 103 দেখালেও ক্লিক মডেলে 99 জন দেখাতো (4 জন Inactive সহ) এবং Absent Today 53 দেখাতো; (৩) সব bi-* আইকন অদৃশ্য ও ক্যালেন্ডার Prev/Next বাটন খালি; (৪) department-distribution ডুপ্লিকেট কল ও Attendance Search-এ debounce ছিল না; (৫) 375x812 মোবাইলে ক্যালেন্ডারের শুক্রবার কলাম চ্যাপ্টা হয়ে অন্য ৬ দিন সংকুচিত হতো এবং empty-state বক্সে ৩৫০px ফাঁকা জায়গা/স্ক্রলবার থাকতো।
হওয়ার কথা (Expected): Standards Mode, KPI ও মডাল সংখ্যা মিল থাকা, সব FontAwesome ৫ আইকন দৃশ্যমান, একবার API কল + debounced সার্চ এবং Desktop/Mobile উভয়ে পরিচ্ছন্ন লেআউট।
Function: HrmDashboardApiController::kpis() / kpiDetails() / quickActions() ও hrm.blade.php
File Path: app/Http/Controllers/Api/HrmDashboardApiController.php এবং resources/views/backend/pages/dashboard/hrm.blade.php
Line: Controller L23, L191, L302, L366
সমস্যা কী: kpis()-এ Active ফিল্টার বাদ পড়া ও ইন-অ্যাক্টিভ/লেফট এমপ্লয়ি উপস্থিতি যুক্ত হওয়ায় KPI বনাম মডালে অমিল হয়; bi-* CSS লোড না হওয়ায় আইকন অদৃশ্য থাকে; .cal-grid-এ repeat(7, 1fr)-এ minmax(0, 1fr) না থাকায় মোবাইলে শুক্রবার টেক্সট অন্য কলাম চাপে ফেলে।
পুনঃযাচাই (2026-12-07): PASS — (১) HrmDashboardApiController.php-এ kpis() (L23) ও kpiDetails() (L191)-এ status='Active' ও employee_status='present' সমন্বয় করায় Total Employees (99 = 99), Present Today (47 = 47, 47.5%), Absent Today (52 = 52), On Leave (0) হুবহু মিলেছে (47 + 52 + 0 = 99), departmentDistribution() (L302) পজিশন নাম trim() এবং quickActions() (L366)-এ FontAwesome 5 (fa-*) আইকন বসানো হয়েছে; (২) hrm.blade.php-এ stylesheet @section('styles') ও JS @section('scripts')-এ নেওয়ায় Quirks Mode দূর হয়েছে, ডুপ্লিকেট department-distribution কল অপসারিত (১ বার কল), সব bi-* বদলে fas fa-* আইকন, Attendance Search-এ 350ms debounce ও escHtml, ২-কলাম Quick Actions গ্রিড, কমপ্যাক্ট empty-state, ক্যালেন্ডারে আজকের তারিখ (Dec 7) হাইলাইট ও ডিম overflow তারিখ যুক্ত হয়েছে; (৩) 1366x768 Desktop ও 375x812 Mobile-এ ২-কলাম Position Distribution, ৭টি সমান প্রস্থের ক্যালেন্ডার কলাম, শূন্য horizontal overflow এবং ৯০/৯০ HTTP 200 রিকোয়েস্ট লাইভ ক্রোমে যাচাইকৃত।
```

---

## ৩. যেসব বিষয় সঠিকভাবে কাজ করেছে (Working Correctly)

1. **Product Setup & Sale Price Persistence (Regression #16 Fixed):** `QA-TEST-Product-02`-এ Purchase Price `120` ও Sale Price `200` উভয়ই সেভ ও Edit পেজে সঠিকভাবে সংরক্ষিত থেকেছে।
2. **Sale Create, Unpaid Edit, Edge Validations ও Sale Report:** `SV00001` তৈরি, Qty `2 -> 3` এডিট (ডাবল এন্ট্রি ছাড়া), `0`-দাম ব্লক, ওভার-স্টক ব্লক, এবং `Sale Report` (১ প্রোডাক্ট = ১ রো, `600.00`) সঠিকভাবে কাজ করেছে।
3. **DV / CV Approve Buttons (Regression #13 Fixed) ও JV Posting:** `DV00001` (`5,950`), `CV00001` (`200`), ও `JV00001` (`100`) একবার ক্লিকেই অনুমোদিত/পোস্ট হয়েছে এবং `Cash in Hand` সঠিকভাবে **`94,150.00`**-এ নেমেছে।
4. **Pending Return Isolation & `approved_by` FK:** `PRT00003`, `SVR00001`, `SVR00004` পেন্ডিং অবস্থায় স্টক বা লেজার বদলায়নি এবং Approve করার সময় `SQLSTATE 1452` এরর ছাড়াই `approved_by = 1` সেভ হয়েছে।
5. **Current Stock (`146` / `17,520.00`), Supplier Ledger (`5,650.00 Cr`), Customer Ledger (`5,900.00 Cr`):** তিনটিই গাণিতিকভাবে ১০০% সঠিক ও Trial Balance-এর সাথে মিল আছে।
6. **Trial Balance (`112,450.00 = 112,450.00`), Day Book (`25,350.00 = 25,350.00`), Cash Book (`94,150.00`), Direct Cash Flow (`94,150.00 Reconciled`), এবং Empty-state Reports:** সবগুলো HTTP 200-এ সঠিকভাবে লোড ও মিল হয়েছে।

---

## ৪. সবচেয়ে বড় ৫টি Issue (Top 5 Critical/High Issues)

1. **Stock Summary ও Stock Detail-এ Return সাইন উল্টানো + Grand Total ০ (Issue #3):** `Purchase Return` কে IN ও `Sale Return` কে OUT ধরায় প্রকৃত স্টক `146`-এর বদলে `148` দেখায় এবং Footer যোগফল সর্বদা `0` থাকে (`ReportController.php:6613-6683`)।
2. **Product Ledger-এ Damaged Sale Return স্টকে যোগ + Branch ফিল্টার অকার্যকর (Issue #4 & #13):** Damaged রিটার্ন `SVR00004` স্টক বাড়িয়ে `147` দেখায় এবং Branch ড্রপডাউন `$branch_id = 'all'` হার্ডকোডের কারণে কাজই করে না (`ProductLedgerService.php:16, 418-464`)।
3. **আইটেম ছাড়া Purchase Save করলে HTTP 500 `TypeError` ও Procurement Dashboard-এ HTTP 500 ক্র্যাশ (Issue #1 & #2):** ভ্যালিডেশন ঘাটতি (`PurchaseRepositories.php:567`) এবং খালি কন্ট্রোলার (`ProcurementDashboardController.php`) সরাসরি 500 ক্র্যাশ ঘটায়।
4. **আর্থিক রিপোর্টগুলোর ৪ রকম Profit ও অসত্য Reconciliation (Issue #5, #9, #10):** Income Statement (`+197.35`), Balance Sheet / TB (`-17,400`), Finance Dashboard (`-17,000`), এবং Retained Earnings (`+500`, `Expenses 0.00` — SQL NULL বিয়োগের কারণে) একে অন্যের সাথে মেলে না; তদুপরি SOCE (`100,000` vs BS `82,600`) মিথ্যা `✓ Reconciled` ব্যানার দেখায়।
5. **PV Due-তে Discount বাদ না পড়া (`6,050` vs `5,950`) এবং Group Ledger-এর Sign/Opening ত্রুটি (Issue #6 & #8):** `DabitVoucherRepositories::approve()` (`L691`) `grand_total` থেকে পেমেন্ট বাদ দেয়, এবং Group Ledger (`ReportController.php:3600` ও `legergrouplist.blade.php:334`) সাব-লেজারের opening বাদ দিয়ে ভুল চিহ্নে total দেখায়।

---

## ৫. ফিক্স পুনঃযাচাই আপডেট (`2026-12-06` – `2026-12-07`)

উপরের Issue লিস্ট থেকে ফিক্স করার পর যে ১৩টি ইস্যু পুনঃযাচাই করা হয়েছে:

| Issue নং | মডিউল / রিপোর্ট | বর্তমান স্ট্যাটাস | সংক্ষিপ্ত ফলাফল |
|---|---|---|---|
| **#1** | Purchase Create (খালি আইটেম Save) | **PASS** *(UI Fixed)* | ক্লায়েন্ট-সাইডে SweetAlert দিয়ে ব্লক হয় (`Save` enabled থাকে); ব্যাকএন্ড অ্যারে ভ্যালিডেশন নোট রয়ে গেছে |
| **#2** | Procurement Dashboard | **PASS** *(Disabled)* | `routes/web.php:409` ও Sidebar থেকে সরানো হয়েছে (`500` এর বদলে `404`) |
| **#4** | Product Ledger (Damaged Return) | **PASS** | `SVR00004 (Damaged)` `In: —` দেখায়; Closing `101` = DB `stock_summaries` `101` |
| **#5** | Retained Earnings Report | **PASS** | কোম্পানি নাম, `Opening 100,000.00`, Income/Expense merge সঠিকভাবে কাজ করছে |
| **#6** | PV Due vs Discount (`DabitVoucherRepositories`) | **PASS** | `PV00001` Due `5,950.00` (`Partial`), `PV00008` Due `0.00` (`Paid`) |
| **#7** | Purchase (Unit Price & Subtotal) | **PASS** | `#unitprice` এডিটযোগ্য (`850->900`), `purchases.subtotal = sum(total)` (`1800.00`), `$finalInvoiceNo` সমন্বয় — Create/Edit/Show ও ক্লিন Delete যাচাইকৃত |
| **#8** | Group Ledger | **PASS** | হিসাব, Opening, Sign, Single-Ledger, Group `Search` ও Date-change auto-reload সবই ঠিকভাবে কাজ করছে |
| **#11** | Finance Dashboard | **PASS** | `Finance Dashboard` শিরোনাম, `COALESCE` Sale Return, KPI=Breakdown (`৳143,900`), `Pending Payments=AP (৳28,150)`, FIFO Overdue, ও Desktop/Mobile UI সব ঠিক |
| **#12** | POS Dashboard | **PASS** | `topProducts` ডাবল গুণ বন্ধ, Sale/Purchase Return ও `Supplier Due` (`137,450`) সমন্বয়, `Customer Due` (`236,300`) টাই-আউট, `PV*` পার্টি নাম ও `Partial` ব্যাজ, `fas` আইকন এবং Desktop/Mobile UI সব ঠিক |
| **#15** | Purchase Create (Validation Lock & 0-Price) | **PASS** *(Purchase Create)* | খালি `Save`-এ বাটন সচল থাকে; `0` দামে `+ Add Item` SweetAlert দিয়ে ব্লক হয় (`1` হয় না) |
| **#16** | Purchase Report | **PASS** *(Note)* | `Discount` ও `Net Amount` (`143,800.00`) কলাম ও ফুটার ঠিক; উপরের কার্ড Gross দেখায় |
| **#19** | Inventory Dashboard | **PASS** | `undefined` দূর, `Branch-wise` হাইড, নতুন Warehouse কার্ড (`Products/Qty`, `৳72,120`, প্রগ্রেস বার `%`, নাম) ও `All Warehouses` ফিল্টার সব ঠিক |
| **#24** | HRM Dashboard | **PASS** | Quirks Mode দূর, KPI=Modal (`99`, `47`, `52`), একবার API কল + debounced সার্চ, `fas` আইকন, সমান ৭-কলাম Mobile ক্যালেন্ডার ও UI সব ঠিক |
