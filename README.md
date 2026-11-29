# Sistem Antrian Klinik — Klinik Sehat

Aplikasi antrian klinik (Laravel 13, PHP 8.5, SQLite, Blade + CSS polos, tanpa
library JS/CSS eksternal dan tanpa API key).
Proyek portfolio #4 — setelah Sistem Prediksi Harga Kos, FutsalBook, dan
JualanInsight (Dashboard Penjualan + AI Insight).

## Fitur

- **Auth 3 peran**: admin, petugas (resepsionis), pasien. Registrasi publik
  hanya membuat akun pasien; akun petugas/admin dibuat admin.
- **Poli**: Umum, Gigi, Anak, KIA (seed). Admin bisa tambah poli dan
  mengaktifkan/menonaktifkan poli.
- **Dokter**: 6 dokter contoh, masing-masing satu poli dengan jadwal praktik
  (hari + jam). Admin bisa tambah dokter dan mengaktifkan/menonaktifkan dokter.
- **Antrian**: pasien mengambil nomor untuk hari ini sampai 7 hari ke depan.
  Nomor urut per poli per hari mulai dari 1 (diambil dalam transaksi dengan
  lock, jadi dua pasien yang bersamaan tidak mendapat nomor sama). Satu
  antrian aktif per pasien per poli per hari.
- **Alur status**: menunggu → dipanggil → dilayani → selesai, plus dibatalkan.
  Petugas memanggil nomor berikutnya (nomor menunggu terkecil), atau mengubah
  status satu per satu. Pasien bisa membatalkan antrian menunggu miliknya.
- **Dashboard**: jumlah antrian hari ini per poli dan per status, nomor yang
  sedang dipanggil tiap poli, total pasien terdaftar.
- **Papan antrian publik**: beranda dan halaman poli menampilkan nomor yang
  sedang dipanggil dan daftar menunggu hari ini (nomor saja, tanpa nama
  pasien lain).
- **Audit log** (append-only) untuk aksi antrian dan perubahan admin.
- **Kelola pengguna**: admin bisa mengubah peran dan menonaktifkan akun
  (akun nonaktif tidak bisa login; admin tidak bisa menonaktifkan atau
  mengubah peran akun sendiri).

## Cara menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve   # http://localhost:8000
```

Jalankan test:

```bash
php artisan test
```

## Akun demo (password: `demo1234`)

| Peran   | Email               |
| ------- | ------------------- |
| Admin   | admin@demo.local    |
| Petugas | petugas@demo.local  |
| Pasien  | pasien@demo.local   |

Data seed: 4 poli, 6 dokter, 10 pasien contoh, dan 13 antrian hari ini
dengan status campur (selesai, dilayani, dipanggil, menunggu, dibatalkan).

## Caveat (jujur)

- **Tidak ada notifikasi saat nomor dipanggil.** Pasien harus melihat papan
  antrian di beranda / halaman poli. Notifikasi SMS/WhatsApp belum ada.
- **Tidak ada estimasi waktu tunggu.** Antrian hanya menampilkan nomor dan
  status, bukan perkiraan jam dilayani.
- **Jadwal dokter tidak divalidasi terhadap tanggal antrian.** Pasien bisa
  mengambil nomor di hari dokter tidak praktik; petugas/admin yang mengatur
  jadwal secara manual. Validasi hari praktik adalah perbaikan berikutnya.
- **Satu klinik / satu cabang.** Tidak ada konsep cabang atau poli yang sama
  di lokasi berbeda.
- **Tidak ada integrasi BPJS / rekam medis.** Antrian hanya mencatat nomor,
  poli, dokter, dan keluhan singkat (opsional).
- **Tidak ada verifikasi email.** Registrasi langsung aktif sebagai pasien.
- Nomor antrian tidak dipakai ulang setelah dibatalkan/selesai (urutan tetap
  naik dalam satu hari), supaya tidak ada dua pasien berbeda memegang nomor
  yang sama di hari yang sama.

## Pertanyaan terbuka

- Notifikasi saat dipanggil: SMS, WhatsApp, atau cukup papan digital di
  ruang tunggu?
- Estimasi waktu tunggu: dihitung dari rata-rata durasi layanan per poli?
- Apakah dokter boleh punya lebih dari satu poli, atau poli boleh punya
  kuota harian maksimum?
- Integrasi BPJS: nomor rujukan / SEP perlu dicatat saat ambil antrian?
- Multi-cabang: apakah satu instalasi melayani beberapa klinik?
- Apakah pasien boleh mengambil antrian untuk anggota keluarga lain
  (anak / orang tua) dari satu akun?
- Perlu cetak / tampilkan tiket antrian (nomor besar + QR) untuk ruang tunggu?

## Lisensi

MIT.
