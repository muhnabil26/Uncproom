# STAGE — PASSWORD MAHASISWA = NIM

**Tanggal:** 2026-11-15  
**Status:** ✅ COMPLETE  

---

## Perubahan

### Form Login Mahasiswa
- Field **Password dihapus** dari tampilan
- Ditambah hidden input `password-student-hidden` yang auto-sync dari NIM via JS (`syncPassword()`)
- Saat submit, nilai NIM otomatis masuk sebagai `password` ke backend
- Demo kredensial: hanya NIM yang perlu dihafal

### Backend (LoginController)
- Validasi `password` dihapus dari rules student login
- `$password = $validated['nim']` → NIM menjadi credential autentikasi
- `Auth::attempt(['id' => $user->id, 'password' => $password])` tetap menggunakan Hasher Laravel

### Seeder
- Password mahasiswa demo (`siti.nur@uncok.ac.id`) di-hash dari NIM: `Hash::make('2024001')`
- Password semua user lain tetap `password`

### Test
- Semua assertion password diganti ke NIM masing-masing
- Helper `seedMathStudent()` / `seedBahasaStudent()` / `seedInformatikaStudent()` menggunakan `Hash::make($nim)`

---

## Hasil Pengujian

| Metric | Hasil |
|--------|-------|
| PHPUnit Feature Suite | ✅ **188 passed**, 546 assertions |
| Pint | ✅ PASS |
| npm run build | ✅ Success (583ms) |

---

## Flow Login Mahasiswa Sekarang

```
Input:  NIM → syncPassword() → hidden input password = NIM
        Program Studi (dropdown)
        Konsentrasi (hanya Informatika, wajib)
Submit → POST /login
Backend → find user by NIM → verify fakultas + konsentrasi
          → Auth::attempt(id=user_id, password=NIM)
          → NIM matches hashed NIM in DB ✓
          → Redirect dashboard
```

---

## Batasan Dipertahankan

| Fitur | Status |
|-------|--------|
| Staff/Dosen login (email+password) | ✅ Tidak berubah |
| Rate limiting | ✅ Tetap 5x/menit |
| Role & middleware | ✅ Tidak berubah |
| Reservasi/QR/PWA/Notifikasi | ✅ Tidak berubah |
| migrate:fresh | ❌ Tidak dijalankan |
