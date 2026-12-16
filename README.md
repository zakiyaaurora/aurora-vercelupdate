# AURORA SEWA KEBAYA

Aplikasi manajemen & POS rental kebaya profesional.

**Arsitektur (baru):** React (Create React App) → **Laravel API (PHP 8.4+)** → **MySQL 8**.
Auth memakai **Laravel Sanctum** (token Bearer). Deploy produksi ke **cPanel shared hosting**
(lihat `DEPLOYMENT_CPANEL.md`). Supabase sudah dipensiunkan (billing).

```
Browser (React)
    │  fetch  /api/*
    ▼
Laravel API (PHP 8.x)  ──►  MySQL
    └── upload foto → public/uploads/products/
```

## Fitur
- Dashboard KPI real-time + grafik pendapatan (termasuk unit sedang dicuci)
- Katalog produk + upload foto (tersimpan di `public/uploads/products/`) + cek ketersediaan per tanggal
- Availability engine anti double-booking (per unit, booking + rental)
- Pelanggan + ukuran badan + riwayat transaksi
- Booking → Checkout Rental → Return (denda telat/rusak/hilang) — transaksional
- POS/Kasir: customer → produk → tanggal → cart → pembayaran → invoice
- Stok/inventaris per unit + stock movements
- Pembayaran parsial (DP/pelunasan) + invoice
- Laporan pembayaran/booking/rental per rentang tanggal
- Manajemen pengguna (OWNER/ADMIN/KASIR/STAFF) + otorisasi role di server + audit log
- Pengajuan publik `/sewa` (customer request) → approve/reject oleh admin

## Struktur
```
backend/                 # Laravel 13 (API)
  app/Http/Controllers/Api/   # endpoint REST (shape JSON identik PostgREST lama)
  app/Services/               # logika bisnis (port dari RPC plpgsql)
  app/Models/                 # 18 model, PK uuid CHAR(36)
  database/migrations|seeders # skema MySQL + seeder idempoten
  config/aurora.php           # matrix role (dipindah dari NAV_ITEMS frontend)
  _legacy_fastapi/            # arsip backend FastAPI lama
frontend/                # React (CRA + craco)
  src/lib/apiClient.js        # fetch + Bearer token, base /api
  src/lib/api.js              # 56 export, nama sama dengan versi Supabase
  src/context/AuthContext.jsx  # login/me/logout Laravel
docker-compose.yml       # mysql:8 + laravel + frontend (dev lokal)
supabase/                # arsip SQL lama (disimpan sebagai referensi)
docker/legacy-frontend/  # arsip build UI Supabase lama (container sudah dihentikan)
```

## Menjalankan (dev lokal)

Prasyarat: Docker + Docker Compose.

```sh
docker compose up -d
```

Yang terjadi otomatis: build image, `php artisan migrate --seed`, lalu service naik.

| Service | URL                    | Keterangan                     |
|---------|------------------------|--------------------------------|
| Frontend| http://localhost:3000  | React + proxy `/api` → Laravel |
| API     | http://localhost:8002  | `php artisan serve`            |
| MySQL   | localhost:3306         | db `aurora`, user `aurora`     |

> Port frontend/API bisa berbeda bila 3000/8000 dipakai proyek lain — atur di `.env`
> (`FRONTEND_PORT`, `LARAVEL_PORT`).
>
> Stack Supabase lama sudah **dihentikan** (Fase 8). Container & volume lama masih ada
> dalam keadaan stop, dan file pendukungnya (`supabase/`, `docker/nginx/gateway.conf`,
> `docker/postgres/`, `docker/legacy-frontend/`) disimpan sebagai arsip — nyalakan lagi
> dengan `docker start aurora-db-1 aurora-auth-1 aurora-rest-1 aurora-storage-1
> aurora-imgproxy-1 aurora-gateway-1 aurora-frontend-legacy` bila diperlukan.

Perintah berguna:

```sh
docker compose run --rm --no-deps laravel php artisan migrate:fresh --seed --force
docker compose run --rm --no-deps laravel php artisan test --compact
docker compose run --rm --no-deps laravel vendor/bin/pint app routes --format agent
docker compose logs -f laravel
```

## Kredensial demo
Password semua akun: `aurora123`

| Role  | Email                |
|-------|----------------------|
| OWNER | zakiyazkr8@gmail.com |
| ADMIN | admin@aurora.com     |
| KASIR | kasir@aurora.com     |
| STAFF | staff@aurora.com     |

## Kontrak API (ringkas)

- Base: `/api` (same-origin; di dev di-proxy nginx)
- Auth: `POST /auth/login` → `{token, user, profile}`; kirim `Authorization: Bearer <token>`
- List mengembalikan **array**, detail **objek/null** — sama seperti PostgREST
- Error bisnis mengembalikan `{"message": "<string legacy>"}` (mis. `not_available:<uuid>:<n>`,
  `booking_locked:RENTED`, `paid_exceeds_new_total`, `not_authorized`, `not_authenticated`)
- Endpoint publik (tanpa login): `/availability/check|catalog|schedule`, `/public/catalog`,
  `/customer-requests` (POST)
- Hak akses memakai `config/aurora.php` (`permission:<nama>`), bukan RLS

## Deployment
- Produksi cPanel: **`DEPLOYMENT_CPANEL.md`**
- Riwayat rencana migrasi Supabase → Laravel: **`MIGRATION_PLAN.md`**
