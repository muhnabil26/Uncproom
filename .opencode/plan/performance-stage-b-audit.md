# Phase 4 Stage B — Audit & Rencana: Dashboard Aggregate + Unread Notification Layout

**Project:** UNCP Room · **Tanggal:** 2026-11-28 · **Branch:** `main` @ `e7c0180`
**Referensi:** `.opencode/plan/performance-audit-phase-4.md` (M-1, H-4, M-6) + `.opencode/plan/performance-stage-a.md` (index Stage A)
**Mode:** READ-ONLY audit — **tidak ada kode yang diubah** di tahap ini.

---

## 1. Kondisi Kode Saat Ini (Audit)

### 1.1 DashboardController — query agregasi berulang (M-1)

`app/Http/Controllers/DashboardController.php`:

| Dashboard | Query saat ini | Baris |
|---|---|---|
| **admin** | 8× `COUNT(*)` terpisah: `Building::count()`, `Room::count()`, `User::count()`, `Reservation::count()`, + 5× `where('status',…) ->count()` | 29-37 |
| **dosen / mahasiswa** | 6× `COUNT(*)` terpisah per user: total + 5 status (`where('user_id', …)`) | 98-103, 118-123 |
| **lab** (dead code, tak ter-dispatch) | `assignedLabs()` dipanggil **2×** (66, 90) + 4× `whereIn+status` count terpisah | 66-75, 90 |
| semua | `recentReservations` = 1 query + 2 eager (`with`) ✓ | 40-43, 106-110, 126-130 |
| admin | `roomUsage` = 1 query + 1 `withCount` ✓ | 45-48 |

**Catatan dead code:** `DashboardController::index()` (baris 18-23) hanya dispatch `admin / dosen / mahasiswa` → `labDashboard()` **tidak pernah dipanggil** (route tidak ada). Bukan bug yang diperbaiki di Stage B — hanya dibuat konsisten sekalian bila disentuh.

**Dampak:** 8 query ringan (admin) / 6 query (dosen-mahasiswa) per render dashboard. Saat data `reservations` besar, tiap `count()` = 1 scan terpisah (tak ada index `status` — disengaja Stage A). Total worst-case admin = 5 scan reservasi + 3 tabel kecil.

### 1.2 Layout — 3 query unread-notifikasi di SETIAP request terautentikasi (H-4)

Kedua layout dipakai di **semua** halaman (34 view):

| Layout | Panggilan | Baris |
|---|---|---|
| `layouts/app.blade.php` | `unreadNotifications()->count()` (badge sidebar) | 106 |
| `layouts/app.blade.php` | `unreadNotifications()->count()` (bell) + `take(5)->get()` (dropdown) | 140-141 |
| `layouts/dashboard.blade.php` | `unreadNotifications()->count()` (badge sidebar) | 114 |
| `layouts/dashboard.blade.php` | `unreadNotifications()->count()` (bell) + `take(5)->get()` (dropdown) | 155-156 |

**Dampak:** `count()` dipanggil **2× + `take(5)` 1×** per halaman = **3 query notifikasi per request** di seluruh aplikasi. `count()` pertama & kedua identik (duplicated work).

**Pemeriksaan JS:** layout **tidak** mem-poll `/notifications/unread-count` (tak ada `fetch/setInterval/axios` di layout; endpoint `web.php:125` terdaftar tapi tak dipanggil frontend — biarkan, bagian API surface).

### 1.3 NotificationController (konteks, tak diubah di Stage B)

- `index()` (baris 15-24): list paginasi + `count()` — 2 query, wajar (badge tab).
- `markAsRead()` JSON (baris 36) & `unreadCount()` (baris 61): 1 count per panggilan — endpoint on-demand, wajar.
- `markAllAsRead` N-UPDATE = temuan **M-3 → Stage E**, di luar Stage B.

## 2. Kompatibilitas dengan Index Stage A

| Query | Index terpakai | Catatan |
|---|---|---|
| unread `count()` / `take(5)` (`read_at IS NULL` per user) | `notifications_notifiable_type_notifiable_id_read_at_index` (3-kolom, Stage A) ✓ | EXPLAIN saat ini memilih prefix 2-kolom karena tabel kecil; index 3-kolom tersedia saat skala nyata |
| dashboard agregasi kondisional `reservations` | 1 scan (index `status` sengaja tidak dibuat di Stage A) | 1 scan vs 5-8 scan = win; tak perlu index baru |
| agregasi per user (`dosen/mahasiswa`) | `reservations_user_id_foreign` index ✓ | `WHERE user_id=?` pakai index; agregasi kondisional di atasnya |
| `latest()` recent-lists | `reservations_created_at_index` (Stage A) ✓ | |

**Kesimpulan: Stage B tidak butuh index baru** — semua query hasil optimasi sudah terlayani index Stage A + index FK yang ada.

## 3. Temuan N+1 / Query Berulang / Full Scan / Bottleneck

| ID | Lokasi | Temuan | Severity |
|---|---|---|---|
| B-1 | `layouts/app.blade.php:106,140-141` + `layouts/dashboard.blade.php:114,155-156` | 3 query notifikasi per request (count duplikat 2×) | **HIGH** |
| B-2 | `DashboardController.php:29-37` | 8 count terpisah (admin) — bisa jadi 4 query | **MEDIUM** |
| B-3 | `DashboardController.php:98-103, 118-123` | 6 count terpisah per user — bisa jadi 1 query | **MEDIUM** |
| B-4 | `DashboardController.php:66-75, 90` | `assignedLabs()` 2× + 4 count `whereIn` terpisah (dead code, tak ter-dispatch) | **LOW** |
| B-5 | view dashboard | Tidak ada N+1 — semua relasi view sudah eager di controller ✓ | — |
| B-6 | `ReservationController.php:43-45` (M-6) | Dropdown admin memuat seluruh `User` | out-of-scope Stage B (catatan; dipertimbangkan Stage E) |

## 4. Rencana Optimasi (tanpa perubahan kode)

### B-1 — Konsolidasi unread-notifikasi via View Composer (HIGH)

**Perubahan:**
1. `app/Providers/AppServiceProvider.php` `boot()`: daftarkan `View::composer(['layouts.app', 'layouts.dashboard'], …)` yang menghitung sekali per request:
   - `sharedUnreadCount = auth()->id() ? auth()->user()->unreadNotifications()->count() : 0`
   - `sharedRecentUnread = auth()->id() ? auth()->user()->unreadNotifications()->take(5)->get() : []`
   (guard `auth()->id()` agar aman bila layout dirender tanpa user).
2. `layouts/app.blade.php` + `layouts/dashboard.blade.php`: ganti 3 panggilan `auth()->user()->unreadNotifications()` dengan variabel composer (`sharedUnreadCount`, `sharedRecentUnread`). Nama variabel lama di blade (`$unc`, `$uc`, `$run`, `$uuc`, `$rune`) dipertahankan semantics-nya; markup **tidak diubah** (tanpa perubahan visual, sesuai audit accessibility).
3. `take(5)` tetap **tanpa `orderBy`** — menjaga perilaku tampilan dropdown identik dengan saat ini.

**Hasil:** 3 query → **2 query** per request (count 1× + recent 1×). Query count & recent tetap memakai index Stage A.

**Risiko:**
- Data: none (read-only).
- Authorization: none (composer hanya membaca notifikasi milik user aktif).
- Hasil tampilan: nilai badge & dropdown identik (sumber query sama, hanya dihitung 1× di shared).
- Regresi: composer global di 2 layout → verifikasi via full suite + test PWA/layout.

### B-2 — Agregasi dashboard admin menjadi 4 query (MEDIUM)

Ganti 6 count reservasi (baris 32-37) dengan **1 query agregasi kondisional**:
```php
$agg = Reservation::selectRaw(
    "COUNT(*) AS total,
     COALESCE(SUM(status = 'pending'), 0) AS pending,
     COALESCE(SUM(status = 'approved'), 0) AS approved,
     COALESCE(SUM(status = 'rejected'), 0) AS rejected,
     COALESCE(SUM(status = 'cancelled'), 0) AS cancelled,
     COALESCE(SUM(status = 'expired'), 0) AS expired"
)->first();
```
Total 4 query (buildings, rooms, users, reservasi-agg). `SUM(bool)` ≡ `COUNT WHERE status=…` untuk set data sama; `COALESCE` menangani tabel kosong (SUM→NULL). 1 scan menggantikan 6.

**Risiko:** hasil identik (terjamin test `DashboardStatisticsTest::test_admin_dashboard_shows_all_statistics` yang assert nilai exact); `status` enum tetap 5 nilai — bila enum bertambah, query agregasi harus diperbarui (ditulis di komentar). Authorization dispatch role tak berubah.

### B-3 — Agregasi dashboard dosen/mahasiswa menjadi 1 query (MEDIUM)

Pola sama dengan B-2 + `->where('user_id', $user->id)` (pakai index `user_id`). 6 query → 1.
**Risiko:** identik — test `test_dosen_dashboard…` / `test_mahasiswa_dashboard…` assert nilai exact + isolasi data antar-user (leak check) tetap berlaku.

### B-4 — Konsistensi labDashboard (LOW, opsional)

`$assignedLabs` dihitung 1× (pluck id), 4 count `whereIn` → 1 agregasi kondisional `whereIn room_id`. Karena method **tak ter-dispatch**, eksekusinya nol — dikerjakan hanya agar tidak jadi jebakan bila dispatch lab ditambahkan nanti. Bisa di-skip tanpa dampak.

### Yang TIDAK dikerjakan di Stage B
- `markAllAsRead` N-UPDATE (M-3) → Stage E.
- Caching dashboard TTL (O-1/F) — butuh keputusan `CACHE_STORE`; di luar Stage B.
- Dropdown user `ReservationController::index` (M-6) — fitur UX, Stage E.
- Index baru — tidak diperlukan (§2).

## 5. Risiko Perubahan (Ringkasan)

| Aspek | Risiko | Mitigasi |
|---|---|---|
| Data | none (semua read-only; tak ada write baru, tak ada perubahan schema) | — |
| Authorization | unchanged — dispatch role di `DashboardController::index` tak disentuh; composer hanya akses `auth()->user()` | test authorization dashboard existing |
| Akurasi perhitungan | `SUM(status=…)` vs `COUNT where` bisa berbeda hanya jika ada nilai status di luar 5 enum (mustahil: kolom enum) / tabel kosong (ditangani COALESCE) | test exact-value existing + COALESCE |
| Regresi UI | composer global di 2 layout | full suite + spot-check visual (markup tak berubah, hanya sumber variabel) |

## 6. Strategi Testing & Benchmark

**Regresi (wajib, sebelum commit Stage B):**
1. `DashboardStatisticsTest` (5 test, assert nilai stats exact) — menjaga akurasi agregasi.
2. `NotificationTest` + `PwaTest`/test layout (render halaman yang extends layout) — menjaga badge/dropdown.
3. Full suite 348/348.

**Test baru (ditambahkan, tidak menghapus test lama):**
- 1 test: render dashboard admin → assert **tidak ada** query `select count(*) from \`reservations\` where status` (cek via `$this->queries()` feature-test helper) → menjamin agregasi kondisional terpakai.
- 1 test: render halaman ber-layout (mis. `reservations.index` sebagai mahasiswa dengan 2 unread) → assert **tepat 2** query yang menyentuh tabel `notifications` (sebelum: 3).

**Benchmark sebelum/sesudah (skrip sementara, TIDAK di-commit):**
- Setup: seed pada DB dev MySQL (dalam transaksi yang di-rollback, tanpa persist data): `Reservation::factory()->count(500)`, notifikasi 200 untuk user test.
- Ukur: jumlah query (DB query log) + durasi request `route('dashboard')` untuk admin & mahasiswa, dan 1 halaman layout (mis. `rooms.index`).
- Bandingkan pre/post: admin dashboard 8→4 query reservasi; layout 3→2 query notifikasi; hitung total query per request turun.
- Catatan: dev machine MySQL — angka durasi indikatif, **query count** adalah metrik utama.

## 7. Rekomendasi Prioritas

| Prioritas | Item | Aksi |
|---|---|---|
| **HIGH** | B-1 | View composer `sharedUnreadCount`/`sharedRecentUnread` + layout pakai variabel shared (3→2 query di SETIAP request aplikasi) |
| **MEDIUM** | B-2 | Agregasi kondisional dashboard admin (8→4 query) |
| **MEDIUM** | B-3 | Agregasi kondisional dashboard dosen/mahasiswa (6→1 query) |
| **LOW** | B-4 | Konsistensi `labDashboard` (dead code) — opsional, boleh di-skip |

**Urutan eksekusi (bila disetujui):** B-1 → B-2/B-3 (satu commit controller) → test baru + benchmark → full suite → Pint → 1 commit per area (`perf(dashboard): …` dan `perf(notifications): …`).

## Status

Audit & rencana selesai — **kode belum diubah**, **commit belum dibuat**. Menunggu persetujuan untuk eksekusi Stage B.
