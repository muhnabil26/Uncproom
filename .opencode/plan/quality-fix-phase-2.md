# Quality Fix Phase 2 — Laporan Eksekusi

**Project:** `D:\laragon\www\uncok` · **Tanggal:** 2026-11-28
**Referensi:** `.opencode/plan/final-quality-audit.md` (audit) + `.opencode/plan/security-fix-phase-1.md` (fase 1)
**Fokus:** SEC-3, pembersian root, penguatan .gitignore, fix Excel export, accessibility dasar, audit routes/test.php.

---

## 1. Temuan Awal

| # | Temuan | Sumber |
|---|---|---|
| T-1 | SEC-3: view publik `public.reservation.verify` meneruskan model `$reservation` penuh ke pengunjung anonim (kebocoran data). | audit |
| T-2 | File sampah: `LoginController.php.bak`, `database/database.sqlite`, `database/database.sqlite.bak`, `storage/framework/testing/debug_rollback.php`. | audit |
| T-3 | `.gitignore` tak menutupi `*.bak`, `cookies.txt`, `database/*.sqlite*`, `storage/framework/*`. | audit |
| T-4 | Mojibake `â€“` (en-dash korup) di `ReportsController.php:142` — export Excel "Waktu". | audit |
| T-5 | Tombol ikon-only di layout tanpa `aria-label` (keyboard/screen-reader tak bisa menamai). | audit |
| T-6 | `routes/test.php` (route dev `/test-calendar`) tak terdaftar, merujuk role lama `super-admin` yang sudah tidak ada. | audit |

## 2. File yang Diubah

| File | Perubahan |
|---|---|
| `app/Http/Controllers/ReservationVerificationController.php` | Tidak lagi meneruskan model penuh. Menyusun `$publicData` (room, building, tanggal, waktu, status) saja. Cabang `not_found` tak lagi meng-echo token. Token tetap validasi per-reservasi (token acak `bin2hex(16)` unik per reservasi approved, di-nulis ulang oleh model hook saat status berubah). |
| `resources/views/public/reservation/verify.blade.php` | Membaca dari `$data` (bukan model). Cabang `invalid_status` tak lagi menampilkan link "Lihat Detail" yang membeberkan model. PII pemohon (nama/email/nim) tak ditampilkan. |
| `app/Http/Controllers/ReportsController.php` | `â€“` → `–` (en-dash UTF-8 valid) pada kolom "Waktu". |
| `resources/views/layouts/app.blade.php` | `aria-label` + `:aria-expanded` pada tombol ikon: tutup menu, buka menu, notifikasi, tandai-dibaca (✓), tutup-pesan (×). |
| `resources/views/layouts/dashboard.blade.php` | Sama seperti app layout + toggle sidebar desktop. |
| `tests/Feature/PublicReservationVerifyTest.php` | **Baru** — 6 test akses publik. |
| `tests/Feature/ReportsExportTest.php` | +1 test encoding Excel (verifikasi en-dash via `xl/sharedStrings.xml`). |
| `.gitignore` | Penguatan (lihat §4). |

## 3. Perbaikan Keamanan (SEC-3)

- **Mekanisme token:** token `verification_token` di-generate saat reservasi `approved` (`bin2hex(random_bytes(16))`), dan di-nulis ulang ke `null` saat `cancelled/rejected/expired`. Satu token hanya pernah terikat satu reservasi → tak bisa membuka reservasi lain.
- **Pembatasan data:** view publik kini hanya menerima `room, building, date, start_time, end_time, status` — tanpa model penuh, tanpa PII, tanpa link detail internal.
- **Functionality dipertahankan:** alur `valid / not_found / invalid_status` tetap sama; QR tetap sah; pesan status tetap tampil.

## 4. Penguatan .gitignore

Tambah:
```
.env.*
!.env.example
cookies.txt
*.bak
database/*.sqlite*
/storage/framework/cache/*  (!/.gitignore)
/storage/framework/sessions/* (!/.gitignore)
/storage/framework/testing/* (!/.gitignore)
/storage/framework/views/*  (!/.gitignore)
/bootstrap/cache/* (!/.gitignore)
```
`.env` sudah di-ignore sejak awal. `.env.example` tetap dapat di-track. File penting Laravel tetap ter-track (negasi `!.gitignore` menjaga marker).

## 5. File yang Dihapus (TASK 2 + 6)

| File | Alasan |
|---|---|
| `app/Http/Controllers/Auth/LoginController.php.bak` | Backup lama; controller aktif ada. |
| `database/database.sqlite` | Tak direferensi (app = MySQL, test = `:memory:`). |
| `database/database.sqlite.bak` | Backup dari file di atas. |
| `storage/framework/testing/debug_rollback.php` | Script debug sekali-pakai, merujuk role lama. |
| `routes/test.php` | **Dead route** — tak terdaftar di `bootstrap/app.php` (hanya `web.php` + `console.php`), tak muncul di `route:list`, dan `super-admin` tak ada di sistem 3-role. |

Database aktif (MySQL `uncok_room`) dan test DB **tidak disentuh**.

## 6. Hasil Testing

| Langkah | Hasil |
|---|---|
| `PublicReservationVerifyTest` (baru, 6) | 6/6 passed |
| `QrCodeTest` (regression) | passed |
| `ReportsExportTest` (+1 encoding) | passed |
| **Full suite** | **348/348 passed, 1051 assertions, 0 failed, 0 skipped** (baseline 341 + 7 baru) |
| Pint (file terdampak) | clean — en-dash terverifikasi utuh |
| Route audit `role:admin` | 6/6 maintenance-categories terverifikasi |
| Route audit `public.reservations.verify` | ada, path `verify/{verification_token}` |

Tidak ada test existing yang dihapus/dinonaktifkan. Perbaikan SECURITY PHASE 1 (role:admin, scope mahasiswa) tetap utuh.

## 7. Temuan yang Belum Terselesaikan

- **SEC-4:** file sampah `.bak`/`.sqlite` sudah dihapus di fase ini; namun aturan `.gitignore` untuk `*.bak`/`cookies.txt`/`database/*.sqlite*` baru ditambahkan (belum ada repo git, jadi belum di-enforce).
- **Scope (audit):** "Pengaturan sistem" belum diimplementasikan; manajemen pengguna terbatas verifikasi mahasiswa.
- **P3 perf:** count query dashboard, index komposit `reservations(room_id, reservation_date)` — di luar scope fase ini.
- Route dev `routes/test.php` dihapus; bila masih dibutuhkan, buat ulang dengan pembatasan environment `local` + role admin.

**Status: semua 6 TASK selesai & terverifikasi. Siap git init bila disetujui.**
