# Authorization Scope — Stage 1 Report

**Tanggal:** 6 Desember 2026
**Status:** Selesai
**Ruang lingkup:** Fondasi otorisasi role + `lab_assignments`, belum masuk Tahap 2.

---

## 1. Ringkasan

Tahap 1 memperbaiki fondasi otorisasi tanpa mengubah aturan akses modul lain di luar kebutuhan fondasi:

- Admin tanpa `lab_assignments` = admin global.
- Admin dengan `lab_assignments` = petugas lab, hanya untuk lab yang ditugaskan.
- Dosen/mahasiswa selalu ditolak meskipun memiliki baris pivot palsu.
- Assignment ke ruangan non-`laboratorium` tidak dianggap sebagai akses lab yang sah.
- `SchedulePolicy` tidak lagi memberi update/delete kepada non-admin melalui pivot.
- Middleware `global.admin` tersedia dan terdaftar, tetapi belum dipasang ke route modul (Tahap 2).

Tidak ada perubahan pada:

- Role database.
- Akun pengguna.
- Data `lab_assignments`.
- Migration atau seeder.
- Route akses modul.
- Commit/push.

---

## 2. Perubahan File

### Model dan helper otorisasi

- `app/Models/User.php`
  - `isSuperAdmin()` diganti menjadi `isGlobalAdmin()`.
  - `canManageLab()` sekarang:
    - menolak non-admin,
    - mengizinkan admin global,
    - menolak ruangan non-`laboratorium`,
    - hanya mengizinkan petugas lab pada lab yang ditugaskan.
  - `canProcessReservationForRoom()` sekarang memakai `canManageRoomId()`.
  - Ditambahkan `canManageRoomId()` untuk policy berbasis `room_id`.
  - `assignedLabs()` tetap menjadi relasi pivot mentah.
  - Ditambahkan `validAssignedLabs()` yang hanya memuat ruangan `laboratorium`.
  - `hasLabAssignments()` menghitung pivot mentah dengan cache, sehingga admin dengan pivot non-lab tidak otomatis menjadi admin global.
  - `assignedLabIds()` hanya memakai assignment lab yang valid.
  - Ditambahkan cache reset `forgetAssignedLabIdsCache()`.
  - Ditambahkan query scope:
    - `scopeReviewersForRoom()`
    - `scopeAssignableMaintenanceStaff()`

- `app/Models/Room.php`
  - Ditambahkan konstanta `TYPE_RUANGAN` dan `TYPE_LABORATORIUM`.
  - `scopeType()` memakai konstanta tersebut.

- `app/Models/Reservation.php`
  - Ditambahkan `scopeVisibleTo()`:
    - admin global: semua,
    - petugas lab: `assignedLabIds()`,
    - dosen/mahasiswa: `user_id` sendiri.

### Policy dan controller

- `app/Policies/SchedulePolicy.php`
  - `update()` dan `delete()` sekarang memakai `canManageRoomId()`.
  - Jalur pivot langsung untuk non-admin dihapus.

- `app/Http/Controllers/ScheduleController.php`
  - Form create/edit hanya menampilkan lab yang ditugaskan untuk petugas lab.
  - `store()` memeriksa target `room_id`.
  - `update()` memeriksa target `room_id` agar petugas lab tidak bisa memindahkan jadwal ke lab lain.

- `app/Http/Controllers/ReservationController.php`
  - Index memakai `Reservation::visibleTo()`.
  - Pengecekan admin global memakai `isGlobalAdmin()`.
  - Pengecekan tipe ruangan memakai `Room::TYPE_LABORATORIUM` (bukan string `'lab'`).
  - Notifikasi reviewer lab sekarang role-guard admin dan hanya mengambil admin yang ditugaskan ke ruangan tersebut.

- `app/Http/Controllers/DashboardController.php`
  - Dashboard lab memakai `validAssignedLabs()` agar pivot non-lab tidak tampil sebagai lab.

- `app/Http/Controllers/QrCodeController.php`
  - Komentar terminologi diperbarui; logika akses sudah memakai helper yang diperbaiki.

- `app/Policies/ReservationPolicy.php`
  - Komentar terminologi diperbarui; logika memakai helper yang diperbaiki.

### Middleware

- `app/Http/Middleware/EnsureGlobalAdmin.php` (baru)
  - Guest diarahkan ke login.
  - Hanya `isGlobalAdmin()` yang boleh lewat.
  - Petugas lab, dosen, dan mahasiswa mendapat 403.

- `bootstrap/app.php`
  - Alias middleware `global.admin` didaftarkan.

### Factory, UI, dan test

- `database/factories/UserFactory.php`
  - `superAdmin()` diganti menjadi `globalAdmin()`.

- `resources/views/dashboard/lab.blade.php`
  - Teks “Hubungi Super Admin” diganti “Hubungi admin tanpa penugasan lab”.

- Test yang diperbarui:
  - `tests/Feature/UserRoleTest.php`
  - `tests/Feature/ScheduleTest.php`
  - `tests/Feature/RoomTest.php`
  - `tests/Feature/ReservationTest.php`
  - `tests/Feature/BuildingTest.php`
  - `tests/Feature/FacilityTest.php`
  - `tests/Feature/DashboardStatisticsTest.php`
  - `tests/Feature/MaintenanceReportTest.php`

- Test baru:
  - `tests/Feature/AuthorizationFoundationTest.php`

---

## 3. Perilaku yang Dikunci Test

Test baru mencakup:

1. Admin global dapat mengelola semua lab.
2. Admin dengan assignment hanya dapat mengelola lab yang ditugaskan.
3. Petugas lab tidak dapat mengelola lab lain.
4. Petugas lab tidak dapat mengelola ruangan non-`laboratorium`.
5. Admin dengan pivot non-lab tidak otomatis menjadi admin global dan tidak mendapat akses lab.
6. Dosen dengan pivot palsu tetap ditolak.
7. Mahasiswa dengan pivot palsu tetap ditolak.
8. `Reservation::visibleTo()` membatasi data sesuai role dan assignment.
9. `User::reviewersForRoom()` hanya mengembalikan admin global dan petugas lab yang berwenang.
10. `SchedulePolicy` menolak update/delete dosen/mahasiswa meskipun punya pivot.
11. Middleware `global.admin` hanya mengizinkan admin global.
12. Konstanta tipe ruangan sesuai nilai database `laboratorium`.

Test lama yang relevan juga diperbarui:

- `UserRoleTest` tidak lagi mengharapkan admin dengan assignment bisa mengelola lab yang tidak ditugaskan.
- `ScheduleTest` sekarang membuat petugas lab sebagai role admin, bukan `role_id = 3`.
- `DashboardStatisticsTest` membuat lab dengan tipe `laboratorium`.
- `MaintenanceReportTest` memakai ruangan `laboratorium` pada skenario petugas lab.

---

## 4. Hasil Verifikasi

### Test terarah

```text
vendor/bin/phpunit tests/Feature/AuthorizationFoundationTest.php
11 tests, 42 assertions — passed
```

```text
vendor/bin/phpunit tests/Feature/AuthorizationFoundationTest.php tests/Feature/UserRoleTest.php tests/Feature/DashboardStatisticsTest.php
41 tests, 162 assertions — passed
```

```text
vendor/bin/phpunit tests/Feature/ReservationTest.php tests/Feature/QrCodeTest.php tests/Feature/RoomTest.php tests/Feature/ScheduleTest.php tests/Feature/MaintenanceReportTest.php
133 tests, 336 assertions — passed
```

### Full suite

```text
php -d memory_limit=512M vendor/bin/phpunit
510 tests, 2269 assertions — passed
```

Catatan: tanpa `memory_limit=512M`, suite berhenti karena OOM 128 MB pada `ReportsExportStageDTest::test_large_dataset_exports_successfully`. Ini keterbatasan environment test, bukan kegagalan logika Tahap 1.

### Pint

Pint dijalankan pada file PHP yang berubah. Pint memperbaiki otomatis:

- `app/Models/User.php` — import order, spasi operator.
- `database/factories/UserFactory.php` — spasi operator.

File lain lolos tanpa perubahan format.

### Lain-lain

- `php artisan view:clear` dijalankan setelah perubahan teks Blade.
- `git diff --check` bersih.
- Tidak ada migration/seeder/DB/akun/`lab_assignments` yang diubah.

---

## 5. Risiko dan Pekerjaan yang Belum Selesai

Sesuai batas Tahap 1, hal berikut **belum** diubah dan tetap menjadi pekerjaan tahap berikutnya:

1. **Route global-only belum dipasang.**
   - `global.admin` sudah tersedia, tetapi belum dipasang ke Gedung, Fasilitas, Kategori, Master Mahasiswa, Verifikasi, dan Penugasan Lab.
   - Saat ini route tersebut masih `role:admin`.

2. **Policy modul lain masih global untuk admin.**
   - `BuildingPolicy`, `FacilityPolicy`, `MaintenanceReportPolicy`, dan controller laporan/pemeliharaan/kalender belum discope untuk petugas lab.
   - Ini akan mengubah aturan akses modul, sehingga sengaja ditunda ke Tahap 2–4.

3. **RoomPolicy belum final.**
   - `create` masih mengizinkan semua admin.
   - `delete` pada lab yang ditugaskan masih mengikuti `canManageLab()`.
   - Pembatasan create/delete ruangan ke admin global adalah Tahap 3.

4. **Notifikasi belum sepenuhnya scoped.**
   - Notifikasi reservasi/pemeliharaan masih dikirim ke semua admin pada beberapa jalur.
   - Jalur lab officer sekarang role-guard dan room-specific, tetapi fan-out global admin tetap ada sampai Tahap 4.

5. **Belum ada UI penugasan lab.**
   - `lab_assignments` belum dapat dikelola dari aplikasi.
   - Validasi target admin, self-assignment, dan room `laboratorium` baru akan dibuat pada Tahap 5.

6. **Terminologi di dokumentasi aktif belum dibersihkan.**
   - UI dashboard lab sudah diperbarui.
   - Dokumentasi `docs/` dan migration historis masih memuat istilah lama; migration historis sengaja tidak diubah.

7. **Test concurrency MySQL.**
   - `MaintenanceReportConcurrencyTest` masih memakai `role_id = 5` sebagai fallback lama dan bergantung pada koneksi `mysql_test`.
   - Tidak termasuk fondasi Tahap 1; full suite tetap lulus di environment saat ini.

8. **Test export lab officer belum memeriksa isi file.**
   - `ReportsExportTest::test_lab_staff_can_only_export_assigned_labs_excel()` masih memeriksa header/attachment, bukan isi data.
   - Ini akan diperketat pada Tahap 4.

---

## 6. Kesimpulan

Tahap 1 selesai dan terverifikasi. Fondasi otorisasi sekarang konsisten:

- Role tetap `admin`, `dosen`, `mahasiswa`.
- `lab_assignments` tidak memberi akses kepada non-admin.
- Admin global dan petugas lab dibedakan dengan benar.
- Tipe ruangan memakai nilai database `laboratorium`.
- `SchedulePolicy` aman terhadap pivot non-admin.
- Query scope dan middleware global admin tersedia untuk tahap berikutnya.

Belum ada perubahan yang dilanjutkan ke Tahap 2.
