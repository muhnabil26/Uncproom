# Authorization Stage 4 — Reservasi, Laporan, Pemeliharaan, Kalender, Notifikasi

**Tanggal:** 6 Desember 2026
**Status:** SELESAI — terverifikasi penuh, belum commit/push.
**Prasyarat:** Stage 1–3 selesai. Plan: `C:\Users\MSI GAMING\.opencode\plan\authorization-scope-implementation-plan.md` §3.1–3.3, §3.10–3.11, §9.1–9.4.

Model tetap: role hanya `admin`, `dosen`, `mahasiswa`. Admin tanpa `lab_assignments` = global admin; admin dengan assignment = petugas lab scoped ke lab ditugaskan. Dosen/mahasiswa dengan pivot selalu ditolak akses lab/global.

---

## 1. Bagian A — Reservasi

Sudah benar dan **tidak diubah**: `ReservationController::index()` (`visibleTo`), `ReservationPolicy` (view/approve/update/delete), QR (`QrCodeController` via `canProcessReservationForRoom`), route `reservations.edit/destroy` tetap `role:admin` + policy.

Perubahan:
- `app/Http/Controllers/ReservationController.php`
  - `store()` afterCommit: reviewer = `User::query()->active()->reviewersForRoom($room)` (sebelumnya semua admin + merge petugas lab). Ruangan biasa → hanya global admin; lab → global + petugas lab ruangan itu. Aktor sendiri tetap dikecualikan.
  - Cabang cancel oleh pemilik di `update()`: reviewer memakai `reviewersForRoom($reservation->room)` yang sama (sebelumnya semua admin).
- `resources/views/reservations/index.blade.php` baris 34: filter pengguna hanya `isGlobalAdmin()` (sebelumnya `hasRole('admin')`). Controller sudah membatasi query `user` filter ke global admin sejak Stage 1; Blade kini konsisten.

Catatan perilaku yang dipertahankan: petugas lab sebagai **pemilik** reservasi di lab lain tetap dapat melihat detail reservasi miliknya sendiri via `ReservationPolicy::view` cabang owner (plan §3.1 catatan). Daftar staf tetap scoped ke lab ditugaskan.

## 2. Bagian B — Laporan / Export

- `app/Http/Controllers/ReportsController.php`
  - `index()`: `$canExportAll = $user->isGlobalAdmin()` (sebelumnya `hasRole('admin')` — petugas lab lolos sebagai "export all").
  - `scopedQuery()`: cabang role lama (mahasiswa/dosen = milik sendiri; admin = semua) diganti `->visibleTo($user)` **sebelum** filter tanggal/gedung/ruangan/status diterapkan. Petugas lab kini hanya mengekspor lab ditugaskan; filter `room`/`building` tidak dapat memperlebar scope. Jalur PDF dan Excel berbagi `scopedQuery()` yang sama.

## 3. Bagian C — Pemeliharaan

- `app/Models/MaintenanceReport.php`
  - Baru: `scopeVisibleTo(User $user)` — global semua, petugas lab `whereIn room_id assignedLabIds()`, dosen/mahasiswa milik sendiri. Pivot non-admin tidak menghasilkan akses (cabang petugas lab mensyaratkan `isLabOfficer()`).
  - `canBeModifiedBy()`: `hasRole('admin')` → `isGlobalAdmin()` (disamakan dengan policy).
- `app/Policies/MaintenanceReportPolicy.php` — `view`/`update`/`delete` memakai `isGlobalAdmin()` / `canManageLab()`, bukan `hasRole('admin')`. Aturan lama dipertahankan: petugas lab tidak boleh update laporan `completed`; pemilik boleh delete hanya saat `pending_verification`; create tetap khusus dosen/mahasiswa.
- `app/Http/Controllers/MaintenanceReportController.php`
  - `index()`: `visibleTo($user)` sebelum filter status/priority/kategori/search (sebelumnya admin melihat semua).
  - `store()`: notifikasi hanya ke `reviewersForRoom($report->room)` aktif (sebelumnya semua admin).
  - `show()`: meneruskan `$assignableStaff` = `assignableMaintenanceStaff($room)` ke Blade.
  - `update()`: tambah `Gate::authorize('update', $report)` eksplisit (sebelumnya hanya mengandalkan FormRequest `authorize()`).
  - `dispatchNotifications()`: notifikasi perubahan status ke reviewer berwenang saja, mengecualikan aktor dan penerima yang sudah dinotifikasi (reporter/assignee) agar tidak duplikat. Notifikasi ke reporter dan assignee tetap.
  - Baru: `downloadAttachment()` — `Gate::authorize('view', $report)`, `abort_unless` attachment milik report (404 bila mismatch), sajikan file dari disk `public` dengan mime/filename tersimpan.
- `app/Http/Requests/UpdateMaintenanceReportRequest.php`
  - `authorize()` = `$user->can('update', $report)` (menghapus duplikasi logika admin lama).
  - `assigned_to`: closure rule — wajib user role `admin` **dan** `canManageLab($report->room)` (global admin, atau petugas lab yang ditugaskan pada ruangan laporan). Nilai lama yang tidak memenuhi syarat apa pun ditolak 422 tanpa mengubah status laporan.
- `app/Models/MaintenanceAttachment.php`: `getUrlAttribute()` kini mengarah ke route terproteksi `maintenance-reports.attachments.show`, bukan `asset('storage/...')`.
- `routes/web.php`: route baru `GET maintenance-reports/{maintenance_report}/attachments/{attachment}` (`attachments.show`) di dalam grup auth — didaftarkan sebelum `PUT`/`DELETE` report, sesudah `show`.
- `resources/views/maintenance-reports/show.blade.php`
  - Dropdown "Tugaskan Petugas" memakai `$assignableStaff` dari controller (sebelumnya query semua user + filter `hasRole('admin')` di Blade).
  - Script status dibungkus `@can('update', ...)` + guard null `statusSelect/rejectionBox/resolutionBox` agar tidak error untuk viewer tanpa hak update.

## 4. Bagian D — Kalender

`app/Http/Controllers/CalendarController.php`:
- Baru `calendarReservations()`: `approved` terlihat semua role; `pending` scoped — global semua, petugas lab lab ditugaskan, dosen/mahasiswa milik sendiri. Dipakai `showMonth`, `showDay`, `showWeek`. Eager load `user` di day view dipertahankan.
- `showWeek`: `whereIn('reservation_date', $dates)` → `whereBetween` rentang minggu. Perbaikan bug existing (bukan regresi Tahap 4): pada SQLite cast `date` menyimpan `Y-m-d 00:00:00` sehingga `whereIn` string `Y-m-d` tidak pernah cocok (count 0 terverifikasi); pola `whereBetween` menyamakan dengan `showMonth` dan bekerja di MySQL.
- `index()`: dukung parameter lama `date=YYYY-MM` untuk navigasi bulan (dulu diam-diam jatuh ke bulan berjalan). Parsing divalidasi regex `\d{4}-\d{2}`.

Jadwal kuliah (`Schedule`) di kalender tetap read untuk semua — sesuai matriks §3.4, tidak diubah.

## 5. Bagian E — Notifikasi & Test

`NotificationController` tidak diubah: index/mark-as-read selalu scoped ke `$user->notifications()` milik sendiri (sudah benar). Perubahan notifikasi terjadi di sisi pengirim (Bagian A/C di atas).

### Test baru
- `tests/Feature/AuthorizationStage4Test.php` — 20 test / 193 assertions:
  - Reservasi: index scope per role + filter `user` tak memperlebar; notifikasi store lab/ruangan biasa hanya ke reviewer berwenang; cancel oleh pemilik hanya ke reviewer berwenang; detail/approve petugas lab scoped; dosen/mahasiswa dengan pivot palsu ditolak.
  - Laporan: Excel petugas lab hanya lab ditugaskan (isi XLSX diperiksa via sharedStrings); filter `room` tak membocorkan; PDF scoped (struktural — payload PDF terkompresi); `canExportAll` hanya global admin.
  - Pemeliharaan: index scope; detail/update/delete scoped termasuk ruangan biasa; laporan `completed` tak dapat diupdate petugas lab; `assigned_to` harus admin berwenang ruangan (non-admin & petugas lab lain ditolak, yang berwenang diterima); show hanya memuat assignable staff; notifikasi create hanya ke reviewer berwenang; URL lampiran terproteksi + policy view ditegakkan (reporter/global/petugas ditugaskan 200, petugas lain & stranger 403, mismatch report/attachment 404); matriks policy.
  - Kalender: pending scoped + approved terlihat semua (bulan); day & week scoped; guest redirect semua endpoint Tahap 4.

### Test lama diperbarui (tanpa melemahkan)
- `tests/Feature/ReportsExportTest.php::test_lab_staff_can_only_export_assigned_labs_excel` — kini juga memeriksa isi XLSX: purpose lab sendiri ada, lab lain tidak ada.
- `tests/Feature/MaintenanceReportTest.php` — tambah `test_assigned_to_must_be_authorized_admin_for_report_room`.

### Temuan kegagalan saat implementasi (akar masalah diperbaiki, bukan test dilemahkan)
1. `test_calendar_day_and_week_pending_scoped` awalnya gagal pada week view. Akar: bug existing `whereIn` tanggal pada `showWeek` (lihat Bagian D) — diperbaiki di controller, test tidak diubah substansinya.

## 6. Verifikasi

| Langkah | Hasil |
|---|---|
| `AuthorizationStage4Test` | 20 passed / 193 assertions |
| Modul terarah: `ReportsExportTest`, `ReportsExportStageDTest`, `MaintenanceReportTest`, `MaintenanceReportConcurrencyTest`, `CalendarTest`, `CalendarQueryTest`, `NotificationTest`, `ReservationTest` | 112 passed / 361 assertions |
| Stage 1–3: `AuthorizationFoundationTest`, `AuthorizationStage2GlobalOnlyTest`, `AuthorizationStage2ReadAccessTest`, `AuthorizationStage3RoomsSchedulesTest` | 38 passed / 623 assertions |
| Full suite `php -d memory_limit=512M vendor/bin/phpunit` | **558 passed / 3054 assertions**, 0 gagal, 0 skipped |
| Laravel Pint `--dirty` | bersih (2 file diformat ulang oleh Pint sendiri: `MaintenanceReportController`, `AuthorizationStage4Test`) |
| `git diff --check` | bersih |

Tidak ada test gagal atau dilewati.

## 7. Celah keamanan yang ditutup

1. Petugas lab dapat mengekspor **seluruh** reservasi kampus (PDF+Excel) — kini scoped ke lab ditugaskan, scope sebelum filter.
2. `canExportAll` salah untuk petugas lab — kini hanya global admin.
3. Petugas lab melihat/mengubah/menghapus laporan pemeliharaan semua lab + ruangan biasa — kini scoped di index, policy, request, dan controller.
4. `assigned_to` menerima user apa pun (termasuk mahasiswa) — kini wajib admin berwenang pada ruangan laporan.
5. Notifikasi reservasi & pemeliharaan terkirim ke semua admin — kini hanya `reviewersForRoom`.
6. URL lampiran pemeliharaan publik `/storage/...` tanpa auth — kini route terproteksi dengan policy `view`.
7. Reservasi `pending` orang lain tampil di kalender semua user — kini scoped; `approved` tetap terlihat semua sesuai plan §3.10.
8. Filter pengguna di daftar reservasi tampil untuk semua admin — kini hanya global admin.

Otorisasi berlaku server-side pada akses URL langsung (index, show, update, delete, export, download lampiran, kalender), bukan hanya menyembunyikan tombol/menu.

## 8. Risiko residual

1. **URL lampiran lama:** file yang sudah ada tetap berada di disk `public` dan dapat diakses bila seseorang mengetahui path persis `/storage/maintenance-photos/...` (nama file hasil `store()` sulit ditebak, tetapi bukan rahasia yang dijamin). Route baru menutup jalur aplikasi; penutupan penuh memerlukan migrasi file ke disk privat + backfill — di luar cakupan Tahap 4, perlu keputusan terpisah.
2. **Detail `approved` di kalender:** sesuai plan §3.10, `purpose`/peserta reservasi approved tetap terlihat lintas user sebagai informasi ketersediaan. Bila kampus menilai data ini sensitif, perlu keputusan produk terpisah untuk menyamarkan.
3. **Owner-petugas lab:** petugas lab pemilik reservasi di lab lain tetap dapat melihat detail miliknya (cabang owner `ReservationPolicy::view`) — disengaja per plan §3.1; daftar staf tetap scoped.
4. **Komentar pemeliharaan:** tidak ada fitur komentar terpisah; satu-satunya catatan adalah `MaintenanceStatusHistory.note` yang tampil hanya setelah policy `view` lolos pada `show`. Tidak ada permukaan komentar baru di Tahap 4.
5. **Seeder demo:** `petugaslab@uncok.ac.id` masih tanpa assignment sehingga tetap global admin sampai Tahap 5 — tidak diubah di tahap ini.

## 9. Status Git

- Perubahan Tahap 4 masih **uncommitted** (modified, bukan staged baru oleh tahap ini) bersama pekerjaan staged/uncommitted sebelumnya yang dipertahankan utuh; tidak ada reset/checkout/clean/restore; tidak ada commit/push.
- File baru Tahap 4: `tests/Feature/AuthorizationStage4Test.php`, `.audit/authorization-stage-4.md` (untracked).
- **Tahap 5 tidak dikerjakan:** tidak ada `LabAssignmentController`, route `admin/lab-assignments`, seeder penugasan, atau perubahan UI penugasan. Perubahan database/migration/seeder/akun/`lab_assignments` data: tidak ada.
