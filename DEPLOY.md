# Panduan Deploy Ruangin

Sandbox saya tidak bisa membuat akun hosting, jadi deploy dilakukan dari akunmu. Ada tiga jalur; pilih satu.

## Sebelum deploy (semua jalur)
1. `php artisan key:generate --show` → simpan nilainya sebagai `APP_KEY` (hilang = dokumen izin tidak bisa dibuka).
2. Pastikan `php artisan test` lulus.
3. Salin `.env.production.example` jadi `.env` (atau isi sebagai Environment Variables di hosting).
4. `NVIDIA_API_KEY` opsional. Tanpa itu, fitur AI tetap jalan dengan aturan.

## Jalur A — Docker di Render / Railway / Fly.io (disarankan)
1. Push project ke GitHub (jangan commit `.env`).
2. Buat Web Service dari repo → pilih **Docker** (memakai `Dockerfile` di root).
3. Buat database MySQL/PostgreSQL (Railway/Aiven/TiDB/Neon punya paket gratis) dan isi `DB_*`.
4. Isi environment dari `.env.production.example`. Deploy pertama: `RUN_SEED=true`, setelah sukses ubah ke `false`.
5. Buka URL layanan → itu link hosting yang dikumpulkan.
Catatan: disk layanan gratis biasanya sementara. Dokumen izin yang diunggah bisa hilang saat restart; untuk demo UAS ini wajar, untuk produksi pakai volume/disk persisten.

## Jalur B — Shared hosting / cPanel (PHP 8.2+)
1. `composer install --no-dev --optimize-autoloader` di lokal, lalu zip semua isi project (termasuk `vendor`).
2. Upload ke luar `public_html`, mis. `~/ruangin`; isi folder `public` disalin/di-symlink ke `public_html`, lalu ubah path di `public/index.php` agar menunjuk ke `~/ruangin`.
3. Buat database MySQL di cPanel, isi `.env`, jalankan lewat Terminal cPanel: `php artisan migrate --force && php artisan db:seed --force && php artisan storage:link`.
4. Pastikan `storage` dan `bootstrap/cache` bisa ditulis (775).

## Jalur C — Demo cepat dari laptop (tanpa hosting)
`php artisan serve` lalu `cloudflared tunnel --url http://localhost:8000` (atau ngrok). Link berlaku selama laptop menyala, cocok untuk presentasi, bukan untuk dikumpulkan sebagai link permanen.

## Akun demo dan pengecekan
Login memakai akun dari seeder (lihat README). Cek: login tiga peran, cari ruangan, ajukan pemesanan, admin buka Kelola Gedung/Sesi/Jadwal, dan `/admin/log-audit`.
Ganti password akun demo bila link dipublikasikan.

## Masalah umum
- 500 setelah deploy: `APP_KEY` kosong atau `storage` tidak bisa ditulis.
- Halaman tanpa gaya: Tailwind CDN diblokir jaringan; cek koneksi.
- Sesi sering logout: pastikan `SESSION_SECURE_COOKIE=true` hanya jika situs HTTPS.

## Jalur D — Vercel + Postgres (Neon) via GitHub
Memakai runtime komunitas `vercel-php@0.7.0` (PHP 8.3). Filesystem Vercel hanya-baca, jadi storage ada di `/tmp`: dokumen izin yang diunggah hilang saat instance berganti (cukup untuk demo).

1. **Database**: buat project di neon.tech (atau Vercel → Storage → Neon). Salin connection string `postgresql://user:pass@host/db?sslmode=require`.
2. **Migrasi dari laptop** (Vercel tidak punya langkah migrasi). Di `.env` lokal sementara:
   ```
   DB_CONNECTION=pgsql
   DB_URL=postgresql://user:pass@host/db?sslmode=require
   ```
   lalu `php artisan migrate --force --seed`. Kembalikan `.env` ke SQLite setelahnya.
3. **Proxy HTTPS** — di `bootstrap/app.php` (Laravel 11/12), dalam `->withMiddleware(function (Middleware $middleware) { ... })` tambahkan:
   ```php
   $middleware->trustProxies(at: '*');
   ```
   Tanpa ini halaman dianggap HTTP dan Tailwind CDN diblokir browser (mixed content).
4. Push ke GitHub (`vercel.json`, `api/index.php`, `.vercelignore` ikut ter-commit; `.env` tidak).
5. Vercel → **Add New → Project** → import repo. Framework Preset: **Other**. Kosongkan Build/Output Command.
6. **Environment Variables**: `APP_KEY`, `APP_URL` (isi setelah URL diketahui, lalu Redeploy), `DB_CONNECTION=pgsql`, `DB_URL=<string Neon>`, opsional `NVIDIA_API_KEY`. Variabel lain sudah di `vercel.json`.
7. Deploy, buka URL, login `admin@ruangin.test` / `password`.
