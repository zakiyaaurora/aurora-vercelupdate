# Deployment

Aurora tidak lagi memakai Vercel + Supabase.

| Lingkungan | Panduan |
|------------|---------|
| **Produksi (cPanel shared hosting)** | [`DEPLOYMENT_CPANEL.md`](./DEPLOYMENT_CPANEL.md) — struktur `public_html/`, `.htaccess`, MySQL cPanel, `.env`, `php artisan migrate --seed`, build frontend |
| **Dev lokal** | `docker compose up -d` (lihat bagian "Menjalankan" di [`README.md`](./README.md)) |

## Ringkas produksi

1. cPanel → MultiPHP Manager → PHP **8.4+** untuk domain (wajib; symfony v8).
2. Buat MySQL DB + user di cPanel.
3. Upload isi `backend/` (dengan `vendor/` hasil `composer install --no-dev`) ke `~/aurora_app`.
4. Isi `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`,
   `APP_URL=https://domain.com/api`, `APP_TIMEZONE=Asia/Jakarta`, `DB_HOST=localhost`).
5. `php artisan key:generate --force` lalu `php artisan migrate --seed --force`.
6. Copy isi `backend/public/` → `public_html/api/` (sesuaikan path di `api/index.php`).
7. Build frontend: `REACT_APP_API_URL=/api CI=false yarn build` → upload isi `build/`
   ke `public_html/`.
8. Set `.htaccess` root (SPA rewrite) sesuai `DEPLOYMENT_CPANEL.md`.

## Catatan keamanan
- `.env` tidak boleh berada di `public_html/`.
- Matikan `APP_DEBUG` di produksi.
- Jangan commit `.env`, kunci, maupun akun demo bila tidak diperlukan.
- Setelah yakin, matikan project Supabase lama agar tidak kena tagihan.

## Arsip
Panduan lama (Vercel + Supabase) dapat dilihat di riwayat git; SQL lama tersimpan di
`supabase/` selama masa transisi, dan rencana migrasi di `MIGRATION_PLAN.md`.
