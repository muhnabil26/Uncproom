# STAGE — PROGRAM STUDI & KONSENTRASI MAHASISWA

**Tanggal:** 2026-11-15  
**Status:** ✅ COMPLETE  

---

## Ringkasan Perubahan

### 1. Database

| File | Operasi |
|------|---------|
| `database/migrations/2026_11_15_171159_add_konsentrasi_to_users_table.php` | **Baru** — tambahkan kolom `konsentrasi` nullable setelah `fakultas` |

Kolom baru di tabel `users`:
```sql
konsentrasi VARCHAR(50) NULL AFTER fakultas
```

Migration dijalankan (Batch 8): ✅

**Tidak ada data lama yang hilang.** Kolom `fakultas` tetap ada. Data eksisting mahasiswa (`siti.nur@uncok.ac.id`) diupdate oleh seeder baru.

---

### 2. Model

**File:** `app/Models/User.php`

Tambahkan `'konsentrasi'` ke attribute Fillable.

```php
#[Fillable(['name', 'email', 'password', 'role_id', 'phone', 'identity_number', 'is_active', 'nim', 'fakultas', 'konsentrasi'])]
```

---

### 3. Controller Login

**File:** `app/Http/Controllers/Auth/LoginController.php`

Perubahan pada `handleStudentLogin()`:

**Validasi baru:**
```php
'fakultas' => ['required', 'string', 'max:50'],
'password' => ['required'],
'konsentrasi' => ['nullable', 'string', 'max:50'],
```

**Logika verifikasi konsentrasi:**
1. Jika fakultas = 'Informatika': konsentrasi **wajib** diisi, harus cocok dengan data DB
2. Jika fakultas ≠ 'Informatika': konsentrasi **tidak boleh** diisi (anggap credentials salah jika terisi)
3. Rate limiting dan session management tetap sama

Staff login (email/password) **tidak berubah**.

---

### 4. Tampilan Form Login

**File:** `resources/views/auth/login.blade.php`

Perubahan tab Mahasiswa:

**Dropdown Program Studi (3 pilihan):**
- Matematika
- Bahasa Indonesia
- Informatika

**Dropdown Konsentrasi (muncul dinamis untuk Informatika):**
- SIG (Sistem Informasi Geografis)
- Multimedia
- Web
- RPL (Rekayasa Perangkat Lunak)

**Perilaku JavaScript:**
- `onFakultasChange(value)` dipanggil saat dropdown fakultas berubah
- Pilih "Informatika" → konsentrasi muncul + required
- Pilih program lain → konsentrasi tersembunyi + value dikosongkan
- State dipertahankan setelah submit gagal (old input)

**Demo akun diperbarui:**
- siti.nur@uncok.ac.id — NIM: 2024001, Prodi: Informatika, Konsentrasi: Web

---

### 5. Seeder

**File:** `database/seeders/UserSeeder.php`

Akun mahasiswa demo diperbarui:
```php
'fakultas' => 'Informatika',
'konsentrasi' => 'Web',
```

Sekarang juga termasuk akun demo tambahan yang dibuat via test helper (bukan seeder).

---

### 6. Pengujian

**Total:** 190 tests, 554 assertions, ✅全部 PASS

#### StudentLoginTest.php (27 tests) — diperbarui lengkap

| Test | Status |
|------|--------|
| Informatika + Web login | ✅ Pass |
| Matematika tanpa konsentrasi login | ✅ Pass |
| Bahasa Indonesia tanpa konsentrasi login | ✅ Pass |
| Informatika + SIG login | ✅ Pass |
| Informatika + Multimedia login | ✅ Pass |
| Informatika + RPL login | ✅ Pass |
| Remember me student | ✅ Pass |
| NIM kosong | ✅ Pass |
| Fakultas kosong | ✅ Pass |
| Password kosong | ✅ Pass |
| Informatika konsentrasi kosong | ✅ Pass |
| Non-Informatika dengan konsentrasi (tolak) | ✅ Pass |
| NIM salah | ✅ Pass |
| Fakultas salah | ✅ Pass |
| Password salah | ✅ Pass |
| Konsentrasi mismatch (Web vs RPL) | ✅ Pass |
| Non-mahasiswa pakai form NIM | ✅ Pass |
| Staff login email | ✅ Pass |
| Dosen login email | ✅ Pass |
| Petugas lab login email | ✅ Pass |
| Admin kampus login email | ✅ Pass |
| Rate limit 5x gagal | ✅ Pass |
| Rate limit cleared setelah sukses | ✅ Pass |
| Logout mahasiswa | ✅ Pass |
| Mahasiswa nonaktif tidak bisa login | ✅ Pass |

#### LoginDisplayTest.php (13 tests) — diperbarui

| Test | Status |
|------|--------|
| Halaman login load 200 | ✅ Pass |
| Tab navigation ada | ✅ Pass |
| Form staff fields | ✅ Pass |
| Form student fields (+ konsentrasi) | ✅ Pass |
| 3 program studi options | ✅ Pass |
| 4 konsentrasi options | ✅ Pass |
| Vanilla JS tabs | ✅ Pass |
| onFakultasChange JS ada | ✅ Pass |
| Buttons type="button" | ✅ Pass |
| Demo credentials environment gate | ✅ Pass |
| No Alpine x-show | ✅ Pass |
| CSS hidden class initial state | ✅ Pass |

---

### 7. Artefak Build

| Metric | Hasil |
|--------|-------|
| PHPUnit Feature Suite | ✅ **190 passed**, 554 assertions |
| Pint formatting | ✅ PASS |
| npm run build | ✅ Success (462ms) |

---

### 8. Batasan yang Dipertahankan

| Fitur | Status |
|-------|--------|
| Autentikasi dosen/staf (email+password) | ✅ Tidak berubah |
| Rate limiting (5x per menit) | ✅ Tetap |
| Role & middleware | ✅ Tidak berubah |
| Reservasi ruangan | ✅ Tidak berubah |
| QR verification | ✅ Tidak berubah |
| PWA Service Worker | ✅ Tidak berubah |
| Notifikasi database | ✅ Tidak berubah |
| Expiry policy pending reservation | ✅ Tidak berubah |
| migrate:fresh | ❌ Tidak dijalankan |
| Data pengguna dihapus | ❌ Tidak ada |

---

### 9. Catatan Migrasi Data

Mahasiswa eksisting dengan `fakultas='FKIP'` (seperti siti.nur) akan di-update otomatis oleh seeder menjadi `fakultas='Informatika', konsentrasi='Web'`. Untuk produksi, pastikan seeder dijalankan atau lakukan update manual:

```sql
UPDATE users SET fakultas = 'Informatika', konsentrasi = 'Web' WHERE nim = '2024001';
```

Akun mahasiswa lama lainnya perlu disesuaikan secara manual sesuai program studi dan konsentrasi yang benar.

---

**Status akhir: COMPLETE — siap staging.**
