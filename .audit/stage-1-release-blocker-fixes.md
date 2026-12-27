# Stage 1 — Release Blocker Fixes

Tanggal: 2026-12-05
Project: UNCP Room (`D:\laragon\www\uncok`)
Sumber audit: `C:\Users\MSI GAMING\.opencode\plan\phase-2-finalization-audit.md`

## Ringkasan Status

Ketiga temuan HIGH sudah diperbaiki dan diverifikasi:

| Temuan | Status | Bukti utama |
|---|---|---|
| H-1 Kebocoran data reservasi lintas pengguna | Selesai | Query scope + policy; 44 test reservasi lulus |
| H-2 QR Code tidak ter-render / accessor Bacon v2 | Selesai | QR PNG data URI nyata; 22 test QR lulus |
| H-3 Dependency rentan | Selesai | `composer audit` 0 advisory; full suite lulus |

Full suite akhir: **494 test lulus, 2218 assertion, 0 skipped** (`php -d memory_limit=1024M vendor/bin/phpunit`).

Tidak ada perubahan database, migration, seeder, atau data pengguna. Tidak ada commit/push. Seluruh perubahan uncommitted sebelumnya tetap dipertahankan.

## Batasan yang Dipatuhi

- Tidak mengubah database/migration/seeder/data.
- Tidak commit atau push.
- Tidak menghapus perubahan uncommitted sebelumnya (pekerjaan Phase 1 yang sudah staged tetap staged).
- Tidak mengerjakan temuan MEDIUM di luar yang melekat pada perbaikan HIGH.
- Tidak membuka endpoint QR privat menjadi publik.
- Tidak mengklaim browser/E2E test; verifikasi QR dilakukan pada level HTTP response + decode PNG di feature test.

---

## H-1 — Privasi dan Otorisasi Reservasi

### Akar Masalah

1. `ReservationPolicy::view()` mengembalikan `true` untuk semua pengguna terautentikasi.
2. `ReservationController::index()` mengambil seluruh reservasi tanpa scope pemilik/lab.
3. `ReservationController::update()` menganggap semua admin sebagai staf global dan memakai pengecekan `assignedLabs` mentah, tidak konsisten dengan policy.
4. Test lama (`ReservationTest`, `DashboardStatisticsTest`) justru mengunci perilaku permisif: mahasiswa lain boleh melihat detail reservasi orang lain.
5. Dashboard admin selalu global untuk role admin, termasuk akun petugas lab yang punya penugasan lab.

### Implementasi

- `app/Models/User.php`
  - Menambahkan `assignedLabIds()` dengan cache per instance untuk menghindari query berulang di policy/Blade.
  - Menambahkan `hasLabAssignments()`, `isSuperAdmin()`, `isLabOfficer()`.
  - Menambahkan `canProcessReservationForRoom(int $roomId)`:
    - admin tanpa penugasan lab (super admin) → semua ruangan;
    - admin dengan penugasan lab (petugas lab) → hanya lab yang ditugaskan;
    - role lain → tidak boleh approve/reject.
- `app/Policies/ReservationPolicy.php`
  - `view()`: pemilik, super admin, atau petugas lab yang ditugaskan pada ruangan tersebut.
  - Ability baru `approve()`: super admin atau petugas lab yang berwenang.
  - `update()`: `approve()` ATAU pemilik (pemilik tetap boleh membatalkan).
  - `delete()`: hanya super admin/petugas lab berwenang.
- `app/Http/Controllers/ReservationController.php`
  - `index()`: scope query di level database:
    - super admin → semua;
    - petugas lab → `whereIn('room_id', assignedLabIds())`;
    - mahasiswa/dosen → `where('user_id', auth()->id())`.
  - Filter daftar pengguna hanya dimuat untuk super admin.
  - `update()`: approve/reject memakai ability policy `approve`, bukan pengecekan role mentah.
- `app/Http/Controllers/DashboardController.php`
  - Admin dengan penugasan lab diarahkan ke `labDashboard()` yang sudah ada dan sudah ter-scope ke lab yang ditugaskan. Super admin (tanpa penugasan) tetap melihat dashboard admin global.
- `resources/views/reservations/index.blade.php`
  - Tautan “Proses” memakai `@can('approve', $r)`.
- `resources/views/reservations/show.blade.php`
  - Form Setujui/Tolak memakai `@can('approve', $reservation)`.
  - Tautan QR dan tombol Batalkan tetap memakai `@can('update', $reservation)` sehingga pemilik masih bisa melihat QR dan membatalkan reservasinya.

### Catatan Operasional Penting

- Akun admin **tanpa** baris `lab_assignments` diperlakukan sebagai super admin.
- Akun admin **dengan** penugasan lab diperlakukan sebagai petugas lab dan dibatasi ke lab tersebut.
- Akun demo `petugaslab@uncok.ac.id` di seeder tidak memiliki penugasan lab, sehingga saat ini dianggap super admin. Agar benar-benar menjadi petugas lab, akun tersebut harus diberi penugasan pada tabel `lab_assignments`.
- Jika seorang super admin juga diberi penugasan lab, ia akan ikut ter-scope. Ini konsekuensi langsung dari aturan “petugas lab hanya lab yang ditugaskan”.

### Test yang Diubah/Ditambah

- `tests/Feature/ReservationTest.php`
  - Menghapus ekspektasi lama “student can list all reservations”.
  - Menambah test: mahasiswa hanya melihat reservasi sendiri; dosen hanya melihat miliknya; super admin melihat semua; petugas lab hanya lab yang ditugaskan.
  - Menambah test detail: mahasiswa lain 403; dosen lain 403; petugas lab lab lain 403; pemilik tetap bisa melihat detail rejected secara read-only; super admin bisa melihat detail mana pun.
  - Menambah test approve/reject: petugas lab bisa memproses lab yang ditugaskan dan 403 untuk lab lain.
- `tests/Feature/DashboardStatisticsTest.php`
  - Mengubah test lama yang mengharapkan mahasiswa lain boleh melihat timeline menjadi `assertForbidden`.
  - Menambah test dashboard petugas lab hanya menampilkan reservasi lab yang ditugaskan.
- `tests/Feature/QrCodeTest.php`
  - Test petugas lab diubah dari “boleh melihat QR lab lain” menjadi `assertForbidden`, sesuai requirement.

### Verifikasi

- `ReservationTest`: 44 lulus, 109 assertion.
- `QrCodeTest`: 22 lulus, 65 assertion.
- `AuthTest`: 9 lulus.
- `UserRoleTest`: 14 lulus.
- `DosenRoomApprovalTest`: 21 lulus.
- `DashboardStatisticsTest` + `AuthTest`: 24 lulus, 125 assertion.

---

## H-2 — QR Code Tidak Ter-render

### Akar Masalah

1. `QrCodeController::show()` hanya mengirim `$reservation`, tidak pernah mengirim `$qrCode`. View memakai fallback HTML sehingga tidak ada QR nyata.
2. Accessor `getQrCodeSvgAttribute()` dan `getQrCodePngDataUriAttribute()` di `Reservation` memakai API Bacon v2 (`PngImageRenderer`, `SvgImageRenderer`, `Factory`, signature `Writer::writeString($content, $rendererClass)`), sedangkan dependency terpasang Bacon v3.
3. Import warna memakai `RGB`, sedangkan class Bacon v3 adalah `Rgb`. Di Windows ini lolos, tetapi berisiko gagal autoload di Linux (case-sensitive filesystem).
4. Reservasi berstatus `approved` yang dibuat langsung (factory/import) belum tentu punya `verification_token`, sehingga halaman QR menampilkan peringatan meski statusnya approved.

### Implementasi

- `app/Http/Controllers/QrCodeController.php`
  - `show()` sekarang membuat QR PNG nyata dari URL verifikasi dan mengirim `$qrCode` sebagai data URI `data:image/png;base64,...`.
  - `authorizeQrAccess()` memakai `canProcessReservationForRoom()` sehingga pemilik, super admin, dan petugas lab yang ditugaskan tetap dapat akses; petugas lab lab lain 403.
  - Import `BaconQrCode\Renderer\Color\Rgb` (bukan `RGB`).
- `resources/views/qr/show.blade.php`
  - Merender `<img src="{{ $qrCode }}" alt="QR Code Reservasi" ...>`.
  - Jika tidak ada QR, menampilkan fallback teks (bukan HTML mentah).
- `app/Models/Reservation.php`
  - Accessor SVG ditulis ulang memakai `ImageRenderer` + `SvgImageBackEnd` Bacon v3.
  - Accessor PNG data URI ditulis ulang memakai `GDLibRenderer` + `Fill` + `Rgb` Bacon v3.
  - Menambahkan hook `creating()`: reservasi yang langsung dibuat dengan status `approved` otomatis mendapat `verification_token` 16 byte.
  - Hook `updating()` tetap menghapus token saat status berubah menjadi rejected/cancelled/expired.
- `tests/Feature/QrCodeTest.php`
  - Test halaman QR pemilik sekarang memverifikasi:
    - ada `<img>` dengan `data:image/png;base64,`;
    - base64 dapat di-decode;
    - byte awal adalah signature PNG `\x89PNG`.
  - Test pending memastikan tidak ada data URI QR.
  - Test accessor memastikan PNG valid dan SVG Bacon v3 dapat dirender.
  - Test petugas lab memastikan QR lab lain 403.
  - Test generate QR memastikan petugas lab tidak bisa generate QR lab lain.

### Perilaku Status QR

- QR hanya dibuat/ditampilkan untuk reservasi `approved` dan memiliki `verification_token`.
- `generate/{token}` dan `download/{token}` hanya menemukan reservasi `approved`; token pada reservasi cancelled/rejected/expired di-null-kan oleh model.
- Tidak ada endpoint publik baru. QR pada halaman privat dirender server-side sebagai data URI.

### Verifikasi

- `QrCodeTest`: 22 lulus, 65 assertion.
- Full suite: 494 lulus, 2218 assertion.

### Belum Ditangani (di luar HIGH ini)

- Halaman verifikasi publik `resources/views/public/reservation/verify.blade.php` masih memuat gambar QR dari endpoint privat `qr.generate` yang membutuhkan auth. Ini temuan **M-7** pada audit dan sengaja tidak diubah karena Task 2 melarang membuka endpoint privat hanya agar gambar tampil. Perbaikan yang benar memerlukan desain endpoint publik/ter-sign atau render data URI di halaman verifikasi publik itu sendiri.

---

## H-3 — Dependency Rentan

### Kondisi Awal

`composer audit` menemukan **19 advisory pada 4 package**:

- `laravel/framework` 13.42.0
- `symfony/http-kernel` 8.1.11
- `symfony/mailer` 8.1.10
- `symfony/routing` 8.1.11

### Tindakan

Update terbatas, tanpa mengubah `composer.json`:

```text
composer update laravel/framework symfony/http-kernel symfony/mailer symfony/routing --with-dependencies --no-audit
```

Catatan proses: percobaan pertama sempat gagal saat menulis file sementara di `vendor/composer` karena `Permission denied` (transien di Windows), tetapi `composer.lock` sudah ter-resolve. Instalasi diselesaikan dengan `composer install`, lalu `composer update ... --no-audit` dijalankan ulang dan selesai dengan exit code 0.

### Versi Akhir

- `laravel/framework`: **v13.45.0**
- `symfony/http-kernel`: **v8.2.0**
- `symfony/mailer`: **v8.2.0**
- `symfony/routing`: **v8.2.0**

Symfony ter-resolve ke 8.2.0 (minor berikutnya, bukan major) karena seluruh komponen Symfony mengikuti constraint Laravel `^8.1`. Laravel tetap di major 13. Tidak ada update major. Sekitar 30 paket transitive ikut ter-update minor/patch dalam satu grafik dependency (antara lain `guzzlehttp/guzzle` 8.6.2, `nesbot/carbon` 3.15.2, `monolog/monolog` 3.13.0, `league/commonmark` 2.10.11, `ramsey/uuid` 4.10.0). Detail lengkap ada di `composer.lock`.

### Hasil Audit Akhir

```json
{
    "advisories": [],
    "abandoned": [],
    "filter": []
}
```

`composer audit --format=json` exit code 0. Tidak ada advisory tersisa.

### Pemeriksaan Tambahan

- `composer validate --no-check-publish` → `./composer.json is valid`.
- `composer check-platform-reqs --no-dev` → exit 0; PHP 8.4.26 dan seluruh ekstensi yang dibutuhkan success.
- Tidak ada perubahan kode yang diperlukan akibat update dependency; full suite lulus setelah update.

---

## Regression Test

### Perintah dan Hasil

| Perintah | Hasil |
|---|---|
| `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/ReservationTest.php tests/Feature/QrCodeTest.php` | 66 lulus, 174 assertion |
| `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/AuthTest.php` | 9 lulus, 23 assertion |
| `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/UserRoleTest.php` | 14 lulus, 17 assertion |
| `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/DosenRoomApprovalTest.php` | 21 lulus, 78 assertion |
| `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/DashboardStatisticsTest.php tests/Feature/AuthTest.php` | 24 lulus, 125 assertion |
| `php -d memory_limit=1024M vendor/bin/phpunit --display-skipped --display-incomplete` | **494 lulus, 2218 assertion, 0 skipped** |
| `vendor/bin/pint --format agent <file yang diubah>` | Passed |
| `npm run build` | Berhasil; hanya warning opsional `fontaine` yang sudah ada sebelumnya |

Baseline sebelum Stage 1: 482 test, 2179 assertion. Setelah perubahan: 494 test, 2218 assertion.

### Catatan Test

- Test menggunakan SQLite `:memory:` (`phpunit.xml`), sehingga semantik konkurensi MySQL `lockForUpdate()` tetap tidak diuji oleh suite ini.
- Tidak ada browser test/E2E yang dijalankan. Verifikasi QR “benar-benar gambar” dilakukan dengan decode base64 dan pengecekan signature PNG pada response HTML.

---

## File yang Berubah

Perubahan Stage 1 (uncommitted, di atas pekerjaan Phase 1 yang sudah staged):

| File | Perubahan |
|---|---|
| `app/Models/User.php` | Helper peran/super admin/petugas lab + cache ID lab + otorisasi per ruangan |
| `app/Policies/ReservationPolicy.php` | Scope `view`, ability `approve`, `update`, `delete` |
| `app/Http/Controllers/ReservationController.php` | Scope query index + approve/reject via policy |
| `app/Http/Controllers/DashboardController.php` | Petugas lab diarahkan ke dashboard lab ter-scope |
| `app/Http/Controllers/QrCodeController.php` | QR data URI pada `show`, otorisasi QR, `Rgb` Bacon v3 |
| `app/Models/Reservation.php` | Token saat creating + accessor QR Bacon v3 |
| `resources/views/qr/show.blade.php` | `<img>` QR nyata |
| `resources/views/reservations/index.blade.php` | Tombol Proses memakai ability `approve` |
| `resources/views/reservations/show.blade.php` | Form Setujui/Tolak memakai ability `approve` |
| `tests/Feature/ReservationTest.php` | Test scoping privasi per peran |
| `tests/Feature/QrCodeTest.php` | Test QR nyata + otorisasi petugas lab |
| `tests/Feature/DashboardStatisticsTest.php` | Test timeline 403 + dashboard petugas lab |
| `composer.lock` | Update dependency ke versi aman |

Tidak ada migration/seeder/model data yang diubah. File `Laporan_UNCP_Room_Terbaru.docx` yang sudah terhapus di working tree **bukan** akibat Stage 1 dan tidak disentuh.

---

## Temuan yang Belum Terselesaikan

Sesuai batasan “jangan memperbaiki MEDIUM di luar tiga HIGH”, item berikut tetap terbuka:

- **M-2**: approve/reject/cancel belum memakai `lockForUpdate()` + re-check status di dalam transaksi (masih rawan race condition).
- **M-3**: pembuatan reservasi belum mengecek konflik terhadap jadwal kuliah secara penuh di semua jalur.
- **M-4**: `User::canManageLab()` masih mengembalikan `true` untuk semua admin (termasuk petugas lab). Stage 1 memakai helper terpisah `canProcessReservationForRoom()` untuk reservasi; konsistensi `canManageLab` tetap pekerjaan lanjutan.
- **M-7**: gambar QR di halaman verifikasi publik masih memanggil endpoint privat (lihat bagian H-2).
- **M-8 s.d. M-12**: scoping kalender, validasi input kalender, locale bulan, enumerasi login, middleware status staf, current password, dan CSS offline belum disentuh.
- **M-13 s.d. M-15**: kesiapan produksi (env, queue worker, scheduler, storage link, secure cookie/header, trusted proxy) belum disentuh.
- **LOW/INFO**: dead code, branding, coverage/CI, timing expiry, audit scan QR, dan lain-lain belum disentuh.

Catatan tambahan: dashboard admin global tetap berlaku untuk **super admin**. Hanya admin yang memiliki penugasan lab yang diarahkan ke dashboard lab ter-scope.
