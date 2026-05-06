# Deployment on Laravel Forge / DigitalOcean

Target: a Forge server with PHP 8.3+ and nginx, with SQLite as the database (no separate DB server). MySQL also works — the migrations are portable (`decimal(30,2)`, `text`, `timestamp` are all standard) — but the hourly bucket query in `StatsController` is written against SQLite and would need to switch to `DATE_FORMAT(visited_at, '%Y-%m-%d %H')` on MySQL.

## Steps

1. **Site → Repository**: connect the repo on the `main` branch. Make sure `Web Directory` is `/public`.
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
3. **Environment** (Forge → Site → "Environment"). Minimum:
   ```
   APP_NAME="Stats"
   APP_ENV=production
   APP_KEY=base64:...               # `php artisan key:generate --show` locally
   APP_DEBUG=false
   APP_URL=https://your-domain

   DB_CONNECTION=sqlite
   DB_DATABASE=/home/forge/your-domain/database/database.sqlite

   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   LOG_CHANNEL=daily

   ADMIN_EMAIL=admin@your-domain
   ADMIN_PASSWORD=...               # generate something long
   ```
4. **SQLite file**: create an empty file owned by the web user:
   ```bash
   sudo -u forge bash -c 'mkdir -p /home/forge/your-domain/database && touch /home/forge/your-domain/database/database.sqlite'
   ```
5. **Scheduler** (Forge → Site → "Scheduler" or Server → "Scheduler"): enable the system cron. The command is `php artisan schedule:run`. Verify after enabling:
   ```bash
   sudo -u forge php artisan schedule:list
   ```
6. **Trust proxies**: already set to `*` in `bootstrap/app.php`, so `request->ip()` reads `X-Forwarded-For`, which is what Forge with a load balancer / proxy needs.
7. **HTTPS**: Forge → Site → "SSL", LetsEncrypt — two clicks.
8. **Registration** at `/register` is disabled in `production` (see `routes/auth.php`); to open it temporarily, lift the env check.

## Post-deploy checks

```bash
sudo -u forge php artisan crypto:fetch        # should print "Saved 20 coins"
sudo -u forge php artisan schedule:list       # should list `*/5 * * * *`
curl https://your-domain/api/crypto-prices?per_page=3
curl -X POST https://your-domain/api/track \
     -H 'Content-Type: application/json' \
     -d '{"page_url":"https://your-domain/"}' -i   # 204
```

Then open `/stats` in a browser, log in, see the charts.

## Backup and maintenance

Since the DB is a SQLite file, a backup is just a file copy. For a production install with traffic:

```bash
sqlite3 /home/forge/your-domain/database/database.sqlite \
    ".backup /home/forge/backups/$(date +%F).sqlite"
```

Schedule that once a day. The `crypto_prices` table grows linearly (~5,800 rows/day = 20 coins × 12 runs × 24 hours); around 2 million rows over a year, which is comfortable for SQLite. Trim if needed:

```sql
DELETE FROM crypto_prices WHERE recorded_at < datetime('now', '-90 days');
```

The same pattern applies to `visits` — set a TTL when you have a business rule for one.
