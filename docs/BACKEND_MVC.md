# BouquetStore Backend — Native PHP 8 MVC

Struktur backend disiapkan menggunakan **PHP Native (tanpa framework eksternal)** dengan pola **MVC (Model-View-Controller)** dan **PDO** (`MySQL/MariaDB` atau `SQLite`).

## 1. Struktur Direktori

- `config/` — Konfigurasi aplikasi (`app.php`) dan koneksi database (`database.php`).
- `database/` — Skema DDL MySQL (`schema.sql`) dan data awal (`seed.sql`).
- `app/Core/` — Fondasi MVC: `Autoloader`, `Database`, `Router`, `Request`, `Response`, `View`, `Auth`, `Model`, `Controller`.
- `app/Services/` — Logika bisnis terpusat:
  - `PricingService`: perhitungan DP bertingkat/persentase/nominal tetap & validasi voucher (periode tanggal/waktu + minimal pembelian nominal & qty).
  - `InventoryService`: validasi stok barang/bahan dan pemotongan stok atomik saat pesanan custom/katalog dibuat.
- `app/Models/` — Layer akses data PDO lengkap dengan pagination (`Model::paginate`).
- `app/Controllers/` — Controller halaman Web (`StorefrontController`, `Admin\*`) dan endpoint JSON API (`Api\*`) untuk integrasi bertahap dari `preview/`.
- `app/Views/` — Template PHP dengan layout (`layouts/storefront.php`, `layouts/admin.php`) dan escaping `View::e()`.
- `routes/web.php` — Definisi route halaman web dan `/api/v1/*`.
- `public/` — Front controller (`index.php`), `.htaccess` mod_rewrite, dan folder `uploads/`.

## 2. Setup di XAMPP (Apache + MySQL/MariaDB)

1. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Buka `http://localhost/phpmyadmin`, lalu import:
   - `database/schema.sql`
   - `database/seed.sql`
3. Sesuaikan kredensial di `config/database.php` jika perlu (default XAMPP: host `127.0.0.1`, user `root`, password kosong, database `bouquetstore_db`).
4. Akses aplikasi MVC di:
   - Storefront: `http://localhost/BouquetStore/public/`
   - Login Admin: `http://localhost/BouquetStore/public/admin/login` (`admin@bouquetstore.id` / `admin123`)
   - API Bootstrap JSON: `http://localhost/BouquetStore/public/api/v1/bootstrap`

## 3. Daftar Endpoint API v1

- `GET /api/v1/bootstrap` — Mengambil setup toko + tema, produk, grup custom, stok, dan voucher.
- `POST /api/v1/vouchers/validate` — Validasi kode voucher (periode tanggal/waktu + minimal pembelian Rp & item).
- `POST /api/v1/orders` — Membuat pesanan baru + menghitung DP + validasi & pemotongan stok bahan/barang secara transaksional.
- `GET /api/v1/orders` *(admin)* — Daftar pesanan terpaginasi.
- `POST /api/v1/orders/{code}/verify-dp` *(admin)* — Verifikasi pembayaran DP.
- `GET /api/v1/stock`, `POST /api/v1/stock`, `POST /api/v1/stock/{id}/adjust` *(admin)* — Manajemen stok barang & bahan serta penyesuaian mutasi.
- `GET /api/v1/customers`, `GET /api/v1/vouchers`, `POST /api/v1/vouchers` *(admin)* — CRM pelanggan & voucher.
