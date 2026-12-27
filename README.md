# BouquetStore — Web E-Commerce & Custom Bouquet Builder

Aplikasi web e-commerce untuk toko buket berbasis **PHP 8+ Native MVC** dan **MariaDB / MySQL** yang menggabungkan pemesanan **buket jadi (katalog)** dan **custom buket sesuai budget**, terintegrasi dengan pembayaran **QRIS Statis (skema DP bertingkat/persentase/tetap)**, konfirmasi pesanan otomatis ke **WhatsApp**, manajemen stok barang & bahan, akuntansi bulanan, CRM, serta cetak struk thermal Bluetooth (ESC/POS).

---

## Fitur Utama

### 1. Storefront Pelanggan
- **Katalog Buket Jadi (`/`)**: Filter kategori, pencarian produk, pengurutan harga, modal detail produk, dan validasi stok secara real-time.
- **Custom Bouquet Builder (`/custom-bouquet`)**: Pelanggan memilih target budget (preset atau nominal bebas), ukuran buket, jenis buket, item isian dengan kapasitas slot & cek stok bahan, model & warna wrapping, serta add-ons dengan indikator progress bar budget.
- **Keranjang & Checkout (`/checkout`)**: Mendukung gabungan item buket jadi dan buket custom, validasi kode voucher, perhitungan DP atau Lunas otomatis, tampilan QRIS Statis toko + tombol salin nominal, **upload bukti pembayaran QRIS (gambar)** yang tersimpan ke server (`public/uploads/proofs/`), serta pengalihan pesan terformat ke WhatsApp toko.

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
- **Bot Telegram & Jadwal Otomatis (`/bots`)**: Monitoring status kesehatan bot (`getMe`), tambah/edit bot untuk **Backup Database (`.sql.gz`)** maupun **Rekap Pesanan Belum Selesai**, atur jam kirim harian (`HH:MM WIB`), ambil `chat_id` via `getUpdates`, uji kirim langsung, dan lihat riwayat log eksekusi.
- **Kontrol Versi Aplikasi & Server (`/system`)**: Informasi versi aplikasi (`config/version.php`), cek pembaruan commit terbaru dari GitHub beserta tombol **Update Aplikasi Sekarang** (unduh arsip kode terbaru dari GitHub, auto-migrate DB, & reset OPcache tanpa terminal), kontrol **Mode Pemeliharaan (Maintenance Mode)** untuk storefront, sinkronisasi skema database, pembersihan cache/sesi lama, serta monitoring kesehatan server aplikasi & server database.

### 3. Setup Wizard & Keamanan
- **Installer Web (`/install`)**: Wizard 4 tahap (cek layanan PHP & MySQL, buat & import database `schema.sql`, isi profil toko, dan buat akun owner). Setelah selesai, installer otomatis terkunci melalui `storage/installed.lock`.
- **Keamanan Bawaan**: CSRF protection, file-based Rate Limiting (`storage/ratelimit/`), Security Headers (`X-Frame-Options`, `X-Content-Type-Options`, `CSP`), Payload Guard (batas 1 MB), Session hardening (`HttpOnly`, `SameSite=Lax`, idle timeout 2 jam), serta proteksi `.htaccess` untuk folder internal dan `public/uploads/`.

---

## Arsitektur Docker (Server Aplikasi, Database, & Backup Terpisah)

Deployment Docker dipisahkan menjadi **3 stack independen**:
1. **Database Server (`docker-compose.db.yml`)** — Menjalankan `mariadb:10.11` (`bouquetstore-db`) dengan named volume persisten `bouquetstore_db_data` dan network `bouquetstore_net`.
2. **Application Server (`docker-compose.app.yml`)** — Menjalankan `php:8.2-apache` (`bouquetstore-app`) dengan named volume `bouquetstore_app_uploads` & `bouquetstore_app_storage`.
3. **Database Backup & Order Recap Worker (`docker-compose.backup.yml`)** — Menjalankan container scheduler cron ringan (`bouquetstore-db-backup`) yang memantau status bot dan mengeksekusi jadwal harian **Backup Database (`.sql.gz`)** serta **Rekap Pesanan Belum Selesai** ke **Telegram** sesuai jam yang dikonfigurasi di Panel Admin (`telegram_bots`).

Karena masing-masing berada di file Compose dan container terpisah:
- Jika container **aplikasi atau backup crash, di-restart, di-rebuild, atau dihentikan**, **container database tetap berjalan tanpa terdampak**.
- Anda juga dapat memindahkan database ke VPS lain cukup dengan mengubah `DB_HOST` di `.env`.

---

## Struktur Direktori

```text
BouquetStore/
├── app/
│   ├── Controllers/            # Controller Storefront, Installer, Admin/*, dan Api/*
│   ├── Core/                   # Autoloader, AppUrl, Auth, Controller, Database, Model, Request, Response, Router, View
│   ├── Middlewares/            # AdminAuth, Csrf, Guest, InstallGuard, PayloadGuard, RateLimit, SecurityHeaders
│   ├── Models/                 # Model PDO dengan pagination (termasuk TelegramBotModel)
│   ├── Services/               # AppStateService, InstallService, InventoryService, OrderRecapService, PricingService, SchemaMigrator, SystemControlService, TelegramBotService
│   └── Views/                  # Template HTML/PHP (storefront, admin, install, layouts)
├── config/
│   ├── app.php                 # Pengaturan environment, timezone, base_url, admin_path/admin_host
│   ├── database.php            # Membaca env DB_* (atau ditulis oleh /install)
│   ├── version.php             # Metadata versi aplikasi, tanggal rilis, & repo GitHub
│   └── apache-vhost-example.conf
├── database/
│   ├── schema.sql              # Skema lengkap tabel MySQL/MariaDB
│   └── seed.sql                # Template master opsional (DP tier, kategori, budget, grup custom)
├── docker/
│   ├── apache/000-default.conf # VirtualHost Apache dengan DocumentRoot /var/www/html/public
│   ├── backup/                 # Dockerfile, entrypoint cron, & skrip backup ke Telegram
│   ├── php/php.ini             # Konfigurasi PHP produksi & OPcache
│   └── entrypoint.sh           # Inisialisasi permission folder storage & uploads
├── docs/                       # Dokumentasi BRD, PRD, dan arsitektur MVC
├── public/
│   ├── assets/                 # CSS cetak & JavaScript (app-store.js, tailwind-config.js)
│   ├── uploads/                # Lokasi file produk & bukti pembayaran (eksekusi PHP dinonaktifkan)
│   ├── .htaccess
│   └── index.php               # Front Controller
├── routes/
│   └── web.php                 # Definisi seluruh route web & API v1
├── storage/
│   ├── ratelimit/              # Penyimpanan counter rate limiter
│   └── sessions/               # Penyimpanan sesi PHP
├── .dockerignore
├── .env.example
├── .htaccess
├── Dockerfile
├── docker-compose.app.yml      # Stack server aplikasi (terpisah)
├── docker-compose.backup.yml   # Stack service backup otomatis ke Telegram (terpisah)
└── docker-compose.db.yml       # Stack server database (terpisah)
```

---

## Panduan Deploy di VPS dengan Docker

> Lihat panduan lengkap step-by-step (persiapan VPS, firewall UFW, Docker, setting DNS domain, Nginx/Caddy + SSL HTTPS, pemisahan subdomain admin, hingga troubleshooting) di **[docs/DEPLOY_VPS.md](docs/DEPLOY_VPS.md)**.

### Prasyarat
- Docker Engine & Docker Compose plugin (`docker compose version`) terpasang di VPS.

### 1. Clone Repositori & Siapkan `.env`
```bash
git clone https://github.com/rizqidwi/bouquete_store.git
cd bouquete_store
cp .env.example .env
```
Edit `.env` dan ganti `DB_PASSWORD` serta `DB_ROOT_PASSWORD` dengan password yang kuat.

### 2. Jalankan Server Database (Stack Terpisah)
```bash
docker compose -f docker-compose.db.yml up -d
```
Pastikan status container database sudah `healthy`:
```bash
docker compose -f docker-compose.db.yml ps
```

### 3. Build & Jalankan Server Aplikasi (Stack Terpisah)
```bash
docker compose -f docker-compose.app.yml up -d --build
```
Aplikasi akan berjalan di port custom `APP_PORT` (default `18080` pada `127.0.0.1`) untuk diarahkan melalui Reverse Proxy Nginx/Caddy ke domain (`80/443`). Jika memakai port forwarding langsung dari panel VPS, set `APP_BIND_IP=0.0.0.0` dan `APP_PORT=<port_vps>` di `.env`.

> **Catatan jika DB berada di VPS berbeda:** Buat network Docker terlebih dahulu di VPS aplikasi (`docker network create bouquetstore_net`), isi `DB_HOST` di `.env` dengan IP/hostname VPS database, lalu jalankan langkah 3 saja.

### 4. Jalankan Setup Wizard (`/install`)
1. Buka `https://domainanda.com/install` melalui domain Anda (setelah Nginx/Caddy aktif).
2. **Tahap 1**: Host (`bouquetstore-db`), Port (`3306`), User, dan Password sudah terisi otomatis dari `.env`. Klik **Lanjut ke Tahap 2**.
3. **Tahap 2**: Klik **Buat Database & Import Sekarang** (centang opsi template master awal bila ingin langsung mengisi kategori, preset budget, dan grup opsi custom default).
4. **Tahap 3**: Lengkapi nama toko, nomor WhatsApp penerima order, jam operasional, nama merchant QRIS, dan warna tema awal.
5. **Tahap 4**: Buat akun admin/owner. Setelah selesai, `storage/installed.lock` dibuat di volume persisten dan halaman `/install` otomatis terkunci.

### 5. Reverse Proxy & HTTPS (Disarankan di VPS)
Arahkan domain HTTPS Anda (misal dengan Nginx atau Caddy) ke `http://127.0.0.1:18080` (sesuai `APP_PORT` di `.env`) dengan meneruskan header `Host` dan `X-Forwarded-Proto`:
```nginx
server {
    listen 443 ssl http2;
    server_name domainanda.com;

    # ssl_certificate ...;
    # ssl_certificate_key ...;

    client_max_body_size 2M;

    location / {
        proxy_pass http://127.0.0.1:18080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```
> HTTPS dibutuhkan agar fitur **Web Bluetooth API** untuk cetak struk thermal dan flag cookie `Secure` berjalan optimal.

### 6. Aktifkan Service Backup Database & Rekap Pesanan Otomatis ke Telegram
Service worker berjalan di container terpisah (`docker-compose.backup.yml`) dan membaca konfigurasi bot serta **jam kirim harian (`HH:MM WIB`)** langsung dari menu **Bot Telegram (`/portal-admin/bots`)** di database.

1. **Jalankan service worker/scheduler:**
   ```bash
   docker compose -f docker-compose.backup.yml up -d --build
   ```
2. **Konfigurasi Bot di Panel Admin (`/portal-admin/bots`):**
   - Klik **+ Tambah Bot Telegram** dan pilih preset **Bot Backup Database** atau **Bot Rekap Pesanan**.
   - Masukkan **Token Bot** dari `@BotFather`, lalu kirim pesan `/start` ke bot tersebut di Telegram dan klik **Ambil Chat ID dari Bot**.
   - Tentukan **Jam Kirim Harian (WIB)** masing-masing bot (misal `02:00` untuk Backup DB dan `08:00` / `20:00` untuk Rekap Pesanan Belum Selesai).
   - Klik **Simpan & Cek Koneksi**, lalu Anda dapat memantau status aktif (`OK`/`ERROR`), riwayat eksekusi, atau menekan **Kirim Sekarang** untuk uji coba langsung.
3. **Cek log scheduler:**
   ```bash
   docker compose -f docker-compose.backup.yml logs -f db-backup
   ```

---

## Operasi Harian Docker (Maintenance Terpisah)

- **Update / Rebuild Aplikasi tanpa menyentuh Database:**
  *(Opsional: aktifkan **Mode Pemeliharaan** di `/portal-admin/system` sebelum rebuild, lalu matikan kembali setelah selesai)*
  ```bash
  git pull origin main
  APP_GIT_COMMIT=$(git rev-parse --short HEAD) docker compose -f docker-compose.app.yml up -d --build
  ```
- **Restart Aplikasi saja (DB tetap hidup):**
  ```bash
  docker compose -f docker-compose.app.yml restart app
  ```
- **Cek Log Aplikasi / Database / Backup:**
  ```bash
  docker compose -f docker-compose.app.yml logs -f app
  docker compose -f docker-compose.db.yml logs -f db
  docker compose -f docker-compose.backup.yml logs -f db-backup
  ```
- **Restore Database dari File `.sql.gz`:**
  ```bash
  gunzip -c backup_file.sql.gz | docker exec -i bouquetstore-db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'
  ```

---

## Konfigurasi Tambahan (`config/app.php`)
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
| `GET` / `POST` | `/api/v1/bots` | Admin (CSRF) | Daftar, tambah, & edit konfigurasi Bot Telegram |
| `POST` | `/api/v1/bots/check-all` | Admin (CSRF) | Cek kesehatan (`getMe`) seluruh bot aktif |
| `POST` | `/api/v1/bots/discover-chats` | Admin (CSRF) | Ambil daftar `chat_id` dari `getUpdates` bot |
| `POST` | `/api/v1/bots/{id}/check` | Admin (CSRF) | Cek kesehatan satu bot |
| `POST` | `/api/v1/bots/{id}/run` | Admin (CSRF) | Uji kirim backup DB atau rekap pesanan sekarang |
| `POST` | `/api/v1/bots/{id}/delete` | Admin (CSRF) | Hapus konfigurasi bot |
| `GET` | `/api/v1/system/overview` | Admin | Status versi aplikasi, server PHP/Docker, DB, & worker |
| `POST` | `/api/v1/system/check-update` | Admin (CSRF) | Cek commit & versi terbaru dari repositori GitHub |
| `POST` | `/api/v1/system/apply-update` | Admin (CSRF) | Unduh & terapkan pembaruan aplikasi langsung dari GitHub + migrasi DB |
| `POST` | `/api/v1/system/maintenance` | Admin (CSRF) | Aktif/nonaktifkan Mode Pemeliharaan storefront |
| `POST` | `/api/v1/system/migrate` | Admin (CSRF) | Jalankan sinkronisasi skema database (`SchemaMigrator`) |
| `POST` | `/api/v1/system/clear-cache` | Admin (CSRF) | Bersihkan file rate-limit, sesi lama, & reset OPcache |
