# Laravel + React E-Commerce

- `backend/` Laravel REST API (`/api/v1`)
- `frontend/` React storefront and admin portal (`/admin`)
- `deploy/` production configuration examples

## Local setup (macOS arm64)

Needs Node 22, plus `mysqld`, `mysql` and `redis-server` on the PATH.

```bash
./scripts/setup-runtime.sh          # PHP and Composer into .tools/
./dev.sh services                   # project-only MySQL :3407 and Redis :6390
```

First run only, create the databases and user (choose your own password):

```bash
mysql -uroot --socket=.data/run/mysql.sock <<'SQL'
CREATE DATABASE laravel_ecom;
CREATE DATABASE laravel_ecom_test;
CREATE USER 'ecom'@'127.0.0.1' IDENTIFIED BY 'change-me';
GRANT ALL ON `laravel\_ecom%`.* TO 'ecom'@'127.0.0.1';
SQL
cp backend/.env.example backend/.env    # set DB_PASSWORD and DEMO_PASSWORD
./dev.sh composer install
./dev.sh artisan key:generate
./dev.sh artisan storage:link
./dev.sh artisan migrate --seed
(cd frontend && npm ci && cp .env.example .env)
```

## Start and stop

```bash
./dev.sh up        # MySQL, Redis, API, Horizon, scheduler, Vite
./dev.sh status
./dev.sh down
```

| What | URL |
| --- | --- |
| Storefront | http://127.0.0.1:5173 |
| Admin portal | http://127.0.0.1:5173/admin |
| API docs | http://127.0.0.1:8000/docs/api |

Logs are in `.data/logs/` and `backend/storage/logs/`. Emails are written to the Laravel log.

Demo accounts (password is `DEMO_PASSWORD` in `backend/.env`): `admin@`, `catalog@`, `pricing@`, `orders@`, `support@`, `customer@`, all at `example.com`. They are not created in production.

Restart Horizon after changing job code: `./dev.sh down && ./dev.sh up`.

## Checks

```bash
./dev.sh artisan test
./dev.sh php vendor/bin/pint --test
./dev.sh php vendor/bin/phpstan analyse --memory-limit=1G
(cd frontend && npm run typecheck && npm run lint && npm run format:check && npm test && npm run build)
```

## Production

Server: Nginx, PHP-FPM 8.3+ (`pdo_mysql`, `pcntl`, `posix`), MySQL 8+, Redis 7+, Supervisor. Examples are in `deploy/`.

Environment: `APP_ENV=production`, `APP_DEBUG=false`, a unique `APP_KEY`, `APP_URL` and `FRONTEND_URL` set to the HTTPS origin, `SANCTUM_STATEFUL_DOMAINS` set to the host, `SESSION_SECURE_COOKIE=true`, real `MAIL_*` settings, strong database and Redis passwords. API docs are blocked outside the local environment.

```bash
cd backend
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan storage:link
php artisan optimize
php artisan horizon:terminate       # Supervisor restarts it with the new code
cd ../frontend && npm ci && npm run build
```

Create the first administrator:

```bash
php artisan tinker
>>> $user = App\Models\User::create(['name' => 'Admin', 'email' => 'you@example.com', 'password' => 'a-long-password']);
>>> $user->assignRole('Super Admin');
```

- Scheduler: install `deploy/crontab`.
- Health check: `GET /up` for the app; `php artisan horizon:status` for workers.
- Failed jobs: `php artisan queue:failed`, `php artisan queue:retry all`.

## Backup and recovery

Back up the database and `backend/storage/app` (product images, invoices, reports), and keep `APP_KEY` safe.

```bash
mysqldump --single-transaction --routines --triggers laravel_ecom | gzip > ecom-$(date +%F).sql.gz
gunzip -c ecom-YYYY-MM-DD.sql.gz | mysql laravel_ecom_restore
```

Restore into a new database first, verify it, then point the application at it. Test restores regularly and keep copies off the server.
