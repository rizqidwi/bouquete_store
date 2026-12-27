# Product Requirements Document (PRD)
## BouquetStore — Web E-Commerce & Custom Bouquet Builder

**Versi:** 1.0  
**Tanggal:** 24 Desember 2026  
**Dokumen Terkait:** [BRD.md](file:///C:/xampp/htdocs/BouquetStore/docs/BRD.md) | [rencana.txt](file:///C:/xampp/htdocs/BouquetStore/docs/rencana.txt)

---

## 1. Gambaran Produk & Persona Pengguna

### 1.1 Visi Produk
Menghadirkan aplikasi web pemesanan buket yang intuitif bagi pembeli untuk memesan **buket jadi** maupun meracik **buket custom sesuai budget**, sekaligus memudahkan admin mengelola **master data fleksibel, setup toko, konfigurasi DP QRIS statis, konfirmasi WhatsApp, dan cetak struk thermal Bluetooth**.

### 1.2 Persona Pengguna
1. **Rina (Pembeli / Customer — 22 tahun):** Membeli hadiah wisuda lewat HP. Punya budget maksimal Rp 150.000, ingin pilih sendiri ukuran, isi snack/bunga, warna wrapping, dan kartu ucapan, lalu bayar DP via QRIS dan kirim pesanan ke WA toko.
2. **Dina (Owner / Admin Toko — 29 tahun):** Mengatur harga isian, menambah add-ons musiman, mengubah persentase DP saat peak season (misal wisuda/Valentine), mengecek bukti bayar QRIS, dan memperbarui gambar QRIS statis.
3. **Budi (Kasir / Florist — 24 tahun):** Melihat antrean order yang sudah terverifikasi DP, membaca detail racikan custom, dan mencetak struk ukuran 58mm ke printer thermal Bluetooth.

---

## 2. Arsitektur Informasi (Sitemap)

```mermaid
flowchart LR
    Root["BouquetStore Web App"] --> Store["Storefront (Pelanggan)"]
    Root --> Admin["Admin Panel (Owner & Kasir)"]

    Store --> S1["Beranda & Katalog Buket Jadi"]
    Store --> S2["Custom Bouquet Builder (Sesuai Budget)"]
    Store --> S3["Keranjang Belanja"]
    Store --> S4["Checkout, QRIS Statis & DP"]
    Store --> S5["Halaman Sukses & Kirim ke WhatsApp"]
    Store --> S6["Cek Status Pesanan"]

    Admin --> A1["Dashboard & Daftar Pesanan"]
    Admin --> A2["Verifikasi DP & Cetak Struk Bluetooth"]
    Admin --> A3["Manajemen Produk Buket Jadi"]
    Admin --> A4["Master Data & Konfigurasi Custom"]
    Admin --> A5["Setup Toko & Konfigurasi DP"]
```

---

## 3. Kebutuhan Fungsional (Functional Requirements)

### FR-01: Pemesanan Langsung Buket Jadi (Katalog Produk)
- **Deskripsi:** Pembeli dapat melihat daftar buket siap pesan yang telah dibuat toko, memfilter berdasarkan kategori (Fresh Flower, Snack, Money Bouquet, Artificial, Dried Flower, dll.), mencari berdasarkan nama/harga, melihat detail produk (galeri foto, deskripsi, ukuran, isi default, estimasi waktu pengerjaan), dan menambahkan ke keranjang.
- **Acceptance Criteria:**
  - Katalog menampilkan foto, nama produk, kategori, badge (Best Seller / Ready / Pre-Order), harga, dan tombol aksi cepat.
  - Pembeli dapat menambahkan catatan singkat (misal isi kartu ucapan) langsung pada item buket jadi sebelum masuk keranjang.
  - Produk dengan status *Nonaktif / Habis* tidak dapat di-checkout.

---

### FR-02: Pemesanan Custom Buket Sesuai Budget (Custom Bouquet Builder)
- **Deskripsi:** Pembeli dapat merancang buket secara bertahap dan melihat perhitungan biaya serta kecocokan terhadap budget secara real-time.
- **Tahapan / Input Custom Builder:**
  1. **Target Budget:** Pembeli memilih preset budget (misal Rp 50rb, Rp 100rb, Rp 150rb, Rp 250rb, Rp 500rb) atau mengetik nominal budget sendiri.
  2. **Ukuran Buket:** Contoh: *Mini, Small (S), Medium (M), Large (L), Extra Large (XL)*. Tiap ukuran memiliki harga dasar jasa rangkai, kapasitas item minimum/maksimum, dan daftar jenis/wrapping yang kompatibel.
  3. **Jenis Buket:** Contoh: *Fresh Flower, Artificial Flower, Snack Bouquet, Money Bouquet, Mix / Custom*. Pemilihan jenis akan memfilter daftar *Isi Buket* yang tersedia sesuai konfigurasi admin.
  4. **Isi Buket (Multi-item & Kuantitas):** Pembeli memilih satu atau beberapa item isian (misal: Mawar Merah x3, Baby Breath x1, SilverQueen x2, Uang Pecahan Jasa Lipat x10) beserta kuantitasnya. Sistem memvalidasi agar jumlah slot/item sesuai kapasitas ukuran yang dipilih.
  5. **Wrapping (Warna & Model):**
     - **Model Wrapping:** Contoh: *Korean Style, Round Classic, Rustic Kraft, Transparent Box/Bag, Cascade*. Model dapat memiliki biaya tambahan berbeda tergantung ukuran buket.
     - **Warna Wrapping:** Contoh: *Dusty Pink, Sage Green, Cream Ivory, Midnight Black, Lilac, Gold, Transparan* (dapat memilih kombinasi 1–2 warna jika diizinkan konfigurasi).
  6. **Add-ons (Opsional):** Contoh: *Kartu Ucapan Custom, Lampu LED, Pita Satin Ekstra, Boneka Mini, Topper Acrylic "Happy Graduation", Paperbag Eksklusif*.
  7. **Catatan Tambahan & Teks Kartu Ucapan:** Input teks bebas untuk florist.
- **Budget Feedback Engine:**
  - Menampilkan panel ringkasan sticky/real-time: **Target Budget**, **Total Estimasi Saat Ini**, **Selisih (Sisa Budget / Melebihi Budget)**, dan progress bar visual (hijau jika ≤ budget, kuning jika mendekati, merah jika melebihi budget).
  - Tombol **"Sesuaikan Otomatis / Rekomendasi"** (opsional nice-to-have) atau indikator jelas jika item melebihi budget agar pembeli tetap bebas lanjut atau mengurangi item.
- **Acceptance Criteria:**
  - Perubahan pada ukuran, jenis, kuantitas isi, warna/model wrapping, atau add-ons langsung memperbarui total harga dalam < 100ms.
  - Tidak dapat menambahkan buket custom ke keranjang jika komponen wajib (Ukuran, Jenis, minimal 1 Isi sesuai aturan, Model & Warna Wrapping) belum dipilih.

---

### FR-03: Keranjang Belanja (Hybrid Ready-Made + Custom)
- **Deskripsi:** Menampung satu atau lebih item baik dari katalog **Buket Jadi** maupun **Buket Custom** dalam satu keranjang.
- **Acceptance Criteria:**
  - Setiap item custom menampilkan ringkasan lengkap (Budget target, Ukuran, Jenis, Daftar Isi & Qty, Model & Warna Wrapping, Add-ons, Catatan).
  - Pembeli dapat mengubah jumlah (untuk buket jadi/custom identik), atau menghapus item.

---

### FR-04: Pembayaran QRIS Statis & Konfigurasi Down Payment (DP) Fleksibel
- **Deskripsi:** Saat checkout, pembeli wajib melakukan pembayaran awal minimal sebesar DP sesuai konfigurasi toko menggunakan QRIS Statis.
- **Mekanisme Perhitungan DP (mengikuti Konfigurasi DP):**
  - **Mode Bertingkat / Range Nominal (`TIERED`):** Admin dapat menyusun beberapa rentang total belanja dengan besaran DP berbeda, misalnya:
    - Range `Rp 100.000 – Rp 200.000` → DP `50%`
    - Range `Rp 200.001 – Rp 500.000` → DP `75%`
    - Range `> Rp 500.000` → DP `75%` (atau nominal tetap `Rp X`)
  - **Mode Persentase Flat (`PERCENT`):** `DP = round_up(Total * Persen_DP / 100)` untuk semua total belanja.
  - **Mode Nominal Tetap (`FIXED`):** `DP = min(Total, Nominal_Tetap_DP)`.
  - **Aturan Batas Minimum DP:** Jika `Total <= Batas_Wajib_Lunas` (misal ≤ Rp 99.999), sistem otomatis mewajibkan pembayaran **100% (Lunas)**.
  - **Opsi Bayar Lunas:** Pembeli dapat memilih radio button **"Bayar DP Minimal"** atau **"Bayar Lunas 100%"** (jika toko mengaktifkan opsi lunas).
  - **Kode Unik (Opsional):** Jika diaktifkan di Setup Toko, sistem menambahkan kode unik 3 digit (Rp 1–999) pada nominal transfer DP agar admin mudah mencocokkan mutasi QRIS statis.
- **Alur Pembayaran QRIS Statis:**
  1. Pembeli mengisi data pemesan: Nama, No. WhatsApp, Metode Pengambilan (*Ambil di Toko* / *Dikirim Kurir*), Alamat Kirim (jika kurir), Tanggal & Jam Ambil/Kirim.
  2. Sistem menampilkan **Gambar QRIS Statis** toko (dari Setup Toko) + tombol download QRIS, **Nominal Exact DP yang harus ditransfer** + tombol copy nominal, serta info **Sisa Pelunasan**.
  3. Pembeli mengunggah **Bukti Pembayaran QRIS** (JPG/PNG/WEBP, maks. 5 MB) beserta nama pengirim / jam transfer (opsional).
- **Acceptance Criteria:**
  - Checkout tidak dapat diselesaikan sebelum bukti pembayaran DP diunggah (selama aturan wajib DP aktif).
  - Sistem menampilkan rincian jelas: `Total Pesanan`, `Nominal DP Dibayar`, dan `Sisa Tagihan Saat Pengambilan/Pengiriman`.

---

### FR-05: Pengiriman Pesanan ke WhatsApp Toko
- **Deskripsi:** Setelah pembeli menekan **"Konfirmasi Pesanan & Kirim ke WhatsApp"**, sistem menyimpan pesanan ke database terlebih dahulu dengan nomor invoice unik, lalu membuka aplikasi/web WhatsApp menuju nomor admin toko dengan pesan terformat otomatis.
- **Format Pesan WhatsApp Otomatis:**
  ```text
  Halo *{NAMA_TOKO}*, saya ingin konfirmasi pesanan baru:
  
  *No. Order:* {ORDER_CODE}
  *Nama:* {CUSTOMER_NAME}
  *No. WA:* {CUSTOMER_WA}
  *Pengambilan:* {PICKUP_OR_DELIVERY} ({DATE_TIME})
  
  *Detail Pesanan:*
  1. [CUSTOM] Buket {UKURAN} - {JENIS} (Budget: Rp {BUDGET})
     - Isi: {DAFTAR_ISI}
     - Wrapping: {MODEL_WRAPPING} ({WARNA_WRAPPING})
     - Add-ons: {ADDONS}
     - Kartu Ucapan: "{GREETING_CARD}"
     - Subtotal: Rp {SUBTOTAL}
  
  *Total Belanja:* Rp {GRAND_TOTAL}
  *Pembayaran DP ({DP_LABEL}):* Rp {DP_AMOUNT} (QRIS Statis - Bukti sudah diupload di web)
  *Sisa Pelunasan:* Rp {REMAINING_AMOUNT}
  
  Mohon dicek & diproses ya kak. Terima kasih!
  ```
- **Acceptance Criteria:**
  - Nomor tujuan diambil otomatis dari konfigurasi nomor WhatsApp di **Setup Toko** (format internasional `628...`).
  - Menyediakan tombol salin teks pesan jika browser memblokir pop-up redirect ke `wa.me`.

---

### FR-06: Admin — Setup Toko & Konfigurasi DP (Menu Terpisah)
- **Deskripsi:** Pengaturan dipisah menjadi dua menu khusus agar lebih fokus:
  1. **Setup Toko (Identitas, Logo, Tema Warna & Struk):**
     - **Profil Toko:** Nama Toko, Tagline, Alamat Lengkap, Nomor WhatsApp Order (`628...`), Jam Operasional.
     - **Logo Toko:** Upload logo toko (`JPG`/`PNG`/`WEBP`) untuk ditampilkan di header website customer, sidebar admin, dan halaman login (fallback ke monogram inisial jika belum diunggah).
     - **Tema & Warna Website:** Pemilihan preset tema cepat atau custom color picker untuk **Warna Utama** (tombol, badge, aksen) dan **Warna Latar Halaman**, diterapkan secara instan ke seluruh halaman customer & admin.
     - **Pengaturan Struk Thermal:** Lebar kertas default (`58mm` / `80mm`) dan teks catatan footer struk.
  2. **Konfigurasi DP & QRIS Statis:**
     - **Aturan DP:** Toggle Wajib DP (`Aktif` / `Nonaktif`), Mode DP (`Range Nominal Bertingkat`, `Persentase Flat`, atau `Nominal Tetap`), builder aturan range (`minTotal`, `maxTotal`, tipe `%`/`Rp`, nilai), batas maksimal order wajib lunas, izin pilih lunas 100%, opsi kode unik 3 digit, dan simulator hitung DP.
     - **QRIS Statis:** Nama Merchant QRIS dan upload/ganti gambar QRIS Statis toko.

---

### FR-07: Admin — Menu Konfigurasi & Master Data Custom (Menu Tree & Grup Fleksibel)
- **Deskripsi:** Menu berbentuk *tree explorer* agar pemilik toko bebas mengatur produk buket jadi maupun seluruh komponen buket custom tanpa batasan kategori tetap.
- **Modul Master Data:**
  1. **Produk Buket Jadi (`products`):** Tambah, lihat detail, edit, unggah foto produk, ubah status aktif/nonaktif, dan hapus.
  2. **Grup Custom Dinamis (`custom_groups`):** Bawaan terdiri dari *Ukuran Buket*, *Jenis Buket*, *Isi Buket & Stok*, *Model Wrapping*, *Warna Wrapping*, dan *Add-ons & Pelengkap*. Penjual dapat menambah grup custom baru apa saja (misal: *Pita & Aksen*, *Balon Foil*, *Parfum Bunga*), memilih tipe interaksi (`SINGLE`, `MULTI_QTY`, `MULTI_CHECK`, `COLOR_SWATCH`), dan menentukan sifat wajib/opsional.
  3. **Item Custom & Skema Harga (`custom_items` & `custom_item_size_prices`):**
     - Setiap item dapat menggunakan **Harga Flat** (`FLAT`) atau **Harga Berdasarkan Ukuran Buket** (`BY_SIZE`, contoh: Lampu LED atau Paperbag berbeda harga untuk Mini, S, M, L).
     - Item mendukung status stok (`Tersedia` / `Habis`), bobot slot (khusus `MULTI_QTY`), kode warna hex (khusus `COLOR_SWATCH`), serta relasi filter ke grup induk (misal Isi Buket terfilter oleh Jenis Buket).
  4. **Konfigurasi Preset & Aturan Custom (`custom_rules`):**
     - Preset pilihan budget cepat (misal: `Rp 75.000`, `Rp 100.000`, `Rp 150.000`, `Rp 250.000`, `Rp 500.000`).
     - Maksimal jumlah warna wrapping yang boleh dipilih (misal 1 atau 2 warna kombinasi).
     - Urutan tampil (*sort order*) tiap grup di halaman Custom Builder.

---

### FR-08: Admin — Manajemen Pesanan & Verifikasi DP
- **Deskripsi:** Mengelola siklus hidup pesanan mulai dari order masuk hingga selesai.
- **Status Pesanan:**
  1. `MENUNGGU_VERIFIKASI_DP` (baru masuk + bukti bayar QRIS diunggah)
  2. `DP_TERVERIFIKASI` (admin sudah cek mutasi QRIS valid)
  3. `SEDANG_DIRANGKAI` (dikerjakan florist)
  4. `SIAP_DIAMBIL_DIKIRIM` (selesai dirangkai)
  5. `LUNAS_SELESAI` (sisa tagihan dibayar & barang diterima pembeli)
  6. `DIBATALKAN` / `DP_DITOLAK`
- **Fitur Admin Dashboard & Pemesanan:**
  - **Dashboard Kalender Produksi:** Tampilan kalender bulanan (ala Google Calendar) menampilkan jadwal pesanan per tanggal, panel agenda harian, KPI pesanan masuk/selesai, serta ringkasan penjualan *Custom* vs *Produk Jadi*.
  - **Tabel Pemesanan:** Filter berdasarkan jenis pesanan (**Semua / Pesanan Custom / Pesanan Produk Jadi**), status pembayaran, pencarian kode/nama, verifikasi DP, pelunasan, serta pop-up modal **"Cetak Struk Bluetooth"**.

---

### FR-09: Cetak Struk Menggunakan Printer Bluetooth
- **Deskripsi:** Mencetak struk order ke printer thermal Bluetooth (58mm atau 80mm) langsung dari panel admin.
- **Mekanisme Teknis:**
  - **Metode Utama (Web Bluetooth API):**
    - Tombol **"Hubungkan Printer Bluetooth"** memanggil `navigator.bluetooth.requestDevice()` (mencari service UUID printer thermal standar atau `acceptAllDevices` dengan filter karakteristik GATT write).
    - Mengirim byte stream berformat **ESC/POS** (perintah init `ESC @`, align center/left/right, bold, ukuran font, garis pemisah `- - -`, feed & cut).
    - Menyimpan ID/nama device terakhir agar mudah reconnect.
  - **Metode Fallback (Universal):**
    - Jika browser tidak mendukung Web Bluetooth (misal iOS Safari atau desktop tanpa adapter BT), tampilkan **Thermal Receipt Print Preview (58mm / 80mm)** menggunakan `@media print` atau tautan intent **RawBT** (untuk Android).
- **Isi Wajib Struk:**
  - Header: Nama Toko, Alamat, No. WA/Telp
  - Metadata: No. Order, Tanggal Order, Jadwal Ambil/Kirim, Nama Pemesan, No. WA Pemesan
  - Daftar Item:
    - Jika **Buket Jadi**: Nama Produk, Qty, Harga, Catatan
    - Jika **Buket Custom**: Label `[CUSTOM]`, Ukuran, Jenis, Daftar Isi & Qty, Model & Warna Wrapping, Add-ons, Isi Kartu Ucapan
  - Ringkasan Pembayaran: Subtotal, Total Belanja, DP Dibayar (QRIS + Status), **Sisa Pelunasan** (dicetak bold besar)
  - Footer: Ucapan terima kasih dari Setup Toko.

---

### FR-10: Admin — Akuntansi & Laporan Keuangan Bulanan
- **Deskripsi:** Modul pembukuan operasional toko yang menyatukan pemasukan otomatis dari pembayaran DP/pelunasan order dengan pencatatan kas manual (modal, pembelian bahan baku, wrapping, operasional) untuk membentuk laporan keuangan bulanan.
- **Submenu Akuntansi:**
  1. **Transaksi Kas:** Input transaksi kas masuk/keluar manual dengan klasifikasi pos Laba Rugi (`HPP`, `OPEX`, `OTHER_INCOME`, `CAPITAL`), akun kas (`Kas Toko` / `QRIS / Bank`), dan daftar buku kas bulanan.
  2. **Laporan Penjualan:** Rekap total omzet penjualan per bulan (rincian *Buket Jadi* vs *Custom*, kas diterima, serta sisa piutang pelunasan).
  3. **Pemasukan & Pengeluaran:** Mutasi arus kas gabungan dari pembayaran order dan transaksi kas manual dengan filter tipe masuk/keluar.
  4. **Laporan Kas Bulanan:** Rekap saldo awal, total pemasukan, total pengeluaran, mutasi bersih, dan saldo akhir kas tiap bulan secara berkesinambungan.
  5. **Laba Rugi Per Bulan:** Laporan terstruktur menampilkan Pendapatan Usaha, HPP / Bahan Baku & Wrapping, **Laba Kotor** (margin %), Beban Operasional, serta **Laba / Rugi Bersih** (margin %), lengkap dengan cetak laporan dan ekspor CSV.

---

### FR-11: Admin — CRM, Pengingat Momen & Loyalitas Pelanggan
- **Deskripsi:** Mengelola hubungan jangka panjang dengan pelanggan untuk mendorong *repeat order* pada momen-momen spesial mereka.
- **Submenu CRM:**
  1. **Data Pelanggan (Customer 360°):** Penggabungan otomatis profil & histori belanja berdasarkan nomor WhatsApp, segmentasi otomatis (*VIP*, *Repeat Buyer*, *Baru*), catatan preferensi untuk florist, serta daftar momen penting per pelanggan.
  2. **Momen & Follow-Up WA:** Daftar momen mendekati (H-30 hingga hari-H), pengingat pelunasan sisa DP, dan pengiriman pesan WhatsApp 1-klik menggunakan template terpersonalisasi yang dapat diedit.
  3. **Voucher & Loyalitas:** Pembuatan kode voucher diskon (*Persentase* atau *Nominal Tetap*) yang dapat langsung dipakai pelanggan saat checkout, serta aturan perolehan poin belanja.

---

## 4. Model Data Konseptual (Database Schema)

```mermaid
erDiagram
    STORE_SETTINGS ||--o{ ORDERS : configures
    CUSTOM_GROUPS ||--|{ CUSTOM_ITEMS : contains
    CUSTOM_ITEMS ||--o{ CUSTOM_ITEM_SIZE_PRICES : size_pricing
    PRODUCTS ||--o{ ORDER_ITEMS : referenced_in
    CUSTOMERS ||--o{ ORDERS : places
    CUSTOMERS ||--o{ CUSTOMER_OCCASIONS : has
    VOUCHERS ||--o{ ORDERS : applied_to
    ORDERS ||--|{ ORDER_ITEMS : contains
    ORDERS ||--o{ PAYMENTS : has

    STORE_SETTINGS {
        int id PK
        string store_name
        string whatsapp_number
        string qris_image_path
        enum dp_type "PERCENT|FIXED"
        decimal dp_value
        decimal min_total_for_dp
        boolean allow_full_payment
        boolean use_unique_code
        int paper_width_mm "58|80"
        text receipt_footer
    }

    PRODUCTS {
        int id PK
        string name
        string category
        decimal price
        string badge
        string image_path
        text description
        boolean is_active
    }

    CUSTOM_GROUPS {
        int id PK
        string name
        string subtitle
        enum selection_mode "SINGLE|MULTI_QTY|MULTI_CHECK|COLOR_SWATCH"
        int filter_by_group_id FK
        int max_select
        boolean is_required
        boolean is_active
        int sort_order
    }

    CUSTOM_ITEMS {
        int id PK
        int group_id FK
        int parent_item_id FK
        string name
        string description
        enum pricing_mode "FLAT|BY_SIZE"
        decimal base_price
        int max_slots
        int slot_weight
        string hex_code
        boolean in_stock
    }

    CUSTOM_ITEM_SIZE_PRICES {
        int id PK
        int item_id FK
        int size_item_id FK
        decimal price
    }

    ORDERS {
        int id PK
        string order_code UK
        string customer_name
        string customer_wa
        enum fulfillment_type "PICKUP|DELIVERY"
        datetime schedule_at
        decimal total_amount
        decimal dp_required
        decimal dp_paid
        decimal remaining_amount
        enum status
        datetime created_at
    }

    ORDER_ITEMS {
        int id PK
        int order_id FK
        enum item_mode "READY_MADE|CUSTOM"
        int product_id FK
        decimal target_budget
        json custom_snapshot_json
        int qty
        decimal subtotal
    }

    PAYMENTS {
        int id PK
        int order_id FK
        enum payment_stage "DP|SETTLEMENT"
        enum method "QRIS_STATIC|CASH"
        decimal amount
        string proof_image_path
        enum verification_status "PENDING|VERIFIED|REJECTED"
        datetime verified_at
    }

    CASH_TRANSACTIONS {
        int id PK
        date tx_date
        enum tx_type "IN|OUT"
        enum pnl_group "HPP|OPEX|OTHER_INCOME|CAPITAL"
        string category
        string account_name
        decimal amount
        text description
    }

    CUSTOMERS {
        int id PK
        string name
        string whatsapp_number UK
        text preference_notes
        int loyalty_points
        date last_contacted_at
    }

    CUSTOMER_OCCASIONS {
        int id PK
        int customer_id FK
        string label
        date occasion_date
    }

    VOUCHERS {
        int id PK
        string code UK
        string title
        enum discount_type "PERCENT|FIXED"
        decimal discount_value
        decimal min_order_amount
        string target_segment
        boolean is_active
    }
```

---

## 5. Kebutuhan Non-Fungsional (Non-Functional Requirements)

| Kategori | Spesifikasi |
|---|---|
| **Usability & Responsiveness** | Mobile-first design (≥ 80% pembeli mengakses via smartphone/link bio IG/WA). Tombol aksi utama mudah dijangkau jempol (*thumb-friendly*). |
| **Performa** | Perhitungan harga di Custom Bouquet Builder bersifat instan di sisi klien (0ms network latency) dengan validasi ulang di server saat checkout. |
| **Keamanan** | Validasi tipe file & ukuran upload bukti bayar dan QRIS (hanya PNG/JPG/WEBP, max 5MB); proteksi halaman admin dengan autentikasi session/role; sanitasi input teks kartu ucapan dan pesan WA. |
| **Integritas Data** | Order menyimpan *snapshot JSON* seluruh detail komponen custom & harga saat checkout sehingga perubahan harga master data di masa depan tidak merusak riwayat nota lama. |
| **Kompatibilitas Printer** | Mendukung protokol ESC/POS pada printer thermal Bluetooth umum (Eppos, Zjiang, Blueprint, Panda, Goojprt 58mm/80mm) via Web Bluetooth API (HTTPS/localhost) + fallback cetak HTML browser. |

---

## 6. Edge Cases & Validasi Penting
1. **Stok Isian Habis Saat Produk Masih Di Keranjang:** Sebelum checkout final, sistem mengecek ulang status aktif/stok komponen; jika ada item habis, beri notifikasi agar pembeli mengganti item.
2. **Pembeli Mengisi Budget Sangat Kecil:** Jika budget lebih kecil dari harga kombinasi ukuran + jenis termurah, tampilkan pesan ramah: *"Budget minimum untuk ukuran & jenis ini mulai dari Rp X. Silakan naikkan budget atau pilih ukuran Mini."*
3. **Browser Non-HTTPS saat Tes Web Bluetooth:** Web Bluetooth API hanya bekerja di `https://` atau `http://localhost` (aman untuk pengembangan di XAMPP `localhost`). Pada preview HTML statis atau produksi wajib HTTPS.
4. **Pembulatan DP Persentase:** Misal total Rp 125.500 dengan DP 50% menghasilkan Rp 62.750; sistem menyediakan pembulatan ke atas ke kelipatan Rp 500 atau Rp 1.000 agar rapi saat dibayar via QRIS.
