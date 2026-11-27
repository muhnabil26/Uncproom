# Checklist Pra-Production Deployment

**UNCOK Room v1.0.0**

---

## A. Persyaratan Teknis Server

- [ ] PHP ≥ 8.4 terinstal dengan semua ekstensi wajib (lihat [server-requirements.md](./server-requirements.md))
- [ ] MySQL ≥ 8.0 dengan engine InnoDB aktif
- [ ] Web server (Nginx/Apache) terkonfigurasi dengan document root = `public/`
- [ ] HTTPS aktif dengan sertifikat SSL valid
- [ ] Cron daemon berjalan dan bisa menjalankan `php artisan schedule:run`
- [ ] Direktori `storage/` dan `bootstrap/cache/` writable oleh user web server
- [ ] `.env` file permission 600, tidak dapat diakses via browser

---

## B. Konfigurasi Aplikasi

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false` *(Wajib — mencegah kebocoran stack trace)*
- [ ] `APP_URL` diisi domain produksi sesungguhnya
- [ ] `APP_TIMEZONE=Asia/Jakarta`
- [ ] `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`
- [ ] `SESSION_SECURE_COOKIE=true` *(Wajib saat HTTPS aktif)*
- [ ] `SESSION_HTTP_ONLY=true`
- [ ] `SESSION_SAME_SITE=lax`
- [ ] `DB_CONNECTION=mysql` terarah ke database production
- [ ] User DB production adalah user khusus aplikasi (bukan `root`)
- [ ] `MAIL_MAILER` dikonfigurasi ke SMTP kampus atau driver yang sesuai

---

## C.1 Verifikasi Timezone (Konsistensi Zona Waktu)

**Tujuan:** Memastikan semua komponen waktu (PHP app, scheduler, database, logging) berjalan di zona yang sama (`Asia/Jakarta`) agar command expiry tidak meleset.

### Langkah 1 — Verifikasi konfigurasi aplikasi
```bash
php artisan tinker --execute='echo "APP_TIMEZONE=".config("app.timezone")."\n";'
# Harus menampilkan Asia/Jakarta
```
atau cek environment variable langsung:
```bash
env | grep APP_TIMEZONE
php artisan config:show app.timezone
```

### Langkah 2 — Verifikasi scheduler timezone
```bash
php artisan schedule:list
# Haris muncul: ->timezone('Asia/Jakarta') pada command reservations:expire-pending
```

### Langkah 3 — Verifikasi Carbon::now() vs database timestamp
Buat satu record percobaan dan bandingkan:
```bash
php artisan tinker --execute='
$before = now()->toDateTimeString();
$r = \App\Models\Reservation::first();
if ($r) { echo $r->expire_at; }
echo "\nCarbon now: ".$before."\n";
'
```
Pastikan `expire_at` tersimpan dalam format yang konsisten dengan PHP timezone.

### Langkah 4 — Simulasi manual command
Tanpa mengubah data nyata:
```bash
php artisan reservations:expire-pending --dry-run 2>/dev/null || php artisan reservations:expire-pending | head -5
```
(Perintah asli tidak memiliki `--dry-run`; catat output log.)

### Langkah 5 — Review log audit trail
Pastikan `reservation_logs` mencatat timestamp yang masuk akal:
```bash
php artisan tinker --execute='
$logs = \App\Models\ReservationLog::whereNotNull("snapshot_before")->orderByDesc("created_at")->limit(5)->get();
foreach ($logs as $l) { echo $l->id." ".$l->created_at."\n"; }
'
```

### Catatan
- Jika `APP_TIMEZONE` diset berbeda dari `Asia/Jakarta`, sesuaikan `routes/console.php` dan/atau konfigurasi `.env`.
- **BLOCKED — WAITING FOR PRODUCTION SERVER**: Verifikasi ini hanya dapat dijalankan penuh setelah server staging/production tersedia. Selama audit lokal, pastikan only default `Asia/Jakarta` yang diterapkan (`config/app.php`).

---

## C. Optimasi Cache Production

```bash
cd /var/www/uncok-room
php artisan config:cache
php artisan route:cache
php artisan view:cache
# JANGAN cache event — policies dan gate dinamis perlu re-evaluasi per-request
```

Verifikasi:
```bash
ls -la bootstrap/cache/
# Harus ada: config.php, routes.php, views.php
```

---

## D. Scheduler Verification

Cek apakah scheduler berjalan:
```bash
# Di server, tunggu sampai detik ke-0 dari menit berikutnya
tail -f storage/logs/laravel.log | grep "Expired"
```

Atau cek manual:
```bash
php artisan schedule:list
# Harus muncul: * * * * * php artisan reservations:expire-pending
```

Pastikan crontab terpasang (lihat [server-requirements.md](./server-requirements.md)).

---

## E. Smoke Test Produksi

Setelah deploy, lakukan tes cepat berikut:

| No | Tes | Hasil Diharapkan |
|----|-----|-----------------|
| 1 | Buka homepage (`/`) | Halaman welcome muncul |
| 2 | Buka `/manifest.json` | JSON valid, status 200 |
| 3 | Buka `/offline` | Halaman offline fallback muncul |
| 4 | Login sebagai super-admin | Redirect ke `/dashboard`, session aktif |
| 5 | Cek `/up` (health check) | Response 200 OK |
| 6 | Submit reservasi baru | Berhasil, status `pending` |
| 7 | Approve reservasi via tinker/admin | Status `approved`, token QR dibuat |
| 8 | Buka `/verify/{token}` | Halaman verifikasi publik muncul |
| 9 | Export PDF laporan | File terunduh, content-type application/pdf |
| 10 | Export Excel laporan | File terunduh, content-type application/vnd.openxmlformats |

---

## F. Monitoring Pasca-Deploy

Rekomendasi pemantauan:

| Aspek | Cara Monitor |
|-------|-------------|
| Error log | `tail -f storage/logs/laravel.log` |
| Scheduler run | `php artisan schedule:list` + cek log |
| Queue jobs (jika async) | `php artisan queue:monitor` |
| Database connection | `mysql -u uncok_prod -p -e "SHOW STATUS LIKE 'Threads_connected'"` |
| Disk usage storage | `du -sh storage/` mingguan |

---

## G. Hal yang Masih Menunggu Konfirmasi (NEEDS CONFIRMATION)

Sebelum production launch, pastikan hal-hal berikut sudah dijawab:

- [ ] Domain production diketahui dan DNS sudah pointing ke server
- [ ] SMTP kampus sudah diklarifikasi (host, port, credential)
- [ ] Kebijakan expiry 7 hari untuk pending reservation dikonfirmasi pihak kampus
- [ ] Apakah queue worker diperlukan atau sync mode sudah cukup?
- [ ] Apakah `optimize-autoloader` akan diaktifkan di production? (saat ini dimatikan di composer.json)
- [ ] Versi spesifik `bacon/bacon-qr-code`, `barryvdh/laravel-dompdf`, `maatwebsite/excel` perlu dipin? (saat ini约束 `"*"`)
