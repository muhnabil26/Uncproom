# Authorization Scope — Stage 2 Report

**Tanggal:** 6 Desember 2026
**Status:** Selesai
**Ruang lingkup:** Modul master data dan verifikasi menjadi global-admin-only. Belum masuk Tahap 3.

---

## 1. Ringkasan

Lima modul berikut sekarang hanya dapat diakses admin global (`role:admin` + `global.admin`, diperkuat policy/controller/FormRequest):

1. Gedung
2. Fasilitas
3. Kategori Pemeliharaan
4. Master Mahasiswa
5. Verifikasi Mahasiswa

Perilaku hasil perubahan:

- Admin tanpa `lab_assignments`: akses penuh kelima modul.
- Admin petugas lab: **403** pada seluruh route kelima modul, termasuk list, detail, create, edit, update, delete, import, approve, dan reject.
- Dosen: **403**.
- Mahasiswa: **403**, termasuk bila memiliki baris pivot `lab_assignments` palsu.
- Akses ditolak di server melalui middleware route, bukan hanya UI.

Tidak ada perubahan pada database, migration, seeder, akun, role, atau data `lab_assignments`. Tidak ada commit/push.

### Catatan keputusan desain

Instruksi Tahap 2 menyatakan kelima modul hanya boleh diakses admin global, termasuk endpoint detail. Karena itu seluruh grup route Gedung dan Fasilitas (termasuk `index`/`show`) dilindungi `global.admin`, bukan hanya aksi mutasi. Ini lebih ketat daripada matriks baca pada rencana awal. Bila kampus kemudian ingin mengembalikan akses baca referensi Gedung/Fasilitas untuk semua pengguna login, perubahan itu harus dilakukan eksplisit pada route + policy Gedung/Fasilitas.

---

## 2. Route yang Dilindungi `global.admin`

Semua route berikut memakai middleware `['role:admin', 'global.admin']` dan berada di dalam grup `auth` yang sudah ada:

### Gedung (`routes/web.php`)

- `GET buildings` — `buildings.index`
- `GET buildings/create` — `buildings.create`
- `POST buildings` — `buildings.store`
- `GET buildings/{building}` — `buildings.show`
- `GET buildings/{building}/edit` — `buildings.edit`
- `PUT buildings/{building}` — `buildings.update`
- `DELETE buildings/{building}` — `buildings.destroy`

### Fasilitas

- `GET facilities` — `facilities.index`
- `GET facilities/create` — `facilities.create`
- `POST facilities` — `facilities.store`
- `GET facilities/{facility}/edit` — `facilities.edit`
- `PUT facilities/{facility}` — `facilities.update`
- `DELETE facilities/{facility}` — `facilities.destroy`

### Kategori Pemeliharaan

- `GET maintenance-categories` — `maintenance-categories.index`
- `GET maintenance-categories/create` — `maintenance-categories.create`
- `POST maintenance-categories` — `maintenance-categories.store`
- `GET maintenance-categories/{maintenance_category}/edit` — `maintenance-categories.edit`
- `PUT maintenance-categories/{maintenance_category}` — `maintenance-categories.update`
- `DELETE maintenance-categories/{maintenance_category}` — `maintenance-categories.destroy`

### Master Mahasiswa

- `GET admin/master-mahasiswa` — `admin.master-mahasiswa.index`
- `POST admin/master-mahasiswa/import` — `admin.master-mahasiswa.import`
- `PUT admin/master-mahasiswa/{masterMahasiswa}/status` — `admin.master-mahasiswa.update-status`

### Verifikasi Mahasiswa

- `GET admin/student-verifications` — `admin.student-verifications.index`
- `POST admin/student-verifications/{user}/approve` — `admin.student-verifications.approve`
- `POST admin/student-verifications/{user}/reject` — `admin.student-verifications.reject`

Total 25 route bernama terverifikasi memakai `global.admin` (test `test_stage2_routes_have_global_admin_middleware`).

---

## 3. Audit Endpoint Alternatif

- **API route:** tidak ada `routes/api.php` dan tidak ada route API untuk kelima modul. Seluruh permukaan adalah web route.
- **AJAX/JSON:** tidak ada endpoint JSON khusus untuk kelima modul selain request form biasa. Jalur JavaScript terpenting adalah form reject pada Verifikasi Mahasiswa yang mengubah `form.action` ke route `admin.student-verifications.reject`; route itu sendiri sudah `global.admin` dan teruji dengan `postJson` 403.
- **Detail:** `buildings.show` dilindungi middleware dan controller.
- **Export:** kelima modul tidak memiliki endpoint export.
- **Relasi modul lain:**
  - Form ruangan memakai daftar gedung/fasilitas aktif untuk pilihan; tidak membuat master data. Tautan “Tambahkan” ke `facilities.create` di form buat ruangan sekarang hanya tampil bila policy `create` Fasilitas mengizinkan (admin global). Route targetnya tetap 403 untuk non-global.
  - Pembuatan laporan pemeliharaan membaca gedung/kategori aktif; tidak mengubah master data.
  - Registrasi publik membaca Master Mahasiswa untuk validasi NIM; tidak mengubah master data dan tidak berada di permukaan admin.
  - Sinkronisasi fasilitas pada ruangan hanya menempelkan fasilitas yang sudah ada; pembuatan ruangan sendiri adalah Tahap 3.

---

## 4. Perubahan File

### Route

- `routes/web.php`
  - Grup Gedung dan Fasilitas dipindah menjadi `[role:admin, global.admin]` untuk seluruh route grup.
  - Grup Kategori, Master Mahasiswa, dan Verifikasi Mahasiswa ditambah `global.admin`.

### Policy dan FormRequest

- `app/Policies/BuildingPolicy.php` — `viewAny/view/create/update/delete` memakai `isGlobalAdmin()`.
- `app/Policies/FacilityPolicy.php` — sama.
- `app/Http/Requests/StoreBuildingRequest.php`, `UpdateBuildingRequest.php`, `StoreFacilityRequest.php`, `UpdateFacilityRequest.php` — `authorize()` memakai `isGlobalAdmin()`.
- `app/Http/Requests/ImportMasterMahasiswaRequest.php`, `UpdateMasterMahasiswaStatusRequest.php` — `hasRole('admin')` diganti `isGlobalAdmin()`.

### Controller (defense-in-depth)

- `BuildingController` — `index`/`show` memeriksa admin global; create/update/delete tetap melalui policy.
- `FacilityController` — `index` memeriksa admin global; create/update/delete tetap melalui policy.
- `MaintenanceCategoryController` — helper diganti menjadi `authorizeGlobalAdmin()` berbasis `isGlobalAdmin()`.
- `Admin/MasterMahasiswaController` — helper diganti, dan `updateStatus()`/`import()` kini juga memanggilnya secara eksplisit (sebelumnya hanya FormRequest yang menjaga).
- `Admin/StudentVerificationController` — helper `authorizeGlobalAdmin()` dipakai pada `index`, `approve`, dan `reject`.

### Navigasi dan Blade

- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/dashboard.blade.php`
  - Menu Gedung, Fasilitas, Kategori, Master Mahasiswa, dan Verifikasi Mahasiswa disembunyikan untuk non-admin-global (termasuk petugas lab).
  - Menu Verifikasi Mahasiswa ditambahkan untuk admin global bila belum ada.
- `resources/views/rooms/create.blade.php`
  - Tautan tambah fasilitas digerbang `@can('create', Facility::class)`.

### Test

- Baru: `tests/Feature/AuthorizationStage2GlobalOnlyTest.php`
  - 25 route terverifikasi memakai `global.admin`.
  - Admin global dapat membuka seluruh halaman dan approve mahasiswa.
  - Petugas lab, dosen, mahasiswa: 403 pada seluruh route Stage 2 dan data tidak berubah.
  - Dosen/mahasiswa dengan pivot lab palsu tetap 403.
  - Request JSON/AJAX petugas lab tetap 403.
  - Policy Gedung/Fasilitas mengunci non-global.
  - Navigasi dashboard: global melihat menu global, petugas lab tidak.
  - Tautan fasilitas pada form ruangan hanya untuk global.
- Diperbarui agar sesuai aturan resmi:
  - `tests/Feature/BuildingTest.php` — detail gedung sekarang skenario admin global.
  - `tests/Feature/FacilityTest.php` — listing/search/filter sekarang skenario admin global.
  - `tests/Feature/MaintenanceReportConcurrencyTest.php` — `role_id 5` (tidak ada pada model tiga role) diganti `role_id 3` (mahasiswa pelapor). File ini juga diformat ulang oleh Pint.
  - `tests/Feature/StudentApprovalTest.php` — nama test lama diganti menjadi `test_approve_requires_global_admin_role`.

---

## 5. Hasil Verifikasi

```text
vendor/bin/phpunit tests/Feature/AuthorizationStage2GlobalOnlyTest.php
8 tests, 193 assertions — passed
```

```text
vendor/bin/phpunit tests/Feature/BuildingTest.php tests/Feature/FacilityTest.php tests/Feature/MaintenanceCategoryTest.php tests/Feature/MasterMahasiswaAdminTest.php tests/Feature/StudentApprovalTest.php
78 tests, 232 assertions — passed
```

Test fondasi Tahap 1 dan modul terkait:

```text
vendor/bin/phpunit tests/Feature/AuthorizationFoundationTest.php tests/Feature/UserRoleTest.php tests/Feature/DashboardStatisticsTest.php tests/Feature/ScheduleTest.php tests/Feature/RoomTest.php tests/Feature/ReservationTest.php tests/Feature/QrCodeTest.php tests/Feature/MaintenanceReportTest.php
174 tests, 498 assertions — passed
```

```text
vendor/bin/phpunit tests/Feature/AuthTest.php tests/Feature/PasswordChangeTest.php tests/Feature/StudentLoginSecurityTest.php tests/Feature/StudentLoginTest.php tests/Feature/StudentAuthenticationFlowTest.php
73 tests, 277 assertions — passed
```

Full suite:

```text
php -d memory_limit=512M vendor/bin/phpunit
518 tests, 2462 assertions — passed
```

Lainnya:

- Pint pada file PHP yang berubah: lolos setelah memformat `tests/Feature/MaintenanceReportConcurrencyTest.php`.
- `git diff --check`: bersih.
- `php artisan view:clear`: berhasil.
- `php artisan route:list --except-vendor --name=buildings`: 7 route gedung tampil seperti semula (nama/URI tidak berubah).
- Tanpa `memory_limit=512M`, suite berisiko OOM seperti pada Tahap 1.

---

## 6. Risiko dan Pekerjaan Berikutnya

1. **Modul lain masih Tahap 3–4.**
   - `RoomPolicy`, `StoreRoomRequest`, `SchedulePolicy::create`, laporan, pemeliharaan, kalender, dan notifikasi masih memakai sebagian `hasRole('admin')`. Petugas lab masih dapat masuk beberapa area tersebut sesuai batas tahap; ini sengaja tidak diubah pada Tahap 2.

2. **Akun seeder petugas lab masih global.**
   - `petugaslab@uncok.ac.id` pada seeder belum memiliki `lab_assignments`, sehingga menurut model Tahap 1 ia adalah admin global dan masih dapat mengakses modul Stage 2. Penugasan seeder adalah Tahap 5.

3. **Keputusan akses baca Gedung/Fasilitas.**
   - Tahap ini menutup seluruh modul termasuk baca untuk non-global sesuai instruksi tahap. Mengembalikan baca referensi untuk semua login akan menjadi perubahan kebijakan tersendiri.

4. **Test konkurensi MySQL.**
   - `MaintenanceReportConcurrencyTest` bergantung pada koneksi `mysql_test`; role yang dipakai kini sesuai model tiga role (`mahasiswa`). Di environment tanpa MySQL test, test ini terlewati oleh mekanisme yang sudah ada.

5. **Terminologi dokumentasi lama.**
   - Sisa istilah lama di dokumentasi/migration historis adalah area Tahap 6.

---

## 7. Kesimpulan

Tahap 2 selesai dan terverifikasi: kelima modul global-only tidak dapat diakses petugas lab, dosen, atau mahasiswa melalui route langsung, mutasi, maupun request JSON. Tidak dilanjutkan ke Tahap 3.
