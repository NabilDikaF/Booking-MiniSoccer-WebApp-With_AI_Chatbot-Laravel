# NEP Mini Soccer

Aplikasi web pemesanan dan pengelolaan lapangan mini soccer berbasis Laravel yang terintegrasi dengan orkestrasi workflow **n8n** untuk layanan asisten chat multi-kanal (Website & WhatsApp) serta pengiriman pengingat jadwal bermain otomatis.

---

## Teknologi yang Digunakan

| Komponen | Teknologi |
| --- | --- |
| **Backend & Web** | PHP 8.2+, Laravel 12 |
| **Frontend** | Blade Template, Tailwind CSS, Vite 7 |
| **Database** | MySQL 8.0, phpMyAdmin 5 |
| **Orkestrasi & Otomasi** | n8n (`docker.n8n.io/n8nio/n8n`) |
| **WhatsApp Gateway** | `alimustopaaop/wa-web-api:v1` |
| **LLM Provider (Chatbot)** | Groq / OpenRouter / Google Gemini (dikonfigurasi via credential n8n) |
| **Kontainerisasi** | Docker & Docker Compose (network bersama `net998`) |

---

## Struktur Folder Project

```text
bootcamp/
├── .gitignore
├── README.md
├── database/
│   ├── docker-compose.yml            # Service MySQL 8.0 (n8n-mysql) & phpMyAdmin
│   └── init-scripts/                 # Direktori opsional skrip inisialisasi SQL lokal
├── n8n/
│   └── docker-compose.yml            # Service workflow automation n8n
├── wa/
│   └── docker-compose.yml            # Service WhatsApp Web API Gateway (wa-api)
└── project/
    └── NEPMiniSoccer/                # Aplikasi utama Laravel 12
        ├── app/
        │   ├── Enums/                # Enum status booking, jadwal, dan pembayaran
        │   ├── Http/Controllers/     # Controller auth, OTP, booking, pembayaran, admin, laporan
        │   ├── Mail/                 # Mailable untuk OTP registrasi & reset password
        │   ├── Models/               # Model Eloquent (User, Harga, Jadwal, Booking, DetailBooking, Pembayaran)
        │   └── Services/             # Service domain (OtpService, PricingCalculator, RefundCalculator)
        ├── bootstrap/                # Konfigurasi aplikasi & middleware
        ├── config/                   # Konfigurasi Laravel
        ├── database/
        │   ├── migrations/           # Skema tabel & kolom pelacak pengingat
        │   └── seeders/              # Seeder awal user, harga, dan jadwal
        ├── public/                   # Entrypoint & aset publik
        ├── resources/
        │   ├── views/                # Template Blade (termasuk widget chatbot di layouts/app.blade.php)
        │   ├── css/ & js/            # Aset frontend Vite
        ├── routes/web.php            # Definisi routing web & admin
        ├── Dockerfile                # Image runtime PHP 8.2 untuk Laravel
        └── docker-compose.yml        # Service container nep-mini-soccer
```

---

## Persyaratan Instalasi

- **Docker Engine** / **Docker Desktop** dengan dukungan **Docker Compose v2**
- **Git**
- *(Opsional untuk pengembangan lokal tanpa container)*: PHP >= 8.2, Composer 2, Node.js >= 20, dan MySQL 8.0

---

## Konfigurasi Environment

1. Salin file contoh environment Laravel:
   ```bash
   cp project/NEPMiniSoccer/.env.example project/NEPMiniSoccer/.env
   ```
2. Sesuaikan variabel penting di `project/NEPMiniSoccer/.env` menggunakan nilai lokal/staging Anda:

   ```env
   APP_NAME="NEP Mini Soccer"
   APP_ENV=local
   APP_KEY=
   APP_DEBUG=true
   APP_URL=http://localhost:8000
   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=n8n-mysql
   DB_PORT=3306
   DB_DATABASE=nep
   DB_USERNAME=<DB_USERNAME>
   DB_PASSWORD=<DB_PASSWORD>

   SESSION_DRIVER=database
   QUEUE_CONNECTION=database
   CACHE_STORE=database

   MAIL_MAILER=smtp
   MAIL_HOST=<SMTP_HOST>
   MAIL_PORT=465
   MAIL_USERNAME=<SMTP_USERNAME>
   MAIL_PASSWORD=<SMTP_APP_PASSWORD>
   MAIL_ENCRYPTION=smtps
   MAIL_FROM_ADDRESS="<SMTP_FROM_ADDRESS>"
   MAIL_FROM_NAME="${APP_NAME}"
   ```

   > Sesuaikan kredensial database pada `database/docker-compose.yml` dan `project/NEPMiniSoccer/docker-compose.yml` agar konsisten dengan `.env` lokal Anda. Jangan pernah melakukan commit file `.env`.

---

## Cara Menjalankan Aplikasi

1. **Buat Docker network bersama** agar seluruh service dapat saling berkomunikasi menggunakan nama container:
   ```bash
   docker network create net998
   ```

2. **Jalankan setiap service secara berurutan** dari root repository:
   ```bash
   docker compose -f database/docker-compose.yml up -d
   docker compose -f n8n/docker-compose.yml up -d
   docker compose -f wa/docker-compose.yml up -d
   docker compose -f project/NEPMiniSoccer/docker-compose.yml up -d --build
   ```

3. **Inisialisasi aplikasi Laravel** di dalam container `nep-mini-soccer`:
   ```bash
   docker exec -it nep-mini-soccer php artisan key:generate
   docker exec -it nep-mini-soccer php artisan storage:link
   docker exec -it nep-mini-soccer php artisan migrate --seed
   ```

4. **Akses layanan lokal:**

   | Layanan | URL Lokal | Hostname Antar-Container (`net998`) |
   | --- | --- | --- |
   | Website Laravel (`nep-mini-soccer`) | `http://localhost:8000` | `http://nep-mini-soccer:8000` |
   | phpMyAdmin | `http://localhost:8080` | `http://n8n_phpmyadmin` |
   | n8n | `http://localhost:5678` | `http://n8n:5678` |
   | WhatsApp Web API (`wa-api`) | `http://localhost:3000` | `http://wa-api:3000` |
   | MySQL (`n8n-mysql`) | Port internal `3306` | `n8n-mysql:3306` |

---

## Panduan Integrasi Layanan & Pihak Ketiga

### 1. Website Laravel ↔ n8n Webhook (Chatbot)
- Widget chat pada `project/NEPMiniSoccer/resources/views/layouts/app.blade.php` mengirim HTTP `POST` JSON ke endpoint webhook n8n (`WEBHOOK_URL`):
  ```json
  {
    "chatInput": "Pesan pengguna",
    "sessionId": "tab-session-id",
    "source": "website"
  }
  ```
- Node **Respond to Webhook** di n8n harus mengembalikan JSON dengan salah satu field `output`, `response`, atau `text`, serta menyertakan header `Access-Control-Allow-Origin` yang sesuai dengan origin website.
- Jika ID webhook pada n8n berubah, perbarui konstanta `WEBHOOK_URL` di `project/NEPMiniSoccer/resources/views/layouts/app.blade.php`.

### 2. n8n ↔ WhatsApp Web API (`wa-api`)
- Masuk ke panel dashboard `wa-api` di `http://localhost:3000` untuk menautkan perangkat WhatsApp (scan QR) dan mengatur webhook pesan masuk:
  - **Webhook URL:** `http://n8n:5678/webhook/<path-webhook-wa>`
  - **Aktifkan webhook:** centang opsi pengiriman webhook.
  - Catat nilai **API Key** yang tampil di dashboard untuk dipasang pada credential `Header Auth` (`X-API-Key`) di n8n.
- Pengiriman pesan keluar dari n8n menggunakan node **HTTP Request**:
  - **Method & URL:** `POST http://wa-api:3000/api/messages/send`
  - **Header:** `X-API-Key: <WA_API_KEY>` dan `Content-Type: application/json`
  - **Body:**
    ```json
    {
      "to": "6281234567890",
      "message": "Isi pesan teks"
    }
    ```

### 3. n8n ↔ MySQL (`n8n-mysql`)
- Tambahkan credential **MySQL** di n8n dengan host `n8n-mysql`, port `3306`, database `nep`, serta user/password yang sesuai dengan container MySQL.
- Gunakan query berparameter (`$1`, `$2`, ...) untuk mencegah SQL injection pada tool chatbot maupun scheduler pengingat.
- Fitur pengingat jadwal bermain otomatis menggunakan penanda kolom `detail_booking.play_reminder_sent` (`0` = belum terkirim, `1` = sudah terkirim) agar notifikasi tidak dikirim berulang kali.

### 4. n8n ↔ Provider LLM (AI Agent)
- Buat credential API key di n8n untuk provider LLM pilihan (misalnya **Groq**, **OpenRouter**, atau **Google Gemini**), lalu hubungkan ke node Chat Model pada AI Agent sebelum mengaktifkan (**Publish**) workflow.

### 5. SMTP Email (OTP Registrasi & Reset Password)
- `OtpController` dan `OtpService` mengirimkan kode OTP menggunakan konfigurasi `MAIL_*` pada `.env`. Untuk Gmail SMTP, gunakan **App Password** dan pastikan tidak disimpan ke repositori Git.

### 6. Ekspos Demo Publik Sementara (Opsional)
- Untuk keperluan demo jarak jauh tanpa deploy ke VPS, gunakan **Cloudflare Tunnel** (`cloudflared`) yang diarahkan ke container web di network `net998` serta sesuaikan konfigurasi trusted proxy dan endpoint webhook agar tidak bergantung pada `localhost` di sisi browser.
