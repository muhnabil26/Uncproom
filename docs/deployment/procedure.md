# Prosedur Deployment — UNCOK Room v1.0.0

**Panduan langkah demi langkah untuk deployment ke server staging.**

---

## Prasyarat

Pastikan semua item di [production-checklist.md](./production-checklist.md) poin A–C sudah dipenuhi sebelum memulai.

---

## Langkah 1 — Backup Database Existing (jika ada data)

```bash
# SSH ke server staging
ssh user@staging-server

# Buat folder backup jika belum ada
mkdir -p /var/backups/uncok-room

# Dump database existing (jika ada)
mysqldump -u root -p uncok_staging \
  --single-transaction \
  --routines \
  --triggers \
  > /var/backups/uncok-room/pre-deploy-$(date +%Y%m%d-%H%M%S).sql
```

---

## Langkah 2 — Upload Source Code

**Opsi A: Git (direkomendasikan)**
```bash
git clone https://github.com/uncok/uncok-room.git /var/www/uncok-room
cd /var/www/uncok-room
git checkout main   # atau branch yang ingin di-deploy
```

**Opsi B: SCP/Rsync**
```bash
# Dari mesin lokal
rsync -avz --exclude='vendor' --exclude='node_modules' \
  /path/to/local/uncok-room/ \
  user@staging-server:/var/www/uncok-room/
```

---

## Langkah 3 — Install Composer Dependencies (Production Only)

```bash
cd /var/www/uncok-room

# Hapus vendor lama jika ada
rm -rf vendor

# Install dependencies production saja
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
```

> **Catatan:** Konfigurasi saat ini di `composer.json` memiliki `"optimize-autoloader": false`. Opsi `--optimize-autoloader` di command di atas akan menimpa nilai tersebut secara sementara selama instalasi, menghasilkan class map optimized yang meningkatkan performa autoload di production.

---

## Langkah 4 — Build Frontend Assets

```bash
# Install NPM dependencies (production only, ignore scripts)
npm ci --ignore-scripts

# Build production assets
npm run build
```

Output akan berada di `public/build/`.

---

## Langkah 5 — Konfigurasi .env Staging

Salin template dari `.env.example`, lalu sesuaikan dengan [environment-configuration.md](./environment-configuration.md):

```bash
cp .env.example .env

# Generate APP_KEY jika belum ada
php artisan key:generate --force
```

Isi variabel penting di `.env`:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://<domain-staging>`
- `APP_TIMEZONE=Asia/Jakarta`
- `DB_CONNECTION=mysql` + kredensial database
- `SESSION_SECURE_COOKIE=true`

Simpan dan pastikan permission:
```bash
chmod 600 .env
```

---

## Langkah 6 — Jalankan Migration

```bash
php artisan migrate --force
```

Verifikasi:
```bash
php artisan migrate:status
```

Semua baris harus bertanda `Ran`. Jika ada `Pending`, periksa error log di `storage/logs/laravel.log`.

### Seeder Opsional (hanya jika diperlukan)

```bash
# Role wajib untuk sistem berjalan
php artisan db:seed --class=RoleSeeder

# User default untuk login pertama kali (opsional)
php artisan db:seed --class=UserSeeder
```

---

## Langkah 7 — Buat Symbolic Link Storage

```bash
php artisan storage:link
```

Verifikasi:
```bash
ls -la public/storage
# Harus menunjukkan symlink menuju storage/app/public
```

---

## Langkah 8 — Optimasi Cache Laravel

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Verifikasi file cache ada:
```bash
ls -la bootstrap/cache/
# Harus ada: config.php, routes.php, views.php
```

---

## Langkah 9 — Set Permission Direktori

```bash
chown -R www-data:www-data /var/www/uncok-room
chmod -R 755 /var/www/uncok-room/storage
chmod -R 755 /var/www/uncok-room/bootstrap/cache
chmod 600 /var/www/uncok-room/.env
```

---

## Langkah 10 — Konfigurasi Cron Scheduler

Tambahkan baris berikut ke crontab web server (`crontab -e` sebagai user `www-data` atau root):

```cron
* * * * * cd /var/www/uncok-room && php artisan schedule:run >> /dev/null 2>&1
```

Verifikasi:
```bash
crontab -l | grep schedule:run
```

---

## Langkah 11 — Restart Web Server

```bash
# Nginx + PHP-FPM
sudo systemctl restart nginx
sudo systemctl restart php8.4-fpm

# Atau Apache
sudo systemctl restart apache2
```

---

## Langkah 12 — Smoke Test

Buka browser dan akses URL staging. Lakukan pengecekan cepat:

| Url | Yang Diharapkan |
|-----|----------------|
| `/` | Halaman welcome UNCOK Room |
| `/up` | Response 200 OK |
| `/manifest.json` | JSON manifest PWA |
| `/login` | Halaman login |
| `/offline` | Halaman offline fallback |

Login menggunakan akun super-admin (dari seeder) dan verifikasi seluruh menu berfungsi.

Lanjutkan dengan checklist di [staging-checklist.md](./staging-checklist.md).

---

## Troubleshooting Cepat

| Gejala | Penyebab Mungkin | Solusi |
|--------|-----------------|--------|
| `500 Internal Server Error` | APP_DEBUG=false menyembunyikan error | Cek `storage/logs/laravel.log` |
| `Class 'Barryvdh\Dompdf\Facade\Pdf' not found` | Composer install tidak berjalan atau cache lama | Jalankan ulang `composer install --no-dev` |
| `Route not found` | Route cache belum di-refresh setelah deploy | Jalankan `php artisan route:cache` |
| Foto ruangan tidak tampil | Storage symlink tidak terbuat | Jalankan `php artisan storage:link` |
| Notifikasi tidak muncul | Cache config belum di-refresh | Jalankan `php artisan config:cache` |
