# Prosedur Migrasi Database

**UNCOK Room v1.0.0**

---

## Ringkasan Migration yang Ada

Total **18 file migration** akan dijalankan di database staging/production:

| No | File | Tabel | Keterangan |
|----|------|-------|------------|
| 1 | `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` | Autentikasi dasar |
| 2 | `0001_01_01_000001_create_cache_table.php` | `cache` | Cache store database |
| 3 | `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` | Queue system |
| 4 | `0001_01_01_000003_create_sessions_table.php` | — | *Duplicate* dari no. 1 (Laravel 11+ memisahkannya) |
| 5 | `2026_01_01_000001_create_roles_table.php` | `roles` | 5 role: super-admin, admin-kampus, petugas-lab, dosen, mahasiswa |
| 6 | `2026_01_01_000002_alter_users_table_add_role_and_details.php` | (alter `users`) | Kolom `role_id`, `phone`, `identity_number`, `is_active` |
| 7 | `2026_01_02_000001_create_buildings_table.php` | `buildings` | Gedung kampus |
| 8 | `2026_01_02_000002_create_rooms_table.php` | `rooms` | Ruangan + unique constraint `(building_id, code)` |
| 9 | `2026_01_02_000003_create_facilities_table.php` | `facilities` | Fasilitas ruangan |
| 10 | `2026_01_02_000004_create_lab_assignments_table.php` | `lab_assignments` | Pivot petugas-lab ↔ ruangan |
| 11 | `2026_01_02_000005_create_facility_room_table.php` | `facility_room` | Pivot fasilitas ↔ ruangan |
| 12 | `2026_01_03_000001_create_schedules_table.php` | `schedules` | Jadwal kuliah rutin |
| 13 | `2026_01_03_000002_create_holidays_table.php` | `holidays` | Hari libur kampus |
| 14 | `2026_01_03_000003_create_reservations_table.php` | `reservations` | Reservasi + enum status + foreign keys |
| 15 | `2026_01_03_000004_create_reservation_logs_table.php` | `reservation_logs` | Audit trail perubahan status |
| 16 | `2026_11_14_071808_create_notifications_table.php` | `notifications` | Notifikasi database Laravel |
| 17 | `2026_11_14_071842_add_status_columns_to_reservation_logs_table.php` | (alter `reservation_logs`) | Kolom `status_before`, `status_after`, `snapshot_*` |
| 18 | `2026_11_14_080014_add_verification_token_to_reservations_table.php` | (alter `reservations`) | Kolom `verification_token` UNIQUE untuk QR |

> **Catatan:** Migration no. 4 (`create_sessions_table`) mungkin sudah dibuat oleh no. 1. Laravel akan lewati jika tabel sudah ada — tidak berbahaya.

---

## Prosedur Migrasi Aman (Tanpa migrate:fresh)

### Langkah 1 — Buat database kosong

```sql
-- Contoh menggunakan MySQL CLI
CREATE DATABASE uncok_staging CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Buat user khusus aplikasi dengan privilege minimum
CREATE USER 'uncok_staging'@'localhost' IDENTIFIED BY '<strong-password>';
GRANT SELECT, INSERT, UPDATE, DELETE ON uncok_staging.* TO 'uncok_staging'@'localhost';
FLUSH PRIVILEGES;
```

### Langkah 2 — Konfigurasikan .env

Pastikan nilai berikut sudah benar di `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=<host>
DB_PORT=3306
DB_DATABASE=uncok_staging
DB_USERNAME=uncok_staging
DB_PASSWORD=<strong-password>
```

### Langkah 3 — Jalankan migration

```bash
cd /var/www/uncok-room
php artisan migrate --force
```

Perintah `--force` diperlukan karena `APP_ENV=production`.

### Langkah 4 — Verifikasi migrasi berhasil

```bash
php artisan migrate:status
```

Semua baris harus bertanda `Ran`. Jika ada yang `Pending`, jalankan ulang tanpa `--force` terlebih dahulu, lalu coba lagi.

### Langkah 5 — Seeder opsional (hanya untuk inisialisasi)

```bash
# Hanya role (diperlukan agar aplikasi bisa berjalan)
php artisan db:seed --class=RoleSeeder

# User default (opsional — untuk demo/login pertama kali)
php artisan db:seed --class=UserSeeder

# Data master lainnya (opsional)
php artisan db:seed --class=BuildingSeeder
php artisan db:seed --class=FacilitySeeder
php artisan db:seed --class=HolidaySeeder
```

> **PENTING:** Jangan jalankan seeder berulang kali tanpa cek duplikasi. `RoleSeeder` dan `UserSeeder` menggunakan `firstOrCreate` / `updateOrCreate` sehingga aman dijalankan ulang. Seeder lain perlu dicek apakah menghasilkan duplikat.

---

## Kompatibilitas MySQL / InnoDB

| Aspek | Status |
|-------|--------|
| Engine default migrations | `InnoDB` (Laravel default untuk MySQL) |
| Foreign key constraints | Aktif (`foreign_key_constraints => true`) |
| `lockForUpdate()` support | ✅ Diuji dengan `DoubleBookingConcurrentTest` menggunakan koneksi `mysql_test` |
| Unique index `(building_id, code)` di rooms | ✅ Mencegah duplikat kode ruangan per gedung |
| Unique index `verification_token` di reservations | ✅ Mencegah token ganda |
| Enum status reservasi | `pending, approved, rejected, cancelled, expired` |

---

## DILARANG KERAS

- ❌ **Tidak boleh** menjalankan `php artisan migrate:fresh` di server manapun yang mengandung data pengguna atau data penting.
- ❌ **Tidak boleh** menjalankan seeding tanpa konfirmasi dari pemilik aplikasi mengenai data awal yang diinginkan.

---

## Troubleshooting

| Masalah | Solusi |
|---------|--------|
| `SQLSTATE[HY000] [2002] Connection refused` | Periksa DB_HOST dan port; pastikan MySQL listening |
| `Unknown database 'uncok_staging'` | Jalankan `CREATE DATABASE` terlebih dahulu |
| `Access denied for user` | Periksa kredensial di `.env`; pastikan user memiliki grant pada database yang benar |
| `Table 'migrations' doesn't exist` | Jalankan `php artisan migrate --force` tanpa parameter tambahan dulu |
| Duplikasi迁移 setelah restart deploy | Jalankan `php artisan migrate:status` lalu `php artisan migrate --force` ulang (aman, Laravel skip yang sudah ran) |
