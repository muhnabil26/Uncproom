# Authorization Scope — Stage 3 Report (Ruangan & Jadwal)

**Tanggal:** 6 Desember 2026
**Status:** Selesai
**Dasar:** `authorization-scope-implementation-plan.md` §3.4–3.5, §5, §6, §8; laporan Stage 1, Stage 2, dan koreksi akses baca Stage 2.
**Batasan dihormati:** tidak ada perubahan database/migration/seeder/akun/`lab_assignments`; tidak ada commit/push; tidak ada reset/checkout/clean/restore; Tahap 4 dan UI penugasan lab tidak dikerjakan.

---

## 1. Ringkasan Hasil

| Aksi | Admin global | Petugas lab | Dosen | Mahasiswa |
|---|---|---|---|---|
| Ruangan: lihat daftar/detail | Ya | Ya (register baca, §3.5 plan) | Ya | Ya |
| Ruangan: buat | Ya | **403** | 403 | 403 |
| Ruangan: ubah | Semua ruangan | **Hanya lab ditugaskan (type `laboratorium`)** | 403 | 403 |
| Ruangan: hapus | Ya | **403** (termasuk lab sendiri) | 403 | 403 |
| Jadwal: lihat daftar/detail | Ya | Ya (read-only di luar lab tugas, §3.4 plan) | Ya | Ya |
| Jadwal: buat | Semua ruangan | Hanya lab ditugaskan (target room diverifikasi server) | 403 | 403 |
| Jadwal: ubah/hapus | Semua | Hanya jadwal pada lab ditugaskan; pindah ruangan hanya ke lab yang juga ditugaskan | 403 | 403 |
| Jadwal: tabrakan dengan jadwal lain | Ditolak (perilaku lama dipertahankan) | Ditolak | — | — |
| Jadwal: tabrakan dengan reservasi aktif (`pending`/`approved`) | **Baru: ditolak** | **Baru: ditolak** | — | — |

Guest tetap ditolak (redirect login; 401 untuk JSON). Pivot `lab_assignments` palsu pada dosen/mahasiswa tidak memberi hak apa pun.

### Keputusan kebijakan dosen yang didokumentasikan (tidak ditebak)

Instruksi Tahap 3 meminta dosen mengelola jadwal "sesuai aturan kepemilikan dan kebutuhan akademik yang sudah berlaku", sekaligus meminta bagian yang belum jelas didokumentasikan dan dihentikan daripada ditebak. Temuan audit:

- Matriks plan §3.4 menetapkan dosen **Tidak** untuk buat/ubah/hapus jadwal.
- Route jadwal sejak sebelum tahap ini sudah `role:admin` untuk semua mutasi; tidak ada aturan kepemilikan dosen (mis. `lecturer_id == user.id` boleh mengelola) di policy, controller, request, maupun test yang berlaku.
- Field `lecturer_id` pada jadwal adalah dosen pengajar mata kuliah, bukan pemilik/pengelola jadwal.

Karena itu **Tahap 3 tidak memberikan hak pengelolaan jadwal baru kepada dosen**. Perilaku yang dikunci test adalah penolakan yang berlaku saat ini, termasuk untuk jadwal yang `lecturer_id`-nya dosen itu sendiri. Bila kampus menginginkan dosen dapat mengelola jadwalnya sendiri, itu keputusan produk baru (perubahan §3.4 plan + policy berbasis kepemilikan) di luar Tahap 3.

---

## 2. Route yang Berubah (`routes/web.php`)

| Route | Middleware akhir | Catatan |
|---|---|---|
| `rooms.index`, `rooms.show` | `auth` group (tanpa role) | Baca semua pengguna login (seperti koreksi Stage 2) |
| `rooms.create`, `rooms.store` | `role:admin` + `global.admin` | Sebelumnya hanya `role:admin` |
| `rooms.edit`, `rooms.update` | `role:admin` | Tetap; keputusan per-ruangan oleh `RoomPolicy::update` |
| `rooms.destroy` | `role:admin` + `global.admin` | Dipisah dari grup edit/update; sebelumnya `role:admin` |
| `schedules.index`, `schedules.show` | `auth` group (tanpa role) | Baca semua pengguna login |
| `schedules.create/store/edit/update/destroy` | `role:admin` | Tidak berubah; scope ditegakkan policy + controller target-room |

Tidak ada route API/AJAX ruangan-jadwal; satu-satunya AJAX terkait adalah `reservations.room-lecturers` (baca jadwal untuk form reservasi, di luar cakupan dan tidak berubah).

## 3. Policy yang Berubah

### `RoomPolicy`
- `create`: `hasRole('admin')` → `isGlobalAdmin()`
- `delete`: `canManageLab($room)` → `isGlobalAdmin()` (petugas lab tidak lagi bisa menghapus lab tugasnya sendiri)
- `update`: tetap `canManageLab($room)` — admin global semua ruangan; petugas lab hanya ruangan `laboratorium` yang ditugaskan; dosen/mahasiswa selalu false
- `viewAny`/`view`: tetap `true` untuk pengguna login

### `SchedulePolicy`
- Tidak ada perubahan kode pada Tahap 3 (sudah diperbaiki pada Stage 1 sesuai §8 plan): `create` = role admin (target room diverifikasi controller), `update`/`delete` = `canManageRoomId($schedule->room_id)`, `viewAny`/`view` = `true`. Jalur pivot non-admin sudah tidak ada.

## 4. Perubahan Controller & FormRequest

### `RoomController`
- `create()` sekarang memeriksa `can('create', Room)` (sebelumnya tidak ada pemeriksaan di method; hanya mengandalkan route).
- Sinkronisasi fasilitas pada `store()`/`update()` kini memakai `facility_ids` dari data **ter-validasi**, bukan input mentah request.
- `edit`/`update`/`destroy` tetap memeriksa policy per aksi.

### `StoreRoomRequest`
- `authorize()`: `hasRole('admin')` → `can('create', new Room)` (= admin global setelah perubahan policy).

### `UpdateRoomRequest`
- `authorize()`: `true` → `can('update', $room)` dari route model binding (defense-in-depth di belakang route `role:admin` + cek controller).
- Perbaikan validasi: rule unik `code` per gedung kini memakai `building_id` yang **dikirim** pada request, bukan `building_id` lama ruangan dari database. Sebelumnya memindahkan ruangan ke gedung lain yang sudah memiliki kode sama dapat lolos dari pengecekan unik yang benar.

### `StoreScheduleRequest` / `UpdateScheduleRequest`
- `authorize()`: `true` → `can('create', Schedule)` / `can('update', $schedule)` (defense-in-depth; otorisasi operasional tetap di policy + controller).

### `ScheduleController`
- Perilaku Stage 1 dipertahankan dan kini dilapisi FormRequest di atas: `store()` memverifikasi target room dengan `canManageRoomId()`, `update()` memverifikasi ruangan asal (policy) **dan** ruangan target, `create()`/`edit()` hanya menampilkan ruangan yang boleh dikelola aktor (petugas lab: lab ditugaskan saja), `destroy()` melalui policy.
- **Baru:** `store()` dan `update()` menolak jadwal yang bertabrakan dengan reservasi aktif (`pending`/`approved`) pada ruangan, hari yang sama, dan jam yang tumpang tindih dalam periode efektif jadwal (`reservationConflict()`), dengan pesan error `time` yang sama dengan konflik jadwal. Reservasi `cancelled`/`rejected`/`expired` tidak memblokir. Pencocokan hari memakai nomor hari ISO (`dayOfWeekIso`) agar tidak bergantung locale penamaan hari.
- Konflik antar-jadwal (perilaku lama) tidak berubah.

## 5. Validasi `building_id` / `facility_id` / `room_id`

- Ruangan: `building_id` wajib `exists:buildings,id`; `facility_ids.*` wajib `exists:facilities,id`. Petugas lab yang memanipulasi gedung/fasilitas tidak-ada pada update lab tugasnya mendapat error validasi dan data tidak berubah (test). Petugas lab tetap boleh memasang fasilitas master yang sudah ada pada lab tugasnya (sesuai catatan §3.7 plan) dan tidak dapat membuat master fasilitas (Stage 2).
- Petugas lab dapat mengubah field ruangan lab tugasnya termasuk `building_id`/`type` melalui form update — ruang lingkupnya tetap ruangan yang sama (id assignment tidak berubah). Mengubah `type` menjauh dari `laboratorium` justru menghilangkan hak kelola petugas lab pada update berikutnya (`canManageLab()` menolak non-lab untuk non-global); tidak ada jalur eskalasi dari sana.
- Jadwal: `room_id` pada create/update selalu diverifikasi ulang di server terhadap hak kelola ruangan target; manipulasi `room_id` ke lab lain/ruang kelas ditolak 403 dan data asal tidak berubah (test). Route model binding yang tidak ditemukan tetap 404 untuk admin yang lolos middleware; URL langsung tidak melewati policy.

## 6. Query Index, Dropdown, dan Blade

- Register ruangan/jadwal tetap dapat dibaca semua pengguna login sesuai matriks plan §3.4–3.5 (data referensi; konsisten dengan koreksi baca Gedung/Fasilitas Stage 2). Yang di-scope adalah **aksi dan dropdown mutasi**:
  - Tombol Tambah Ruangan/Jadwal dan Edit/Hapus per baris sudah digerbang `@can` di BladeIndex/Show — setelah perubahan policy, petugas lab tidak lagi melihat tombol Hapus ruangan dan hanya melihat Edit pada baris lab tugasnya. Terverifikasi test render.
  - Dropdown ruangan pada form buat/edit jadwal untuk petugas lab hanya berisi lab yang ditugaskan (perilaku Stage 1, kini terkunci test termasuk isi `viewData`).
- Navigasi tidak berubah pada Tahap 3: menu Ruangan/Jadwal tetap ada untuk role admin (global + petugas lab) karena keduanya memiliki hak baca dan sebagian mutasi; menu dosen/mahasiswa memang tidak memuat halaman kelola ini.

## 7. Test

Baru: `tests/Feature/AuthorizationStage3RoomsSchedulesTest.php` — 13 tests, 226 assertions:

1. Middleware route ruangan/jadwal sesuai pembagian Tahap 3 (termasuk read route tanpa `global.admin`).
2. Admin global CRUD semua ruangan (termasuk sync fasilitas) dan jadwal (termasuk pindah ruangan).
3. Petugas lab update ruangan lab tugas (termasuk sync fasilitas), buat/ubah/hapus jadwal pada lab tugas, pindah jadwal antar-lab yang sama-sama ditugaskan.
4. Petugas lab ditolak buat ruangan (GET/POST/JSON), hapus ruangan (termasuk lab sendiri), update lab lain dan ruang kelas; data tidak berubah.
5. Manipulasi `building_id`/`facility_id` tidak valid ditolak validasi tanpa perubahan data; duplikat kode pada gedung tujuan ditolak.
6. Manipulasi `room_id` jadwal pada create/update (ke lab lain dan ruang kelas) ditolak; edit/hapus jadwal di luar scope ditolak; dropdown form jadwal hanya lab tugas.
7. Dosen & mahasiswa (termasuk pivot palsu): baca ruangan/jadwal 200, semua mutasi 403, assertion policy false.
8. Dosen pengajar pada jadwal (`lecturer_id` = dosen) tetap tidak dapat mengubahnya (keputusan didokumentasikan di §1).
9. Matriks policy ruangan/jadwal untuk keempat jenis aktor.
10. Halaman index/show: data baca tampil, kontrol mutasi hanya sesuai policy.
11. Jadwal tidak boleh menimpa reservasi aktif (`pending`/`approved`); reservasi `cancelled` tidak memblokir; update ke slot reservasi aktif ditolak tanpa mengubah data.
12. Guest redirect login pada read dan create/edit (401 JSON).
13. Model binding hilang = 404 untuk admin global; URL langsung edit terproteksi policy/middleware.

Diperbarui secara semantik (bukan sekadar agar lulus):
- `AuthorizationStage2GlobalOnlyTest::test_room_create_page_only_links_to_facility_create_for_global_admin` — petugas lab kini tidak dapat membuka halaman buat ruangan sama sekali pada Tahap 3 (403), bukan hanya kehilangan tautan fasilitas.

Test lama relevan tetap hijau tanpa perubahan asumsi lain: `RoomTest`, `ScheduleTest` (termasuk skenario petugas lab Stage 1).

## 8. Verifikasi

| Pemeriksaan | Hasil |
|---|---|
| `AuthorizationStage3RoomsSchedulesTest` | 13 tests, 226 assertions — passed |
| `RoomTest` + `ScheduleTest` | 40 tests, 88 assertions — passed |
| Stage 1 + Stage 2 (`AuthorizationFoundationTest`, `AuthorizationStage2GlobalOnlyTest`, `AuthorizationStage2ReadAccessTest`) | 25 tests, 397 assertions — passed |
| Full suite `php -d memory_limit=512M vendor/bin/phpunit` | **537 tests, 2850 assertions — passed** |
| `vendor/bin/pint --dirty --format agent` | Passed |
| `git diff --check` | Clean |

## 9. Risiko & Temuan Belum Selesai

1. **Keputusan dosen jadwal** (lihat §1): kepemilikan/pengelolaan jadwal oleh dosen pengajar tidak diimplementasikan dan tidak ditebak. Perlu keputusan produk eksplisit bila diinginkan; dampaknya menyentuh §3.4 plan, `SchedulePolicy`, routes, dan Blade.
2. **`lecturer_id` jadwal hanya divalidasi `exists:users,id`** (perilaku lama, tidak diubah Tahap 3): secara teknis aktor admin dapat mengisi `lecturer_id` akun non-dosen lewat request langsung, meskipun dropdown UI hanya menawarkan dosen. Memperketat ke role dosen adalah perubahan validasi terpisah di luar matriks Tahap 3.
3. **Area Tahap 4 belum disentuh:** route mutasi reservasi/laporan/pemeliharaan/kalender masih `role:admin` di level route (policy/scope operasionalnya adalah Tahap 4); petugas lab masih dapat membuka beberapa halaman operasional sesuai batas tahap.
4. **Register baca ruangan/jadwal sengaja tidak di-scope per lab petugas** sesuai matriks plan §3.4–3.5. Bila kampus berubah pikiran, scope baca petugas lab harus menjadi keputusan eksplisit tersendiri karena berdampak pada kalender dan pemilihan ruangan.
5. Residual lama tetap berlaku: akun seeder `petugaslab@uncok.ac.id` belum memiliki assignment sehingga masih admin global sampai Tahap 5.
