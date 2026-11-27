# Kebutuhan Server Staging & Production

**UNCOK Room v1.0.0 — SIRU UC Palopo**

---

## Spesifikasi Minimum

| Komponen | Minimum | Direkomendasikan |
|----------|---------|------------------|
| CPU | 1 core | 2 core |
| RAM | 512 MB | 1 GB |
| Disk | 5 GB SSD | 10 GB SSD |
| OS | Linux x64 (Ubuntu 22.04 / AlmaLinux 9) | — |

---

## Software Wajib Terinstal

### Runtime

| Paket | Versi Minimum | Catatan |
|-------|--------------|---------|
| PHP | **8.4.x** | NTS build; cek `php -v` |
| MySQL / MariaDB | MySQL 8.0+ atau MariaDB 10.6+ | Engine **InnoDB** wajib |
| Composer | ≥ 2.0 | `composer --version` |
| Node.js | ≥ 18 LTS | Build frontend assets |
 | NPM | ≥ 9 | Disertakan dengan Node.js |
| Web server | Nginx 1.24+ atau Apache 2.4+ | Document root = `/path/to/public` |

### Ekstensi PHP Wajib

Jalankan `php -m` — semua ekstensi berikut harus muncul:

| Extension | Digunakan Untuk |
|-----------|----------------|
| `bcmath` | Maatwebsite Excel (operasi numerik presisi tinggi) |
| `ctype` | Validasi input dasar Laravel |
| `curl` | HTTP client internal |
| `gd` | Generate dan manipulasi gambar QR Code |
| `json` | Encoding/decoding JSON (wajib) |
| `mbstring` | String multibyte (bahasa Indonesia) |
| `openssl` | Enkripsi session, SSL/TLS |
| `pdo_mysql` | Koneksi MySQL / InnoDB |
| `tokenizer` | Parsing kode PHP internal |
| `xml`, `xmlreader`, `xmlwriter` | Dompdf PDF export + PHPSpreadsheet |
| `zip` | Maatwebsite Excel (format .xlsx) |
| `fileinfo` | Validasi MIME upload foto ruangan |
| `redis` | (Opsional) jika menggunakan queue Redis nanti |

---

## Konfigurasi Web Server (Nginx)

```nginx
server {
    listen 443 ssl http2;
    # TODO: Ganti domain-staging sesuai kenyataan
    server_name staging.uncok.ac.id;

    root /var/www/uncok-room/public;
    index index.php;

    # SSL certificate — TBD dari admin infrastruktur
    ssl_certificate     /etc/nginx/ssl/staging.crt;
    ssl_certificate_key /etc/nginx/ssl/staging.key;

    # Routing utama Laravel
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP-FPM handler
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Blokir akses ke direktori sensitif
    location ~* ^/(\.env|storage|vendor|bootstrap/cache|\.git) {
        deny all;
        return 404;
    }

    # Serve asset PWA dan icon tanpa cache berlebih
    location ~* \.(png|svg|woff2|css|js)$ {
        expires 7d;
        add_header Cache-Control "public, immutable";
    }
}
```

> **Catatan:** Jika menggunakan Apache, gunakan konfigurasi `.htaccess` standar Laravel dengan document root mengarah ke `public/`.

---

## Permission Direktori Setelah Deploy

```bash
# Owner harus user web server (www-data pada Ubuntu, nginx pada CentOS)
chown -R www-data:www-data /var/www/uncok-room

# Direktori storage dan bootstrap/cache writable
chmod -R 755 /var/www/uncok-room/storage
chmod -R 755 /var/www/uncok-room/bootstrap/cache

# File .env tidak boleh dibaca orang lain
chmod 600 /var/www/uncok-room/.env
```

---

## Scheduler (Cron)

Laravel Scheduler dijalankan setiap menit untuk command `reservations:expire-pending`:

```cron
# Tambahkan ke crontab user web server
* * * * * cd /var/www/uncok-room && php artisan schedule:run >> /dev/null 2>&1
```

> Perintah ini sudah dikonfigurasi di `routes/console.php` dengan `->everyMinute()->withoutOverlapping()->timezone('Asia/Jakarta')`.

---

## Queue Worker (Opsional Saat Ini)

Saat ini aplikasi menggunakan `QUEUE_CONNECTION=database` dengan mode **sync** (jobs diproses langsung). Tidak ada queue worker berjalan.

Jika nanti beralih ke driver `redis` atau `database` async, jalankan:

```bash
# Di server, sebagai service systemd atau manual
php artisan queue:work database --queue=default --tries=3 --timeout=90
```

> **NEEDS CONFIRMATION:** apakah notifikasi reservasi perlu berjalan asynchronous (队列驱动 redis/database) atau sync saat ini cukup.
