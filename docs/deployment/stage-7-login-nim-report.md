# Laporan Akhir — STAGE 7: Login NIM + Fakultas untuk Mahasiswa

**Proyek:** UNCOK Room v1.0.0 (SIRU UC Palopo)  
**Tanggal:** 2026-11-15  
**Mode:** BUILD  

---

## 1. Ringkasan Eksekusi

Halaman login diperbarui menjadi dua metode autentikasi berdampingan tanpa mengubah arsitektur sistem yang sudah ada:

| Tab | Field | Target Pengguna | Metode Auth |
|-----|-------|-----------------|-------------|
| **Dosen & Staf** | Email + Password | Super Admin, Admin Kampus, Petugas Lab, Dosen | `Auth::attempt(['email' => ..., 'password' => ...])` |
| **Mahasiswa** | NIM + Fakultas + Password | Mahasiswa | Query by NIM → cek role `mahasiswa` → cek fakultas cocok → `Auth::attempt(['id' => ..., 'password' => ...])` |

Rate limiting tetap aktif di kedua jalur dengan key gabungan `(NIM|email)` + IP. Demo credentials hanya tampil di environment `local/development`.

---

## 2. File yang Dibuat dan Dimodifikasi

### File Baru

| File | Tujuan |
|------|--------|
| `database/migrations/2026_11_15_145639_add_nim_and_fakultas_to_users_table.php` | Tambah kolom `nim` (nullable unique) dan `fakultas` (nullable string) ke tabel users |
| `tests/Feature/StudentLoginTest.php` | 17 test case untuk login mahasiswa |

### File Dimodifikasi

| File | Perubahan |
|------|-----------|
| `app/Http/Controllers/Auth/LoginController.php` | Dua method handler (`handleStudentLogin`, `handleStaffLogin`), rate limiter key unified, ValidationException dilepas sebelum counting rate limit |
| `app/Models/User.php` | Tambah `nim`, `fakultas` ke `#[Fillable]`, tambah method accessornya |
| `resources/views/auth/login.blade.php` | Tab switching Alpine.js, form NIM+Fakultas+Password untuk mahasiswa, form Email+Password untuk staf/dosen, demo hanya tampilkan di local/development |
| `database/seeders/UserSeeder.php` | Tambah `nim='2024001'` dan `fakultas='FKIP'` pada user Siti Nur (mahasiswa) |

### File Tidak Diubah

- `.env` — tetap utuh
- `.env.example` — tetap utuh
- `routes/web.php` — tetap menggunakan route yang sama
- Middleware auth/rate-limit/role — tidak diubah
- Dashboard, reservation, QR, PWA, notification — tidak disentuh

---

## 3. Perubahan Struktur Database

### Migration Baru

```sql
ALTER TABLE users
    ADD COLUMN nim VARCHAR(255) NULL UNIQUE AFTER identity_number,
    ADD COLUMN fakultas VARCHAR(100) NULL AFTER nim;
```

**Hasil eksekusi:** ✅ Berhasil (27ms di SQLite lokal).

### Data Existing

- Kolom baru `nullable` → tidak merusak data yang sudah ada.
- User seeder `siti.nur@uncok.ac.id` diisi `nim = '2024001'`, `fakultas = 'FKIP'`.
- Akun non-mahasiswa (Super Admin, Admin Kampus, Petugas Lab, Dosen) memiliki `nim = null` dan `fakultas = null` secara default.

---

## 4. Cara Kerja Login Mahasiswa

1. User memasukkan **NIM**, memilih **Fakultas** dari dropdown, dan **Password**.
2. Controller mengecek `$request->has('nim')` → masuk ke `handleStudentLogin()`.
3. Validasi: semua field wajib, NIM max 20 karakter, fakultas max 100 karakter.
4. Query `User::where('nim', $nim)->first()` — jika tidak ketemu atau role bukan `mahasiswa` atau fakultas tidak cocok → gagal.
5. Jika ketemu, lakukan `Auth::attempt(['id' => $user->id, 'password' => $pw])`.
6. Cek `is_active` → jika nonaktif, logout + pesan error.
7. Session regenerate + clear rate limiter → redirect ke dashboard mahasiswa.

**Keamanan:**
- Rate limiting per `(NIM_normalized + IP)` — 5 kegagalan per menit.
- Error message tidak membocorkan apakah NIM terdaftar atau tidak.
- `ValidationException` ditangkap dan dilempar ulang — TIDAK hit rate limiter (validation failure ≠ brute force).

---

## 5. Cara Kerja Login Dosen dan Staf

Tetap menggunakan mekanisme lama: `Auth::attempt(['email' => ..., 'password' => ...])`.

Perubahan minimal:
- Rate limit key sekarang pakai `email` (sama seperti sebelumnya).
- Error key tetap `'email'` — kompatibel dengan semua test existing.
- Inactive account handling tetap sama.

---

## 6. Hasil Pengujian

| Tes | Jumlah | Result |
|-----|--------|--------|
| PHPUnit Feature Suite | 170 | **170 passed, 0 failed, 417 assertions** (~34 detik) |
| Pint | — | ✅ PASS |
| NPM Build | — | ✅ Built |

**Breakdown StudentLoginTest (17 test):**

| # | Test | Status |
|---|------|--------|
| 1 | Mahasiswa berhasil login NIM+fakultas+password | ✅ |
| 2 | Remember me berfungsi | ✅ |
| 3 | Validasi nim wajib | ✅ |
| 4 | Validasi fakultas wajib | ✅ |
| 5 | Validasi password wajib | ✅ |
| 6 | Gagal: NIM salah | ✅ |
| 7 | Gagal: fakultas tidak cocok | ✅ |
| 8 | Gagal: password salah | ✅ |
| 9 | Non-mahasiswa tidak bisa login via NIM | ✅ |
| 10 | Super Admin login email | ✅ |
| 11 | Admin Kampus login email | ✅ |
| 12 | Petugas Lab login email | ✅ |
| 13 | Dosen login email | ✅ |
| 14 | Rate limit blokir setelah 5× gagal | ✅ |
| 15 | Login sukses clear counter rate limit | ✅ |
| 16 | Logout berfungsi | ✅ |
| 17 | Mahasiswa nonaktif ditolak | ✅ |

Semua 151 test Fase 1–5 (termasuk 9 test rate limiting H1) tetap passing — tidak ada regresi.

---

## 7. Temuan Keamanan

| Aspek | Status | Keterangan |
|-------|--------|------------|
| CSRF protection | ✅ | `@csrf` di kedua form |
| Rate limiting | ✅ | Unified per NIM/email + IP, tidak bypassable |
| Session regeneration | ✅ | Setelah login sukses |
| Password hashing | ✅ | Laravel bcrypt/argon2 default |
| User enumeration | ✅ | Error generic "Kredensial tidak cocok" — tidak sebut NIM/email tidak ditemukan |
| Role check | ✅ | Hanya user with `role_id=mahasiswa` yang bisa login via NIM |
| Fakultas validation | ✅ | String equality check, case-sensitive |
| Demo credentials exposure | ✅ | Hanya di `APP_ENV=local,development` |
| Inactive account handling | ✅ | Logout + invalidate session, tidak count rate limit |

---

## 8. Hal yang Masih Membutuhkan Konfirmasi

| # | Item | Keterangan |
|---|------|------------|
| 1 | Daftar fakultas resmi UNCOK Palopo | Saat ini menggunakan daftar opsional (FKIP, FEB, FH, Faperta, FT, FIKES, FSy, FDK, FAI). Haruskah disesuaikan? |
| 2 | Migrasi NIM existing | Beberapa akun mahasiswa lama mungkin memiliki NIM di kolom `identity_number`. Perlu script migrasi? |
| 3 | Demo credentials di production | Harus dipastikan `APP_ENV` benar-benar `production` agar demo section tidak muncul. |

---

## 9. Cara Menguji Manual

### Login Mahasiswa
1. Buka `http://localhost:8000/login`
2. Klik tab **Mahasiswa**
3. Masukkan: NIM = `2024001`, Fakultas = `FKIP`, Password = `password`
4. Klik **Masuk sebagai Mahasiswa**
5. Harusnya redirect ke dashboard mahasiswa

### Login Dosen/Staf
1. Buka `http://localhost:8000/login`
2. Tab **Dosen & Staf** aktif secara default
3. Masukkan: Email = `admin@uncok.ac.id`, Password = `password`
4. Klik **Masuk**
5. Harusnya redirect ke dashboard admin

### Uji Kegagalan
- NIM salah: `0000000` + FKIP + `password` → error
- Fakultas salah: `2024001` + `FT` + `password` → error
- Password salah: `2024001` + `FKIP` + `wrong-password` → error
- 5× gagal berturut-turut → rate limited

---

## 10. Kesimpulan

Implementasi selesai tanpa mengganggu:
- Arsitektur aplikasi yang ada
- Sistem reservasi, QR, laporan, PWA, notifikasi
- Rate limiting yang sudah diperbaiki (H1)
- Semua 151 test Fase 1–5 + 17 test baru = 170 total,全部 pass

**Status: READY FOR REVIEW.**
