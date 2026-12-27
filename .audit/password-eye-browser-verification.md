# UNCP Room — Verifikasi Browser Nyata Fitur Eye Show/Hide Password

Tanggal: 2026-12-05
Implementasi yang diuji: `.audit/password-eye-fixes.md`
Metode: Chrome headless (`C:\Program Files\Google\Chrome\Application\chrome.exe`) dan Edge headless (`C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe`) dikontrol via Chrome DevTools Protocol dari skrip Node di folder temp (`eye-verify.js`, `eye-overlay-probe.js`). Klik dilakukan dengan event mouse koordinat nyata (`Input.dispatchMouseEvent`), bukan pemanggilan `.click()` JS pada tombol eye. Profil browser khusus verifikasi, origin `http://uncok.test`.

Tidak ada perubahan database, migration, route, middleware, validasi, hashing, atau kode aplikasi pada verifikasi ini. Tidak ada commit/push.

## URL halaman yang benar-benar diuji

- Login: `/login`
- Register: `/auth/register` (route `auth.register`; `/register` adalah 404 — run awal harness membuktikannya, bukan bug aplikasi)
- Change-password: `/auth/change-password` (route `auth.change-password.edit`; `/change-password` adalah 404)

Halaman change-password diakses setelah login sebagai admin seed (`adminuncp@gmail.com`) karena DB dev tidak memiliki user berflag `must_change_password` (query read-only `SELECT ... WHERE must_change_password = 1` menghasilkan `[]`), dan `ChangePasswordController::edit()` tidak memiliki guard flag. Markup dan JS halaman identik untuk semua pengguna; hanya sesi yang berbeda. Login admin terverifikasi berhasil (redirect `/dashboard`, judul "Dashboard Admin — Dashboard"). TIDAK ada perubahan DB/data pengguna — hanya sesi browser biasa.

## Hasil per field (klik dua arah, kedua browser)

Skenario per field: state awal `type="password"`, `aria-pressed="false"`, label "Tampilkan password", ikon eye-open terlihat → klik eye → `type="text"`, `aria-pressed="true"`, label "Sembunyikan password", ikon eye-closed terlihat → klik lagi → kembali `type="password"`, `aria-pressed="false"`, label "Tampilkan password", eye-open terlihat. Field lain diverifikasi tidak berubah setelah klik pertama.

### Chrome — 30/30 pemeriksaan lolos

| Halaman | Field | Awal terlihat | Klik 1 (text/pressed/label) | Field lain tetap | Klik 2 kembali |
|---|---|---|---|---|---|
| Login | `password-staff` | PASS | PASS | PASS | PASS |
| Login | `password-student` | PASS | PASS | PASS | PASS |
| Register | `password` | PASS | PASS | PASS | PASS |
| Register | `password_confirmation` | PASS | PASS | PASS | PASS |
| Change-password | `password` | PASS | PASS | PASS | PASS |
| Change-password | `password_confirmation` | PASS | PASS | PASS | PASS |

Tambahan Chrome: tab login staf↔mahasiswa berfungsi dua arah (PASS), indikator kekuatan password pada register berfungsi — mengetik `KuatBange7!x` menghasilkan label "Kuat", `opacity 1`, bar `width 100%` (PASS), responsif 375px: tombol eye terlihat dan tetap toggle (PASS).

### Edge — 30/30 pemeriksaan lolos

Hasil identik dengan Chrome untuk seluruh enam field, tab, strength, dan responsif. `exceptions: 0`, `consoleErrors: 0`, `networkBad: 0` pada kedua browser.

## Catatan kegagalan harness pada run awal (bukan bug aplikasi)

1. Run pertama memakai URL salah `/register` dan `/change-password` → 404 asli dari Laravel. Diperbaiki ke URL route yang benar; hasil di atas dari run yang benar.
2. Satu klik pada `register:password_confirmation` pertama kali tidak berefek karena koordinat klik di luar viewport (halaman panjang, tombol di bawah). Ditambahkan `scrollIntoView` sebelum klik; run berikutnya lolos. Ini keterbatasan harness, bukan aplikasi — field yang sama lolos di change-password.
3. Fase mobile awal gagal karena sesi admin masih terlogin (login mengredirect ke dashboard). Ditambahkan penghapusan cookie sesi sebelum fase mobile; lolos.

Tidak satu pun dari ketiganya memerlukan perubahan kode aplikasi.

## Pemeriksaan password manager overlay

Probe terpisah pada `/login` (kedua browser): setelah field `password-staff` difokuskan dan diisi, `document.elementFromPoint` pada titik tengah tombol eye menghasilkan SVG `.eye-open` milik aplikasi (`insideOurButton: true`, rect tombol 34×46). Tidak ada elemen asing (ikon bawaan browser) yang menumpang di titik tersebut pada profil verifikasi ini; `autocomplete="current-password"` ter-render benar.

Batasan yang harus dicatat: profil headless verifikasi tidak memiliki password tersimpan di password manager browser, sehingga ikon show/hide bawaan Chrome/Edge (yang muncul saat manajer mengisi field) tidak terpicu. Perilaku pada mesin pengguna dengan password manager aktif penuh tidak teruji oleh verifikasi ini. Yang terbukti: pada kondisi tanpa manajer, tombol aplikasi menerima klik secara penuh dan tidak terhalang elemen lain.

## Console & Network

Kedua browser, seluruh skenario: `Runtime.exceptionThrown` kosong, `Runtime.consoleAPICalled` bertipe error kosong, respons jaringan ≥400 kosong (setelah koreksi URL harness). Warning lama (CDN Tailwind di view publik) bukan error dan bukan berasal dari fitur eye; tidak ada error JavaScript baru dari perubahan password-eye.

## Status akhir

| Pemeriksaan | Chrome | Edge |
|---|---|---|
| Login staf: klik dua arah + aria + label | PASS | PASS |
| Login mahasiswa: klik dua arah + aria + label | PASS | PASS |
| Independensi field (klik satu field tidak mengubah lain) | PASS (6/6) | PASS (6/6) |
| Register password + konfirmasi: klik dua arah | PASS | PASS |
| Password strength register | PASS (label "Kuat") | PASS (label "Kuat") |
| Change-password baru + konfirmasi: klik dua arah | PASS | PASS |
| Tab login staf/mahasiswa dua arah | PASS | PASS |
| Responsif 375px (eye terlihat & bekerja) | PASS | PASS |
| Overlay password-manager di titik tombol | PASS (profil bersih; lihat batasan) | PASS (profil bersih; lihat batasan) |
| Error JavaScript Console baru | Tidak ada | Tidak ada |
| Error Network baru | Tidak ada | Tidak ada |

**Status akhir: LULUS.** Interaksi klik dua arah keenam field benar-benar diuji di browser nyata (Chrome dan Edge) dan berfungsi sesuai skenario. Tidak ditemukan bug; tidak ada perubahan kode pada verifikasi ini, sehingga tidak diperlukan regression test tambahan (`.audit/password-eye-fixes.md` tetap berlaku apa adanya; `PasswordEyeTest` PHPUnit tetap menjadi penjaga markup).

Sisa batasan yang belum teruji: (1) tumpang-tindih ikon password manager browser pada profil dengan kredensial tersimpan; (2) perubahan tampilan visual pixel-perfect selain fungsi (verifikasi ini berbasis DOM/computed style, bukan inspeksi piksel screenshot).
