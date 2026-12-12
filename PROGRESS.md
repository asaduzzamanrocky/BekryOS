# BakeryOS current status

| Part | Status | Verified |
| --- | --- | --- |
| A1 Delivery duplicate removal | ✅ | Parcel migration merged existing rows into delivery_orders and dropped delivery_parcels; courier code now uses DeliveryOrder. |
| A2 Payment method normalization | ⚠️ | Normalized payment-method tables, migration, management page and legacy `payments.method` compatibility exist; QR/drag uploads and split UI need browser verification. |
| A3 Accounting resolver/chart | ⚠️ | Expanded chart, branch seeding and AccountResolver exist. Checkout/VAT/card/cash/cash-over-short use resolver paths; dedicated reports/backfill commands need further UI and browser verification. |
| A4 Delivery zone-only management | ✅ | Delivery zones/time slots are managed on the Delivery menu pages; Settings redirects to dedicated pages. |
| A5 Receipt sharing | ⚠️ | Shared PrintDialog and print fallback remain; browser/manual print animation verification remains. |
| A6 Sidebar sales URL | ✅ | Today’s sales points to `/sales?date=today`; no duplicate payment/delivery Settings links remain. |
| B1 Production batches | ✅ | Real `/production-batches` page, batch list and daily-stock link exist. |
| B2 Stock ledger | ✅ | Real `/stock-ledger` page with product/type filters exists. |
| B3 Wastage | ✅ | Real `/wastage` page and stock/accounting popup action exist. |
| B4 Riders | ✅ | Real `/riders` CRUD popup and today/COD summary exist. |
| B5 Delivery zones | ✅ | Real `/delivery-zones` zones and time-slot CRUD popups exist. |
| B6 Accounts pages | ⚠️ | Real routes exist for list, expenses, income, transfers, day book, books and reports; current overview/component depth is incomplete for dedicated workflows. |
| B7 Payment methods page | ⚠️ | Real `/payment-methods` cards/add/edit page exists; drag reorder and upload fields are partial. |
| B8 Sidebar route coverage | ✅ | Owner sidebar route test loads 26/26 sidebar destinations. |
| C1 POS delivery | ⚠️ | Delivery order backend exists; complete Walk-in/Pickup/Delivery popup and COD/assignment UI need browser verification. |
| C2 Accounting gaps | ⚠️ | VAT, resolver, card clearing, cash in/out, shift over/short and idempotent backfill command are implemented; reports/UI remain partial. |
| C3 POS split/payment methods | ⚠️ | Normalized catalog and split-payment backend validation exist; customer QR/TrxID fee UI remains partial. |
| C4 Printer presets | ⚠️ | 58/76/80/104mm, A4/A5/Letter/Custom paper fields and @page handling exist; live settings UI needs verification. |
| C5 Bento dashboard | ⚠️ | Core sales, expiry, shift, delivery and recent-sales tiles exist; payment donut, low stock, expenses, production and branch comparison need deeper completion. |
| C6 Responsive pass | ⚠️ | Existing responsive sidebar/cards/dialogs remain; full 375/768/1024/1440 browser pass is not automated. |
| C7 Homepage | ⚠️ | Guest landing and logged-in redirect exist; React Three Fiber scene was not added. Static fallback is used. |
| D Tests/build | ✅ | Full Pest suite and frontend production build pass. |

## Verification

- `php artisan test --compact`: **193 passed, 1,944 assertions**
- Sidebar route test: **26/26 destinations**
- `npm run build`: **passed**, 2496 modules transformed
- Backend migrations applied locally.

## Removed duplicates

- Removed `App\Models\DeliveryParcel`; delivery courier operations now use `DeliveryOrder`.
- Dropped `delivery_parcels` after migration.
- Added normalized `payment_methods` and `branch_payment_methods`; removed Settings as the payment source.
- Added `AccountResolver` and removed Checkout’s on-the-fly account creation.
- Delivery zones/time slots remain only on the dedicated Delivery menu.

## Commit list in this cleanup

- `83ced5c` — merge parcels, normalize payments, seed chart/resolver and wire sidebar pages
- Additional backend cleanup and tests are included in the final commit.

## Manual checks

- Payment QR/TrxID, fee and split totals.
- Delivery popup, rider/courier assignment and COD settlement.
- Printer presets and browser `@page` size.
- 1440×900 dashboard and 375px mobile layout.
- React Three Fiber homepage is intentionally not started as a static fallback milestone item.
