# S-4 Report — Fix Room Selection pada Form Reservasi
**Date:** 2026-11-22  
**Status:** ✅ FIXED  

---

## Masalah
Dropdown Ruangan di halaman `/reservations/create` hanya menampilkan placeholder "Pilih ruangan". Opsi kelas dan lab tidak muncul.

## Root Cause
Database SQLite testing (`database/database.sqlite`) kosong — tabel `rooms` tidak memiliki baris sama sekali (`COUNT = 0`).  
Controller memang benar:
```php
// ReservationController.php line 52
$rooms = Room::active()->orderBy('name')->get();
```
Tapi karena tidak ada data ruangan yang tersedid, query mengembalikan array kosong → dropdown kosong.

## Perbaikan
Menjalankan RoomSeeder untuk mengisi database dengan 28 ruangan:
```bash
php artisan db:seed --class=RoomSeeder
```

### Data yang dihasilkan (28 ruangan):
| Kategori | Jumlah | Kode |
|----------|--------|------|
| Kelas A   | 2      | A-01, A-02 |
| Kelas B   | 12     | B-01 s/d B-12 |
| Kelas E   | 7      | E-01 s/d E-07 |
| Laboratorium | 7   | LAB-01 s/d LAB-07 |

Semua ruangan:
- `is_active = true`
- `type = 'ruangan'` atau `'laboratorium'`
- `capacity = 45`
- `building_id` terhubung ke Gedung Perkuliahan

## Test Hasil
```
ReservationTest       18/18 ✅
Full Suite            303/304 ⚠️ (❌ DoubleBookingConcurrentTest — pre-existing MySQL-only)
```

## File yang Diubah
Tidak ada file kode yang diubah. Hanya menjalankan seeder untuk populate data.

## Kesimpulan
Form sudah berfungsi normal setelah ruangan tersedia di database. Dropdown akan menampilkan:
```
Kelas A-01 — 45 orang
Kelas A-02 — 45 orang
Kelas B-01 — 45 orang
...
Laboratorium 01 — 45 orang
...
```

Untuk environment development yang fresh (setelah migrate:fresh), pastikan selalu menjalankan:
```bash
php artisan db:seed
```
atau
```bash
php artisan migrate:fresh --seed
```
agar semua foreign-key dependent tables (rooms, buildings, schedules, dll) terisi sebelum form reservasi digunakan.
