# OldiGoldi Hosting Guide — Sandbox Final-Exam Demo

> **Scope:** Public-network, **sandbox-only** demonstration. This guide does **not** authorize production charges, real customer data, real payment reversal, or production readiness.  
> **Stack:** Laravel 13 / PHP 8.3 / MySQL / Blade + compiled frontend / DOKU sandbox / Biteship sandbox / Sanctum.  
> **Repo:** provide the repository link; keep secrets in provider `.env`, never commit `.env`, keys, tokens, signatures, or real customer data.

---

## 1. What can be handed to hosting?

Minimum handoff:

```text
Repository link
Final public HTTPS domain
Database connection
Provider-side .env values / secrets
DOKU sandbox registration
Biteship sandbox registration
```

**No new environment variables** are required by the latest cancellation + payment-expiry + tracking fixes. **No new migration** is required. **No dependency** is required. **No `.env.example` key** is added.

### Application processes

If the provider assists with containers, it must run:

```text
web        Laravel web app + reverse proxy + public/ assets
queue      php artisan queue:work
scheduler  php artisan schedule:run
```

- `schedule:run` runs **every minute**.
- Web, queue, scheduler use same PHP + app version + env + storage access.
- Queue + scheduler are **not optional** if queued notifications / expiry / tracking are tested.
- No repo `Dockerfile`, `docker-compose`, or container-specific config currently exists; provider must create/mount it if needed.
- A normal PHP-FPM + Nginx/Apache deployment can also work.

### Build output

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Ensure:

```text
public/
public/build/manifest.json
public/js/app.js       # synced from resources/js/app.js
public/css/
public/build/
```

Re-sync `resources/js/app.js` → `public/js/app.js` only if JS changed; rebuild `public/css`, `public/build`. No server-side image upload/storage; product images are external URLs. `storage:link` only if server-side images are later added.

### Persistent paths + permissions

```text
storage/               writable + persistent
storage/logs/          writable
bootstrap/cache/       writable
```

Logs + app keys + DB credentials are sensitive. Sanitize logs; never expose secrets in reports, browser, commits, tests, or screenshots.

---

## 2. Required `.env`

Values are placeholders, **not secrets**. Set actual secrets privately in provider environment.

### Application + URL

```env
APP_NAME=OldiGoldi
APP_ENV=production
APP_DEBUG=false
APP_KEY=<generated-private-key>
APP_URL=https://<public-domain>

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
LOG_LEVEL=warning

APP_MAINTENANCE_DRIVER=file
```

- **`APP_URL` must match actual public HTTPS URL.**
- Final public domain, cloudflared testing domain, or provider domain? Use final provider domain for hosting; replace cloudflared.
- No hardcoded hosts in source.
- Laravel has `trustProxies(at:'*')`.
- `URL::forceScheme('https')` applies when `APP_URL` starts with `https`.
- Reverse proxy preserves `X-Forwarded-*`, `Host`, scheme; raw webhook body must not be modified.
- `APP_ENV=production` + `APP_DEBUG=false`; **app remains sandbox-only payment/shipment testing.**

### Database

```env
DB_CONNECTION=mysql
DB_HOST=<mysql-host>
DB_PORT=<mysql-port>
DB_DATABASE=<database>
DB_USERNAME=<db-user>
DB_PASSWORD=<private-password>
```

- Backup existing shared/friend test data.
- `php artisan migrate --force`.
- **Do not run** `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`, `db:seed`, or test cleanup on shared/production data.
- `db:seed` only on separate disposable demo DB if explicitly wanted.
- Create Admin safely `role_id=1`, `account_status=active`.
- Normal registration creates Customer `role_id=2`; public registration cannot self-assign Admin.
- Roles: `role_id=1` Admin; `role_id=2` Customer.
- Separate disposable test product + Customer + address + cart + order + payment + shipment data; no real customer.

### Session + Sanctum + CSRF

```env
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=<domain-or-null>
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

SANCTUM_STATEFUL_DOMAINS=<public-domain>,<optional-www-domain>
```

- **Admin `/admin` uses web session**, not only Bearer `localStorage.oldigoldi_token`.
- `POST /api/v1/auth/login` returns Sanctum token **and** starts web session.
- `SANCTUM_STATEFUL_DOMAINS` includes public host; `APP_URL`, `SESSION_*`, `sanctum/csrf-cookie`.
- CSRF `XSRF-TOKEN` → `X-XSRF-TOKEN`; `Accept`, `Content-Type`; `credentials:'same-origin'`.
- `SESSION_DOMAIN=null` / blank often safest for single-domain demo.
- Logout revokes current token + invalidates web session + regenerates CSRF.

### Cache + queue

```env
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Required tables include `cache`, `jobs`, `failed_jobs`, `sessions`, `notifications`, `personal_access_tokens`, `order_status_histories`, `payment_webhook_events`, `shipment_tracking_events`.

### Scheduler schedule

```text
shipments:sync-tracking   every 5 minutes
payments:expire-pending   daily
```

**Payment expiry detail:**

- DOKU/provider `EXPIRED` webhook can cancel + restock pending order immediately.
- Scheduled `payments:expire-pending` scans expired pending payments + cancels + restocks `pending_payment` orders once.
- Scheduled command itself runs **daily**, not at exact `expires_at`.
- No double restock on repeated scheduled + webhook + cancellation events.

### Mail

For sandbox rendering, `MAIL_MAILER=log` works. To test real email:

```env
MAIL_MAILER=<smtp-or-provider>
MAIL_HOST=<mail-host>
MAIL_PORT=<port>
MAIL_SCHEME=<tls-or-starttls-if-needed>
MAIL_USERNAME=<private>
MAIL_PASSWORD=<private>
MAIL_FROM_ADDRESS=<verified-sender>
MAIL_FROM_NAME=OldiGoldi
```

Queued `PaymentSucceededNotification`, `ShipmentDeliveredNotification` send `mail` + `database`; run queue worker. Real email delivery isn’t verified in sandbox.

---

## 3. DOKU sandbox registration

```env
DOKU_CLIENT_ID=<private-sandbox-client-id>
DOKU_SECRET_KEY=<private-sandbox-secret-key>

DOKU_BASE_URL=https://api-sandbox.doku.com
DOKU_NOTIFICATION_URL=https://<public-domain>/api/v1/payments/webhook/doku
DOKU_RETURN_URL=https://<public-domain>/payment/return
DOKU_CALLBACK_URL=https://<public-domain>/payment/finish

PAYMENT_CURRENCY=IDR
PAYMENT_EXPIRY_MINUTES=60
PAYMENT_SANDBOX=true
DOKU_CA_BUNDLE=<ca-bundle-or-system-default>
```

- Register webhook in DOKU sandbox:
```text
https://<public-domain>/api/v1/payments/webhook/doku
```
- Register matching return/callback URLs.
- **Match QRIS payment settings** `DOKU_NOTIFICATION_URL` + relevant sandbox notification settings; don’t rely only on global webhook verification.
- `DANA`, `EMONEY_DANA`, `EMONEY`, `SUCCESS` tested; QRIS/DANA payment method display uses verified `acquirer.id=DANA`, falling back `channel.id`, `service.id`.
- `payment_method`, `provider_order_id`, `provider_transaction_id`, `paid_at`, `payment_status`, `order_status`, `PaymentSucceededNotification`, `order_status_histories`, `payment_webhook_events`.
- Signature verification: raw body; `Signature`, `Client-Id`, `Request-Id`, `Request-Timestamp`, digest + HMAC-SHA256; request freshness + replay protection + event `provider_event_id`.
- Invoice match `order.invoice_number` / `order.order_number`; success `SUCCESS`, `PAID`, `SETTLEMENT`.
- Failed statuses don’t restore stock unless separately implemented. `CANCELLED` spelling isn’t handled; verified source uses `CANCEL`, `DENY`, `FAILED`, `EXPIRED`, `REFUNDED`.
- No real charges; sandbox test payment only. **No real DOKU cancel/refund API.**

---

## 4. Biteship sandbox registration

```env
BITESHIP_API_KEY=<private-sandbox-key>
BITESHIP_BASE_URL=https://api.biteship.com

BITESHIP_WEBHOOK_HEADER=X-Biteship-Signature
BITESHIP_WEBHOOK_SECRET=<private-random-secret>

BITESHIP_ORIGIN_CONTACT_NAME=<name>
BITESHIP_ORIGIN_CONTACT_PHONE=<phone>
BITESHIP_ORIGIN_CONTACT_EMAIL=<email>
BITESHIP_ORIGIN_ORGANIZATION=<organization>
BITESHIP_ORIGIN_ADDRESS=<warehouse-address>
BITESHIP_ORIGIN_POSTAL_CODE=<valid-postal-code>
BITESHIP_ORIGIN_LATITUDE=<latitude>
BITESHIP_ORIGIN_LONGITUDE=<longitude>

BITESHIP_DEFAULT_WEIGHT=200
BITESHIP_DEFAULT_LENGTH=10
BITESHIP_DEFAULT_WIDTH=10
BITESHIP_DEFAULT_HEIGHT=10

TRACKING_SANDBOX=true
BITESHIP_CA_BUNDLE=<ca-bundle-or-system-default>
```

- Biteship **Mode Testing / sandbox** + sandbox key.
- Register webhook:
```text
https://<public-domain>/api/v1/tracking/webhook/biteship
```
- Match `BITESHIP_WEBHOOK_HEADER` + `BITESHIP_WEBHOOK_SECRET`.
- Origin + destination address + valid 5-digit postal; test recipient. Checkout `postal_code` may be optional at address creation; reliable Biteship shipment requires valid 5-digit `orders.shipping_postal_code`.
- **No invented `10160` origin/destination `10160` fallback**; invalid + missing postal is not silently replaced.
- Supported courier + service required. Verified **`courier_company=jne`, `courier_type=reg`, JNE Reguler**. Grab/SiCepat active doesn’t imply every service/coordinate requirement.
- `delivery_type=now`; `courier_insurance` numeric or omitted.
- Biteship item category `others`, not `electronics`.
- Product weight/dimensions optional but defaults are `200g` + `10cm`.
- `X-Biteship-Delivery-Id`, `external_event_id`, `event_id`; event `order.status`, `status`, `updated_at`; `event_status`, `event_code`, `description`, `location`, `happened_at`.
- `happened_at` uses `payload.happened_at ?? payload.updated_at`, converted UTC. `syncTracking` uses Biteship `updated_at`.
- `courier_code=jne`, `courier_name=jne`, `tracking_number`, `provider_shipment_id`, `provider_tracking_id`, `shipped_at`, `delivered_at`, `last_synced_at`.
- No real provider cancel/reversal. Biteship shipment cancel local only. No provider `delivered` simulation without disposable sandbox test.

---

## 5. Cache / deploy commands

After `.env`, migrations, final domain + provider registration:

```bash
php artisan optimize:clear
php artisan migrate --force

php artisan optimize
php artisan view:cache
php artisan route:cache
php artisan config:cache
php artisan event:cache

php artisan queue:restart
```

`php artisan optimize` includes caches; `view:cache`, `route:cache`, `config:cache`, `event:cache` listed separately for clarity. Run **`php artisan optimize:clear`, then rebuild caches** after every `.env`, domain, provider URL, code deploy, cloudflared→provider replacement.

**Do not cache `.env` secrets in repo**; cache files are runtime-only.

Start/keep:

```bash
php artisan queue:work
php artisan schedule:run   # scheduler invokes every minute
```

### Rebuild checks

```bash
php artisan test
vendor/bin/pint --dirty --format agent   # local PHP formatting; no PHP change on doc-only
npm run build
php artisan view:cache
php artisan optimize:clear
git diff --check
```

Laravel Boost requires Pint `--dirty` after PHP changes. `git diff --check`. Build has existing optional `fontaine` notice; it doesn’t block.

---

## 6. Webhook verification

Send empty verification probes:

```text
POST https://<public-domain>/api/v1/payments/webhook/doku
POST https://<public-domain>/api/v1/tracking/webhook/biteship
```

Expected `200 OK`; empty probe writes nothing.

### Empty probe vs real event

Empty verification doesn’t prove provider authentication. Run disposable real sandbox event + valid signature.

### Empty + invalid checks

```text
200 empty probe
200 duplicate existing event_id/provider_event_id → duplicate=true, no extra write
422 DOKU missing order.invoice_number
200 + `provider_event_id=sha1(rawBody)` fallback when no Request-Id / original_request_id / event_id / id; verify implemented behavior + duplicate handling, don't assume rejection
401 invalid DOKU signature
401 expired DOKU timestamp
401 invalid Biteship secret/header
404 Biteship shipment not found
```

Some DOKU controller has `sha1(rawBody)` event-ID fallback if no explicit event id; test implemented behavior, don’t assume rejection. **Do not weaken checks.**

### Payment + shipment events

```text
order_status_histories
payment_webhook_events
shipment_tracking_events
notifications
failed_jobs
```

Rendered Admin + Customer checks + sanitized provider dashboards + queue output.

---

## 7. Final disposable E2E checklist

### Admin

```text
1 Admin login role_id=1
2 verify Customer cannot access Admin
3 create disposable category + active in-stock product + external image
4 verify product + image + price + stock + status + rendered list/detail
5 view order + payment + shipment + tracking + history
6 process paid/processing disposable order
7 create shipment JNE Reguler jne + reg
8 verify shipped + tracking fields + rendered output
9 verify delivered + ShipmentDeliveredNotification + history + rendered output
10 check no delivered→completed; separately test completed if wanted
11 verify user list/status/role protections on disposable user
12 verify logout + login + session + CSRF
```

### Customer

```text
1 register/login Customer role_id=2
2 verify Admin blocked
3 view active in-stock product
4 add + adjust + remove + re-add cart
5 create + select owned address + valid postal
6 checkout address_id + customer_note
7 verify 201 + order_number + payment.payment_url
8 verify order items + customer + shipping + totals + customer_note
9 verify subtotal + shipping=0 + discount=0 + total=subtotal
10 verify stock decremented + no invented fees + server-side pricing
11 create payment provider=doku
12 complete DOKU sandbox DANA payment
13 verify paid + payment_method=DANA + paid_at + provider IDs + history + notification
14 verify shipment + tracking + delivered + rendered order + tracking
15 verify profile + logout
```

### Cancellation + restock (separate disposable order, before shipping)

```text
checkout
→ record original stock
→ cancel pending_payment/paid/processing before shipping
→ verify stock +1... restored order_item quantities
→ repeat cancellation + expiry + late SUCCESS
→ verify no second restock + no cancelled→paid + no duplicate history/notification
```

Restock **only** `pending_payment`, `paid`, `processing` → `cancelled`, + payment `EXPIRED` on `pending_payment`. Not `shipped`, `delivered`, `completed`, `refunded`, `cancelled`, payment failed/cancelled/refunded, shipment cancel, etc.

### Payment expiry

```text
disposable pending_payment + pending payment + decremented stock
→ EXPIRED webhook OR expires_at past + payments:expire-pending
→ verify payment expired + order cancelled + stock restored + history
→ repeated EXPIRED + scheduled + late SUCCESS adds no double restock
→ cancelled-order SUCCESS does not mark paid + no PaymentSucceeded
```

### Late payment on cancelled order

```text
cancel pending order + verify restock
→ send valid SUCCESS/PAID/SETTLEMENT with new event ID
→ order remains cancelled; payment remains pending; no paid_at/provider_transaction_id/payment_method; no stock change
→ no cancelled→paid; no PaymentSucceededNotification
→ provider-side payment, if it actually occurred, requires separate reconciliation/refund
```

**Don’t pay a cancelled `payment_url` on real payment settings.** Sandbox test on disposable order + reconcile provider.

---

## 8. What’s still not fixed / demo notes

Known sandbox-scope limitations to disclose:

- **Sandbox only**, public-network demo; no real charges/customer data; no production readiness; no production credentials.
- **No real provider cancellation/refund.** `PaymentController::cancel`, `PaymentController::refund`, `PaymentGatewayService::cancel`, `PaymentGatewayService::refund`, shipment cancel set local status only.
- **Cancelling paid + restocking inventory doesn’t return customer money.** `payment_status=paid`, order `cancelled` can coexist unless provider reversal is separate. `order_status=refunded` isn’t automatic.
- **No shipped/delivered cancellation restoration.** `shipped`, `delivered`, `completed`, `refunded`, already `cancelled`, failed + expired payments don’t restore stock under current scope.
- **Cancelled-order payment protection** stops local `cancelled→paid`, `PaymentSucceeded`, payment fields + notification + restock conflicts; it doesn’t reverse provider money or restore provider checkout cancellation.
- **No complete order transition matrix.** Selected `cancelled→paid`, repeated `cancelled`, expired + shipping safeguards exist; invalid other transitions can occur. Admin must use valid flow.
- **No `paid_at` no-overwrite.** Same event replay safe; a different success event ID can reset `paid_at` + re-dispatch `PaymentSucceeded`.
- **Payment expiry scope.** `EXPIRED` webhook + scheduled pending-payment expiry cancel + restock `pending_payment`; expired non-pending orders don’t cancel; failed/cancelled/refunded don’t restock. Scheduler `payments:expire-pending` runs daily. No-oversell checkout + cancellation tested.
- **`OrderStatusService::restoreStock`.** Restores order-item quantities atomically + exactly once; can’t restore removed products, invalid `product_id`, invalid quantities, or stock not checkout-decremented.
- **No shipment provider cancellation/reversal**; shipment cancel doesn’t revert `shipped`, add tracking event, refund payment, restore stock, or call Biteship cancel. No `ShipmentPolicy`. No `Shipment` soft deletes.
- **`syncTracking`.** Catches `\Throwable`, logs + returns no new events; `last_synced_at` still updates; check logs + provider. Inspect actual event timestamp + `new_events`. Per-shipment + scheduled test required. **No auto `completed`.**
- **DOKU** `CANCELLED` spelling + all provider failed variants need verification; no automatic `refunded` + restock. Provider `SUCCESS` on cancelled order can still have provider-side payment requiring reversal/reconciliation.
- **Checkout shipping + pricing.** `shipping_cost=0`, `discount_amount=0`, total=subtotal; no tax/shipping/discount/warranty/inspection/packaging; no `old_price`; no invented fees. Checkout `postal_code` may be optional at address creation; **shipment requires valid 5-digit `shipping_postal_code`.** Biteship `origin_postal_code`, or `origin_coordinate`; no `10160`; invalid postal returns `422`, Biteship `40002020` maps `422`, no `502` for this cause; no silently dropped shipment. Route checkout `order_id` not relevant; shipment body `order_id`, if supplied, must validate + is ignored by controller after validation.
- **Biteship** provider-supported `courier_company`, `courier_type`, origin + destination + contact + postal; invalid `electronics`; item category `others`. `courier_name=jne`, `courier_code=jne`; no guarantee `courier.name` from provider. No automatic `delivered→completed`. Biteship failure rolls back local + returns `502`, but provider-side effects can remain; don’t blindly retry identical failed order.
- **Products** external image URLs only; no upload/storage; weight/dimensions not reliably populated; Biteship defaults `200g` + `10cm`. No `old_price`.
- **Notifications** queued `mail` + `database`; require `notifications`, `jobs`, `failed_jobs`, `queue:work`. `mail=log` doesn’t verify real email. `PaymentSucceededNotification`, `ShipmentDeliveredNotification`.
- **Order output** `customer_note`, Admin + Customer + rendered views verified; optional external image placeholder. No Chat; contact popup/WhatsApp instead. `GET /checkout` public but `POST /api/v1/checkout` auth. `GET /me` `role` not loaded; `GET /auth/me` loads; `role_id` authoritative.
- **Other documented open tasks** in `PROJECT_GUIDE` remain: Guest cart, no password change/email reverification/MustVerifyEmail, Role CRUD not fully wired, policy wiring gaps, shipping origin/product dimensions, no global testing on shared friend test data, etc.

---

## 9. Presentation script

```text
Purpose:
  OldiGoldi sandbox e-commerce, Admin + Customer.

Verified:
  Admin + Customer login, product + category + image, order, payment, shipment + tracking.
  DOKU sandbox DANA + SUCCESS + verified webhook.
  Biteship JNE Reguler jne + reg + delivered.
  Safe payment webhook + duplicate + cancelled-order + payment-expiry + inventory handling.
  Cancellation before shipping restores stock exactly once; invalid late payment can’t reopen.
  Cancelled-order payment protection + expiry + no-double-restock regressions.
  Full test suite 143 passed / 662 assertions; Pint; build; rendered + webhook checks.

Checkout:
  server-priced IDR; stock + snapshots; customer_note; no invented fees.

Accepted sandbox known limitations:
  no provider cancel/refund; no shipped cancellation restock; no full transition matrix;
  paid_at separate issue; shipped tracking errors + shipping/postal + product dimensions etc.

Scope:
  public-network sandbox demonstration; no real charges/customer data; production cancellation,
  provider reversal, real mail/provider setup, Docker hardening + final domain still required.
```

### Cloudflared testing vs final provider

Replace `https://neil-government-interior-indicates.trycloudflare.com` or any `https://<public-domain>` test URL with provider’s final domain; update `APP_URL`, DOKU + Biteship webhook + callback URLs, `SANCTUM_STATEFUL_DOMAINS`, `SESSION_*`, provider registered URLs, caches; stop cloudflared; re-run disposable E2E. **No secrets need to be pasted into chat.**

---

## 10. Rollback + cleanup

- Backup DB + `.env`; test on disposable DB when possible.
- Save original stock before testing; restore only test-created stock changes; don’t reset shared/friend data.
- Clean only uniquely tagged test records + provider sandbox shipments created for test + test tokens + session rows; don’t delete provider test shipments after `delivered` if provider blocks; no real customer.
- Remove disposable `user`, `address`, `product`, `category`, `cart`, `order`, `order_items`, `payment`, `payment_webhook_events`, `shipment`, `shipment_tracking_events`, `order_status_histories`, `notifications`, `jobs`, `failed_jobs` test entries created by test.
- Check `failed_jobs`; sanitized logs; `git status`; `git diff --check`.
- No `.env`, `public/build`, `public/js`, `public/css` committed changes unless intended.
- Friends testing concurrently: coordinate + don’t kill shared queue/scheduler + don’t clear shared test data + don’t cache test secrets.
