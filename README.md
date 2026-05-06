# PHP / Laravel test task

The repository delivers all three tasks from the brief:

1. **Laravel project** with a console command that pulls the top-20 coins from CoinGecko every 5 minutes and a REST endpoint that returns the records as JSON.
2. **JS snippet** that hides/shows fields based on the value selected in `name="type_val"` on the test page.
3. **Visit counter**: a JS tracker, a backend that does IP geolocation and UA parsing, and an auth-gated stats page with charts.

Stack: Laravel 13.8, PHP 8.4, SQLite, Laravel Breeze (Blade), Chart.js (CDN), `jenssegers/agent`.

## Running locally

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
ADMIN_PASSWORD=secret php artisan db:seed --class=AdminUserSeeder
npm run build
php artisan serve
```

`/` redirects to `/stats`, which requires authentication (`admin@example.com` / the `ADMIN_PASSWORD` you set).

Tests:

```bash
php artisan test
```

## Task 1 — CoinGecko into the database

- `php artisan crypto:fetch` calls `/coins/markets` and saves a snapshot (20 coins) as a single batch sharing one `recorded_at`.
- The schedule lives in `bootstrap/app.php`: `everyFiveMinutes()->withoutOverlapping()`.
- Endpoint: `GET /api/crypto-prices` returns a paginated `CryptoPriceResource` collection. Supports `?coin=bitcoin`, `?from=...`, `?to=...`, `?per_page=N` (capped at 200).

Records are a **time series**, not an upsert: each run inserts 20 fresh rows so the price history can be reconstructed. If you only want the latest snapshot, do `GROUP BY coin_id` with `MAX(recorded_at)`.

Manual smoke test:

```bash
php artisan crypto:fetch
php artisan schedule:list
curl 'http://localhost:8000/api/crypto-prices?per_page=5'
```

## Task 2 — field filter

File: [`public/snippets/field-filter.js`](public/snippets/field-filter.js). Include via `<script src="...">` or paste into DevTools → Console.

Local demo (same markup as the test page): [`public/snippets/testlist-demo.html`](public/snippets/testlist-demo.html). After `php artisan serve` it lives at `http://localhost:8000/snippets/testlist-demo.html`.

Algorithm choice and rejected alternatives are written up in [`docs/ALGORITHM_NOTES.md`](docs/ALGORITHM_NOTES.md).

There's a deliberate trap in the button names: the visible label of `button_88` is "4" but its `name` doesn't contain `4`. The filter matches on `name`, so selecting `4` shows only `input_4` — that follows the letter of the brief.

## Task 3 — visit counter

### Client

[`public/tracker.js`](public/tracker.js):

```html
<script src="https://your-host.example/tracker.js"
        data-endpoint="https://your-host.example/api/track" defer></script>
```

The script collects `page_url`, `referrer`, `language`, `screen` and ships them via `navigator.sendBeacon` (with a `fetch({keepalive: true})` fallback). IP and city are determined server-side — never trusted from the client.

Known limitation: SPA navigation isn't tracked in this version. For SPAs you'd patch `history.pushState` or listen for `popstate`; that wasn't in scope.

### Server

- `POST /api/track` — `TrackController` validates with `TrackRequest`, enriches with `GeoLocator` (`ip-api.com`, results cached for a day in the DB cache table) and `Ua` (a thin wrapper over `jenssegers/agent`), and writes to `visits`.
- `GET /stats` (auth) — `StatsController` renders a Blade view with two Chart.js charts:
    - Bar chart: unique visits per hour over the last 24h (`COUNT(DISTINCT ip)` grouped by `strftime('%Y-%m-%d %H', visited_at)`); 24 buckets, including empty hours.
    - Pie chart: top-8 cities plus an aggregated "Other".
- Breeze registration is disabled in `production` (see `routes/auth.php`); the single user is created by `AdminUserSeeder` from environment variables.

### Why Chart.js

Lightweight (~70KB gzipped), CDN with no build step, native support for the `bar` and `pie` types we need. ECharts and Plotly are heavier and pull in much more than the dashboard needs; ApexCharts adds little over Chart.js; hand-rolling SVG for two charts is busywork that wouldn't pay back here.

## Deployment

See [`docs/DEPLOY.md`](docs/DEPLOY.md). Short version: Forge on DigitalOcean, SQLite, scheduler enabled in the Forge UI, required env keys are `APP_KEY`, `APP_URL`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`.

## Layout

```
app/
  Console/Commands/FetchCryptoPrices.php
  Http/Controllers/Api/{CryptoController,TrackController}.php
  Http/Controllers/StatsController.php
  Http/Requests/TrackRequest.php
  Http/Resources/CryptoPriceResource.php
  Models/{CryptoPrice,Visit,User}.php
  Services/{CoinGeckoClient,GeoLocator,Ua}.php
bootstrap/app.php             # schedule + trustProxies
database/
  migrations/                 # crypto_prices, visits, ...
  factories/                  # CryptoPriceFactory, VisitFactory
  seeders/AdminUserSeeder.php
public/
  snippets/                   # task 2: field-filter.js + demo
  tracker.js                  # task 3 client
resources/views/stats/        # task 3 dashboard
routes/{api,web,auth}.php
tests/Feature/
docs/{ALGORITHM_NOTES,DEPLOY}.md
```
