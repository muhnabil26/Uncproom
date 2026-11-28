# Phase 4 Stage C — Laporan Eksekusi: Calendar N+1 + Schedule Query

**Project:** UNCP Room · **Tanggal:** 2026-11-28 · **Branch:** `main` (di atas `c16c721`)
**Rencana:** `.opencode/plan/performance-stage-c-audit.md` (disetujui)
**Sifat perubahan:** read-only query consolidation + eager loading — **tidak ada perubahan schema, data, markup kalender, authorization, atau business logic.**

---

## 1. Perubahan yang Dikerjakan

### C-1 — Eager `user` view hari (HIGH)
- `CalendarController::showDay`: `Reservation::…->with('user')->get()` — N query `users` (N+1) → **1 query `whereIn` PK**.
- View `calendar/day.blade.php:82-84` (`$res->user->name`) tak berubah.

### C-2 — Gabungkan 7 query jadwal mingguan (HIGH)
- `getSchedulesForDateRange` (sebelum: loop 7 × `getSchedulesForDate` = 6-7 query `schedules` + 6-7 eager `rooms`) → **1 query**:
  `Schedule::whereIn('day', $days)->where('is_active', true)`
  `->where('effective_start_date','<=',max($dates))`
  `->where('effective_end_date','>=',min($dates))`.
- **Ekuivalensi terjamin:** sel view minggu (`calendar/week.blade.php:38,88`) sudah mem-filter ulang `effective_start_date <= $date && effective_end_date >= $date` per sel — set range dari controller boleh superset per-range, tampilan tetap identik. Jadwal minggu lain tetap ke-exclude (start > akhir minggu / end < awal minggu).
- Hari mapping (Indonesian/English + locale) diekstrak ke `mapDayName()` — logika identik dengan peta lama.

### C-4 — Hapus eager room tak terpakai (LOW)
- `with('room:id,name,code')` dihapus dari query jadwal (day & week) — **tidak ada view** (`calendar/day|week|month.blade.php`) yang mengakses `sched->room`; hanya atribut sendiri + `room_id`.

### C-3 — Dropdown gedung: `pluck + whereIn` (MEDIUM)
- 3 blok duplikat `Room::pluck('building_id') → map(Building::find)` (1 + B query per halaman, B = jumlah gedung) → helper `getBuildingsForFilter()`:
  `Building::whereIn('id', $ids)` + `sortBy($ids->search(id))` = **2 query tetap**, **urutan dropdown dipertahankan** sesuai urutan pluck (first-occurrence) → tampilan filter tidak berubah.

### Tidak dikerjakan (sesuai audit)
- Index `schedules` — **ditunda, wajib bukti EXPLAIN**.
- `showMonth` tak disentuh (sudah efisien per jenis data).
- Inkonsistensi `Carbon::setLocale` (ada di day/week, tak ada di month) — business logic, tak disentuh.
- Migration Stage A/B tak disentuh; tak ada index baru.

## 2. Test Baru

`tests/Feature/CalendarQueryTest.php` (4 test):

| Test | Mengunci |
|---|---|
| `test_day_view_eagerloads_reservation_users_without_n_plus_one` | View hari render nama 2 user; query `users` ≤ 2 (auth + 1 whereIn) — N+1 hilang |
| `test_week_view_runs_single_schedule_query` | Halaman minggu = **tepat 1** query `schedules` (sebelum: 6-7) |
| `test_week_view_schedule_set_equivalence` | Ekuivalensi set: jadwal aktif penuh + mid-week + jumat sepekan MASUK; jadwal minggu depan / minggu lalu KELUAR |
| `test_building_dropdown_runs_constant_queries_and_keeps_order` | Tak ada lookup `buildings` per-id; total query `buildings` ≤ 2; urutan dropdown = urutan pluck first-occurrence |

Test lama **tidak dihapus/diubah**: `CalendarTest` (7), `CalendarCssVerificationTest` (3), `CalendarAssetRenderTest` (1) tetap pass.

## 3. Benchmark Query Count (sebelum / sesudah)

Metode: skrip test sementara log-only (`_BenchStageCTest.php`, dihapus setelahnya) — seed 3 gedung + 10 room + 30 jadwal (sebagian hanya mid-week) + 60 reservasi (10 di hari ini, user berbeda-beda) + 2 libur; `DB::getQueryLog()` per request sebagai admin, SQLite `:memory:`.

| Halaman | Sebelum | Sesudah | Selisih |
|---|---|---|---|
| `calendar?view=month` | 19 query (buildings: 11) | **10 query** (buildings: 2) | −9 |
| `calendar?view=week` | 28 query (schedules: 6, rooms: 7) | **9 query** (schedules: 1, rooms: 2) | −19 |
| `calendar?view=day` (N=10 reservasi hari ini) | 29 query (users: 11, buildings: 11) | **10 query** (users: 1, buildings: 2) | −19 |

Sebelumnya day view tumbuh linear dengan N (reservasi hari itu) dan B (gedung); sekarang **konstan**.

## 4. Hasil Validasi

| Validasi | Hasil |
|---|---|
| `CalendarTest` (7) | ✅ pass |
| `CalendarCssVerificationTest` (3) | ✅ pass |
| `CalendarAssetRenderTest` (1) | ✅ pass |
| `CalendarQueryTest` baru (4) | ✅ pass |
| Benchmark query count sebelum/sesudah | ✅ tercatat di atas |
| Full suite | ✅ **356 test, 0 gagal, 0 error** (351 pass + 5 skip) |
| Laravel Pint (file yang diubah) | ✅ clean |

**Catatan 5 skip:** `DoubleBookingConcurrentTest` (2) + `MaintenanceReportConcurrencyTest` (3) — test konkurensi yang butuh koneksi `mysql_test`; **otomatis skip karena MySQL down** (guard `markTestSkipped` bawaan test, bukan akibat Stage C). Jika MySQL hidup, 5 test ini akan jalan.

## 5. Keterbatasan — EXPLAIN

MySQL dev (127.0.0.1:3306) **down** selama eksekusi Stage C dan tidak di-start paksa (sesuai ketentuan; restart hanya via Laragon GUI). Konsekuensi:
- EXPLAIN query `schedules`/`reservations` **belum dijalankan** — index `schedules(is_active, day, effective_*)` **tetap ditunda** (belum ada bukti EXPLAIN → sesuai aturan "jangan tambah index tanpa bukti EXPLAIN").
- Metrik validasi Stage C = **query count** (SQLite `:memory:`) + ekuivalensi output (test ekuivalensi set jadwal & urutan dropdown). **Tidak diklaim validasi EXPLAIN/index.**

## 6. Git

| Commit | Isi |
|---|---|
| `8a7e235` — `perf(calendar): optimize calendar and schedule queries` | C-1…C-4: `CalendarController` + `CalendarQueryTest` (1 commit gabungan — commit dibuat manual oleh user, dipertahankan sesuai keputusan) |
| `docs: add performance stage C report and audit` (commit berikutnya) | `performance-stage-c.md` + `performance-stage-c-audit.md` di `.opencode/plan/` |

Skrip sementara (`_BenchStageCTest.php`, file commit temp, file bench temp) dihapus. Working tree bersih setelah commit docs.

## 7. Risiko / Catatan

- Ekuivalensi minggu: dijamin view re-filter per sel; test set-equivalence mengunci perilaku (mid-week masuk, minggu lain keluar).
- Dropdown gedung: urutan `search()` first-occurrence = urutan lama; test mengunci urutan vs sumber pluck.
- `mapDayName` mempertahankan dukungan dua locale lama (Indonesian & English); `Carbon::setLocale` tetap dipanggil di tempat yang sama (setelah query jadwal).
- Tak ada perubahan authorization: `calendar.index` tetap grup `auth` semua role, data global kampus.

## Status

Stage C selesai: **full suite 356 test tanpa kegagalan** (351 pass + 5 skip lingkungan-MySQL), Pint clean, commit dibuat, working tree bersih. EXPLAIN index schedules **belum tervalidasi** (MySQL down) — tetap ditunda. Siap Stage D (export streaming/limit) bila disetujui.
