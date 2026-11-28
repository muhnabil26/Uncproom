# Phase 4 Stage A — Database Index Optimization (Laporan)

**Project:** UNCP Room · **Tanggal:** 2026-11-28 · **Branch:** `main` (baseline `398e615`)
**Referensi:** `.opencode/plan/performance-audit-phase-4.md` (audit: C-1, M-4, M-7, O-2)

## STATUS: ✅ SELESAI — semua validasi lulus, commit `e7c0180`

Migration Stage A dibuat, apply + rollback + re-migrate tervalidasi penuh, FK asli terverifikasi intact, full suite 348/348 lulus, dan di-commit sebagai `e7c0180`. Tidak ada perubahan data.

---

## 1. Migration yang Dibuat

`database/migrations/2026_11_28_025518_add_performance_indexes.php` (aditif, `hasIndex()`-guarded, idempotent)

| Index | Alasan (pola query aktual) |
|---|---|
| `reservations_room_id_reservation_date_index` (`reservations`) | Cek double-booking `store()` & calendar per-ruangan: `WHERE room_id=? AND reservation_date=?` (EXPLAIN sebelum: `ref` via index FK lama) |
| `reservations_reservation_date_index` | Calendar month/week/day `whereBetween/whereIn/whereDate`, filter tanggal report, `scopeDate` (EXPLAIN sebelum: `ALL` full scan) |
| `reservations_created_at_index` | `latest()` di `reservations.index` + dashboard (EXPLAIN sebelum: `ALL` + filesort) |
| `reservations_expire_at_index` | Cron `reservations:expire-pending`: `WHERE status='pending' AND expire_at <= now` (EXPLAIN sebelum: `ALL` full scan tiap run) |
| `notifications_notifiable_type_notifiable_id_read_at_index` | Unread count / recent-5: filter `notifiable_* = ? AND read_at IS NULL` (EXPLAIN sebelum: `ref` index 2-kolom + `Using where`) |
| `users_is_verified_index` | List verifikasi mahasiswa `is_verified IS NULL` / `= false` |
| `maintenance_reports_created_at_index` | `createAtomic()` `whereDate(created_at)` + `latest()` index laporan |

Kolom tidak relevan sengaja TIDAK diindeks: `reservations.status` (enum low-selectivity; count dashboard tetap 1 scan), `schedules.day/is_active` (audit L-5: ditunda), `notifications.read_at` tunggal (subsumed oleh komposit).

## 2. EXPLAIN SEBELUM (MySQL live, pre-migration)

| Query | type | key |
|---|---|---|
| Q1 calendar month `reservation_date BETWEEN` | `ALL` | – (full scan) |
| Q2 conflict `room_id + reservation_date` | `ref` | `reservations_room_id_foreign` |
| Q3 unread count | `ref` | `notifications_..._notifiable_id_index` (+`Using where`) |
| Q4 expire-pending | `ALL` | – (full scan) |
| Q5 `ORDER BY created_at DESC LIMIT 15` | `ALL` | – (+filesort) |

## 3. Hasil Migrate (apply pertama)

`php artisan migrate` → **batch 4, 1dt DONE**. EXPLAIN setelah:

| Query | type | key |
|---|---|---|
| Q1 | `range` | `reservations_reservation_date_index` ✓ |
| Q2 | `ref` | `reservations_room_id_reservation_date_index` ✓ |
| Q3 | `ref` | index lama (optimizer memilih prefix 2-kolom pada tabel kecil; index 3-kolom tersedia utk skala) |
| Q4 | `range` | `reservations_expire_at_index` ✓ |
| Q5 | `ALL` | – (tabel 1 baris di dev; index terpakai saat skala nyata) |

## 4. Hasil Rollback — GAGAL di percobaan pertama, lalu DIPERBAIKI & TERVERIFIKASI

Rollback pertama → **FAIL, error 1553**:
```
Cannot drop index 'reservations_room_id_reservation_date_index':
needed in a foreign key constraint
```
Akar masalah: InnoDB **memindahkan FK `reservations_room_id_foreign` ke index komposit** saat index komposit dibuat. Index komposit tak bisa di-drop selama FK mengikatnya. Perilaku struktur MySQL yang valid, bukan risiko data.

**Perbaikan di `down()` (terverifikasi):** sebelum drop index komposit, `down()` melakukan:
1. `dropForeign('reservations_room_id_foreign')` (constraint by-name; MySQL grammar memakai nama constraint)
2. `dropIndex('reservations_room_id_reservation_date_index')`
3. `foreign('room_id','reservations_room_id_foreign')->references('id')->on('rooms')->cascadeOnDelete()` — re-create constraint identik di atas index tunggal asli.

**Hasil verifikasi akhir:** rollback → 7 index ter-drop, FK `reservations_room_id_foreign` **intact** (delete rule CASCADE), index asli (PRIMARY, user_id, room_id, verification_token) tak tersentuh, record migration bersih. Migrate ulang → 7 index kembali. Siklus rollback/migrate berulang bekerja.

## 5. Insiden Tambahan — DB Server Jatuh (sudah dipulihkan)

Rollback gagal terjadi **di tengah** (5 index ter-drop sebelum exception; komposit + `created_at` masih ada; record migration masih tercatat). Recovery script menjalankan:
- `DROP FOREIGN KEY reservations_room_id_foreign` → OK
- `DROP INDEX reservations_room_id_reservation_date_index` → OK
- `DROP INDEX reservations_created_at_index` → gagal (sudah ter-drop) → script abort; FK belum di-re-add, record belum dihapus

Selanjutnya **server MySQL down** (port 3306). Upaya restart `mysqld` manual gagal: `lib\plugin\component_reference_cache.dll` hilang (folder `lib\plugin` kosong) — masalah lingkungan instalasi Laragon, bukan akibat query. Data directory `uncok_room` utuh. **User restart MySQL via Laragon** → server kembali normal.

### Recovery final (setelah MySQL hidup)
1. `php _recover3.php` → state diverifikasi: index Stage A none, FK missing, record ada → **FK di-re-add (CASCADE ✓), record dihapus**
2. `php artisan migrate` → 7 index ter-apply (304ms)
3. `php artisan migrate:rollback` → **DONE** (down() fix bekerja) → verifikasi: 7 index hilang, FK intact
4. `php artisan migrate` → state final, 7 index ada

## 6. Script Recovery (sudah dieksekusi & dihapus)

`_recover3.php` (root project, idempotent, read-state lalu perbaiki):
1. Tampilkan index `reservations`, status FK, status record migration
2. Re-add FK `reservations_room_id_foreign` hanya jika belum ada (identik: `ON DELETE CASCADE`)
3. Hapus record migration (supaya `migrate` re-apply Stage A dari nol)

Hasil eksekusi: `fk re-added` + `migration record deleted` + `done`. Semua script recovery/verifikasi sementara (`_recover3.php`, `_check_a.php`, `_check_post_rollback.php`, `_explain_stage_a.php`) sudah dihapus dari working tree.

## 7. Hasil Validasi Akhir (state final, post re-migrate)

| Cek | Hasil |
|---|---|
| FK `reservations_room_id_foreign` | Present, delete rule `CASCADE` (identik original) |
| Index `reservations` | PRIMARY, `room_id` FK, `user_id` FK, `verification_token`(U) + 4 index Stage A |
| Index Stage A lainnya | `users_is_verified`, `notifications_…_read_at`, `maintenance_reports_created_at` semua present |
| EXPLAIN Q1 calendar | `range` via `reservations_reservation_date_index` ✓ |
| EXPLAIN Q2 conflict | `ref` via `reservations_room_id_reservation_date_index` ✓ |
| EXPLAIN Q3 unread | `ref` (index 2-kolom; 3-kolom tersedia utk skala) |
| EXPLAIN Q4 expire | `range` via `reservations_expire_at_index` ✓ |
| EXPLAIN Q5 latest | `ALL`+filesort (dev 1 baris; index terpakai di skala nyata) |
| Targeted tests (calendar/reservasi/notifikasi/verify, 8 file) | **65/65 passed**, 181 assertions |
| Full suite | **348/348 passed**, 1051 assertions, 0 failed, 0 skipped |
| Pint (file migration) | clean |

## 8. Catatan Lingkungan & Git

- `D:\laragon\bin\mysql\mysql-8.0.30-winx64\lib\plugin` kosong — restart manual `mysqld.exe` gagal (DLL `component_reference_cache` hilang). User restart via Laragon. Server shared (belasan DB lain di data directory) — jangan re-init data directory.
- Commit: `e7c0180` — `perf(database): add indexes for reservation and dashboard queries` (1 file, 137 baris). History: `398e615` → `e7c0180`. Tanpa push/remote.
- Working tree final: bersih, selain 2 laporan untracked (`.opencode/plan/git-initialization-report.md`, `.opencode/plan/performance-stage-a.md`) — masuk commit dokumentasi berikutnya bila diinginkan.
