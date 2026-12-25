# Smart Energy Management & Prediction Platform

Production-ready platform that helps households, hostels, and small offices **monitor electricity consumption, estimate monthly bills, identify high-usage patterns, and receive personalized energy-saving recommendations**.

| Layer    | Stack                                                                 |
| -------- | --------------------------------------------------------------------- |
| Backend  | Laravel 11 (REST API v1), Sanctum auth, MySQL 8                        |
| Frontend | React 19 + TypeScript, Vite, TanStack Query, Zustand, Tailwind, Recharts |
| Testing  | Pest (43 tests: unit + feature)                                        |

---

## Features

**Users**
- Register / login / logout with token authentication (Sanctum)
- Properties (home, hostel, office) with optional rooms
- Appliance management: category, wattage, quantity, hours/day → automatic kWh computation
- Configurable electricity tariff with versioned effective dates
- Daily/monthly consumption tracking, projected end-of-month bill, bill history per year
- Manual meter readings — real consumption is distributed across covered days and overrides estimates
- Dashboard: today's usage, month-to-date cost, projection, 30-day trend, category breakdown, month-over-month comparison
- Alerts: high consumption (vs. trailing average) and unusual day-over-day spikes, with severity levels
- Rule-based recommendations (inverter upgrades, LED swaps, long-runtime reduction, aging appliances, category dominance) with savings estimates

**Admins**
- User management (search, promote/demote, delete)
- All-properties view, appliance category CRUD (safe deactivation when in use)
- Platform settings: default tariff, alert thresholds, dedup windows
- System-wide analytics: growth, platform trend, top consumers, appliance mix

## Architecture

```
├── backend/                     Laravel API
│   ├── app/
│   │   ├── Domain/              Business logic (framework-light core)
│   │   │   ├── Billing/         BillingService, TariffSnapshot
│   │   │   ├── Consumption/     ConsumptionCalculator, ConsumptionService
│   │   │   ├── Alerts/          AlertEngine + pluggable rules
│   │   │   └── Recommendations/ RecommendationEngine + rule set
│   │   ├── Http/Controllers     Thin controllers (Api/V1 + Admin)
│   │   ├── Http/Requests        FormRequest validation
│   │   ├── Http/Resources       API resources
│   │   ├── Models/              Eloquent models + relationships
│   │   ├── Repositories/        Complex query encapsulation
│   │   └── Console/Commands/    consumption:recompute, alerts:evaluate,
│   │                            recommendations:generate
│   └── database/migrations      Indexed schema, unique(property_id, date)
├── frontend/                    React SPA
│   └── src/
│       ├── api/                 Typed Axios clients w/ auth interceptors
│       ├── components/ui/       Reusable primitives (Button, Modal, Card…)
│       ├── features/            Feature modules (auth, dashboard, properties,
│       │                        alerts, recommendations, admin)
│       ├── layouts/             AuthLayout, DashboardLayout (+ admin area)
│       └── store/               Zustand auth store (persisted)
└── docker-compose.yml           MySQL + php-fpm + nginx SPA + queue + scheduler
```

### Key design decisions

- **Separation of concerns**: domain services own the math (kWh = Σ wattage × qty × hours ÷ 1000); controllers only validate/orchestrate.
- **Effective-dated tariffs**: `tariffs` rows are versioned by `effective_from`; billing resolves the latest applicable rate, falling back to a platform default.
- **Hybrid consumption tracking**: estimates are computed from appliances; meter readings rescale the covered interval to actual kWh (`source: meter_reading`). The `DailyConsumption.source` enum is designed for future `iot` values.
- **Alert/recommendation deduplication** via configurable windows prevents notification spam.
- **Future-proofing**: rules are plug-in objects; an ML predictor can be introduced behind `BillingService`/a new `PredictionService` without touching controllers; JSON payload columns absorb new data.

## Getting started

### Prerequisites
PHP 8.2+, Composer, Node 20+, MySQL 8 (or Docker).

### Local setup

```bash
# 1. Backend
cd backend
composer install
cp .env.example .env                # configure DB_* (defaults: smart_energy @127.0.0.1)
php artisan key:generate
php artisan migrate --seed          # creates admin@smartenergy.test / demo@smartenergy.test (password)
php artisan serve                   # http://localhost:8000

# 2. Frontend (new terminal)
cd frontend
npm install
npm run dev                         # http://localhost:5173 (proxies /api → :8000)

# 3. Scheduled jobs (optional locally, required in production)
php artisan schedule:work
```

### Demo accounts

| Role  | Email                   | Password |
| ----- | ----------------------- | -------- |
| Admin | admin@smartenergy.test  | password |
| User  | demo@smartenergy.test   | password |

> Change these immediately in any real deployment.

### Showcase Demo (3 min)

```bash
cd backend
php artisan migrate:fresh --seed && php artisan demo:seed hostel_spike --force
php artisan serve
```

1. Log in at the SPA with `demo@smartenergy.test` / `password` (other presets: `family_flat`, `small_office`).
2. Dashboard: projected bill, today vs 7-day avg, active alerts, potential savings, metered vs estimated trend dots, top-3 actions.
3. Open the seeded property -> Overview: drag the what-if hour sliders to see the projected bill delta and threshold warning (nothing is saved).
4. Fair Split tab: switch period/mode, set people counts, review room shares, print summary or export CSV.
5. Recommendations: click **Apply** to record savings (money + CO2) and watch the impact cards update.
6. Meter readings: submit a cumulative value above the last reading; daily history recalibrates to `meter_reading`.

### Tests

```bash
cd backend
php artisan test        # 71 unit + feature tests on in-memory SQLite
```

Covers: consumption math, tariff resolution/fallback, bill building/projection, alert rules + dedup, recommendation generation/dedup, full auth flow, ownership authorization (403s), validation errors, meter reading ingestion, bills history, dashboard aggregation, and all admin endpoints.

### Docker deployment

```bash
export DB_PASSWORD=strong-secret
docker compose up -d --build
docker compose exec api php artisan migrate --force --seed
```

Services: `db` (MySQL), `api` (php-fpm), `frontend` (nginx serving the SPA + proxying `/api`), `queue` (worker), `scheduler`.

### Production checklist

- Set strong `APP_KEY`, `DB_PASSWORD`, correct `FRONTEND_URL` for CORS
- Serve over HTTPS (TLS termination at your proxy/load balancer)
- Run `queue` worker and `scheduler` containers (already in compose)
- Rotate seeded credentials; consider email verification for sign-ups

## API overview (`/api/v1`)

```
POST /auth/register · /auth/login · GET /auth/me · POST /auth/logout
GET|POST /properties · GET|PUT|DELETE /properties/{id}
GET  /properties/{id}/summary · /consumption?from&to&group_by · /bills?year
CRUD /properties/{id}/rooms · /appliances · PATCH /appliances/{id}/toggle
GET|POST /properties/{id}/tariffs · /readings
GET  /properties/{id}/recommendations · POST .../generate · PATCH /recommendations/{id}
GET  /alerts · PATCH /alerts/{id}/read · POST /alerts/read-all
GET  /dashboard · GET /categories
ADMIN: /admin/users · /admin/properties · /admin/categories ·
       GET|PUT /admin/settings · GET /admin/analytics
```

Errors use a consistent envelope: `{ "message": "...", "errors": { field: [msgs] } }` with proper 401/403/404/422 semantics.
