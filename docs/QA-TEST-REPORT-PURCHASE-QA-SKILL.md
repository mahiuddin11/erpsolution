# WTBL ERP — Purchase মডিউল QA টেস্ট রিপোর্ট (`qa-engineering` স্কিল ও Test Pyramid ভিত্তিক)

**তারিখ:** `2026-12-08`  
**অ্যাপ্লিকেশন:** Water Technology BD Ltd ERP (Laravel 12)  
**টেস্ট URL:** `http://192.168.0.104:8004` *(Visible Headed Chrome + PHPUnit + `SELECT`-only DB যাচাই; কোনো কোড বা স্কিমা পরিবর্তন করা হয়নি)*  
**স্কিল ফ্রেমওয়ার্ক:** `qa-engineering` ([SKILL.md](file:///e:/workingzone/ERPSoftwerWtbl/.agent/skills/qa-engineering/SKILL.md) — Test Pyramid `70/20/10`, Arrange-Act-Assert, Test Isolation, Critical User Journeys Only, এবং Sharp Edges: *Ignored Console Error*, *Works In Isolation Blindspot*, *Test Data Nightmare*, *Missing Error Path*)

---

## ১. টেস্ট পিরামিড ও কভারেজ মূল্যায়ন (Test Pyramid Assessment)

| স্তর (Layer) | লক্ষ্য (Target) | বর্তমান বাস্তবতা (Actual) | ফলাফল ও পর্যবেক্ষণ |
|---|---|---|---|
| **Unit Tests** | **70%** *(দ্রুত, বিচ্ছিন্ন সার্ভিস/ভ্যালিডেশন লজিক)* | **0%** (`tests/Unit/` অনুপস্থিত) | **FAIL (Gap):** `PurchaseService::storeValidation()` / `updateValidation()`-এ আইটেম অ্যারের ভ্যালিডেশন (`proName`, `qty`, `unitprice`, `total`) নেই। `phpunit.xml`-এ SQLite `:memory:` কমেন্ট-আউট থাকায় টেস্ট সরাসরি `frash_database`-এ চলে। |
| **Integration Tests** | **20%** *(মডিউল বাউন্ডারি: DB, Stock, Accounting)* | **আংশিক** (`PurchaseReturnFlowTest` = **7/7 PASS, 128 assertions**, `14.96s`) | **PARTIAL PASS:** `PurchaseReturnFlowTest` (`DatabaseTransactions` ব্যবহার করে নিরাপদ রোলব্যাক) Purchase Return-এর পেন্ডিং/অ্যাপ্রুভ/রিজেক্ট/ইনসাফিশিয়েন্ট-স্টক ও ডাবল-এন্ট্রি পোস্ট যাচাই করে পাস করেছে। তবে **Direct Purchase (`PurchaseController` / `PurchaseRepositories`)** এর কোনো স্বয়ংক্রিয় Feature/Integration টেস্ট নেই। |
| **E2E Critical Journeys** | **10%** *(Visible Chrome — কেবল ক্রিটিক্যাল ইউজার জার্নি)* | **৩টি ক্রিটিক্যাল জার্নি** executed | **PARTIAL FAIL:** ক্রয় তৈরি/এডিট/স্টক/লেজার জার্নি কার্যকর, কিন্তু কনসোল এরর (`Ignored Console Error`), Purchase Delete বাটনের Accessibility ত্রুটি, Purchase Return-এ Return No প্রিভিউ অমিল ও Pending Return Delete বাটন না থাকায় সম্পূর্ণ Test Isolation ব্যাহত হয়েছে। |

---

## ২. ক্রিটিক্যাল ইউজার জার্নি সারসংক্ষেপ (E2E Critical User Journeys)

| জার্নি | ফ্লো ও কভারেজ (Arrange → Act → Assert) | টেস্ট রেকর্ড | ফলাফল |
|---|---|---|---|
| **Journey 1** | Direct Purchase Create → Purchase List → Show Invoice → Current Stock → Supplier Ledger ইন্টিগ্রেশন | `PV00014` (ID `14`, Custom Invoice `QA-PYR-0801`, `BR00002` / `WH00005`, `QA-TEST-Supplier-02` COA `3173`, `Bag Filter Cartridge 10"` `2 × 850 = 1,700`, Discount `100`, Net `1,600`) | **PASS** *(গ্লোবাল JS `console.error` সহ)* |
| **Journey 2** | Purchase Edit & Update → Revised List/Invoice & DB (`purchases`, `stocks`, `account_transactions`) সিঙ্ক | `PV00014`-এ Discount `100 → 50` আপডেট (`Net Total: 1,650.00`, `AT` Dr/Cr `1,650.00`) | **PASS** *(Edit টেবিল কলাম অর্ডার অমিল ও কনসোল এররসহ)* |
| **Journey 3** | Purchase Return Create → List → Show → Approve UI চেক ও Test Isolation ক্লিনআপ (`PRT*` + `PV00014` Delete) | `PRT00011` (ID `11`, Qty `1 × 850 = 850.00`, Status `Pending`), `PV00014` ক্লিনআপ সম্পন্ন | **FAIL** *(Return No প্রিভিউ `PRT00004` বনাম `PRT00011` অমিল, Pending Return Delete বাটন অনুপস্থিত, Purchase Delete লিংকে `href` নেই)* |

---

## ৩. প্রাপ্ত বাগ ও Sharp Edge তালিকা (Code, DB ও Console প্রমাণসহ)

### BUG-01 [High — Journey 3]: Pending Purchase Return-এ UI Delete বাটন নেই এবং Create প্রিভিউ নম্বর (`PRT00004`) সেভ করা নম্বরের (`PRT00011`) সাথে মেলে না
- **স্টেপ / জার্নি:** Journey 3 (`/admin/inventory-purchase-return-create` ও `/admin/inventory-purchase-return`)
- **Reproduce ধাপ:**
  1. `/admin/inventory-purchase-return-create` ওপেন করে `Return No` প্রিভিউ দেখুন।
  2. `BR00002`, `WH00005`, `QA-TEST-Supplier-02`, `Bag Filter Cartridge 10"` (Qty `1`, Price `850`) দিয়ে Return সেভ করুন।
  3. `/admin/inventory-purchase-return` তালিকায় গিয়ে উক্ত `Pending` রো-এর Action বাটন দেখুন।
- **দেখাচ্ছে (Actual):**
  - Create স্ক্রিনে `Return No` দেখায় **`PRT00004`**, কিন্তু সেভ হওয়ার পর ডাটাবেজে ও তালিকায় সংরক্ষিত হয় **`PRT00011`** (`id = 11`)।
  - `Pending` স্ট্যাটাসের `PRT00011` রো-তে কেবল View, Edit ও Approve/Reject বাটন আছে — **কোনো Delete বাটন নেই** (`/admin/inventory-purchase-return-delete/11` `404 Not Found`)। এর ফলে `qa-engineering` Test Isolation নীতি অনুযায়ী UI থেকে তৈরি করা টেস্ট Return-টি ক্লিনআপ করা সম্ভব হয়নি (`PRT00011` `pending` অবস্থায় রয়েছে; তবে কোনো স্টক বা অ্যাকাউন্টিং পোস্ট করেনি)।
- **হওয়ার কথা (Expected):**
  - প্রিভিউ ও সেভ হওয়া `return_no` সামঞ্জস্যপূর্ণ থাকা (অথবা সেভের আগে অটো-জেনারেটেড লেবেল পরিষ্কারভাবে প্রদর্শন করা) এবং `pending` / `rejected` রিটার্ন মুছে ফেলার বৈধ UI Delete অ্যাকশন দৃশ্যমান ও কার্যকর থাকা।
- **কোড কারণ ও পাথ:**
  - `app/Http/Controllers/Backend/InventorySetup/PurchaseReturnController.php` ([L65](file:///e:/workingzone/ERPSoftwerWtbl/app/Http/Controllers/Backend/InventorySetup/PurchaseReturnController.php#L65)): প্রিভিউ তৈরি করে `max('id') + 1` (`3 + 1 = 4`) দিয়ে, অথচ InnoDB `AUTO_INCREMENT` ছিল `11`।
  - `app/Repositories/InventorySetup/PurchaseReturnRepositories.php` ([L40](file:///e:/workingzone/ERPSoftwerWtbl/app/Repositories/InventorySetup/PurchaseReturnRepositories.php#L40), [L146-L149](file:///e:/workingzone/ERPSoftwerWtbl/app/Repositories/InventorySetup/PurchaseReturnRepositories.php#L146-L149)): `roleAccess('inventorySetup.purchase.return.destroy')` `0` রিটার্ন করায় Delete বাটন হাইড থাকে, এবং রুটটি `POST /admin/inventory-purchase-return-destroy/{id}` (`routes/inventory.php:293`) হলেও `<a delete_route="..." class="delete_row">`-এ `href` নেই।
- **প্রমাণ:** `steps\291\media_0.png`, `steps\305\media_0.png` | DB: `purchase_returns.id = 11 (PRT00011, status = 'pending')`

---

### BUG-02 [High — Journey 3 Cleanup / A11y]: Purchase List-এর Delete বাটনে `href` ও `role="button"` না থাকায় Keyboard ও Accessibility ট্রি থেকে ক্লিক করা যায় না
- **স্টেপ / জার্নি:** Journey 3 Cleanup (`/admin/inventory-purchase-list`)
- **Reproduce ধাপ:**
  1. `/admin/inventory-purchase-list` ওপেন করে যেকোনো Purchase রো-এর Action কলামের লাল/ক্রস (`×`) Delete আইকনটি কীবোর্ড (`Tab`) বা Accessibility ট্রি দিয়ে অ্যাক্সেস করার চেষ্টা করুন।
- **দেখাচ্ছে (Actual):** DataTables-এর Action কলামে আসা `<a delete_route=".../admin/inventory-purchase-delete/14" delete_id="14" class="btn btn-xs btn-default delete_row"><i class="fa fa-times"></i></a>` এলিমেন্টে `href`, `role="button"`, `tabindex`, বা `aria-label` নেই; ফলে Accessibility ট্রিতে এটি কেবল অ-ক্লিকেবল টেক্সট হিসেবে আসে এবং কীবোর্ড নেভিগেশনে ফোকাসযোগ্য নয়। *(সরাসরি `/admin/inventory-purchase-delete/14` ভিজিট করে `HTTP 200` দিয়ে `PV00014` ক্লিনআপ করা হয়েছে।)*
- **হওয়ার কথা (Expected):** `<button type="button">` অথবা `href="javascript:void(0)"` + `aria-label="Delete"` ব্যবহার করে কীবোর্ড, স্ক্রিন-রিডার ও অটোমেশন সবক্ষেত্রে ক্লিকেবল করা।
- **কোড কারণ ও পাথ:** `app/Repositories/InventorySetup/PurchaseRepositories.php` ([L280](file:///e:/workingzone/ERPSoftwerWtbl/app/Repositories/InventorySetup/PurchaseRepositories.php#L280))
- **প্রমাণ:** `/admin/dataProcessingPurchase` JSON রেসপন্স ও Accessibility স্ন্যাপশট

---

### BUG-03 [High — Global JS / Sharp Edge: Ignored Console Error]: Purchase ও Ledger পেজগুলোতে সবসময় `console.error` হচ্ছে
- **স্টেপ / জার্নি:** Journeys 1–3 এর সব পেজ
- **দেখাচ্ছে (Actual):** সব HTTP API `200`/`302` দিলেও ব্রাউজার কনসোলে নিচের JS এররগুলো নিয়মিত ঘটছে (`qa-engineering` *Ignored Console Error* নীতি অনুযায়ী এগুলো লুকানো বা উপেক্ষা করা উচিত নয়):
  1. `Uncaught TypeError: Cannot read properties of null (reading 'classList')` (`bs-stepper.min.js:6` / `index.js:31`) — Create, Edit, List, Show, Current Stock, Return সব পেজে।
  2. `Failed to create chart: can't acquire context from the given item` (প্রতি পেজে ২ বার, `Chart.min.js:7` / `dashboard3.js:16`) — গ্লোবাল লেআউটে অপ্রয়োজনীয় ড্যাশবোর্ড চার্ট স্ক্রিপ্ট রান হওয়ায়।
  3. `Uncaught TypeError: Cannot read properties of undefined (reading '_buttons')` (`dataTables.buttons.min.js:11`) — Supplier Ledger (`/admin/report-ledger-ledger`) পেজে।
  4. `Uncaught IndexSizeError: Failed to execute 'getRangeAt' on 'Selection': 0 is not a valid index.` — Select2/SweetAlert ইন্টারঅ্যাকশনের সময়।
- **হওয়ার কথা (Expected):** প্রতিটি পেজে শূন্য `console.error` থাকা, যাতে প্রকৃত রানটাইম ত্রুটি নয়েজের নিচে চাপা না পড়ে।

---

### BUG-04 [Medium — Unit/Validation Layer]: `PurchaseService` বেসিক ফর্ম/সার্ভিস লেয়ারে আইটেম অ্যারে ভ্যালিডেশন নেই + `updateValidation` অসম্পূর্ণ
- **স্টেপ / জার্নি:** Test Pyramid — Unit / Service Layer Audit ([PurchaseService.php#L67-L113](file:///e:/workingzone/ERPSoftwerWtbl/app/Services/InventorySetup/PurchaseService.php#L67-L113))
- **দেখাচ্ছে (Actual):**
  - `storeValidation()`-এ কেবল `date`, `invoice_no`, `custom_invoice`, `branch_id`, `sub_warehouse_id`, `ledger_id` রুল রয়েছে — `proName`, `qty`, `unitprice`, `total` অ্যারের (`required|array|min:1`) কোনো সার্ভার-সাইড রুল নেই।
  - `updateValidation()`-এ আইটেম অ্যারে বা `custom_invoice` ভ্যালিডেশনও অনুপস্থিত।
  - এই ঘাটতিগুলোর জন্য কোনো `tests/Unit/` টেস্ট না থাকায় রিগ্রেশনের ঝুঁকি থাকে।
- **হওয়ার কথা (Expected):** `PurchaseService` লেয়ারে সম্পূর্ণ অ্যারে/ভ্যালু ভ্যালিডেশন ও `tests/Unit/`-এ দ্রুত রিগ্রেশন ইউনিট টেস্ট থাকা।

---

### BUG-05 [Low — UX Consistency & Minor Network Quirk]: Edit পেজে কলাম অর্ডার উল্টো ও Return Create-এ প্লেসহোল্ডার স্টক API কল
- **স্টেপ / জার্নি:** Journey 2 (`/admin/inventory-purchase-edit/14`) ও Journey 3 (`/admin/inventory-purchase-return-create`)
- **দেখাচ্ছে (Actual):**
  - Purchase **Create** পেজে আইটেম টেবিলের কলাম ক্রম হলো `Quantity | Unit Price | Total`, কিন্তু Purchase **Edit** পেজে সেটি উল্টো (`Unit Price | Quantity | Total`) — ইউজার ভুল ঘরে মান বসাতে পারেন।
  - Purchase Return Create পেজে Category সিলেক্ট করার সাথে সাথে Product সিলেক্ট করার আগেই `GET /admin/getProductStock?productId=---Select%20Product---&type=local&warehouseId=5` কল চলে যায়।
- **হওয়ার কথা (Expected):** Create ও Edit ফর্মের কলাম ক্রম এক হওয়া এবং প্লেসহোল্ডার ভ্যালুতে স্টক API কল না যাওয়া।

---

## ৪. ডাটাবেস ও ইন্টিগ্রেশন যাচাই ফলাফল

- **Journey 1 ও 2 DB সিঙ্ক (`PV00014` এডিটের পর):**
  - `purchases`: `subtotal = 1700.00`, `discount = 50.00`, `net_total = 1650.00`, `grand_total = 1700.00`, `due_amount = 1650.00` — **১০০% সঠিক**।
  - `account_transactions`: `Dr Purchase 1,650.00` ও `Cr QA-TEST-Supplier-02 (3173) 1,650.00` — **Balanced**।
  - `stock_summaries` (`PR02701`, Warehouse `5`): ক্রয়ের পর `2`, ডিলিটের পর **`0`**।
- **Test Isolation ক্লিনআপ অবস্থা:**
  - `PV00014` (`id=14`) `/admin/inventory-purchase-delete/14` দিয়ে সম্পূর্ণ মুছে ফেলা হয়েছে (`purchases`, `purchases_details`, `stocks`, `account_transactions` সব পরিষ্কার, `Bag Filter Cartridge 10"` স্টক `0`)।
  - `PRT00011` (`id=11`) `pending` অবস্থায় `purchase_returns`-এ রয়েছে (কারণ UI Delete বাটন অনুপস্থিত; স্টক/লেজারে কোনো প্রভাব নেই)।
- **PHPUnit ফলাফল (`php artisan test --filter=PurchaseReturnFlowTest`):**
  - **7 passed (128 assertions)** in `14.96s` (`create stays pending`, `store validation rejects empty items`, `update recalculates total`, `approve posts stock & balanced entries`, `approve fails on insufficient stock`, `reject and destroy behave correctly`, `pages load`)।
