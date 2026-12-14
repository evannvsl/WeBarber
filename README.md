# WebBarber

**WebBarber** adalah aplikasi web sistem reservasi barbershop yang dibangun sebagai **Proyek Akhir Mata Kuliah Pemrograman Web dan Basis Data**. Aplikasi ini memungkinkan customer memesan jadwal ke barber secara online, lengkap dengan manajemen layanan, jadwal, dan pembayaran.


## 👥 Anggota Kelompok

| No | Nama | NIM | Kelas |
|----|------|-----|-------|
| 1  | Evan Galang Wiryanto | 3337250146 | C |
| 2  | Robbi Muntaha Amali | 3337250048 | C |
| 3  | Fairuz Rasidin | 3337250152 | C |
| 4  | Rakha Ahmad Syahidan | 3337250138| A |
| 5  | Akbar Aridani Setiawan | 3337250148 | C |


## 🎥 Presentasi Kelompok

> **[Tonton di YouTube ]**
<br>Video Presentasi dapat diakses di **https://youtu.be/wFD34y1-Eic**

> **[Lihat Website ]**
<br>**https://webarber.biz.id**
---

## Fitur Utama

### Customer
- Registrasi dan login akun dengan verifikasi email
- Melihat daftar barber aktif dan layanan yang tersedia
- Membuat booking dengan memilih barber, layanan, tanggal, dan jam
- Pembayaran online via **Midtrans** (kartu kredit, transfer bank, QRIS, e-wallet)
- Riwayat booking beserta status pembayaran
- Batalkan booking yang belum diproses
- Edit profil, foto profil, dan ganti password

### Barber
- Dashboard dengan ringkasan booking hari ini
- Melihat jadwal kerja dan riwayat pelayanan

### Admin
- Dashboard statistik (total customer, barber, booking, pendapatan)
- Manajemen user (CRUD)
- Manajemen barber beserta jadwal kerja
- Manajemen layanan/servis dengan kategori
- Manajemen booking dan perubahan status
- Pencatatan pembayaran manual (cash, transfer, QRIS)
- Laporan pendapatan harian & bulanan

---

## Teknologi yang Digunakan

| Komponen | Teknologi |
|---|---|
| Backend Framework | Laravel 13 (PHP ^8.3) |
| Database | MySQL |
| Frontend | Blade Template + Tailwind CSS |
| Build Tool | Vite |
| Authentication | Laravel built-in Auth + Email Verification |
| Payment Gateway | Midtrans (Snap) |
| Package Manager | Composer + npm |

---

## Struktur Peran (Role)

Sistem menggunakan **single-table inheritance** pada tabel `users` dengan kolom `role`:

| Role | Akses |
|---|---|
| `admin` | Kelola semua data, lihat laporan, catat pembayaran |
| `barber` | Lihat jadwal dan booking yang ditugaskan |
| `customer` | Buat booking, bayar via Midtrans, lihat riwayat, kelola profil |

---

## Instalasi & Menjalankan Proyek

### Prasyarat
- PHP >= 8.3
- Composer
- MySQL
- Node.js & npm

### Langkah Instalasi

**1. Clone repositori**
```bash
git clone <url-repo>
cd webarber
```

**2. Install dependensi PHP**
```bash
composer install
```

**3. Install dependensi JavaScript**
```bash
npm install
```

**4. Salin dan konfigurasi environment**
```bash
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi di `.env`:
```env
DB_DATABASE=barberhub
DB_USERNAME=root
DB_PASSWORD=

# Konfigurasi Midtrans
MIDTRANS_SERVER_KEY=your-server-key
MIDTRANS_CLIENT_KEY=your-client-key
MIDTRANS_IS_PRODUCTION=false

# Konfigurasi Email (untuk verifikasi akun)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
```

**5. Jalankan migrasi database**
```bash
php artisan migrate
```

**6. Buat symlink storage**
```bash
php artisan storage:link
```

**7. Build asset frontend**
```bash
npm run dev
```

**8. Jalankan server**
```bash
php artisan serve
```

Aplikasi dapat diakses di **http://webarber.biz.id**


---

## Struktur Database

Aplikasi menggunakan 7 tabel utama:

```
users ──── barbers ──── barber_schedules
               │
          bookings ──── booking_details ──── services
               │
           payments
```

| Tabel | Fungsi |
|---|---|
| `users` | Semua pengguna (admin, barber, customer) |
| `barbers` | Profil dan status barber |
| `services` | Katalog layanan beserta harga, durasi, dan kategori |
| `barber_schedules` | Jadwal kerja barber per hari |
| `bookings` | Data reservasi customer |
| `booking_details` | Detail layanan per booking (snapshot harga) |
| `payments` | Pencatatan pembayaran (manual & Midtrans) |

Dokumentasi lengkap database tersedia di [`DATABASE.md`](DATABASE.md).

---

## Struktur Direktori Utama

```
webarber/
├── app/
│   ├── Http/Controllers/
│   │   ├── Admin/          # Controller untuk role admin
│   │   ├── Barber/         # Controller untuk role barber
│   │   └── Customer/       # Controller untuk role customer
│   └── Models/             # Eloquent models
├── database/
│   └── migrations/         # Skema database
├── resources/
│   └── views/
│       ├── admin/          # Halaman admin
│       ├── barber/         # Halaman barber
│       ├── customer/       # Halaman customer
│       ├── email/          # Template email verifikasi
│       ├── auth/           # Halaman login & register
│       └── layouts/        # Layout utama
└── routes/
    └── web.php             # Definisi semua route
```

## Lisensi

Proyek ini dibuat untuk keperluan akademik — Proyek Akhir Mata Kuliah Pemrograman Web dan Basis Data.
