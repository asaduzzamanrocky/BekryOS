# BakeryOS cleanup status

| Area | Status | Verified in code |
| --- | --- | --- |
| Delivery parcel duplicate removal | Partial | Existing parcel rows are migrated to delivery_orders and delivery_parcels is dropped. CourierInterface and ManualCourier now operate on DeliveryOrder. |
| Payment methods normalization | Partial | payment_methods and branch_payment_methods tables, migration and management page exist. POS and split/QR checkout behavior still need completion. |
| Accounting chart and resolver | Partial | Expanded chart migration, branch bootstrap and AccountResolver exist. Checkout uses resolver and VAT posting; backfill and shift posting remain. |
| Delivery zones/time slots | Partial | Delivery menu zones, riders and time-slot CRUD routes/pages exist. POS delivery popup and assignment UI need completion. |
| Receipt | Partial | Shared PrintDialog and print data contract exist; route fallback and browser-print behavior need final verification. |
| Sidebar and real routes | In progress | Owner route test added. Stock, riders, zones, accounts and payment destinations are wired. |
| Production batches/ledger/wastage | Partial | Batch, ledger and wastage pages/routes exist; labels and popup interaction need polish. |
| Accounting pages | Partial | Accounts overview and routes exist; expense/income/transfer/day-book/books/reports need dedicated content and controls. |
| Printer presets | Not started | Existing settings only store 58/80mm. |
| Bento dashboard | Partial | Core tiles and refresh exist; payment donut, low-stock quick add, production/expenses and branch comparison need completion. |
| 3D homepage | Partial | Static guest landing and login redirect exist; React Three Fiber scene is not installed. |
| Full verification | In progress | Focused cleanup tests and build pass. Full suite and final sidebar test remain. |

## Removed duplicates

- `DeliveryParcel` model removed; courier code now uses `DeliveryOrder`.
- New `payment_methods` and `branch_payment_methods` tables replace branch JSON settings as the payment source.
- Settings delivery/payment tabs redirect to their dedicated menu pages.

## Verification run

- Focused cleanup: 26 tests passed, 234 assertions.
- Frontend build: passed.
- Full suite: pending after remaining routes/features are completed.

## Manual checks

- Verify `/` guest landing and logged-in redirect.
- Verify `/payment-methods` cards, branch activation and uploads.
- Verify delivery zones/time slots and riders.
- Verify 58/80mm printing and reprints.
