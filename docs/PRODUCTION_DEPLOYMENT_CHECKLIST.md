# Checklist Deployment Production — SIMPEG PDAM Tirta Perwira

Panduan ringkas ini disusun agar aplikasi berjalan **cepat, stabil, dan aman** saat sudah dipasang di server production (VPS / hosting Linux).

---

## 1. Pengaturan File `.env` Production

Pastikan nilai berikut sudah diatur di `.env` server production (jangan pernah commit `.env` ke Git):

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://simpeg.pdampurbalingga.co.id

LOG_CHANNEL=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=warning

TELESCOPE_ENABLED=false
DEBUGBAR_ENABLED=false

# Disarankan pakai Redis jika tersedia di server
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

# Isi IP proxy/load balancer jika berada di belakang Nginx/Cloudflare (contoh: 127.0.0.1)
TRUSTED_PROXIES=127.0.0.1
```

> Jika server belum menyediakan Redis, `CACHE_STORE=file` atau `database` tetap bisa dipakai sementara, tetapi Redis memberikan kecepatan paling optimal.

---

## 2. Perintah Build & Optimasi Saat Deploy

Jalankan berurutan setiap kali merilis pembaruan kode:

```bash
composer install --no-dev --optimize-autoloader --classmap-authoritative
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
```

*(Tahap 2 sudah memindahkan seluruh route closure ke Controller, sehingga `php artisan optimize` — termasuk `route:cache` — dapat berjalan mulus tanpa error.)*

---

## 3. Aktifkan PHP OPcache (Wajib untuk Kecepatan Maksimal)

Tambahkan/aktifkan pengaturan ini di `php.ini` (PHP-FPM):

```ini
opcache.enable=1
opcache.enable_cli=0
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
```

> Karena `validate_timestamps=0`, pastikan menjalankan `systemctl reload php8.3-fpm` (sesuaikan versi PHP) setiap selesai deploy.

---

## 4. Konfigurasi Nginx (Gzip + Cache Aset Statis)

Tambahkan kompresi dan cache panjang untuk file hasil build Vite (`/build/assets/*`):

```nginx
gzip on;
gzip_comp_level 5;
gzip_types text/plain text/css application/json application/javascript text/xml application/xml image/svg+xml;

location /build/assets/ {
    expires 1y;
    add_header Cache-Control "public, max-age=31536000, immutable";
    access_log off;
}
```

---

## 5. Background Queue Worker (Supervisor)

Diperlukan agar fitur berat (import pegawai massal, generate payroll massal, backup database/lengkap, pembuatan akun massal) berjalan mulus di belakang layar:

```ini
[program:simpeg-worker]
command=php /var/www/newemployees/artisan queue:work --tries=3 --timeout=300 --max-time=3600
autostart=true
autorestart=true
numprocs=2
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/newemployees/storage/logs/worker.log
```

---

## 6. Scheduler / Cron Job (Otomatisasi Mesin Absensi ADMS)

Tambahkan 1 baris ini di `crontab -e`:

```cron
* * * * * cd /var/www/newemployees && php artisan schedule:run >> /dev/null 2>&1
```

---

## 7. Health Check & Monitoring

- Endpoint health check Laravel aktif di: `GET /up` (gunakan untuk uptime monitor seperti UptimeRobot atau load balancer).
- Pastikan folder `storage/` dan `bootstrap/cache/` dapat ditulis oleh user web server (`www-data`).
- Pastikan permission halaman backup dan log aktivitas tetap dibatasi untuk role `superadmin`.
