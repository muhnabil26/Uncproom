# UNCP Room — Build Report: One-Hour Reservation Submission Cutoff

Tanggal: 27 Desember 2026
Workspace: `D:\laragon\www\uncok`
Sumber rencana: `C:\Users\MSI GAMING\.opencode\plan\uncp-room-reservation-one-hour-cutoff-plan.md`

---

## 1. Status BUILD

**BUILD selesai — belum di-commit (sesuai aturan).**

Aturan cutoff pengajuan reservasi 1 jam sebelum waktu mulai sudah diimplementasikan:

- Validasi backend tunggal di model `Reservation`, dipanggil dari `ReservationController@store()`.
- Form reservasi menampilkan aturan 1 jam, hint cutoff, dan `:min` dinamis pada input jam mulai untuk tanggal hari ini.
- Narasi lama **H-1** dihapus dari form (tidak ada lagi kemunculan `H-1` di `resources/views`).
- 23 automated feature tests baru ditambahkan; seluruh verifikasi lulus:

| Pemeriksaan | Hasil |
|---|---|
| Test baru `ReservationOneHourCutoffTest` | **23/23 lulus**, 135 assertion (6.717 ms) |
| Regression terkait reservasi & Quick Reservation | **104/104 lulus**, 663 assertion (33.734 ms) |
| Full test suite | **629/629 lulus**, 3.718 assertion (208.606 ms) |
| Laravel Pint (file PHP terkait) | lulus (`--format agent`) |
| PHP syntax check (`php -l`) | tidak ada syntax error (3 file PHP) |
| Blade view cache | `view:cache` berhasil, lalu `view:clear` berhasil |
| Build aset frontend | `npm run build` berhasil (Vite 8.3.8) |
| Whitespace check | `git diff --check` bersih |

---

## 2. Daftar File Dibuat / Diubah

### Diubah

| File | Perubahan |
|---|---|
| `app/Models/Reservation.php` | Menambah 2 metode statis cutoff: `isWithinSubmissionWindow()` dan `earliestStartForDate()` |
| `app/Http/Controllers/ReservationController.php` | `create()` mengirim `todayMinStart` + `cutoffNowMinutes`; `store()` memvalidasi cutoff dengan error pada field `start_time` |
| `resources/views/reservations/create.blade.php` | Teks aturan H-1 diganti menjadi 1 jam; hint cutoff; binding `:min="startTimeMin"` pada `start_time`; state Alpine `todayMinStart`, `cutoffNowMinutes`; getter `startTimeMin` |

### Dibuat

| File | Keterangan |
|---|---|
| `tests/Feature/ReservationOneHourCutoffTest.php` | 23 feature test deterministik (frozen time / `travelTo`) |
| `docs/reports/reservation-one-hour-cutoff-build-report.md` | Laporan build ini |

### Tidak diubah

Migration, skema database, seeder, route, middleware, role/permission, alur approval (`UpdateReservationRequest`, status pending/approved), transaksi/locking/audit/notifikasi, kapasitas, hari libur, konflik jadwal, laporan, dependency, maupun logika Quick Reservation di kalender.

---

## 3. Implementasi Aturan Cutoff

### Sumber tunggal aturan — `App\Models\Reservation`

**`Reservation::isWithinSubmissionWindow(string $date, string $startTime, ?Carbon $now = null): bool`**

- Menggunakan Carbon/Laravel DateTime yang sudah tersedia (Carbon 3.15.2).
- Waktu pembanding (`$now ?? Carbon::now($timezone)`) dinormalisasi ke timezone aplikasi lalu dipotong ke awal menit dengan `startOfMinute()`.
- Tanggal dan jam mulai digabung menjadi datetime lengkap:
  `Carbon::createFromFormat('!Y-m-d H:i', $date.' '.$startTime, $timezone)`.
- Mengembalikan `true` jika `start >= now->addHour()` (tepat 1 jam **diterima**); `false` jika kurang dari 1 jam, sudah lewat, atau parsing gagal.
- Parameter `?Carbon $now` mendukung injeksi waktu untuk pengujian deterministik.

**`Reservation::earliestStartForDate(string $date, ?Carbon $now = null): ?string`**

- Mengembalikan jam `H:i` paling awal yang valid untuk tanggal tersebut:
  - tanggal mendatang → `null` (tidak dibatasi waktu sekarang);
  - tanggal hari ini → `now + 1 jam` dalam `H:i` bila masih di hari yang sama;
  - hari ini yang `now + 1 jam`-nya melewati tengah malam → `null` (tidak ada jam mulai valid untuk hari ini);
  - tanggal lampau / bukan hari ini → `null`.

### Validasi backend — `ReservationController@store()`

Urutan validasi:

1. Kapasitas (existing, tidak diubah).
2. Tanggal lampau (existing, tidak diubah) → error `reservation_date`.
3. **Cutoff 1 jam (baru)** — dipanggil hanya melalui `Reservation::isWithinSubmissionWindow($data['reservation_date'], $data['start_time'])`.
   - Jika gagal: redirect `back()` dengan error pada field `start_time` dan `withInput()`:
     > `Reservasi harus diajukan minimal 1 jam sebelum jam mulai. Jam mulai yang dipilih terlalu dekat dengan waktu sekarang atau sudah lewat.`
4. Hari libur (existing), ruangan aktif + `lockForUpdate`, konflik jadwal kuliah, konflik reservasi pending/approved, simpan `pending`, log, notifikasi (semua tidak diubah).

Tidak ada duplikasi aturan cutoff di controller; controller hanya memanggil metode model.

---

## 4. Perubahan Frontend

File: `resources/views/reservations/create.blade.php`

- **Teks aturan** pada kartu "Ketentuan Peminjaman":
  - Lama: `Pengajuan paling lambat H-1 sebelum penggunaan.`
  - Baru: `Pengajuan paling lambat 1 jam sebelum jam mulai reservasi.`
- **Hint cutoff** pada kartu Waktu Reservasi:
  - `Pengajuan paling lambat 1 jam sebelum jam mulai.`
  - Jika tanggal terpilih = hari ini dan ada batas: `Untuk hari ini, jam mulai minimal pukul {todayMinStart} (acuan waktu server {cutoffNowMinutes} Asia/Jakarta).`
  - Jika tanggal terpilih = hari ini dan melewati tengah malam: `Tidak ada jam mulai yang valid untuk hari ini; silakan pilih tanggal berikutnya.`
- **Atribut `min` dinamis** pada input `start_time`: `:min="startTimeMin"`.
  - Getter Alpine `startTimeMin` mengembalikan `todayMinStart` **hanya** saat `reservation_date === today`; untuk tanggal mendatang mengembalikan `null` (tanpa pembatasan jam).
- **Data dari controller**: `todayMinStart` dan `cutoffNowMinutes` dihitung di `ReservationController@create()` berdasarkan `Carbon::now(config('app.timezone'))` (waktu server, `Asia/Jakarta`), lalu diekspos ke state Alpine dan ditampilkan. JavaScript tidak memakai jam perangkat sebagai sumber kebenaran dan tidak menduplikasi rumus cutoff; ia hanya menampilkan/menerapkan nilai hasil hitung server sesuai tanggal yang dipilih.
- **Kompatibilitas input lama**: `old()` untuk semua field, state `start_time`, blok `@error('start_time')`, dan alur submit existing dipertahankan. Error cutoff backend tampil pada field `start_time`.
- Build aset dijalankan (`npm run build`) karena ada utilitas Tailwind baru (`mx-1`, `text-[#E0E9E2]`); kelas `text-[#E0E9E2]` terverifikasi ada di CSS hasil build.

---

## 5. Hasil 16 Test

File: `tests/Feature/ReservationOneHourCutoffTest.php` — **23 test, 135 assertion, semua lulus** (6.717 ms).
Semua waktu dibekukan dengan `travelTo()` (timezone `Asia/Jakarta`) dan direset dengan `travelBack()` pada `tearDown()`.

### Pemetaan 16 kasus matriks rencana

| # | Kasus | Test | Hasil |
|---|---|---|---|
| 1 | Pengajuan 2 jam sebelumnya | `test_accepts_submission_two_hours_before_start` | PASS |
| 2 | Pengajuan 1 jam 30 menit sebelumnya | `test_accepts_submission_ninety_minutes_before_start` | PASS |
| 3 | Pengajuan tepat 1 jam sebelumnya | `test_accepts_submission_exactly_one_hour_before_start` (09:00:30 → 10:00) | PASS |
| 4 | Pengajuan 59 menit sebelumnya | `test_rejects_submission_fifty_nine_minutes_before_start` | PASS |
| 5 | Pengajuan 30 menit sebelumnya | `test_rejects_submission_thirty_minutes_before_start` | PASS |
| 6 | Setelah waktu mulai / sudah lewat | `test_rejects_submission_when_start_time_has_passed` | PASS |
| 7 | Reservasi pada hari yang sama | `test_accepts_same_day_reservation_more_than_one_hour_ahead` | PASS |
| 8 | Reservasi pada hari berikutnya | `test_accepts_next_day_midnight_reservation_when_earlier_than_now_time` | PASS |
| 9 | Pergantian hari dan bulan | `test_rejects_same_day_start_when_cutoff_crosses_midnight`, `test_rejects_next_day_midnight_reservation_less_than_one_hour_away`, `test_accepts_next_day_midnight_reservation_exactly_one_hour_away`, `test_accepts_next_month_midnight_reservation_exactly_one_hour_away`, `test_rejects_next_month_midnight_reservation_less_than_one_hour_away` | PASS |
| 10 | Perbedaan timezone | `test_converts_cutoff_calculation_to_asia_jakarta_timezone` | PASS |
| 11 | Manipulasi tanggal dan waktu request | `test_rejects_manipulated_request_time_fields` | PASS |
| 12 | Quick Reservation dari kalender | `test_quick_reservation_prefill_for_today_submits_at_one_hour_boundary` | PASS |
| 13 | Pengajuan mahasiswa | Seluruh test akseptansi/penolakan utama memakai user role `mahasiswa` | PASS |
| 14 | Pengajuan dosen | `test_accepts_lecturer_submission_at_one_hour_boundary`, `test_rejects_lecturer_submission_below_one_hour_cutoff` | PASS |
| 15 | Regression Quick Reservation | `CalendarQuickReservationTest` (lihat bagian 6) | PASS |
| 16 | Tampilan frontend | `test_create_form_shows_one_hour_cutoff_guidance_and_dynamic_min_binding`, `test_today_min_start_is_null_when_cutoff_crosses_midnight` | PASS |

**Catatan koreksi contoh matriks #9:** contoh di dokumen rencana menuliskan pukul 23:30 → 00:00 (malam berikutnya) "diterima", padahal jaraknya hanya 30 menit sehingga menurut aturan harus ditolak. Implementasi dan tes mengikuti aturan: 23:00 → 00:00 (tepat 1 jam) diterima; 23:30 → 00:00 ditolak.

### Test tambahan di luar 16 kasus inti (3 test)

Total 23 test dalam file: 20 test yang dipetakan pada tabel di atas + 3 test regresi validasi existing:

- `test_past_date_is_still_rejected_before_cutoff_check` — regresi validasi tanggal lampau (`reservation_date`)
- `test_holiday_is_still_rejected_when_cutoff_is_satisfied` — regresi validasi hari libur
- `test_schedule_conflict_is_still_rejected_when_cutoff_is_satisfied` — regresi konflik jadwal kuliah (`time`)

Catatan: kasus #13 (pengajuan mahasiswa) tercakup oleh seluruh test akseptansi/penolakan utama yang menggunakan user role `mahasiswa`; kasus #15 (regresi Quick Reservation) tercakup oleh `CalendarQuickReservationTest` pada suite regression.

---

## 6. Hasil Regression Test

Perintah:

```
vendor\bin\phpunit tests/Feature/ReservationTest.php tests/Feature/CalendarQuickReservationTest.php tests/Feature/DoubleBookingConcurrentTest.php tests/Feature/NotificationTest.php tests/Feature/ReservationLecturerTest.php tests/Feature/AuthorizationStage4Test.php
```

Hasil: **104/104 test lulus, 663 assertion** (33.734 ms).

Mencakup:

- `ReservationTest` — alur pengajuan, penolakan tanggal lampau, kapasitas, hari libur, konflik, approval/rejection existing.
- `CalendarQuickReservationTest` — seluruh perilaku Quick Reservation (tombol kalender, prefill, validasi backend, visibilitas role, konflik) tetap lulus tanpa perubahan tes lama.
- `DoubleBookingConcurrentTest` — pengamanan double-booking/transaksi.
- `NotificationTest` — notifikasi pengajuan baru.
- `ReservationLecturerTest` — field dosen pengajar.
- `AuthorizationStage4Test` — otorisasi/scope reservasi.

Tidak ada file tes lama yang diubah atau dihapus.

---

## 7. Hasil Full Suite

Perintah: `vendor\bin\phpunit`

Hasil: **629 test lulus, 629, 3.718 assertion** (208.606 ms).

Konsisten dengan baseline sebelum perubahan: 606 test / 3.583 assertion + 23 test baru / 135 assertion = 629 test / 3.718 assertion.

---

## 8. Pemeriksaan Timezone

- `php artisan config:show app.timezone` → **`Asia/Jakarta`** (`config/app.php`: `env('APP_TIMEZONE', 'Asia/Jakarta')`).
- `Reservation::isWithinSubmissionWindow()` dan `earliestStartForDate()` menormalisasi waktu acuan dengan:
  `setTimezone(config('app.timezone', 'Asia/Jakarta'))` lalu `startOfMinute()`.
- Tanggal dan jam digabung sebagai datetime lengkap (`!Y-m-d H:i`), bukan perbandingan tanggal atau jam terpisah.
- Test `test_converts_cutoff_calculation_to_asia_jakarta_timezone` membuktikan:
  - `$now` UTC 03:00 (= 10:00 Asia/Jakarta) → jam mulai `11:00` **diterima**, `10:59` **ditolak**, `earliestStartForDate('2027-06-09')` = `11:00`;
  - tanggal mendatang (`2027-06-10`) → `earliestStartForDate` = `null` (tanpa batas jam).
- Presisi menit: pengajuan pukul 09:00:30 menghasilkan batas 10:00 (tepat 1 jam diterima); pengajuan 09:01:00 menolak jam mulai 10:00.
- Pergantian hari dan bulan diuji pada batas tepat 1 jam (23:00 → 00:00 diterima; 23:30 → 00:00 ditolak; 31 Jan 23:00 → 1 Feb 00:00 diterima; 31 Jan 23:30 → 1 Feb 00:00 ditolak).

---

## 9. Git Status

Status file dalam scope BUILD:

```
 M app/Http/Controllers/ReservationController.php
 M app/Models/Reservation.php
 M resources/views/reservations/create.blade.php
?? tests/Feature/ReservationOneHourCutoffTest.php
?? docs/reports/   (memuat laporan build ini; sebelumnya sudah untracked)
```

- Perubahan belum di-commit dan tidak ada staging (`git add`) yang dilakukan.
- Tidak ada `reset`, `clean`, `checkout paksa`, atau `amend`.
- Perubahan uncommitted sebelumnya (Stage 1–4 dan fitur Quick Reservation) tetap utuh dan tidak ditimpa; file di luar 4 file scope tidak disentuh.
- `git status --short` pada jalur `app/Models/Reservation.php`, `app/Http/Controllers/ReservationController.php`, `resources/views/reservations/create.blade.php` hanya menunjukkan status `M` (perubahan bertahap di atas kondisi sebelumnya).
- `public/build` hasil `npm run build` tidak muncul di git status (diabaikan Git).

---

## 10. Risiko dan Keterbatasan

| Risiko / Keterbatasan | Keterangan |
|---|---|
| Hint frontend bersifat statis sejak halaman dimuat | `todayMinStart`/`cutoffNowMinutes` dihitung server saat `create()` dirender dan tidak di-refresh otomatis per menit; JS hanya menerapkan `:min` sesuai tanggal yang dipilih tanpa menduplikasi rumus cutoff. Jika form dibiarkan terbuka lama, tampilan bisa basi, tetapi backend tetap otoritatif dan menolak dengan pesan `start_time`. |
| Tepat setelah pukul 23:00 | `now + 1 jam` sudah masuk hari berikutnya sehingga tidak ada jam mulai valid untuk tanggal hari ini; `todayMinStart` = `null` dan form menampilkan pesan untuk memilih tanggal berikutnya. Tombol Quick Reservation di kalender tetap aktif berbasis tanggal (tidak diubah sesuai scope). |
| Presisi menit | Waktu acuan dipotong ke awal menit (`startOfMinute()`): pengajuan 09:00:59 masih menerima jam mulai 10:00; 09:01:00 menolak 10:00. Perilaku ini konsisten dan teruji. |
| Aturan hanya pada pengajuan baru | Cutoff tidak diterapkan pada `UpdateReservationRequest`/approval karena alur tersebut hanya mengubah status dan memang dipisahkan dari batas waktu pengajuan (tidak diubah sesuai constraint). |
| QA visual manual | Tidak dilakukan pengujian browser manual pada berbagai ukuran layar; verifikasi dilakukan melalui HTML ter-render (feature test) dan aset CSS hasil build. |
| Error field | Pelanggaran cutoff dilaporkan pada field `start_time`; validasi tanggal lampau tetap pada `reservation_date`, sehingga semantik error existing tidak berubah. |
