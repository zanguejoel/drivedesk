# DriveDesk

**Back-office software for a car dealership: inventory, sales pipeline, service lane and finance quotes.**

Laravel 13 · PHP 8.4 · Vue 3 · Pinia + Vuex 4 · MySQL 8 · Tailwind CSS 4 · Sass · Docker · GitHub Actions

![Dashboard](docs/screenshots/dashboard.png)

DriveDesk is a full-stack portfolio project. A Laravel JSON API sits behind a Vue 3 single-page app. The
reporting uses hand-written SQL and the business rules are covered by tests. The seeder generates twelve
months of realistic dealership history, so every screen has data to show.

---

## Features

| Area | What it does | How it's built |
| --- | --- | --- |
| **Inventory** | Search, filter and sort ~100 units; bookmarkable filtered views; cost and margin visible to managers only | `QueryFilter` pattern with whitelisted sorts, facets endpoint, URL-synced Pinia store, API Resources with `when()` redaction |
| **Sales pipeline** | Kanban board with drag-and-drop (plus a keyboard/touch "Move to…" menu); closing a deal records the sale | `LeadStage` enum as a state machine, append-only audit table, optimistic UI with rollback on a 422 |
| **Deals** | A unit can never be sold twice, even if two people submit at once | `SaleRecorder`: DB transaction + `SELECT … FOR UPDATE` + a unique index as a second guard |
| **Service lane** | Weekly board per technician; start/complete jobs; labour + parts invoicing | Overlap check on `[scheduled_at, ends_at)` rejects double-bookings, including on reschedule |
| **Finance** | Monthly payment, term comparison, amortisation schedule; Alberta GST on price minus trade-in | `LoanCalculator` in PHP, mirrored in JS for instant previews; both pinned to the same reference figures |
| **Dashboard** | Month-to-date KPIs, 12-month trend, inventory aging, consultant leaderboard, lead funnel | `DealershipReports`: CTEs, recursive calendar CTE, `SUM() OVER`, `LAG()`, `RANK()`, conditional aggregation |

### Roles

| | General Manager | Sales Consultant | Service Technician |
| --- | :---: | :---: | :---: |
| Dashboard | ✓ (with gross & capital) | ✓ (cost figures stripped server-side) | ✓ (cost figures stripped) |
| Inventory | full edit + delete | edit | view |
| Pipeline | every lead, can assign | own leads only | — |
| Service lane | book + update | view | book + update |

Authorisation lives in Laravel Policies and a `view-financials` Gate. The SPA receives an `abilities`
map at login so it can hide controls without duplicating the rules. The API still enforces everything.

---

## Screenshots

| Sales pipeline | Inventory |
| --- | --- |
| ![Pipeline](docs/screenshots/pipeline.png) | ![Inventory](docs/screenshots/inventory.png) |
| **Service lane** | **Payment calculator** |
| ![Service lane](docs/screenshots/service.png) | ![Finance](docs/screenshots/finance.png) |

---

## Code worth reading

### Reporting SQL: [`app/Reports/DealershipReports.php`](app/Reports/DealershipReports.php)

A recursive CTE generates the month series, so months with no sales still appear and `LAG()` always
compares with the previous calendar month:

```sql
WITH RECURSIVE months (period_start) AS (
    SELECT CAST(? AS DATE)
    UNION ALL
    SELECT DATE_ADD(period_start, INTERVAL 1 MONTH) FROM months WHERE period_start < CAST(? AS DATE)
),
monthly AS (
    SELECT DATE_FORMAT(s.sold_at, '%Y-%m') AS period, COUNT(*) AS units,
           SUM(s.sale_price) AS revenue, SUM(s.sale_price - v.cost) AS gross
    FROM sales s JOIN vehicles v ON v.id = s.vehicle_id
    WHERE s.sold_at >= ? AND s.sold_at < ?
    GROUP BY DATE_FORMAT(s.sold_at, '%Y-%m')
)
SELECT DATE_FORMAT(m.period_start, '%Y-%m') AS period,
       COALESCE(x.units, 0) AS units, COALESCE(x.revenue, 0) AS revenue,
       SUM(COALESCE(x.revenue, 0)) OVER (ORDER BY m.period_start)                             AS running_revenue,
       COALESCE(x.revenue, 0) - LAG(COALESCE(x.revenue, 0)) OVER (ORDER BY m.period_start) AS revenue_change
FROM months m
LEFT JOIN monthly x ON x.period = DATE_FORMAT(m.period_start, '%Y-%m')
ORDER BY m.period_start
```

The consultant leaderboard joins two CTEs (sales stats and lead close rates) and ranks by gross with
`RANK() OVER`. The KPI cards compare month-to-date with the same span last month in **one pass** using
`SUM(CASE …)`. The handful of date functions that differ between engines are isolated in
[`SqlDialect`](app/Reports/SqlDialect.php). CI runs the report tests on both SQLite and MySQL 8.4.

### Selling a car exactly once: [`app/Services/Sales/SaleRecorder.php`](app/Services/Sales/SaleRecorder.php)

```php
return DB::transaction(function () use ($data, $recordedBy) {
    $vehicle = Vehicle::query()->whereKey($data['vehicle_id'])->lockForUpdate()->firstOrFail();

    if ($vehicle->status === VehicleStatus::Sold) {
        throw ValidationException::withMessages(['vehicle_id' => "Stock #{$vehicle->stock_number} has already been sold."]);
    }
    // … create the sale, mark the unit sold, close the lead as Won — all or nothing.
});
```

### The lead state machine: [`app/Enums/LeadStage.php`](app/Enums/LeadStage.php)

Every stage change goes through `LeadPipeline`, which checks `LeadStage::canMoveTo()` and writes an audit
row. "Won" can only be reached by recording a sale. The API returns `allowed_next` with each lead, so the
board greys out illegal drop targets without duplicating the rules in JavaScript.

### Vuex and Pinia in the same app: [`docs/vuex-to-pinia.md`](docs/vuex-to-pinia.md)

The app deliberately looks like a codebase halfway through a Vue 2 → 3 migration:

- **Vuex 4:** a namespaced notifications module, rendered by an **Options API** component using `mapGetters` and `mapActions`
- **Pinia:** setup stores for auth, inventory and the pipeline, and an options store for the dashboard
- **Bridge:** `useToast()` is a composable facade, so moving notifications to Pinia later touches one file

### Sass and Tailwind together: [`resources/scss`](resources/scss)

- **Sass:** design tokens, mixins (`card`, `focus-ring`, `button-variant`, breakpoint `up()`) and a global component layer
- **Layering:** the component layer is wrapped in `@layer components`, so Tailwind utilities can still override it
- **Components:** Vue SFCs use `<style lang="scss" scoped>`, including `@each` loops over stage colours

---

## Architecture

```mermaid
flowchart LR
    SPA["Vue 3 SPA<br/>vue-router · Pinia · Vuex"] -- "session cookie + XSRF<br/>(Laravel Sanctum)" --> API["Laravel API<br/>FormRequests · Policies · Resources"]
    API --> Services["Domain services<br/>LeadPipeline · SaleRecorder<br/>TechnicianSchedule · LoanCalculator"]
    API --> Reports["DealershipReports<br/>raw SQL"]
    Services --> DB[("MySQL 8")]
    Reports --> DB
```

- **Auth:** Sanctum SPA (cookie) authentication. No API token is ever readable from JavaScript. Login is rate-limited per email and IP, and the post-login redirect only accepts in-app paths.
- **Validation:** FormRequests, including cross-field checks in `after()` hooks (technician availability), `Rule::enum()` and PATCH-aware update rules.
- **Guardrails:** `Model::preventLazyLoading()` and `preventSilentlyDiscardingAttributes()` in dev/test surface N+1 queries and mass-assignment typos early.
- **Seeder:** it moves the clock back and drives the **real** domain services, so seeded history follows the same rules and leaves the same audit trail as live use.

---

## Running it locally

Requirements: PHP 8.3+, Composer 2, Node 20+. SQLite works out of the box; MySQL settings are in `.env.example`.

```bash
git clone <this repo> drivedesk && cd drivedesk
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Open <http://localhost:8000> and use one of the demo accounts (password `password`):

| Role | Email |
| --- | --- |
| General Manager | `manager@drivedesk.test` |
| Sales Consultant | `sales@drivedesk.test` |
| Service Technician | `service@drivedesk.test` |

For hot reloading, run `npm run dev` alongside `php artisan serve`.

### With Docker (PHP-FPM + nginx + MySQL 8.4)

```bash
cp .env.example .env
sed -i.bak "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env
docker compose up -d --build            # runs migrations on start
docker compose exec app php artisan db:seed --force
```

Then open <http://localhost:8080>.

---

## Tests

```bash
php artisan test    # PHPUnit: 47 tests / 270 assertions
npm test            # Vitest: 16 specs
```

- **Feature tests (backend):**
  - Role and ownership rules, and redaction of cost fields
  - The lead state machine and its audit trail
  - Transactional sale recording, including rollback and double-sale prevention
  - Double-booking detection, including on reschedule
  - Filtering, sorting and validation on the inventory API
  - Every report query, with exact expected figures
- **Unit tests:** the amortisation engine
- **Vitest:**
  - The JS loan maths, against the same reference numbers as PHP
  - The pipeline store's optimistic move and rollback
  - The Vuex notifications module
  - Component rendering

**CI** ([`.github/workflows/ci.yml`](.github/workflows/ci.yml)) runs on every push and pull request:

- PHPUnit on **SQLite and MySQL 8.4**
- Laravel Pint
- Vitest
- A production Vite build

---

## API overview

All routes are under `/api` and require an authenticated session.

| Method | Endpoint | Notes |
| --- | --- | --- |
| `GET` | `/vehicles` | `search`, `make`, `status`, `condition`, `body_type`, `price_min/max`, `year_min/max`, `mileage_max`, `sort`, `per_page` |
| `GET` | `/vehicles/facets` | Makes with counts, price/year ranges, filter options |
| `POST` / `PATCH` / `DELETE` | `/vehicles/{id}` | Policy-guarded; "sold" is only reachable via `/sales` |
| `GET` | `/leads/board` | Kanban payload grouped by stage |
| `POST` / `PATCH` | `/leads`, `/leads/{id}` | Inline customer creation; only managers may assign |
| `PATCH` | `/leads/{id}/stage` | State-machine transition (`lost_reason` required for *lost*) |
| `POST` | `/sales` | Transactional; closes the linked lead |
| `GET` / `POST` / `PATCH` | `/appointments` | Week view; overlap-checked booking and rescheduling |
| `POST` | `/finance/quote` | Payment, GST, totals, full amortisation schedule |
| `GET` | `/reports/{dashboard,sales-monthly,leaderboard,inventory-aging,lead-funnel,days-to-sell}` | `from` / `to` date range |

---

## Project layout

```
app/
├── Enums/            LeadStage (state machine), VehicleStatus, ServiceType, …
├── Http/
│   ├── Controllers/  thin controllers: authorise, delegate, return a Resource
│   ├── Filters/      QueryFilter + VehicleFilter
│   ├── Requests/     validation incl. after() hooks for cross-field rules
│   └── Resources/    JSON shape + role-based field redaction
├── Policies/
├── Reports/          DealershipReports (raw SQL) + SqlDialect
└── Services/         LeadPipeline, SaleRecorder, TechnicianSchedule, LoanCalculator
resources/
├── js/
│   ├── stores/       Pinia (setup + options style)
│   ├── store/legacy/ Vuex 4 module
│   ├── views/ components/ composables/ lib/
│   └── __tests__/    Vitest
└── scss/             tokens, mixins, component layer
```

---

## What I'd add next

- Cache the dashboard queries in Redis, invalidated by a `SaleRecorded` event
- A read-only GraphQL endpoint (Lighthouse) for the reporting widgets
- Playwright end-to-end tests for the drag-and-drop board
- Queued notifications for leads idle for more than seven days
