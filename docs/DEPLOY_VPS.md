# Panduan Lengkap Instalasi BouquetStore di VPS (Docker) & Setting Domain

Dokumen ini berisi panduan langkah demi langkah untuk men-deploy **BouquetStore** ke VPS Linux (Ubuntu 22.04 / 24.04) menggunakan arsitektur **3 stack Docker terpisah** (Database, Aplikasi, dan Worker Backup/Rekap Telegram) lengkap dengan pengaturan **Domain & HTTPS (SSL)**.

---

## Arsitektur Deployment di VPS

```text
Internet (HTTPS :443)
   │
   ▼
[ Nginx / Caddy Reverse Proxy ]  <── SSL Let's Encrypt (80/443 via domain)
   │  (proxy_pass http://127.0.0.1:18080)
   ▼
[ Stack 2: bouquetstore-app ]    (PHP 8.2 + Apache, terpisah)
   │
   ├── network: bouquetstore_net ──► [ Stack 1: bouquetstore-db ] (MariaDB 10.11, volume persisten)
   │                                        ▲
   └── [ Stack 3: bouquetstore-db-backup ] ─┘ (Cron scheduler: Backup DB & Rekap Pesanan -> Telegram)
```

Keuntungan pemisahan ini:
- Jika container **aplikasi** atau **backup** crash / di-restart / di-rebuild saat update, container **database tetap berjalan tanpa terdampak**.

---

## 1. Persiapan VPS & Firewall

Login ke VPS via SSH:
```bash
ssh root@IP_VPS_ANDA
```

Update sistem dan siapkan firewall (`ufw`):
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y git curl ufw
```

Buka hanya port yang dibutuhkan publik (**SSH**, **HTTP `80`**, **HTTPS `443`**). Jika VPS Anda memakai port SSH custom / port forwarding dari panel VPS (misal `22022`), izinkan port SSH tersebut sebelum mengaktifkan UFW. Jangan buka port `3306` atau port internal aplikasi (`18080`) ke publik:
```bash
sudo ufw allow OpenSSH
# Jika SSH memakai port forwarding custom, sesuaikan: sudo ufw allow <PORT_SSH>/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
sudo ufw status
```

> **Catatan VPS dengan pembatasan port / NAT (`80/443 via domain` & `80/443 via IP` diblokir):**
> - Aplikasi & Portainer di-bind ke `127.0.0.1` menggunakan port internal custom (`18080` dan `9443` atau port custom lain) lalu diakses melalui **domain (`80/443`)** lewat Nginx/Caddy.
> - Port `8080` tidak dipakai secara default dan bisa diubah bebas lewat variabel `APP_PORT` di `.env`.

---

## 2. Install Docker Engine & Docker Compose

```bash
curl -fsSL https://get.docker.com | sudo sh
sudo systemctl enable --now docker
```

Verifikasi instalasi:
```bash
docker --version
docker compose version
```

*(Opsional jika memakai user non-root: `sudo usermod -aG docker $USER`, lalu logout dan login ulang).*

### Install Portainer CE (UI Monitoring & Manajemen Container Docker)
Portainer memudahkan Anda memantau status container (`bouquetstore-db`, `bouquetstore-app`, `bouquetstore-db-backup`), melihat log, dan restart container lewat browser.

1. Buat volume persisten dan jalankan container Portainer (di-bind ke `127.0.0.1:9443` agar tidak terbuka langsung ke internet):
   ```bash
   docker volume create portainer_data

   docker run -d \
     -p 127.0.0.1:9443:9443 \
     --name portainer \
     --restart=always \
     -v /var/run/docker.sock:/var/run/docker.sock \
     -v portainer_data:/data \
     portainer/portainer-ce:lts
   ```
2. Verifikasi Portainer berjalan:
   ```bash
   docker ps --filter name=portainer
   ```
3. **Cara Akses Portainer dengan Aman:**
   - **Cara 1 (Tanpa subdomain — lewat SSH Tunnel dari laptop Anda):**
     ```bash
     # Ganti -p 22 dengan port SSH forwarding VPS Anda jika tidak memakai port 22
     ssh -p <PORT_SSH_VPS> -L 9443:127.0.0.1:9443 root@IP_VPS_ANDA
     ```
     Lalu buka di browser laptop: `https://localhost:9443` *(terima peringatan sertifikat self-signed)*.
   - **Cara 2 (Lewat Subdomain HTTPS `portainer.tokobuket.com` di port `443`):** Lihat **Langkah D** pada bagian Setting Domain di bawah *(direkomendasikan jika port tambahan dibatasi firewall/NAT)*.
4. Pada kunjungan pertama, segera buat **Username & Password Admin Portainer** (jika terlambat dan Portainer terkunci timeout keamanan, cukup jalankan `docker restart portainer` lalu buka ulang).

---

## 3. Clone Repositori & Konfigurasi `.env`

```bash
sudo mkdir -p /var/www
cd /var/www
git clone https://github.com/rizqidwi/bouquete_store.git
cd bouquete_store
cp .env.example .env
```

Edit file `.env`:
```bash
nano .env
```

Sesuaikan isinya (gunakan password yang kuat):
```env
# Application (port custom internal, default 18080 — bukan 8080)
APP_ENV=production
APP_DEBUG=0
APP_BIND_IP=127.0.0.1
APP_PORT=18080

# Database Server (menggunakan nama container stack DB)
DB_HOST=bouquetstore-db
DB_PORT=3306
DB_DATABASE=bouquetstore_db
DB_USERNAME=bouquetstore
DB_PASSWORD=GantiPasswordDbKuatAnda!
DB_ROOT_PASSWORD=GantiPasswordRootKuatAnda!

# Opsional fallback Telegram (utama dikelola lewat Panel Admin -> Bot Telegram)
TELEGRAM_BOT_TOKEN=
TELEGRAM_CHAT_ID=
BACKUP_TIME=02:00
BACKUP_RETENTION_DAYS=7
RUN_ON_STARTUP=0
```

> **Penting:** Pastikan `DB_HOST=bouquetstore-db` (bukan `localhost`), karena container aplikasi berkomunikasi dengan container database melalui network Docker `bouquetstore_net`.

---

## 4. Jalankan 3 Stack Docker Secara Terpisah

### A. Jalankan Server Database (Stack 1)
```bash
docker compose -f docker-compose.db.yml up -d
```
Tunggu hingga status container `bouquetstore-db` menjadi `healthy`:
```bash
docker compose -f docker-compose.db.yml ps
```

### B. Build & Jalankan Server Aplikasi (Stack 2)
```bash
APP_GIT_COMMIT=$(git rev-parse --short HEAD) docker compose -f docker-compose.app.yml up -d --build
```
Cek status container aplikasi:
```bash
docker compose -f docker-compose.app.yml ps
curl -I http://127.0.0.1:18080/install
```

### C. Build & Jalankan Worker Backup & Rekap Telegram (Stack 3)
```bash
docker compose -f docker-compose.backup.yml up -d --build
docker compose -f docker-compose.backup.yml logs -n 20 db-backup
```

---

## 5. Setting Domain (DNS + Reverse Proxy + SSL HTTPS)

### Langkah A: Arahkan DNS Domain ke IP VPS
Di panel DNS domain Anda (Cloudflare, Niagahoster, Namecheap, dll.), buat record berikut (ganti `tokobuket.com` dan `IP_VPS_ANDA`):

| Type | Name / Host | Value / Target | Keterangan |
|---|---|---|---|
| `A` | `@` | `IP_VPS_ANDA` | Domain utama (`tokobuket.com`) |
| `A` | `www` | `IP_VPS_ANDA` | Subdomain `www.tokobuket.com` |
| `A` | `admin` *(opsional)* | `IP_VPS_ANDA` | Hanya jika ingin memisah panel admin ke `admin.tokobuket.com` |
| `A` | `portainer` *(opsional)* | `IP_VPS_ANDA` | Hanya jika ingin akses Portainer via `portainer.tokobuket.com` |

> **Catatan jika memakai Cloudflare Proxy (awan oranye):** Setelah SSL Certbot terpasang di langkah berikutnya, pastikan mode SSL/TLS di dashboard Cloudflare disetel ke **Full (strict)** agar tidak terjadi *redirect loop*.

---

### Langkah B: Pasang Reverse Proxy & SSL (Pilih Salah Satu: Nginx atau Caddy)

#### Opsi 1: Menggunakan Nginx + Certbot (Paling Umum)

1. Install Nginx dan Certbot:
   ```bash
   sudo apt install -y nginx certbot python3-certbot-nginx
   ```

2. Buat file konfigurasi virtual host:
   ```bash
   sudo nano /etc/nginx/sites-available/bouquetstore
   ```
   Tempel konfigurasi berikut (ganti `tokobuket.com`):
   ```nginx
   server {
       listen 80;
       server_name tokobuket.com www.tokobuket.com;

       client_max_body_size 2M;

       location / {
           proxy_pass http://127.0.0.1:18080;
           proxy_http_version 1.1;
           proxy_set_header Host $host;
           proxy_set_header X-Real-IP $remote_addr;
           proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
           proxy_set_header X-Forwarded-Proto $scheme;
       }
   }
   ```

3. Aktifkan konfigurasi & test:
   ```bash
   sudo ln -s /etc/nginx/sites-available/bouquetstore /etc/nginx/sites-enabled/
   sudo rm -f /etc/nginx/sites-enabled/default
   sudo nginx -t
   sudo systemctl reload nginx
   ```

4. Pasang SSL gratis (Let's Encrypt HTTPS):
   ```bash
   sudo certbot --nginx -d tokobuket.com -d www.tokobuket.com
   ```
   Pilih opsi redirect HTTP ke HTTPS saat diminta. Certbot akan otomatis memperbarui sertifikat sebelum kedaluwarsa (`systemctl status certbot.timer`).

---

#### Opsi 2: Menggunakan Caddy (Alternatif Super Simpel, SSL Otomatis)

```bash
sudo apt install -y caddy
sudo nano /etc/caddy/Caddyfile
```
Isi dengan:
```caddyfile
tokobuket.com, www.tokobuket.com {
    encode gzip
    reverse_proxy 127.0.0.1:18080
}
```
Reload Caddy:
```bash
sudo systemctl reload caddy
```

---

### Langkah C (Opsional): Memisahkan Domain Storefront & Subdomain Admin

Secara bawaan, panel admin dapat diakses di `https://tokobuket.com/portal-admin`. Jika Anda ingin memisahkan panel admin ke subdomain khusus (misal `https://admin.tokobuket.com`) sehingga `/portal-admin` tidak bisa dibuka di domain utama:

1. Tambahkan server block Nginx untuk `admin.tokobuket.com` (atau tambahkan `admin.tokobuket.com` ke blok `server_name` lalu terbitkan SSL-nya dengan Certbot):
   ```nginx
   server {
       listen 80;
       server_name admin.tokobuket.com;

       client_max_body_size 2M;

       location / {
           proxy_pass http://127.0.0.1:18080;
           proxy_http_version 1.1;
           proxy_set_header Host $host;
           proxy_set_header X-Real-IP $remote_addr;
           proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
           proxy_set_header X-Forwarded-Proto $scheme;
       }
   }
   ```
   Jalankan Certbot untuk subdomain admin:
   ```bash
   sudo certbot --nginx -d admin.tokobuket.com
   ```

2. Edit `config/app.php`:
   ```php
   'admin_host'     => 'admin.tokobuket.com',
   'storefront_url' => 'https://tokobuket.com/',
   ```

3. Rebuild container aplikasi saja:
   ```bash
   cd /var/www/bouquete_store
   APP_GIT_COMMIT=$(git rev-parse --short HEAD) docker compose -f docker-compose.app.yml up -d --build
   ```

Hasilnya:
- **Toko Pelanggan:** `https://tokobuket.com/`
- **Panel Admin:** `https://admin.tokobuket.com/` (akses ke `https://tokobuket.com/portal-admin` akan otomatis `404`)

---

### Langkah D (Opsional): Subdomain HTTPS untuk Portainer (`portainer.tokobuket.com`)

Jika ingin membuka Portainer lewat domain tanpa SSH Tunnel:

#### Dengan Nginx + Certbot:
```bash
sudo nano /etc/nginx/sites-available/portainer
```
Isi dengan:
```nginx
server {
    listen 80;
    server_name portainer.tokobuket.com;

    location / {
        proxy_pass https://127.0.0.1:9443;
        proxy_ssl_verify off;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "upgrade";
    }
}
```
Aktifkan dan pasang SSL:
```bash
sudo ln -s /etc/nginx/sites-available/portainer /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d portainer.tokobuket.com
```

#### Atau dengan Caddy (`Caddyfile`):
```caddyfile
portainer.tokobuket.com {
    reverse_proxy https://127.0.0.1:9443 {
        transport http {
            tls_insecure_skip_verify
        }
    }
}
```

---

## 6. Setup Wizard Awal (`/install`)

1. Buka browser dan kunjungi: `https://tokobuket.com/install`
2. **Tahap 1 — Cek Layanan:**
   - Pastikan **Host**: `bouquetstore-db`, **Port**: `3306`, **User** & **Password** sesuai `.env`.
   - Klik **Lanjut ke Tahap 2**.
3. **Tahap 2 — Import Database:**
   - Nama database: `bouquetstore_db`.
   - *(Opsional)* Centang **Isi template master awal** jika ingin langsung memiliki contoh kategori produk, preset budget, grup custom buket, dan aturan DP bertingkat (tanpa data order/pelanggan dummy).
   - Klik **Buat Database & Import Sekarang**.
4. **Tahap 3 — Detail Toko:**
   - Isi **Nama Toko**, **Tagline**, **Alamat**, **No. WhatsApp Order (`628...`)**, **Jam Operasional**, **Nama Merchant QRIS**, dan pilih **Warna Tema Awal**.
5. **Tahap 4 — Akun Admin:**
   - Buat **Nama Lengkap**, **Username/Email**, dan **Password** owner.
   - Setelah selesai, file `storage/installed.lock` dibuat otomatis di volume persisten dan halaman `/install` otomatis terkunci.

---

## 7. Aktivasi Bot Telegram & Kontrol Sistem di Admin

Masuk ke **Panel Admin** (`https://tokobuket.com/portal-admin` atau `https://admin.tokobuket.com`):

### A. Konfigurasi Bot Backup & Rekap Pesanan (`/portal-admin/bots`)
1. Buka bot Telegram Anda (misal `@bbs_system_bot` dan `@bbsrekap_system_bot`) lalu tekan **Start** (`/start`), atau masukkan bot ke grup Telegram tujuan dan kirim 1 pesan di grup.
2. Di Admin → **Bot Telegram**, klik **+ Tambah Bot Telegram**:
   - **Bot 1 — Backup Database:**
     - Gunakan preset **Bot Backup Database** (`purpose`: `DB_BACKUP`).
     - Tempel **Token Bot** dari `@BotFather`.
     - Klik **Ambil Chat ID dari Bot** dan pilih Chat ID Anda.
     - Tentukan **Jam Kirim Harian (WIB)**, misal `02:00`.
     - Klik **Simpan & Cek Koneksi**.
   - **Bot 2 — Rekap Pesanan Belum Selesai:**
     - Gunakan preset **Bot Rekap Pesanan** (`purpose`: `ORDER_RECAP`).
     - Tempel **Token Bot** dari `@BotFather`.
     - Klik **Ambil Chat ID dari Bot** dan pilih Chat ID Anda.
     - Tentukan **Jam Kirim Harian (WIB)**, misal `08:00` atau `20:00`.
     - Klik **Simpan & Cek Koneksi**.
3. Gunakan tombol **Kirim Backup Sekarang** / **Kirim Rekap Sekarang** untuk memastikan kedua bot berhasil mengirim ke Telegram. Worker `bouquetstore-db-backup` akan otomatis menjalankan jadwal harian setiap hari.

### B. Monitoring Versi & Update Aplikasi 1-Klik (`/portal-admin/system`)
- Pantau **Versi Aplikasi**, **Status Server Aplikasi & Database**, **Ruang Disk**, dan **Status Worker Bot**.
- Klik **Cek Pembaruan GitHub** untuk membandingkan versi & commit lokal dengan GitHub.
- Jika tersedia update baru, klik tombol **Update Aplikasi Sekarang** untuk mengunduh kode aplikasi terbaru langsung dari GitHub, menjalankan migrasi skema database otomatis, dan me-reset OPcache **tanpa perlu membuka terminal VPS** *(catatan: jika terdapat perubahan pada `Dockerfile`, `docker-compose.*.yml`, atau worker `docker/backup/`, lakukan rebuild lewat terminal/Portainer)*.
- Gunakan **Mode Pemeliharaan** bila ingin menutup akses pelanggan sementara saat perawatan.

---

## 8. Operasional & Maintenance di VPS

### Update Aplikasi Tanpa Mematikan Database
1. *(Opsional)* Aktifkan **Mode Pemeliharaan** di `/portal-admin/system`.
2. Di terminal VPS:
   ```bash
   cd /var/www/bouquete_store
   git pull origin main
   APP_GIT_COMMIT=$(git rev-parse --short HEAD) docker compose -f docker-compose.app.yml up -d --build
   docker compose -f docker-compose.backup.yml up -d --build
   ```
3. Buka `/portal-admin/system` → klik **Sinkronisasi Skema DB** (bila ada perubahan struktur tabel) dan **Bersihkan Cache & Sesi Lama**, lalu nonaktifkan **Mode Pemeliharaan**.

### Backup & Restore Manual Database
- **Backup manual ke file:**
  ```bash
  docker exec bouquetstore-db sh -c 'mariadb-dump -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" --single-transaction "$MARIADB_DATABASE"' | gzip -9 > backup_$(date +%F).sql.gz
  ```
- **Restore dari file `.sql.gz`:**
  ```bash
  gunzip -c backup_2026-12-27.sql.gz | docker exec -i bouquetstore-db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'
  ```

### Melihat Log Container
```bash
docker compose -f docker-compose.app.yml logs -f app
docker compose -f docker-compose.db.yml logs -f db
docker compose -f docker-compose.backup.yml logs -f db-backup
```

---

## 9. Troubleshooting Cepat

- **`502 Bad Gateway` di Nginx:** Pastikan container aplikasi berjalan (`docker compose -f docker-compose.app.yml ps`) dan port custom (default `18080`) aktif di `127.0.0.1:18080`.
- **Database tidak terhubung saat `/install`:** Pastikan `bouquetstore-db` berstatus `healthy`, `DB_HOST=bouquetstore-db` di `.env`, dan kedua container berada pada network `bouquetstore_net` (`docker network inspect bouquetstore_net`).
- **Printer Bluetooth tidak terdeteksi di browser:** Web Bluetooth API wajib menggunakan **HTTPS** (pastikan Certbot/SSL sudah aktif dan akses memakai `https://`).
- **Upload gambar QRIS/produk/bukti gagal `413`:** Pastikan `client_max_body_size 2M;` sudah terpasang di Nginx (`PayloadGuardMiddleware` aplikasi membatasi request hingga 1 MB).
