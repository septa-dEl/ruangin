# Ruangin - Progres Coding (2026-10-15)

## Status singkat
Lapisan aplikasi (migration, model, seeder, service, request, controller, policy, route, view, tes) sudah
ditulis. Kerangka Laravel (vendor/, artisan, config/, bootstrap/) BELUM ada di folder ini karena
`composer create-project` ditolak jaringan (repo.packagist.org -> 403, kebijakan egress).
Karena itu `php artisan migrate`, `php artisan test`, dan `route:list` belum pernah dijalankan.

## Yang sudah diverifikasi (dijalankan)
- `php -l` pada seluruh file PHP: tanpa error sintaks
- `php tests/standalone/run.php`  -> PASS 24/24 (aturan bentrok, hari kuliah, dokumen izin, rentang sesi)
- `php tests/standalone/ai_check.php` -> PASS 29/29 (pengurai kalimat bebas, rekomendasi ruangan/sesi, skor)
- `php tests/standalone/seed_check.php` -> PASS 14/14 (data seeder dari PDF jadwal; skenario demo F-208 Kamis; saran AI pada data asli: F-207, F-210, F-211)

## Belum diverifikasi
- Seluruh kode yang bergantung pada Laravel (Eloquent, Blade, Form Request, tes Feature)
- Tampilan di browser (view memakai Tailwind CDN sementara)

## Cara menjalankan di laptop
1. composer create-project laravel/laravel ruangin
2. Dari zip ini salin ke project: app/, config/ruangin.php, database/, resources/views/, routes/web.php, tests/ (timpa)
3. .env: DB_CONNECTION=sqlite (buat file database/database.sqlite) atau mysql. Opsional NVIDIA_API_KEY (build.nvidia.com) untuk pengurai LLM; model bawaan meta/llama-3.3-70b-instruct (NVIDIA_MODEL)
4. php artisan migrate:fresh --seed
5. php artisan test, lalu php artisan serve
6. Akun contoh (password: password): admin@ruangin.test, dosen@ruangin.test, mahasiswa@ruangin.test

## Pantauan ruangan (admin dan dosen)
Halaman /pantauan: ruangan yang sedang dipakai (kuliah atau pemesanan disetujui), sampai kapan, dan pemakaian berikutnya. Polling JSON tiap 15 detik (bukan WebSocket). Zona waktu: RUANGIN_TZ (default Asia/Jakarta). Tes mandiri: tests/standalone/monitor_check.php (9/9).

## Fitur AI (sudah ditulis)
- F-10 AiSchedulerService::suggestAlternatives: saat bentrok, 3 saran ruangan/sesi pengganti (SlotRecommender, PHP murni)
- F-12 AiSchedulerService::parseRequest: kalimat bebas -> filter; LLM bila ada API key, fallback NaturalQueryParser (NF-06)

## Belum dikerjakan
Penjadwalan otomatis banyak kegiatan (F-11), kalender ketersediaan (F-04), beranda, impor jadwal CSV (F-09).
Kode yang bergantung pada Laravel (controller, view, tes Feature) belum pernah dijalankan.
