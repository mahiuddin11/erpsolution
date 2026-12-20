# QA টেস্ট রিপোর্ট — মডিউল ০১: PURCHASE (ক্রয় মডিউল)

**তারিখ:** ২০২৬-১২-০৩  
**অ্যাপ্লিকেশন URL:** `http://127.0.0.1:8000` (স্থানীয় Laragon / Headed Visible Chrome, Remote Debugging `127.0.0.1:9222`)  
**টেস্ট করা মডিউল:** শুধুমাত্র **Module 01: PURCHASE** (রিড-অনলি কোড ও ডাটাবেস যাচাইসহ — কোনো কোড বা ডাটাবেস স্ট্রাকচার পরিবর্তন করা হয়নি)  
**ব্যবহৃত ব্রাঞ্চ ও ওয়্যারহাউজ:** `BR00002 - Chemical Trading` (ID: `2`) এবং `WH00005 - TONGI 01` (ID: `5`) *(ফর্মে আগে থেকে সিলেক্ট করা ছিল না, ম্যানুয়ালি সিলেক্ট করা হয়েছে)*

---

## ১. সারসংক্ষেপ টেবিল (Summary Table: Step 0 – Step 10)

মোট **১১টি প্রধান ধাপের মধ্যে ৪টি PASS** (মাইনর নোট/ফাইন্ডিংসহ) এবং **৭টি FAIL** হয়েছে।

| Step | কী টেস্ট করা হয়েছে | PASS / FAIL | তৈরি হওয়া ইনভয়েস / ভাউচার / রেকর্ড নম্বর |
|---|---|---|---|
| **Step 0 (0a–0g)** | Setup: Category, Brand, Unit, Product, Supplier, Customer ও অটো-তৈরি COA লেজার | **PASS** | Category: `QA-TEST-Membrane` (ID `35`), Brand: `QA-TEST-Brand` (ID `86`), Unit: `QA-TEST-Pcs` (ID `34`), Product: `QA-TEST-UF Membrane` (`PR05711`, ID `5711`), Supplier: `QA-TEST-Supplier` (`SP00488`, ID `490`, COA `3165`), Customer: `QA-TEST-Customer` (`CU00309`, ID `310`, COA `3166`) |
| **Step 1 (1a–1d)** | সাপ্লায়ার `QA-TEST-Supplier` থেকে Due Purchase (`10 x 200 = 2,000`), Purchase List ও Subtotal যাচাই | **PASS** *(UX/DB ফাইন্ডিংসহ)* | `PV00001` (DB ID `2`, Custom Invoice: `QA-PV-001`) |
| **Step 2 (2a–2c)** | কাস্টমার পার্টি `QA-TEST-Customer` থেকে Purchase (`10 x 220 = 2,200` দেওয়ার চেষ্টা) | **FAIL** | `PV00003` (DB ID `3`, Custom Invoice: `QA-PV-002` — `Unit Price` readonly থাকায় `220`-এর বদলে `200` / `2,000.00`-এ সেভ হয়েছে) |
| **Step 3 (3a–3c)** | Current Stock → Stock Summery → Product Ledger তিন-মুখী স্টক মিল-চেক | **FAIL** | `PR05711` Qty: `20` (তিন রিপোর্টেই মিল আছে), কিন্তু Stock Summery `Grand Total` সারি শূন্য, `PR05710` ভ্যালু অমিল (`0.00` vs `600.00`), এবং Stock Summery রো ক্লিকে Product Ledger খোলে না |
| **Step 4 (4a–4d)** | Reports → Purchase Report (ফুল পিরিয়ড), মোট হিসাব, Unit Price কলাম ও Excel Export | **PASS** | `PV00001` ও `PV00003` (মোট Qty `20.00`, মোট `4,000.00`, SheetJS Excel এক্সপোর্ট সম্পন্ন; মাল্টি-প্রোডাক্ট ক্রয় DB-তে না থাকায় একক রো যাচাই হয়েছে) |
| **Step 5 (5a–5c)** | Party Ledger যাচাই (`QA-TEST-Supplier` ও `QA-TEST-Customer`) ও ইনভয়েস লিংক | **PASS** *(FINDING-সহ)* | `QA-TEST-Supplier` (`3165`): `2,000.00 Cr` (`PV00001`), `QA-TEST-Customer` (`3166`): `2,000.00 Cr` (`PV00003`) — কাস্টমার অ্যাকাউন্ট ASSETS-এ থেকে Credit ব্যালেন্স দেখানো একটি FINDING |
| **Step 6 (6a–6c)** | Group Ledger যাচাই (`Accounts Payable` ও `Accounts Receivable`) | **FAIL** | AP: `QA-TEST-Supplier` `+2,000.00` (কিন্তু Group Total `-2,000.00`), AR: `QA-TEST-Customer` `-2,000.00`, Search বাটনে ফিল্টার রিসেট ত্রুটি |
| **Step 7 (7a–7e)** | Trial Balance, Income Statement, Balance Sheet ও আন্তঃরিপোর্ট সামঞ্জস্য যাচাই | **FAIL** | TB Balanced (`4,000.00 = 4,000.00`), কিন্তু Income Statement (`+600.00`) ও TB (`-4,000.00`)-এ `4,600.00` অমিল এবং Balance Sheet-এ Total Assets `0.00` (স্টক নেই) |
| **Step 8 (8a–8c)** | Purchase Return (`PV00001` থেকে Qty `4 x 200 = 800`), Approve এবং পরবর্তী স্টক/লেজার/TB যাচাই | **FAIL** | `PRT00001` (DB ID `1`, Status: `pending` → `approved`) — Current Stock (`16`), Product Ledger (`16`), Supplier Ledger (`1,200.00 Cr`), TB (`4,000.00`) ঠিক আছে, কিন্তু **Stock Summery রিটার্ন `4` কে `Stock Out`-এর বদলে `Stock In`-এ যোগ করে `24` (`4,800.00`) দেখিয়েছে** |
| **Step 9 (9a–9d)** | Edge / Negative টেস্ট (`Unit Price 0`, খালি ফর্ম Save, ডেট ফিল্ড, Product Name/Date সার্চ) | **FAIL** | `0` দাম দিলে ব্লক না করে `1` বানিয়ে দেয়, খালি Save-এ বাটন চিরতরে `disabled` হয় এবং হেডার পূরণ করে আইটেম ছাড়া Save দিলে **HTTP 500 `TypeError`** ক্র্যাশ করে |
| **Step 10 (10a–10f)** | সব ড্যাশবোর্ড (Main/HRM, Inventory, Finance, POS, Procurement) যাচাই ও কোড মিলানো | **FAIL** | Inventory ড্যাশবোর্ডে `undefined` সাবটাইটেল ও Branch ভ্যালু `৳0`, Finance-এ `Pending Payments ৳0`, POS-এ রিটার্ন `800` বাদ পড়েনি ও নিচের `Supplier Due` খালি, `/admin/dashboard/procurement`-এ **HTTP 500 ক্র্যাশ** |

---

## ২. চূড়ান্ত টাই-আউট সংখ্যা (Final Tie-Out Numbers — Step 8 রিটার্নের পর)

সময়কাল: `2020-01-01` থেকে `2026-12-31` (`Balance Sheet` তারিখ: `2026-12-31`)

| রিপোর্ট / হিসাব | চূড়ান্ত মান (Actual) | মন্তব্য |
|---|---|---|
| **Trial Balance — Period Total (Dr / Cr)** | Debit: **`4,800.00`** / Credit: **`4,800.00`** | Purchase `4,000.00 Dr`, Supplier `800.00 Dr` ও `2,000.00 Cr`, Customer `2,000.00 Cr`, Purchase Return `800.00 Cr` |
| **Trial Balance — Closing Total (Dr / Cr)** | Debit: **`4,000.00`** / Credit: **`4,000.00`** | Balanced (`Purchase 4,000.00 Dr`, `Supplier 1,200.00 Cr`, `Customer 2,000.00 Cr`, `Purchase Return 800.00 Cr`) |
| **Trial Balance Implied Profit** | **`-3,200.00`** | Income (`800.00`) − Expense (`4,000.00`) |
| **Income Statement — Net Profit** | **`600.00`** (`Profitable`) | Purchase `4,000.00` − Closing Stock `3,800.00` = COGS `200.00`; Gross/Operating `-200.00` + Purchase Return `800.00` = **`600.00`** |
| **Income Statement — TB Match Banner** | **NOT MATCHED** (পার্থক্য **`3,800.00`**) | `"Trial Balance মিল-চেক ✗ মিলেনি: পার্থক্য 3,800.00 — Net Profit 600.00, TB লাভ -3,200.00 (Opening 0.00, Closing 3,800.00)"` |
| **Balance Sheet — Total Assets (A)** | **`0.00`** | Current Assets `0.00`, Fixed Assets `0.00` *(দোকানে থাকা `3,800.00` টাকার স্টক Balance Sheet-এ নেই)* |
| **Balance Sheet — Total Liabilities + Equity (B+C)** | **`0.00`** | Liabilities `3,200.00` (`QA-TEST-Supplier 1,200.00` + `Advance from Customers: QA-TEST-Customer 2,000.00`) + Equity `Current Year Loss -3,200.00` = `0.00` |
| **Current Stock (`QA-TEST-UF Membrane` / `PR05711`)** | Qty: **`16`** \| Value: **`3,200.00`** | গড় দর `200.00` (`16 x 200.00 = 3,200.00`); (`PR05710`-সহ মোট Qty `22`, Current Stock মোট ভ্যালু `3,200`) |
| **Stock Summery (`PR05711`) — *ত্রুটিপূর্ণ*** | Qty: **`24`** \| Value: **`4,800.00`** | **DEFECT:** রিটার্ন `4` কে `Stock Out`-এর বদলে `Stock In`-এ যোগ করায় `16`-এর পরিবর্তে `24` দেখাচ্ছে |
| **Supplier Closing Balance (`QA-TEST-Supplier` / `SP00488`)** | **`1,200.00 Cr`** | `2,000.00 Cr (PV00001)` − `800.00 Dr (PRT00001)` |
| **Customer Closing Balance (`QA-TEST-Customer` / `CU00309`)** | **`2,000.00 Cr`** | `2,000.00 Cr (PV00003)` *(Step 2a-তে দাম `220` দেওয়া না যাওয়ায় `2,200`-এর বদলে `2,000`)* |

---

## ৩. প্রাপ্ত সব DEFECT এবং FINDING-এর তালিকা (Code ও DB প্রমাণসহ)

> **নোট:** নিচের সব কোড ও ডাটাবেস যাচাই শুধুমাত্র রিড-অনলি পদ্ধতিতে করা হয়েছে; কোনো কোড বা ডাটাবেস পরিবর্তন করা হয়নি।

### DEFECT-01 [Critical — Step 8b-2]: Stock Summery রিপোর্টে Purchase Return `Stock In`-এ যোগ হয়ে স্টক বাড়িয়ে দেয়
- **ধাপ:** Step 8b-2 (`Report -> Stock Summery`)
- **কী করা হয়েছে:** `PRT00001` (Qty `4`, `QA-TEST-UF Membrane`) অনুমোদন করার পর `/admin/report-stock-stocksummery` রিপোর্ট সার্চ করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** `Opening: 0`, `Stock In: 20`, `Stock Out: 4`, `Current Stock: 16`, `Total Value: 3,200.00`।
- **বাস্তব ফলাফল:** `Stock In: 24`, `Stock Out: 0`, `Current Stock: 24`, `Total Value: 4,800.00` দেখাচ্ছে (`16`-এর বদলে `24`, অর্থাৎ `+8` বেশি)।
- **স্ক্রিনশট:** `C:\Users\Water Technology\.gemini\antigravity\brain\5d6dcf62-b1e9-4895-9e7f-294484b3ca34\.system_generated\steps\937\media_0.png`
- **কোড কারণ:** `app/Http/Controllers/Backend/Reports/ReportController.php` -> `stocksummery()` লাইন **6613**, **6626**, **6670**-এ `"Purchase Return"` স্ট্যাটাসকে `total_in` / `+stocks.quantity` তালিকায় রাখা হয়েছে (এবং `"Sale Return"` কে `total_out`-এ রাখা হয়েছে, লাইন **6618, 6627, 6683**)।
- **ডাটাবেস প্রমাণ (`stocks`, `stock_summaries`):**
  ```sql
  SELECT id, product_id, branch_id, warehouse_id, quantity, invoice_no, status FROM stocks WHERE product_id = 5711;
  -- ফলাফল: id=3 (PV00001, Qty 10, 'Purchase'), id=4 (PV00003, Qty 10, 'Purchase'), id=5 (PRT00001, Qty 4, 'Purchase Return')
  SELECT id, product_id, quantity FROM stock_summaries WHERE product_id = 5711;
  -- ফলাফল: quantity = 16
  ```

### DEFECT-02 [Critical — Step 9b]: আইটেম ছাড়া (হেডার পূরণ করে) Direct Purchase Save করলে HTTP 500 `TypeError` ক্র্যাশ
- **ধাপ:** Step 9b (`/admin/inventory-purchase-create`)
- **কী করা হয়েছে:** `Custom Invoice`, `Branch`, `Warehouse`, `Ledger` পূরণ করে কোনো প্রোডাক্ট রো যোগ না করে `Save` বাটনে ক্লিক করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** ভ্যালিডেশন মেসেজ দিয়ে সাবমিট ব্লক হওয়া উচিত, কখনোই 500 এরর নয়।
- **বাস্তব ফলাফল:** `POST /admin/inventory-purchase-store` রিকোয়েস্টে **`HTTP 500 TypeError`** ক্র্যাশ: `array_sum(): Argument #1 ($array) must be of type array, null given`।
- **স্ক্রিনশট:** `C:\Users\Water Technology\.gemini\antigravity\brain\645cb272-d954-4897-ab37-03183b722b00\.system_generated\steps\123\media_0.png`
- **কোড কারণ:** `app/Services/InventorySetup/PurchaseService.php` -> `storeValidation()` (লাইন **67–79**)-এ `qty`, `unitprice`, `total`, `proName` এর কোনো `required|array|min:1` ভ্যালিডেশন নেই; ফলে `app/Repositories/InventorySetup/PurchaseRepositories.php` -> `store()` (লাইন **567**: `array_sum($request->qty)`) `null` পেয়ে ক্র্যাশ করে।

### DEFECT-03 [Critical — Step 10d]: `/admin/dashboard/procurement` রুটে HTTP 500 `BadMethodCallException` ক্র্যাশ
- **ধাপ:** Step 10d (`Procurement Dashboard`)
- **কী করা হয়েছে:** সাইডবারে Procurement Dashboard না থাকায় সরাসরি `/admin/dashboard/procurement` ভিজিট করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** বৈধ Procurement Dashboard প্রদর্শন করা অথবা 404/রিমুভ করা রুট।
- **বাস্তব ফলাফল:** **`HTTP 500 BadMethodCallException`**: `Method App\Http\Controllers\Backend\Dashboard\ProcurementDashboardController::index does not exist.`
- **স্ক্রিনশট:** `C:\Users\Water Technology\.gemini\antigravity\brain\645cb272-d954-4897-ab37-03183b722b00\.system_generated\steps\304\media_0.png`
- **কোড কারণ:** `app/Http/Controllers/Backend/Dashboard/ProcurementDashboardController.php` (লাইন **8–11**) ক্লাসটি সম্পূর্ণ ফাঁকা — কোনো `index()` মেথড নেই।

### DEFECT-04 [High — Step 2a]: Direct Purchase Create ফর্মে `Unit Price` ফিল্ডটি `readonly`, তাই প্রোডাক্টের ডিফল্ট দামের বাইরে নতুন দামে (যেমন `220`) ক্রয় এন্ট্রি করা যায় না
- **ধাপ:** Step 2a (`/admin/inventory-purchase-create`)
- **কী করা হয়েছে:** `QA-TEST-UF Membrane` (Purchase Price `200`) সিলেক্ট করে `Unit Price` ফিল্ডে `220` লেখার চেষ্টা করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** ক্রয়ের সময় প্রকৃত ক্রয়মূল্য (`220`) ইনপুট দিয়ে মোট `2,200` সেভ করা যাবে।
- **বাস্তব ফলাফল:** `Unit Price` এবং `Total` ইনপুট `readonly` থাকায় `220` লেখা যায়নি; ক্রয় `200` (`2,000.00`) দরে সেভ হয়েছে (`PV00003`)। প্রথম আইটেম যোগ করার পরও `readonly` অদ্ভুতভাবে বদলায়, কিন্তু প্রাথমিক অবস্থায় ব্লক থাকে।
- **স্ক্রিনশট:** `C:\Users\Water Technology\.gemini\antigravity\brain\9dbdd30c-2e38-4d29-9b8f-9cffbd3a6c5a\.system_generated\steps\765\media_0.png`
- **কোড কারণ:** `resources/views/backend/pages/inventories/purchase/create.blade.php` লাইন **257–259**-এ `#unitprice` ইনপুটে `readonly` অ্যাট্রিবিউট হার্ডকোড করা আছে।

### DEFECT-05 [High — Step 7b / 7d / 7e]: Balance Sheet-এ ক্রয়কৃত স্টক Asset হিসেবে আসে না এবং Income Statement ও Trial Balance-এর মধ্যে `3,800.00` (আগে `4,600.00`) অমিল
- **ধাপ:** Step 7b, 7d, 7e (`Income Statement` & `Balance Sheet`)
- **কী করা হয়েছে:** ক্রয় (`4,000.00`) ও রিটার্ন (`800.00`) শেষে `Income Statement` এবং `Balance Sheet` চেক করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** স্টক (`3,800.00`) Balance Sheet-এ Current Asset হিসেবে দেখাবে এবং Income Statement-এর Net Profit ও Trial Balance-এর লাভ-ক্ষতি এক হবে।
- **বাস্তব ফলাফল:** Balance Sheet-এ `Total Assets = 0.00` দেখায় (স্টক নেই); Income Statement `Net Profit = 600.00` দেখায় অথচ Trial Balance-এ ক্ষতি `-3,200.00` (`Trial Balance মিল-চেক ✗ মিলেনি: পার্থক্য 3,800.00`)। Balance Sheet-এর Equity (`Current Year Loss: -3,200.00`) Income Statement-এর `+600.00`-এর সাথে মেলে না।
- **স্ক্রিনশট:**  
  - Income Statement (Pre-return): `C:\Users\Water Technology\.gemini\antigravity\brain\5d6dcf62-b1e9-4895-9e7f-294484b3ca34\.system_generated\steps\324\media_0.png`  
  - Income Statement (Post-return): `C:\Users\Water Technology\.gemini\antigravity\brain\645cb272-d954-4897-ab37-03183b722b00\.system_generated\steps\321\media_0.png`  
  - Balance Sheet (Post-return): `C:\Users\Water Technology\.gemini\antigravity\brain\645cb272-d954-4897-ab37-03183b722b00\.system_generated\steps\342\media_0.png`
- **কোড ও ডাটাবেস কারণ:**  
  - `PurchaseRepositories.php` -> `store()` (লাইন **687–700**)-এ ক্রয়ের ডেবিট এন্ট্রি কোনো Inventory Asset অ্যাকাউন্টে না দিয়ে সরাসরি Expense অ্যাকাউন্ট `Purchase` (`account_id = 24`) এ দেওয়া হয় (`account_transactions` id `5, 7`)।  
  - `ReportController.php` -> `incomestatement()` (লাইন **4439–4447**) ফিজিক্যাল `stocks` টেবিল থেকে `$closingStock` (`3,800.00`) বাদ দেয়, কিন্তু `balancesheet()` (লাইন **5405–5624**) শুধুমাত্র `account_transactions` থেকে হিসাব করে (যেখানে কোনো Inventory অ্যাসেট পোস্টিং নেই)।

### DEFECT-06 [High — Step 1c Code/DB + Step 1d]: `purchases.subtotal` কলামে লাইন টোটালের বদলে ইউনিট প্রাইসের যোগফল (`array_sum($request->unitprice)`) সেভ হয়
- **ধাপ:** Step 1c, 1d (কোড ও ডাটাবেস যাচাই)
- **কী করা হয়েছে:** `PV00001` (`10 x 200 = 2,000`) ও `PV00003` (`10 x 200 = 2,000`) সেভ করার পর `purchases` টেবিল ও `PurchaseRepositories::store()` চেক করা হয়েছে। *(একটি আইটেম থাকায় Purchase List-এ `Unit Price` `200` ঠিক দেখালেও মাল্টি-আইটেমে এটি সব পণ্যের ইউনিট প্রাইসের যোগফল দেখাবে।)*
- **প্রত্যাশিত ফলাফল:** `purchases.subtotal`-এ লাইন টোটালের যোগফল (`2,000.00`) সেভ হওয়া উচিত, অথবা ডাটাটেবলে বাস্তব `Unit Price` দেখানো উচিত।
- **বাস্তব ফলাফল:** ডাটাবেসে `purchases.subtotal = 200.00` সেভ হয়েছে (যা Purchase List-এ `"Unit Price"` কলাম হিসেবে রেন্ডার হয়)।
- **কোড ও ডাটাবেস প্রমাণ:**  
  - `app/Repositories/InventorySetup/PurchaseRepositories.php` -> `store()` লাইন **569**: `$purchase->subtotal = array_sum($request->unitprice);`  
  - `SELECT id, invoice_no, quantity, subtotal, grand_total FROM purchases;` -> `PV00001`: `subtotal = 200.00`, `grand_total = 2000.00`; `PV00003`: `subtotal = 200.00`, `grand_total = 2000.00`।  
  - *(বোনাস কোড বাগ: `PurchaseRepositories::store()` লাইন **685** `$invoice_no ?? $request->invoice_no` ব্যবহার করে, কিন্তু লাইন **703** ক্রেডিট রো-তে পুরনো `$request->invoice_no` ব্যবহার করে — ফলে ইনভয়েস ডুপ্লিকেট রিজেনারেট হলে ডেবিট ও ক্রেডিট রো-তে ভিন্ন ইনভয়েস নম্বর পড়ে যাবে!)*

### DEFECT-07 [High — Step 6a]: Group Ledger-এ `Accounts Payable` Group Total-এ ভুল চিহ্ন (`-2,000.00`) ও Search বাটনে ফিল্টার রিসেট
- **ধাপ:** Step 6a (`/admin/group-ledger-list`)
- **কী করা হয়েছে:** `- Equity & Liabilities` -> `- Current Liabilities` -> `- Accounts Payable` নির্বাচন করা হয়েছে এবং `Search` বাটনে ক্লিক করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** `Accounts Payable` Group Total-এ সারির যোগফল **`+2,000.00`** দেখানো উচিত এবং `Search` বাটন নির্বাচিত গ্রুপ ধরে রাখবে।
- **বাস্তব ফলাফল:**  
  1. রো-তে `QA-TEST-Supplier = 2,000.00` দেখালেও `Group Total` সারিতে **`-2,000.00`** দেখাচ্ছে।  
  2. `Search` বাটনে ক্লিক করলে URL-এ শেষে একটি খালি `&account_id=` যোগ হয় (`?start_date=...&account_id=9&account_id=15&account_id=16&account_id=`), ফলে পুরো গ্রুপ সিলেকশন মুছে গিয়ে `"Please select a group to view data"` দেখায়।
- **স্ক্রিনশট:**  
  - Sign error: `C:\Users\Water Technology\.gemini\antigravity\brain\5d6dcf62-b1e9-4895-9e7f-294484b3ca34\.system_generated\steps\201\media_0.png`  
  - Search reset: `C:\Users\Water Technology\.gemini\antigravity\brain\5d6dcf62-b1e9-4895-9e7f-294484b3ca34\.system_generated\steps\140\media_0.png`
- **কোড কারণ:**  
  - `resources/views/backend/pages/reports/legergrouplist.blade.php` লাইন **334**: `${formatNumber(data.summary.total_debit - data.summary.total_credit)}` (অ্যাকাউন্টের ন্যাচার/ক্লোজিং ব্যালেন্স যোগ না করে সবসময় `debit - credit` করে)।  
  - একই ফাইল লাইন **55** ও **245**: প্রতিটি ডাইনামিক `<select>`-এ `name="account_id"` থাকায় GET সাবমিটে শেষ খালি ড্রপডাউন আগের মান ওভাররাইট করে।

### DEFECT-08 [High — Step 8a & 8b-5]: Purchase Return-এ মূল ক্রয় ইনভয়েস (`PV00001`) লিংক নেই, `4/10` রিটার্নকেও `Full` লেবেল দেয় এবং মূল ক্রয়ে রিটার্ন তথ্য আপডেট হয় না
- **ধাপ:** Step 8a, 8b-5 (`/admin/inventory-purchase-return-create` ও `/admin/inventory-purchase-show/2`)
- **কী করা হয়েছে:** `PV00001`-এর `10`টির মধ্যে `4`টি পণ্য রিটার্ন (`PRT00001`) তৈরি ও অনুমোদন করা হয়েছে এবং `PV00001` চেক করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** রিটার্ন ফর্মে মূল Purchase Invoice (`PV00001`) সিলেক্ট করা যাবে, টাইপ `Partial` হবে এবং মূল ইনভয়েস `PV00001`-এ `Returned 4 of 10` / স্ট্যাটাস আপডেট দেখাবে।
- **বাস্তব ফলাফল:** ফর্মে Purchase Invoice সিলেক্টরই নেই, লিস্টে `Type: Full` দেখায় এবং `PV00001` ইনভয়েস ও লিস্টে রিটার্ন হওয়া ৪টি পণ্যের কোনো চিহ্ন নেই (`Qty 10, Due 2,000.00`)।
- **স্ক্রিনশট:**  
  - Create form: `C:\Users\Water Technology\.gemini\antigravity\brain\5d6dcf62-b1e9-4895-9e7f-294484b3ca34\.system_generated\steps\391\media_0.png`  
  - `PV00001` after return: `C:\Users\Water Technology\.gemini\antigravity\brain\5d6dcf62-b1e9-4895-9e7f-294484b3ca34\.system_generated\steps\887\media_0.png`
- **কোড ও ডাটাবেস কারণ:**  
  - `app/Repositories/InventorySetup/PurchaseReturnRepositories.php` -> `store()` লাইন **190** (`$purchaseReturn->original_purchase_id = null;`), লাইন **197** (`$purchaseReturn->return_type = 'Full';`), লাইন **217** (`'purchase_detail_id' => null;`) হার্ডকোড করা।  
  - `SELECT id, return_no, original_purchase_id, return_type FROM purchase_returns;` -> `original_purchase_id = NULL`, `return_type = 'Full'`।

### DEFECT-09 [High — Step 8a & 9b]: খালি ভ্যালিডেশন ফেইল করলে `Save` / `Save Return` বাটন চিরতরে `disabled` হয়ে যায়
- **ধাপ:** Step 8a ও Step 9b (`Purchase Create` এবং `Purchase Return Create`)
- **কী করা হয়েছে:** Branch/Product ছাড়াই `Save` বা `Save Return` বাটনে ক্লিক করে SweetAlert এরর পপআপে `OK` চাপা হয়েছে।
- **প্রত্যাশিত ফলাফল:** এরর মেসেজ দেখানোর পর ইউজার ইনপুট ঠিক করে পুনরায় `Save` করতে পারবে।
- **বাস্তব ফলাফল:** `Save` / `Save Return` বাটন চিরতরে `disabled` হয়ে যায়, পেজ রিলোড না করে আর সাবমিট করা যায় না।
- **স্ক্রিনশট:**  
  - Purchase Create: `C:\Users\Water Technology\.gemini\antigravity\brain\645cb272-d954-4897-ab37-03183b722b00\.system_generated\steps\65\media_0.png`  
  - Purchase Return Create: `C:\Users\Water Technology\.gemini\antigravity\brain\5d6dcf62-b1e9-4895-9e7f-294484b3ca34\.system_generated\steps\622\media_0.png`
- **কোড কারণ:** `resources/views/backend/layouts/partials/scripts.blade.php` লাইন **317–319**-এ গ্লোবাল `$('form').submit(...)` হ্যান্ডলার সব `button[type='submit']` কে `disabled` করে দেয়, কিন্তু `needs-validation` `e.preventDefault()` করলে আর এনাবল করে না।

### DEFECT-10 [High — Step 9a]: Direct Purchase-এ `Unit Price = 0` আইটেম ব্লক না করে JS নিজে থেকেই দাম `1` বানিয়ে রো যোগ করে দেয়
- **ধাপ:** Step 9a (`/admin/inventory-purchase-create`)
- **কী করা হয়েছে:** `Last PP: 0` এমন একটি প্রোডাক্ট (`Magnatic Contactor 50A`) সিলেক্ট করে `Qty = 1` লিখে `+ Add Item` ক্লিক করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** `Unit Price = 0` থাকলে এরর মেসেজ দেখিয়ে আইটেম যোগ করা ব্লক করবে।
- **বাস্তব ফলাফল:** কোনো ব্লক না করে `Unit Price` `0` থেকে নীরবে **`1`** করে দিয়ে আইটেম (`Total: 1`) যোগ করে ফেলেছে।
- **স্ক্রিনশট:** `C:\Users\Water Technology\.gemini\antigravity\brain\645cb272-d954-4897-ab37-03183b722b00\.system_generated\steps\191\media_0.png`
- **কোড কারণ:** `resources/views/backend/pages/inventories/purchase/create.blade.php` লাইন **776–780**-এ `on('input', '.qty', ...)` ইভেন্টে `if (isNaN(unitPrice) || unitPrice <= 0) { unitPrice = 1; parent.find('.unitprice').val(unitPrice); }` লেখা থাকায় `#add_item`-এর `unitprice <= 0` চেক (লাইন **644**) কখনো ট্রিগারই হয় না!

### DEFECT-11 [Medium — Step 3b]: Stock Summery রিপোর্টের `Grand Total` সারি সব কলামে `0` দেখায় এবং `PR05710`-এর ভ্যালু Current Stock-এর সাথে মেলে না
- **ধাপ:** Step 3b (`/admin/report-stock-stocksummery` vs `/admin/inventory-currentStock-list`)
- **কী করা হয়েছে:** `Stock Summery` রান করে `Grand Total` সারি এবং `PR05710` ভ্যালু `Current Stock`-এর সাথে তুলনা করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** `Grand Total` সারিতে মোট স্টক ও ভ্যালুর যোগফল থাকবে এবং দুই রিপোর্টে একই পণ্যের দাম ও ভ্যালু মিলবে।
- **বাস্তব ফলাফল:** `Grand Total` সারিতে `0 | 0 | 0 | 0 | 0.00` দেখাচ্ছে। এছাড়া `PR05710` Current Stock-এ `0.00` কিন্তু Stock Summery-তে `600.00` (`Avg Price 100.00`)।
- **স্ক্রিনশট:** `C:\Users\Water Technology\.gemini\antigravity\brain\9dbdd30c-2e38-4d29-9b8f-9cffbd3a6c5a\.system_generated\steps\852\media_0.png`
- **কোড ও ডাটাবেস কারণ:**  
  - `resources/views/backend/pages/reports/stocksummery.blade.php` লাইন **323–329**-এ `$totalOpening`, `$totalIn`, `$totalOut`, `$totalCurrent`, `$grandTotalValue` ভেরিয়েবল ব্যবহার করা হয়েছে, কিন্তু `ReportController.php` -> `stocksummery()` (লাইন **6587–6747**) সেগুলো ক্যালকুলেট বা পাসই করেনি!  
  - `PR05710`-এর `stocks` টেবিলে (`id=1`) `10 x 100` রেকর্ড থাকলেও `purchases_details`-এ কোনো রো না থাকায় `Current Stock` / `StoreDashboardApiController::avgPriceByProduct()` `0` দেয়, অথচ `stocksummery()` `stocks` টেবিল থেকে `100.00` হিসাব করে।

### DEFECT-12 [Medium — Step 3c]: Report -> Stock Summery-তে প্রোডাক্ট রো ক্লিক করলে Product Ledger খোলে না
- **ধাপ:** Step 3c (`/admin/report-stock-stocksummery`)
- **কী করা হয়েছে:** `Stock Summery` টেবিলের `PR05711` সারিতে ক্লিক করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** সংশ্লিষ্ট প্রোডাক্টের `Product Ledger` খোলা উচিত (যেমন `Current Stock` পেজ থেকে খোলে)।
- **বাস্তব ফলাফল:** কোনো মোডাল বা পেজ নেভিগেশন কাজ করে না।
- **স্ক্রিনশট:** `C:\Users\Water Technology\.gemini\antigravity\brain\9dbdd30c-2e38-4d29-9b8f-9cffbd3a6c5a\.system_generated\steps\860\media_0.png`
- **কোড কারণ:** `resources/views/backend/pages/reports/stocksummery.blade.php` লাইন **299–317**-এ `<tr>` রো-গুলোতে কোনো লিংক বা ক্লিক হ্যান্ডলার নেই।

### DEFECT-13 [Medium — Step 9d]: Purchase List-এ প্রোডাক্ট নাম দিয়ে সার্চ কাজ করে না
- **ধাপ:** Step 9d (`/admin/inventory-purchase-list`)
- **কী করা হয়েছে:** Search বক্সে `QA-TEST-UF Membrane` লিখে সার্চ করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** `PV00001` ও `PV00003` খুঁজে পাওয়া উচিত।
- **বাস্তব ফলাফল:** `"No matching records found"` দেখায়।
- **স্ক্রিনশট:** `C:\Users\Water Technology\.gemini\antigravity\brain\645cb272-d954-4897-ab37-03183b722b00\.system_generated\steps\228\media_0.png`
- **কোড কারণ:** `app/Repositories/InventorySetup/PurchaseRepositories.php` -> `getList()` (লাইন **200–219**)-এ `details.product` রিলেশনে কোনো `orWhereHas` সার্চ কন্ডিশন নেই।

### DEFECT-14 [Medium — Step 1a]: `Custom Invoice` ফিল্ডের লেবেলে `*` নেই কিন্তু ব্যাকএন্ডে `required`, এবং ফেইল করলে পুরো ফর্ম মুছে যায়
- **ধাপ:** Step 1a (`/admin/inventory-purchase-create`)
- **কী করা হয়েছে:** `Custom Invoice` ফাঁকা রেখে সাবমিট করা হয়েছে।
- **প্রত্যাশিত ফলাফল:** অত্যাবশ্যকীয় হলে `*` চিহ্ন থাকবে এবং এরর হলে ফর্মের ডেটা ধরে রাখবে।
- **বাস্তব ফলাফল:** `"The custom invoice field is required."` দেখিয়ে পুরো ফর্ম (ব্রাঞ্চ, ওয়্যারহাউজ, লেজার, আইটেম) ফাঁকা হয়ে যায়।
- **স্ক্রিনশট:** `C:\Users\Water Technology\.gemini\antigravity\brain\9dbdd30c-2e38-4d29-9b8f-9cffbd3a6c5a\.system_generated\steps\521\media_0.png`
- **কোড কারণ:** `PurchaseService.php` -> `storeValidation()` লাইন **73** (`'custom_invoice' => 'required|unique:purchases,custom_invoice'`)।

### DEFECT-15 [Medium — Step 10b / 10c / 10d]: ড্যাশবোর্ডের একাধিক গণনা, ফিল্টার ও UI ত্রুটি (নীচের ড্যাশবোর্ড টেবিলে বিস্তারিত)
1. **Inventory Dashboard (`/admin/dashboard/inventory`):**
   - `Branches` ও `Warehouses` কার্ডে আক্ষরিক **`"undefined"`** টেক্সট (`store.blade.php` লাইন **244–257**-এ `sub: ''` বাদ পড়েছে)।
   - `Branch-wise Stock Value`-এ `Chemical Trading` **`0% / ৳0`** দেখায় (`StoreDashboardApiController.php` -> `branchDistribution()` লাইন **288–291** `whereNull('warehouse_id')->orWhere('warehouse_id', 0)` ফিল্টার করায় ওয়্যারহাউজে থাকা স্টক বাদ পড়ে)।
   - `Stock Movement Today` ড্রপডাউনে লেবেল `All Branches` কিন্তু লিস্ট আসে ওয়্যারহাউজের (`store.blade.php` লাইন **614–618**)।
   - স্ক্রিনশট: `C:\Users\Water Technology\.gemini\antigravity\brain\645cb272-d954-4897-ab37-03183b722b00\.system_generated\steps\269\media_0.png`
2. **Finance Dashboard (`/admin/dashboard/finance`):**
   - শিরোনাম বানান ভুল: `"Financ Dashbord"` (`FinanceDashboardController.php` লাইন **14**)।
   - `Pending Payments: ৳0` কিন্তু `Unpaid Bills Amount: ৳1,200` (`FinancialDashboardApiController.php` লাইন **136**-এ Payables-এর বদলে Receivables `buildAgingReport(5, ...)` কল করা হয়েছে)।
   - `Total Expenses: ৳4,000` (রিটার্ন `800` বাদ না দিয়ে) কিন্তু `Expense Breakdown` এ `"No expense data found"`।
   - স্ক্রিনশট: `C:\Users\Water Technology\.gemini\antigravity\brain\645cb272-d954-4897-ab37-03183b722b00\.system_generated\steps\286\media_0.png`
3. **POS Dashboard (`/admin/dashboard/pos`):**
   - `Supplier Due` KPI কার্ড **`4,000`** দেখায় (রিটার্ন `800` বাদ দেয় না; `PosDashboardApiController.php` লাইন **162–166**-এ `purchase_return` টাইপ বাদ পড়েছে)।
   - নিচের `Supplier Due` উইজেট **`No supplier dues found`** দেখায় (`PosDashboardApiController.php` লাইন **903**-এ `suppliers.id = account_transactions.supplier_id` জয়েন করে, কিন্তু Direct Purchase `supplier_id = 0` সেভ করে — `PurchaseRepositories.php` লাইন **716**)।
   - `Paid vs Due` (`0%`), `Customer Due` (`0`), `Top Receivables` (`No receivables found`), `Top Selling Products` (`2,640` vs `700`), পার্টি নাম `-` এবং Chart.js v3 (`yAxes`/`xAxes`) এরর।
   - স্ক্রিনশট: `C:\Users\Water Technology\.gemini\antigravity\brain\645cb272-d954-4897-ab37-03183b722b00\.system_generated\steps\296\media_0.png`

### DEFECT-16 [Low/Medium — Global JS]: প্রায় সব পেজেই কনসোল JavaScript এরর
- **বাস্তব ফলাফল:** প্রতিটি অ্যাডমিন পেজেই `Uncaught TypeError: Cannot read properties of null (reading 'classList')` (`scripts.blade.php:314` `new Stepper(...)`), `Failed to create chart: can't acquire context from the given item` x2 (`scripts.blade.php:77` `dashboard3.js` সব পেজে লোড হয়), রিপোর্টে `Cannot read properties of undefined (reading '_buttons')`, এবং ক্লিকে `IndexSizeError: getRangeAt(0)`।

---

### FINDING-গুলো (Human Decision প্রয়োজন)

1. **FINDING-01 (Step 2a & 5b): কাস্টমার পার্টি থেকে Purchase করার ফলে কাস্টমার লেজারে Credit (Payable) ব্যালেন্স তৈরি হওয়া**
   - `QA-TEST-Customer` (`CU00309`, `chart_of_accounts.id = 3166`) `ASSETS -> CURRENT ASSETS -> ACCOUNTS RECEIVABLE`-এর অধীনে (`balance_type = debit`), অথচ `PV00003` ক্রয়ের পর এর ব্যালেন্স **`2,000.00 Cr`** হয়েছে।
   - Ledger রিপোর্টে এটি `2,000.00 Cr` দেখায়, Group Ledger (`ACCOUNTS RECEIVABLE`)-এ লাল রঙে **`-2,000.00`** দেখায়, আর Balance Sheet-এ কোডের (`ReportController.php` লাইন **5512–5525**) মাধ্যমে `Liabilities -> ADVANCE FROM CUSTOMERS`-এ **`2,000.00`** হিসেবে স্থানান্তরিত হয়েছে। এছাড়া Purchase List ও Invoice-এ পার্টি লেবেল `"Supplier: QA-TEST-Customer"` দেখায়। ব্যবসা নীতি অনুযায়ী কাস্টমার থেকে ক্রয় অনুমোদিত কি না এবং লেবেলিং পরিবর্তন হবে কি না, মানবিক সিদ্ধান্ত প্রয়োজন।
   - স্ক্রিনশট: `C:\Users\Water Technology\.gemini\antigravity\brain\9dbdd30c-2e38-4d29-9b8f-9cffbd3a6c5a\.system_generated\steps\1141\media_0.png`

2. **FINDING-02 (Step 0f / 6b / DB): নতুন কাস্টমার তৈরিতে ডুপ্লিকেট `accountCode` (`CU00309`) তৈরি হওয়া**
   - `chart_of_accounts` টেবিলে `QA-TEST-Customer-01` (`id=3164`) এবং `QA-TEST-Customer` (`id=3166`) উভয়েরই `accountCode = 'CU00309'` হয়ে গেছে।

3. **FINDING-03 (Step 8b-7): `Purchase Return` অ্যাকাউন্টটি `INCOME`-এর অধীনে (`account_id = 965`) থাকা**
   - অনুমোদিত `PRT00001` (`800.00`) `EXPENSES -> Purchase`-এর ক্রেডিট (হ্রাস) না হয়ে `INCOME -> Purchase Return`-এ ক্রেডিট হচ্ছে।

---

## ৪. ড্যাশবোর্ড ফলাফল টেবিল (Dashboard Results Table)

| Dashboard Name | Card / Widget | Number Shown | Correct Number | PASS / FAIL |
|---|---|---|---|---|
| **Main / HRM Dashboard** (`/admin/home`) | Total Employees / Present / Absent / On Leave | `103` / `0` / `103` / `0` | `103` / `0` / `103` / `0` *(শুধুমাত্র HRM ড্যাশবোর্ড; Purchase/Stock কার্ড নেই)* | **PASS** *(সীমিত স্কোপ)* |
| **Inventory Dashboard** (`/admin/dashboard/inventory`) | Total SKU (`4684`) / Stock Value | `৳ 3,200` | `৳ 3,200` (`PR05711`) বা `৳ 3,800` (`PR05710`-সহ) | **FAIL** *(PR05710 বাদ পড়েছে)* |
| **Inventory Dashboard** | Stock In Today / Stock Out Today | `30` / `8` | `30` / `8` | **PASS** |
| **Inventory Dashboard** | Branches (`4`) / Warehouses (`3`) | সাবটাইটেল **`undefined`** | খালি বা বৈধ লেবেল | **FAIL** |
| **Inventory Dashboard** | Warehouse-wise Stock Value (`TONGI 01`) | `100% / ৳3,200` | `100% / ৳3,200` | **PASS** |
| **Inventory Dashboard** | Branch-wise Stock Value (`Chemical Trading`) | **`0% / ৳0`** | `100% / ৳3,200` | **FAIL** |
| **Inventory Dashboard** | Stock Movement Today (ড্রপডাউন + তালিকা) | তালিকা সঠিক, ড্রপডাউনে `All Branches`-এ ওয়্যারহাউজ নাম | সঠিক ব্রাঞ্চ/ওয়্যারহাউজ লেবেল | **FAIL** |
| **Inventory Dashboard** | Recent Stock Transactions | `-4 PRT00001`, `+10 PV00003`, `+10 PV00001`, `-4 SV00001`, `+10 PV00001` | মিল আছে | **PASS** |
| **Finance Dashboard** (`/admin/dashboard/finance`) | Page Title & Heading | **`Financ Dashbord`** | `Finance Dashboard` | **FAIL** |
| **Finance Dashboard** | Total Income (Last 7 Days) | `৳0` | `৳0` (`Purchase Return` Non-Op হিসেবে আলাদা) | **PASS** |
| **Finance Dashboard** | Total Expenses (Last 7 Days) | `৳4,000` (ব্রাশ ডাউন: `No expense data found`) | গ্রস `4,000` (রিটার্ন `800` আলাদা) / Breakdown খালি হওয়া ভুল | **FAIL** |
| **Finance Dashboard** | Net Profit (Last 7 Days) | `৳-3,200` | TB নেট `-3,200` (কিন্তু Income Statement `600`-এর সাথে মেলে না) | **FAIL** |
| **Finance Dashboard** | Pending Payments | **`৳0`** | `৳1,200` (Payable) / বা লেবেল স্পষ্ট করা | **FAIL** |
| **Finance Dashboard** | Customer Advances / AR Aging Summary | `৳2,000` (`QA-TEST-Customer: 2,000`) | `৳2,000` | **PASS** |
| **Finance Dashboard** | Unpaid Bills Amount / AP Aging Summary | `৳1,200` (`QA-TEST-Supplier: 1,200`) | `৳1,200` | **PASS** |
| **Finance Dashboard** | Bank & Cash Balance (`17 Accounts`) | `৳0` | `৳0` (কোনো ক্যাশ/ব্যাংক এন্ট্রি নেই) | **PASS** |
| **POS Dashboard** (`/admin/dashboard/pos`) | Total Purchase (`Today`) | `2` / `4,000` | গ্রস `4,000` (নেট রিটার্ন বাদে `3,200`) | **PASS** *(গ্রস হিসেবে)* |
| **POS Dashboard** | Supplier Due (KPI Card) | **`4,000`** | `1,200` (সাপ্লায়ার) বা `3,200` (কাস্টমারসহ নেট) — রিটার্ন `800` বাদ পড়েনি | **FAIL** |
| **POS Dashboard** | Supplier Due (Bottom Widget) | **`No supplier dues found`** | `QA-TEST-Supplier: 1,200` | **FAIL** |
| **POS Dashboard** | Paid vs Due / Customer Due / Top Receivables | `0%` / `0` / `No receivables found` | `SV00001` Due `700` ও `PV` Due `4,000` | **FAIL** |
| **POS Dashboard** | Top Selling Products / Sales vs Purchase Chart | `2,640` (বাস্তবে `700`) / চার্ট ভাঙ্গা (`yAxes/xAxes` এরর) | `700` / সচল চার্ট | **FAIL** |
| **Procurement Dashboard** (`/admin/dashboard/procurement`) | পুরো পেজ | **HTTP 500 Crash** (`index()` নেই) | বৈধ ড্যাশবোর্ড | **FAIL** |

---

## ৫. যে বিষয়গুলো সঠিকভাবে কাজ করেছে (Working Correctly)

1. **মাস্টার সেটআপ ও COA অটো-ক্রিয়েশন (Step 0):** Category, Brand, Unit, Product, Supplier, Customer তৈরি হয়েছে এবং সাপ্লায়ার (`Accounts Payable`-এ `SP00488`) ও কাস্টমার (`ACCOUNTS RECEIVABLE`-এ `CU00309`) লেজার সঠিকভাবে তৈরি হয়েছে।
2. **Direct Purchase সেভ ও ডাবল-এন্ট্রি (Step 1, 2b, 5a–5c):** `PV00001` ও `PV00003` সঠিক ডেবিট-ক্রেডিট লেজার পোস্টিং ও ক্লিকেবল ইনভয়েস মোডালসহ সেভ হয়েছে।
3. **Current Stock ও Product Ledger (Step 3a, 3c, 8b-1, 8b-3):** `QA-TEST-UF Membrane` (`PR05711`) এর স্টক `0 -> 20 -> 16` এবং ভ্যালু `4,000 -> 3,200` সঠিকভাবে আপডেট হয়েছে; `Current Stock` রো ক্লিকে `Product Ledger` ও `Stock Diagnosis` (`Matched`) ঠিকমতো কাজ করেছে।
4. **Purchase Report ও Excel Export (Step 4):** রিপোর্ট, KPI কার্ড, টেবিল ফুটার (`Qty: 20.00`, `Total: 4,000.00`) এবং SheetJS Excel এক্সপোর্ট সঠিকভাবে কাজ করেছে।
5. **Purchase Return Pending -> Approve ওয়ার্কফ্লো ও লেজার পোস্টিং (Step 8a, 8b-4, 8b-6, 8b-7):** অনুমোদনের আগে স্টক/লেজার অপরিবর্তিত ছিল; অনুমোদনের পর `PRT00001` (`800.00`) `QA-TEST-Supplier` ব্যালেন্স `2,000.00 Cr` থেকে `1,200.00 Cr`-এ নামিয়েছে এবং `Trial Balance` সমতা (`4,000.00 = 4,000.00`) বজায় রেখেছে।
6. **তারিখ ফিল্ড ও তারিখ সার্চ (Step 9c, 9d):** Purchase Create ফর্মের তারিখ (`2026-12-03`) এবং Purchase List-এ তারিখ দিয়ে সার্চ সঠিকভাবে কাজ করেছে।
