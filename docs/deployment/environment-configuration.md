# Konfigurasi Environment (.env)

**UNCOK Room v1.0.0**

---

## ⚠️ Peringatan Keamanan

File `.env` **TIDAK PERNAH** masuk ke repository Git. Pastikan `.gitignore` mengandung baris:

```
.env
.env.backup
.env.production
```

Proyek ini sudah memiliki konfigurasi tersebut. Verifikasi sebelum push ke remote.

---

## Konfigurasi Development (sudah aktif)

Konfigurasi ini digunakan saat menjalankan `php artisan serve` lokal. Tidak diubah selama deployment.

```dotenv
APP_NAME="UNCOK Room"
APP_ENV=local
APP_KEY=<sudah di-generate>
APP_DEBUG=true
APP_URL=http://localhost:8000

APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_FAKER_LOCALE=en_US

DB_CONNECTION=sqlite
# DB_DATABASE路径已经在database/database.sqlite

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=false  # tidak perlu di local HTTP

QUEUE_CONNECTION=database
CACHE_STORE=database
```

---

## Konfigurasi Staging / Production (harus diisi)

Salin baris berikut ke file `.env` di server staging/production:

```dotenv
# ── Aplikasi ──────────────────────────────────────────────
APP_NAME="UNCOK Room"
APP_ENV=production
APP_DEBUG=false                    # WAJIB false di production
APP_URL=https://<domain-staging>   # TODO: GANTI dengan domain sesungguhnya
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_TIMEZONE=Asia/Jakarta          # Scheduler berbasis zona ini

# APP_KEY — JANGAN generate ulang jika aplikasi sudah memiliki data terenkripsi
# APP_KEY=<key-yang-sudah-ada>

# ── Database MySQL / InnoDB ───────────────────────────────
DB_CONNECTION=mysql
DB_HOST=<host-database>            # TODO: NEEDS CONFIRMATION IP/host DB server
DB_PORT=3306
DB_DATABASE=uncok_staging          # TODO: GANTI nama database sesuai kesepakatan
DB_USERNAME=uncok_staging          # TODO: GANTI user khusus aplikasi (bukan root)
DB_PASSWORD=<strong-password>      # TODO: NEEDS CONFIRMATION password dari admin DB

# ── Session ───────────────────────────────────────────────
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true         # WAJIB true ketika HTTPS aktif
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

# ── Cache & Queue ────────────────────────────────────────
CACHE_STORE=database
QUEUE_CONNECTION=database          # sync — jobs diproses inline saat ini

# ── Mail / Notifikasi Email ───────────────────────────────
# TODO: NEEDS CONFIRMATION — SMTP kampus belum diketahui
MAIL_MAILER=smtp
MAIL_HOST=<smtp.uncok.ac.id>       # TODO: NEEDS CONFIRMATION
MAIL_PORT=587                      # STARTTLS (atau 465 untuk SSL)
MAIL_USERNAME=<noreply@uncok.ac.id> # TODO: NEEDS CONFIRMATION
MAIL_PASSWORD=<app-password>       # TODO: NEEDS CONFIRMATION
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@uncok.ac.id"
MAIL_FROM_NAME="${APP_NAME}"

# ── Logging ───────────────────────────────────────────────
LOG_CHANNEL=stack
LOG_LEVEL=error                    # Hanya error di production
```

---

## Checklist Konfigurasi Pra-Deploy

| No | Item | Status |
|----|------|--------|
| 1 | `APP_DEBUG=false` | ⬜ |
| 2 | `APP_URL` diisi domain staging | ⬜ |
| 3 | `APP_TIMEZONE=Asia/Jakarta` | ⬜ |
| 4 | `DB_CONNECTION=mysql` di-set | ⬜ |
| 5 | `DB_DATABASE` sesuai database staging | ⬜ |
| 6 | User DB khusus dibuat (bukan `root`) | ⬜ |
| 7 | `SESSION_SECURE_COOKIE=true` | ⬜ |
| 8 | `.env` tidak bisa diakses via browser | ⬜ |
| 9 | `APP_KEY` sudah di-generate di server | ⬜ |
| 10 | SMTP konfigurasi diisi (jika notifikasi email diperlukan) | ⬜ |

---

## Hal yang TIDAK Boleh Dilakukan

1. **Jangan** menambahkan `.env` ke Git
2. **Jangan** meng-share isi `.env` melalui chat atau email plaintext
3. **Jangan** mengubah `APP_KEY` setelah data terenkripsi ada di database (hash password, session, dll akan rusak)
4. **Jangan** menjalankan `migrate:fresh` di server yang berisi data pengguna
