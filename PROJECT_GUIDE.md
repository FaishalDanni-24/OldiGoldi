# OldiGoldi — Project Guide (Backend, Database & Frontend)

> **Purpose:** Single reference document for future development sessions. Summarizes project state, all changes made, open tasks, and relevant documentation.
>
> **Last updated:** 2026-12-03
> **Stack:** Laravel 13 / PHP 8.3 / MySQL (dev) / SQLite (tests) + Blade + Tailwind CSS v4 + Vite
> **Domain:** E-commerce for used electronics (Final Semester E-Commerce assignment)
> **Branch:** `Integration` (current); previously on `logika` (backend-only branch). All changes are uncommitted on `Integration`.

---

## 1. Project Overview

- **Name:** OldiGoldi
- **Repo:** https://github.com/FaishalDanni-24/OldiGoldi.git
- **Developers:** Syahrial Ahmad Yusuf (3337240008), Faishal Danni (3337240072)
- **Scope (this guide):** Backend + Database + Frontend (Blade / Vite / Tailwind). Previously backend-only; frontend is now in scope and connected to the `/api/v1` backend.
- **Architecture:** Laravel MVC with API-first design (`/api/v1` prefix) for the backend, and server-rendered Blade views for the frontend. Public views (home, explore, detail) fetch data from `/api/v1` via JavaScript after page load. Authenticated views (checkout, cart, orders, admin) require a Sanctum token obtained via `/api/v1/auth/login` or `/api/v1/auth/register`.

### Key directories
```
app/
  Console/Commands/          # Artisan commands (sync tracking, expire payments)
  Events/                    # Domain events (PaymentSucceeded, OrderStatusChanged, ShipmentDelivered)
  Exceptions/                # ExternalServiceException
  Http/
    Controllers/             # 18 resource controllers (grouped: Carts, Chats, Orders, Payments, Products, Shipments, Users + AuthController)
    Middleware/              # EnsureAdmin, VerifyPaymentSignature, VerifyTrackingSignature
    Requests/                # 27+ FormRequests (incl. LoginRequest, RegisterRequest)
    Resources/               # 17 ApiResources
  Jobs/                      # ProcessPaymentWebhook, SyncShipmentTracking, ExpirePendingPayments
  Listeners/                 # SendPaymentSucceededNotification, RecordOrderStatusHistory, NotifyShipmentDelivered
  Models/                    # 17 domain models (namespaced by group)
  Notifications/             # PaymentSucceededNotification, ShipmentDeliveredNotification
  Policies/                  # OrderPolicy, ProductPolicy, AddressPolicy, CartPolicy, UserPolicy
  Providers/                 # AppServiceProvider (rate limiter)
  Services/                  # PaymentGatewayService, TrackingService, CheckoutService, CartService, OrderStatusService, DokuSignature
config/
  services.php               # payment_gateway (DOKU), tracking (Biteship) config
database/
  factories/                 # 17 factories (namespaced by group)
  migrations/                # 24+ migrations
  seeders/                   # 19 seeders
routes/
  api.php                    # 76 API routes (/api/v1) incl. 4 auth routes (register/login/me/logout)
  web.php                    # welcome + payment return/finish/cancel + frontend pages + admin pages
  console.php                # inspire + scheduled tasks
resources/
  views/                     # Blade layouts + frontend + admin views (connected to /api/v1 via window.OG.api)
    layouts/app.blade.php    # main frontend layout (navbar: Home, Explore, About, Login, Bag) + loads js/app.js
    layouts/admin.blade.php  # admin layout (sidebar: Dashboard, Produk, Cek & Tes, Pesanan, Pengaturan) + loads js/app.js
    components/product-card.blade.php
    home.blade.php           # homepage — fetches featured products from /api/v1/products
    explore.blade.php        # product listing — fetches categories + products from /api/v1 with filter/sort
    detail.blade.php         # product detail — fetches single product from /api/v1/products/{id}
    checkout.blade.php       # checkout — fetches cart + addresses from API, submits checkout + payment
    login.blade.php          # login form — posts to /api/v1/auth/login, stores token
    register.blade.php       # register form — posts to /api/v1/auth/register, stores token
    welcome.blade.php        # default Laravel welcome page
    admin/
      dashboard.blade.php    # admin dashboard — fetches profile + orders from API
      products/index.blade.php   # admin product list — fetches products from /api/v1/products
      products/form.blade.php    # admin product form (static, not yet API-connected)
      orders.blade.php       # admin orders list — fetches orders from /api/v1/orders with status update
      settings.blade.php     # admin settings (static form)
      inspections.blade.php  # admin inspection checklist (static form)
  css/app.css                # Tailwind v4 input + theme font
  js/app.js                  # API client (window.OG.api) — fetch-based client for /api/v1 endpoints
public/
  css/                       # compiled frontend CSS: admin, auth, checkout, detail, explore, login, main, register
  js/app.js                  # copied API client (deployed from resources/js/app.js)
  build/                     # Vite build output (assets, manifest.json, fonts-manifest.json)
tests/
  Feature/                   # CartTest, CheckoutTest, PaymentWebhookTest, TrackingWebhookTest, ExampleTest
  Unit/                      # OrderStatusServiceTest, CartServiceTest, PaymentGatewayServiceTest, TrackingServiceTest, ExampleTest
```

---

## 2. Environment & Tooling

- **PHP:** 8.3.30 (Laragon: `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe`)
- **Composer:** 2.9.4
- **Laravel:** 13.17
- **Database (dev):** MySQL on `127.0.0.1:3307` (Laragon default)
- **Database (tests):** SQLite in-memory (`phpunit.xml`)
- **Node / npm:** used for Vite + Tailwind (`npm run dev`, `npm run build`)
- **php/composer are NOT on system PATH** — use full Laragon paths.

### Running commands
```powershell
# Lint
& C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe -l <file>

# Artisan
& C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe artisan <command>

# Tests
& C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe artisan test

# Frontend (npm)
npm run dev     # Vite dev server (hot reload)
npm run build   # Vite production build
```

### Test user (seeded/created manually)
- Customer: `customer@test.com` / password (role: customer)
- Admin: `admin@test.com` / password (role: admin)
- Test token (customer): stored in DB (Sanctum)
- Test product: id=3, sku=TEST-PROD-001, price=100000, stock=10
- Test address: id=4 (customer's)

---

## 3. All Changes Made (by section)

### Section A — Cross-Cutting Critical Issues
1. **Auth fix:** `config/auth.php` → `use App\Models\Users\User;`
2. **Sanctum:** installed, `HasApiTokens` trait on `User`, `personal_access_tokens` migration, `config/sanctum.php`
3. **API layer:** created `routes/api.php`, wired `api:` in `bootstrap/app.php`
4. **Model `#[Table]` → properties:** all 17 models now use `protected $table`, `protected $primaryKey`, `public $timestamps`
5. **Relations:** all 17 models have FK-based `belongsTo`/`hasMany`/`hasOne`
6. **Soft deletes + indexes + CHECK constraints:** new migration `2026_11_07_030000_...`, `SoftDeletes` trait on 6 models
7. **UserFactory:** fixed import to `App\Models\Users\User`, added `protected $model`

### Section B — Models
- Added `casts()` to all 17 models (money→decimal:2, bool, datetime, array, int)
- Added scopes (active, inStock, pending, etc.)
- Added status constants (STATUS_PENDING, STATUS_PAID, etc.)
- Helper methods: `Payment::isExpired()/markPaid()`, `Shipment::markDelivered()`, `PaymentWebhookEvent::markProcessed()/markFailed()`
- Fixed bugs: `Order` typo `shopping_postal_code`→`shipping_postal_code`, `OrderItem` removed `line_total` from fillable (now regular column), `Shipment` added `delivered_at`, `ShipmentTrackingEvent` removed `created_at` from fillable
- Added `primaryImage()` relation on Product

### Section C — Controllers
- All 18 controllers implemented with RESTful methods, validation, auth, authorization, pagination (includes `AuthController`)
- Business logic delegated to services: `PaymentGatewayService`, `TrackingService`, `CheckoutService`, `CartService`, `OrderStatusService`
- Webhook controllers: raw body capture, signature verification, idempotency
- **AuthController** created (`app/Http/Controllers/Users/AuthController.php`) with register/login/logout/me endpoints; users can now self-register and authenticate via API

### Section D — Migrations (cross-cutting fixes)
- New migration `2026_11_12_000000_...`: order_number→VARCHAR(30), payment idempotency index, order_items line_total→regular column, FK onDelete rules, soft-delete-aware unique indexes, enum conversion for status histories, shipments tracking_provider→nullable, etc.
- `OrderItem` model: re-added `line_total` to fillable, auto-compute via `saving` hook (MySQL only)

### Section E — Routes & bootstrap/app.php
- `bootstrap/app.php`: trustProxies, throttleApi, middleware aliases (admin, verify.payment, verify.tracking)
- `routes/api.php`: 76 routes (public, auth:sanctum, admin-gated, webhooks, auth register/login/me/logout)
- `routes/web.php`: frontend pages (/, /login, /register, /explore, /detail/{product}, /checkout), admin.* group, payment return/finish/cancel pages
- `routes/console.php`: scheduled tasks (sync tracking, expire payments)
- `app/Providers/AppServiceProvider.php`: API rate limiter + HTTPS forceScheme
- Middleware: `EnsureAdmin`, `VerifyPaymentSignature`, `VerifyTrackingSignature`

### Section F — Factories
- Moved all 17 factories to `database/factories/{Group}/` (namespaced)
- Filled all `definition()` methods with realistic fake data + FK factories
- Fixed `RoleFactory` unique pool exhaustion (role_###### suffix)
- Added `protected $model = X::class` to all

### Section G — Seeders
- `DatabaseSeeder` now calls all 17 seeders in dependency order
- 11 empty seeders implemented with 2 rows each (minimal + full attributes)
- `ProductImageSeeder` fixed duplicate primary image bug

### Section H — Config & Env
- `.env.example`: APP_NAME=OldiGoldi, sandbox placeholders for DOKU/Biteship/Sanctum
- `config/services.php`: payment_gateway (DOKU) + tracking (Biteship) sections

### Section I — Missing Layers
- 27 FormRequests under `app/Http/Requests/` (incl. LoginRequest, RegisterRequest)
- 17 ApiResources under `app/Http/Resources/`
- 5 Policies under `app/Policies/`
- 3 Jobs under `app/Jobs/`
- 3 Events + 3 Listeners under `app/Events/` + `app/Listeners/`
- 2 Notifications under `app/Notifications/`
- Wired FormRequests/Resources into all controllers
- Event dispatching in OrderStatusService, PaymentWebhookEventController, ShipmentController
- **AuthController** created (`app/Http/Controllers/Users/AuthController.php`) with register/login/logout/me endpoints

### Section J — Frontend (Blade + Tailwind + Vite) — Connected to API
- **API client:** `resources/js/app.js` (deployed to `public/js/app.js`) provides `window.OG.api` — a fetch-based client for all `/api/v1` endpoints. Handles Sanctum Bearer token storage (localStorage `oldigoldi_token`), XSRF-TOKEN cookie attachment for mutations, and auto-redirect on 401.
- **Layouts:** `layouts/app.blade.php` (public), `layouts/admin.blade.php` (admin) — both load `js/app.js`
- **Public views (API-connected):**
  - `home`: fetches featured products (`/api/v1/products?in_stock=true&per_page=8`), renders product cards with add-to-cart
  - `explore`: fetches categories (`/api/v1/categories?active_only=true`) for filter chips + products (`/api/v1/products`) with category filter + sort
  - `detail`: fetches single product (`/api/v1/products/{id}`) with image gallery, WhatsApp contact, add-to-cart
  - `checkout`: requires auth; fetches cart (`/api/v1/cart`) + addresses (`/api/v1/addresses`), submits checkout (`/api/v1/checkout`) + creates payment (`/api/v1/orders/{id}/payments`)
  - `login`: posts to `/api/v1/auth/login`, stores token, redirects admin to `/admin`, normal users to `/`
  - `register`: posts to `/api/v1/auth/register`, stores token, redirects to `/`
  - `welcome`: default Laravel welcome (unchanged)
- **Admin views (API-connected, require admin role):**
  - `dashboard`: fetches profile (`/api/v1/auth/me`) + orders (`/api/v1/orders`), shows stats + recent orders table
  - `products/index`: fetches products (`/api/v1/products`), displays in admin table
  - `orders`: fetches orders (`/api/v1/orders`), supports status update via `PATCH /api/v1/orders/{id}/status`
- **Static views (not yet API-connected):** `admin/products/form`, `admin/settings`, `admin/inspections`
- **Data connection:** All views previously used hardcoded mock data (`@php` blocks). These have been replaced with JS-driven API fetching. The `product-card` HTML structure is replicated in JS for rendering.
- **Build tooling:** Vite (`vite.config.js`) with `laravel-vite-plugin`; `package.json` scripts: `build` (`vite build`), `dev` (`vite`); `composer.json` `dev` script runs `php artisan serve` + `queue:listen` + `npm run dev` concurrently

### Section K — Tests
- `tests/TestCase.php`: added `RefreshDatabase`
- 4 feature tests: CartTest (8), CheckoutTest (4), PaymentWebhookTest (5), TrackingWebhookTest (4)
- 2 unit tests: OrderStatusServiceTest, CartServiceTest
- `notifications` table migration (for notification layer)
- phpunit.xml: emptied credential env vars for deterministic tests

### Integration Plan — Phases 0–8
- **Phase 0:** Config & env alignment (DOKU + Biteship keys in .env.example + config/services.php)
- **Phase 1:** DOKU create transaction (PaymentGatewayService rewritten, DokuSignature helper, checkStatus)
- **Phase 2:** DOKU webhook (VerifyPaymentSignature rewritten to DOKU scheme, controller handles DOKU payload + empty probe)
- **Phase 3:** Biteship create shipment (TrackingService rewritten, migrations for provider_tracking_id + product dimensions, CreateShipmentRequest, status mapping)
- **Phase 4:** Biteship sync + webhook (syncTracking rewritten, VerifyTrackingSignature for Biteship, handleWebhook, commands)
- **Phase 5:** Webhook registration & IP allowlist (verified public routes, 200 probes, index migration)
- **Phase 6:** Data model migrations (provider_tracking_id, product dimensions, provider_order_id index)
- **Phase 7:** Tests & sandbox validation (mocked HTTP unit tests, DOKU/Biteship-shaped payloads, 30 tests passing)
- **Phase 8:** Hardening (ExternalServiceException, 502 handling, timestamp freshness, replay protection, rate limiting)

### End-to-End Verification (real sandbox APIs)
- **DOKU:** checkout → payment_url → webhook (SUCCESS) → payment paid, order paid ✅
- **Biteship:** create shipment → sync tracking → webhook (delivered) → shipment delivered ✅
- CA bundle fix resolved cURL error 77
- Mixed content fixed via trustProxies + forceScheme

---

## 4. Key Files & Their Roles

### Services
| File | Role |
|---|---|
| `app/Services/PaymentGatewayService.php` | DOKU Checkout client: createTransaction, verifyCallback, checkStatus, cancel, refund |
| `app/Services/TrackingService.php` | Biteship client: createLabel, syncTracking, handleWebhook, verifyWebhook |
| `app/Services/DokuSignature.php` | DOKU non-SNAP signature: digest, sign, verify, isFresh |
| `app/Services/CheckoutService.php` | Checkout: cart→order+items, stock decrement, payment creation |
| `app/Services/CartService.php` | Cart CRUD: getOrCreateCart, addItem, updateItem, removeItem, clear |
| `app/Services/OrderStatusService.php` | Status transition + history recording + event dispatch |

### Middleware
| File | Role |
|---|---|
| `EnsureAdmin.php` | 403 unless role_name === 'admin' |
| `VerifyPaymentSignature.php` | DOKU non-SNAP signature verification (HMAC-SHA256 over 5 components) |
| `VerifyTrackingSignature.php` | Biteship static header secret comparison |

### Frontend Assets
| File | Role |
|---|---|
| `resources/views/layouts/app.blade.php` | Public layout: navbar, subnav yield, content yield; loads `js/app.js` |
| `resources/views/layouts/admin.blade.php` | Admin layout: sidebar menu, topbar, content yield, scripts stack; loads `js/app.js` |
| `resources/views/components/product-card.blade.php` | Reusable product card (badge, cart, price, status) |
| `resources/views/home.blade.php` | Homepage: hero, featured products (API), OLDI Checked, contacts |
| `resources/views/explore.blade.php` | Product listing: categories + products (API) with filter/sort |
| `resources/views/detail.blade.php` | Product detail: single product (API), gallery, WhatsApp contact, add to cart |
| `resources/views/checkout.blade.php` | Checkout: cart + addresses (API), checkout submission, payment creation |
| `resources/views/login.blade.php` | Login form: posts to `/api/v1/auth/login` |
| `resources/views/register.blade.php` | Register form: posts to `/api/v1/auth/register` |
| `resources/js/app.js` | API client (`window.OG.api`) — fetch-based, Sanctum token management |
| `public/js/app.js` | Deployed copy of API client |
| `resources/css/app.css` | Tailwind v4 input + theme font |
| `vite.config.js` | Vite config: laravel-vite-plugin, tailwindcss, bunny fonts |
| `public/css/*.css` | Compiled frontend CSS (admin, auth, checkout, detail, explore, login, main, register) |
| `public/build/manifest.json` | Vite build manifest |

### New Controllers & Requests
| File | Role |
|---|---|
| `app/Http/Controllers/Users/AuthController.php` | Auth: register, login, logout, me |
| `app/Http/Requests/Users/LoginRequest.php` | Login validation |
| `app/Http/Requests/Users/RegisterRequest.php` | Register validation |

### Models (key fields)
- `payments`: provider, provider_order_id (invoice_number), provider_transaction_id (token_id), payment_method, amount, payment_status, payment_url, expires_at, paid_at
- `shipments`: tracking_provider, provider_shipment_id (Biteship order id), provider_tracking_id (Biteship tracking id), courier_code, courier_name, tracking_number (waybill), shipment_status, shipped_at, delivered_at, last_synced_at
- `shipment_tracking_events`: external_event_id (dedup), event_code, event_status, description, location, happened_at, raw_payload
- `products`: weight, length, width, height (grams/cm, nullable)

---

## 5. Configuration Reference

### .env (key variables)
```env
APP_NAME=OldiGoldi
APP_URL=https://<your-public-url>

# DOKU
DOKU_CLIENT_ID=<client-id>
DOKU_SECRET_KEY=<secret-key>
DOKU_BASE_URL=https://api-sandbox.doku.com
DOKU_NOTIFICATION_URL=  # falls back to APP_URL/api/v1/payments/webhook/doku
DOKU_RETURN_URL=        # falls back to APP_URL/payment/return
DOKU_CALLBACK_URL=      # falls back to APP_URL/payment/finish
DOKU_CA_BUNDLE=        # defaults to C:\laragon\etc\ssl\cacert.pem (Laragon)
PAYMENT_CURRENCY=IDR
PAYMENT_EXPIRY_MINUTES=60
PAYMENT_SANDBOX=true

# Biteship
BITESHIP_API_KEY=<api-key>
BITESHIP_BASE_URL=https://api.biteship.com
BITESHIP_WEBHOOK_HEADER=X-Biteship-Signature
BITESHIP_WEBHOOK_SECRET=<strong-random-string>
BITESHIP_ORIGIN_CONTACT_NAME=
BITESHIP_ORIGIN_CONTACT_PHONE=
BITESHIP_ORIGIN_CONTACT_EMAIL=
BITESHIP_ORIGIN_ORGANIZATION=
BITESHIP_ORIGIN_ADDRESS=
BITESHIP_ORIGIN_POSTAL_CODE=
BITESHIP_ORIGIN_LATITUDE=
BITESHIP_ORIGIN_LONGITUDE=
BITESHIP_DEFAULT_WEIGHT=200
BITESHIP_DEFAULT_LENGTH=10
BITESHIP_DEFAULT_WIDTH=10
BITESHIP_DEFAULT_HEIGHT=10
BITESHIP_CA_BUNDLE=    # defaults to C:\laragon\etc\ssl\cacert.pem (Laragon)
TRACKING_SANDBOX=true

# Sanctum
SANCTUM_STATEFUL_DOMAINS=localhost,oldigoldi.test
```

### config/services.php structure
```php
'payment_gateway' => [
    'provider' => 'doku',
    'client_id' => env('DOKU_CLIENT_ID', ...),
    'secret_key' => env('DOKU_SECRET_KEY', ...),
    'base_url' => env('DOKU_BASE_URL', ...),
    'notification_url' => env('DOKU_NOTIFICATION_URL', APP_URL-based fallback),
    'return_url' => env('DOKU_RETURN_URL', APP_URL-based fallback),
    'callback_url' => env('DOKU_CALLBACK_URL', APP_URL-based fallback),
    'currency' => env('PAYMENT_CURRENCY', 'IDR'),
    'expiry_minutes' => env('PAYMENT_EXPIRY_MINUTES', 60),
    'sandbox' => env('PAYMENT_SANDBOX', true),
    'ca_bundle' => env('DOKU_CA_BUNDLE', 'C:\laragon\etc\ssl\cacert.pem'),
    // legacy aliases: url, key, secret, webhook_secret
],
'tracking' => [
    'provider' => 'biteship',
    'api_key' => env('BITESHIP_API_KEY', ...),
    'base_url' => env('BITESHIP_BASE_URL', 'https://api.biteship.com'),
    'webhook_header' => env('BITESHIP_WEBHOOK_HEADER', 'X-Biteship-Signature'),
    'webhook_secret' => env('BITESHIP_WEBHOOK_SECRET', ...),
    'origin' => [contact_name, contact_phone, contact_email, organization, address, postal_code, latitude, longitude],
    'default_weight/length/width/height' => ...,
    'sandbox' => env('TRACKING_SANDBOX', true),
    'ca_bundle' => env('BITESHIP_CA_BUNDLE', 'C:\laragon\etc\ssl\cacert.pem'),
    // legacy aliases: url, key, secret
],
```

---

## 6. API Endpoints Reference

### Public
- `GET /api/v1/categories`, `GET /api/v1/categories/{category}`
- `GET /api/v1/products`, `GET /api/v1/products/{product}`

### Auth (sanctum)
- `POST /api/v1/auth/register` — user registration (public)
- `POST /api/v1/auth/login` — user login, returns Sanctum token (public)
- `POST /api/v1/auth/logout` — revoke current token (auth:sanctum)
- `GET /api/v1/auth/me` — current user profile (auth:sanctum)
- `GET/PATCH /api/v1/me` — current user profile (auth:sanctum)
- Addresses: `GET/POST /api/v1/addresses`, `GET/PATCH/DELETE /api/v1/addresses/{address}`, `POST /api/v1/addresses/{address}/default`
- Products: `POST/PATCH/DELETE /api/v1/products`, `PATCH /api/v1/products/{product}/toggle-status`
- Product images: `GET/POST /api/v1/products/{product}/images`, `PATCH/DELETE /api/v1/product-images/{image}`
- Categories: `POST/PATCH/DELETE /api/v1/categories`
- Cart: `GET /api/v1/cart`, `DELETE /api/v1/cart`, `POST/PATCH/DELETE /api/v1/cart/items`
- Checkout: `POST /api/v1/checkout`
- Orders: `GET /api/v1/orders`, `GET /api/v1/orders/{order}`, `POST /api/v1/orders/{order}/cancel`, `PATCH /api/v1/orders/{order}/status`, `GET /api/v1/orders/{order}/items`, `GET /api/v1/orders/{order}/status-history`
- Payments: `POST /api/v1/orders/{order}/payments`, `GET /api/v1/payments/{payment}`, `POST /api/v1/payments/{payment}/cancel`, `POST /api/v1/payments/{payment}/refund`
- Shipments: `POST /api/v1/orders/{order}/shipment`, `GET /api/v1/shipments/{shipment}`, `POST /api/v1/shipments/{shipment}/track`, `POST /api/v1/shipments/{shipment}/cancel`, `GET /api/v1/shipments/{shipment}/tracking-events`
- **Chats:** `GET/POST /api/v1/conversations`, `GET /api/v1/conversations/{id}`, `POST /api/v1/conversations/{id}/close`, `GET/POST /api/v1/conversations/{id}/messages`, `PATCH /api/v1/chat-messages/{id}/read` — **NOT to be implemented** (see Notes, item 13); merchant contact is exposed via a contact popup / prompt of the merchant phone/WhatsApp number instead.

### Admin (admin middleware)
- `GET /api/v1/admin/users`, `GET/PATCH /api/v1/admin/users/{user}/status`, `PATCH /api/v1/admin/users/{user}/role`
- `GET/POST/GET/PUT/DELETE /api/v1/roles`

### Webhooks (public, throttled, signature-verified)
- `POST /api/v1/payments/webhook/{provider}` (DOKU)
- `POST /api/v1/tracking/webhook/{provider}` (Biteship)

### Web (browser)
- `GET /` → welcome
- `GET /login`, `GET /register`, `GET /explore`, `GET /detail`, `GET /checkout`
- `GET /admin` → `admin.dashboard`; `/admin/produk`, `/admin/produk/tambah`, `/admin/cek-tes`, `/admin/pesanan`, `/admin/pengaturan`
- `GET /payment/return`, `/payment/finish`, `/payment/cancel`

---

## 7. Status Mappings

### Order status (our enum)
`pending_payment` → `paid` → `processing` → `shipped` → `delivered` → `completed` | `cancelled` | `refunded`

### Shipment status (our enum)
`pending` → `label_created` → `picked_up` → `in_transit` → `out_for_delivery` → `delivered` | `failed` | `returned` | `cancelled` | `unknown`

### Biteship → our shipment status
- confirmed, scheduled → label_created
- allocated, picking_up, picked → picked_up
- in_transit → in_transit
- dropping_off → out_for_delivery
- delivered → delivered
- cancelled → cancelled
- returned, return_in_transit → returned
- on_hold → unknown
- rejected, disposed, courier_not_found → failed

### DOKU transaction status → our payment status
- SUCCESS/PAID/SETTLEMENT → paid
- FAILED/DENY/CANCEL → failed
- EXPIRED → expired
- REFUNDED → refunded

---

## 8. Known Limitations & Open Tasks

### Open (not yet implemented)
- **Guest cart:** Cart requires authenticated user. Guest cart (session-based) not implemented.
- **ShipmentService:** Not created separately; tracking logic lives in `TrackingService`.
- **Biteship origin from dashboard:** Currently uses env-based origin. Could support `origin_location_id` from Biteship dashboard.
- **Product weight/dimensions:** Added to schema but seeders/factories don't populate them (defaults used).
- **`payments.provider_order_id` index:** Added in Phase 5 migration (already applied).
- **Static admin views:** `admin/products/form`, `admin/settings`, `admin/inspections` still use static HTML forms, not connected to API.
- **Admin orders:** OrderController::index only returns current user's orders; no admin endpoint to list all orders exists yet.
- **Admin product form:** Create/update product via `/api/v1/products` (admin) not yet wired to the admin products/form Blade view.
- **Chat feature:** Not implemented (replaced by contact popup per project requirements).

### Known issues
- **DOKU blocks ngrok domains** — use Localhost.run or a real domain for webhook testing.
- **Biteship item category** — only accepts specific values (fashion, others, etc.); `electronics` is rejected. Currently defaults to `others`.
- **CA bundle path** — defaults to Laragon path `C:\laragon\etc\ssl\cacert.pem`. On hosting, set `DOKU_CA_BUNDLE`/`BITESHIP_CA_BUNDLE` or leave empty for system default.
- **Webhook delivery not yet tested end-to-end** — requires public URL + dashboard registration. Simulated via curl successfully.
- **`config/services.php` legacy aliases** — `payment_gateway.url/key/secret/webhook_secret` and `tracking.url/key/secret` are kept for backward compat. Can be removed in a future cleanup.

### Testing notes
- Tests use SQLite in-memory (`phpunit.xml`). MySQL-specific features (MODIFY COLUMN, CHECK constraints, functional indexes) are guarded by driver checks.
- `phpunit.xml` empties all credential env vars so tests never hit real APIs.
- Unit tests (PaymentGatewayServiceTest, TrackingServiceTest) explicitly set credentials + use `Http::fake()`.
- 30 tests, 82 assertions, all passing.

---

## 9. Relevant Documentation

### DOKU
- Main docs: https://developers.doku.com/
- DOKU Checkout: https://developers.doku.com/accept-payments/doku-checkout
- Backend integration: https://developers.doku.com/accept-payments/doku-checkout/integration-guide/backend-integration
- Signature (non-SNAP): https://developers.doku.com/get-started-with-doku-api/signature-component/non-snap/signature-component-from-request-header
- Notification: https://developers.doku.com/get-started-with-doku-api/notification
- Setup notification URL: https://developers.doku.com/get-started-with-doku-api/notification/setup-notification-url
- HTTP notification sample (non-SNAP): https://developers.doku.com/get-started-with-doku-api/notification/http-notification-sample-non-snap
- Check status API: https://developers.doku.com/get-started-with-doku-api/check-status-api/non-snap
- Override notification URL: https://developers.doku.com/get-started-with-doku-api/notification/override-notification-url
- Full docs index (llms.txt): https://developers.doku.com/llms.txt
- Sandbox dashboard: https://sandbox.doku.com
- Production dashboard: https://dashboard.doku.com

### Biteship
- Main docs: https://biteship.com/en/docs
- Authentication: https://biteship.com/en/docs/api/authentication
- Base URL: https://biteship.com/en/docs/api/base_url
- API usage flow: https://biteship.com/en/docs/api/usage_flow
- Create order: https://biteship.com/en/docs/api/orders/create
- Orders overview: https://biteship.com/en/docs/api/orders/overview
- Trackings overview: https://biteship.com/en/docs/api/trackings/overview
- Retrieve tracking: https://biteship.com/en/docs/api/trackings/retrieve
- Webhook overview: https://biteship.com/en/docs/api/webhook/overview
- Sandbox: https://biteship.com/en/docs/sandbox
- Dashboard: https://dashboard.biteship.com
- Signup: https://dashboard.biteship.com/signup

### Laravel
- Framework: https://laravel.com/docs/13.x
- Sanctum: https://laravel.com/docs/13.x/sanctum
- HTTP client: https://laravel.com/docs/13.x/http-client
- Queues: https://laravel.com/docs/13.x/queues
- Events: https://laravel.com/docs/13.x/events
- Testing: https://laravel.com/docs/13.x/testing
- Vite: https://laravel.com/docs/13.x/vite
- Tailwind CSS: https://tailwindcss.com/

### Tunneling
- Cloudflare Tunnel: https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/
- Localhost.run: http://localhost.run/
- ngrok: https://ngrok.com/ (blocked by DOKU)

---

## 10. Quick Reference — Common Commands

```powershell
# PHP binary
$php = "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"

# Lint
& $php -l <file>

# Artisan
& $php artisan migrate
& $php artisan db:seed
& $php artisan config:clear
& $php artisan route:clear
& $php artisan cache:clear
& $php artisan optimize:clear
& $php artisan test
& $php artisan route:list
& $php artisan tinker

# Tests (specific)
& $php artisan test --filter=PaymentWebhookTest
& $php artisan test --filter=TrackingServiceTest

# Queue worker
& $php artisan queue:work

# Scheduler (run manually)
& $php artisan schedule:run
& $php artisan shipments:sync-tracking
& $php artisan payments:expire-pending

# Frontend
npm install
npm run dev      # Vite dev server
npm run build    # Vite production build
```

---

## 11. Notes for Future Sessions

1. **Do not read `.env`** — it contains secrets. Use `.env.example` for structure.
2. **Laragon paths** — php/composer are not on PATH; use full paths.
3. **MySQL is on port 3307** (Laragon default), not 3306.
4. **Web server uses PHP 8.3.26**, CLI uses 8.3.30 — slight version difference.
5. **CA bundle** — web server doesn't have curl.cainfo set; code uses `C:\laragon\etc\ssl\cacert.pem` as fallback. On hosting, leave empty for system default.
6. **Mixed content** — fixed via `trustProxies(at: '*')` + `URL::forceScheme('https')` in AppServiceProvider when APP_URL starts with https.
7. **Test data** — customer@test.com / admin@test.com (password: password). Test product id=3, address id=4.
8. **Biteship origin** — uses personal address for sandbox. Change to real warehouse for production.
9. **Biteship item category** — defaults to 'others' (not 'electronics' — Biteship rejects it).
10. **DOKU amounts** — integers (no decimals); service converts automatically.
11. **Env values with spaces** - must be quoted in double quotes.
12. **Env values with backslashes** (Windows paths) - use forward slashes (`C:/laragon/...`) or the dotenv parser will fail with "unexpected escape sequence".
13. **Chatting with the merchant will NOT be implemented** — it is replaced with a contact pop-up / prompt display of the merchant phone/WhatsApp number. The chat API routes/controllers exist but should not be built out; expose the merchant WhatsApp number (e.g. `+62 812 3456 7890`, as used on the detail page and settings "Kontak toko") via a contact popup/prompt instead of a real-time chat.
14. **Local development tunneling** — during local development, use cloudflared tunneling (random domain) so that DOKU/Biteship payment & tracking webhooks can reach the local app. The cloudflared domain will be supplied explicitly when needed; keep `APP_URL` and the DOKU `DOKU_NOTIFICATION_URL` configurable and do not hardcode the host.
15. **Production hosting** — when development is finished, the project will be hosted using a Docker container.
16. **ngrok is blocked by DOKU** — use cloudflared, Localhost.run, or a real domain. Biteship has no domain restriction.
17. **Frontend API client** — `window.OG.api` in `resources/js/app.js` / `public/js/app.js` provides fetch-based methods for all `/api/v1` endpoints. Stores Sanctum token in `localStorage` under `oldigoldi_token`. Auto-attaches XSRF-TOKEN cookie for mutations. On 401, calls `window.OG.onAuthExpired()` if defined.
18. **Auth flow** — Login (`POST /api/v1/auth/login`) returns a Sanctum token stored in localStorage. All authenticated API calls send `Authorization: Bearer <token>`. Logout (`POST /api/v1/auth/logout`) revokes the token.
19. **Detail page route** — `/detail/{product_id}` passes the product ID to the Blade view, which JS uses to call `/api/v1/products/{id}`.
20. **Checkout auth** — Checkout requires authentication. If no token exists, user is redirected to `/login`.
21. **Admin views** — Require admin role (`user.role.role_id === 1`). Dashboard, products index, and orders views are API-connected; product form, settings, and inspections are still static.
22. **Static CSS** — Frontend views use compiled CSS from `public/css/` (not Vite-processed per-page). The `@vite` directive is only used in `welcome.blade.php`.
23. **API response wrapper** — All collection endpoints return `{"data": [...]}`. Three controllers were fixed to wrap collections: `ProductController::index()`, `OrderController::index()`, `UserController::index()`. Single-item endpoints return `{"data": {...}}`.
24. **Script loading** — `js/app.js` is loaded without `defer` so it's available before page-level `@stack('scripts')` run. Public layout loads `app.js` before `@stack('scripts')`; admin/layout and login/register load `app.js` directly without `defer`.
25. **Register returns token** — `AuthController::register()` now creates and returns a Sanctum token (same as login), so newly registered users are immediately authenticated.
