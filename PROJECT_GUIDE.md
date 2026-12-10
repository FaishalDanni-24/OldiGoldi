# OldiGoldi — Project Guide (Backend, Database & Frontend)

> **Purpose:** Single reference document for future development sessions. Summarizes project state, all changes made, open tasks, and relevant documentation.
>
> **Last updated:** 2026-12-10
> **Stack:** Laravel 13 / PHP 8.3 / MySQL (dev) / SQLite (tests) + Blade + Tailwind CSS v4 + Vite
> **Domain:** E-commerce for used electronics (Final Semester E-Commerce assignment)
> **Branch:** `Integration` (current); previously on `logika` (backend-only branch). Current session changes are ready to commit/push; earlier checkpoints are committed.

---

## 1. Project Overview

- **Name:** OldiGoldi
- **Repo:** https://github.com/FaishalDanni-24/OldiGoldi.git
- **Developers:** Syahrial Ahmad Yusuf (3337240008), Faishal Danni (3337240072)
- **Scope (this guide):** Backend + Database + Frontend (Blade / Vite / Tailwind). Previously backend-only; frontend is now in scope and connected to the `/api/v1` backend.
- **Architecture:** Laravel MVC with API-first design (`/api/v1` prefix) for the backend, and server-rendered Blade views for the frontend. Public views (home, explore, detail) fetch data from `/api/v1` via JavaScript after page load. Customer API/cart/checkout/order views use Sanctum token + session state as implemented; **`/admin` requires `role_id===1` + web session**, not only Bearer token. Login/register can obtain Sanctum token via `/api/v1/auth/login` / `/api/v1/auth/register`.

### Language
- **Frontend (Blade views) uses Indonesian (Bahasa Indonesia)** — UI text, buttons, toasts, form labels/messages, admin screens (e.g. "Masuk", "Tambah ke keranjang", "Bayar", "Pesanan", "Kembali ke explore"). `<html lang="id">`.
- **Backend + everything else uses English** — API JSON `message`s/errors, PHP/`FormRequest` validation strings, code, comments, this guide. (Note: some `FormRequest` messages are Indonesian, e.g. `RegisterRequest`, `LoginRequest`.)
- **Data is not translated** — `product_name`, `category_name`, `product_description`, `recipient_*`, etc. are stored/displayed as entered. **Money is IDR.**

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
  web.php                    # welcome + payment return/finish/cancel + frontend pages (/, /about, /explore, ...) + admin pages
  console.php                # inspire + scheduled tasks
resources/
  views/                     # Blade layouts + frontend + admin views (connected to /api/v1 via window.OG.api)
    layouts/app.blade.php    # main frontend layout (navbar: Home, Explore, About, Login, Bag) + loads js/app.js
    layouts/admin.blade.php  # admin layout (sidebar: Dashboard, Produk, Pengguna, Pesanan; Kategori from Produk) + loads js/app.js
    components/product-card.blade.php
    about.blade.php          # About page; user-supplied content centered; scoped responsive styles
    home.blade.php           # homepage — fetches featured products + images from /api/v1/products
    explore.blade.php        # product listing — categories + products + images; category/sort/search; active + in-stock
    detail.blade.php         # product detail + images; add-to-cart; optional per-product customer_note draft
    checkout.blade.php       # real cart + quantity/remove + reusable address + checkout + payment; accurate totals
    login.blade.php          # login form — posts to /api/v1/auth/login, stores token; safe returnTo
    register.blade.php       # register form — posts to /api/v1/auth/register, stores token; safe returnTo
    tracking.blade.php       # real order list + shipments
    tracking-detail.blade.php # real order + shipment + tracking-event detail
    welcome.blade.php        # default Laravel welcome page
    partials/cart.blade.php  # real logged-in cart drawer; counts, images, quantity, remove, totals
    partials/settings.blade.php # real profile settings + account fields
    admin/
      dashboard.blade.php    # admin dashboard — fetches profile + orders from API
      products/index.blade.php   # real product list + create/edit/delete/toggle + category/stock/status + filters + pagination + images-if-loaded
      products/form.blade.php    # real admin product create/edit + stock/status/pricing/category/condition + validation + external images
      categories.blade.php   # real category create/edit/toggle/delete
      orders.blade.php       # admin order list + filters + pagination
      order-detail.blade.php # order + payment + shipment + tracking + status
      users.blade.php        # real users + roles + account status + protections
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
- **Laravel:** 13.40.0
- **Database (dev):** MySQL on `127.0.0.1:3307` (Laragon default)
- **Database (tests):** SQLite in-memory (`phpunit.xml`)
- **Node / npm:** used for Vite + Tailwind (`npm run dev`, `npm run build`)
- **php/composer are NOT on system PATH** — use full Laragon paths.
- **npm is not on PATH in this session** — local Laragon npm is `C:\laragon\bin\nodejs\node-v22\npm.cmd`; prepend `C:\laragon\bin\nodejs\node-v22`, or invoke `C:\laragon\bin\nodejs\node-v22\npm.cmd`.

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

### Test user (local development)
- **Base URL:** `https://oldigoldi.test/`
- **Admin:** `role_id === 1` — `admin1@example.com` / `password`
- **Customer:** `role_id === 2` — `user1@example.com` / `password`

These are local seeded test accounts; do not use them in production.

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
- `routes/api.php`: public, auth:sanctum, admin-gated, webhooks, auth register/login/me/logout (+ `GET /api/v1/admin/orders` admin list; `PATCH /orders/{order}/status` is `admin`-gated; `POST /orders/{order}/payments` & `POST /orders/{order}/shipment` use route-model `Order`, not body `order_id`)
- `routes/web.php`: frontend pages (/, /about, /login, /register, /explore, /detail/{product}, /checkout, /akun/*, /whatsapp), `admin.*`, payment return/finish/cancel pages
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
- 5 Policies under `app/Policies/` + `AuthorizesRequests` on `App\Http\Controllers\Controller`; admin check `role_id===1` (`User::isAdmin()`, not `role_name`); **order** policies called via `$this->authorize`; `OrderPolicy::update`=admin; `cancel`=owner/admin; `view`=owner/admin; `PATCH /orders/{order}/status` `admin` middleware; `Product/Address/User` not all `$this->authorize`-wired (see §8)
- 3 Jobs under `app/Jobs/`
- 3 Events + 3 Listeners under `app/Events/` + `app/Listeners/`
- 2 Notifications under `app/Notifications/`
- Wired FormRequests/Resources into all controllers
- Event dispatching in OrderStatusService, PaymentWebhookEventController, ShipmentController
- **AuthController** created (`app/Http/Controllers/Users/AuthController.php`) with register/login/logout/me endpoints

### Section J — Frontend (Blade + Tailwind + Vite) — Connected to API
- **API client:** `resources/js/app.js`, deployed to `public/js/app.js`, provides `window.OG.api`, `window.OG.responseMessage`, `window.OG.safeReturnTo`, `window.OG.loginUrl`, `window.OG.refreshCart`, `window.OG.renderCartDrawer`, `window.OG.updateCartQuantity`, `window.OG.removeCartItem`, `window.OG.loadCurrentUser`, and `OG.dom.toast`.
  - Fetch-based `/api/v1`; Sanctum **Bearer `localStorage.oldigoldi_token`**; `Accept` + `Content-Type`; XSRF-TOKEN → `X-XSRF-TOKEN` for mutations.
  - `POST` / `PATCH` JSON; `DELETE`; `ok`, `status`, `data`, `text`; server `message` + field `errors`; `formatRp` IDR.
  - **401:** clears token + `onAuthExpired` → `/login?returnTo=<current-page>`, except `POST /api/v1/auth/login`, which returns server `message`; intentional `ignoreUnauthorized` checks; login-state/cart hydration clears stale `401` token.
  - `renderCartDrawer` renders real items, `cart_item_id`, `product`, image (`primary_image` / `images`, first available + placeholder), `quantity`, `product.price`, `category`, counts + subtotal; `renderCartLogin`; refresh `cart:updated`.
  - Cart mutations: `addToCart`, `updateCartItem`, `removeCartItem`, `clearCart`, `checkout`, `orders`, `addresses`, `createAddress`, `me`, `updateProfile`, `login`, `register`, `logout`, `createPayment`, `adminOrders`.
- **Layouts:** `layouts/app.blade.php` + `layouts/admin.blade.php`; both load `js/app.js`.
- **Shared real user + `akun.*`** (demo `[DEMO]`, `$loggedIn`, `$user`, `$cartItems`, `$cartCount`, `$cartTotal`, `session('demo.profil')` removed):
  - Real `me`, name/avatar, dropdown, `isAdmin`, settings profile (`name`, `email`, `phone_number`, `PATCH /me`); real logout revokes token + session.
  - `/akun`, `/akun/menu`, `/akun/settings`, `/akun/keranjang`, `/akun/tracking`, `/akun/tracking/detail`, `/akun/logout`, `/akun/checkout` (actual checkout path **`/checkout`**; name `akun.checkout`).
  - **Cart drawer** `akun.keranjang` opens `?keranjang=1`; `akun.checkout` `/checkout`; checkout button links `/checkout`; `renderCartDrawer` checkout link.
  - Real tracking list/detail uses `GET /orders`, `GET /orders/{id}` + `shipment_tracking_events`, not sample orders.
  - No `[DEMO]`, hardcoded `Budi`, `Canon EOS`, static protection, sample orders/address/products in shared flow.
- **Public views (API-connected):**
  - `home` `/`: `GET /products?per_page=8&in_stock=true&product_status=active`; cards + real `primary_image` / `images` + placeholder; `/detail/{product_id}`; active + stock readiness; no homepage add-to-cart.
  - `explore` `/explore`: `GET /categories?active_only=true`; `GET /products?per_page=24&in_stock=true&product_status=active`; `category_id`, `search`, `sort`, `dir`, `in_stock`; real `primary_image` / `images` + placeholder; `/detail/{id}`; `@section('search')`; recommendation dropdown removed; search bar retained.
  - `detail` `/detail/{product}`: `GET /products/{id}`; `category`, `images`, `primaryImage`, description, stock, active; main + thumbnail gallery; first available image + placeholder; ready `stock>0 && product_status==='active'`; WhatsApp; add-to-cart `POST /cart/items` `{product_id,quantity:1}`; error no navigation; failed `res.ok=false` message; refresh cart on success; **no accidental navigation on error**; login returnTo.
  - **`customer_note`**: protection/warranty choices replaced with optional `<form id="customer-note-form"><textarea id="customer_note" name="customer_note" rows="4">`; one **“Catatan pesanan”** label. `sessionStorage.oldigoldi_customer_note_<product_id>` per-product draft; pending `sessionStorage.oldigoldi_customer_note`; checkout sends `customer_note` → `CheckoutRequest` → `OrderController` → `CheckoutService` → **`orders.customer_note`**; pending clears after order; per-product drafts aren't order data.
  - **Conditional discount rendering** uses `old_price > price`, actual `old_price`, not reconstruction; **no `old_price` database/API field currently**, so real discounted prices can't render until backend exposes it. Home + explore discount checks require `old_price`.
  - `checkout` `/checkout`: public page + JS `oldigoldi_token`→`/login?returnTo=/checkout`; real `cart`, `addresses`, `cart_items`, `order_items`; `renderCheckout`.
    - **Real cart + images** `product`, `category`, `primary_image`, `images`, `is_primary`; placeholder; `product.price`, `quantity`, `stock`, `product_status`; `cart_item_id`. `CartController@show` eager-loads `items.product.category`, `items.product.images`, `items.product.primaryImage`.
    - **Quantity + remove:** `PATCH /cart/items/{id}` `{quantity}`; `DELETE /cart/items/{id}`; drawer `PATCH`/`DELETE`; checkout + drawer `+` / `−`; **“Hapus” replaced by trash SVG + `aria-label`**; `.qty` overflow. Quantity **`+` / `−`** + removal in both checkout + drawer; clear API; server revalidation.
    - **Cart totals:** `subtotal`; `shippingCost=0`; `discountAmount=0`; `grandTotal=subtotal + shipping - discount = subtotal`. Server `CheckoutService`: `subtotal + shipping_cost(0) - discount_amount(0) = total_amount=subtotal`. **Mixed-cart rendered checkout + server checkout include only currently checkout-able `active` + in-stock + valid-quantity + in-stock-quantity items; blocked + insufficient-stock + inactive + invalid items remain in active cart + rendered separately; `warnings` returned; `422` only when no valid items.** `OrderController@store` uses `CartService::getOrCreateCart`, not unordered `$user->cart`, selecting **active** cart + excluding old `converted` cart items; repeated checkouts in same account + partial checkout + newly added products read current active items. No invented inspection / repair / packaging-protection / warranty / shipping / discount fees; payment-method selector removed; provider **DOKU**; no client pricing; no tax.
    - **Reusable address:** required `recipient_name`, `recipient_phone`, `address_line`, `city`; optional `address_label`, `district`, `province`, `postal_code`, `is_default`; `POST /addresses`; `address_id`; reload + select; `is_default`; checkout uses owned `address_id`; empty-address prompt points to checkout address form, not `/login`. **Shipment creation separately requires valid 5-digit `orders.shipping_postal_code`.**
    - `CheckoutRequest` `address_id`, nullable `recipient_*`, `shipping_*`, `customer_note`; checkout sends `address_id`, `customer_note`. `ConvertEmptyStringsToNull`; **`shipping_cost` / `discount_amount` ignored server-side**; shipping snapshot overrides aren't sent by checkout.
    - `POST /checkout` `{address_id,customer_note}` → `POST /orders/{id}/payments` `{order_id,provider:'doku'}` → `payment.payment_url` `window.location.href`; existing pending payment reused; no payment URL fallback home + toast; **checkout `checkout-pay-btn`**; checkout errors `responseMessage` + inline + toast; pay button restore `innerHTML` + disabled; processing state; `formatRp`.
  - `about` `/about` named `about`; `@extends('layouts.app')`; `@section('title','About | OLDI.')`; user content in `@section('content')`; `.about-page` scoped centering + responsive width + `margin:auto` + `text-align:center` + spacing/line-height; shared layout still renders; **About** `<a href="{{ route('about') }}" class="nav-link">`; real-browser click verified.
  - `welcome`: default Laravel welcome (unchanged)
- **Admin views (API-connected, require admin role `role_id===1`):** unchanged in scope:
  - `dashboard`: `me` + `adminOrders` + `adminOrderStats`; **all-user** `total_orders`, `pending_payment`, `processing`, `delivered`, `revenue`, recent orders; revenue = `paid`, `processing`, `shipped`, `delivered`, `completed`; excludes `pending_payment`, `cancelled`, `refunded`.
  - `products/index`: `GET /products`; admin table + create/edit/delete/toggle + filters + pagination + category link + image-if-loaded.
  - **Admin Phase 2 — images + categories:**
    - `admin.products.form` edit `@if($productId)` **external `image_url` only; no file upload / server-side image storage**. `GET /products/{id}/images`; `POST`; `PATCH /product-images/{id}` `image_url`,`is_primary`,`sort_order`; `DELETE`; list + preview + reorder + set-primary + edit URL + delete. **No-primary** allowed; customer picks `primary_image` → `images[0]` → placeholder. Admin list uses `primary_image` / `images[0]`. `image_url` PATCH backend + validation. No minimum-primary DB constraint added.
    - `admin.categories` `/admin/kategori`; uses `POST /categories`, `PATCH /categories/{id}`, `DELETE`, fields `category_name`, `slug`, `description`, `is_active`; auto slug on create when empty; active/inactive; list + create + edit + toggle + delete; validation + server `message`. `CategoryController::destroy` rejects deletion while products reference category. `GET /categories`, `active_only`.
    - Category manager linked from `admin.products`.
  - `users`: **Admin Phase 4** `admin.users` `/admin/users`; `GET /admin/users`, `GET /admin/users/{id}`, `PATCH /admin/users/{id}/status`, `PATCH /admin/users/{id}/role`, `GET /roles`. Real `user_id`, `role_id`, `role`, `name`, `email`, `phone_number`, `account_status=active/pending_verification/blocked`, `email_verified_at`, `created_at`, `updated_at`. Search name/email/phone; `role_id`, `account_status`, pagination. Status + `role_id`. Real profile `PATCH /me`, `name`, `email`, `phone_number`, separate from shop settings. Admin `role_id===1`, `EnsureAdmin`, `UserPolicy::viewAny`, `view`, `update`. Protections last admin, self-disable, self-demotion, `role_id=1` only admin, non-admin `role_id=1` escalation, restore on failure. Role CRUD not wired. `PATCH /me` cannot change `role_id`.
  - **Admin Phase 5 — settings + inspections removed.** `admin.settings`, `admin.inspections`, `/admin/pengaturan`, `/admin/cek-tes`, `admin/settings`, `admin/inspections`, `/pengaturan`, `/cek-tes`, hardcoded shop fees, `subtotal + shipping(0) − discount(0)` no extra fees; no discount/shipping beyond `0`; no warranty/guarantee; no payment-method settings; **only DOKU**; no `old_price`. **Contacts:** only **WhatsApp**; `/whatsapp`, no contact form; number source `services.tracking.origin.contact_phone`, environment `BITESHIP_ORIGIN_CONTACT_PHONE`; no `.env` reading by agent; no hardcoded fallback; normalize non-digits, leading `0`→`62`; `?text`. No inspections schema/API; no unrelated contacts.
  - `orders`: `GET /admin/orders` + `GET /admin/orders/stats`; `PATCH /orders/{id}/status`; `OG.api.adminOrders`, `adminOrderStats`, `updateOrderStatus`. **Admin Phase 3:** all-user list + `order_status`, `payment_status`, `shipment_status`, `search` filters + pagination; accurate payment `payment_status`, `provider`, `provider_order_id`, `provider_transaction_id`, `payment_method`, `amount`, `payment_url`, `paid_at`, `expires_at`; shipment; `customer`, `customer_note`; created `created_at`; total; payment revenue `paid` + `processing` + `shipped` + `delivered` + `completed`. **Order detail** `admin.orders.detail` `/admin/pesanan/{order}`; `order`, `items`, `payment`, `shipments`, `status_histories`, `address`, `recipient_*`, `shipping_*`, snapshots; status + optional `note`; failure restores previous; known **no transition matrix**; cancelled + `refunded`. **Shipment:** `POST /orders/{order}/shipment`, requires `paid`/`processing`, `courier_company`, `courier_type`, optional `delivery_type`, `delivery_date`, `delivery_time`, `courier_insurance`, `order_note`, `order_id`; `shipments`; `tracking_events`; `POST /shipments/{id}/track`, `POST /shipments/{id}/cancel`; `courier_name`, `courier_code`, `tracking_number`, `shipment_status`, `shipped_at`, `delivered_at`, `last_synced_at`, `tracking_provider`, `provider_shipment_id`, `provider_tracking_id`. **Sandbox live Biteship `delivered` tested**; known shipment cancel local-only + no order revert + no tracking event + no restock; **Payment cancel/refund local-only** unless separately scoped.
- **Admin Phase 5 removals:** `admin/settings`, `admin/inspections`, `admin.settings`, `admin.inspections`, `/admin/pengaturan`, `/admin/cek-tes` removed; no backend calls. `admin.settings`, `admin.inspections`, `/pengaturan`, `/cek-tes` stale references removed. Real profile settings are **`akun.settings` + `PATCH /me`, not shop settings.**
- **Build tooling:** Vite + Laravel plugin + Tailwind v4 + Bunny Fonts; `npm run build`; `npm run dev`; `composer.json dev`; **`public/js/app.js` copy**; `view:cache`; `optimize:clear`. Only `@vite` in `welcome`; shared pages use compiled `public/css`.

### Section L — Frontend routing, `@push`, auth hardening, checkout inputs (recent)

**`routes/web.php`:**
- **`GET /detail`** (no id) → `redirect('/explore')`; **`GET /detail/{product}`** → `detail.blade`. **`GET /about`** → `about`, named `about`; user content + scoped centered responsive layout. **`GET /checkout`** public page + JS `oldigoldi_token`→`/login?returnTo=/checkout`. **No server auth on `GET /checkout`.**
- **`/admin` group `middleware(['web','admin'])`** (+`web`). **`admin` = `EnsureAdmin` `role_id===1`.** **Guest `/admin`→403**, `role_id=2`→403, `role_name==='admin'` w/o `role_id=1`→403, `role_id=1`→200. **`/admin` no longer public** (no sensitive data was server-rendered, but page itself is gated).
- **`POST /api/v1/auth/login`** `middleware('web')` + `withoutMiddleware(ValidateCsrfToken)`. Returns Sanctum token **and** `Auth::guard('web')->login` + session `regenerate`. **`POST /api/v1/auth/logout`** `web`-logout + `invalidate` + `regenerateToken`. **`SANCTUM_STATEFUL_DOMAINS`.**
- `routes/api.php` `PATCH /orders/{order}/status` `admin`; `POST /orders/{order}/payments` + `POST /orders/{order}/shipment` route-model `Order`.

**Blade `@push` / `@stack` / `@section`:**
- **`@push('scripts')` must be `@endpush`’d and `@stack('scripts')` rendered after `@endsection`; pages keep `@push` correctly ordered.** `app.js` loaded **without `defer`, before `@stack('scripts')`.** `public` `app.js` + `resources`.
- **JS template literal + Blade collision:** `href="{{ url('/x') }}/" + ${id}` is invalid; use **`href="{{ url('/x') }}/${id}"`** inside `container.innerHTML`. **No `${{ ... }}`** (Blade `{{ }}` inside JS `${}`). 
- **No `<a href="URL" + pid>`** (stray `+=""`/`pid` attrs; empty `/detail/`→`/explore`).
- **`layouts/app.blade.php`:** **Login `<a href="{{ route('login') }}?returnTo={{ urlencode(request()->getRequestUri()) }}">`.** **About `route('about')`.** **`nav-bag` `route('akun.keranjang')` opens real cart drawer.** Checkout `route('akun.checkout')` `/checkout`. `@hasSection('search')`. `@stack`. `@include('partials.cart')`. `@include('partials.settings')`.
- **`home` card:** no `.add-cart`; **`/detail/{product_id}` + “Lihat detail” + name link.** Real `primary_image` / `images` + placeholder. Add-to-cart on `detail`. `@push('scripts')`.
- **`explore` card:** `<a href="{{ url('/detail') }}/${p.product_id}" class="add-cart">Lihat detail</a>` + name; **not** `+` outside `href`. Real `primary_image` / `images` + placeholder.
- **`detail.blade`:** **one** `.back-link` (`href="{{ url('/explore') }}"`); no JS duplicate; `#detail-container` contains inner `<div class="detail-grid">`. `@push('scripts')`. `customer_note`, `customer-note-form`.
- **`checkout.blade` `@push`** + `checkout-pay-btn`; sends **`address_id`, `customer_note`.** Real `customer_note`; no invented fees; total `subtotal + shipping(0) - discount(0)`. `POST /checkout`→`POST /orders/{id}/payments`→`payment_url`. Quantity +/- + remove + reusable address.
- **Laravel `ConvertEmptyStringsToNull`:** `''`→`null`; `CheckoutRequest` fields **`nullable`**. 
- **`OG.onAuthExpired`** default `/login?returnTo=<current-page>`. `addToCart` logged-out→`loginUrl`. `safeReturnTo` same-origin/relative only; excludes external, `//`, backslash, login/register loops; **no auto retry**. `formatRp` IDR.
- **`SANCTUM_STATEFUL_DOMAINS`** host list. `APP_URL`. `URL::forceScheme`. `npm run build`. 

### Section K — Tests
- `tests/TestCase.php`: added `RefreshDatabase`
- Feature + unit tests; project uses **Pest** runner (PHPUnit-style classes + `test_*`, `artisan make:test`)
- `notifications` table migration (for notification layer)
- phpunit.xml: emptied credential env vars for deterministic tests
- **143 tests, 662 assertions, all passing.** Phase tests use `Http::fake()` + `Http::preventStrayRequests` + `Notification::fake` (no real APIs): AuthTest, AdminOrdersTest, OrderStatusAuthorizationTest, OrderPolicyTest, CheckoutSecurityTest, PaymentControllerTest, ShipmentControllerTest, UserFlowTest, AdminRouteTest, CartTest, CheckoutTest, AdminProductTest, AdminProductImagesAndCategoriesTest, AdminOrdersTest additions, AdminUserRolesPermissionsTest, AdminSettingsInspectionsRemovalTest.
- Added regression tests: real cart image/category; reusable checkout address + reuse; checkout `customer_note`; subtotal + zero shipping/discount; search + active/in-stock + `primary_image`; first available image when `primary_image` empty; `customer_note` single label; search recommendations removed; About + navbar link + centered content; `customer_note`; Admin product create/update/delete/toggle + validation + admin auth; accurate product list + filters + pagination + create/edit routes.
- Browser checks (in-app, real seeded customer/admin + logged-out): shared real user; all `akun.*`; checkout; cart; homepage; explore; detail; product image; per-product `customer_note`; search; remove icon; **About**; admin product + images + category + order + shipment rendering; no console errors. **Sandbox live DOKU + Biteship webhook testing completed.** **Additional full re-run instructions + hosting preparation in `HOSTING_GUIDE.md`; sandbox only.**
- `php artisan test`, `vendor/bin/pint --dirty --format agent`, `npm run build`, rendered-Blade + inline JS syntax checks, `php artisan view:cache`, `php artisan optimize:clear`, `git diff --check`; `resources/js/app.js` synced to `public/js/app.js`. Build passes with optional `fontaine` notice.

### Final Live Webhook + End-to-End Testing + Hosting Preparation

**Status:** current verification complete for automated tests, rendered output, build, seeded admin/customer/logged-out browser checks, mocked webhook coverage, Admin Phases 1–5, **actual sandbox DOKU + Biteship webhooks, Admin + Customer E2E, `DANA`, JNE `delivered`, payment `courier_name`, `payment_method`, `order_status_histories`, cancelled-order payment protection, payment expiry + stock restoration exactly once, tracking timestamp + deduplication.** **Sandbox only; no production charges/customer data.** See `HOSTING_GUIDE.md`. No live testing is started merely by reading this section.

**Scope:** app is intended to **remain sandbox-only** for this final-assignment e-commerce project. Final sandbox verification + hosting preparation are complete; sandbox providers + test data only; **not production charges or customer data.** Final provider hosting smoke + matching public domain/webhooks remain; see `HOSTING_GUIDE.md`.

#### Conditions / checklist
- **Sandbox only:** DOKU sandbox `DOKU_BASE_URL`, e.g. `https://api-sandbox.doku.com`, `PAYMENT_SANDBOX=true`; Biteship sandbox + `TRACKING_SANDBOX=true` if shipment testing. Confirm not production `DOKU_BASE_URL`, keys, or `BITESHIP_API_KEY`. Do not read `.env` contents into reports; verify configuration privately.
- **Separate test state:** backup DB or disposable test DB; disposable `user`, `role`, `address`, `product`, `cart`, `order`, `payment`, `shipment`, `payment_webhook_events`, `shipment_tracking_events`; no real customer. `product_status=active`, known `stock`, low-value `price`, test recipient + valid shipping address + postal code. Seeded `user1@example.com` only if test DB is disposable. No real payment method; use DOKU sandbox test payment.
- **Fresh checkout:** test customer adds disposable product to cart, uses owned test address, optional `customer_note`, checkout `POST /api/v1/checkout` returns `201`. Verify `subtotal`, `shipping_cost=0`, `discount_amount=0`, `total_amount=subtotal`, no invented fees, `orders.order_status=pending_payment`, `payments.payment_status=pending`, `order_number`, `provider_order_id`, `payment.payment_url`, `order_items`, `stock` decremented. Checkout page then `POST /api/v1/orders/{order}/payments`, returns `payment.payment_url`.
- **Public webhook URL:** use cloudflared random local tunnel **or** rented public random subdomain / real domain; **cloudflared is not required if a public HTTPS `APP_URL` already exists.** Exact registered URLs must match configured URLs. No ngrok for DOKU. `APP_URL`.
  - `DOKU_NOTIFICATION_URL=https://<public-domain>/api/v1/payments/webhook/doku`
  - `DOKU_RETURN_URL`, `DOKU_CALLBACK_URL`
  - `SANCTUM_STATEFUL_DOMAINS`, `SESSION_*`, `APP_URL`, `URL::forceScheme` where relevant
  - `DOKU_CLIENT_ID`, `DOKU_SECRET_KEY`, `DOKU_BASE_URL`, `PAYMENT_CURRENCY=IDR`, `PAYMENT_EXPIRY_MINUTES`, `DOKU_CA_BUNDLE`
  - **Biteship** `POST /api/v1/tracking/webhook/{provider}`; `BITESHIP_API_KEY`, `BITESHIP_BASE_URL`, `BITESHIP_WEBHOOK_HEADER`, `BITESHIP_WEBHOOK_SECRET`, `BITESHIP_ORIGIN_*`, `BITESHIP_ORIGIN_CONTACT_PHONE`, `BITESHIP_DEFAULT_*`. `BITESHIP_WEBHOOK_HEADER` + `BITESHIP_WEBHOOK_SECRET` match provider registration.
  - Register `https://<public-domain>/api/v1/payments/webhook/doku` + `https://<public-domain>/api/v1/tracking/webhook/biteship` in provider dashboards. Send empty verification probe first; it returns `200 OK` and writes nothing.
- **Queue worker:** `php artisan queue:work`; `notifications`; `PaymentSucceededNotification`, `ShipmentDeliveredNotification` (`ShouldQueue`). Scheduled `payments:expire-pending`, `shipments:sync-tracking`, `schedule:run` only if explicitly included in test scope.
- **Scheduler checks:** no need unless explicitly testing; `php artisan payments:expire-pending`, `php artisan shipments:sync-tracking`, `php artisan schedule:run`.

#### Stage 1 — DOKU payment + webhook
1. Complete DOKU sandbox `payment_url`; **no real charge.**
2. Webhook `POST /api/v1/payments/webhook/doku`; verify raw-body DOKU non-SNAP signature (`Signature`, `Client-Id`, `Request-Id`, `Request-Timestamp`, digest + HMAC-SHA256 scheme as implemented in `VerifyPaymentSignature`, `DokuSignature`), invoice `order.order_number` + `order.invoice_number`, event `event_id` / `transaction.original_request_id`, `service.id` / `channel.id`, `transaction.status`, `payment_status`, `status`.
3. **Success `SUCCESS`, `PAID`, `SETTLEMENT`:** `payment_webhook_events` created + `markProcessed`; `payments.payment_status=paid`, `paid_at`, `provider_transaction_id`; `orders.order_status=paid`; `PaymentSucceeded`; `PaymentSucceededNotification`; `order_status_histories` `pending_payment→paid` + no duplicate redelivery; verify separate-event `paid_at` no-overwrite separately. **Failed `FAILED`, `DENY`, `CANCEL`, `EXPIRED`, `REFUNDED`:** payment `failed` / `expired` / `refunded` / `cancelled` as applicable. Empty probe / missing `order.invoice_number` / event-ID fallback `sha1(rawBody)` when no Request-Id / `transaction.original_request_id` / `event_id` / `id` / duplicate event behavior checked. Duplicate `provider_event_id` returns `duplicate=true`, no second event.
4. Confirm rendered output + admin payment fields + no unrelated order mutation. **Cancellation restores stock only `pending_payment` / `paid` / `processing` → `cancelled`, + payment `EXPIRED` on `pending_payment`, exactly once; `shipped` / `delivered` / `completed` / `refunded` / already `cancelled`, payment cancelled/failed/refunded, + shipment cancel don’t restore; no double restock.** Clean test order / disposable test DB / restore only test-created `products.stock`.

#### Stage 2 — Biteship shipment + tracking + webhook
1. Requires `orders.order_status=paid` or `processing`. Create shipment `POST /api/v1/orders/{order}/shipment`, `courier_company`, `courier_type`, optional `delivery_type`, `delivery_date`, `delivery_time`, `courier_insurance`, `order_note`, `order_id`; `order_id` body ignored; route order authoritative + ownership + admin/customer checks + `paid`/`processing` guard + atomic transaction. **Biteship `courier_company` + `courier_type` must be provider-supported; `electronics` is not a Biteship item-category issue here but invalid courier values can still fail; Biteship item category currently `others`, not `electronics`.**
2. Verify `shipments`, `provider_shipment_id`, `provider_tracking_id`, `tracking_number`, `courier_code`, `courier_name`, `tracking_provider`, `shipment_status`, `shipped_at`, `orders.order_status=shipped`. Biteship failure → `502`, rollback local shipment + order state; provider side effects cannot always be rolled back. Check rendered output + admin shipment.
3. `POST /api/v1/shipments/{id}/track`, or Biteship webhook `POST /api/v1/tracking/webhook/biteship`, to test sync. Verify `X-Biteship-Delivery-Id`, `external_event_id`, `event_id`, event status/description/location/timestamps. **`syncTracking`:** provider `status`, `note`, `updated_at`, optional `event_id` / `id`; `event_code`,`event_status`, `description`, `location`, `happened_at`; `description`←`note`; `location=null`; `happened_at`←`updated_at`. **Webhook:** `description`, `location`, `happened_at`, `updated_at`, `event_code`, `event_status`, `status`; `happened_at` uses `payload.happened_at ?? payload.updated_at`. Both `happened_at` + `updated_at` convert UTC; duplicate delivery id / event id returns `duplicate`. Webhook `Shipment not found` → `404`.
4. **Delivered:** `shipments.shipment_status=delivered`, `delivered_at`, `last_synced_at`, `shipment_tracking_events`, `orders.order_status=delivered`, `ShipmentDelivered`, `ShipmentDeliveredNotification`. `handleWebhook` + `syncTracking` set `delivered_at`, `last_synced_at`, status + event + call `notifyDelivered`; `X-Biteship-Delivery-Id`, `external_event_id`, `event_id`, repeated sync + replay + event timestamp checks; **`Shipment::markDelivered()` model helper exists but delivered flow doesn’t call it**; idempotency. **No order `completed` automatic transition.** Shipment cancel `POST /api/v1/shipments/{id}/cancel` local-only + no Biteship cancel + no order revert + no tracking event + no restock. `Payment` cancel/refund local-only. **Order cancellation before shipping + payment `EXPIRED` restock scope applies, not shipped cancellation; no double restock.**
5. **`OrderStatusService` has no transition matrix**; use clean `paid` / `processing` order, avoid invalid transitions; order `shipped` + `delivered` depend on shipment + tracking as implemented. Confirm rendered output. Clean test order.

#### Logs + report
- `storage/logs/laravel.log`, `storage/logs/browser.log`, provider dashboards, queue output. Sanitize secrets, `Bearer` tokens, `Authorization`, API keys, signatures, `.env`, payment tokens. Record `order_id`, `order_number`, `payment_id`, `shipment_id`, `event_id`, statuses, response `message`/`errors`, `payment_url`, `tracking_number`, but not secrets. No `.env` reading.

### Future Docker + public hosting session
- **Docker container**; `APP_URL` + `DOKU_NOTIFICATION_URL`, `DOKU_RETURN_URL`, `DOKU_CALLBACK_URL`, `SANCTUM_STATEFUL_DOMAINS`, `SESSION_*`, `APP_KEY`, DB config; `APP_URL=https://<public-domain>`; `URL::forceScheme`; trust proxies.
- **Public random subdomain address rented for one month** / real domain; not ngrok for DOKU; cloudflared only if no rented public URL. Register webhooks against `https://<public-domain>/api/v1/payments/webhook/doku` + `https://<public-domain>/api/v1/tracking/webhook/biteship`. Keep hosts configurable; **no hardcoded host**.
- Rebuild + sync `public/js/app.js`, `public/css`, `public/build`; `php artisan optimize:clear`, `view:cache`, `migrate --force`, optional `db:seed` **only disposable DB**, `storage:link` if server-side images are ever added. **Do not `migrate:fresh`, `migrate:reset`, `db:wipe`, reset, or `db:seed` shared/friend test data.** Currently **product images are external URLs only; no image upload/storage.** See `HOSTING_GUIDE.md`.
- Re-run `php artisan test`, Pint, `npm run build`, rendered checks + smoke + **this full live webhook E2E only after explicit approval**. Sandbox remains unless user explicitly changes production + legal/payment/order handling; **not production-ready for real charges based solely on this project test.**

### Integration Plan — Phases 0–8
- **Phase 0:** Config & env alignment (DOKU + Biteship keys in .env.example + config/services.php)
- **Phase 1:** DOKU create transaction (PaymentGatewayService rewritten, DokuSignature helper, checkStatus)
- **Phase 2:** DOKU webhook (VerifyPaymentSignature rewritten to DOKU scheme, controller handles DOKU payload + empty probe)
- **Phase 3:** Biteship create shipment (TrackingService rewritten, migrations for provider_tracking_id + product dimensions, CreateShipmentRequest, status mapping)
- **Phase 4:** Biteship sync + webhook (syncTracking rewritten, VerifyTrackingSignature for Biteship, handleWebhook, commands)
- **Phase 5:** Webhook registration & IP allowlist (verified public routes, 200 probes, index migration)
- **Phase 6:** Data model migrations (provider_tracking_id, product dimensions, provider_order_id index)
- **Phase 7:** Tests & sandbox validation (mocked HTTP unit tests, DOKU/Biteship-shaped payloads, `Http::fake()`, **143 tests / 662 assertions passing**; **full sandbox live webhook + E2E testing completed; `HOSTING_GUIDE.md`; sandbox only; not production ready**)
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
| `app/Services/PaymentGatewayService.php` | DOKU Checkout client: createTransaction, verifyCallback, checkStatus, cancel, refund; integer-IDR `(int)round`, `currency=IDR`; sandbox no-creds pending fallback; `ExternalServiceException`; cancel/refund local-only |
| `app/Services/TrackingService.php` | Biteship client: createLabel, syncTracking, handleWebhook, verifyWebhook; shipment status map; **order→`shipped` on label, order→`delivered` + `ShipmentDelivered` on delivered** (`notifyDelivered`, idempotent); `syncTracking` per-event `external_event_id`; `UNIQUE(shipment_id,external_event_id)`; `catch \Throwable` swallows |
| `app/Services/DokuSignature.php` | DOKU non-SNAP signature: digest, sign, verify, isFresh |
| `app/Services/CheckoutService.php` | Checkout (DB transaction): address ownership, `lockForUpdate` stock check + no oversell, active-product check, server-side integer-IDR totals (`subtotal` from DB `price×qty`, `shipping_cost=0` sandbox, `discount=0`, no client pricing), `OrderItem` snapshots, convert cart, `pending_payment` + payment creation; `ExternalServiceException`→502 + rollback |
| `app/Services/CartService.php` | Cart CRUD: getOrCreateCart, addItem, updateItem, removeItem, clear |
| `app/Services/OrderStatusService.php` | Status transition + **single** history record (via `OrderStatusChanged`→`RecordOrderStatusHistory`, carrying `actor`+`note`) + event dispatch; **no transition matrix**; **cancelled-order `paid` reopening blocked**; repeated `cancelled` safe; **exactly-once checkout stock restoration `pending_payment` / `paid` / `processing` → `cancelled`, atomic + concurrent-safe; payment expiry reuses** |

### Middleware
| File | Role |
|---|---|
| `EnsureAdmin.php` | 403 unless `user.role_id === 1` (admin; `User::isAdmin()`, NOT `role_name`) |
| `VerifyPaymentSignature.php` | DOKU non-SNAP signature verification (HMAC-SHA256 over 5 components) |
| `VerifyTrackingSignature.php` | Biteship static header secret comparison |

### Frontend Assets
| File | Role |
|---|---|
| `resources/views/layouts/app.blade.php` | Public layout: navbar, subnav yield, content yield; loads `js/app.js` |
| `resources/views/layouts/admin.blade.php` | Admin layout: sidebar menu, topbar, content yield, scripts stack; loads `js/app.js` |
| `resources/views/components/product-card.blade.php` | Reusable product card (badge, cart, price, status) |
| `resources/views/home.blade.php` | Homepage: hero, featured products (API) + images + placeholders, contacts |
| `resources/views/explore.blade.php` | Product listing: categories + products + images + placeholders (API) with filter/sort/search |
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
- `POST /api/v1/auth/register` — user registration (public); always creates **customer `role_id=2`** (`role_id` input ignored; no admin escalation); password hashed; returns Sanctum token; admin only via `PATCH /api/v1/admin/users/{user}/role`
- `POST /api/v1/auth/login` — user login, returns Sanctum token (public)
- `POST /api/v1/auth/logout` — revoke current token (auth:sanctum)
- `GET /api/v1/auth/me` — current user profile (auth:sanctum)
- `GET/PATCH /api/v1/me` — current user profile (auth:sanctum)
- Addresses: `GET/POST /api/v1/addresses`, `GET/PATCH/DELETE /api/v1/addresses/{address}`, `POST /api/v1/addresses/{address}/default`
- Products: `POST/PATCH/DELETE /api/v1/products`, `PATCH /api/v1/products/{product}/toggle-status`
- Product images: `GET/POST /api/v1/products/{product}/images`, `PATCH/DELETE /api/v1/product-images/{image}`
- Categories: `POST/PATCH/DELETE /api/v1/categories`
- Cart: `GET /api/v1/cart`, `DELETE /api/v1/cart`, `POST /api/v1/cart/items`, `PATCH /api/v1/cart/items/{cartItem}`, `DELETE /api/v1/cart/items/{cartItem}`
- Checkout: `POST /api/v1/checkout`
- Orders: `GET /api/v1/orders`, `GET /api/v1/orders/{order}`, `POST /api/v1/orders/{order}/cancel`, `PATCH /api/v1/orders/{order}/status` (**admin `role_id===1` only**; owner cancels via `POST .../cancel`), `GET /api/v1/orders/{order}/items`, `GET /api/v1/orders/{order}/status-history`
- Payments: `POST /api/v1/orders/{order}/payments` (route `{order}` authoritative + ownership; body `order_id` optional/ignored; existing pending returned; integer-IDR; **`PAYMENT_CURRENCY=IDR`**), `GET /api/v1/payments/{payment}`, `POST /api/v1/payments/{payment}/cancel`, `POST /api/v1/payments/{payment}/refund`
- Shipments: `POST /api/v1/orders/{order}/shipment` (route `{order}` authoritative + authz + `paid`/`processing` guard + atomic + order→`shipped`; body `order_id` optional/ignored; `order-state`→422; Biteship→502+rollback; `courier_company`+`courier_type`), `GET /api/v1/shipments/{shipment}`, `POST /api/v1/shipments/{shipment}/track` (authz; order→`delivered`+`ShipmentDelivered`), `POST /api/v1/shipments/{shipment}/cancel` (authz; local), `GET /api/v1/shipments/{shipment}/tracking-events`
- **Chats:** `GET/POST /api/v1/conversations`, `GET /api/v1/conversations/{id}`, `POST /api/v1/conversations/{id}/close`, `GET/POST /api/v1/conversations/{id}/messages`, `PATCH /api/v1/chat-messages/{id}/read` — **NOT to be implemented** (see Notes, item 13); merchant contact is exposed via a contact popup / prompt of the merchant phone/WhatsApp number instead.

### Admin (admin middleware; admin = `role_id===1`; `/admin` web `middleware(['web','admin'])`, `GET /admin` `role_id===1`, `POST /api/v1/auth/login` starts web session + `SANCTUM_STATEFUL_DOMAINS`)
- `GET /api/v1/admin/orders` (all users' orders; `OrderController@adminIndex`; paginated `per_page`; `order_status`, `payment_status`, `shipment_status`, `search`; `items/payment/shipments/customer.role`; `{"data":[...]}`; `OG.api.adminOrders`; admin orders view); `GET /api/v1/admin/orders/stats`; order detail `GET /api/v1/orders/{order}`
- `GET /api/v1/admin/users`, `GET /api/v1/admin/users/{user}`, `PATCH /api/v1/admin/users/{user}/status`, `PATCH /api/v1/admin/users/{user}/role`
- `GET/POST/GET/PUT/DELETE /api/v1/roles`

### Webhooks (public, throttled, signature-verified)
- `POST /api/v1/payments/webhook/{provider}` (DOKU)
- `POST /api/v1/tracking/webhook/{provider}` (Biteship)

### Web (browser)
- `GET /` → `home`
- `GET /login`, `GET /register`, `GET /explore`, `GET /checkout`
- `GET /detail` → redirect `/explore`; `GET /detail/{product}` → `detail`
- `GET /admin` → `role_id===1`; `GET /admin`→403 otherwise
- `GET /admin` → `admin.dashboard`; `/admin/produk`, `/admin/produk/tambah`, `/admin/produk/{product}/edit`, `/admin/kategori`, `/admin/users`, `/admin/pesanan`, `/admin/pesanan/{order}`; **removed `/admin/cek-tes`, `/admin/pengaturan`, `/admin/settings`, `/admin/inspections`**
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
- **Product weight/dimensions:** Added to schema but seeders/factories don't populate them (defaults used → Biteship defaults 200g/10cm).
- **Admin Phase 5 removals:** removed `admin/settings`, `admin/inspections`, `admin.settings`, `admin.inspections`, `/admin/pengaturan`, `/admin/cek-tes`. **Admin product create/edit/delete/toggle + corrected list + filters + pagination + Admin Phase 2 external image/category + Admin Phase 4 users/roles** implemented. No placeholder shop settings or inspection checklist.
- **Admin orders listing — IMPLEMENTED:** `GET /api/v1/admin/orders` (`admin`, paginated, `per_page`, all users, `items/payment/shipments/customer.role`, `{"data":[...]}`); admin orders view uses `OG.api.adminOrders`. (`OrderController::index` remains own-orders.)
- **Admin product form:** `/api/v1/products`, `PATCH /api/v1/products/{product}`, `DELETE`, `PATCH .../toggle-status` (admin) wired to `admin.products.create` + `admin.products.edit`; `category_id`, `sku`, `product_name`, `brand`, `model`, `product_description`, `condition_grade`, `condition_notes`, `price`, `stock`, `product_status`; no `old_price`, warranty, or inspection. **Admin Phase 2** adds external `image_url`, `is_primary`, `sort_order`, edit/delete/set-primary + category.
- **Policy wiring incomplete:** `AuthorizesRequests` enabled; order policies called; `ProductController`/`AddressController` don't all `$this->authorize(...)` (rely on `admin` middleware + `authorizeOwner`). **User admin list/show/update `viewAny`, `view`, `update` policy checks added** for Admin Phase 4. `OrderPolicy::viewAny` returns `true`.
- **`GET /api/v1/me` doesn't `load('role')`:** `role` omitted (`whenLoaded`); `GET /api/v1/auth/me` loads it; `role_id` always present; `User::isAdmin()` uses `role_id`.
- **`UserController::updateRole`/`updateStatus`:** **Admin Phase 4 hardening added:** `admin` middleware + `$this->authorize('update',$user)`; real `UpdateUserRoleRequest` + `UpdateUserStatusRequest`; `role_id`; `account_status=active/pending_verification/blocked`; **last admin cannot be disabled/demoted; self-disable/self-demotion rejected; `role_id=1` only assignable by admin; non-admin `role_id=1` escalation rejected; `PATCH /me` cannot alter `role_id`**. **Role CRUD remains optional/unimplemented;** admin-only `GET /roles`, `POST`, `PATCH`, `DELETE` backend routes exist but aren't wired in Admin Phase 4; no shop-setting mixing.
- **No `MustVerifyEmail`; no password-change / email-re-verification endpoint.** `account_status` separate; `STATUS_PENDING_VERIFICATION` exists; register sets `active`.
- **`OrderStatusService::transition` no transition matrix:** any status from any status except `cancelled→paid` + repeated `cancelled→cancelled`; `cancelled→paid` blocked; repeated `cancelled→cancelled` no-op. `paid→paid`, `shipped→cancelled`, `cancelled→refunded`, + other invalid transitions remain possible; only cancellation-before-shipping + payment-expiry restock scope is enforced.
- **Cancellation + stock restoration scope:** checkout decrements `products.stock`. `OrderController::cancel`, Admin `PATCH .../status`→`cancelled`, + payment `EXPIRED` cancellation restore checkout-decremented `order_items.quantity` **once**. Restore only `pending_payment`, `paid`, `processing`→`cancelled`, + `EXPIRED` `pending_payment`; no restock `shipped`, `delivered`, `completed`, `refunded`, already `cancelled`, payment `FAILED`, `CANCEL`, `CANCELLED`, `REFUNDED`, shipment cancel, or repeated events. Atomic DB transaction + `lockForUpdate` + recheck `cancelled` prevents double restock. Missing `product_id`, invalid quantity, removed product, + not-checkout-decremented orders can’t restore. **No provider cancel/refund + shipped cancellation restock.**
- **Payment `paid_at` separate-event no-overwrite:** verified `DANA` + repeated delivery of **same `provider_event_id`** is safe, but `Payment::markPaid` always sets `paid_at=now()`; a **different** success event ID for already-paid payment can reset `paid_at` + re-dispatch `PaymentSucceeded`. Scope not implemented.
- **Payment cancel/refund local-only:** `PaymentController::cancel`/`refund` + `PaymentGatewayService::cancel`/`refund` set status; **no real DOKU cancel/refund API**; `refund(?float $amount)`; `Payment::amount` `decimal:2`; `PAYMENT_CURRENCY=IDR` (integer IDR sent to DOKU but order/payment stored `decimal:2`/`.00`). **Cancelled-order payment protection + `EXPIRED` restock don’t reverse provider payment.**
- **Checkout totals:** `shipping_cost=0`, `discount_amount=0`, `total_amount=subtotal`; **no invented fees**; address must be owned; no tax. Checkout web UI sends `address_id` + `customer_note`. Backend `CheckoutRequest`/`CheckoutService` can accept optional `recipient_*`, `shipping_*`, `shipping_cost`, `discount_amount`, but checkout-page extras aren't sent; **`shipping_cost` / `discount_amount` are not trusted / not used server-side**; optional snapshot fields fall back to owned address.
- **Shipment cancel local-only:** `ShipmentController::cancel` sets `cancelled`; **no Biteship cancel API call**; no order revert; no tracking event. `order.price` webhook skipped. **No `ShipmentPolicy`.** `Shipment` no SoftDeletes.
- **`TrackingService::syncTracking` `catch \Throwable` swallows** errors (silent `$added`, no rethrow); scheduled `shipments:sync-tracking`/`SyncShipmentTracking`.
- **Notifications `ShouldQueue`:** `ShipmentDeliveredNotification`, `PaymentSucceededNotification` need a queue worker (`queue:work`); `notifications` table.
- **`composer audit`:** 21 pre-existing advisories / 4 packages; not bumped.
- **Laravel Boost** added `require-dev`; `_boost/browser-logs` route + `boost.json`; dev-only, no prod runtime.
- **`GET /checkout` page is public** (JS `token`→`/login`); only `POST /api/v1/checkout` needs auth. **`/admin` server-side `role_id===1`.**
- **`/admin` token-SPA note:** server-side `/admin` relies on **web session**, not `localStorage` Bearer; **`POST /api/v1/auth/login` starts `web` session**; **`SANCTUM_STATEFUL_DOMAINS`** must include app host; `SESSION_*`, `APP_URL`; `sanctum/csrf-cookie`. (Not `auth:sanctum` on `/admin`.)
- **`GET /api/v1/me` no `load('role')`** (still open); `GET /api/v1/auth/me` loads. 
- **`OG.onAuthExpired` default `/login?returnTo=<current-page>`.** `safeReturnTo`.
- **`ConvertEmptyStringsToNull` + `CheckoutRequest nullable`.** 
- **Checkout insufficient-stock / inactive-product.** **Mixed cart `201` partial checkout:** valid items checkout; insufficient + inactive + invalid items stay in active cart + are omitted + `warnings`; totals only valid. `OrderController@store` uses `CartService::getOrCreateCart`, not old `converted` carts; emptied `A` no longer poisons later `B`, `C`, + others in same account. **`422`** when no valid products or insufficient-stock checkout has no checkout-able items; `responseMessage` extracts server `errors` + `message`; checkout + drawer + add-to-cart show error; inline checkout error + toast. **Raw `console.error` logging remains**; no repo-wide error-presentation redesign. `POST /api/v1/cart/items` `422`.
- **`OrderStatusService` no transition matrix**; order `shipped`/`delivered` require `paid`/`processing` shipment etc.; **can't proceed past checkout to `paid`/`tracking` in UI without live DOKU webhook + public webhook URL (cloudflared OR rented public subdomain / real domain)**. **Sandbox live webhook + E2E testing completed; see `HOSTING_GUIDE.md`; `Http::fake` + rendered + actual sandbox verification; not production ready.**
- **Chat feature:** Not implemented (replaced by contact popup per project requirements).

### Known issues
- **DOKU blocks ngrok domains** — use Localhost.run or a real domain for webhook testing.
- **Biteship item category** — only accepts specific values (fashion, others, etc.); `electronics` is rejected. Currently defaults to `others`.
- **CA bundle path** — defaults to Laragon path `C:\laragon\etc\ssl\cacert.pem`. On hosting, set `DOKU_CA_BUNDLE`/`BITESHIP_CA_BUNDLE` or leave empty for system default.
- **Sandbox webhook delivery tested end-to-end** — public cloudflared URL + provider registration + empty verification + live DOKU `DANA` `SUCCESS`, Biteship `delivered`, duplicate + rendered checks. **Final provider domain + production webhook registration still required; production charges not tested.** See `HOSTING_GUIDE.md`.
- **`config/services.php` legacy aliases** — `payment_gateway.url/key/secret/webhook_secret` and `tracking.url/key/secret` are kept for backward compat. Can be removed in a future cleanup.
- **`payments.provider_order_id` index** — added in Phase 5 migration (already applied).
- **`EnsureAdmin` admin = `role_id===1`** (`roles` only seeds `admin`=1/`customer`=2; `role_name` not used for authz). Chat controllers still check `role_name==='admin'` (not to be built out).

### Testing notes
- Tests use SQLite in-memory (`phpunit.xml`). MySQL-specific features (MODIFY COLUMN, CHECK constraints, functional indexes) are guarded by driver checks.
- `phpunit.xml` empties all credential env vars so tests never hit real APIs.
- Unit tests (PaymentGatewayServiceTest, TrackingServiceTest) explicitly set credentials + use `Http::fake()`.
- **143 tests, 662 assertions, all passing.**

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
7. **Test data (local development)** — `https://oldigoldi.test/`; admin `admin1@example.com` / `password` (`role_id=1`); customer `user1@example.com` / `password` (`role_id=2`). No test product/address ID is assumed.
8. **Biteship origin** — uses personal address for sandbox. Change to real warehouse for production.
9. **Biteship item category** — defaults to 'others' (not 'electronics' — Biteship rejects it).
10. **DOKU amounts** — integers (no decimals); service converts automatically.
11. **Env values with spaces** - must be quoted in double quotes.
12. **Env values with backslashes** (Windows paths) - use forward slashes (`C:/laragon/...`) or the dotenv parser will fail with "unexpected escape sequence".
13. **Chatting with the merchant will NOT be implemented** — it is replaced with a contact pop-up / prompt display of the merchant phone/WhatsApp number. The chat API routes/controllers exist but should not be built out; expose the merchant WhatsApp number (e.g. `+62 812 3456 7890`, as used on the detail page and settings "Kontak toko") via a contact popup/prompt instead of a real-time chat.
14. **Local development tunneling** — during local development, use cloudflared tunneling (random domain) so that DOKU/Biteship payment & tracking webhooks can reach the local app, **or** a rented public random subdomain / real public HTTPS `APP_URL`; cloudflared isn't required if a public URL already exists. Public host/domain supplied explicitly when needed; keep `APP_URL`, `DOKU_NOTIFICATION_URL`, `DOKU_RETURN_URL`, `DOKU_CALLBACK_URL`, `SANCTUM_STATEFUL_DOMAINS`, `BITESHIP_*`, and `APP_KEY` configurable; **do not hardcode host**.
15. **Production hosting** — when development is finished, the project will be hosted using a **Docker container** on **public random subdomain address rented for one month** / real public domain. Set `APP_URL`, webhook URLs, `SANCTUM_STATEFUL_DOMAINS`, `SESSION_*`, `APP_KEY`, provider `DOKU_*` + `BITESHIP_*`, DB, `URL::forceScheme`, trust proxies. **App intended to remain sandbox-only** for college final assignment unless production use is explicitly approved. **Sandbox full live webhook + Admin + Customer E2E + hosting checklist completed;** final provider smoke + matching public domain/webhooks + provider scheduler/queue setup remain; see `HOSTING_GUIDE.md`.
16. **ngrok is blocked by DOKU** — use cloudflared, Localhost.run, or a real domain. Biteship has no domain restriction.
17. **Frontend API client** — `window.OG.api` in `resources/js/app.js` / `public/js/app.js` provides fetch-based methods for all `/api/v1` endpoints. Stores Sanctum token in `localStorage` under `oldigoldi_token`. Auto-attaches XSRF-TOKEN cookie for mutations. On 401, calls `window.OG.onAuthExpired()` if defined.
18. **Auth flow** — Login (`POST /api/v1/auth/login`) returns a Sanctum token stored in localStorage. All authenticated API calls send `Authorization: Bearer <token>`. Logout (`POST /api/v1/auth/logout`) revokes the token.
19. **Detail page route** — `/detail/{product_id}` passes the product ID to the Blade view, which JS uses to call `/api/v1/products/{id}`.
20. **Checkout auth** — Checkout requires authentication. If no token exists, user is redirected to `/login`.
21. **Admin views** — Require admin role `role_id===1` (`User::isAdmin`, not `role_name`). Dashboard, products + category + external image + create/edit/delete/toggle + filters + pagination, order list/detail + shipment + tracking + status + cancellation + stock restoration, users/roles + protections are API-connected + rendered; **removed** settings + inspections; no other placeholder static admin page. **Admin `/admin` uses web session**, `SANCTUM_STATEFUL_DOMAINS`, session + CSRF + app host.
22. **Static CSS** — Frontend views use compiled CSS from `public/css/` (not Vite-processed per-page). The `@vite` directive is only used in `welcome.blade.php`.
23. **API response wrapper** — All collection endpoints return `{"data": [...]}`. Three controllers were fixed to wrap collections: `ProductController::index()`, `OrderController::index()`, `UserController::index()`. Single-item endpoints return `{"data": {...}}`.
24. **Script loading** — `js/app.js` is loaded without `defer` so it's available before page-level `@stack('scripts')` run. Public layout loads `app.js` before `@stack('scripts')`; admin/layout and login/register load `app.js` directly without `defer`.
25. **Register returns token** — `AuthController::register()` now creates and returns a Sanctum token (same as login), so newly registered users are immediately authenticated.
