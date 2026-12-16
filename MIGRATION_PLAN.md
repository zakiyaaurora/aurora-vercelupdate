# Rencana Migrasi: Supabase → Laravel + MySQL (cPanel)

> Status: **BERJALAN** — cabang `migrasi-laravel-mysql`.
> Tanggal dibuat: 2026-11-17 — diperbarui: 2026-11-19

## Keputusan (sudah disepakati)
- **Backend:** Laravel di `backend/` (FastAPI lama diarsipkan dulu)
- **Database:** MySQL 8 (bawaan cPanel di produksi; Docker saat dev)
- **Auth:** Laravel Sanctum (token)
- **Frontend:** React tetap — hanya lapisan data (`api.js`, `AuthContext`) diganti
- **Dev lokal:** Docker (`mysql:8` + `php:8.3` + frontend)
- **Produksi:** cPanel shared (PHP + MySQL, tanpa Docker)
- **Supabase:** dimatikan sepenuhnya (billing mahal)

## Target arsitektur
```
Browser (React di cPanel)
    │  fetch  /api/*
    ▼
Laravel API (PHP 8.x)  ──►  MySQL
    └── upload foto → public/uploads/products/
```

---

## Daftar tugas

### Fase 0 — Persiapan backend ✅
- [x] Arsipkan FastAPI lama (`server.py`, `requirements.txt`, `pytest.ini`) → `backend/_legacy_fastapi/`
- [x] Init Laravel di `backend/` (v13.11 / framework v13.43) via container `composer:2`
- [x] Install `laravel/sanctum` (v4.5) + `laravel/boost` (dev)

### Fase 1 — Docker stack baru ✅
- [x] Rewrite `docker-compose.yml`: hapus service Supabase (`auth`, `rest`, `storage`, `imgproxy`, `gateway`, `migrate`, `seed-users`) + volume pgdata/storage
- [x] Tambah `mysql:8` (3306) + service Laravel (8002) + frontend (3001, proxy `/api` → Laravel)
- [x] Buat `backend/Dockerfile` — **catatan: `php:8.4-cli`**, bukan 8.3 (symfony/* v8 butuh PHP >=8.4.1)
- [x] Env baru: `DB_*`, `APP_URL`, `REACT_APP_API_URL`
- [x] Port: frontend **3000** (dikembalikan setelah stack lama dihentikan), Laravel **8002**
      (8000 dipakai container proyek lain di mesin ini) — atur via `.env`

### Fase 2 — Skema MySQL + Seeder ✅
- [x] Migrasi 18 tabel: `users`, `profiles`, `categories`, `products`, `product_images`, `inventory_items`, `customers`, `bookings`, `booking_items`, `rentals`, `rental_items`, `invoices`, `payments`, `stock_movements`, `audit_logs`, `settings`, `customer_requests`, `counters` (+ `personal_access_tokens` Sanctum)
- [x] Adaptasi PG→MySQL: `uuid`→`CHAR(36)` (model `HasUuids`), `timestamptz`→`TIMESTAMP`, `jsonb`→`JSON`, `numeric`→`DECIMAL`, sekuens → tabel `counters` (`app/Support/NumberFormatter.php`, FOR UPDATE)
- [x] Seeder idempoten: 6 kategori, 5 produk, 12 unit, 3 pelanggan + 4 user (OWNER/ADMIN/KASIR/STAFF, password `aurora123`) + `settings.store`

### Fase 3 — Auth + Role ✅
- [x] `POST /api/auth/login`, `GET /api/auth/me`, `POST /api/auth/logout` (Sanctum, token Bearer)
- [x] `POST /api/users` buat user baru (OWNER only) — ganti `signUp` Supabase (+ `GET/PUT/DELETE /api/users`)
- [x] Middleware `auth:sanctum` + `role:` / `permission:` — matrix pindah ke `backend/config/aurora.php` (nav + permissions)
- [x] Role WAJIB ditegakkan di Laravel: 403 `not_authorized`, 401 `not_authenticated`, login gagal `invalid_credentials`

### Fase 4a — CRUD + embed (pengganti PostgREST `from()`) ✅
- [x] Endpoint dengan **shape JSON identik** embed PostgREST (`customer:{…}`, `items:[{product:…}]`) agar halaman tidak berubah:
  - [x] categories, products, inventory (+ `by-product`), customers (+ history)
  - [x] bookings (list + detail + items + shipping/status), rentals (list + detail), invoices (list + detail + booking + payments + by-booking)
  - [x] payments, stock-movements, audit-logs, settings, profiles/users
  - [x] reports: payments/bookings/rentals?start=&end=
  - [x] `GET /api/customers/{id}/history` (4 tabel)
- [x] Catatan: cast tanggal memakai `date:Y-m-d` agar identik `YYYY-MM-DD` milik PostgREST

### Fase 4b — 14 service bisnis (transaksional) ✅
Port logika plpgsql + **string error persis** (diverifikasi lewat HTTP):
- [x] `check_availability` → `POST /api/availability/check` (publik)
- [x] `catalog_availability` → `POST /api/availability/catalog` (publik)
- [x] `product_schedule_public` (masking role anon/KASIR/OWNER) → `POST /api/availability/schedule` (publik)
- [x] `public_catalog` (anon) → `GET /api/public/catalog`
- [x] `create_booking` → `POST /api/bookings` (unit per qty, invoice otomatis, `not_available:<uuid>:<n>`)
- [x] `update_booking` → `PUT /api/bookings/{id}` (`booking_locked:`, `paid_exceeds_new_total`)
- [x] `cancel_booking` → `POST /api/bookings/{id}/cancel` (`booking_already_cancelled`, `booking_cannot_be_cancelled:`)
- [x] `checkout_rental` → `POST /api/bookings/{id}/checkout` (unit → RENTED, stock movement)
- [x] `return_rental` → `POST /api/rentals/{id}/return` (late/damage/lost fee + stok + invoice)
- [x] `add_payment` → `POST /api/payments` (recompute paid/remaining/status)
- [x] `dashboard_stats` → `GET /api/dashboard/stats` (+ `cleaning_units` yang dibaca UI)
- [x] `submit_customer_request` (anon) → `POST /api/customer-requests`
- [x] `admin_list_customer_requests` → `GET /api/customer-requests` (embed `product_name`/`product_photo`)
- [x] `admin_process_customer_request` (OWNER/ADMIN) → `POST /api/customer-requests/{id}/process`
- [x] Zona waktu: `APP_TIMEZONE=Asia/Jakarta` + MySQL `+07:00` (tanggal lokal UI)

### Fase 5 — Frontend ✅
- [x] **5a** Upload foto: `POST /api/products/photo` → `public/uploads/products/<uuid>.<ext>`; `Katalog.jsx` tidak lagi memakai `supabase.storage`
- [x] **5b** `lib/apiClient.js` baru (fetch + Bearer token, base `/api`, baca `message` dari JSON error)
- [x] **5b** Tulis ulang isi `lib/api.js` — **56 export nama sama** (+ `uploadProductPhoto`) → HTTP
- [x] **5b** `AuthContext.jsx` → login/me/logout Laravel (shape `session/user/profile/role` dipertahankan)
- [x] **5b** Gate `isSupabaseConfigured` / `SetupRequired` dihapus dari `App.js`
- [x] **5b** `Login.jsx` mapping error auth Laravel (`invalid_credentials`, `not_authorized`)
- [x] `supabaseClient.js` + `@supabase/supabase-js` dihapus (build hijau)

### Fase 6 — Uji end-to-end lokal ✅ (level API + build)
- [x] `docker compose up` → migrate + seed jalan (idempoten)
- [x] Login 4 role → `GET /auth/me` + dashboard stats
- [x] Alur: katalog → booking → POS checkout → rental → return → bayar → invoice → laporan
- [x] Customer request publik `/sewa` → approve (buat pelanggan) & reject (alasan)
- [x] Upload foto produk (tersaji via proxy `/uploads/`)
- [x] Sweep seluruh endpoint baca (tanpa 500) + `php artisan test` 2/2 hijau
- [ ] Uji klik-manual di browser (butuh QA manusia): login → tiap menu sesuai role

### Fase 7 — Deploy cPanel ✅
- [x] Tulis `DEPLOYMENT_CPANEL.md`:
  - struktur `public_html/` (React build + `api/` Laravel)
  - `.htaccess` SPA rewrite + `api/index.php` path
  - buat MySQL + user di cPanel
  - `.env` production (`DB_HOST=localhost`, `APP_URL=…/api`, `APP_DEBUG=false`)
  - `php artisan migrate --seed` (Terminal cPanel)
  - build frontend: `REACT_APP_API_URL=/api`
  - **catatan wajib: PHP ≥ 8.4.1** (symfony v8)

### Fase 8 — Bersih-bersih (sebagian) ✅ / (sisanya menunggu stack legacy dipensiunkan)
- [x] Hapus `scripts/seed_users.mjs`, `docker/.env`, `docker/scripts/`, `docker/nginx/frontend.conf`
- [x] Hapus `frontend/src/lib/supabaseClient.js`, `pages/SetupRequired.jsx`, dependensi `@supabase/supabase-js`
- [x] Update `README.md` + `DEPLOYMENT.md` (arahkan ke Laravel/cPanel)
- [x] **Tertunda → diputuskan: arsip, jangan dihapus.** Container stack Supabase lama
      (`db`, `auth`, `rest`, `storage`, `imgproxy`, `gateway`, `seed-users`,
      `frontend-legacy`) sudah **dihentikan** (volume & container tetap ada, bisa
      `docker start` lagi). File `docker/nginx/gateway.conf`, `docker/postgres/`,
      `docker/legacy-frontend/`, `supabase/` disimpan sebagai arsip.
- [x] Port frontend dikembalikan ke **3000** (Laravel tetap 8002 — 8000 dipakai proyek lain)

---

## Referensi cepat

### Kredensial demo (seed)
Password semua akun: `aurora123`
- OWNER: `zakiyazkr8@gmail.com`
- ADMIN: `admin@aurora.com`
- KASIR: `kasir@aurora.com`
- STAFF: `staff@aurora.com`

### Sumber logika yang harus diport
- Skema + RPC PG: `supabase/migrations/001–004`
- Seed bisnis: `supabase/seed.sql`
- Peta lengkap 63 fungsi API: lihat laporan eksplorasi (api.js) / `frontend/src/lib/api.js`
- Matrix role client: `frontend/src/lib/constants.js` (`NAV_ITEMS`)

### Error string yang di-match UI (wajib identik)
`not_available:`, `booking_locked:`, `paid_exceeds_new_total`, `booking_not_found`,
`booking_already_cancelled`, `booking_cannot_be_cancelled:`, `unauthorized`,
`not_authenticated`, `not_authorized`, `invoice_required`, `invalid_amount`,
`invoice_not_found`, `request_not_found`, `request_already_processed`, `invalid_action`
