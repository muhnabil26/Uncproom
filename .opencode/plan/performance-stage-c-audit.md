# Phase 4 Stage C — Audit & Rencana: Calendar N+1 + Schedule Query

**Project:** UNCP Room · **Tanggal:** 2026-11-28 · **Branch:** `main` @ `c16c721`
**Referensi:** `.opencode/plan/performance-audit-phase-4.md` (H-2, H-3), Stage A (`reservations_reservation_date_index`, komposit `room_id+reservation_date`), Stage B selesai.
**Mode:** READ-ONLY — **tidak ada kode yang diubah** di tahap ini.

---

## 1. Kondisi Kode Saat Ini (Audit)

`CalendarController::index()` dispatch 3 view: `showMonth` / `showWeek` / `showDay`. Semuanya render `calendar.index` (+ include `calendar.month|week|day`). Route `calendar.index` ada di grup `auth` (`ensure.student.verified`, `must.change.password`), **semua role**, data global kampus (jadwal & reservasi publik antar-role) — tidak ada isolasi per-user (by design).

### 1.1 N+1 query yang teridentifikasi

| ID | Lokasi | Temuan | Severity |
|---|---|---|---|
| C-1 | `CalendarController::showDay` (baris 84-86) + `calendar/day.blade.php:82-84` | `$reservations = …->get()` **tanpa eager `user`**; view akses `$res->user->name` → **1 query `users` per reservasi di hari tsb (N+1)** | **HIGH** |
| C-2 | `CalendarController::getSchedulesForDateRange` (baris 178-186) | Loop 7 tanggal × `getSchedulesForDate` = **7 query `schedules` + 7 query eager `rooms`** per halaman minggu | **HIGH** |
| C-3 | `showMonth:68-70`, `showDay:91-93`, `showWeek:118-120` | `Room::pluck('building_id')` → `map(fn($id) => Building::find($id))` = **1 + B query** (B = jumlah gedung) di **ketiga** view (N+1 gedung untuk dropdown filter) | **MEDIUM** |
| C-4 | `getSchedulesForDate:174` | `with('room:id,name,code')` — **tak satu pun** view (`day/week/month.blade`) mengakses `sched->room` (hanya `room_id`, `subject_name`, `start_time`, `end_time`, `lecturer_name`, `day`) → over-fetch; eager ini ikut ×7 di view minggu | **LOW** |

### 1.2 Query lain per halaman (baseline)

| View | Query saat ini (B=gedung, N=reservasi hari tsb) |
|---|---|
| month | rooms(1)+building-eager(1) + schedules(1) + reservations(1) + holidays(1) + pluck(1) + **find×B** + composer-notif(2) + user/role(2) = **10 + B** |
| week | rooms(1)+beager(1) + **schedules×7 + room-eager×7** + reservations(1) + holidays(1) + pluck(1) + **find×B** + composer(2) + user/role(2) = **24 + B** |
| day | rooms(1)+beager(1) + schedules(1) + s-eager(1) + reservations(1) + **users×N** + holidays(1) + pluck(1) + **find×B** + composer(2) + user/role(2) = **11 + N + B** |

Composer notifikasi = hasil Stage B (2 query, konstan).

### 1.3 `showMonth` — tak ada N+1

View bulan (`calendar/month.blade.php`) hanya akses atribut sendiri dari `schedules`/`reservations` (`day`, `room_id`, `subject_name`, `purpose`, status, dst) — **tidak** ada akses relasi → bersih. `reservation_date` range query memakai `reservations_reservation_date_index` (Stage A) ✓.

## 2. Kompatibilitas dengan Index Stage A

| Query | Index | Catatan |
|---|---|--- |
| `reservations` range (`whereBetween/whereDate/whereIn`) | `reservations_reservation_date_index` ✓ (+ komposit `room_id,reservation_date`) | range scan, bukan full scan |
| `schedules` (is_active + effective_* + day) | **tidak ada index relevan** (hanya FK `room_id`, `lecturer_id`) | full scan — tabel kecil (order puluhan–ratusan baris) → scan murah. Stage A sengaja skip index schedules (audit L-5). **1 scan ×1 (setelah C-2) vs ×7 = menang tanpa index baru.** |
| `users` eager (C-1) | PK `whereIn` ✓ | 1 query |
| `buildings` (C-3) | PK `whereIn` ✓ | 1 query |
| `holidays` | full scan tabel kecil | wajar, tak di-index |

**Kesimpulan: Stage C tidak butuh index baru.** Bila EXPLAIN di skala nyata menunjukkan schedules jadi bottleneck (riwayat: dev MySQL), kandidat: `schedules(is_active, day, effective_start_date, effective_end_date)` — keputusan ditunda, wajib bukti EXPLAIN (MySQL sedang down — lihat §6).

## 3. Rencana Optimasi (tanpa perubahan kode)

### C-1 — Eager `user` di view hari (HIGH)
`showDay`: `Reservation::whereDate(…)->whereIn('status',…)->with('user')->get()`.
N query `users` → **1 query** (`whereIn` PK). View tak berubah.

### C-2 — Gabungkan 7 query jadwal mingguan jadi 1 (HIGH)
Ganti loop di `getSchedulesForDateRange` dengan 1 query:
- `days` = himpunan hari-Indo ter-mapping dari 7 tanggal (pakai peta `dayMap` yang sama; Minggu → tak masuk, identik perilaku saat ini).
- `Schedule::whereIn('day', $days)->where('is_active', true)`
  `->where('effective_start_date', '<=', max($dates))`
  `->where('effective_end_date', '>=', min($dates))->get()`

**Bukti ekuivalensi (penting):** sel view minggu (`calendar/week.blade.php:38` & `:88`) **sudah** mem-filter ulang per tanggal: `$s->effective_start_date <= $date && $s->effective_end_date >= $date`. Jadi set dari controller boleh superset per-range (jadwal aktif hanya pertengahan minggu tetap masuk koleksi, tapi hanya tampil di kolom hari yang benar). Union 7 query per-tanggal ≡ query range tunggal: jadwal masuk union ⟺ rentang efektifnya overlap minggu tsb ⟺ `start ≤ akhir && end ≥ awal`. Jadwal di minggu lain (start > akhir minggu / end < awal minggu) tetap ke-exclude ✓. `with('room')` ikut digabung jadi 1 (C-4: **dihapus** karena tak dipakai view — dokumentasikan).
Efek: 14 → **0-1** query (1 bila dipertahankan; rencana: hapus eager room → 1 query saja).

### C-3 — Gedung dropdown: `whereIn` tetap urut (MEDIUM)
Pakai helper kecil (3 baris di controller, bukan class baru):
```php
$ids = Room::distinct()->pluck('building_id')->filter();
$buildings = Building::whereIn('id', $ids)->get()
    ->sortBy(fn ($b) => $ids->position($b->id))->values();
```
- 1 + B query → **2 query**.
- `filter()` meniru perilaku lama `->filter()` (null building_id di-exclude); urut dipertahankan sesuai urutan pluck (identik dengan urutan map lama) → **dropdown tak berubah**.
- Terapkan di 3 view (pakai 1 method bersama, hapus duplikat 3×).

### C-4 — Hapus eager room tak terpakai (LOW)
Bagian dari C-1/C-2: `getSchedulesForDate` kehilangan `with('room:id,name,code')`. Verifikasi grep: tak ada akses `->room` pada `sched` di `calendar/day|week|month.blade.php` ✓.

### Tidak dikerjakan
- `showMonth` tak disentuh (sudah 1 query per jenis data).
- Index schedules — ditunda, wajib bukti EXPLAIN.
- Inkonsistensi `Carbon::setLocale('id')` (ada di day/week, tak ada di month) — business logic, tak disentuh.
- Dropdown gedung tetap **tidak** ikut filter `building/room` (perubahan = perubahan tampilan; di luar scope).

## 4. Risiko Perubahan

| Aspek | Risiko | Mitigasi |
|---|---|---|
| Data | none — semua read-only, tak ada write/schema | — |
| Tampilan | C-2 mengubah koleksi `schedules` dari union-per-tanggal jadi range-superset | view re-filter per sel (week.blade:38/88) → output identik; test ekuivalensi §5 |
| Tampilan | urutan dropdown gedung bisa berubah | `sortBy(position pluck)` = urutan lama; test urutan |
| Authorization | unchanged — route & middleware tak disentuh; data tetap global semua role | test authorization kalender existing |
| Business logic | unchanged — mapping hari Indo, status filter, valid date identik | test ekuivalensi |

## 5. Strategi Regression & Benchmark

**Sistem yang sudah ada (harus tetap pass, tak diubah):**
- `CalendarTest` (7 test: guest redirect, month/week/day render, filter gedung, data pas).
- `CalendarCssVerificationTest` (kelas CSS view week/day/page).
- `CalendarAssetRenderTest` (URL asset + elemen layout).

**Test baru — `tests/Feature/CalendarQueryTest.php`:**
1. `test_day_view_eagerloads_reservation_users`: 2 reservasi hari ini (2 user) → `assertSee` nama user; query log: query `users` ≤ 1 (N+1 hilang).
2. `test_week_view_runs_single_schedule_query`: N jadwal → query log: query yang menyentuh `schedules` == **1** (sebelum: 7).
3. `test_week_view_schedule_set_equivalence`: buat (a) jadwal aktif seluruh minggu, (b) aktif hanya Rabu–Kamis minggu tsb, (c) aktif hanya minggu depan, (d) aktif hanya minggu lalu, (e) hari `jumat` aktif sepekan → `viewData('schedules')` berisi tepat {a, b, e}; {c, d} absen. Kunci ekuivalensi C-2.
4. `test_building_dropdown_query_count_and_order`: B gedung + rooms campur → dropdown `viewData('buildings')` count & urutan = urutan pluck; query log: query `buildings` ≤ 2.

**Benchmark query count sebelum/sesudah (build phase, skrip temp `tests/Feature/_BenchStageCTest.php` — log-only, dihapus setelahnya; pola Stage B):**
- Seed: 3 gedung, 10 room, 30 jadwal (beberapa aktif hanya mid-week), 60 reservasi bulan ini, 2 libur.
- Request: `view=month` (bulan ini), `view=week` (startOfWeek), `view=day` (hari ini) sebagai user admin.
- Ukur total query via `DB::getQueryLog()` + count per tabel (`schedules`, `users`, `buildings`); file out ke temp (stdout termakan wrapper).

**Perkiraan statis (B=3, N = reservasi hari ini):**

| Halaman | Sebelum | Sesudah |
|---|---|---|
| month | 10 + B = **13** | **11** |
| week | 24 + B = **27** | **11** |
| day | 11 + N + B = **14+N** | **11** (flat) |

**Urutan eksekusi build:** C-1 → C-2(+C-4) → C-3 → test baru + benchmark pre (sebelum apply! — catatan: benchmark "sebelum" diambil di awal build, sebelum edit kode) → post → CalendarTest trio + CalendarQueryTest → full suite → Pint → commit terpisah: `perf(calendar): eager-load reservation users on day view`, `perf(calendar): consolidate weekly schedule queries`, `perf(calendar): batch building lookup for filter dropdown`.

## 6. Catatan Lingkungan

- **MySQL dev down** (127.0.0.1:3306 refused; start manual `mysqld.exe` gagal — `plugin` dir kosong, hanya bisa via Laragon GUI; service Windows tak ada). Konsekuensi: **EXPLAIN tahap audit tak bisa dijalankan sekarang**; benchmark query-count memakai SQLite `:memory:` (metrik query count tetap valid). Jika user restart Laragon saat build phase, EXPLAIN query schedules/reservations diambil sebagai bukti tambahan (opsional, tak memblokir).
- Tidak ada perubahan data/migration/commit di tahap audit ini.

## 7. Rekomendasi Prioritas

| Prioritas | Item | Efek |
|---|---|---|
| **HIGH** | C-1 | N+1 users view hari → 1 query (skala: reservasi/hari) |
| **HIGH** | C-2 (+C-4) | 14 query jadwal minggu → 1 (tiap load halaman minggu) |
| **MEDIUM** | C-3 | 1+B query gedung → 2 (3 halaman) |
| **LOW/ditunda** | Index schedules | hanya bila EXPLAIN menuntut (skala produksi) |

## Status

Audit & rencana selesai — **kode belum diubah, commit belum dibuat, migration tak disentuh**. Menunggu persetujuan untuk Build Mode.
