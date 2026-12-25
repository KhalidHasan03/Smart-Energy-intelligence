Showcase Plan (Small Phases) — Smart Energy Management & Prediction
Baseline (verified)
- Backend: Laravel 12 API /api/v1, Sanctum, domain logic in backend/app/Domain/*, thin controllers in backend/app/Http/Controllers/Api/V1/*, routes in backend/routes/api.php.
- Core flow: appliances -> ConsumptionService/ConsumptionCalculator -> daily_consumptions (source: appliance_estimate|meter_reading); billing via BillingService; alerts/recs via rule engines.
- Frontend: React 19+TS+Vite+Tailwind+React Query+Zustand+Recharts (frontend/src); dashboard frontend/src/features/dashboard/DashboardPage.tsx; property detail tabs under frontend/src/features/properties/tabs/*.
- Tests: 10 test files, 43 tests (backend/tests/Feature/*, backend/tests/Feature/Admin/AdminApiTest.php, backend/tests/Unit/*). Keep all green.
Global rules (every phase)
- No breaking API/DB contract changes; additive endpoints/fields only. Keep existing response keys.
- Keep controllers thin; business math in Domain/*; validate with FormRequests; return Resources/consistent JSON.
- Preserve ownership/admin checks (property owner or admin). Do not weaken auth.
- No new deps unless necessary; reuse existing UI primitives/patterns.
- No secrets in code/logs; no commits unless asked.
- Verify after each phase: cd backend && php artisan test (must pass). Frontend phases also: cd frontend && npm run lint && npm run build.
Quick phase map
Phase	Scope	Main risk

0A	Demo seeder + command	low
0B	Ownership hardening + tests	low
0C	UI trust/encoding/error-boundary polish	low
1A	Simulator domain service + unit tests	med
1B	Simulator API + feature tests	low
1C	Simulator UI (property + dashboard)	med
2A	Room-split domain service + unit tests	med
2B	Split API + CSV export + tests	low
2C	Split tab UI + print/export	med
3A	Recommendation applied-tracking migration/model/resource	low
3B	Applied logic + summary endpoint + tests	med
3C	Applied/savings UI + dashboard impact	med
4A	Dashboard additive payload (savings/top actions/provenance) + tests	low
4B	Dashboard 3-second UI polish	med
4C	Readings polish + README demo script + final smoke	low

Phase 0A — Demo Preset Seeder (backend only)
Goal: 1 command creates a realistic, non-empty demo.
- Create: backend/database/seeders/DemoShowcaseSeeder.php
- Presets: hostel_spike (default), family_flat, small_office.
- Deterministic data for demo@smartenergy.test: property/rooms/appliances/tariff, 45-60 days daily_consumptions (mix appliance_estimate + meter_reading), meter readings, alerts, recommendations.
- Reuse existing models/factories/category slugs; use ConsumptionService/AlertEngine/RecommendationEngine only where consistent.
- Create: backend/app/Console/Commands/SeedDemoPreset.php (demo:seed {preset=hostel_spike} {--fresh} {--force}).
- Modify: backend/database/seeders/DatabaseSeeder.php only if needed; prefer explicit command (no default-seed behavior change).
- Tests: backend/tests/Feature/DemoSeederTest.php (seeds preset; asserts property/consumptions/alerts/recommendations exist; command succeeds).
- DoD: php artisan demo:seed hostel_spike --force yields populated demo account; tests pass.
Phase 0B — Ownership Hardening (backend only)
Goal: close obvious auth gap without contract changes.
- Modify: backend/app/Http/Controllers/Api/V1/PropertyController.php — call authorizeProperty() in update() (align with show/destroy/summary).
- (Defense-in-depth, optional but small): add explicit owner/admin check in TariffController@store and MeterReadingController@store before mutation.
- Tests: extend backend/tests/Feature/PropertyApiTest.php (non-owner cannot update property => 403; owner/admin can).
- DoD: no unauthorized property mutation; existing API responses unchanged; tests pass.
Phase 0C — UI Trust Polish (frontend only)
Goal: demo-safe visuals, no broken/ugly states.
- Modify: frontend/src/features/dashboard/DashboardPage.tsx, frontend/src/layouts/DashboardLayout.tsx, frontend/src/features/properties/tabs/OverviewTab.tsx to fix mojibake (A�, �?") and minor copy.
- Create: frontend/src/components/ErrorBoundary.tsx; wire in frontend/src/App.tsx (friendly reload, no data leak).
- Modify: add/confirm skeleton/empty states on async property tabs where missing (reuse Skeleton/EmptyState).
- DoD: no visible encoding artifacts; UI recovers from render error; no blank screens during load.
Phase 1A — Simulator Domain (backend)
Goal: pure calculation for what-if, no persistence.
- Create: backend/app/Domain/Billing/BillSimulatorService.php.
- Input: Property, overrides [appliance_id => avg_hours_per_day], period=current_month.
- Uses existing tariff resolution (BillingService) and appliance kWh math; no DB writes.
- Output: baseline (actual/projected), simulated (projected), delta (kwh/cost/percent), appliance_impacts[], warnings[] (threshold_crossing when projected crosses configured/last-month threshold).
- Tests: backend/tests/Unit/BillSimulatorServiceTest.php (reducing hours lowers cost; bounds 0-24; threshold warning; baseline matches current logic).
- DoD: deterministic unit-tested simulation; no side effects.
Phase 1B — Simulator API (backend)
Goal: safe additive endpoint.
- Create: backend/app/Http/Requests/SimulateBillRequest.php (validate overrides shape, appliance belongs to property, hours numeric 0-24).
- Create: backend/app/Http/Controllers/Api/V1/BillSimulatorController.php (thin; ownership check; calls service).
- Modify: backend/routes/api.php add POST /properties/{property}/bill-simulator inside auth+scopeBindings group.
- (Optional) backend/app/Http/Resources/BillSimulationResource.php for stable shape.
- Tests: backend/tests/Feature/BillSimulatorApiTest.php (auth/owner 200, non-owner 403, invalid appliance/hours 422, response keys present).
- DoD: endpoint works, authorized, validated, additive only.
Phase 1C — Simulator UI (frontend)
Goal: live “wow” interaction.
- Modify: frontend/src/api/energy.ts (simulateBill) and frontend/src/lib/types.ts (simulation types).
- Create: frontend/src/features/properties/components/BillSimulator.tsx (sliders for top appliances, reset, baseline vs simulated, delta badge, threshold warning).
- Modify: frontend/src/features/properties/tabs/OverviewTab.tsx (embed simulator card).
- Modify: frontend/src/features/dashboard/DashboardPage.tsx (compact simulator/what-if entry for primary property, or link+mini panel).
- UX: debounce input (~250-400ms), local slider state, loading only on first calc, emerald=savings / amber-rose=increase or warning.
- DoD: slider changes projected month-end bill live; warning shown on threshold crossing; reset restores baseline; no mutation of stored data.
Phase 2A — Fair-Split Domain (backend)
Goal: correct room/person cost math.
- Create: backend/app/Domain/Billing/RoomCostSplitService.php.
- Inputs: property, period (current_month/projected), mode (by_usage|equal_people), people_count / per-room counts.
- Uses active appliances + room relation + existing kWh formula/tariff; handles unassigned appliances as “Unassigned”.
- Output: totals, per-room rows (kwh/cost/share_percent/people/share_per_person), reconciliation sum == total.
- Tests: backend/tests/Unit/RoomCostSplitServiceTest.php (sums reconcile; equal split; unassigned handled; rounding stable).
- DoD: pure, tested math; no schema changes.
Phase 2B — Fair-Split API + CSV (backend)
Goal: additive endpoint for UI/export.
- Create: backend/app/Http/Requests/BillSplitRequest.php.
- Create: backend/app/Http/Controllers/Api/V1/BillSplitController.php (show/store for calc, export CSV stream).
- Modify: backend/routes/api.php add POST /properties/{property}/bill-split and GET /properties/{property}/bill-split/export.
- Tests: backend/tests/Feature/BillSplitApiTest.php (auth/ownership, validation, totals reconcile, CSV content-type/headers).
- DoD: authorized endpoints return/export correct split.
Phase 2C — Fair-Split UI (frontend)
Goal: hostel-friendly, printable result.
- Modify: frontend/src/api/energy.ts, frontend/src/lib/types.ts.
- Create: frontend/src/features/properties/tabs/SplitTab.tsx (mode selector, people inputs, room table, total row, pie/bar by room).
- Modify: frontend/src/features/properties/PropertyDetailPage.tsx add “Fair Split” tab.
- Add: “Print summary” (window.print() + print styles) and “Export CSV” button (existing blob-download pattern).
- DoD: per-room/per-person shares visible and sum to total; CSV downloads; print view clean.
Phase 3A — Applied Tracking Schema/Model (backend)
Goal: store proof of action additively.
- Create migration: backend/database/migrations/*_add_applied_tracking_to_recommendations_table.php
- Nullable additive cols: applied_at, applied_savings_kwh, applied_savings_money, currency (3), co2_kg_saved.
- Modify: backend/app/Models/Recommendation.php (fillable/casts).
- Modify: backend/app/Http/Resources/RecommendationResource.php (additive fields).
- Modify: backend/database/seeders/SettingSeeder.php add co2_kg_per_kwh default (e.g. 0.62) if missing.
- DoD: migration runs; existing recommendation records unaffected.
Phase 3B — Applied Logic + Summary API (backend)
Goal: mark applied = completed + savings snapshot.
- Modify: backend/app/Http/Controllers/Api/V1/RecommendationController.php@update
- Accept existing statuses (viewed|dismissed|completed); when completed, set applied_at, snapshot savings kWh/money using tariff+currency, compute co2_kg_saved from setting.
- Keep ownership check (already present).
- Add additive endpoint: GET /properties/{property}/recommendations/summary (totals: applied_count, estimated_monthly_savings_kwh/money, co2_kg_saved, active_count) in controller + routes/api.php.
- Tests: backend/tests/Feature/RecommendationApiTest.php (mark completed stores snapshot fields; summary totals; ownership 403; existing generate/list still work). Optional tests/Unit/RecommendationSavingsTest.php.
- DoD: applied action persists measurable proof; API additive; tests pass.
Phase 3C — Applied/Savings UI (frontend)
Goal: make action/proof visible.
- Modify: frontend/src/lib/types.ts, frontend/src/api/energy.ts (new fields + summary endpoint).
- Modify: frontend/src/features/recommendations/RecommendationsPage.tsx
- Button label “Mark as applied” (sends completed), show applied badge/date/money/CO2.
- Add top impact cards: potential savings, CO2 avoided, actions applied.
- Modify: frontend/src/features/dashboard/DashboardPage.tsx add “Potential Savings” KPI/nudge and top-3 actionable recommendations (links).
- DoD: user can apply recommendation and immediately see money+CO2 impact; dashboard reflects it.
Phase 4A — Dashboard Data Additions (backend)
Goal: support 3-second dashboard without breaking clients.
- Modify: backend/app/Http/Controllers/Api/V1/DashboardController.php
- Add additive keys: potential_savings (kwh/money/currency), top_recommendations (max 3), today_vs_7day_avg (today, avg7, delta_percent).
- Keep existing trend_30d shape; add trend_30d_detailed[] or per-point source/metered_kwh/estimated_kwh additively if feasible from daily_consumptions.
- Modify: backend/app/Http/Resources/DailyConsumptionResource.php only if needed (already exposes source).
- Tests: extend backend/tests/Feature/DashboardTest.php for new keys while preserving old assertions.
- DoD: dashboard API gives all data needed for 4 KPIs + top actions + provenance.
Phase 4B — Dashboard 3-Second UI (frontend)
Goal: judge-ready first screen.
- Modify: frontend/src/features/dashboard/DashboardPage.tsx
- Top 4 KPI cards: Projected Bill, Today vs 7-Day Avg, Active Alerts, Potential Savings.
- Hero trend: clearly distinguish meter_reading vs appliance_estimate (legend + dot/shape/color/badge; Recharts composed/custom dot). Keep tooltip clear.
- Top 3 actionable recommendations panel with “Mark applied”/view link.
- Visual rule: dark slate base; emerald/cyan = savings/positive; amber/rose = alerts/warnings.
- Modify: frontend/src/components/ui/ChartKit.tsx, frontend/src/lib/motion.ts for consistent theme tokens.
- DoD: key value/insight/action visible above fold on desktop; provenance visible; no clutter.
Phase 4C — Meter Polish + Demo Script + Final Smoke
Goal: clean live demo.
- Modify: frontend/src/features/properties/tabs/ReadingsTab.tsx (quick-entry default date/value hints, clearer delta/validation copy, keep existing mutation invalidations).
- Modify: README.md add “Showcase Demo (3 min)”:
1. php artisan migrate:fresh --seed && php artisan demo:seed hostel_spike --force
2. login demo@smartenergy.test/password
3. dashboard KPIs/trend provenance/top actions
4. property overview what-if slider + threshold warning
5. fair split tab + CSV/print
6. mark recommendation applied + savings/CO2
7. add meter reading
- Final smoke: backend tests, frontend lint/build, manual click-through on seeded preset.
- DoD: deterministic demo path; no console errors; all existing+new tests green.
Final verification checklist
- cd backend && php artisan test passes (>=43, all green).
- cd frontend && npm run lint && npm run build passes.
- Demo preset seeds cleanly.
- New endpoints enforce auth + property ownership.
- Existing endpoint response keys unchanged.
- Dashboard shows 4 KPIs, estimate-vs-meter distinction, top 3 actions.
- Simulator, split, applied-savings flows work on seeded data.