# CinemaTrack — Cinema Admission Monitoring Portal

**CinemaTrack** adalah aplikasi web operasional dan analitik perfilman bergaya SaaS untuk pemantauan harian penjualan tiket (*admission*), kapasitas kursi, jadwal tayang (*Show* 1–5), dan tingkat okupansi bioskop lintas jaringan di seluruh Indonesia.

---

## Fitur Utama

### 1. Dashboard Eksekutif (Analitik & Visualisasi Interaktif)
Dirancang untuk pemantauan cepat oleh manajemen dengan filter global **Pilih Film**, **Rentang Tanggal**, serta **Filter Jaringan**:
- **4 Kartu KPI Real-Time:** Total Penonton, Studio Aktif Tayang, Rata-rata Okupansi (%) dengan *progress bar* dinamis, dan Sesi Terlewat.
- **5 Modul Grafik Interaktif (Chart.js):**
  1. **Rekapitulasi Penjualan Tiket Harian** (*Area/Line Chart* + pemilih rentang 7 Hari / 14 Hari / Semua Hari + tooltip akumulasi kumulatif).
  2. **Top 20 Bioskop Terlaris** (*Horizontal Bar Chart* lebar penuh lengkap dengan angka tiket di ujung bar serta detail *Total Show* & *Kapasitas %*).
  3. **Kapasitas & Show Harian** (*Combo Bar + Line Dual Y-Axis*: *Max Capacity* vs *Total Ticket* terhadap tren *Total Show*).
  4. **Evaluasi Bioskop yang Perlu Di-Boost** (*Horizontal Bar Chart* khusus lokasi aktif berokupansi `< 25%` dengan kode warna prioritas **Merah `< 10%`** & **Oranye `10%–24%`**).
  5. **Kapasitas Kursi & Total Show per Jaringan** (*Grouped Bar Dual Y-Axis* mencakup 5 jaringan aplikasi utama: **XXI (m.tix)**, **CGV**, **Cinépolis**, **Platinum Cineplex**, dan **Sam's Studios**).
- **Ringkasan Pencapaian Target Okupansi** per jaringan terhadap acuan `10%`, `25%`, `50%`, dan `100%`.
- **Ekspor Laporan PDF** siap cetak (DomPDF).

### 2. Live Tracking Harian (Card-List Hybrid + Slide-over Input Drawer)
Ruang kerja harian *Admin Data Admission* yang menggantikan pelacakan manual rawan *human error*:
- **Prioritas Lintas Zona Waktu:** Filter cepat `Semua | WIT | WITA | WIB` dengan pengurutan otomatis **`WIT → WITA → WIB`** sesuai urutan pemantauan mulai pukul 10.00 WIB.
- **Penayangan Ganda (Multi-Studio Dinamis):** Tombol cepat **"+ Studio"** untuk menambahkan studio kedua/ketiga di bioskop yang sama dengan kapasitas kursi berbeda tanpa memilih ulang lokasi.
- **Showtime Pills (`S1`–`S5`) & Status Sesi Terlewat:** Hijau lembut (terisi), abu-abu (belum dipantau), dan oranye berikon jam (*"Terlewat"*) melalui *toggle* khusus sehingga tidak merusak kalkulasi *Total Ticket* maupun *Kapasitas %*.
- **Slide-over Input Drawer & Validasi Ketat:** Input *Available Seat* divalidasi secara *real-time* di frontend maupun backend (`Capacity Seat` bilangan bulat `> 0`, `0 ≤ Available Seat ≤ Capacity Seat`, serta pencegahan duplikasi kombinasi `Film + Tanggal + Bioskop + Nomor Studio`). Seluruh metrik (*Admission*, *Total Ticket*, *Max Capacity*, *Kapasitas %*) dihitung otomatis (*read-only*).
- **Searchable Dropdown Direktori Bioskop:** Penambahan lokasi aktif otomatis mengisi Kota, Jaringan, dan Zona Waktu tanpa ketik manual.

### 3. Direktori Bioskop & Arsip / Salin Jadwal
- **Direktori Bioskop:** Manajemen data master 500+ bioskop lengkap dengan Kota, Provinsi, Zona Waktu (`WIT`/`WITA`/`WIB`), Jaringan, dan Kapasitas Default.
- **Arsip & Salin Jadwal:** Ringkasan performa harian dengan tombol **Salin Jadwal** satu klik ke tanggal tayang berikutnya dalam keadaan bersih (*Show* 1–5 di-reset) serta tombol hapus massal per tanggal.

### 4. Kontrol Hak Akses Berbasis Role (RBAC — 2 Role Kontras)
Dilindungi oleh `RoleMiddleware` di sisi server maupun tampilan adaptif di UI:
- **`admin` (Admin Data Admission):** Akses operasional CRUD penuh pada seluruh modul.
- **`manajemen` (Manajemen):** Akses khusus **Mode Pemantauan (*Read-Only*)** pada Dashboard Eksekutif, rincian Live Tracking Harian, Arsip Laporan, dan Ekspor PDF. Seluruh aksi tulis (`POST`/`PUT`/`PATCH`/`DELETE`) serta menu direktori master otomatis disembunyikan dan diblokir dengan respons `403 Forbidden`.

---

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 12, Eloquent ORM
- **Database:** MySQL / MariaDB
- **Frontend:** Blade Templates, Tailwind CSS, Vanilla JavaScript (Fetch API), Plus Jakarta Sans
- **Visualisasi & UI Components:** Chart.js 4, Tom Select
- **Pelaporan:** `barryvdh/laravel-dompdf`

---

## Instalasi Lokal

```bash
# 1. Clone repository
git clone https://github.com/Egi19/cinematrack.git
cd cinematrack

# 2. Install dependensi PHP
composer install

# 3. Salin file konfigurasi environment & buat APP_KEY
cp .env.example .env
php artisan key:generate

# 4. Atur koneksi database MySQL pada file .env
#    DB_CONNECTION=mysql
#    DB_DATABASE=bioskop_monitor
#    DB_USERNAME=root
#    DB_PASSWORD=

# 5. Jalankan migrasi & seeder awal (database bersih — hanya membuat 2 akun demo)
php artisan migrate --seed

# 6. Jalankan server pengembangan
php artisan serve
```

Buka aplikasi di `http://127.0.0.1:8000`. Database awal sengaja dibuat **kosong (bersih)** tanpa data internal perusahaan; Anda dapat langsung login sebagai **Admin Data Admission** untuk menambahkan Film, Direktori Bioskop, dan jadwal Live Tracking Harian.

### Akun Uji Coba Default

| Role | Label UI | Email / Username | Password |
| :--- | :--- | :--- | :--- |
| `admin` | Admin Data Admission (Full CRUD) | `admin@cinematrack.id` | `password` |
| `manajemen` | Manajemen (Read-Only) | `manajemen@cinematrack.id` | `password` |

---

## Lisensi

Proyek ini dikembangkan sebagai aplikasi portofolio sistem pemantauan operasional dan analitik perfilman.
