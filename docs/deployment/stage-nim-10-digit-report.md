# STAGE — NIM 10 DIGIT

**Tanggal:** 2026-11-15  
**Status:** ✅ COMPLETE  

---

## Perubahan

### Validasi Backend (LoginController)
```php
'nim' => ['required', 'string', 'regex:/^\d{10}$/', 'max:20'],
```
NIM wajib 10 digit angka, ditolak jika kurang/lebih atau mengandung huruf.

### Seeder (UserSeeder.php)
| Akun | NIM Lama | NIM Baru |
|------|----------|----------|
| Siti Nurhaliza | `2024001` | `2024000001` |
| Password hash | `Hash::make('password')` | `Hash::make('2024000001')` |

### Test (StudentLoginTest.php)
Semua NIM diupdate ke format 10 digit:
- Demo mahasiswa: `2024000001`
- Matematika test: `2023100000`
- Bahasa Indonesia test: `2023200000`
- SIG test: `2023300000`
- Multimedia test: `2023400000`
- RPL test: `2023500000`
- Wrong NIM: `9999999999`

Tambahkan 3 test baru validasi format NIM:
- `test_nim_must_be_exactly_10_digits` — tolak 7 digit
- `test_nim_too_short_rejected` — tolak terlalu pendek
- `test_nim_with_letters_rejected` — tolak mengandung huruf

### Tampilan Demo
Demo kredensial diperbarui ke NIM 10 digit:
```
siti.nur@uncok.ac.id — NIM: 2024000001, Prodi: Informatika, Konsentrasi: Web
```

---

## Hasil Pengujian

| Metric | Hasil |
|--------|-------|
| PHPUnit Feature Suite | ✅ **191 passed**, 555 assertions (+3 test baru) |
| Pint | ✅ PASS |
| npm run build | ✅ Success (327ms) |

---

## Contoh Penolakan

| Input NIM | Hasil | Error |
|-----------|-------|-------|
| `2024001` (7 digit) | ❌ Ditolak | nim harus tepat 10 digit angka |
| `A202400001` (ada huruf) | ❌ Ditolak | nim harus tepat 10 digit angka |
| `2024000001` (10 digit) | ✅ Diterima | lanjut verifikasi fakultas & konsentrasi |
