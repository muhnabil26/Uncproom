# Authorization Stage 4 — Final Review & Patch Verification

**Tanggal:** 7 Desember 2026
**Status:** PATCHED — M-1, M-2, M-3, dan L-1 diperbaiki serta diverifikasi. Belum commit/push.
**Cakupan:** Final review Authorization Stage 4 pada project `D:\laragon\www\uncok`.
**Prasyarat:** Stage 1–4 selesai; plan `C:\Users\MSI GAMING\.opencode\plan\authorization-scope-implementation-plan.md` §3.1–3.3, §3.10–3.11, §9.1–9.4.

Tidak ada perubahan model peran. Role tetap `admin`, `dosen`, `mahasiswa`; admin tanpa `lab_assignments` = global admin; admin dengan assignment = petugas lab scoped. Dosen/mahasiswa dengan pivot tidak memperoleh akses lab/global. Stage 5 tidak dikerjakan.

---

## 1. Ringkasan Temuan

| ID | Tingkat | Temuan | Status |
|---|---|---|---|
| M-1 | Medium | Aktor dapat menerima notifikasi atas aksinya sendiri pada jalur reviewer/status tertentu. | **Fixed** |
| M-2 | Medium | Parameter tanggal/bulan kalender tidak divalidasi; nilai tertentu menghasilkan HTTP 500 atau normalisasi salah. | **Fixed** |
| M-3 | Medium | Rentang tanggal inklusif pada SQLite melewatkan hari terakhir; perbandingan tanggal di week view juga membandingkan objek Carbon dengan string. | **Fixed** |
| L-1 | Low | `Content-Disposition` lampiran memakai `addslashes()` pada nama file dari klien; CRLF/header injection belum dinetralkan secara eksplisit. | **Fixed** |

---

## 2. M-1 — Self-notification

### Akar masalah

1. `ReservationController::update()` cabang pembatalan oleh pemilik mengambil reviewer dengan `reviewersForRoom()` lalu mengirim notifikasi ke **semua** hasil query. Jika pemilik juga reviewer (mis. petugas lab pemilik reservasi di lab yang sama), aktor menerima notifikasi `Reservasi Dibatalkan` atas aksinya sendiri.
2. Jalur approve/reject juga dapat mengirim notifikasi ke pemohon yang sama dengan aktor bila reviewer memiliki reservasi sendiri.
3. `MaintenanceReportController::store()` mengirim notifikasi ke reviewer tanpa mengecualikan aktor. Meskipun policy `create` saat ini hanya mengizinkan dosen/mahasiswa (bukan reviewer), filter aktor tetap ditambahkan sebagai pertahanan berlapis.
4. `dispatchNotifications()` pemeliharaan sudah mengecualikan aktor dan penerima yang sudah dinotifikasi; perilaku ini dipertahankan dan dikunci dengan regression test.

### Perbaikan

- `app/Http/Controllers/ReservationController.php`
  - Cabang cancel oleh pemilik: reviewer yang `id`-nya sama dengan aktor dilewati.
  - Approve/reject: notifikasi ke pemohon hanya dikirim bila pemohon bukan aktor.
  - Cancel oleh staf: notifikasi ke pemohon hanya dikirim bila pemohon bukan aktor.
  - Query reviewer tetap memakai `User::query()->active()->reviewersForRoom($room)`; tidak ada pelonggaran scope.
- `app/Http/Controllers/MaintenanceReportController.php`
  - `store()`: reviewer yang merupakan aktor dibuang sebelum pengiriman notifikasi.
  - `dispatchNotifications()`: tetap mengecualikan aktor dan melakukan deduplikasi reporter/assignee/reviewer.
- Notifikasi konfirmasi pembuatan reservasi kepada pemohon (`Pengajuan Reservasi Berhasil`) **tidak dihapus**, karena merupakan konfirmasi pengajuan, bukan notifikasi reviewer/status; test lama mengunci perilaku ini.

### Regression test

- `tests/Feature/AuthorizationStage4Test.php::test_reservation_owner_cancel_does_not_notify_actor_when_actor_is_reviewer`
- `tests/Feature/AuthorizationStage4Test.php::test_reservation_reviewer_does_not_receive_self_approval_or_rejection_notification`
- `tests/Feature/AuthorizationStage4Test.php::test_maintenance_status_change_does_not_notify_actor`

---

## 3. M-2 — Validasi tanggal/bulan kalender

### Akar masalah

`CalendarController::index()` mengambil `year`, `month`, dan `date=YYYY-MM` tanpa validasi, lalu `showMonth()` membentuk `"$year-$month-01"` dan memanggil `Carbon::parse()`.

Akibatnya:

- `date=2026-99` dan `date=2026-13` melempar `Carbon\Exceptions\InvalidFormatException` → HTTP 500.
- `date=2026-00` dinormalisasi menjadi bulan sebelumnya, bukan fallback yang jelas.
- Bulan satu digit membentuk `2026-9-01`, sehingga perbandingan string tanggal tidak konsisten dengan data `Y-m-d`.
- `view=day&date=2026-02-30` overflow diam-diam; `view=week&start=not-a-date` dapat melempar exception.
- `year`/`month` query yang tidak valid juga dapat menghasilkan 500.

### Perbaikan

- `app/Http/Controllers/CalendarController.php`
  - `parseQueryInteger()` memvalidasi `year`/`month` sebagai digit dan membatasi tahun 1–9999 serta bulan 1–12; nilai tidak valid fallback ke tahun/bulan berjalan.
  - `view`, `room`, dan `building` dinormalkan ke tipe scalar yang aman; nilai array/tidak valid tidak lagi menjadi TypeError di controller.
  - `parseCalendarDate()` memakai regex `YYYY-MM-DD` + `checkdate()`, sehingga tanggal seperti `2026-02-30` atau `2026-13-01` tidak di-overflow.
  - `date=YYYY-MM` hanya dipakai bila tahun dan bulan valid; nilai lain diabaikan.
  - `showMonth()` memakai `Carbon::createFromDate($year, $month, 1)` dan `format('Y-m-d')`, sehingga `firstDay` selalu zero-padded.
  - `showDay()` dan `showWeek()` menormalkan input tanggal; nilai tidak valid fallback ke hari ini/awal minggu berjalan.
  - `generateDays()` dan `getWeekDates()` memakai tanggal yang sudah tervalidasi.
- `resources/views/calendar/index.blade.php`
  - View memakai nilai `view`, `buildingId`, `year`, dan `month` yang sudah dinormalkan controller, sehingga query array tidak memicu error escaping (`htmlspecialchars`) di Blade.

### Regression test

- `tests/Feature/CalendarTest.php::test_month_view_handles_zero_padded_and_invalid_month_parameters`
  - `date=2026-09` menampilkan reservasi September dan memakai tahun/bulan yang benar.
  - `date=2026-99`, `2026-13`, `2026-00`, serta `year=2026&month=13` tidak 500 dan fallback ke bulan berjalan.
- `tests/Feature/CalendarTest.php::test_invalid_day_and_week_dates_fall_back_without_server_error`
  - `2026-02-30`, `not-a-date`, dan `2026-13-01` tidak 500.
  - Query berbentuk array (`view[]`, `room[]`, `building[]`) juga tidak menghasilkan 500.

---

## 4. M-3 — Batas akhir rentang tanggal kalender

### Akar masalah

Pada SQLite, cast `date` Eloquent menyimpan nilai sebagai `Y-m-d 00:00:00`. Query inklusif berikut membandingkan string tanggal dengan nilai berwaktu:

- `whereBetween('reservation_date', [$firstDay, $lastDay])`
- `whereBetween('date', [$firstDay, $lastDay])`
- `whereIn('date', $dates)`
- `where('effective_start_date', '<=', $lastDay)`

Karena `2026-09-30 00:00:00` lebih besar dari `2026-09-30` dalam perbandingan string SQLite, data pada hari terakhir bulan/minggu hilang. Pola yang sama juga membuat jadwal yang mulai pada hari terakhir rentang tidak masuk.

Di week view, filter per sel membandingkan objek `Carbon` hasil cast dengan string:

- `$r->reservation_date === $date`
- `$s->effective_start_date <= $date`

Perbandingan tersebut tidak cocok, sehingga data yang sudah lolos query tetap tidak dirender.

### Perbaikan

- `app/Http/Controllers/CalendarController.php`
  - Semua rentang reservasi, hari libur, dan jadwal memakai **half-open range**:
    - bulan: `>= firstDay`, `< nextMonthStart`
    - minggu: `>= weekStart`, `< dayAfterWeekEnd`
    - hari: `>= date`, `< nextDay`
  - Jadwal memakai overlap: `effective_start_date < endExclusive` dan `effective_end_date >= rangeStart`.
  - `whereBetween`/`whereIn` untuk tanggal kalender dihapus dari jalur ini.
  - Scope otorisasi `calendarReservations()` tidak diubah: `approved` tetap terlihat semua role sesuai plan §3.10; `pending` tetap global/petugas lab/own.
- `resources/views/calendar/week.blade.php`
  - Perbandingan reservasi, hari libur, dan jadwal memakai `format('Y-m-d')` sebelum dibandingkan dengan string tanggal.
  - Perbaikan ini hanya rendering; tidak mengubah scope atau menambah akses.

Pola half-open kompatibel dengan MySQL `DATE` dan SQLite `Y-m-d 00:00:00`.

### Regression test

- `tests/Feature/CalendarQueryTest.php::test_month_view_includes_last_day_reservations_holidays_and_schedules`
- `tests/Feature/CalendarQueryTest.php::test_week_view_includes_last_day_reservations_holidays_and_schedules`
  - Test minggu juga memastikan reservasi, hari libur, dan jadwal benar-benar terlihat di grid week view, bukan hanya ada di `viewData`.

---

## 5. L-1 — Sanitasi header lampiran

### Akar masalah

`downloadAttachment()` membentuk header:

```php
'inline; filename="'.addslashes($attachment->file_name).'"'
```

`addslashes()` hanya meng-escape quote/backslash; karakter kontrol seperti CR/LF dari nama file yang dikendalikan klien tidak dinetralkan secara eksplisit. Nilai tersebut juga dipakai langsung sebagai parameter `filename`.

### Perbaikan

- `app/Http/Controllers/MaintenanceReportController.php`
  - `attachmentContentDisposition()`:
    - Menghapus karakter kontrol (`\x00`–`\x1F`, `\x7F`).
    - Mengganti `/` dan `\` agar bukan path.
    - Memvalidasi ekstensi hanya `[a-z0-9]{1,10}`; ekstensi dari `file_path` dipakai sebagai fallback.
    - Menyediakan fallback ASCII (`Str::ascii()` + karakter aman) dan nama `lampiran-{id}` bila nama kosong.
    - Memakai `Symfony\Component\HttpFoundation\HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_INLINE, $filename, $fallback)` untuk quoting/RFC 5987.
  - `Gate::authorize('view', ...)` dan pengecekan `attachment->maintenance_report_id === report->id` tetap dipertahankan.
  - File tetap disajikan inline dari disk publik; migrasi storage publik → privat tetap di luar cakupan.

### Regression test

- `tests/Feature/AuthorizationStage4Test.php::test_maintenance_attachment_download_sanitizes_filename_headers`
  - Nama normal: `bukti.jpg`.
  - Karakter khusus: `laporan "akhir" (1).jpg`, `laporan-ñandú.jpg`.
  - Input berbahaya: nama dengan CRLF dan `X-Injected`, serta `../../etc/passwd`.
  - Memastikan header tidak mengandung CR/LF, tidak ada header `X-Injected`, tidak ada `../`, ekstensi valid dipertahankan, dan pengguna berwenang tetap mendapat 200.
- Existing test `test_maintenance_attachment_url_is_protected_and_enforces_view_policy` tetap lulus: pengguna tidak berwenang 403 dan attachment dari laporan lain 404.

---

## 6. File yang Berubah pada Patch Ini

- `app/Http/Controllers/CalendarController.php`
- `app/Http/Controllers/ReservationController.php`
- `app/Http/Controllers/MaintenanceReportController.php`
- `resources/views/calendar/index.blade.php`
- `resources/views/calendar/week.blade.php`
- `tests/Feature/AuthorizationStage4Test.php` (file untracked sejak Stage 4; test baru ditambahkan)
- `tests/Feature/CalendarTest.php`
- `tests/Feature/CalendarQueryTest.php`
- `.audit/authorization-stage-4-final-review.md` (laporan ini)

File-file tersebut sudah memiliki perubahan Stage 1–4 sebelumnya; patch ini hanya menambahkan bagian yang dijelaskan di atas.

---

## 7. Hasil Verifikasi

### Targeted suite

Perintah:

```text
php -d memory_limit=512M vendor/bin/phpunit
  tests/Feature/AuthorizationStage4Test.php
  tests/Feature/ReservationTest.php
  tests/Feature/NotificationTest.php
  tests/Feature/ReportsExportTest.php
  tests/Feature/ReportsExportStageDTest.php
  tests/Feature/MaintenanceReportTest.php
  tests/Feature/MaintenanceReportConcurrencyTest.php
  tests/Feature/CalendarTest.php
  tests/Feature/CalendarQueryTest.php
  tests/Feature/QrCodeTest.php
  tests/Feature/AuthorizationFoundationTest.php
  tests/Feature/AuthorizationStage2GlobalOnlyTest.php
  tests/Feature/AuthorizationStage2ReadAccessTest.php
  tests/Feature/AuthorizationStage3RoomsSchedulesTest.php
```

Hasil final:

| Metrik | Hasil |
|---|---|
| Total test | 200 |
| Passed | 197 |
| Failed | 0 |
| Skipped | 3 |
| Assertions | 1.288 |

Skip berasal dari test concurrency MySQL yang tidak tersedia di environment ini (existing), bukan kegagalan.

### Full suite

```text
php -d memory_limit=512M vendor/bin/phpunit
```

| Metrik | Hasil |
|---|---|
| Total test | 566 |
| Passed | 561 |
| Failed | 0 |
| Skipped | 5 |
| Assertions | 3.096 |

Skip full suite: test concurrency MySQL dan test PWA yang membutuhkan ekstensi GD (existing environment-dependent skip). Tidak ada kegagalan.

### Code quality

| Pemeriksaan | Hasil |
|---|---|
| `vendor/bin/pint --dirty --format agent` | Fixed pada run pertama (3 style issue di `MaintenanceReportController`); re-run berikutnya **passed/clean** |
| `git diff --check` | **clean** |

---

## 8. Regression Test Baru

| File | Test |
|---|---|
| `tests/Feature/AuthorizationStage4Test.php` | `test_reservation_owner_cancel_does_not_notify_actor_when_actor_is_reviewer` |
| `tests/Feature/AuthorizationStage4Test.php` | `test_reservation_reviewer_does_not_receive_self_approval_or_rejection_notification` |
| `tests/Feature/AuthorizationStage4Test.php` | `test_maintenance_status_change_does_not_notify_actor` |
| `tests/Feature/AuthorizationStage4Test.php` | `test_maintenance_attachment_download_sanitizes_filename_headers` |
| `tests/Feature/CalendarTest.php` | `test_month_view_handles_zero_padded_and_invalid_month_parameters` |
| `tests/Feature/CalendarTest.php` | `test_invalid_day_and_week_dates_fall_back_without_server_error` |
| `tests/Feature/CalendarQueryTest.php` | `test_month_view_includes_last_day_reservations_holidays_and_schedules` |
| `tests/Feature/CalendarQueryTest.php` | `test_week_view_includes_last_day_reservations_holidays_and_schedules` |

Tidak ada test lama yang dihapus atau dilemahkan.

---

## 9. Risiko Residual

1. **Lampiran lama di storage publik.** File lama maupun baru tetap berada di disk `public`; bila path persis diketahui, file masih dapat diakses melalui `/storage/maintenance-photos/...` di luar route terproteksi. Penutupan penuh memerlukan migrasi ke disk privat + backfill + aturan web server. Sesuai batasan, migrasi storage tidak dilakukan pada tahap ini.
2. **L-2 — assignee inactive.** `UpdateMaintenanceReportRequest` memvalidasi role admin dan `canManageLab()`, tetapi belum memeriksa `is_active`. UI hanya menampilkan staf aktif, namun direct PUT masih dapat menetapkan admin inactive. Tidak diperbaiki karena di luar M-1/M-2/M-3/L-1.
3. **L-3 — `MaintenanceReport::canBeModifiedBy()`.** Metode ini masih mengembalikan `true` untuk petugas lab pada laporan `completed`, berbeda dengan `MaintenanceReportPolicy::update()`. Saat ini metode tersebut tidak dipakai di route/controller; policy tetap menjadi penegak otorisasi. Tidak diubah pada patch ini.
4. **L-4 — tombol edit reservasi.** `resources/views/reservations/edit.blade.php` menampilkan tombol approve/reject berdasarkan status saja tanpa `@can('approve')`; controller tetap mengembalikan 403. Ini masalah UX/UI, bukan bypass otorisasi. Tidak diubah karena di luar cakupan patch.
5. **`ReportsController` end-date.** Filter tanggal laporan yang inklusif dapat melewatkan reservasi pada hari terakhir di SQLite. Ini pre-existing, tidak memperlebar scope, dan tidak termasuk Stage 4 patch.
6. **Detail reservasi `approved` di kalender.** Sesuai plan §3.10, detail reservasi approved terlihat lintas role sebagai informasi ketersediaan.
7. **Petugas lab pemilik reservasi di lab lain.** `ReservationPolicy::view` mengizinkan owner melihat reservasi miliknya; ini disengaja sesuai plan §3.1.
8. **PDF export.** Test PDF memeriksa struktur/header; scoping konten PDF terkompresi tidak diverifikasi per karakter. Scoping data dibuktikan pada jalur Excel yang berbagi `scopedQuery()`.
9. **Seeder demo.** `petugaslab@uncok.ac.id` masih tanpa assignment sehingga tetap global admin sampai Stage 5.

---

## 10. Status Git

- Tidak ada commit, push, reset, checkout untuk membuang perubahan, clean, atau staging otomatis.
- Semua perubahan lama yang sudah ada di working tree dipertahankan.
- Patch ini menambah perubahan pada file yang sudah tercatat dan test baru pada file Stage 4 yang memang belum tracked.
- `git diff --stat` saat pemeriksaan final: **62 file berubah, 1.806 insertions, 645 deletions** (termasuk seluruh pekerjaan Stage 1–4 yang belum di-commit, bukan hanya patch final ini).
- `git status --short` memiliki 102 entri, termasuk pekerjaan staged/untracked lama, file patch ini, dan laporan ini; tidak ada staging baru yang dilakukan oleh patch ini.
- Working tree juga memuat artefak untracked Stage 1–4 dan middleware/test terkait.
- Laporan ini ditulis sebagai file baru dan tidak di-stage.
- Tidak ada perubahan migration, struktur database, seeder, akun, atau data `lab_assignments`.
- Tidak ada artefak Stage 5: tidak ada `LabAssignmentController`, route `admin/lab-assignments`, seeder assignment, atau perubahan UI assignment.

**Kesimpulan:** M-1, M-2, M-3, dan L-1 sudah diperbaiki, regression test lulus, full suite lulus tanpa kegagalan, Pint bersih, dan `git diff --check` bersih. Pekerjaan Stage 4 selesai pada tingkat patch dan verifikasi; commit/push tetap menjadi keputusan terpisah.
