# Ruangin: pemesanan ruang kampus dengan AI

Aplikasi Laravel untuk mencari, memesan, dan memantau ruangan kampus. Mahasiswa dan dosen memesan ruangan;
**validator AI** memutuskan pengajuan hari kuliah (Senin-Jumat) saat dikirim, sedangkan pengajuan di luar hari
kuliah (Sabtu/Minggu) lolos pemeriksaan AI lalu **menunggu persetujuan admin**. Admin memantau semua keputusan.

## Menjalankan
0. Jalankan `php artisan migrate` setelah menimpa file: ada tabel baru `audit_logs`.
1. `composer create-project laravel/laravel ruangin`, lalu salin `app/`, `config/ruangin.php`, `database/`, `resources/views/`, `routes/web.php`, dan `tests/` dari zip ini (timpa). Hapus file lama yang tidak ada di zip (mis. `tests/Feature/ProfileAndSuggestionTest.php`, `resources/views/admin/rooms/form.blade.php`).
2. Salin isi `.env.example.ruangin` ke `.env` dan sesuaikan database.
3. `php artisan migrate:fresh --seed`
4. `php artisan storage:link`
5. `php artisan optimize:clear`, `php artisan test`, lalu `php artisan serve`

## Akun contoh (kata sandi: `password`)
| Peran | Email |
|---|---|
| Admin | admin@ruangin.test |
| Dosen | dosen@ruangin.test |
| Mahasiswa | mahasiswa@ruangin.test |

## Aturan pemesanan
- Dokumen izin (PDF/JPG/PNG, maks 2 MB) wajib untuk Sabtu/Minggu dan untuk keperluan selain kuliah pengganti/bimbingan.
- Ditolak otomatis: tanpa dokumen izin, melebihi kapasitas, melewati kuota mingguan, keperluan asal ketik, atau dinilai LLM tidak layak (keyakinan >= 0,8).
- Bentrok dengan jadwal kuliah atau pemesanan lain ditolak dan AI menyarankan ruangan/sesi pengganti.
- Pemesanan yang tanggalnya sudah lewat tidak bisa dibatalkan atau disetujui lagi.

## AI
Isi `NVIDIA_API_KEY` (kunci `nvapi-...` dari https://build.nvidia.com, model bawaan `meta/llama-3.3-70b-instruct`, bisa diganti lewat `NVIDIA_MODEL`) untuk mengaktifkan LLM lewat NVIDIA API Catalog. Tanpa kunci, pencarian dan validasi memakai
aturan murni (label "aturan"); dengan kunci, hasilnya berlabel "LLM". Keluaran LLM selalu disaring dan tidak pernah
menentukan status di luar tiga nilai `ok|doubt|reject`.

## Waktu
"Sekarang" mengikuti jam peramban (cookie `ruangin_clock`), tetapi hanya bila selisihnya dengan jam peladen
tidak lebih dari `RUANGIN_CLOCK_MAX_DRIFT` menit (bawaan 60) supaya cookie palsu tidak membuka pemesanan tanggal lewat.
Matikan di produksi dengan `RUANGIN_TRUST_BROWSER_CLOCK=false` bila jam peladen sudah benar.

## Keamanan
- **Dokumen izin terenkripsi** (AES-256 dengan `APP_KEY`, nama berkas acak). Simpan cadangan `APP_KEY`; tanpa kunci itu dokumen tidak bisa dibuka lagi.
- **Log Audit** (menu Admin > Log Audit, hanya admin, hanya baca): login/logout/gagal masuk, keputusan pemesanan, pembukaan dokumen izin, perubahan akun/ruangan/fasilitas/jadwal. Kata sandi dan isi dokumen tidak dicatat.
- Validasi sisi server untuk semua input: ruangan nonaktif ditolak, batas tanggal pemesanan (`BOOKING_HORIZON_DAYS`, bawaan 180), NIM/NIDN unik, kata sandi akun baru wajib huruf dan angka, parameter pencarian rusak diabaikan.
Header keamanan dasar, batas laju (login, ganti sandi, pemesanan, panggilan LLM), kebijakan akses dokumen izin
(hanya pemilik dan admin), dan perangkat lain dikeluarkan setelah ganti kata sandi.
