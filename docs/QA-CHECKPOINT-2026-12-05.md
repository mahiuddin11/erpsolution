# QA Checkpoint — 2026-12-05 (Completed 2026-12-06)

Status: Phase 2 done
Completed modules: [Phase 0 Code Analysis & Workflow Plan, Phase 1 Initial State & Setup, Purchase (1), Sale (2), Purchase Return (3), Sale Return (4), Vouchers (DV/CV/JV), Stock Summary (5), Product Ledger (6), Supplier Ledger (7), Customer Ledger (8), Dashboards (9), Reports (10 — skipping Stock Detail & Stock Summary per user instruction), Phase 2 Final Report]
Pending modules: [None]
Created records:
- Master: QA-TEST-Supplier-02 (ID: 1, SP00001, COA 3173), QA-TEST-Customer-02 (ID: 2, CU00001, COA 3174), QA-TEST-Brand, QA-TEST-Product-02 (ID: 5714, PR05709, PP 120, SP 200)
- Purchases: PV00001 (ID 6, Supplier, 100@120 - 100 = 11,900), PV00007 (ID 7, Customer, 50@120 - 100 = 5,900), PV00008 (QA-TEST-DELETE-01 -> deleted)
- Sales: SV00001 (ID 3, Customer, 3@200 = 600), SV00004 (QA-TEST-DELETE-02 -> deleted)
- Returns: PRT00003 (ID 3, Supplier, 2@150 = 300, Approved), SVR00001 (ID 3, Good, 1@200 = 200, Approved), SVR00004 (ID 4, Damaged, 1@200 = 200, Approved)
- Vouchers: DV00001 (ID 2, 5,950 on PV00001, Approved), CV00001 (ID 2, 200 on SV00001, Approved), JV00001 (ID 2, Dr Office Staff Lunch 100 / Cr Cash in Hand 100)
Final Ground Truth:
- Cash in Hand: Opening 100,000.00 -> Closing 94,150.00 Dr | Bank: 0.00
- Net Purchases: 17,800.00 (Gross 18,000.00) | Purchase Return: 300.00 | Gross Sale: 600.00 | Sale Returns: 400.00 (Net Sale: 200.00) | Office Expense (JV): 100.00
- True Physical Stock PR05709: 146 units (17,520.00) | Current Stock: 146 | Product Ledger: 147 | Stock Summary & Stock Detail: 148
- Supplier-02 Closing: 5,650.00 Cr (PV00001 Show Invoice Due bug shows 6,050.00 instead of 5,950.00)
- Customer-02 Closing: 5,900.00 Cr (Customer-side AR: 0.00; Purchase-side AP: 5,900.00 Cr)
- Trial Balance: Opening 100,000.00 = 100,000.00 | Period 25,350.00 = 25,350.00 | Closing 112,450.00 Dr = 112,450.00 Cr (Balanced)
- Income Statement Net Profit: 197.35 (TB match banner NOT MATCHED, diff 17,597.35 vs TB -17,400.00)
- Balance Sheet: Assets 94,150.00 = Liabilities 11,550.00 + Equity 82,600.00 (uses TB -17,400.00, omits stock asset)
- Direct Cash Flow & Indirect Cash Flow Closing: 94,150.00 (Reconciled)
- Retained Earnings Report: 500.00 (Expenses 0.00 due to SQL NULL subtraction, header "Company Name", omits Opening 100,000)
- SOCE: Closing 100,000 vs Balance Sheet 82,600 (false "Reconciled" banner)
Issues found: 25 documented issues in docs/QA-TEST-REPORT-2026-12-06.md (all 16 regression items verified).
Blocked: [None — Stock Detail & Stock Summary skipped in Module 10 per user instruction after capturing their bugs in Module 5]
Next step: Final report saved at docs/QA-TEST-REPORT-2026-12-06.md.
