# UNCP Room — Perbaikan Ikon Eye Ganda pada Input Password

Tanggal: 2026-12-05
Audit sebelumnya: `.audit/password-eye-audit.md`, implementasi `.audit/password-eye-fixes.md`, verifikasi browser `.audit/password-eye-browser-verification.md`.

Tidak ada perubahan database, migration, route, middleware, validasi, atau hashing. Tidak ada commit/push.

## Akar masalah

### Sumber kedua ikon yang teridentifikasi

Keenam input password memakai tombol eye aplikasi sendiri (`<button onclick="togglePassword(...)">` berisi dua SVG `.eye-open`/`.eye-closed`, satu-satunya yang sebenarnya berfungsi). Ikon kedua berasal dari browser/pengelola password, bukan dari markup aplikasi:

1. **Reveal bawaan browser (`::-ms-reveal`)** — mekanisme resmi Edge/IE klasik: ikon mata kecil dirender *di dalam* `<input type="password">` oleh browser, menindih zona tepi kanan yang sama dengan tombol aplikasi (`btnRight == inputRight`, terukur via probe geometri di Chrome dan Edge). Pada Edge Chromium modern dan Chrome, pseudo-element ini tidak lagi terekspos lewat CSSOM (`getComputedStyle` mengembalikan kosong — terverifikasi probe di kedua browser, kosong maupun terisi), tetapi tetap menjadi satu-satunya mekanisme yang dapat ditekan aplikasi; di browser yang masih merendernya, bertumpuklah dua ikon. Tidak ada rule untuknya di codebase sebelum perbaikan ini (grep `ms-reveal|ms-clear` pada `resources/` dan CSS build: 0 hasil).
2. **Ikon password manager / ekstensi browser** — Chrome/Edge (dan ekstensi sejenis 1Password/Bitwarden/dll.) dapat menampilkan ikon tambahan (eye/key/lock) di ujung kanan field saat field terisi dari manajer. Ini di luar kendali CSS aplikasi sepenuhnya.

### Yang bukan penyebab

- Bukan duplikasi markup: tiap field memiliki tepat satu tombol eye aplikasi (terverifikasi `PasswordEyeTest`).
- Bukan JavaScript: satu-satunya `window.togglePassword` (`partials/password-toggle.blade.php`) tidak pernah menggambar ikon kedua.
- Bukan CSS aplikasi lain: tidak ada rule `::-ms-reveal`/`::-ms-clear` sebelumnya.

## Perubahan yang dilakukan

Satu rule CSS terarah di `resources/css/app.css` (`@layer base`), berlaku global untuk semua `input[type="password"]` di aplikasi (saat ini tepat enam field di tiga halaman auth; layout dashboard memuat stylesheet yang sama tetapi tidak memiliki input password):

```css
input[type="password"]::-ms-reveal,
input[type="password"]::-ms-clear {
    display: none;
}
```

Sifat perubahan:

- Menargetkan **hanya pseudo-element bawaan browser**; tombol eye aplikasi (elemen `<button>` terpisah) tidak disentuh sama sekali.
- **Tidak menonaktifkan password manager/autofill**: `autocomplete` tidak diubah (`current-password` di login, `new-password` di register/change-password) dan tidak ada atribut anti-manager yang ditambahkan.
- Aman universal: browser yang tidak mengenal pseudo-element tersebut mengabaikan rule (probe Chrome/Edge modern membuktikan keduanya tidak terpengaruh).
- `::-ms-clear` disertakan sebagai tetangga (ikon clear bawaan pada field sejenis) agar tidak ada ikon yatim di zona yang sama.
- Build aset dijalankan ulang (`npm run build`); rule terkonfirmasi masuk ke `public/build/assets/app-*.css`.

Tidak ada perubahan Blade, JavaScript, atau file lain pada perbaikan ini.

## Regression test

Ditambahkan ke `tests/Feature/PasswordEyeTest.php`:

- `test_ms_reveal_bawaan_disembunyikan_agar_tidak_ganda` — isi `resources/css/app.css` memuat `input[type="password"]::-ms-reveal`, `::-ms-clear`, dan `display: none`.

Test yang sudah ada tetap menegakkan: tepat 2 tombol eye aplikasi + 2 `aria-label` + 2 `aria-pressed` per halaman (total enam field), tidak ada `text-white/55` pada tombol eye, definisi `window.togglePassword` tepat satu kali, `type="button"`.

Hasil:

| Suite | Hasil |
|---|---|
| `PasswordEyeTest` | 5/5 (48 assertions) |
| `PasswordStrengthIndicatorTest` | 3/3 (indikator tidak rusak) |
| Pint `--dirty --format agent` | bersih |
| Full suite `php -d memory_limit=1024M vendor/bin/phpunit` | **482/482 lolos (2179 assertions)** |

## Verifikasi browser pasca-perbaikan

Harness CDP yang sama dengan `.audit/password-eye-browser-verification.md` dijalankan ulang (klik mouse koordinat nyata pada tombol eye, kedua arah):

- Chrome: 30/30 pemeriksaan lolos, 0 gagal — keenam field toggle `password`↔`text`, `aria-pressed`/`aria-label` berubah, field lain tidak terpengaruh, tab login normal, strength register "Kuat", responsif 375px bekerja.
- Edge: 30/30 pemeriksaan lolos, 0 gagal — identik.

CSS baru tidak mengubah perilaku toggle maupun tampilan tombol aplikasi.

## Batasan jujur

- Ikon password-manager/ekstensi (kategori 2 di atas) **tidak dapat disembunyikan oleh CSS aplikasi** — ia dirender di luar jangkauan halaman. Pada profil bersih tanpa kredensial tersimpan, probe sesi sebelumnya membuktikan elemen teratas di titik tombol adalah SVG eye aplikasi (`insideOurButton: true`). Bila pada mesin pengguna ikon manajer tetap muncul menumpang, itu perilaku browser/ekstensi, bukan bug aplikasi; tidak ada perubahan kode halaman yang sah untuk menekannya tanpa menonaktifkan autofill (yang secara eksplisit dilarang tugas ini).
- Profil verifikasi adalah Chrome/Edge headless dengan `--password-manager` bawaan profil bersih; ikon manajer tidak terpicu, sehingga kategori 2 tidak dapat direproduksi maupun "diperbaiki" — hanya dapat dinyatakan sebagai di luar kendali aplikasi.

Tidak ada commit atau push.
