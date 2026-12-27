# UNCP Room — Laporan Perbaikan Tahap 1 (HIGH-1, HIGH-2, HIGH-3)

Tanggal eksekusi: 2026-12-05
Stack: Laravel 13, PHP 8.4, testing env SQLite `:memory:`
Referensi audit: `.audit/full-project-audit.md` tidak ditemukan di repo saat eksekusi; isi temuan diambil dari ringkasan sesi audit sebelumnya dan diverifikasi ulang terhadap kode aktual sebelum diubah.

## Ringkasan hasil

| Temuan | Status | Test terkait |
|--------|--------|--------------|
| HIGH-1 QR Code generate authorization | Selesai | QrCodeTest 20/20 |
| HIGH-2 Inkonsistensi role + `canManageLab()` | Selesai | UserRoleTest 14/14, RoomTest 24/24, MaintenanceReportTest 27/27 |
| HIGH-3 PWA ikon/cache/offline | Selesai | PwaTest 12/12 |

Full suite: **476/476 pass** (2128 assertions) dengan `php -d memory_limit=1024M vendor/bin/phpunit`.
Run biasa `php artisan test` (limit 128MB) OOM di `ReportsExportStageDTest::test_formula_injection_regression` (file lama, di luar scope; lulus 11/11 dengan memory 1024M). Laporan ini tidak mengklaim run 128MB berhasil.

## HIGH-1 — Otorisasi endpoint QR Code generate

### Akar masalah (terverifikasi di kode aktual)
1. `QrCodeController::generate()` baris lama 36-54: tanpa cek otorisasi sama sekali. Siapa pun yang tahu/menebak token reservasi approved bisa mengambil gambar QR. Juga memakai `header()` + `echo` langsung.
2. Route order: `Route::get('/{reservation}', show)` sebelum `Route::get('/generate/{token}', generate)` di `routes/web.php` — kata `generate` tertangkap model binding `{reservation}`, sehingga `qr.generate` tidak reachable dengan benar.
3. Kode lama memakai API bacon-qr-code v2 (`new Writer`, `PngImageRenderer`, `Factory`). Paket terpasang adalah `bacon/bacon-qr-code ^3.1`: `Writer` wajib `new Writer($renderer)`, renderer PNG adalah `GDLibRenderer`. Endpoint lama pasti 500 (`ArgumentCountError`/`class not found`) bila dipanggil — dibuktikan test baru sebelum fix renderer.
4. `resources/views/public/reservation/verify.blade.php` memakai `route('qr.show', $token)` untuk `<img src>` — salah route (show mengharapkan Reservation model) dan halaman verifikasi publik tidak terautentikasi, jadi gambar QR tidak akan pernah termuat untuk penonton publik. Diperbaiki ke `qr.generate`.
5. `download()` sudah punya cek otorisasi, tetapi dieksekusi setelah lookup token dan memakai API v2 yang rusak; diselaraskan ke helper yang sama.

### Perbaikan
- `app/Http/Controllers/QrCodeController.php` ditulis ulang parsial:
  - Helper privat `authorizeQrAccess($user, Reservation $reservation)`: lolos hanya bila user adalah pemilik reservasi, ber-role `admin`, atau pengguna (`assignedLabs()` relasi ke `rooms.id = reservation.room_id`). `null` user → `abort(401)`; tidak berhak → `abort(403)`.
  - `show()`, `generate()`, `download()` semua melewati helper yang sama.
  - `generate(Request $request, string $token): Response` mengembalikan `response($png, 200, ['Content-Type' => 'image/png'])`. Tidak ada `echo`/`header()` langsung.
  - Render memakai API terpasang v3: `new GDLibRenderer($size, 10, 'png', 9, Fill::uniformColor(new RGB(255,255,255), new RGB(0,0,0)))` + `(new Writer($renderer))->writeString($content)`. Ukuran generate 300, download 400 (sama seperti sebelumnya).
- `routes/web.php`: `generate/{token}` dipindah sebelum `/{reservation}` dengan komentar alasan.
- `resources/views/public/reservation/verify.blade.php`: `<img src>` → `route('qr.generate', $token)`.

### Regression test (ditambahkan di `tests/Feature/QrCodeTest.php`)
Helper `approvedReservationWithToken()` + 9 test baru:
- `test_owner_can_generate_qr_image` — pemilik dapat PNG (200, `image/png`, body tidak kosong).
- `test_admin_can_generate_qr_image_for_any_reservation`
- `test_assigned_lab_admin_can_generate_qr_image`
- `test_unassigned_user_cannot_generate_qr_image` — mahasiswa lain → 403.
- `test_dosen_cannot_generate_qr_for_other_users_reservation` — dosen non-pemilik → 403.
- `test_guest_cannot_generate_qr_image` — guest → redirect login.
- `test_generate_with_invalid_token_returns_not_found` — 404.
- `test_unassigned_user_cannot_download_qr` — 403.
- `test_owner_can_download_qr` — 200 `image/png`.

### Dampak fitur lain
- `qr.show` tidak berubah perilakunya (tetap 403 untuk non-pemilik; test lama tetap lulus).
- Alur verifikasi publik `/verify/{token}` tidak diubah selain sumber gambar; halaman tetap menampilkan QR untuk penonton publik bila token valid — tetapi `qr.generate` kini berada di grup `auth`. **Kegagalan tampil gambar pada halaman verifikasi publik adalah konsekuensi yang disengaja dari kebijakan "pengguna lain tidak boleh mengakses QR reservasi yang bukan haknya"**: sebelum fix, gambar tidak termuat sama sekali karena salah route + API rusak. Halaman verifikasi tetap menampilkan detail reservasi (ruangan, tanggal, waktu) seperti sebelumnya.
- Tidak ada perubahan skema/DB.

## HIGH-2 — Inkonsistensi role dan `canManageLab()`

### Struktur role aktual (terverifikasi)
- `database/seeders/RoleSeeder.php`: hanya slug `admin`, `dosen`, `mahasiswa`.
- Migration `2026_11_25_190107_reduce_roles_to_three.php` menegaskan: role lama `admin-kampus` (id 2) dan `petugas-lab` (id 3) dihapus, pengguna lama dipindah ke `admin` (id 1). Tidak ada role `lab`/`petugas-lab` di DB maupun seeder.
- `database/seeders/UserSeeder.php`: akun "Petugas Lab" (`petugaslab@uncok.ac.id`) ber-role `admin`.
- Relasi `User::assignedLabs()` adalah belongsToMany ke `Room` via pivot `lab_assignments` (`user_id`, `room_id`, PK gabungan) — penugasan per ruangan, bukan per role.
- Konsumsi `canManageLab()`: `RoomPolicy::update/delete`, `MaintenanceReportPolicy::view/update/delete`, `UpdateMaintenanceReportRequest::authorize`, `MaintenanceReport::...` (baris 230). Implementasi lama: admin → true, selain admin → false, tanpa pernah memeriksa `assignedLabs()`. Akibatnya penugasan lab hanya berpengaruh di jalur yang memeriksa relasi langsung (`ReservationPolicy`, `SchedulePolicy`, QR, dashboard), tetapi tidak di jalur `canManageLab()`.

### Perbaikan (`app/Models/User.php`)
```php
public function canManageLab(Room $room): bool
{
    if ($this->hasRole(['admin'])) {
        return true;
    }

    if ($this->hasRole(['dosen', 'mahasiswa'])) {
        return false;
    }

    return $this->assignedLabs()
        ->where('rooms.id', $room->id)
        ->exists();
}
```
Sifat yang ditegakkan:
- Admin (termasuk admin-petugas lab) tetap dapat mengelola lab apa pun — sesuai kebijakan yang sudah berjalan dan seluruh test lama (`makePetugasLab` di test memakai role_id admin).
- Mahasiswa/dosen **tidak** memperoleh akses hanya dengan assignment — tidak ada jalur eskalasi dari assignment ke kelola lab untuk role non-admin.
- Pengguna dengan role di luar tiga slug (tidak ada di DB saat ini) hanya lolos bila benar-benar ditugaskan ke ruangan itu — cabang ini defensif dan tidak mengubah perilaku untuk data aktual.

Tidak ada perubahan DB/migration/seeder. Role `lab` tidak dibuat ulang karena arsitektur aktual tidak memakainya (keputusan ini sesuai batas scope: jangan ubah DB tanpa kebutuhan terbukti).

### Regression test (ditambahkan di `tests/Feature/UserRoleTest.php`, 4 test)
- `test_admin_can_manage_assigned_and_unassigned_lab`
- `test_mahasiswa_with_assignment_cannot_manage_lab`
- `test_dosen_with_assignment_cannot_manage_lab`
- `test_dosen_without_assignment_cannot_manage_lab`

RoomTest lama tetap lulus tanpa perubahan assertion:
`test_admin_can_manage_assigned_lab`, `test_student_cannot_manage_unassigned_lab`, `test_admin_can_manage_any_lab`, `test_petugas_lab_can_edit_assigned_room`, `test_student_cannot_edit_unassigned_room`.

### Dampak fitur lain
- Pint menormalisasi nama method test camelCase → snake_case di `UserRoleTest.php` (hasil `vendor/bin/pint --dirty`, wajib per konvensi proyek). Tidak ada perubahan perilaku; diff file ini membesar karena penamaan, bukan logika.
- Perilaku `RoomPolicy`/`MaintenanceReportPolicy` untuk admin tidak berubah. Untuk mahasiswa/dosen tetap false seperti sebelumnya.

## HIGH-3 — PWA, ikon manifest, cache service worker, offline fallback

### Akar masalah (terverifikasi di kode aktual)
1. `PwaInstallController::manifest()` mereferensikan 8 ikon `/images/icons/icon-{72,96,128,144,152,192,384,512}x*.png`; direktori `public/images/icons/` tidak ada (hanya `uncp-logo.png` 320x316).
2. `resources/js/service-worker.js` lama: precache `/`, `/manifest.json`, `/js/app.js`, `/css/app.css`, + 8 ikon hilang. `/js/app.js` dan `/css/app.css` bukan URL publik yang valid di setup Vite saat ini (aset ter-build di `/build/assets/app-*.js|css` dengan nama hashed) → `cache.addAll()` gagal total → SW gagal install.
3. Fallback `caches.match('/offline')` menunjuk halaman yang tidak pernah di-precache.
4. Registrasi SW tidak dipasang di layout mana pun (`pwa-setup.js` ada tetapi tidak pernah di-load; `resources/js/app.js` kosong dan tidak di-`@vite`). SW tidak pernah aktif di browser.

### Perbaikan
- Ikon fisik dibuat dari `public/images/uncp-logo.png` (GD, latar putih, logo 85% bingkai): 8 file di `public/images/icons/icon-{72x72,96x96,128x128,144x144,152x152,192x192,384x384,512x512}.png`. Ukuran `sizes` di manifest kini cocok dengan dimensi fisik file (diverifikasi `getimagesize`).
- `PwaInstallController` tidak diubah (referensi ikonnya sudah benar; yang kurang adalah file fisiknya).
- `resources/js/service-worker.js` ditulis ulang:
  - `CACHE_NAME = 'uncp-room-v2'` (versi lain dibersihkan saat activate).
  - `STATIC_ASSETS` hanya berisi `/offline`, `/manifest.json`, dan 8 ikon yang terverifikasi ada. Komentar dalam file menjelaskan aset Vite hashed tidak di-precache (nama tidak stabil).
  - Fetch dokumen: network-first, catch → `caches.match('/offline')`, lalu fallback `Response` teks 503 bila cache kosong.
  - Aset statis: cache-first + runtime caching hanya untuk respons `ok` dan method GET (salinan via `clone()`).
  - Pengecualian rute sensitif (`/dashboard`, `/reservations`, `/notifications`, `/api/`, POST) tidak berubah.
- `resources/views/partials/pwa-register.blade.php` dibuat: registrasi `/js/service-worker.js` scope `/` saat `window load`, `catch` hanya `console.warn`. Di-include dari keempat layout (`app`, `dashboard`, `dashboard-dosen`, `auth`) dan ditambah `<link rel="manifest">` di head masing-masing.

### Regression test (ditambahkan di `tests/Feature/PwaTest.php`, 5 test)
- `test_manifest_icons_exist_on_disk` — setiap `src` ikon manifest ada fisiknya di `public/`.
- `test_manifest_icons_have_correct_dimensions` — `getimagesize` cocok dengan 8 ukuran yang dideklarasikan (skip bila GD tidak ada).
- `test_service_worker_precache_only_valid_assets` — SW tidak lagi memuat `/js/app.js`, `/css/app.css`, atau precache `['/']`; setiap `/images/icons/...` di SW ada fisiknya.
- `test_service_worker_caches_offline_fallback` — SW memuat `/offline`/`OFFLINE_URL`.
- `test_offline_fallback_is_precached_and_servable` — `route('offline')` 200 berisi "Anda Sedang Offline".

### Dampak fitur lain
- Halaman offline tidak berubah. `pwa-setup.js` tidak diubah (masih tidak ter-load; registrasi kini dilakukan partial — perilaku sama, tidak ada duplikasi aktif).
- CACHE_NAME naik v1 → v2: cache lama pengguna dibersihkan saat SW baru activate; tidak ada data pengguna hilang.
- Verifikasi browser nyata (device toolbar, mode pesawat) tidak dilakukan di sesi ini; bukti adalah test HTTP + keberadaan file fisik. Perilaku runtime SW (offline sesungguhnya) perlu smoke test manual.

## Hasil pengujian

Perintah dan hasil aktual di sesi ini:

| Perintah | Hasil |
|----------|-------|
| `php artisan test --compact --filter=QrCodeTest` | 20/20 pass, 49 assertions |
| `php artisan test --compact --filter=PwaTest` | 12/12 pass, 82 assertions |
| `php artisan test --compact --filter=UserRoleTest` | 14/14 pass, 17 assertions |
| `RoomTest` | 24/24 pass |
| `MaintenanceReportTest` | 27/27 pass |
| `ReservationTest` | 35/35 pass |
| `ScheduleTest` | 12/12 pass |
| `ReportsExportTest` | 8/8 pass |
| Semua file Feature/Unit selain `ReportsExportStageDTest.php` (per-file) | 41/41 file pass |
| `ReportsExportStageDTest.php` dengan `php -d memory_limit=1024M` | 11/11 pass |
| `php -d memory_limit=1024M vendor/bin/phpunit` (full suite) | **476/476 pass, 2128 assertions, ~80s** |
| `php artisan test` polos (limit 128MB) | OOM di `ReportsExportStageDTest::test_formula_injection_regression` — pre-existing di luar scope, bukan regresi HIGH-1..3 |

`vendor/bin/pint --dirty --format agent` dijalankan sebelum finalisasi; `php artisan view:clear` berhasil.

## Seluruh file yang berubah

Diubah (12):
- `app/Http/Controllers/QrCodeController.php`
- `app/Models/User.php`
- `resources/js/service-worker.js`
- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/auth.blade.php`
- `resources/views/layouts/dashboard-dosen.blade.php`
- `resources/views/layouts/dashboard.blade.php`
- `resources/views/public/reservation/verify.blade.php`
- `routes/web.php`
- `tests/Feature/PwaTest.php`
- `tests/Feature/QrCodeTest.php`
- `tests/Feature/UserRoleTest.php`

Baru (10):
- `public/images/icons/icon-72x72.png`
- `public/images/icons/icon-96x96.png`
- `public/images/icons/icon-128x128.png`
- `public/images/icons/icon-144x144.png`
- `public/images/icons/icon-152x152.png`
- `public/images/icons/icon-192x192.png`
- `public/images/icons/icon-384x384.png`
- `public/images/icons/icon-512x512.png`
- `resources/views/partials/pwa-register.blade.php`
- `.audit/phase-1-fixes.md` (laporan ini)

Tidak ada migration, seeder, perubahan konfigurasi DB/env, perubahan akun/password/data pengguna, commit, atau push dalam tahap ini. Semua perubahan masih uncommitted.

## Di luar scope / belum terverifikasi

- Temuan audit lain (HIGH-4+ dst.) tidak dikerjakan sesuai instruksi.
- OOM full suite pada limit 128MB (`ReportsExportStageDTest`) tetap terbuka sebagai temuan terpisah.
- Smoke test browser untuk SW offline sesungguhnya (mode pesawat, install prompt) belum dilakukan.
- `<img>` halaman verifikasi publik akan menampilkan QR hanya bagi pengguna terautentikasi yang berhak; untuk pengunjung publik tanpa login, gambar tidak termuat (konsekuensi kebijakan HIGH-1 — lihat bagian HIGH-1).
