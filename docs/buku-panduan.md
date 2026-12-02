---
title: "Buku Panduan Penggunaan Ruangin"
subtitle: "Sistem Pemesanan Ruangan Kampus Berbantuan AI"
author: "Septa — Teknik Informatika, Universitas Pancasakti Tegal"
lang: id
---

# 1. Tentang Ruangin

Ruangin membantu mahasiswa, dosen, dan admin mencari ruangan kosong, memesannya, dan memantau pemakaiannya. Keputusan pemesanan dibuat otomatis oleh validator (aturan + AI), sehingga admin hanya menangani pengajuan di luar hari kuliah dan mengelola data master.

| Peran | Yang bisa dilakukan |
|---|---|
| Mahasiswa | Cari ruangan, lihat kalender, ajukan/ubah/batalkan pemesanan, tanya asisten AI |
| Dosen | Semua fitur mahasiswa, ditambah Pantauan Ruangan dan Jadwal Mengajar (membatalkan jadwal per tanggal) |
| Admin | Semua fitur dosen, ditambah pemantauan pemesanan dan pengelolaan data master, laporan, pengguna, log audit |

**Akun contoh** (kata sandi `password`): `admin@ruangin.test`, `dosen@ruangin.test`, `mahasiswa@ruangin.test`.

**Persyaratan:** peramban modern (Chrome/Edge/Firefox) dan koneksi internet.

# 2. Masuk dan Profil

1. Buka alamat situs, halaman **Masuk** tampil.
2. Isi email dan kata sandi, tekan **Masuk**. Setelah 6 kali gagal dalam semenit, tunggu sebentar sebelum mencoba lagi.
3. Menu **Profil** dipakai untuk mengubah data diri dan kata sandi (wajib kombinasi huruf dan angka).
4. Tekan **Keluar** setelah selesai, terutama di komputer bersama.

*[Tangkapan layar: halaman Masuk]*

# 3. Panduan Mahasiswa dan Dosen

## 3.1 Beranda
Ringkasan ruangan yang sedang kosong, pemesanan terdekat, dan pintasan ke menu utama.

## 3.2 Mencari ruangan
1. Buka **Cari Ruangan**.
2. Ketik kebutuhan dengan kalimat biasa, mis. *"ruang 30 orang ada proyektor besok pagi"*. AI menguraikan kalimat itu menjadi filter. Bila AI tidak tersedia, pencarian tetap jalan dengan pengurai aturan.
3. Bisa juga memakai filter manual: kapasitas, gedung, fasilitas, tanggal, dan sesi.
4. Hasil diurutkan dari yang paling cocok. Tekan sebuah ruangan untuk detail, lalu **Pesan**.

*[Tangkapan layar: hasil pencarian]*

## 3.3 Kalender
Menu **Kalender** menampilkan penggunaan ruangan per hari (jadwal kuliah dan pemesanan). Gunakan untuk memeriksa ketersediaan sebelum memesan.

## 3.4 Memesan ruangan
1. Tekan **Pesan ruangan** (atau **Pesan** dari hasil pencarian).
2. Isi ruangan, tanggal, sesi awal dan sesi akhir, judul kegiatan, jenis dan keperluan, serta jumlah peserta.
3. Lampirkan **dokumen izin** (PDF/JPG/PNG, maksimal 2 MB) bila diwajibkan: pemesanan Sabtu/Minggu atau kegiatan selain kuliah pengganti dan bimbingan.
4. Tekan kirim. Hasilnya salah satu dari:
   - **Disetujui** otomatis.
   - **Menunggu** keputusan admin (pemesanan di luar hari kuliah, setelah lolos pemeriksaan AI).
   - **Ditolak** otomatis beserta alasannya (tanpa dokumen izin, melebihi kapasitas, melewati kuota mingguan, keperluan asal ketik, atau dinilai AI tidak layak).
5. Jika **bentrok**, sistem menampilkan penyebabnya dan **saran alternatif** ruangan atau sesi dari AI.

Aturan penting: tanggal tidak boleh sebelum hari ini, maksimal 180 hari ke depan, dan sesi yang sudah dimulai hari ini tidak bisa dipesan.

*[Tangkapan layar: formulir pemesanan dan saran alternatif]*

## 3.5 Pemesanan Saya
Daftar pemesanan dengan filter status (Semua, Menunggu, Disetujui, Ditolak, Dibatalkan).

- **Ubah**: mengganti judul, keperluan, dan jumlah peserta (pemesanan Menunggu/Disetujui yang tanggalnya belum lewat). Ruangan dan waktu tidak bisa diubah; batalkan lalu pesan ulang.
- **Batalkan**: melepas slot agar bisa dipesan orang lain. Akan ada konfirmasi.
- **Pesan ulang**: pada pemesanan Ditolak/Dibatalkan, formulir terisi otomatis dari data lama.
- **Dokumen izin** hanya bisa dibuka oleh pemilik dan admin.

## 3.6 Khusus dosen
- **Pantauan Ruangan**: status ruangan saat ini (kosong/terpakai) dan prakiraan kepadatan.
- **Jadwal Mengajar**: tandai jadwal kuliah yang tidak berlangsung pada tanggal tertentu agar ruangannya bisa dipesan orang lain, dan pulihkan bila batal.

# 4. Panduan Admin

Menu admin ada di bagian **// ADMIN** pada sisi kiri. Semua penghapusan meminta konfirmasi.

## 4.1 Pemantauan Pemesanan
- Keputusan umum dibuat validator; halaman ini untuk memantau.
- Kartu ringkasan: keputusan hari ini, ditolak AI bulan ini, dan "perlu perhatian".
- Pengajuan **Menunggu** punya **ringkasan AI** dan penanda (dokumen izin, kapasitas, pesaing di slot yang sama, riwayat penolakan, kegiatan dekat). Pakai itu untuk memutuskan **Setujui** atau **Tolak** (alasan wajib diisi).
- **Hapus riwayat**: tersedia untuk pemesanan Ditolak/Dibatalkan. Dokumen izinnya ikut terhapus; jejak audit tetap ada.

## 4.2 Kelola data master (CRUD)

| Menu | Tambah / Ubah / Hapus | Aturan |
|---|---|---|
| Kelola Ruangan | Nama, gedung, kapasitas, fasilitas, aktif/nonaktif | Ruangan nonaktif tidak bisa dipesan |
| Kelola Fasilitas | Nama fasilitas | Hapus melepas fasilitas dari semua ruangan |
| Kelola Gedung | Nama, lokasi | Nama unik; gedung yang masih punya ruangan tidak bisa dihapus |
| Kelola Sesi | Kode, label, jam mulai/selesai | Sesi yang sudah dipakai jadwal/pemesanan hanya bisa diubah labelnya dan tidak bisa dihapus |
| Kelola Jadwal Kuliah | Mata kuliah, kelas, dosen, ruangan, hari, sesi awal/akhir, semester | Ditolak bila bentrok di ruangan, hari, dan semester yang sama; ada pencarian dan filter |
| Kelola Pengguna | Akun, peran, NIM/NIDN | NIM/NIDN unik; kata sandi wajib huruf dan angka |

Langkah umum: buka menu → **+ Tambah** → isi formulir → **Simpan**. Untuk mengubah, tekan **Ubah** pada baris; untuk menghapus, tekan **Hapus** lalu konfirmasi.

## 4.3 Impor Jadwal
1. Unduh **templat** CSV.
2. Isi jadwal sesuai kolom templat, unggah, dan periksa hasil validasinya.
3. Baris yang bermasalah ditampilkan beserta alasannya.

## 4.4 Penjadwalan AI
Masukkan daftar kegiatan atau kelas yang perlu ruangan; AI menyusun usulan penempatan. Tinjau pratinjau, lalu **Simpan** bila sesuai.

## 4.5 Laporan Bulanan
Pilih bulan dan buat laporan: statistik pemakaian ruangan, jam sibuk, dan narasi ringkas dari AI. Bila AI tidak tersedia, narasi dibuat dari aturan.

## 4.6 Log Audit
Catatan hanya-baca atas login/logout, keputusan pemesanan, pembukaan dokumen izin, serta perubahan data master dan pemesanan. Kata sandi dan isi dokumen tidak dicatat.

# 5. Fitur AI dan Bila AI Tidak Tersedia

| Fitur | Fungsi | Cadangan bila AI gagal |
|---|---|---|
| Pencarian bahasa alami | Mengubah kalimat jadi filter | Pengurai aturan |
| Validator pemesanan | Menilai kelayakan dan membuat ringkasan | Aturan keras; ringkasan dari aturan |
| Saran alternatif | Usulan ruangan/sesi saat bentrok | Tanpa saran, pemesanan tetap bisa diubah manual |
| Penjadwalan AI | Usulan penempatan | Penjadwal berbasis aturan |
| Laporan bulanan | Narasi ringkasan | Narasi dari aturan |

AI hanya menolak pemesanan bila yakin (keyakinan ≥ 0,8); selebihnya hanya menandai "perlu perhatian".

# 6. Pertanyaan yang Sering Muncul

**Pemesanan saya ditolak, apa yang harus dilakukan?** Baca alasannya di **Pemesanan Saya**, perbaiki (mis. lampirkan dokumen izin), lalu pakai **Pesan ulang**.

**Kenapa tombol Ubah/Batalkan tidak muncul?** Pemesanan sudah ditolak/dibatalkan atau tanggalnya sudah lewat, atau pemesanan itu bukan milik Anda.

**Dokumen izin saya aman?** Dokumen disimpan terenkripsi dan hanya bisa dibuka pemilik dan admin; setiap pembukaan tercatat di log audit.

**Halaman tampil tanpa gaya.** Situs memakai Tailwind lewat CDN; pastikan koneksi internet tidak memblokirnya lalu muat ulang.

**Terkena 403.** Menu itu khusus peran tertentu (mis. halaman admin).
