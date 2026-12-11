# AuraGlow Cosmetics — website + Laravel backend

The original storefront (HTML/CSS/JS) lives unchanged in `public/` and is served as plain files.
Laravel adds:

| What | Where |
|---|---|
| Product catalogue, prices, stock, store settings (generates `js/data.js` on the fly) | `GET /js/data.js` |
| Real orders: server-side pricing, stock check, promo codes, email alerts | `POST /api/orders` |
| Order tracking (order no. + phone) with live status timeline | `GET /api/orders/{no}?phone=` |
| Product reviews (moderated), contact form, newsletter | `/api/products/{id}/reviews`, `/api/contact`, `/api/newsletter` |
| Admin panel: dashboard, orders, products + image upload, categories, promo codes, reviews, testimonials, messages, subscribers, settings, admin users | `/admin` |

No Node/npm build step: everything runs on standard cPanel shared hosting (PHP 8.2+, MySQL).

---

## Deploy to cPanel with GitHub + Terminal

Repo: `https://github.com/inzrauae/cosmatics` — the Laravel app is the `backend/` folder.

### First deploy (once)

**1. Database** — cPanel → **MySQL® Databases**: create a database (e.g. `cpaneluser_auraglow`), create a user with a strong password, add the user to the database with **ALL PRIVILEGES**.

**2. PHP** — cPanel → **MultiPHP Manager**: set the domain to **PHP 8.2+**. In Terminal check `php -v`; if it shows an older version, use the full path in step 5, e.g. `PHP=/opt/cpanel/ea-php82/root/usr/bin/php`.

**3. Clone** — cPanel → **Terminal**:
```bash
cd ~
git clone https://github.com/inzrauae/cosmatics.git
```
If the repo is **private**, GitHub asks for a username and password: use a *Personal Access Token* (GitHub → Settings → Developer settings → Fine-grained tokens, read-only "Contents" on this repo) as the password.

**4. Create `.env`**
```bash
cd ~/cosmatics/backend
cp .env.example .env
nano .env
```
Fill in `APP_URL`, the `DB_*` values from step 1, `MAIL_*` (cPanel → Email Accounts → *Connect Devices*: host `mail.yourdomain.lk`, port 465), `ADMIN_EMAIL` and `ADMIN_PASSWORD`. Leave `APP_KEY` empty — the script creates it. Save with Ctrl+O, Enter, Ctrl+X.

**5. Install**
```bash
bash ~/cosmatics/backend/deploy/server-deploy.sh
# or, if php -v was older than 8.2:
PHP=/opt/cpanel/ea-php82/root/usr/bin/php bash ~/cosmatics/backend/deploy/server-deploy.sh
```
It installs packages (downloads Composer if the server doesn't have it), generates `APP_KEY`, creates the tables, loads the 10 products and your admin user, and caches everything.

**6. Point the domain at `backend/public`** — pick ONE:

- **A (best):** cPanel → **Domains** → your domain → *Document Root* → `cosmatics/backend/public`.
- **B (if the main domain is locked to `public_html`):** replace `public_html` with a link to the app's public folder:
  ```bash
  cd ~
  mv public_html public_html_backup
  ln -s ~/cosmatics/backend/public public_html
  ```
  (Keep `public_html_backup` until the site works; it can be deleted later.)

**7. SSL** — cPanel → **SSL/TLS Status** → *Run AutoSSL*. The admin login cookie is HTTPS-only (`SESSION_SECURE_COOKIE=true`), so **log in over `https://`**. Once SSL works, uncomment the *Force HTTPS* block in `backend/public/.htaccess` (commit + deploy).

**8. Go-live checklist**
- `https://yourdomain.lk/admin` → log in → **Admin users** → change your password. Then delete the `ADMIN_PASSWORD` line from `.env`.
- **Store settings**: real WhatsApp number, phone, email, order-alert email, bank details, social links.
- **Products**: real prices and stock. **Promo codes**: delete or change `WELCOME10`.
- **Testimonials**: template placeholders are hidden; add real ones and tick *Show*.
- Place a test order → check the email arrives → cancel it in the admin (stock goes back automatically).

### Every update after that

On your computer: commit and `git push`. Then in cPanel Terminal:
```bash
bash ~/cosmatics/backend/deploy/server-deploy.sh
```
It pulls the code, updates packages, runs new migrations and refreshes caches. Your `.env`, orders, products and uploaded photos (`public/images/products/`, not in git) are untouched; deleted products/promo codes are never re-added. If you changed storefront JS/CSS, bump `VERSION` in `public/sw.js` first so returning visitors get the new files.

**If something breaks:** check `~/cosmatics/backend/storage/logs/laravel-*.log`. To see the error on screen briefly, set `APP_DEBUG=true` in `.env`, run `php artisan config:cache`, reproduce, then set it back to `false` and cache again.

### Alternative: no Terminal / no Git

Run `php deploy/build.php` on your computer → upload `build/auraglow-deploy.zip` to your home folder → extract → create `.env` → set `APP_KEY` (from `php artisan key:generate --show`) and `INSTALL_KEY` → visit `/install?key=…` once → clear `INSTALL_KEY`.

## Local development

```bash
composer install
cp .env.example .env        # then set DB_CONNECTION=sqlite, APP_DEBUG=true, MAIL_MAILER=log
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve           # http://127.0.0.1:8000  ·  admin at /admin
php artisan test            # 15 feature tests: ordering, stock, promo, tracking, admin
```

## How it fits together

- `app/Http/Controllers/StorefrontController.php` — builds `js/data.js` from the database in exactly the shape the original JS expects (`STORE`, `CATEGORIES`, `PRODUCTS`, `TESTIMONIALS`, `DISTRICTS`).
- `app/Services/OrderService.php` — prices orders from the database (browser prices are ignored), checks and reserves stock in a transaction, applies promo/free-delivery rules, sends emails. Cancelling an order returns its stock.
- `config/store.php` — default settings, districts, payment methods and order statuses.
- `public/js/*.js` — the original storefront, with checkout, tracking, reviews, contact and newsletter now calling the API (`api()` helper in `layout.js`).
- Email failures never block an order; they are logged in `storage/logs/`.
