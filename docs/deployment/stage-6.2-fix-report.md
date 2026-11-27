# Laporan Akhir — STAGE 6.2: MANDATORY DEPLOYMENT FIXES

**Proyek:** UNCOK Room v1.0.0 (SIRU UC Palopo)  
**Tanggal:** 2026-11-15  
**Mode:** BUILD  

---

## 1. Ringkasan Eksekusi

Tiga perbaikan wajib dari Section 8 audit Stage 6.1 telah diselesaikan di lingkungan lokal:

| # | Item | Status |
|---|------|--------|
| 1 | `APP_TIMEZONE` di `.env.example` | ✅ PASS |
| 2 | Test automated untuk `ExpirePendingReservations` | ✅ PASS (3 test, 11 assertions) |
| 3 | Pin dependency constraints di `composer.json` | ✅ PASS (valid, lock warning only) |
| 4 | Verifikasi timezone production | ⬜ BLOCKED — WAITING FOR PRODUCTION SERVER |

---

## 2. Perubahan File

### 2.1 `.env.example`

**Baris ditambahkan:**
```dotenv
APP_TIMEZONE=Asia/Jakarta
```

Ditempatkan setelah `APP_LOCALE=en` pada blok konfigurasi aplikasi, sebelum `BCRYPT_ROUNDS`.

**Tidak mengubah `.env` lokal.**

### 2.2 `composer.json`

Sebelum:
```json
"bacon/bacon-qr-code": "*",
"barryvdh/laravel-dompdf": "*",
"maatwebsite/excel": "*"
```

Sesudah:
```json
"bacon/bacon-qr-code": "^3.1",
"barryvdh/laravel-dompdf": "^3.1",
"maatwebsite/excel": "^4.0"
```

**Alasan constraint:**
- `bacon/bacon-qr-code ^3.1`: Versi terkunci di `v3.1.1` — konsisten dengan major 3.x dan kompatibel PHP 8.4.
- `barryvdh/laravel-dompdf ^3.1`: Versi terkunci di `v3.1.2` — dompdf 3.x mendukung Laravel 11–13.
- `maatwebsite/excel ^4.0`: Versi terkunci di `4.0.6` — Excel package versi 4 adalah yang stabil untuk Laravel modern.

**Lock file status:** Warning `"lock file is not up to date"` — ini normal karena constraint diubah tanpa menjalankan `composer update`. Lock file tidak diubah sesuai instruksi untuk menjaga stabilitas versi yang sedang berjalan.

### 2.3 `tests/Feature/ExpirePendingReservationsTest.php` (baru)

3 test case:

| Test | Deskripsi | Hasil |
|------|-----------|-------|
| `test_pending_reservation_with_past_expire_at_becomes_expired` | Reservasi pending dengan `expire_at` kemarin → berubah jadi expired + log dibuat | ✅ PASS |
| `test_approved_reservation_not_expired_even_if_past_expire_at` | Reservasi approved dengan `expire_at` kemarin → tetap approved | ✅ PASS |
| `test_command_is_idempotent_and_does_not_duplicate_logs` | Command dijalankan dua kali → hanya 1 log `expired` tercipta, status tetap expired | ✅ PASS |

**Metodologi:**
- Menggunakan `RefreshDatabase` + `seed()` untuk isolasi database per-test.
- Factory `Room` dan `Reservation` digunakan dengan setup manual `expire_at = Carbon::yesterday()`.
- `Artisan::call('reservations:expire-pending')` memanggil command langsung dalam konteks testing.
- Log count diperiksa sebelum dan sesudah call untuk validasi idempotency.

### 2.4 `docs/deployment/production-checklist.md`

Ditambahkan subsection **C.1 Verifikasi Timezone** sebelum subsection C (Optimasi Cache Production). Isinya 5 langkah verifikasi:

1. Verifikasi `config("app.timezone")` == `Asia/Jakarta`
2. Verifikasi scheduler timezone (`schedule:list`)
3. Verifikasi `Carbon::now()` vs database timestamp (`expire_at`)
4. Simulasi manual command expiry (catatan output log)
5. Review audit trail di `reservation_logs`

Diakhiri catatan **BLOCKED — WAITING FOR PRODUCTION SERVER** bahwa verifikasi penuh hanya dapat dilakukan setelah server tersedia.

---

## 3. Root Cause & Bug Analysis

**Tidak ditemukan bug baru** selama implementasi test.

Implementasi asli `ExpirePendingReservations.php` sudah tepat:
- Menggunakan `lockForUpdate()` untuk mencegah race condition
- Pengecekan `$reservation->status === 'pending'` sebelum update
- Pengecekan `! $reservation->expire_at || $reservation->expire_at->isFuture()` sebagai safety net kedua
- `DB::afterCommit()` memastikan notifikasi hanya dikirim setelah transaction commit sukses
- Idempotency terjamin karena query awal hanya mencari `WHERE status = 'pending'`

**Satu temuan minor** (bukan bug): Factory `ReservationFactory` secara default meng-generate `expire_at => null`. Semua 3 test case harus set `expire_at` secara eksplisit ke masa lalu — ini perilaku yang diharapkan karena factory tidak perlu meniru kebijakan expiry 7 hari yang diterapkan di controller.

---

## 4. Hasil Regression Testing

| Tes | Output | Status |
|-----|--------|--------|
| `php vendor/bin/phpunit --testsuite Feature` | **153 tests, 151 passed, 2 skipped**, 415 assertions | ✅ PASS |
| `vendor/bin/pint --test` | No errors | ✅ PASS |
| `npm run build` | Built successfully, manifest OK | ✅ PASS |
| `composer check-platform-reqs` | All 23 extensions success, PHP 8.4.26 | ✅ PASS |
| `composer validate --no-check-lock` | JSON valid, lock file warning (expected) | ✅ PASS (exit 0) |

**Catatan skipped (2):** `DoubleBookingConcurrentTest` — requires MySQL `mysql_test` connection yang tidak tersedia di environment SQLite lokal. Ini sudah tercatat sebagai NOT VERIFIED di audit Stage 6.1.

---

## 5. Temuan Berdasarkan Severity

| Severity | Item | Deskripsi |
|----------|------|-----------|
| 🔴 CRITICAL | — | Tidak ada |
| 🟡 HIGH | — | Tidak ada |
| 🟠 MEDIUM | `composer.lock` out of sync | Warning normal akibat constraint change tanpa `composer update`. Tidak mengganggu karena vendor sudah terinstal dengan versi yang sama. |
| 🟢 LOW | Verifikasi timezone production | Belum bisa dieksekusi — menunggu server staging. Prosedur sudah didokumentasikan. |

---

## 6. Status Setiap Item Section 8 Audit (Stage 6.1)

| # | Item | Status | Keterangan |
|---|------|--------|------------|
| 1 | Tambahkan `APP_TIMEZONE` ke `.env.example` | ✅ **PASS** | Baris ditambahkan, posisi sesuai. |
| 2 | Tambah test `ExpirePendingReservations` | ✅ **PASS** | 3 test case ditulis, semua passing. |
| 3 | Pin dependency constraints | ✅ **PASS** | Constraints diperketat di `composer.json`. Lock file warning wajar. |
| 4 | Verifikasi timezone consistency di production | ⬜ **BLOCKED** | Prosedur dokumentasi sudah ada, eksekusi menunggu server staging. |

---

## 7. Daftar Kebutuhan yang Masih Menunggu Konfirmasi (NEEDS CONFIRMATION)

Sama seperti Stage 6.1, 7 item belum terselesani:

| # | Item | Status Setelah 6.2 |
|---|------|---------------------|
| 1 | Domain staging/production URL | ❌ NEEDS CONFIRMATION |
| 2 | IP/host database server | ❌ NEEDS CONFIRMATION |
| 3 | Kredensial user database | ❌ NEEDS CONFIRMATION |
| 4 | SMTP kampus (host, port, credential) | ❌ NEEDS CONFIRMATION |
| 5 | Kebijakan expiry 7 hari dikonfirmasi kampus? | ❌ NEEDS CONFIRMATION |
| 6 | Apakah queue worker diperlukan atau sync cukup? | ❌ NEEDS CONFIRMATION |
| 7 | Versi pinned untuk 3 dependency | ✅ **SELESAI** (di-pin sekarang) |

---

## 8. Kesimpulan Deployment Readiness

| Aspek | Status |
|-------|--------|
| Source code siap deploy | ✅ READY |
| Frontend assets build | ✅ READY |
| Migration aman (tanpa fresh) | ✅ READY |
| Test suite clean | ✅ READY (151/153 passed, 2 skipped due to MySQL unavail) |
| Code format clean | ✅ READY |
| Rate limiting login verified | ✅ READY |
| Timezone konsisten (dev) | ✅ READY |
| Dokumentasi deployment lengkap | ✅ READY (9 dokumen) |
| Smoke test guide tersedia | ✅ READY |
| Dependency constraints stable | ✅ READY (dipin) |
| SMTP configured | ❌ BLOCKED (#4 NEEDS CONFIRMATION) |
| Database host known | ❌ BLOCKED (#2 NEEDS CONFIRMATION) |
| Domain known | ❌ BLOCKED (#1 NEEDS CONFIRMATION) |
| Verifikasi timezone production | ⬜ BLOCKED — WAITING FOR PRODUCTION SERVER |

**STATUS FINAL: LOCAL PREPARATION COMPLETE — AWAITING EXTERNAL CONFIRMATIONS**

Semua pekerjaan lokal Stage 6.2 telah selesai. Deployment ke server aktual tetap terhambat oleh kebutuhan konfirmasi domain, host database, dan SMTP dari admin infrastruktur kampus.

---

## 9. Rekomendasi Lanjutan

Sebelum melanjutkan ke BUILD mode deployment:
1. Dapatkan konfirmasi domain staging dari IT kampus
2. Pastikan database MySQL staging siap (create database + user khusus)
3. Dapatkan kredensial SMTP jika notifikasi email diperlukan
4. Konfirmasi kebijakan expiry 7 hari untuk pending reservation
5. Jalankan seluruh smoke test checklist setelah deploy
