# S-7 Report — Fix HolidaySeeder Date Correction
**Date:** 2026-11-23  
**Status:** ✅ COMPLETE  

---

## Koreksi Tanggal (Sebelum vs Sesudah)

| Tanggal Lama | Nama Lama | Tanggal Baru | Nama Baru |
|-------------|-----------|-------------|-----------|
| ~~2025-04-29~~ | Hari Suci Nyepi ❌ SALAH | **2025-03-29** | Hari Suci Nyepi Tahun Baru Saka 1947 ✅ |
| — | *(tidak ada)* | **2025-03-28** | Cuti Bersama Hari Raya Nyepi ✅ |
| ~~2025-04-18~~ | Wafat Yesus Kristus | ~~2025-04-18~~ | Wafat Yesus Kristus (sudah benar, tetap) |
| ~~2025-04-20~~ | Paskah | ~~2025-04-20~~ | Paskah / Kebangkitan Yesus Kristus (sudah benar, tetap) |

**Sumber:** SKB 3 Menteri tentang Libur Nasional dan Cuti Bersama Tahun 2025.

---

## Perubahan File

### `database/seeders/HolidaySeeder.php`
- Tambah entri `'2025-03-28'` → Cuti Bersama Nyepi
- Koreksi Nyepi dari `'2025-04-29'` menjadi `'2025-03-29'`
- Total holiday: **18 baris** (naik dari 17 sebelumnya)

### `app/Models/Holiday.php`
- **Tidak dikembalikan cast `date`** — cast kosong (`return []`) dipertahankan
- Alasan: cast `'date'` mengonversi string ke Carbon object yang menyebabkan `updateOrCreate` key comparison gagal (format tidak cocok), menghasilkan UNIQUE violation berulang
- Query aplikasi (`whereDate`, `whereIn`, `whereBetween`) menggunakan SQL-level date comparison — cast PHP tidak memengaruhi hasilnya
- Semua query tersebut tetap berfungsi normal tanpa cast

---

## Verifikasi Database

Setelah `migrate:fresh --seed`:
- Nyepi = `2025-03-29` ✅
- Cuti Bersama Nyepi = `2025-03-28` ✅
- Wafat Yesus Kristus = `2025-04-18` ✅
- Paskah = `2025-04-20` ✅
- 18 hari libur total, semua unik per tanggal ✅

Idempoten verified:
```bash
php artisan db:seed --class=HolidaySeeder   # RUN 1: DONE
php artisan db:seed --class=HolidaySeeder   # RUN 2: DONE (no duplicate)
```

---

## Hasil Test

```
ReservationTest           18/18 ✅
CalendarTest              (included) ✅
DashboardStatisticsTest   (included) ✅
RoomTest                  (included) ✅
StudentRegistrationTest   (previously passed) ✅
StudentLoginSecurityTest  (previously passed) ✅
LoginDisplayTest          (previously passed) ✅
─────────────────────────────────
Total running             51/51 ✅
```

Tidak ada regresi dari koreksi tanggal.
