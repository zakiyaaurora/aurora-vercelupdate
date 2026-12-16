# Deploy Aurora ke cPanel (shared hosting)

Backend: **Laravel (PHP ≥ 8.4)** + **MySQL 8** — menggantikan Supabase sepenuhnya.
Frontend: React (build statis) yang memanggil API lewat **path relatif `/api`** (same-origin).

> **Penting — versi PHP:** `composer.json` memakai `laravel/framework ^13` yang menarik
> `symfony/* v8` → butuh **PHP >= 8.4.1**. Cek **MultiPHP Manager** di cPanel, pilih
> domain ke PHP 8.4 (atau 8.5). Jangan pakai 8.3.

---

## 1. Struktur `public_html/`

```
public_html/
├── index.html              <- hasil build React (isi folder frontend/build)
├── static/…                <- aset build React
├── .htaccess               <- rewrite SPA (jangan ditimpa bawaan cPanel)
└── api/                    <- isi folder backend/public
    ├── index.php
    ├── .htaccess           <- rewrite Laravel
    └── uploads/
        └── products/       <- foto produk (harus writable)

~/aurora_app/               <- KODE Laravel (di LUAR public_html)
├── app/  bootstrap/  config/  database/  routes/  storage/  vendor/
├── .env
└── composer.json / composer.lock
```

Alur request:

```
Browser ──► /api/*        Apache ──► public_html/api/index.php ──► ~/aurora_app (Laravel) ──► MySQL (localhost)
        └─► /* (SPA)      Apache ──► index.html (React)
```

## 2. Buat database di cPanel

1. **MySQL® Databases** → buat database, mis. `cpaneluser_aurora`.
2. Buat user DB + password, lalu **Add User To Database** → centang **ALL PRIVILEGES**.
3. Catat: nama DB, username, password (host tetap `localhost`).

## 3. Upload backend + `.env`

1. Upload isi `backend/` (tanpa `_legacy_fastapi/`) ke `~/aurora_app/`
   — termasuk `vendor/` hasil `composer install --no-dev` (lihat §6) dan folder `storage/`.
2. Salin `backend/.env.example` → `~/aurora_app/.env` lalu isi:

```env
APP_NAME=Aurora
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com/api
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=cpaneluser_aurora
DB_USERNAME=cpaneluser_user
DB_PASSWORD=********

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FRONTEND_URL=https://domain-anda.com

FILESYSTEM_DISK=public
```

3. Buat APP_KEY (Terminal cPanel, dari `~/aurora_app`):

```sh
php artisan key:generate --force
```

> `APP_URL` **harus** diakhiri `/api` karena isi `public/` Laravel disajikan di
> `public_html/api/` — dengan begitu URL foto (`APP_URL/uploads/…`) menjadi
> `https://domain.com/api/uploads/…` yang benar.

## 4. Migrasi + seed

Dari Terminal cPanel (working dir `~/aurora_app`):

```sh
php artisan migrate --seed --force
php artisan storage:link      # opsional; foto sudah ditulis langsung ke public/
```

Seeder idempoten (aman dijalankan berulang): 6 kategori, 5 produk, 12 unit,
3 pelanggan, 4 user + `settings.store`.

Akun demo (password semua: `aurora123`):

| Role  | Email                 |
|-------|-----------------------|
| OWNER | zakiyazkr8@gmail.com  |
| ADMIN | admin@aurora.com      |
| KASIR | kasir@aurora.com      |
| STAFF | staff@aurora.com      |

Setelah yakin, hapus baris user demo dari `database/seeders/UserSeeder.php` bila
tidak dipakai di produksi.

## 5. Upload frontend

```sh
cd frontend
REACT_APP_API_URL=/api CI=false yarn build
```

Upload isi `frontend/build/` ke `public_html/` (index.html, static/, dll).

`REACT_APP_API_URL=/api` (relatif, disarankan) — karena React dan API berbagi
domain yang sama, tidak perlu CORS. Alternatif absolut juga bisa:
`REACT_APP_API_URL=https://domain-anda.com/api`.

## 6. Build `vendor/` untuk produksi ( lokal / CI )

```sh
cd backend
composer install --no-dev --optimize-autoloader --no-interaction
```

Jalankan di mesin dengan PHP 8.4+, lalu upload folder `vendor/` ikut ke
`~/aurora_app/` (atau jalankan composer di Terminal cPanel bila `composer`
tersedia). Setelah upload, bersihkan cache:

```sh
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 7. `.htaccess`

### `public_html/.htaccess` (SPA React — jangan dipakai bawaan cPanel)

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On

    # Biarkan /api/* jatuh ke public_html/api/.htaccess
    RewriteCond %{REQUEST_URI} ^/api/ [OR]
    RewriteCond %{REQUEST_FILENAME} -f [OR]
    RewriteCond %{REQUEST_FILENAME} -d
    RewriteRule ^ - [L]

    # Sisanya -> index.html (client-side routing)
    RewriteRule ^ index.html [L]
</IfModule>
```

### `public_html/api/.htaccess` (bawaan `backend/public/.htaccess`, biarkan apa adanya)

Rewrite semua request yang bukan file nyata ke `index.php`. Pastikan `index.php`
di `public_html/api/` mengarah ke `~/aurora_app`:

```php
require __DIR__.'/../../aurora_app/vendor/autoload.php';
$app = require_once __DIR__.'/../../aurora_app/bootstrap/app.php';
$app->handleRequest(Request::capture());
```

(Ikuti komentar di dalam file `index.php` bawaan; hanya ganti dua baris path itu.)

## 8. Permission folder

```sh
chmod -R u+rwX storage bootstrap/cache
chmod -R 755 public_html/api/uploads 2>/dev/null || mkdir -p public_html/api/uploads/products
```

Bila upload foto gagal (403/500), beri write permission ke
`public_html/api/uploads/`.

## 9. Checklist sebelum go-live

- [ ] PHP 8.4+ aktif untuk domain (MultiPHP Manager)
- [ ] `APP_DEBUG=false` dan `APP_ENV=production`
- [ ] `.env` tidak berada di dalam `public_html/`
- [ ] `php artisan migrate --seed --force` sukses
- [ ] Login 4 role OK di `https://domain.com/login`
- [ ] `https://domain.com/api/public/catalog` merespons JSON (katalog publik `/sewa`)
- [ ] Upload foto produk tersimpan di `/api/uploads/products/…`
- [ ] Nonaktifkan/hapus akun demo bila tidak diperlukan
- [ ] Matikan project Supabase lama (berhenti bayar) setelah yakin

## 10. Troubleshooting

| Gejala | Penyebab / solusi |
|--------|-------------------|
| 500 tanpa pesan | `APP_DEBUG=true` sementara untuk melihat error, lalu matikan |
| `No application encryption key` | `php artisan key:generate --force` |
| `Allowed memory size exhausted` | Naikkan `memory_limit` di MultiPHP Manager (256M) |
| Foto tidak muncul | Folder `api/uploads/products/` tidak writable |
| CORS error | Pastikan frontend pakai `REACT_APP_API_URL=/api` (relatif) |
| 404 di halaman refresh | `.htaccess` root belum menulis SPA rewrite |
