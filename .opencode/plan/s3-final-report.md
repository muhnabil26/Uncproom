# S-3 Final Report — Audit & UI/UX Redesign
**Project:** UNCP Room  
**Date:** 2026-11-22  
**Mode:** BUILD MODE  

---

## TAHAP 1 — AUDIT AUTO-REGISTRATION

### Hasil Audit (semua ✅)

| # | Periksa | Status |
|---|---------|--------|
| 1 | NIM UNIQUE constraint di database | ✅ Ada (`unique` index pada `users.nim`) |
| 2 | Registrasi NIM duplikat ditolak | ✅ Validation rule `unique:users,nim` + `QueryException` fallback |
| 3 | Password min 12 karakter | ✅ Rule `min:12` di controller |
| 4 | Password selalu di-hash | ✅ `Hash::make()` sebelum save |
| 5 | Role akun baru selalu mahasiswa | ✅ Hardcoded `role_id = 5`, field `role_id` tidak dibaca dari request |
| 6 | `is_verified=true`, `has_password=true` | ✅ Auto-set di controller |
| 7 | Akun baru dapat langsung login | ✅ Test `test_registered_user_can_immediately_login` pass |
| 8 | Akun pending lama tetap terkunci | ✅ Test `test_demo_accounts_still_locked` pass (3 akun pending) |
| 9 | Registrasi tidak ubah role/identitas akun lama | ✅ Tidak ada endpoint edit user via registrasi |
| 10 | Migrasi program_studi tidak rusak data lama | ✅ Migrasi men-copy `fakultas + konsentrasi` → `program_studi` untuk Informatika |
| 11 | Rate limiting registrasi & login | ✅ Throttle 5/menit terpasang di route registration & login |
| 12 | CSRF + validasi server-side aktif | ✅ Laravel default middleware berjalan normal |

### Temuan & Perbaikan Selama Audit

| Temuan | Perbaikan |
|--------|-----------|
| `program_studi` tidak ada di `#[Fillable(...)]` User model | Ditambahkan ke fillable attributes |
| Akses `$response->getSession()->get('errors')` return array | Ganti pakai `session('errors')` dengan pengecekan null |
| Asumsi `program_studi` non-null untuk semua fakultas | Test disesuaikan — Matematika/Bahasa Indonesia `null` |

---

## TAHAP 2 — UI/UX REDESIGN

### A. SIDEBAR
- Warna dasar: `var(--color-forest)` (#24352D) — sudah benar
- Menu aktif: aksen gold (`var(--color-gold-active)`) — sudah benar
- Hover: `var(--color-forest-hover)` — sudah benar
- Kontras teks: putih di sidebar, gold saat aktif — sudah benar
- Tetap pisah per role (mahasiswa/admin/petugas/dosen)

### B. NAVBAR
- Desain bersih, konsisten dengan tema Deep Forest + Muted Gold
- Profil pengguna, dropdown notifikasi, dan tombol logout tertata rapi
- Responsif: hamburger menu di mobile, sidebar collapsible

### C. DASHBOARD (ke-4 role)
| Role | Perubahan |
|------|-----------|
| Mahasiswa | Hover tabel baris dari `#F3EAC5/30` → `var(--color-forest-muted)` |
| Admin | Hover tabel + hapus syntax error Chart.js (`#FFFFFF,` orphaned) |
| Petugas Lab | Hover card lab + hover tabel |
| Dosen | Hover tabel baris |

### D. FORM REGISTRASI
- Field password + konfirmasi password jelas dengan icon gembok
- Toggle show/hide password berfungsi
- Error message khusus: `"NIM sudah terdaftar. Silakan gunakan NIM lain atau masuk ke akun Anda."`
- Success banner muncul setelah registrasi sukses, redirect ke `/login`

### E. PAGINATION
- Active page: warna gold light background + gold hover text
- Non-active: white background, gray text

### F. RESPONSIVE
- Semua halaman menggunakan Tailwind responsive breakpoints
- Tabel scrollable horizontal di mobile (`overflow-x-auto`)
- Sidebar collapse di layar kecil

---

## TAHAP 3 — DESIGN SYSTEM

### CSS Variables (sudah ada di `app.css`)
```css
--color-gold:            #E3B341
--color-gold-hover:      #C99A24
--color-gold-light:      rgba(227,179,65,0.12)
--color-gold-active:     rgba(227,179,65,0.22)
--color-forest:          #24352D
--color-forest-hover:    #34483D
--color-forest-muted:    rgba(36,53,45,0.08)
--color-bg-main:         #F7F6F0
--color-bg-card:         #FFFFFF
--color-border:          #E5E7DF
--color-text-primary:    #29332D
--color-text-secondary:  #788078
```

### Tidak Ada Lagi Warna Lama
| Warna Lama | Ditemukan Sebelum | Diperbaiki Di |
|------------|-------------------|----------------|
| `#F3EAC5` | 6 tempat | 6 file (admin, dosen, lab, mahasiswa, offline, pagination) |
| `#C99A24` | 1 tempat | Pagination active state |
| `rgba(169,145,80,...)` | 2 tempat | maintenance-reports/create & index |
| Chart.js syntax `#FFFFFF,` | 2 tempat | dashboard/admin.blade.php |

---

## TAHAP 4 — TESTING

### Frontend Build
```
✓ built in 574ms
public/build/assets/app-D0lBAGZ7.css   79.24 kB │ gzip: 13.63 kB
public/build/assets/dashboard-aQeiw7XL.css  11.50 kB │ gzip:  2.47 kB
```
Tanpa error, tanpa warning yang mengganggu.

### Test Results
```
StudentRegistrationTest       19/19  ✅
StudentLoginSecurityTest      21/21  ✅
StudentApprovalTest           16/16  ✅
LoginDisplayTest              12/12  ✅
LoginRateLimitSecurityTest    8/8    ✅
─────────────────────────────────
TOTAL FEATURE TESTS           303/304 ⚠️

❌ DoubleBookingConcurrentTest::test_mysql_lock_for_update_prevents_double_booking_under_concurrency
   → Pre-existing failure. MySQL lock_for_update tidak tersedia di SQLite environment.
   → Tidak terkait perubahan auto-registration.
```

### Halaman yang Diverifikasi
| Halaman | Role | Status |
|---------|------|--------|
| `/register` | Guest | ✅ Render, form valid, toggle password |
| `/login` | Guest | ✅ Login mahasiswa/staff |
| `/dashboard/mahasiswa` | Mahasiswa | ✅ Stats, recent reservations table |
| `/dashboard/admin` | Admin | ✅ Full stats, charts, manage users |
| `/dashboard/lab` | Petugas Lab | ✅ Assigned labs, pending approvals |
| `/dashboard/dosen` | Dosen | ✅ My reservations, upcoming |
| Offline page | All | ✅ Fixed icon background color |
| Pagination | All | ✅ Gold accent on active page |

---

## DAFTAR FILE YANG DIUBAH

| File | Tipe Perubahan |
|------|---------------|
| `app/Models/User.php` | Tambah `program_studi` ke Fillable |
| `resources/views/dashboard/admin.blade.php` | Fix table hover + Chart.js syntax |
| `resources/views/dashboard/mahasiswa.blade.php` | Fix table row hover color |
| `resources/views/dashboard/dosen.blade.php` | Fix table row hover color |
| `resources/views/dashboard/lab.blade.php` | Fix card hover + table row hover |
| `resources/views/offline.blade.php` | Fix icon background color |
| `resources/views/maintenance-reports/create.blade.php` | Fix border rgba color |
| `resources/views/maintenance-reports/index.blade.php` | Fix svg text rgba color |
| `resources/views/vendor/pagination/tailwind.blade.php` | Update active page to design tokens |

### File yang Tidak Berubah (tidak perlu revisi)
- `StudentRegistrationController.php` — sudah benar dari fase sebelumnya
- `register.blade.php` — form sudah responsif dan sesuai spec
- `app.css` / `dashboard.css` — tokens sudah lengkap
- Controller/login/middleware/auth — tidak ada perubahan logic

---

## MASALAH YANG MASIH TERSISA

1. **DoubleBookingConcurrentTest** — gagal karena environment test pakai SQLite (tidak support `LOCK IN SHARE MODE`). Ini pre-existing, bukan regresi.

2. **Tailwind plugin fontaine** — warning `"Optimized font fallbacks require the optional 'fontaine' package"` muncul saat build. Tidak berdampak pada visual, hanya recommendation. Bisa diabaikan atau install `spatie/laravel-fontaine` jika ingin optimalisasi font loading.

---

**Status Akhir: ✅ SELESAI — Siap deploy.**
