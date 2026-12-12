# BakeryOS phases 1–7

## Latest build specification

| Part | Status | Verified |
| --- | --- | --- |
| 1. Sidebar menus | In progress | Grouped sidebar structure added; links and permissions need final wiring as modules are implemented. |
| 2. Accounting | Partial | Tenant/branch account and immutable journal foundations added; POS sales post to asset/sales accounts. Expense and transfer endpoints exist; reports/export need completion. |
| 3. Delivery workflow | Partial | Existing courier/zone settings reused; delivery orders, riders, status history, board and COD settlement backend added. POS delivery popup and full status UI remain. |
| 4. Production, batches & expiry | Partial | Production batches, immutable stock movements, shelf-life fields and FEFO checkout deduction added; expiry/wastage pages need interaction completion. |
| 5. Daily stock | Partial | Backend add/undo and expiry pages are present; touch popup and instant card updates remain. |
| 6. POS printing | Complete/Pending verification | Phase 1 print popup exists; final animation and browser-print behavior need verification. |
| 7. Payment methods | Existing settings only | Branch switches exist, but custom methods, QR, TrxID, fees and account posting are not implemented. |
| 8. POS SMS | Partial | Existing SMS settings and receipt re-send exist; checkout toggle/status fields are incomplete. |
| 9. Bento dashboard | Existing, needs redesign | Current dashboard is the original card layout. |
| 10. Full tests/build/report | In progress | Focused tests pass; full suite and final report remain. |

Last recorded commit: `959fdf8` (`feat: audit log, pos shortcuts and final polish`)

| Phase | Status | Verified vs. written |
| --- | --- | --- |
| 1. POS receipt popup | Complete | Receipt and Z-report popups use the shared print-data contract. Focused receipt, VAT, localization, Z-report, and settings tests pass; frontend build passes. |
| 2. Accounting | Not started | Not verified or implemented. |
| 3. Delivery | Not started | Existing courier settings/drivers are not the requested POS delivery workflow. |
| 4. Printer paper settings | Not started | Current branch settings only store 58/80mm and paper options are hard-coded. |
| 5. Responsive layouts | Not started | Not verified or implemented. |
| 6. 3D homepage | Not started | Not verified or implemented. |
| 7. Coverage and full verification | Not started | Full test suite and final build not run for this spec. |

Known issues: paper settings are incomplete. Later phases are not implemented.

Next: implement Phase 2 accounting using the repository’s existing sales, payments, shifts, and audit patterns.
