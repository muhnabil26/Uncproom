# Phase 4 Stage B — Laporan Eksekusi: Dashboard Aggregate + Unread Notification Layout

**Project:** UNCP Room · **Tanggal:** 2026-11-28 · **Branch:** `main` (di atas `e7c0180`)
**Rencana:** `.opencode/plan/performance-stage-b-audit.md` (disetujui) · **Audit master:** `.opencode/plan/performance-audit-phase-4.md` (M-1, H-4)
**Sifat perubahan:** read-only aggregation + konsolidasi query — **tidak ada perubahan schema, data, authorization, atau markup UI.**

---

## 1. Perubahan yang Dikerjakan

### B-1 — View composer notifikasi (HIGH)
- `app/Providers/AppServiceProvider.php`: `View::composer(['layouts.app', 'layouts.dashboard'])` menghitung **sekali per request**:
  - `sharedUnreadCount` = `unreadNotifications()->count()`
  - `sharedRecentUnread` = `unreadNotifications()->take(5)->get()`
  - Guard `auth()->check()`; layout tetap render aman tanpa user.
- `resources/views/layouts/app.blade.php` (baris 106, 139-142) & `dashboard.blade.php` (baris 114, 154-157): 3 panggilan query diganti variabel shared (`$sharedUnreadCount ?? 0`, `$sharedRecentUnread ?? collect()`).
- **Markup & urutan tidak berubah** — `take(5)` tetap tanpa `orderBy` (perilaku dropdown identik).

**Efek:** 3 query notifikasi → **2 query per request** di seluruh halaman terautentikasi (kedua layout dipakai 34 view).

### B-2 — Agregasi dashboard admin (MEDIUM)
- `DashboardController::adminDashboard`: 6 count reservasi terpisah → **1 query agregasi kondisional**:
  `COUNT(*) + COALESCE(SUM(status = '…'), 0) × 5` (1 scan menggantikan 6 scan).
- 3 count tabel kecil (buildings/rooms/users) dipertahankan sebagai `COUNT(*)` biasa.
- Nilai di-cast `(int)` — hasil `selectRaw` dari PDO berupa string; test `assertSame` membutuhkan int.

**Efek:** 8 → **4 query** agregasi.

### B-3 — Agregasi dashboard dosen/mahasiswa (MEDIUM)
- `dosenDashboard` + `mahasiswaDashboard`: 6 count per user → **1 query** agregasi kondisional + `where('user_id', …)` (memakai index `reservations_user_id_foreign`).

**Efek:** 6 → **1 query** per dashboard.

### Tidak dikerjakan (sesuai rencana)
- B-4 `labDashboard` (dead code, tak ter-dispatch) — skip.
- Stage E (`markAllAsRead` N-UPDATE, `fresh()`, double-write) dan Stage F (caching) — di luar Stage B.
- Tidak ada index baru; tidak ada perubahan migration Stage A.

## 2. Test Baru

`tests/Feature/DashboardAggregationQueryTest.php` (4 test):

| Test | Mengunci |
|---|---|
| `test_admin_dashboard_without_reservations_shows_zero` | Jalur `COALESCE` tabel kosong → semua 0 (bukan null) |
| `test_mahasiswa_dashboard_aggregation_is_exact_and_isolated_per_user` | Akurasi exact 5 status + isolasi antar-user (reservasi user lain tak masuk) |
| `test_dashboard_does_not_run_per_status_count_queries` | Pola query lama (`count(*) … where status`) hilang; `SUM(status = '…')` terpakai |
| `test_authenticated_layout_runs_exactly_two_notification_queries` | Layout = tepat 2 query `notifications` (count + recent) |

Test lama **tidak dihapus/diubah**.

## 3. Benchmark Query Count (sebelum / sesudah)

Metode: skrip test sementara (hanya log, dihapus setelahnya) — seed 200 reservasi + 100 notifikasi unread per user, `DB::getQueryLog()` per request, SQLite `:memory:` (metrik = jumlah query, sesuai rencana).

| Request (sebagai) | Sebelum | Sesudah | Selisih |
|---|---|---|---|
| `dashboard` | 18 query (3 notif, 8 count reservasi) | **12 query** (2 notif, 1 agregasi) | −6 |
| `rooms.index` | 7 query (3 notif) | **6 query** (2 notif) | −1 |
| `dashboard` mahasiswa | 13 query (7 reservasi, 3 notif) | **7 query** (2 reservasi, 2 notif) | −6 |

## 4. Hasil Validasi

| Validasi | Hasil |
|---|---|
| `DashboardStatisticsTest` (5 test, nilai exact) | ✅ pass |
| `NotificationTest` (8 test) | ✅ pass |
| `DashboardAggregationQueryTest` baru (4 test) | ✅ pass |
| Benchmark query count sebelum/sesudah | ✅ tercatat di atas |
| Full suite | ✅ **352/352** (baseline 348 + 4 test baru), 1071 assertions |
| Laravel Pint (file yang diubah) | ✅ clean |

## 5. Commit

| Commit | Isi |
|---|---|
| `db3b5ef` — `perf(notifications): compute unread stats once per request via view composer` | B-1: `AppServiceProvider` + 2 layout |
| `cd53025` — `perf(dashboard): replace per-status counts with single conditional aggregation` | B-2/B-3: `DashboardController` + test baru |
| `docs: add performance audit and stage reports` (commit berikutnya) | Laporan `.opencode/plan/` (audit Phase 4, Stage A, audit Stage B, laporan Stage B, laporan git init) |

Working tree bersih setelah commit docs.

## 6. Risiko / Catatan

- `SUM(status = …)` ≡ `COUNT WHERE status = …` untuk data sama; kolom `status` enum 5 nilai — bila enum bertambah, query agregasi di 3 method dashboard harus diperbarui (sudah ditulis komentar di kode).
- Composer global di 2 layout — terverifikasi full suite + test query-count; guest-route tidak memakai layout ini.
- Endpoint `/notifications/unread-count` tetap terdaftar (API surface, tak dipakai JS layout) — tidak disentuh.

## Status

Stage B selesai: **352/352 pass**, Pint clean, commit terpisah per area, working tree bersih. Siap Stage C (kalender N+1 + query mingguan) bila disetujui.
