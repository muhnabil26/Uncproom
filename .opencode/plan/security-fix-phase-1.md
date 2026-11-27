# Security Fix Phase 1 — Laporan Eksekusi

**Project:** `D:\laragon\www\uncok` · **Tanggal:** 2026-11-28
**Ruang lingkup:** FIX 1 (SEC-1 CRITICAL), FIX 2 (SEC-2 MEDIUM), FIX 3 (Test Coverage)
**Mode:** Build — perubahan hanya pada file di bawah, tidak menyentuh fitur lain.

---

## 1. File yang Diubah

| File | Perubahan |
|---|---|
| `routes/web.php` | Group `maintenance-categories` kini `->middleware('role:admin')` (sebelumnya hanya komentar "admin only"). |
| `app/Http/Controllers/MaintenanceCategoryController.php` | Tambah helper privat `authorizeAdmin()` (`abort_unless(Auth::user()?->hasRole('admin'), 403, ...)`) + dipanggil di **6 method**: `index`, `create`, `store`, `edit`, `update`, `destroy`. Defense-in-depth. |
| `app/Models/User.php` | `scopePendingVerification()` dan `scopeRejected()` kini difilter `->whereHas('role', fn ($q) => $q->where('slug', 'mahasiswa'))`. Slug-based → aman di skema ID 1/2/3 (test) dan 1/4/5 (produksi). |
| `app/Http/Controllers/Admin/StudentVerificationController.php` | `approve()` dan `reject()` men-guard target: `if ($user->role?->slug !== 'mahasiswa') abort(403)` **sebelum** transaksi DB — password/status staff tak mungkin diubah. Pint juga membuang variabel `use()` yang tak terpakai. |
| `tests/Feature/MaintenanceCategoryTest.php` | **Baru** — 12 test (authorization × 4 profil, CRUD, validation, slug integrity). |
| `tests/Feature/StudentApprovalTest.php` | **Append 6 test** (queue filtering + proteksi password staff + regression approve). Test existing 16 tidak diubah/dihapus. |

Catatan: `vendor/bin/pint --dirty` tak bisa dijalankan (project belum git repo) — diganti `pint` eksplisit pada 6 file yang diubah. Hasil: hanya perapian style (quotes, import order), logika utuh.

## 2. Detail Perbaikan Keamanan

### SEC-1 — Maintenance categories (CRITICAL → FIXED)
- **Sebelum:** route tanpa middleware, controller tanpa authorization, tanpa policy → **setiap user yang login (mahasiswa/dosen) bisa CRUD kategori global**.
- **Sesudah:** dua lapis proteksi:
  1. Route: `role:admin` di group `maintenance-categories` (seluruh 6 endpoint terverifikasi via `route:list --verbose`).
  2. Controller: `authorizeAdmin()` di tiap method — tetap 403 meski middleware suatu saat dilepas.
- Tidak ada endpoint alternatif (grep seluruh project: satu-satunya akses ke `maintenance_categories` lewat group ini; tidak ada route API).

### SEC-2 — Antrean verifikasi (MEDIUM → FIXED)
- **Sebelum:** `pendingVerification()` = `whereNull('is_verified')` tanpa filter role → DB aktif menunjukkan **3 akun admin + 1 dosen** masuk antrean; `approve` menimpa password staff dengan temp password acak + paksa ganti.
- **Sesudah:**
  - Scope pending/rejected hanya mengembalikan **mahasiswa**.
  - `approve`/`reject` abort 403 bila target bukan mahasiswa, **sebelum** `DB::transaction` → proteksi password staff terjamin.
  - Alur approval mahasiswa tetap normal (regression test lulus): `is_verified=true`, `has_password`, `must_change_password`, `approved_by`, temp password di flash.

## 3. Test yang Ditambahkan

`MaintenanceCategoryTest` (12 test baru):
1. Guest → redirect login di semua 6 endpoint; data tidak berubah.
2. Dosen → 403 di semua 6 endpoint; tidak ada baris baru / tidak ada hapus.
3. Mahasiswa → 403 di semua 6 endpoint.
4. Admin → index/create/edit 200.
5. Admin store valid → redirect + DB has (`slug`, `is_active`).
6. Admin store default `is_active=true`.
7. Admin update → DB ter-update.
8. Admin destroy → DB missing.
9. Store tanpa `name` → error validation, DB tidak berubah.
10. `name` > 255 char → error.
11. Update nama duplikat → error, data lama aman.
12. Store nama duplikat → slug unik (`kipas`, `kipas-2`).

`StudentApprovalTest` (6 test baru):
1. Antrean pending hanya menampilkan mahasiswa (admin & dosen terkecuali).
2. Tab rejected hanya menampilkan mahasiswa.
3. Approve akun admin → **403**, password hash identik, status tak berubah.
4. Approve akun dosen → **403**, password hash identik.
5. Reject akun staff → **403**, `is_verified`/`rejection_reason`/password utuh.
6. Approve mahasiswa pending → tetap berjalan normal (regression).

## 4. Hasil Test

| Langkah | Hasil |
|---|---|
| `MaintenanceCategoryTest` | **12/12 passed** (54 assertions) |
| `StudentApprovalTest` | **22/22 passed** (67 assertions; 16 existing + 6 baru) |
| Pint (6 file) | clean |
| **Full suite** | **341/341 passed, 1027 assertions, 0 failed, 0 skipped** (baseline 323 + 18 baru) |

Tidak ada test existing yang dihapus, diubah, atau dimanipulasi.

## 5. Hasil Route Audit (`route:list --path=maintenance-categories --verbose`)

Semua 6 route: `web → auth → ensure.student.verified → must.change.password → role:admin` ✓

## 6. Perbandingan Sebelum / Sesudah

| Aspek | Sebelum | Sesudah |
|---|---|---|
| Akses kategori (mahasiswa/dosen) | 200 + bisa CRUD | **403** (middleware + controller) |
| Antrean verifikasi | 4 staff + mahasiswa | **hanya mahasiswa** |
| Approve/reject staff | mengubah password & status | **403 sebelum transaksi** |
| Test kategori | 0 | **12** |
| Test antrean/staff-protection | 0 | **6** |
| Total suite | 323 | **341 (semua hijau)** |

## 7. Masalah yang Masih Tersisa (di luar scope fase ini)

- **SEC-3 (LOW):** view `public.reservation.verify` tetap meneruskan model `$reservation` penuh ke pengunjung anonim pada cabang `invalid_status` — masih token-gated.
- **SEC-4 (LOW):** file sampah `*.bak` + `database/database.sqlite*` belum dihapus; `*.bak`, `cookies.txt`, `database/*.sqlite*` belum ada di `.gitignore`.
- **P3:** mojibake `â€“` di `ReportsController:142`; `aria-label` tombol ikon; count query dashboard; index komposit `reservations(room_id, reservation_date)`.
- **Scope:** "Pengaturan sistem" belum diimplementasikan; manajemen pengguna terbatas pada verifikasi mahasiswa.
- `routes/test.php` (route dev `/test-calendar`) tetap ada — tidak bersinggungan dengan kategori; pertimbangkan hapus sebelum rilis produksi.

**Status: SEC-1 & SEC-2 FIXED dan diverifikasi. Aplikasi lebih aman dari baseline. Tidak ada perubahan UI, DB, .env, atau middleware lain.**
