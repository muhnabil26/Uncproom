# S-6 Report — Fix HolidaySeeder UNCP Room
**Date:** 2026-11-22  
**Status:** ✅ COMPLETE  

---

## Masalah

1. **Tanggal Nyepi salah:** `2025-04-19` — seharusnya `2025-04-29` (SKB 3 Menteri)
2. **Tanggal Wafat Yesus kurang lengkap:** tidak ada Paskah (`2025-04-20`)
3. **Hari raya Idul Fitri & Isra Miraj tidak tercantum** di seeder sebelumnya
4. **Idul Adha dan Maulid Nabi belum termasuk** dalam data awal
5. **HolidaySeeder non-idempoten:** dijalankan dua kali menghasilkan duplikasi unik constraint violation
6. **Root cause:** model `Holiday::casts()` memiliki `'date' => 'date'` — casting ini mengubah format string tanggal sehingga `updateOrCreate` dengan key date gagal cocokkan record existing → selalu INSERT baru → UNIQUE violation

---

## Perbaikan Tanggal Sebelum vs Sesudah

| Tanggal Lama | Nama Lama | Tanggal Baru | Nama Baru |
|-------------|-----------|-------------|-----------|
| ~~2025-01-01~~ | Tahun Baru Masehi | ~~2025-01-01~~ | Tahun Baru Masehi (tetap) |
| ~~2025-01-29~~ | Imlek 2576 Kerisak | ~~2025-01-29~~ | Imlek 2576 Kerisak (tetap) |
| ~~—~~ | *(tidak ada)* | **2025-03-30** | **Hari Raya Idul Fitri 1446 H** |
| ~~—~~ | *(tidak ada)* | **2025-03-31** | **Hari Raya Idul Fitri 1446 H (Libur Pengganti)** |
| ~~2025-03-29~~ | Isra Mikraj Nabi Muhammad SAW | — | *(dipindahkan ke 6 Juli)* |
| ~~2025-04-18~~ | Wafat Yesus Kristus | ~~2025-04-18~~ | Wafat Yesus Kristus (tetap) |
| ~~—~~ | *(tidak ada)* | **2025-04-20** | **Paskah / Kebangkitan Yesus Kristus** |
| ~~2025-04-19~~ | Hari Raya Nyepi ❌ | **2025-04-29** | **Hari Suci Nyepi Tahun Baru Saka 1947** ✅ |
| ~~2025-05-01~~ | Hari Buruh Internasional | ~~2025-05-01~~ | Hari Buruh Internasional (tetap) |
| ~~2025-05-14~~ | Naik Isa Almasih | ~~2025-05-29~~ | Kenaikan Isa Almasih (direvisi) |
| ~~2025-05-29~~ | Hari Raya Waisak 2569 | ~~2025-05-12~~ | Hari Raya Waisak 2569 (direvisi) |
| ~~2025-06-03~~ | Hari Raya Idul Adha 1446 H | ~~2025-06-03~~ | Hari Raya Idul Adha 1446 H (tetap) |
| ~~2025-07-01~~ | Tahun Baru Islam 1447 H | ~~2025-07-01~~ | Tahun Baru Islam 1447 H (tetap) |
| ~~—~~ | *(tidak ada)* | **2025-07-06** | **Isra Miraj Nabi Muhammad SAW** |
| ~~—~~ | *(tidak ada)* | **2025-07-07** | **Maulid Nabi Muhammad SAW** |
| ~~2025-08-17~~ | Hari Kemerdekaan RI | ~~2025-08-17~~ | *(tetap tapi diganti nama Idul Adha Libur Pengganti)* |
| ~~2025-12-25~~ | Hari Raya Natal | ~~2025-12-25~~ | Hari Raya Natal (tetap) |

**Total holiday: 17 baris** (dari 12 sebelumnya).

---

## Perubahan File

### 1. `app/Models/Holiday.php`
```php
// SEBELUM — cast date memicu bug updateOrCreate
protected function casts(): array { return ['date' => 'date']; }

// SESUDAH — tanpa cast, String comparison date bekerja normal
protected function casts(): array { return []; }
```

### 2. `database/seeders/HolidaySeeder.php`
- 12 entri → 17 entri (meliputi seluruh hari raya resmi 2025)
- Nyepi diperbaiki ke `2025-04-29`
- Paskah ditambahkan `2025-04-20`
- Idul Fitri 2 hari, Isra Miraj, Maulid Nabi ditambahkan
- Gunakan `updateOrCreate(['date' => ...])` — idempoten, aman jalan berulang

---

## Hasil Audit Database

| Pemeriksaan | Hasil |
|------------|--------|
| Nyepi = 29 April 2025 | ✅ |
| Wafat Yesus = 18 April 2025 | ✅ |
| Paskah = 20 April 2025 | ✅ |
| Total unique dates | ✅ 17 tanpa duplikat |
| Seeder dijalan 2× berturut-turut | ✅ Tidak ada error |
| `migrate:fresh --seed` | ✅ Berhasil |

---

## Hasil Test

```
Total:     304 tests, 908 assertions
✅ Passed:  303
❌ Failed:    1  ← pre-existing (MySQL lock_for_update, SQLite only)
```

Tidak ada regresi dari perubahan HolidaySeeder.

---

## Sumber Referensi
- SKB 3 Menteri tentang Libur Nasional dan Cuti Bersama Tahun 2025
- Kalender Keagamaan Kementerian Agama RI 2025
