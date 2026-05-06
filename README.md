# Тестовое задание (PHP / Laravel)

Решение содержит все три задачи из брифа:

1. **Laravel-проект** с консольной командой, которая каждые 5 минут забирает топ-20 монет с CoinGecko, и REST-роутом, отдающим записи в JSON.
2. **JS-сниппет** для скрытия/показа полей по значению селекта `name="type_val"` на тестовой странице.
3. **Счётчик посещений**: трекер на JS, бэкенд с географией и парсингом UA, страница статистики с авторизацией и графиками.

Стек: Laravel 13.8, PHP 8.4, SQLite, Laravel Breeze (Blade), Chart.js (CDN), `jenssegers/agent`.

## Запуск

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

Лендинг `/` редиректит на `/stats`, для просмотра нужна авторизация (`admin@example.com` / пароль из `ADMIN_PASSWORD`).

Запуск тестов:

```bash
php artisan test
```

## Задача 1 — CoinGecko в БД

- Команда `php artisan crypto:fetch` тянет `/coins/markets` и сохраняет снимок (20 монет) одной пачкой с общим `recorded_at`.
- Расписание зарегистрировано в `bootstrap/app.php`: `everyFiveMinutes()->withoutOverlapping()`.
- Эндпоинт: `GET /api/crypto-prices` — отдаёт `CryptoPriceResource::collection` с пагинацией. Поддерживает фильтры `?coin=bitcoin`, `?from=...`, `?to=...`, `?per_page=N` (cap 200).

Записи это **time-series**, не upsert: каждый запуск добавляет 20 новых строк, чтобы можно было строить историю цены. Если интересует только последний снимок — `GROUP BY coin_id` с `MAX(recorded_at)`.

Боевая проверка вручную:

```bash
php artisan crypto:fetch
php artisan schedule:list
curl 'http://localhost:8000/api/crypto-prices?per_page=5'
```

## Задача 2 — фильтр полей

Файл: [`public/snippets/field-filter.js`](public/snippets/field-filter.js). Подключается тегом `<script src="...">` или вставляется в DevTools → Console.

Локальная демка (та же разметка, что на тестовой странице): [`public/snippets/testlist-demo.html`](public/snippets/testlist-demo.html). После `php artisan serve` — `http://localhost:8000/snippets/testlist-demo.html`.

Подробно про выбор алгоритма и отвергнутые варианты — [`docs/ALGORITHM_NOTES.md`](docs/ALGORITHM_NOTES.md).

В именах кнопок есть ловушка: `button_88` подписан как "Кнопка 4". Фильтр работает по `name`, поэтому при значении `4` отобразится только `input_4` — это соответствует букве задания.

## Задача 3 — счётчик посещений

### Клиент

[`public/tracker.js`](public/tracker.js):

```html
<script src="https://your-host.example/tracker.js"
        data-endpoint="https://your-host.example/api/track" defer></script>
```

Скрипт собирает `page_url`, `referrer`, `language`, `screen` и отправляет на сервер через `navigator.sendBeacon` (с фоллбеком на `fetch({keepalive: true})`). IP и город определяются на сервере — браузеру это не доверяем.

Известное ограничение: SPA-навигация в этой версии не отслеживается. Для SPA нужен patch на `history.pushState` или `popstate`-листенер; в скоуп задачи это не вошло.

### Сервер

- `POST /api/track` — `TrackController` через `TrackRequest` валидирует, обогащает данными от `GeoLocator` (`ip-api.com`, кэш в БД на сутки) и `Ua` (обёртка над `jenssegers/agent`), пишет в `visits`.
- `GET /stats` (auth) — `StatsController` отдаёт Blade с двумя графиками Chart.js:
    - Бар-чарт: уникальные посещения по часам за последние 24ч (`COUNT(DISTINCT ip)` сгруппировано по `strftime('%Y-%m-%d %H', visited_at)`); 24 точки, включая нулевые часы.
    - Pie-чарт: топ-8 городов плюс агрегированный "Other".
- Регистрация Breeze отключена в `production` (см. `routes/auth.php`); единственный пользователь создаётся `AdminUserSeeder` из переменных окружения.

### Почему Chart.js

Лёгкий (~70KB gzip), CDN без билд-степа, нативно умеет нужные `bar` и `pie`. ECharts и Plotly тяжелее и тащат лишнее, ApexCharts мало что добавляет к Chart.js, рисовать SVG руками для двух графиков — лишний труд без отдачи.

## Деплой

См. [`docs/DEPLOY.md`](docs/DEPLOY.md). В двух словах: Forge на Digital Ocean, SQLite, scheduler включается в UI Forge, обязательные переменные окружения — `APP_KEY`, `APP_URL`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`.

## Структура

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
