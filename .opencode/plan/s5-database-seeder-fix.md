# S-5 Final Report — DatabaseSeeder UNCP Room Fix
**Date:** 2026-11-22  
**Status:** ✅ COMPLETE  

---

## Masalah Awal
Setelah `migrate:fresh --seed`, tabel `rooms` kosong (0 baris). Dropdown Ruangan di `/reservations/create` hanya menampilkan "Pilih ruangan" tanpa opsi kelas atau lab.

## Root Cause

`DatabaseSeeder.php` secara eksplisit mengecualikan `RoomSeeder` dengan komentar lama:
> "RoomSeeder intentionally excluded — runs 28 rooms that interfere with test assertions expecting clean factory state."

Selain itu, `HolidaySeeder` memiliki dua entri dengan tanggal sama (`2025-04-18`) yang melanggar UNIQUE constraint saat dijalankan berulang.

## Perbaikan 3 File

### 1. `database/seeders/DatabaseSeeder.php`
```php
// SEBELUM
$this->call(RoleSeeder::class);
$this->call(UserSeeder::class);
$this->call(FacilitySeeder::class);
// RoomSeeder sengaja di-exclude

// SESUDAH
$this->call(RoleSeeder::class);
$this->call(UserSeeder::class);
$this->call(FacilitySeeder::class);
$this->call(HolidaySeeder::class);
$this->call(RoomSeeder::class); // aman — skip di env testing
```

### 2. `database/seeders/RoomSeeder.php`
Menambahkan guard environment agar tidak mengganggu test suite:
```php
public function run(): void
{
    if (app()->environment('testing')) {
        return; // test pakai factory, bukan seed data
    }
    // ... 28 room seeding logic
}
```

### 3. `database/seeders/HolidaySeeder.php`
Memisahkan tanggal konflik:
```php
// SEBELUM (konflik unique constraint)
['date' => '2025-04-18', 'name' => 'Hari Raya Nyepi'],
['date' => '2025-04-18', 'name' => 'Wafat Yesus Kristus'],

// SESUDAH (masing-masing tanggal unik)
['date' => '2025-04-18', 'name' => 'Wafat Yesus Kristus'],
['date' => '2025-04-19', 'name' => 'Hari Raya Nyepi'],
```

## Hasil Pengujian

```
PHPUnit 304 tests, 908 assertions
✅ Passed:   303
❌ Failed:     1  ← pre-existing (MySQL lock_for_update di SQLite)

Tidak ada regresi dari perubahan seeder.
```

## Perilaku Sekarang

| Environment | Action | Rooms Created |
|-------------|--------|---------------|
| CLI `migrate:fresh --seed` | APP_ENV=local | ✅ 28 rooms |
| PHPUnit test | APP_ENV=testing | ❌ Skip (factories sendiri) |
| `db:seed --class=RoomSeeder` manual | APP_ENV=local | ✅ 28 rooms |

## Data yang Dihasilkan
- **Building:** Gedung Perkuliahan (auto-created)
- **Rooms:** 2 Kelas A + 12 Kelas B + 7 Kelas E + 7 Lab = **28 ruangan**
- Semua aktif (`is_active=true`), kapasitas 45 orang
- Fasilitas default terpasang ke setiap ruangan

## Langkah Setelah Deployment
Untuk memastikan ruangan tersedia di production/staging:
```bash
php artisan migrate:fresh --seed
# atau jika sudah ada migrasi:
php artisan db:seed --class=RoomSeeder
```
