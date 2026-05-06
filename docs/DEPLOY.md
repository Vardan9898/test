# Деплой на Laravel Forge / DigitalOcean

Целевая площадка: Forge-сервер с PHP 8.3+ и nginx, БД — SQLite (без отдельного сервера данных). Если используется MySQL, миграции совместимы (`decimal(30,2)`, `text`, `timestamp` — всё штатное), но запрос для часового бакета в `StatsController` написан под SQLite и потребует замены на `DATE_FORMAT(visited_at, '%Y-%m-%d %H')`.

## Шаги

1. **Site → Repository**: подключить репозиторий, ветка `main`. Проверить `Web Directory` = `/public`.
2. **Deploy script** (Forge → Site → "Deploy Script"):
   ```bash
   cd $FORGE_SITE_PATH
   git pull origin $FORGE_SITE_BRANCH
   composer install --no-dev --optimize-autoloader --no-interaction
   npm ci
   npm run build
   php artisan migrate --force
   php artisan db:seed --force --class=AdminUserSeeder
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ( flock -w 10 9 || exit 1; echo "restart" ) 9>/tmp/restart.lock
   if [ -f artisan ]; then $FORGE_PHP artisan octane:reload 2>/dev/null || $FORGE_PHP artisan queue:restart; fi
   ```
3. **Environment** (Forge → Site → "Environment"). Минимум:
   ```
   APP_NAME="Stats"
   APP_ENV=production
   APP_KEY=base64:...               # `php artisan key:generate --show` локально
   APP_DEBUG=false
   APP_URL=https://your-domain

   DB_CONNECTION=sqlite
   DB_DATABASE=/home/forge/your-domain/database/database.sqlite

   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   LOG_CHANNEL=daily

   ADMIN_EMAIL=admin@your-domain
   ADMIN_PASSWORD=...               # сгенерируйте длинный
   ```
4. **SQLite файл**: создать пустой и дать права веб-юзеру:
   ```bash
   sudo -u forge bash -c 'mkdir -p /home/forge/your-domain/database && touch /home/forge/your-domain/database/database.sqlite'
   ```
5. **Scheduler** (Forge → Site → "Scheduler" или Server → "Scheduler"): включить общий cron на сервер. Нужная команда — `php artisan schedule:run`. После активации проверить:
   ```bash
   sudo -u forge php artisan schedule:list
   ```
6. **Trust proxies**: уже выставлено `*` в `bootstrap/app.php` — `request->ip()` будет читать `X-Forwarded-For`, что корректно для Forge с балансировщиком/прокси.
7. **HTTPS**: Forge → Site → "SSL", LetsEncrypt — пара кликов.
8. **Регистрация** на `/register` отключена в `production` (см. `routes/auth.php`); если нужно временно открыть — вытащить переменную и добавить условие.

## Проверка после деплоя

```bash
sudo -u forge php artisan crypto:fetch        # должно отдать "Сохранено 20 монет"
sudo -u forge php artisan schedule:list       # должна светиться запись `*/5 * * * *`
curl https://your-domain/api/crypto-prices?per_page=3
curl -X POST https://your-domain/api/track \
     -H 'Content-Type: application/json' \
     -d '{"page_url":"https://your-domain/"}' -i   # 204
```

И открыть `/stats` в браузере, залогиниться, увидеть графики.

## Бэкап и обслуживание

Поскольку БД — SQLite-файл, бэкап = копирование файла. Для prod с трафиком:

```bash
sqlite3 /home/forge/your-domain/database/database.sqlite \
    ".backup /home/forge/backups/$(date +%F).sqlite"
```

Поставить cron на это раз в сутки. Размер таблицы `crypto_prices` растёт линейно (~5800 строк/сутки = 20 монет × 12 запусков × 24 часа); за год — около 2 млн строк, для SQLite комфортно. При необходимости — почистить старее N дней:

```sql
DELETE FROM crypto_prices WHERE recorded_at < datetime('now', '-90 days');
```

Аналогично для `visits` — добавить TTL по бизнес-требованию.
