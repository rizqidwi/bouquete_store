# BouquetStore — Web E-Commerce & Custom Bouquet Builder

Aplikasi web e-commerce untuk toko buket berbasis **PHP 8+ Native MVC** dan **MySQL / MariaDB** yang menggabungkan pemesanan **buket jadi (katalog)** dan **custom buket sesuai budget**, terintegrasi dengan pembayaran **QRIS Statis (skema DP bertingkat/persentase/tetap)**, konfirmasi pesanan otomatis ke **WhatsApp**, manajemen stok barang & bahan, akuntansi bulanan, CRM, serta cetak struk thermal Bluetooth (ESC/POS).

---

## Fitur Utama

### 1. Storefront Pelanggan
- **Katalog Buket Jadi (`/`)**: Filter kategori, pencarian produk, pengurutan harga, modal detail produk, dan validasi stok secara real-time.
- **Custom Bouquet Builder (`/custom-bouquet`)**: Pelanggan memilih target budget (preset atau nominal bebas), ukuran buket, jenis buket, item isian dengan kapasitas slot & cek stok bahan, model & warna wrapping, serta add-ons dengan indikator progress bar budget.
- **Keranjang & Checkout (`/checkout`)**: Mendukung gabungan item buket jadi dan buket custom, validasi kode voucher, perhitungan DP atau Lunas otomatis, tampilan QRIS Statis toko + tombol salin nominal, **upload bukti pembayaran QRIS (gambar)** yang tersimpan langsung ke server (`public/uploads/proofs/`), serta pengalihan pesan terformat ke WhatsApp toko.

### 2. Panel Admin (`/portal-admin`)
Path admin dapat dikonfigurasi di `config/app.php` (`admin_path` atau dipisah ke domain/subdomain khusus melalui `admin_host`).
- **Dashboard Operasional**: Ringkasan KPI pesanan, kalender jadwal produksi/pengambilan interaktif, agenda harian, dan komposisi penjualan.
- **Pemesanan & Verifikasi DP (`/orders`)**: Filter status/jenis pesanan, lihat bukti pembayaran yang diunggah pelanggan, verifikasi DP, pelunasan, dan cetak struk thermal Bluetooth (Web Bluetooth API ESC/POS 58mm/80mm + fallback Print Browser).
- **Stok Barang & Bahan (`/stock`)**: Manajemen stok bahan baku & buket jadi, stok minimum, HPP satuan, keterkaitan otomatis dengan item custom/produk katalog, dan riwayat mutasi stok.
- **Master Data & Custom (`/master`)**: Pengelolaan produk katalog, kategori, preset budget, grup custom, serta harga komponen berbasis ukuran.
- **Akuntansi & Keuangan (`/accounting`)**: Pencatatan transaksi kas masuk/keluar, laporan penjualan, arus kas pemasukan & pengeluaran, laporan kas bulanan, laporan laba rugi per bulan, dan export CSV.
- **CRM & Loyalitas (`/crm`)**: Profil pelanggan berbasis nomor WhatsApp, segmentasi otomatis (VIP, Repeat Buyer, Baru), pengingat momen penting & template follow-up WhatsApp, voucher promo, dan poin loyalitas.
- **Setup Toko & Tema (`/setup`)**: Profil toko, jam operasional, upload logo toko & logo struk, serta pengaturan warna tema (aksen, latar, dan card).
- **Konfigurasi DP & QRIS Statis (`/dp`)**: Mode DP `TIERED` (bertingkat berdasarkan range nominal), `PERCENT`, atau `FIXED`, batas nominal wajib lunas, opsi bayar lunas 100%, kode unik, dan upload gambar QRIS statis.

### 3. Setup Wizard & Keamanan
- **Installer Web (`/install`)**: Wizard 4 tahap (cek layanan PHP & MySQL, buat & import database `schema.sql`, isi profil toko, dan buat akun owner). Setelah selesai, installer otomatis terkunci melalui `storage/installed.lock`.
- **Keamanan Bawaan**: CSRF protection, file-based Rate Limiting (`storage/ratelimit/`), Security Headers (`X-Frame-Options`, `X-Content-Type-Options`, `CSP`), Payload Guard (batas 1 MB), Session hardening (`HttpOnly`, `SameSite=Lax`, idle timeout 2 jam), serta proteksi `.htaccess` untuk folder internal dan `public/uploads/`.

---

## Kebutuhan Sistem (Requirements)

- **PHP** >= 8.0 (ekstensi `pdo`, `pdo_mysql`, `mbstring`, `json`)
- **Database** MySQL 8.0+ atau MariaDB 10.4+
- **Web Server** Apache (dengan `mod_rewrite` aktif) atau Nginx

---

## Struktur Direktori

```text
BouquetStore/
├── app/
│   ├── Controllers/          # Controller Storefront, Installer, Admin/*, dan Api/*
│   ├── Core/                 # Autoloader, AppUrl, Auth, Controller, Database, Model, Request, Response, Router, View
│   ├── Middlewares/          # AdminAuth, Csrf, Guest, InstallGuard, PayloadGuard, RateLimit, SecurityHeaders
│   ├── Models/               # Model PDO dengan pagination
│   ├── Services/             # AppStateService, InstallService, InventoryService, PricingService, SchemaMigrator
│   └── Views/                # Template HTML/PHP (storefront, admin, install, layouts)
├── config/
│   ├── app.php               # Pengaturan environment, timezone, base_url, admin_path/admin_host
│   ├── database.php          # Kredensial database (diperbarui otomatis saat /install)
│   └── apache-vhost-example.conf
├── database/
│   ├── schema.sql            # Skema lengkap tabel MySQL/MariaDB
│   └── seed.sql              # Template master opsional (DP tier, kategori, budget, grup custom)
├── docs/                     # Dokumentasi BRD, PRD, dan arsitektur MVC
├── public/
│   ├── assets/               # CSS cetak & JavaScript (app-store.js, tailwind-config.js)
│   ├── uploads/              # Lokasi file produk & bukti pembayaran (eksekusi PHP dinonaktifkan)
│   ├── .htaccess
│   └── index.php             # Front Controller
├── routes/
│   └── web.php               # Definisi seluruh route web & API v1
├── storage/
│   ├── ratelimit/            # Penyimpanan counter rate limiter
│   └── sessions/             # Penyimpanan sesi PHP
└── .htaccess                 # Blokir akses folder internal & routing ke public/
```

---

## Panduan Instalasi & Deploy ke VPS

### 1. Upload / Clone Project ke VPS
```bash
git clone https://github.com/rizqidwi/bouquete_store.git
cd bouquete_store
```

### 2. Atur Hak Akses (Permissions)
Pastikan user web server (misal `www-data` pada Ubuntu/Debian) memiliki izin tulis ke folder `storage/`, `public/uploads/`, dan `config/database.php`:
```bash
sudo chown -R www-data:www-data storage public/uploads config/database.php
sudo chmod -R 775 storage public/uploads
sudo chmod 664 config/database.php
```

### 3. Konfigurasi Web Server

#### Opsi A: Apache
Arahkan `DocumentRoot` VirtualHost ke folder `public/` (atau root project jika memakai `.htaccess` root) dan pastikan `AllowOverride All` serta `mod_rewrite` aktif:
```apache
<VirtualHost *:80>
    ServerName domainanda.com
    DocumentRoot /var/www/bouquete_store/public

    <Directory /var/www/bouquete_store/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
Aktifkan `mod_rewrite` bila belum:
```bash
sudo a2enmod rewrite && sudo systemctl reload apache2
```

#### Opsi B: Nginx + PHP-FPM
Arahkan `root` ke `/var/www/bouquete_store/public` dan teruskan request ke `index.php`:
```nginx
server {
    listen 80;
    server_name domainanda.com;
    root /var/www/bouquete_store/public;
    index index.php;

    client_max_body_size 2M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    location ^~ /uploads/ {
        location ~* \.(php|phtml|phar|pl|py|sh|cgi)$ {
            deny all;
        }
    }
}
```
> Disarankan menggunakan HTTPS (Let's Encrypt / Certbot) agar fitur **Web Bluetooth API** untuk cetak struk thermal dan cookie `Secure` berfungsi optimal.

### 4. Jalankan Setup Wizard (`/install`)
1. Buka `https://domainanda.com/install` melalui browser.
2. **Tahap 1**: Masukkan host, port, username, dan password MySQL VPS Anda, lalu lanjutkan.
3. **Tahap 2**: Tentukan nama database lalu klik **Buat Database & Import Sekarang** (centang opsi template master awal bila ingin langsung mengisi kategori, preset budget, dan grup opsi custom default).
4. **Tahap 3**: Lengkapi nama toko, nomor WhatsApp penerima order, jam operasional, nama merchant QRIS, dan warna tema awal.
5. **Tahap 4**: Buat akun admin/owner. Setelah selesai, file `storage/installed.lock` akan dibuat dan halaman `/install` otomatis terkunci.

### 5. Konfigurasi Tambahan (`config/app.php`)
- **Mode Produksi**: Secara default `env` bernilai `production` dan `debug` bernilai `false` (dapat diubah via environment variable `APP_ENV` / `APP_DEBUG`).
- **Path Admin Tersembunyi**: Ubah `'admin_path' => '/portal-admin'` jika ingin mengganti URL panel admin.
- **Pisah Subdomain Admin (Opsional)**: Isi `'admin_host' => 'admin.domainanda.com'` dan `'storefront_url' => 'https://domainanda.com/'` untuk memisahkan panel admin ke subdomain tersendiri.

---

## Ringkasan Endpoint API (`/api/v1`)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `GET` | `/api/v1/bootstrap` | Publik | Mengambil data setup toko, produk aktif, master custom, stok, dan voucher aktif |
| `POST` | `/api/v1/cart` | Publik (CSRF) | Sinkronisasi keranjang belanja ke session server |
| `POST` | `/api/v1/vouchers/validate` | Publik | Validasi kode voucher (periode, min. nominal, min. qty) |
| `POST` | `/api/v1/orders` | Publik (CSRF) | Membuat pesanan baru, menyimpan bukti pembayaran, menghitung DP, & memotong stok |
| `POST` | `/api/v1/admin/sync` | Admin (CSRF) | Sinkronisasi perubahan state admin ke database MySQL |
| `GET` | `/api/v1/orders` | Admin | Daftar pesanan terpaginasi |
| `POST` | `/api/v1/orders/{code}/verify-dp` | Admin (CSRF) | Verifikasi pembayaran DP pesanan |
| `GET` / `POST` | `/api/v1/stock` | Admin | Daftar & tambah item stok barang/bahan |
| `POST` | `/api/v1/stock/{id}/adjust` | Admin (CSRF) | Penyesuaian mutasi stok manual |
| `GET` | `/api/v1/customers` | Admin | Daftar pelanggan CRM |
| `GET` / `POST` | `/api/v1/vouchers` | Admin | Daftar & tambah voucher promo |
