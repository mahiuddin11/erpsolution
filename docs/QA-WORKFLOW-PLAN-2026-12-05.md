# QA Workflow Plan — WTBL ERP Full QA (`2026-12-05`)

**Application:** Water Technology BD Ltd ERP (Laravel 12)  
**Target Local URL:** `http://127.0.0.1:8000` (Visible Headed Chrome, Remote Debugging `127.0.0.1:9222`)  
**Phase 0 Status:** Complete (Read-only analysis of `routes/`, `Controllers/Backend/`, `Repositories/`, `Services/`, `Models/`, `resources/views/backend/`, and `public/backend/assets/`).

---

## 1. Voucher Types (`account_transactions.type` MySQL ENUM)

Defined in `database/migrations/2026_04_16_130345_add_loan_type_to_account_transactions.php:17-36` and `2026_10_31_144726_add_purchase_return_type_to_account_transactions_table.php:13-27`:

| Integer Index | ENUM String | Module / Source | Approval Required Before Ledger/Stock Post? |
|---|---|---|---|
| `1` | `'purchase'` | Direct & Manual Purchase (`PurchaseRepositories`) | Direct: **No** (posts on Save) / Manual PV: **No** (posts ledger on Save, no stock) |
| `2` | `'sale'` | Sale (`SaleRepositories`) | **No** (posts on Save) |
| `5` | `'debit_voucher'` | Payment / Debit Voucher (`DabitVoucherRepositories`) | **Yes** (`store()` saves pending `approve=0`; `approve()` posts ledger + updates `purchases`) |
| `6` | `'credit_voucher'` | Receive / Credit Voucher (`CreditVoucherRepositories`) | **Yes** (`store()` saves pending `approve=0`; `approve()` posts ledger + updates `sales`) |
| `7` | `'contra_voucher'` | Contra Voucher (`ContraVoucherRepositories`) | **No** (posts immediately in `store()` / `update()`) |
| `8` | `'journal_voucher'` | Journal Voucher (`JournalVoucherRepositories`) | **No** (posts immediately in `store()` / `update()`) |
| `28` | `'sales_return'` | Sale Return (`SaleReturnController::approve`) | **Yes** (`store()` saves `pending`; `approve()` posts stock [if Good] + ledger) |
| `30` / string | `'purchase_return'` | Purchase Return (`PurchaseReturnService::approve`) | **Yes** (`store()` saves `pending`; `approve()` decreases stock + posts ledger) |

---

## 2. Module-Wise Workflow Map

### M0. Master Setup (`Product`, `Supplier`, `Customer`)
- **Routes:** `routes/inventory.php:46-211` (`inventorySetup.category.*`, `brand.*`, `unit.*`, `product.*`, `supplier.*`, `customer.*`)
- **Controllers/Repos/Services:** `ProductController`/`ProductRepositories`/`ProductService`, `SupplierController`/`SupplierRepositories`/`SupplierService`, `CustomerController`/`CustomerRepositories`/`CustomerService`
- **Tables:** `categories`, `brands`, `units`, `products`, `suppliers`, `customers`, `chart_of_accounts`
- **Known Code Risks:**
  - `CustomerController::create()` (`L62-68`) & `SaleController::quiceAddCustomer()` (`L79-85`) omit `withTrashed()` -> duplicate `CU...` code (`CustomerRepositories::store` L163, 170).
  - `ProductRepositories::store()` (`L184-185`) / `ProductService::storeValidation()` (`L55-81`) allow blank `sale_price_single`.

### M1. Purchase (Direct)
- **Routes:** `routes/inventory.php:258-278` (`inventorySetup.purchase.*`)
- **Flow:** `PurchaseController::store/update/destroy` (`L329, 541, 613`) -> `PurchaseService::storeValidation` (`L67`) -> `PurchaseRepositories::store/update/destroy` (`L537, 2804, 3136`)
- **Tables:** `purchases`, `purchases_details`, `stocks` (`status='Purchase'`), `stock_summaries` (`type='Branch'`), `account_transactions` (`type=1`)
- **Ledger Posting (`PurchaseRepositories::store` L685-718):**
  - Dr `getAccountByUniqueID(22)->id` (Purchase Expense A/C) = `input_net_total` (if discount non-empty) else `array_sum(total)`
  - Cr `$request->ledger_id` (Supplier/Party A/C) = same amount
- **Verify:** Purchase List, Product Ledger, Current Stock, Trial Balance (`Purchase Dr`), Purchase Report.
- **Known Code Risks:** `subtotal = array_sum(unitprice)` (`L569`), missing array validation in `storeValidation()`, `#unitprice` `readonly` + `0->1` JS coercion (`purchase/create.blade.php:259, 776-780`), global submit disabler (`scripts.blade.php:317-319`), invoice mismatch (`L650/703` vs `L685`).

### M2. Sale
- **Routes:** `routes/sale.php:13-26, 44-46` (`sale.sale.*`)
- **Flow:** `SaleController::store/update/destroy` -> `SalesService::storeValidation/updateValidation` -> `SaleRepositories::store/update/destroy` (`L348, 786, 1060`)
- **Tables:** `sales`, `sales__details` (`price` stores `qty * rate`), `stocks` (`status='Sale'`), `stock_summaries` (`type='Branch'`), `account_transactions` (`type=2`), `transections` (`type=10` if Cash)
- **Ledger Posting (`SaleRepositories::store` L464-492):**
  - Cr `getAccountByUniqueID(18)->id` (Sales Income A/C) = `$finalprice`
  - Dr `$request->ledger_id` (Customer/AR A/C) = `$finalprice`
- **Verify:** Sale List, Product Ledger, Current Stock, Trial Balance (`Sales Cr`), Sale Report.
- **Known Code Risks:** `SaleRepositories::update()` sets `sub_total = $finalprice` (`L816`), ignores partial `CreditVoucher` payments, `SalesService::updateValidation()` checks `customer_id` vs `ledger_id`, `destroy()` leaves `Transection` (`type=10`) behind, `sale.blade.php` ignores header discount/VAT.

### M3. Purchase Return
- **Routes:** `routes/inventory.php:285-297` (`inventorySetup.purchase.return.*`)
- **Flow:** `PurchaseReturnController::store/approve` (`L70, 237`) -> `PurchaseReturnRepositories::store` (`L174`) / `PurchaseReturnService::approve/decreaseStock` (`L146, 269`)
- **Tables:** `purchase_returns`, `purchase_return_details`, `stocks` (`status='Purchase Return'`), `stock_summaries`, `account_transactions` (`type='purchase_return'`)
- **Approval & Posting:** `store()` saves `pending` (no stock/ledger). `approve()` decreases `StockSummary`, inserts `Stock` (`Purchase Return`), Dr Supplier Ledger / Cr `Purchase Return`, sets `approved_by = Auth::id()` (integer ID).
- **Verify:** Current Stock, Product Ledger, Trial Balance, Day Book.
- **Known Code Risks:** No invoice link (`original_purchase_id = null`, `return_type = 'Full'`), no dedicated Purchase Return report, `.delete_row` sends `GET` to `POST` destroy route (`405`).

### M4. Sale Return
- **Routes:** `routes/sale.php:30-40` (`sale.sale.return`, `sale.return.*`)
- **Flow:** `SaleReturnController::store/approve` (`L266`) -> `SaleReturnRepositories::store` (`L188`); Note `SaleReturnController::approve` handles approval directly and bypasses `SalesReturnService::approve()` (`L52`)!
- **Tables:** `sale_returns`, `sale_return_details` (`condition`: `'good'|'damaged'`), `stocks` (`status='Sale Return'`, only for `'good'`), `stock_summaries`, `account_transactions` (`type=28`)
- **Approval & Posting (`SaleReturnController::approve` L266-333):**
  - `'good'` -> restocks `StockSummary` + `Stock` (`Sale Return`); `'damaged'` -> skipped (no stock increase).
  - Dr `'Sales Return'` (`parent_id=18`) / Cr `$saleReturn->ledger_id` for `$returnAmount`; sets `approved_by = Auth::user()->id` (integer ID).
- **Verify:** Current Stock, Product Ledger, Trial Balance, Day Book.
- **Known Code Risks:** `restockReturnedItem()` L375 uses undefined `$request->sub_warehouse_id` if no `StockSummary` exists; `SaleReturnController` lacks `edit()` & `destroy()`; `.delete_row` sends `GET` to `POST` destroy route (`405`); no dedicated Sale Return report.

### M5. Vouchers (DV / CV / Contra / JV — checked as needed for ground truth / Ledger ties)
- **DV (`routes/web.php:599-615`):** `DabitVoucherController` -> `DabitVoucherRepositories` (`store` L212 pending; `approve` L638 posts `type=5` + updates `purchases` — **bug at L691**: `grand_total - totalPaid` ignores discount!).
- **CV (`routes/web.php:619-634`):** `CreditVoucherController` -> `CreditVoucherRepositories` (`store` L208 pending; `approve` L586 posts `type=6` + updates `sales`).
- **Contra (`routes/web.php:639-651`):** `ContraVoucherRepositories::store` (`L198`) posts `type=7` immediately.
- **JV (`routes/web.php:656-667`):** `JournalVoucherRepositories::store` (`L227`) posts `type=8` immediately (cost-center disabled select array shift bug in `journal_voucher/create.blade.php:249-264`).

### M6. Stock Summary & Product Ledger (`M5–M6` in Phase 1)
- **Stock Summary:** `/admin/report-stock-stocksummery` -> `ReportController::stocksummery()` (`L6587-6747`) + `stocksummery.blade.php`.
  - Known Bugs: `"Purchase Return"` counted as IN (`L6613,6626,6670`), `"Sale Return"` counted as OUT (`L6618,6627,6683`), Grand Total variables missing (`blade L323-329`).
- **Product Ledger:** `/admin/report-stock-productledger` -> `ReportController::productledger()` (`L6970-7006`) -> `ProductLedgerService::getProductLedgerData()` (`L14-536`).
  - Known Bugs: `$branch_id = 'all'` hardcoded at `L16` (branch filter ignored!), no price/value column, `(int)` casts truncate decimals, opening stock ignores `$from_date`.

### M7. Party Ledgers (`Supplier` & `Customer` — `M7–M8` in Phase 1)
- **Routes:** `/admin/report-ledger-ledger` (`ReportController::ledger` L3145), `/admin/notes-to-financial-statements` (`FinancialStatementController` AR/AP Ageing).
- **Verify:** Running balance, PV/SV/DV/CV/Return postings, TB match, AP/AR Ageing.

### M8. Dashboards (`M9` in Phase 1)
- **Main/HRM:** `/admin/home` (`HrmDashboardApiController`)
- **Inventory:** `/admin/dashboard/inventory` (`StoreDashboardApiController` — queries `branches` for warehouses, `warehouse_id=0` for branches, unweighted `AVG(unit_price)`, `"undefined"` subtext)
- **Finance:** `/admin/dashboard/finance` (`FinancialDashboardApiController` — Chart.js v2/v3 mismatch, `Pending Payments` uses AR anchor `5`, omits `COALESCE(voucher_date, created_at)`, omits stock/COGS)
- **POS:** `/admin/dashboard/pos` (`PosDashboardApiController` — `qty * price` double-multiplies line total, `supplierDue` checks `payment_invoice` on purchase rows + joins `supplier_id = 0`)
- **Procurement:** `/admin/dashboard/procurement` (`ProcurementDashboardController` empty -> 500 `BadMethodCallException`)

### M9. All Financial & Inventory Reports (`M10` in Phase 1)
- **Trial Balance:** `/admin/report-trialbalance-trialbalance` (`ReportController::trialbalance` L3871)
- **Income Statement:** `/admin/report-incomestatement-incomestatement` (`ReportController::incomestatement` L4369 — `tieOutDiff` excludes stock delta `L4489`)
- **Balance Sheet:** `/admin/report-balancesheet-balancesheet` (`ReportController::balancesheet` L5389 — `$priorYearAdjustment` commented out `L5628-5635`, omits inventory asset)
- **Day Book / Cash Book / Bank Book:** `ReportController::daybook/cashbook/bankbook` (`cashbook/bankbook` credit opening balance sign bug `L1032-1036`, `L2810-2814`)
- **Group Ledger:** `/admin/group-ledger-list` (`ReportController::groupledgerList/groupLedgerData` + `legergrouplist.blade.php:334` sign inversion & missing descendant opening balances)
- **Purchase Report / Sale Report:** `ReportController::purchase/sale`
- **Direct / Indirect Cash Flow:** `ReportController::cashflow` (`L1435`) / `indirectcashflow` (`L2310` — `$inventoryChange` overwritten to `0` at `L2367-2370`, loans inside WC)
- **Retained Earnings:** `ReportController::retainedearning` (`L2743` + `retainedearning.blade.php:90` `"Company Name"`, drops 0-income years `L109-116`)
- **SOCE:** `/admin/changes-in-equity` (`StatementOfChangesInEquityController::changesInEquity` L98-100 false `"✓ Reconciled"`)
- **Notes to Financial Statements:** `/admin/notes-to-financial-statements` (`FinancialStatementController::buildAgeingSchedule` L403 ignores `opening_balance`, lacks AP ageing)
- **Cheque Register / Cash Requisition / PR / PO / GRN:** Empty-state verification.

---

## 3. Phase 1 Test Execution Sequence (Dependency Order)

1. **Current State & Setup:** Inspect Purchase/Sale/Customer/Supplier/Product lists (reuse existing `QA-TEST-*-02` if present, otherwise create `QA-TEST-Supplier-02`, `QA-TEST-Customer-02`, `QA-TEST-Product-02` with Purchase Price `120` & Sale Price `200`). *(Also record opening Cash/Bank/Voucher state if needed for Ground Truth.)*
2. **Module 1 — Purchase:** Create 2 purchases (Supplier `100 @ 120 - 100 = 11,900`; Customer `50 @ 150 - 100 = 7,400`), Edit test, Disposable `QA-TEST-DELETE-01` Delete test, Edge tests (`0` price, empty save).
3. **Module 2 — Sale:** Create sale (`2 @ 200 = 400`), Edit unpaid sale (`3 @ 200 = 600`), Disposable Delete test, Edge tests (`0` price, over-stock sale).
4. **Module 3 — Purchase Return:** Create return (`2 @ 150 = 300`), Approve once, verify Current Stock / Product Ledger / Supplier Ledger / Day Book / TB.
5. **Module 4 — Sale Return:** Create Good return (`1 @ 200 = 200`) & Approve once; create Damaged return (`1 @ 200 = 200`) & Approve once; verify Good increases stock and Damaged does not.
   *(Also run/check DV/CV/JV if needed to match ground-truth Cash/AP/AR flows, or verify exact created data ground truth!)*
6. **Module 5 — Stock Summary:** Cross-verify Current Stock vs Product Ledger vs Stock Summary vs Stock Detail (check Grand Total row & Sale Return sign).
7. **Module 6 — Product Ledger:** Verify opening/in/out/closing, test branch filter, check price/value column.
8. **Module 7 — Supplier Ledger:** Verify `QA-TEST-Supplier-02` entries, running/closing balance, TB tie-out, AP ageing.
9. **Module 8 — Customer Ledger:** Verify `QA-TEST-Customer-02` entries, running/closing balance, TB tie-out, AR ageing & Advance from Customer handling.
10. **Module 9 — Dashboards:** Check Main/HRM, Inventory, Finance, POS, Procurement dashboards against ground truth.
11. **Module 10 — All Reports:** Verify all 15+ report screens in the Reports checklist + Regression Checklist items #1–#16.
12. **Phase 2 — Final Report:** Save full Bangla report to `docs/QA-TEST-REPORT-2026-12-05.md`.
