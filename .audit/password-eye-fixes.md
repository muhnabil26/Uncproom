# UNCP Room — Perbaikan Tombol Eye Show/Hide Password

Tanggal: 2026-12-05
Audit sebelumnya: `.audit/password-eye-audit.md` (disajikan di percakapan; akar masalah deterministik).

Tidak ada perubahan database, migration, seeder, route, middleware autentikasi, aturan validasi, atau hashing. Tidak ada commit/push.

## Akar masalah (ringkas dari audit)

Tombol eye memakai `text-white/55` (putih 55%) di atas input `bg-white` → tidak terlihat kecuali saat hover. Markup email eye di-copy-paste 6x, JS `togglePassword` tripel, tanpa `aria-label`/`aria-pressed`, `autocomplete` tidak konsisten.

## Perubahan yang dilakukan

### 1. Perbaikan visual (panel terang saja; panel kiri gelap TIDAK diubah)

Warna default tombol eye: `text-white/55` → `text-[#8FA898]` (sesuai warna placeholder tema), ditambah `group-focus-within:text-[#087A43]` (hijau saat input fokus, simetris ikon kiri), pertahankan `hover:text-[#102B22]`.

- `resources/views/auth/login.blade.php`: 2 tombol eye, 4 ikon kiri (email, lock staff, NIM, lock student), footer "Belum punya akun?" → `text-[#8FA898]`.
- `resources/views/auth/register.blade.php`: 2 tombol eye, 6 ikon kiri (nama, NIM, fakultas, program studi, lock password, lock konfirmasi), 2 chevron select (`w-4 h-4 text-white/55` → `text-[#8FA898]`), footer copyright.
- `resources/views/auth/change-password.blade.php`: 2 tombol eye, 2 ikon kiri, footer.
- `resources/views/auth/registration-pending.blade.php` + `registration-rejected.blade.php`: footer copyright di panel terang (bug kelas sama, ringan) → `text-[#8FA898]`.

Sisa `text-white/55` yang disengaja (panel kiri gelap): login L74, register L38, change-password L25, registration-pending/rejected L23.

### 2. Konsolidasi JavaScript

Baru: `resources/views/partials/password-toggle.blade.php` — satu-satunya definisi `window.togglePassword`. Logika toggle identik dengan sebelumnya (ganti `type`, tukar `.eye-open`/`.eye-closed`, keenam tombol independen), ditambah update `aria-pressed` dan `aria-label` ("Tampilkan password" ↔ "Sembunyikan password").

- `resources/views/layouts/auth.blade.php`: `@include('partials.password-toggle')` sebelum `@stack('scripts')`.
- Dihapus: definisi lokal di `login.blade.php` (L317–328), `register.blade.php` (L230–241), `change-password.blade.php` (L98 + `@push` kosongnya).

### 3. Aksesibilitas

Keenam tombol eye: `type="button"` (sudah ada, dipertahankan), `aria-label="Tampilkan password"`, `aria-pressed="false"` awal; diupdate JS saat toggle.

### 4. Autocomplete

- Login: kedua input password → `autocomplete="current-password"`. Atribut `autocomplete="off"` pada level form dipertahankan (input-level menang). Input NIM tetap `autocomplete="off"` (bukan password).
- Register: kedua input → `autocomplete="new-password"`.
- Change-password: TIDAK ada field "password lama" di form ini (hanya password baru + konfirmasi, karena middleware `must.change.password`). Keduanya → `autocomplete="new-password"`. Ini penyimpangan sadar dari bunyi target 4 ("current-password untuk password lama") karena field tersebut memang tidak ada; `current-password` pada field baru justru salah secara semantik (akan memicu autofill lama).

### 5. Komponen reusable — TIDAK dibuat (evaluasi eksplisit per target 5)

`password-field.blade.php` dinilai berisiko: keenam field punya variasi nyata (ID berbeda `password-staff`/`password-student`/`password`/`password_confirmation`, placeholder berbeda, minlength berbeda, slot `x-password-strength` hanya 2 dari 6, error bag berbeda, wrapper `mb-4`/`mb-6` berbeda). Abstraksi penuh berarti diff markup besar + risiko regresi visual, dengan keuntungan kecil karena perilaku sudah dikonsolidasikan di partial JS + kelas warna seragam. Sesuai instruksi "jangan memaksakan abstraksi", komponen tidak dibuat. `x-password-strength` tidak disentuh.

### 6. Build aset

`npm run build` dijalankan — utility baru (`text-[#8FA898]`, `group-focus-within:text-[#087A43]`) terkompilasi ke `public/build/assets/app-*.css`. Build artefak tidak ter-track git (gitignored) dan wajib tersedia di deployment.

## File terdampak (sesi ini saja)

| File | Perubahan |
|------|-----------|
| `resources/views/partials/password-toggle.blade.php` | BARU — definisi tunggal `togglePassword` + update aria |
| `resources/views/layouts/auth.blade.php` | +1 baris `@include('partials.password-toggle')` |
| `resources/views/auth/login.blade.php` | warna eye/ikon/footer, autocomplete current-password x2, aria x2, hapus JS lokal |
| `resources/views/auth/register.blade.php` | warna eye/6 ikon/2 chevron/footer, autocomplete new-password x2, aria x2, hapus JS lokal |
| `resources/views/auth/change-password.blade.php` | warna eye/2 ikon/footer, autocomplete new-password x2, aria x2, hapus JS lokal |
| `resources/views/auth/registration-pending.blade.php` | footer panel terang |
| `resources/views/auth/registration-rejected.blade.php` | footer panel terang |
| `tests/Feature/PasswordEyeTest.php` | BARU — 4 test regresi |

Perubahan uncommitted sesi sebelumnya (phase-1 HIGH fixes + verifikasi PWA) tidak disentuh, masih utuh.

## Hasil test

- `PasswordEyeTest` (baru): 4/4 lolos, 45 assertions — per halaman: 2 tombol eye, 2 `aria-label`, 2 `aria-pressed="false"`, autocomplete sesuai halaman, definisi `window.togglePassword` tepat 1x, tidak ada `text-white/55` pada tombol eye, `type="button"` bukan submit.
- `LoginDisplayTest`: 12/12. `PasswordChangeTest`: 14/14. `PasswordStrengthIndicatorTest`: 3/3.
- Pint `--dirty --format agent`: bersih.
- Full suite: `php -d memory_limit=1024M vendor/bin/phpunit` → **481/481 lolos (2176 assertions)**. Angka sebelumnya 476 + 1 test header SW (sesi verifikasi PWA) + 4 test eye = 481. Kegagalan OOM default 128MB adalah pre-existing (zipstream di ReportsExportStageDTest), di luar cakupan, bukan dikenalkan sesi ini.
- Verifikasi live `http://uncok.test/login`: markup ter-render dengan `text-[#8FA898]`, `aria-label`, `aria-pressed`, `autocomplete="current-password"`.

Batasan verifikasi: perilaku toggle di browser (klik eye → type text/password, swap ikon, aria berubah) tidak diuji otomatis — PHPUnit tidak menjalankan JS. Logika JS identik dengan implementasi lama yang sudah bekerja; hanya ditambah 2 baris `setAttribute`. Uji manual klik eye tetap disarankan.

## Temuan belum terselesaikan

1. **Tidak ada komponen field** — disengaja (target 5). Enam markup eye tetap duplikat; bila salah satu perlu diubah di masa depan, 6 tempat harus disunting. Partial JS mengurangi risiko inkonsistensi perilaku, bukan markup.
2. **Ikon password manager browser** (Chrome/Edge menggambar eye sendiri menumpang di tepi kanan input) — tidak sepenuhnya bisa dicegah aplikasi. `autocomplete` yang benar sekarang mengurangi frekuensinya; tumpang-tindih visual bila muncul tetap mungkin di mesin pengguna. Di luar kendali kode.
3. **Tidak ada test browser otomatis** untuk interaksi klik eye; hanya cek markup. Bila diinginkan, tambahkan Playwright di sesi terpisah.
4. `registration-pending/rejected` tidak punya field password; footer-nya diperbaiki dalam sesi ini karena bug kelas yang sama, tetapi tidak ada test eye untuk halaman tersebut (tidak relevan).

Tidak ada commit atau push.
