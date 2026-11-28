# Performance & Database Optimization — Phase 4 (Audit + Rencana)

**Project:** UNCP Room (`D:\laragon\www\uncok`) · Laravel + PHP 8.4.26 · Git branch `main` (baseline `398e615`)
**Tanggal:** 2026-11-28 · **Mode:** READ-ONLY audit — tidak ada perubahan kode/DB
**Baseline test:** 348/348 passed, 1051 assertions
**Metode:** pembacaan semua controller/model/layout/migration terkait, `information_schema.statistics` (indeks live MySQL), `EXPLAIN` query panas, grep pola N+1/duplikasi. Row count dev DB kecil (reservations=1, users=6) — dampak saat ini kecil; rekomendasi ditujukan untuk skala produksi.

---

## Ringkasan Temuan

| ID | Severity | Lokasi | Masalah |
|---|---|---|---|
| C-1 | CRITICAL | `reservations` (tanpa index) | Tidak ada index `reservation_date` — full scan di semua query berbasis tanggal |
| H-1 | HIGH | `CalendarController.php:68-70, 91-93, 118-120` | N+1 `Building::find()` per building_id (3 tempat) |
| H-2 | HIGH | `CalendarController.php:178-186` | Week view menjalankan 7× query Schedule identik |
| H-3 | HIGH | `ReportsController.php:74-76, 132-134` | Export PDF/Excel memuat SEMUA baris ke memori, tanpa limit/chunking |
| H-4 | HIGH | `layouts/app.blade.php:106,140-141` + `layouts/dashboard.blade.php:114,155-156` | 3 query `unreadNotifications` per halaman (dipakai di SETIAP request terautentikasi) |
| M-1 | MEDIUM | `DashboardController.php:28-38, 68-75, 97-124` | 6 count query terpisah per dashboard (18 total lintas varian) |
| M-2 | MEDIUM | `ReservationController.php:269, 295` | 2× `fresh()` (SELECT penuh) hanya untuk snapshot before/after |
| M-3 | MEDIUM | `NotificationController.php:45-46` | `markAllAsRead` = N baris UPDATE terpisah |
| M-4 | MEDIUM | `ExpirePendingReservations.php:37-41, 81` | Query kandidat tanpa index `expire_at` + `fresh()` per baris |
| M-5 | MEDIUM | `ReservationController.php:163-176` | 2 tulis (create + save) untuk satu reservasi baru |
| M-6 | MEDIUM | `ReservationController.php:43-45` | Dropdown admin memuat SELURUH pengguna di tiap halaman index |
| M-7 | MEDIUM | `reservations` (tanpa index `created_at`) | `latest()` di list utama = filesort saat data besar |
| L-1 | LOW | `QrCodeController.php:25,69`, `ReservationController.php:259` | Query ekstra `assignedLabs()->exists()` per aksi |
| L-2 | LOW | `reports/pdf/reservation_report.blade.php:81` | `$user->role` lazy-load saat export |
| L-3 | LOW | `MaintenanceReportController.php:59` | `->get()` di dalam closure `with()` (query terbuang) |
| L-4 | LOW | `Reservation.php:81,182`, `Room.php:99` | Helper konflik dead code (logika di-inline di controller) |
| L-5 | LOW | `schedules` | Tanpa index `day`/`is_active` (skala saat ini aman) |
| L-6 | LOW | scope `search()` semua model | LIKE `'%…%'` leading-wildcard (tak bisa pakai index) |
| O-1 | OPT | `app/` (keseluruhan) | Nol pemakaian `Cache::`; `CACHE_STORE=database` di `.env` |
| O-2 | OPT | migration baru | Batch index komposit (lihat Stage A) |
| O-3 | OPT | `ReservationController.php:184-212, 298-342` | Loop notifikasi = N insert (kecil, bisa di-batch) |

---

## Detail Temuan

### C-1 — CRITICAL — Tidak ada index pada `reservations.reservation_date`

**Lokasi / bukti:**
- Migration: `database/migrations/2026_01_03_000003_create_reservations_table.php:15` — kolom `reservation_date` dibuat tanpa index.
- Index live (MySQL): hanya `PRIMARY`, `room_id`, `user_id`, `verification_token` (unique).
- `EXPLAIN SELECT * FROM reservations WHERE reservation_date BETWEEN … AND status IN (…)`:
  `type: ALL, key: null` → **full scan** (`Using where`).
- Query yang terdampak:
  - `CalendarController::showMonth/showDay/showWeek` (baris 62, 84, 111) — `whereBetween/whereIn/whereDate` pada `reservation_date` → full scan di **halaman kalender**, halaman paling sering dibuka.
  - `ReservationController::store` (baris 149-153) — cek konflik per pembuatan reservasi (`whereDate` + range waktu).
  - `ReportsController::pdf/excel` (baris 58-62, 116-120) — filter rentang tanggal.
  - `Reservation::scopeDate`, `Room::hasConflict`, `Reservation::hasTimeConflict` — semua `whereDate`.

**Dampak:** O(n) terhadap `reservations` di setiap request kalender/export/cek-konflik. Saat produksi (ribu–puluhan ribu baris), kalender bulan + export admin = full table scan berulang.

**Solusi:** migration baru menambah:
1. Index komposit `(room_id, reservation_date)` — melayani cek konflik (room + tanggal) dan calendar per-ruangan.
2. Index tunggal `reservation_date` — melayani rentang tanggal tanpa filter ruangan (kalender, report).
Opsional: index `status` bila filter status sering dipakai tanpa tanggal.

**Risiko:** rendah. Tulis lebih lambat sedikit (amplifikasi kecil), migrasi `Schema::table` non-destruktif, reversible. Data tak berubah.
**Prioritas:** pengerjaan pertama (Stage A).

### H-1 — HIGH — N+1 `Building::find()` di CalendarController (3× duplikasi)

**Lokasi:**
- `app/Http/Controllers/CalendarController.php:68-70` (month), `91-93` (day), `118-120` (week):
```php
$buildings = Room::select('building_id')->distinct()->pluck('building_id')
    ->map(fn ($id) => Building::find($id))   // 1 query PER building
    ->filter();
```
**Dampak:** `1 + N` query per render kalender; code block sama di-copy 3×. N = jumlah gedung (sekarang kecil, tapi pola N+1 klasik).
**Solusi:** satu query: `Building::whereIn('id', $ids)->get()->keyBy('id')` lalu map. Ekstrak helper privat tunggal `getBuildingsForRooms(...)` untuk menghapus duplikasi 3×.
**Risiko:** rendah (hasil identik; `filter()` untuk null saat `building_id` null di-ganti `whereIn` yang otomatis menyingkirkan null).
**Prioritas:** Stage C.

### H-2 — HIGH — Week view: 7× query Schedule identik + 7× eager room

**Lokasi:** `CalendarController.php:178-186` — `getSchedulesForDateRange()` loop 7 tanggal × `getSchedulesForDate()` (baris 146-176), masing-masing menjalankan `Schedule::where('day', …)->with('room')`.
**Dampak:** 7 query Schedule + 7 query room eager untuk 1 halaman. Total minggu: 14 query yang bisa jadi 2.
**Solusi:** satu query `Schedule::whereIn('day', $dayNames)->where('is_active', true)->whereBetween(effective dates)->with('room:id,name,code')->get()` + `unique('id')`. Mapping hari (day-of-week) tetap dipertahankan.
**Risiko:** rendah–sedang — harus identik perilaku `unique('id')` dan range effective date. Butuh test regression kalender.
**Prioritas:** Stage C.

### H-3 — HIGH — Export PDF/Excel tanpa batas: semua baris ke memori

**Lokasi:** `ReportsController.php:74-76` (`pdf`) dan `132-134` (`excel`) — `$query->…->get()` tanpa limit, tanpa chunking; admin tanpa filter = seluruh tabel + eager `user`/`room.building`.
**Dampak:** memori & CPU linear tak terbatas terhadap dataset; DomPDF merender Blade satu-lembaran (O(n) HTML → risiko out-of-memory di range besar). Ini titik paling berisiko saat data membesar.
**Solusi:**
- Excel: ubah `ReservationExport` memakai `FromQuery` + `ByAllPages` (Maatwebsite Excel stream per halaman — tidak memuat semua baris sekaligus).
- PDF: tetap satu dokumen, tapi batasi/validasi range (mis. maks ±90 hari per export) ATAU chunk rendering per 500 baris. Keputusan product: pilih batas range.
- DRY: ekstrak method privat `applyFilters($query, $filters)` — kode filter di-`copy-paste` di `pdf()` dan `excel()` (baris 57-72 vs 116-130) — risiko drift perilaku.
**Risiko:** sedang — perilaku export berubah (streamed); format output harus identik. `escapeExcelValue` tetap dipertahankan.
**Prioritas:** Stage D.

### H-4 — HIGH — Query unread-notifikasi redundan di layout (SETIAP request)

**Lokasi:**
- `resources/views/layouts/app.blade.php:106` (`count()`), `140-141` (`count()` + `take(5)->get()`)
- `resources/views/layouts/dashboard.blade.php:114` (`count()`), `155-156` (`count()` + `take(5)->get()`)
**Dampak:** 3 SELECT notifikasi per halaman terautentikasi (badge sidebar + bell + recent-5). Tidak lazim per-request; `NotificationController::index` (baris 22) memanggil `count()` lagi di halaman notifikasi.
**Solusi:**
- Hitung sekali per request: view-composer / `View::share` dari middleware tipis, atau `withCount` + query recent-5 tunggal, lalu share ke layout.
- Gabungkan dua `count()` (badge sidebar & bell) menjadi satu variabel.
- Index: pertimbangkan komposit `(notifiable_type, notifiable_id, read_at)` pada `notifications` agar `read_at IS NULL` bisa di-serve dari index (EXPLAIN saat ini: pakai index notifiable lalu filter `Using where`).
**Risiko:** rendah–sedang — perubahan layout (ada test PWA/layout; regression visual harus dicek).
**Prioritas:** Stage B.

### M-1 — MEDIUM — Dashboard: 6 count query terpisah per varian (18 total)

**Lokasi:** `DashboardController.php`
- admin baris 28-38: 6× `count()` (total + 5 status)
- lab baris 68-75: 4× `whereIn+status count()` terpisah, `assignedLabs()` dipanggil 2× (baris 66 & 90)
- dosen/mahasiswa baris 97-124: 6× `count()` per user
**Dampak:** 4-6 query agregasi ringan per render dashboard ×3 varian. `EXPLAIN GROUP BY` = 1 scan tunggal vs 5-6 scan terpisah.
**Solusi:**
- Satu query `selectRaw('status, COUNT(*)')` per dashboard → array per status (admin + dosen/mahasiswa).
- Lab: `assignedLabs()` panggil 1× simpan collection; count via satu `groupBy status` dengan `whereIn room_id`.
- `total_buildings/total_rooms/total_users` (admin): kandidat cache TTL 60 detik (lihat O-1).
**Risiko:** rendah — angka harus identik; test statistik dashboard sudah ada (regression).
**Prioritas:** Stage B.

### M-2 — MEDIUM — `fresh()` ganda di `ReservationController::update`

**Lokasi:** `ReservationController.php:269` (`$before = $reservation->fresh()->toArray()`) dan `295` (`$after = …->fresh()->…`).
**Dampak:** 2 SELECT penuh + hydrasi model hanya untuk snapshot log.
**Solusi:** `$before = $reservation->toArray()` sebelum ubah; `$after = $reservation->toArray()` setelah `save()` (model in-memory sudah diperbarui). Tanpa mengubah isi snapshot.
**Risiko:** rendah–sedang — `toArray()` vs `fresh()->toArray()` bisa berbeda bila ada cast/boot hook (hook `updating` menulis `verification_token` saat approve — `toArray()` setelah `save()` tetap memuatnya karena model in-memory ter-update; verifikasi di test `StudentApprovalTest`/test log).
**Prioritas:** Stage E.

### M-3 — MEDIUM — `markAllAsRead` = N UPDATE

**Lokasi:** `NotificationController.php:45-46` — `$user->unreadNotifications->markAsRead()` (collection proxy → 1 UPDATE per notifikasi) dan JSON response baris 48-52.
**Dampak:** N baris UPDATE + N roundtrip; makin berat saat banyak unread.
**Solusi:** bulk: `Notification::whereNotifiable($user)->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()])` (1 statement).
**Risiko:** rendah — pastikan model `Notification` (database notification) tidak punya hook `updating` yang harus dipertahankan; test `markAllAsRead` eksisting tetap harus hijau.
**Prioritas:** Stage E.

### M-4 — MEDIUM — Expire-pending: tanpa index `expire_at` + `fresh()` per baris

**Lokasi:** `app/Console/Commands/ExpirePendingReservations.php:37-41` (kandidat query: `status='pending' AND expire_at <= now`, EXPLAIN = full scan), baris 81 (`$reservation->fresh()` per baris expired), baris 51-101 (N transaksi per-ID dengan `lockForUpdate`).
**Dampak:** cron tiap run = full scan; per baris expired: SELECT + UPDATE + INSERT log + extra SELECT `fresh()`.
**Solusi:**
- Index pada `reservations.expire_at` (atau komposit `(status, expire_at)`) — masuk Stage A.
- `fresh()` → `toArray()` in-memory (pola sama M-2).
- Loop per-ID + transaksi dipertahankan demi konsistensi konkurensi (jangan di-batch) — `lockForUpdate` sengaja.
**Risiko:** rendah.
**Prioritas:** Stage E (index-nya Stage A).

### M-5 — MEDIUM — Pembuatan reservasi = 2 tulis

**Lokasi:** `ReservationController.php:163-176` — `Reservation::create([...])` lalu set `expire_at` + `save()` → 2 INSERT/UPDATE.
**Solusi:** satukan: masukkan `expire_at => Carbon::now()->addDays(7)` ke array `create()` (tetap dalam transaksi + lockForUpdate yang ada).
**Risiko:** rendah — hook `updating` boot tidak terpicu lagi (status awal tetap `pending`; token tak dibuat saat create, hanya saat `updating` → identik perilaku).
**Prioritas:** Stage E.

### M-6 — MEDIUM — Dropdown admin memuat seluruh pengguna

**Lokasi:** `ReservationController.php:43-45` — `User::with('role')->orderBy('name')->get()` di setiap load `reservations.index` untuk admin.
**Dampak:** O(total user) + eager role per render index; akan membesar dengan jumlah mahasiswa.
**Solusi:** paginasi dropdown (search-as-you-type) atau cache daftar (O-1); minimal: limit + pencarian. Keputusan UX kecil.
**Risiko:** rendah–sedang (UX dropdown berubah bila di-paginate).
**Prioritas:** Stage B/E (opsional).

### M-7 — MEDIUM — `reservations.created_at` tanpa index (`latest()`)

**Lokasi:** `reservations` migration (kolom `timestamps()` tanpa index); dipakai `ReservationController::index` (baris 25 `->latest()`), `DashboardController` (41, 80, 87, 108, 128 `->latest()`).
**Dampak:** filesort pada list/dashboard saat data besar.
**Solusi:** index `created_at` (masuk Stage A).
**Risiko:** rendah.
**Prioritas:** Stage A.

### L-1 — LOW — Query `assignedLabs()->where('rooms.id', …)->exists()`

**Lokasi:** `QrCodeController.php:25, 69`, `ReservationController.php:259` (tiap `update`), `MaintenanceReport` `canBeModifiedBy` (via `canManageLab` — `User.php:75-82` selalu return false untuk non-admin, jadi check lab tak pernah jalan).
**Catatan anomali:** `User::canManageLab` mengabaikan relasi `assignedLabs` (hanya cek admin) — bukan masalah performa murni tapi kemungkinan bug logika lama; **jangan diubah di phase ini** (scope keamanan), hanya dicatat.
**Solusi:** cache hasil per-request bila diperlukan; tidak prioritas.
**Prioritas:** rendah / tunda.

### L-2 — LOW — Lazy-load `role` saat export PDF

**Lokasi:** `resources/views/reports/pdf/reservation_report.blade.php:81` — `$user->role?->name` → 1 SELECT role per export.
**Solusi:** eager `User::with('role')` di `ReportsController::pdf` sebelum render.
**Risiko:** rendah. **Prioritas:** Stage E (sekalian).

### L-3 — LOW — `->get()` di dalam closure `with()`

**Lokasi:** `MaintenanceReportController.php:59`:
```php
Building::with(['rooms' => fn ($q) => $q->where('is_active', true)->orderBy('name')->get()])
```
Closure `with()` tidak seharusnya mengembalikan koleksi; `->get()` memicu query penuh terbuang (constraint tetap diterapkan untuk eager-load).
**Solusi:** hapus `->get()` dari closure (constraint `where/orderBy` tetap bekerja).
**Risiko:** rendah. **Prioritas:** Stage E.

### L-4 — LOW — Dead code helper konflik

**Lokasi:** `Reservation::hasTimeConflict` (`Reservation.php:182-211`), `Reservation::isOverlappingWith` (`Reservation.php:81-108`), `Room::hasConflict` (`Room.php:99-130`) — **nol pemanggil** di `app/` (logika konflik di-inline di `ReservationController::store` baris 129-161 dan `ScheduleController::store/update`).
**Solusi:** candidate hapus setelah konfirmasi user (jangan dihapus diam-diam). Risiko: test mungkin memanggilnya — verifikasi test suite dulu.
**Prioritas:** tunda / hanya bila diminta.

### L-5 / L-6 — LOW — Catatan index & LIKE

- `schedules` tanpa index `day`/`is_active` — tabel kecil (dev: 0 baris); tambahkan index `is_active` hanya bila volume jadwal kuliah membesar.
- `scopeSearch` semua model pakai `LIKE '%…%'` — leading wildcard tak bisa pakai index; pada tabel kecil aman. Bila pencarian jadi penting di produksi, eval full-text index (MySQL 8 NGRAM untuk bahasa Indonesia) — out of scope.

### O-1 — OPT — Cache belum dipakai + `CACHE_STORE=database`

**Bukti:** grep `Cache::|remember(` di `app/` → **0 match**. `.env:40` `CACHE_STORE=database` → bila cache dipakai, setiap read/write cache = query DB (cache store database lambat vs file/redis).
**Peluang:**
- Dashboard stats (admin: buildings/rooms/users) — TTL 60 s.
- Dropdown buildings/rooms/roles/holidays — relatif statis.
- Unread-count badge (kombo dengan H-4) — TTL pendek 15-30 s + invalidasi saat notifikasi dibuat/ditandai dibaca.
**Risiko:** rendah–sedang — konsistensi data (stale read) harus dijelaskan di UI bila dipakai; jangan cache data sensitif per-user tanpa invalidasi.
**Catatan:** perubahan `CACHE_STORE` di `.env` = perubahan konfigurasi → **butuh persetujuan user**, bukan bagian default phase ini.
**Prioritas:** Stage F (setelah A-E), opsional.

### O-2 — OPT — Batch index (rangkuman Stage A)

Migration baru satu file:
1. `reservations`: komposit `(room_id, reservation_date)` + tunggal `reservation_date` + `created_at` + `expire_at` (atau komposit `(status, expire_at)`).
2. `notifications`: komposit `(notifiable_type, notifiable_id, read_at)` (index notifiable lama bisa dipertahankan atau digantikan).
3. `users`: `is_verified` (list verifikasi).
4. `maintenance_reports`: `created_at` (dipakai `createAtomic` `whereDate`).
Semua `Schema::table` aditif, reversible, tanpa mengubah data.

### O-3 — OPT — Loop notifikasi

`ReservationController.php:201-211` dan `321-330`, `MaintenanceReportController.php:96-105, 247-259`: loop `notify()` per admin/petugas = N INSERT (N kecil: jumlah admin/petugas). Batch insert via `Notification::create`/`insert` sekali mungkin lebih cepat — **low priority**, hanya bila admin/petugas banyak.
**Risiko:** sedang (perilaku `DB::afterCommit` + channel database harus dipertahankan identik).

---

## Peta Indeks — Kondisi Saat Ini (MySQL live) vs yang Disarankan

| Tabel | Index ada | Disarankan tambah |
|---|---|---|
| `reservations` | PK, `room_id`, `user_id`, `verification_token`(U) | `(room_id, reservation_date)`, `reservation_date`, `created_at`, `expire_at` |
| `notifications` | PK, `(notifiable_type, notifiable_id)` | `(notifiable_type, notifiable_id, read_at)` |
| `users` | PK, `email`(U), `nim`(U), `role_id` | `is_verified` |
| `maintenance_reports` | PK, FK ×3, `report_number`(U), `(status, priority)`, `assigned_to` | `created_at` |
| `schedules` | PK, `room_id`, `lecturer_id` | (tunda: `is_active`, `day`) |
| `rooms`, `buildings`, `lab_assignments` | cukup | — |

## Proteksi yang Dipertahankan

- Semua perubahan query (H-2, M-2, M-3, M-5) harus **identik hasil** secara perilaku — verifikasi dengan test suite 348 + test baru (query-count assertion via `DB::listen` / `Log` query log di test).
- `lockForUpdate`, transaksi, `afterCommit`, dan security fix Phase 1/2 **tidak disentuh**.
- Tidak ada perubahan skema data (hanya aditif index), tidak ada perubahan konfigurasi tanpa persetujuan.
- `User::canManageLab` (anomali logika, L-1) **tidak diubah** — dicatat saja.

## Rencana Pengerjaan Bertahap

| Stage | Isi | File utama | Estimasi kompleksitas | Durasi estimasi |
|---|---|---|---|---|
| **A** | Migration index (O-2): 1 file migration + EXPLAIN setelah & sebelum | `database/migrations/2026_…_add_performance_indexes.php` | **Rendah** (additif, reversible) | 0.5 hari |
| **B** | Konsolidasi agregasi dashboard (M-1) + unread-notifikasi layout (H-4) | `DashboardController`, 2 layout, (opsional `NotificationController`) | **Sedang** (regression layout + stat) | 1 hari |
| **C** | Kalender: hapus N+1 building (H-1) + 1 query schedule week (H-2) | `CalendarController` | **Rendah–Sedang** | 0.5 hari |
| **D** | Export: streamed Excel `FromQuery` + batas range PDF + DRY filter (H-3) | `ReportsController`, `ReservationExport` | **Sedang** | 1 hari |
| **E** | Mikro-optimize: `fresh()`→`toArray` (M-2, M-4), bulk `markAllAsRead` (M-3), single-insert reservasi (M-5), eager `role` PDF (L-2), fix closure `with` (L-3) | `ReservationController`, `NotificationController`, `ExpirePendingReservations`, `MaintenanceReportController` | **Rendah** | 0.5 hari |
| **F** | (Opsional, butuh persetujuan) Cache stats/dashboard (O-1), evaluasi `CACHE_STORE` produksi (file/redis), batch notifikasi (O-3) | baru | **Sedang** | 1-2 hari |

**Urutan tetap:** A → B/C (paralel) → D → E → F. Tiap stage: jalankan test target + full suite 348 (plus test query-count baru) + `pint` per-file + commit terpisah per stage (Git sudah ada sejak Phase 3).

**Tidak dikerjakan (di luar scope):** hapus dead code (L-4), index `schedules` (L-5), full-text search (L-6), perbaikan `canManageLab` (L-1, masalah logika → phase terpisah), perubahan `CACHE_STORE` `.env` (butuh persetujuan).

## Validasi per Temuan

| Temuan | Cara verifikasi pasca-fix |
|---|---|
| C-1, M-7 | `EXPLAIN` ulang query kalender/dashboard → `type: ref/range`, bukan `ALL` |
| H-1, H-2 | Test query-count kalender (assert jumlah query tetap via `DB::enableQueryLog`) |
| H-3 | Test export range besar (mis. 5000 factory row) — memori & durasi; format output identik |
| H-4 | Render dashboard layout — assert hanya 2 query notifikasi (recent-5 + count gabungan) |
| M-1 | Angka dashboard identik (test statistik eksisting) |
| M-2/M-4 | Snapshot `reservation_logs` identik (test approval flow) |
| M-3 | `markAllAsRead` → assert semua baris `read_at` terisi + jumlah statement (query log = 1 UPDATE) |
| M-5 | Test reservasi baru: 1 INSERT (query log), `expire_at` terisi |

## Status

Audit selesai — **tidak ada perubahan dibuat**. Menunggu persetujuan untuk eksekusi (switch agent implementasi). Mulai dari Stage A bila disetujui.
