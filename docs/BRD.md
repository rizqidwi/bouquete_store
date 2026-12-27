# Business Requirements Document (BRD)
## BouquetStore — Sistem E-Commerce & Custom Builder Pemesanan Buket

**Versi:** 1.0  
**Tanggal:** 24 Desember 2026  
**Sumber Awal:** [rencana.txt](file:///C:/xampp/htdocs/BouquetStore/docs/rencana.txt)

---

## 1. Ringkasan Eksekutif

**BouquetStore** adalah platform web e-commerce untuk toko buket yang menggabungkan penjualan **buket siap pesan (katalog produk jadi)** dan **pemesanan buket custom berbasis budget** dalam satu alur terstruktur. Sistem dirancang khusus untuk operasional UMKM/toko buket di Indonesia yang mengandalkan konfirmasi pesanan cepat via **WhatsApp**, pembayaran mudah menggunakan **QRIS Statis dengan skema Down Payment (DP) yang dapat dikonfigurasi**, manajemen master data & add-ons yang fleksibel, pengaturan profil toko mandiri (**Setup Toko**), serta pencetakan struk fisik langsung ke **printer thermal Bluetooth**.

---

## 2. Analisa Masalah & Peluang

### 2.1 Kondisi & Masalah Saat Ini (Pain Points)
1. **Proses Custom via Chat Tidak Efisien:** Pelanggan sering bertanya berulang-ulang mengenai harga per ukuran, jenis bunga/snack, kombinasi wrapping, dan add-ons karena tidak ada simulasi harga real-time sesuai budget.
2. **Miskomunikasi Spesifikasi Custom:** Pesanan custom melalui chat bebas sering melupakan detail penting (warna wrapping, model wrapping, kartu ucapan, atau batas budget).
3. **Risiko Pembatalan Sepihak / Hit-and-Run:** Pembuatan buket custom membutuhkan modal bahan (bunga segar, snack, uang tunai, wrapping). Tanpa kewajiban **DP di awal**, toko menanggung kerugian bahan bila pelanggan membatalkan sepihak.
4. **Ketergantungan Payment Gateway Berbiaya:** Untuk tahap awal, penggunaan payment gateway dinamis memiliki biaya MDR/admin dan proses onboarding lebih panjang dibanding **QRIS Statis** yang sudah dimiliki toko.
5. **Pencatatan Order & Cetak Struk Terpisah:** Order dari online/WA sering dicatat ulang secara manual di nota kertas. Toko membutuhkan cetak struk cepat via printer Bluetooth (58mm/80mm) untuk ditempel di buket atau diserahkan saat pengambilan/pengiriman.

### 2.2 Solusi yang Diusulkan
Menyediakan web app responsif (mobile-first) dengan:
- Katalog buket jadi + **Custom Bouquet Builder** dengan kalkulasi budget real-time.
- **Konfigurasi Master Data Custom & Add-ons** di sisi admin agar toko fleksibel menyesuaikan jenis buket, ukuran, isian, warna/model wrapping, dan aturan kombinasi tanpa mengubah kode.
- **Checkout terstruktur** yang menghitung DP otomatis berdasarkan konfigurasi toko, menampilkan **QRIS Statis** toko, meminta unggah bukti DP, lalu mengirim ringkasan pesanan terformat langsung ke **WhatsApp Toko**.
- **Panel Admin** terintegrasi dengan **Setup Toko**, **Konfigurasi DP**, **Verifikasi Pembayaran DP**, dan **Cetak Struk Bluetooth**.

---

## 3. Tujuan Bisnis & Key Performance Indicators (KPI)

| Kode | Tujuan Bisnis | KPI / Target Keberhasilan |
|---|---|---|
| **OBJ-1** | Mempercepat konversi pemesanan buket custom | Waktu konsultasi chat sebelum deal berkurang ≥ 60% karena pembeli sudah memilih spesifikasi & budget di web. |
| **OBJ-2** | Mengamankan modal produksi & mencegah cancel sepihak | 100% pesanan tercatat wajib menyertakan komitmen/bukti DP sebelum status masuk produksi. |
| **OBJ-3** | Memberikan fleksibilitas produk & margin bagi pemilik toko | Admin dapat menambah/mengubah komponen custom, add-ons, serta aturan DP dalam < 2 menit tanpa developer. |
| **OBJ-4** | Mempercepat operasional kasir & produksi | Struk order (detail custom + sisa tagihan) dapat dicetak ke printer Bluetooth dalam 1 klik (< 5 detik). |

---

## 4. Pemangku Kepentingan (Stakeholders) & Pengguna

| Peran | Deskripsi | Kebutuhan Utama |
|---|---|---|
| **Pelanggan (Buyer)** | Pembeli individu/korporasi untuk hadiah wisuda, ulang tahun, anniversary, dll. | Memilih buket jadi atau meracik buket sesuai budget, bayar DP via QRIS dengan jelas, dan langsung terhubung ke WA admin. |
| **Owner / Admin Toko** | Pemilik atau pengelola toko buket. | Mengatur profil toko, mengunggah QRIS statis, mengatur skema DP, mengelola katalog & master data custom/add-ons, memverifikasi DP. |
| **Kasir / Florist (Staff)** | Staf yang merangkai buket dan menyerahkan pesanan. | Melihat rincian item custom (ukuran, jenis, isi, wrapping, kartu ucapan), status DP/lunas, dan mencetak struk Bluetooth. |

---

## 5. Ruang Lingkup Bisnis (Scope)

### 5.1 Dalam Ruang Lingkup (In-Scope — Fase 1 / MVP)
1. **Katalog Buket Jadi:** Daftar produk siap pesan, kategori, varian (jika ada), stok/status ketersediaan, detail produk, keranjang belanja.
2. **Custom Bouquet Builder (Sesuai Budget):**
   - Input/pilihan target budget pelanggan.
   - Pemilihan **Ukuran Buket**, **Jenis Buket**, **Isi Buket**, **Warna & Model Wrapping**, dan **Add-ons**.
   - Validasi kecocokan komponen terhadap aturan konfigurasi toko dan indikator kesesuaian budget (under/match/over budget).
3. **Konfigurasi & Master Data Custom (Admin):**
   - CRUD Ukuran, Jenis Buket, Item Isian, Warna Wrapping, Model Wrapping, dan Add-ons.
   - Matriks konfigurasi fleksibel: aturan ketersediaan/kompatibilitas (misal: jenis *Snack* hanya memunculkan isian snack, ukuran *Mini* membatasi maksimal X item isian, biaya wrapping berbeda tiap ukuran, dll.).
4. **Pembayaran QRIS Statis & Konfigurasi DP:**
   - Upload gambar QRIS Statis toko di Setup Toko.
   - Konfigurasi DP fleksibel: persentase (misal 50%) atau nominal tetap (misal Rp 50.000), opsi apakah pembelian kecil di bawah nominal tertentu wajib bayar penuh (100%), serta batas waktu bayar DP.
   - Tampilan nominal DP dan sisa pelunasan yang harus dibayar pelanggan saat checkout + unggah bukti transfer QRIS.
5. **Checkout ke WhatsApp:**
   - Setelah data order & bukti DP disubmit, sistem menyimpan order dengan kode unik (misal `BQ-20261224-001`) dan membuka WhatsApp (`wa.me`) berisi pesan terformat lengkap (detail buket jadi/custom, budget, nominal DP, sisa tagihan, jadwal ambil/kirim, link cek order).
6. **Setup Toko & Tema:**
   - Nama toko, tagline, logo toko & logo struk, tema warna website, alamat, jam operasional, nomor WhatsApp tujuan checkout, info rekening/QRIS statis, catatan footer struk, serta pengaturan DP bertingkat (range nominal).
7. **Cetak Struk Printer Bluetooth:**
   - Dukungan cetak langsung dari browser ke printer thermal Bluetooth 58mm/80mm (Web Bluetooth API / ESC-POS) plus fallback tampilan cetak standar browser jika perangkat tidak mendukung Web Bluetooth.
8. **Akuntansi & Laporan Keuangan Bulanan:**
   - Transaksi kas masuk/keluar, laporan penjualan, laporan pemasukan & pengeluaran, laporan kas bulanan, serta laporan Laba Rugi per bulan.
9. **CRM & Loyalitas Pelanggan:**
   - Database profil pelanggan berbasis nomor WhatsApp, pengingat momen penting pelanggan (ulang tahun, anniversary, wisuda), template follow-up WhatsApp, serta voucher *repeat order* dan poin loyalitas.

### 5.2 Di Luar Ruang Lingkup (Out-of-Scope — Rencana Fase 2)
- Integrasi QRIS Dinamis / Payment Gateway otomatis (Midtrans/Xendit) dengan callback status bayar real-time.
- Integrasi ongkir real-time kurir pihak ketiga (GoSend/GrabExpress API).
- Manajemen multi-cabang & gudang terpisah.
- Aplikasi native Android/iOS terpisah (MVP cukup Web App / PWA responsif).

---

## 6. Alur Proses Bisnis Utama

```mermaid
flowchart TD
    A["Pelanggan Buka Website"] --> B{"Pilih Mode Pemesanan"}
    B -->|"Buket Jadi"| C["Pilih Produk dari Katalog"]
    B -->|"Custom Sesuai Budget"| D["Tentukan Budget, Ukuran, Jenis, Isi, Wrapping & Add-ons"]
    C --> E["Masuk Keranjang / Checkout"]
    D --> E
    E --> F["Isi Data Pemesan & Jadwal Ambil/Kirim"]
    F --> G["Sistem Hitung Total & Nominal DP Sesuai Konfigurasi Toko"]
    G --> H["Tampilkan QRIS Statis & Nominal DP"]
    H --> I["Pelanggan Scan QRIS, Bayar DP & Upload Bukti Bayar"]
    I --> J["Order Tersimpan + Redirect Pesan Terformat ke WhatsApp Toko"]
    J --> K["Admin Cek WA & Panel Order -> Verifikasi Mutasi QRIS"]
    K -->|"Valid"| L["Status: DP Terverifikasi / Diproses Florist"]
    K -->|"Tidak Valid"| M["Status: Ditolak / Konfirmasi Ulang via WA"]
    L --> N["Cetak Struk Thermal Bluetooth untuk Produksi & Pelanggan"]
    N --> O["Pelunasan Sisa Tagihan saat Ambil / Kirim -> Selesai"]
```

---

## 7. Aturan Bisnis (Business Rules)

| ID | Aturan Bisnis | Penjelasan Operasional |
|---|---|---|
| **BR-01** | **Dual Mode Order** | Pelanggan dapat memesan buket jadi dan buket custom dalam satu kali checkout atau terpisah; setiap item menyimpan snapshot harga & detail saat transaksi dibuat agar perubahan master data di kemudian hari tidak mengubah order lama. |
| **BR-02** | **Kesesuaian Budget Custom** | Pelanggan memasukkan/memilih target budget. Sistem menampilkan progress bar terhadap target budget. Jika total racikan melebihi budget, sistem memberi peringatan jelas (pilihan: kurangi item/add-on atau lanjutkan dengan total aktual). |
| **BR-03** | **Aturan Master Data & Kompatibilitas** | Setiap *Jenis Buket* dapat memfilter *Isi Buket* yang relevan, dan setiap *Ukuran* menentukan harga dasar jasa rangkai/wrapping serta batas kapasitas minimal/maksimal isian agar hasil fisik realistis untuk dirangkai florist. |
| **BR-04** | **Kewajiban DP pada Checkout** | Pembayaran awal wajib minimal sebesar nominal DP yang dihitung sistem. Pelanggan juga dapat memilih membayar lunas (100%) jika toko mengaktifkan opsi tersebut. |
| **BR-05** | **Konfigurasi DP Fleksibel** | Admin dapat mengatur DP dalam 2 mode: **Persentase** (contoh: 50% dari total belanja) atau **Nominal Tetap** (contoh: Rp 50.000), ditambah aturan batas minimum transaksi untuk DP (jika total di bawah batas, wajib lunas 100%) dan pembulatan nominal (misal kelipatan Rp 1.000). |
| **BR-06** | **Verifikasi Manual QRIS Statis** | Karena menggunakan QRIS statis (tanpa API notifikasi bank otomatis), sistem menandai order awal sebagai *Menunggu Verifikasi DP* sampai admin mencocokkan bukti transfer dengan mutasi QRIS toko. |
| **BR-07** | **Nominal Unik (Opsional yang Disarankan)** | Untuk memudahkan admin membedakan pembayaran QRIS statis dari banyak pembeli di waktu bersamaan, sistem dapat menyediakan opsi kode unik 3 digit (misal Rp 75.123) pada nominal DP, yang dapat diaktifkan/nonaktifkan di Setup Toko. |
| **BR-08** | **Notifikasi WhatsApp sebagai Konfirmasi** | Tombol final checkout menyimpan data ke database terlebih dahulu sebelum membuka tautan `https://wa.me/{no_toko}?text=...` sehingga jika pelanggan batal mengirim chat WA, data order & bukti bayar tetap tercatat di sistem admin. |
| **BR-09** | **Perhitungan Sisa Tagihan di Struk** | Struk Bluetooth wajib menampilkan rincian item (termasuk detail custom), Total Belanja, DP Dibayar, Status Verifikasi DP, dan **Sisa Pelunasan** (`Total - DP`). |
| **BR-10** | **Setup Toko Terpusat** | Perubahan nama toko, nomor WA, QRIS statis, dan footer struk di menu Setup Toko langsung berlaku untuk storefront, pesan WhatsApp, dan template cetak struk. |

---

## 8. Analisa Risiko & Mitigasi

| Risiko | Dampak | Strategi Mitigasi |
|---|---|---|
| **QRIS Statis rawan salah input nominal oleh pembeli** | Pembeli transfer tidak sesuai DP atau memalsukan screenshot. | Tampilkan nominal DP dengan font besar + tombol *Copy Nominal*, aktifkan opsi kode unik opsional, dan wajibkan verifikasi mutasi oleh admin sebelum status diubah ke *Diproses*. |
| **Kompatibilitas Web Bluetooth Printer** | Web Bluetooth API berjalan baik di Chrome Android/Windows/macOS, namun tidak didukung native di Safari iOS. | Gunakan abstraksi print service: utamakan **Web Bluetooth ESC/POS** untuk Chrome/Android/Desktop, dan sediakan **Fallback Print Struk HTML (58mm/80mm)** agar tetap bisa dicetak via bridge app (RawBT) atau browser print dialog di perangkat apapun. |
| **Perubahan harga/stok bahan baku (bunga segar)** | Harga di custom builder tidak sesuai modal saat hari H. | Admin dapat menonaktifkan status item isian (*Out of Stock*) atau memperbarui harga master data kapan saja; sertakan catatan H-1/H-2 di Setup Toko untuk buket *Fresh Flower*. |
| **Pesan WhatsApp terlalu panjang / terpotong** | Detail item custom hilang jika karakter URL terlalu panjang. | Format pesan WA dibuat ringkas & terstruktur, serta sertakan **ID Order** & link detail pesanan agar admin bisa melihat detail penuh di panel admin. |

---

## 9. Kesimpulan & Rekomendasi Implementasi
Konsep **BouquetStore** sangat layak dan tepat sasaran untuk toko buket modern yang mengutamakan fleksibilitas custom sekaligus kontrol cashflow melalui DP QRIS statis. Rekomendasi arsitektur implementasi berikutnya (di lingkungan XAMPP/PHP/MySQL atau stack web modern):
- **Frontend:** Mobile-first UI yang bersih dan interaktif untuk Custom Builder.
- **Backend & DB:** Menyimpan master data, konfigurasi aturan custom, snapshot order, dan file bukti bayar/QRIS secara persisten sebelum redirect ke WhatsApp.
- **Print Engine:** Menggunakan modul ESC/POS via Web Bluetooth untuk printer thermal 58mm/80mm dengan fallback CSS print media query.

Detail spesifikasi fitur, antarmuka, alur pengguna, dan model data dijelaskan pada dokumen **[PRD.md](file:///C:/xampp/htdocs/BouquetStore/docs/PRD.md)**.
