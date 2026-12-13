# HelpdeskKu

> Helpdesk IT: tiket berprioritas, tanggapan, dan status tertib

HelpdeskKu adalah aplikasi helpdesk IT internal: karyawan melaporkan gangguan (jaringan, hardware, aplikasi) sebagai tiket berprioritas, teknisi menanganinya lewat antrian terurut prioritas, dan seluruh percakapan serta perubahan status tercatat pada halaman detail tiket.

## Latar belakang & tujuan

Laporan gangguan yang masuk lewat chat pribadi mudah hilang, tidak berprioritas, dan tidak ada bukti siapa menanganinya sampai kapan. HelpdeskKu menyatukannya: tiket kritis selalu muncul teratas pada antrian, setiap tanggapan teknisi tercatat berutas, status bergerak jelas Baru → Proses → Selesai/Ditutup, dan laporan distribusi tiket siap untuk evaluasi layanan bulanan.

## Target pengguna

Tim IT dan staf umum perusahaan, sekolah, dan instansi yang melayani permintaan bantuan internal.

## Fitur utama

- Antrian tiket terbuka yang selalu terurut prioritas tertinggi (Kritis → Tinggi → Sedang → Rendah).
- Halaman detail tiket: deskripsi masalah, utas tanggapan dua arah, penanggung jawab teknisi, dan kendali status dalam satu layar.
- Tanggapan pertama pada tiket Baru otomatis mengubah statusnya menjadi Proses agar tidak terkesan terabaikan.
- Kategori tiket sesuai jenis layanan (jaringan, hardware, aplikasi, akun) dengan target hari penanganan (SLA) sebagai informasi.
- Dashboard antrian: tiket terbuka, tiket kritis yang belum selesai, dan penyelesaian 7 hari terakhir.
- Laporan layanan per status, per prioritas, dan tiket terbuka paling lama, siap dicetak.
- Modul Kategori Tiket: tambah, tampil daftar, cari, ubah, hapus data kategori. Jenis layanan bantuan beserta target penanganan.
- Modul Tiket: tambah, tampil daftar, cari, ubah, hapus data tiket. Laporan bantuan beserta prioritas dan status penanganannya.
- Modul Tanggapan: tambah, tampil daftar, cari, ubah, hapus data tanggapan. Percakapan penanganan pada sebuah tiket.
- Menu Antrian Tiket (`?r=custom&c=antrian`).
- Laporan ringkasan semua data yang dapat dicetak dari browser (Ctrl+P).

## Teknologi

- PHP 8.4 (server aplikasi dan server bawaan `php -S`)
- PDO + SQLite (basis data lokal satu berkas, tanpa server basis data terpisah)
- HTML/CSS responsif (desktop & mobile), bahasa Indonesia.
- Pengujian otomatis: smoke test HTTP (`tests/smoke_test.py`) + screenshot browser asli (Playwright).

## Arsitektur

Aplikasi memakai pola MVC ringan: `public/index.php` adalah front controller/router, `modules/` berisi controller+view per domain (CRUD generik dan alur khusus), `core/` berisi layanan bersama (koneksi DB, keamanan, layout), dan data disimpan di SQLite melalui PDO. Pola ini sengaja dibuat tanpa dependensi eksternal agar instalasi sesederhana menjalankan `php -S`.

## Persyaratan sistem

- PHP 8.4+ dengan ekstensi PDO SQLite (`pdo_sqlite`) — atau Node.js 26+ untuk aplikasi Node.
- Browser modern (Chrome/Edge/Firefox). Tidak memerlukan server basis data terpisah dan tidak wajib memakai internet.

## Instalasi & menjalankan

```bash
php seed.php --force   # opsional: buat ulang database + data demo dari nol
php -S 127.0.0.1:8791 -t public
# buka http://127.0.0.1:8791
```
Database `database/app.sqlite` juga dibuat otomatis saat aplikasi pertama kali dibuka; `seed.php` dipakai bila ingin mengatur ulang ke data demo awal dari nol. Tidak ada `composer install` karena aplikasi tidak memakai dependensi eksternal.

## Akun demo awal

| Username | Kata sandi awal | Peran | Nama |
|---|---|---|---|
| `admin` | `admin123` | Admin IT | Admin IT |
| `staff` | `staff123` | Teknisi | Andi Teknisi |

> Kata sandi di atas adalah kata sandi demo awal. Ganti sebelum dipakai dengan data nyata.

## Konfigurasi environment

Lihat `.env.example`. Aplikasi SQLite berjalan tanpa konfigurasi wajib; berkas `.env` tidak diperlukan untuk menjalankan demo. Jangan pernah meng-commit berkas `.env` atau kredensial nyata.

## Database setup

Skema dibuat otomatis saat pertama kali aplikasi dibuka (atau jalankan `php seed.php --force`). Struktur tabel:

Tabel `users`: `id`, `username` (unik), `password_hash`, `name`, `role`, `created_at`.
- `kategori_tiket` — Kategori Tiket: `id`, `nama` (text), `sla_hari` (number), `keterangan` (text), `created_at`, `updated_at`.
- `tiket` — Tiket: `id`, `judul` (text), `pelapor` (text), `kontak` (text), `kategori_tiket_id` (ref), `prioritas` (options), `status` (options), `teknisi` (text), `deskripsi` (textarea), `created_at`, `updated_at`.
- `tanggapan` — Tanggapan: `id`, `tiket_id` (ref), `penulis` (text), `isi` (textarea), `tanggal` (date), `created_at`, `updated_at`.

Relasi antar tabel memakai foreign key logis pada field bertipe `ref` (mis. produk → kategori). Detail skema lengkap ada di `docs/Technical-Documentation.pdf`.

## Cara menggunakan (ringkas)

1. Buka aplikasi, masuk dengan akun demo di atas.
2. Mulai dari Dashboard untuk melihat ringkasan.
3. Kelola data lewat menu modul di sidebar; gunakan kotak pencarian untuk menyaring daftar.
4. Cetak laporan dari menu Laporan dengan tombol Cetak / Ctrl+P pada browser.

Panduan lengkap per fitur ada di `docs/User-Manual.pdf`.

## Testing

```bash
# terminal 1: jalankan server (sesuai bagian Instalasi)
# terminal 2:
python tests/smoke_test.py 8791
```

Smoke test memeriksa: akses tanpa login ditolak, kata sandi salah ditolak, login berhasil, dashboard tampil, tambah/ubah/hapus data pada modul utama, dan logout mengakhiri sesi. Hasil terakhir tersimpan di `tests/results.json`.

## Struktur direktori

```
public/index.php      front controller (router + halaman login)
public/assets/style.css  tema tampilan (warna utama per aplikasi)
core/db.php           koneksi PDO SQLite, skema, dan seed awal
core/config.php       konfigurasi aplikasi & definisi modul
core/helpers.php      escaping, CSRF, flash message, format Rupiah/tanggal
core/layout.php       sidebar, topbar, kartu statistik
modules/generic.php   CRUD generik (daftar/cari/tambah/ubah/hapus + laporan)
modules/dashboard.php dashboard khusus aplikasi ini
modules/custom.php    alur bisnis khusus aplikasi ini (bila ada)
seed.php              buat ulang database demo (CLI)
tests/                smoke_test.py + config.json + results.json
docs/screenshots/     screenshot aplikasi yang benar-benar berjalan
docs/*.pdf            user manual & dokumentasi teknis
spec.json             definisi produk (modul, field, pengguna demo)
database/             app.sqlite (dibuat otomatis, tidak di-commit)
```

## Screenshot

![01-login.png](docs/screenshots/01-login.png)
![02-dashboard.png](docs/screenshots/02-dashboard.png)
![03-kategori_tiket.png](docs/screenshots/03-kategori_tiket.png)
![04-tiket.png](docs/screenshots/04-tiket.png)
![05-tanggapan.png](docs/screenshots/05-tanggapan.png)
![06-antrian.png](docs/screenshots/06-antrian.png)
![07-form-tambah.png](docs/screenshots/07-form-tambah.png)
![08-laporan.png](docs/screenshots/08-laporan.png)
![99-mobile-dashboard.png](docs/screenshots/99-mobile-dashboard.png)

## Batasan yang diketahui

- S
- L
- A
-  
- p
- e
- r
-  
- k
- a
- t
- e
- g
- o
- r
- i
-  
- d
- i
- c
- a
- t
- a
- t
-  
- s
- e
- b
- a
- g
- a
- i
-  
- t
- a
- r
- g
- e
- t
-  
- h
- a
- r
- i
-  
- p
- e
- n
- a
- n
- g
- a
- n
- a
- n
-  
- b
- e
- r
- s
- i
- f
- a
- t
-  
- i
- n
- f
- o
- r
- m
- a
- t
- i
- f
-  
- d
- a
- n
-  
- b
- e
- l
- u
- m
-  
- m
- e
- m
- i
- c
- u
-  
- e
- s
- k
- a
- l
- a
- s
- i
-  
- o
- t
- o
- m
- a
- t
- i
- s
-  
- a
- t
- a
- u
-  
- n
- o
- t
- i
- f
- i
- k
- a
- s
- i
-  
- e
- m
- a
- i
- l
- .
-  
- A
- n
- t
- a
- r
- -
- m
- u
- k
- a
-  
- p
- e
- l
- a
- p
- o
- r
-  
- u
- m
- u
- m
-  
- t
- a
- n
- p
- a
-  
- a
- k
- u
- n
-  
- (
- p
- o
- r
- t
- a
- l
-  
- p
- u
- b
- l
- i
- k
- )
-  
- b
- e
- l
- u
- m
-  
- t
- e
- r
- s
- e
- d
- i
- a
- ;
-  
- p
- e
- l
- a
- p
- o
- r
- a
- n
-  
- s
- a
- a
- t
-  
- i
- n
- i
-  
- d
- i
- l
- a
- k
- u
- k
- a
- n
-  
- o
- p
- e
- r
- a
- t
- o
- r
-  
- h
- e
- l
- p
- d
- e
- s
- k
- .

## Status proyek

- Status: **berfungsi penuh untuk skala kecil-menengah** (MVP produksi ringan). Teruji dengan smoke test otomatis dan diverifikasi lewat screenshot aplikasi yang benar-benar berjalan.
- Dokumentasi: `docs/User-Manual.pdf` dan `docs/Technical-Documentation.pdf`.

## Lisensi

Penggunaan dan modifikasi bebas untuk keperluan internal dan pengembangan lanjutan. Sertakan atribusi bila didistribusikan ulang.
