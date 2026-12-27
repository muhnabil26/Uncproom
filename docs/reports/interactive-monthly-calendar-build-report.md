# Interactive Monthly Calendar — Build Report

Tanggal: 2026-12-27
Workspace: `D:\laragon\www\uncok`
Plan acuan: `C:\Users\MSI GAMING\.opencode\plan\uncp-room-interactive-monthly-calendar-plan.md` (APPROVED, §1–§14)
Status: **BUILD SELESAI — semua verifikasi lulus, belum di-commit/stage.**

---

## 1. Status BUILD

**BUILD BERHASIL.** Kalender bulanan interaktif (grid Senin–Minggu) dengan panel detail tanggal terpilih telah diimplementasikan sesuai PLAN, tanpa mengubah:

- migration / schema database,
- route (tetap `calendar.index`, `reservations.create`, dst.),
- role / permission / approval / notifikasi,
- One-Hour Cutoff (`Reservation::isWithinSubmissionWindow`, `earliestStartForDate`, `ReservationController`, `reservations/create.blade.php`),
- view minggu (`week.blade.php`) dan view hari (`day.blade.php` hanya 1 baris backward-compatible),
- Quick Reservation flow (partial `quick-reserve-button.blade.php` tidak diubah),
- dependency (`composer.json` / `package.json` tidak diubah).

Verifikasi utama:

| Pemeriksaan | Hasil |
|---|---|
| Suite baru `CalendarMonthlyGridTest` | 19 tes / 292 assertion — PASS |
| Regresi terfokus (kalender + quick reservation + cutoff + authorization) | 104 tes / 1029 assertion — PASS |
| Full test suite | 648 tes / 4011 assertion — PASS |
| `CalendarQuickReservationTest` (tanpa perubahan) | 20 tes / 271 assertion — PASS |
| `ReservationOneHourCutoffTest` (tanpa perubahan) | 23 tes / 135 assertion — PASS |
| `php -l` (2 file PHP disentuh) | Clean |
| Laravel Pint (2 file PHP disentuh) | PASS |
| `php artisan view:cache` → `view:clear` | PASS |
| `npm run build` | PASS (`dashboard-DxxUpuJz.css`) |
| `git diff --check` | Clean (exit 0) |
| Commit / staging | Tidak dilakukan |

---

## 2. File dibuat dan diubah

### Diubah (6 file aplikasi + CSS)

| File | Perubahan |
|---|---|
| `app/Http/Controllers/CalendarController.php` | `index()` meneruskan `selected` ke `showMonth()`; `showMonth()` dirombak: grid bulan, default anchor lama, resolusi `selected`, filter panel, eager load `user:id,name`, `Carbon::setLocale('id')`, data view baru (`monthWeeks`, `monthDayMeta`, `selectedDate`, `holiday`, `selectedSchedules`, `selectedReservations`, `quickReserveDay`). Helper baru: `generateMonthWeeks()`, `flattenMonthWeeks()`, `resolveSelectedDate()`, `filterSchedulesForDate()`, `filterReservationsForDate()`, `scheduleCoversDate()`, `buildMonthDayMeta()`. `generateDays()` lama (hanya dipakai `showMonth`) diganti. |
| `resources/views/calendar/month.blade.php` | Rewrite total: navigasi bulan (prev / next / "Hari Ini"), `@include('calendar.partials.month-grid')`, panel detail `@include('calendar.day', ...)` dengan `showDateCaption => true`, dan empty-state "Tidak ada tanggal tersedia" (dengan tombol quick-reserve disabled khusus mahasiswa) untuk bulan lampau. Tabel room × nama hari lama dihapus. |
| `resources/views/calendar/day.blade.php` | **1 baris saja**: `'showDateCaption' => false` → `'showDateCaption' => $showDateCaption ?? false` (default tetap `false`, jadi view hari biasa tidak berubah). |
| `resources/css/dashboard.css` | Blok baru `/* ═══ Interactive monthly calendar (date grid) ═══ */`: `.calendar-month-nav-btn`, `.calendar-month-today-btn`, `.calendar-month-grid`, `.calendar-month-head`, `.calendar-month-cell` (+ `--empty`, `.is-today`, `.is-selected`, `.is-past`), `.calendar-month-dayrow`, `.calendar-month-daynum`, `.calendar-month-today-dot`, `.calendar-month-indicators`, `.calendar-month-ind`, `.calendar-month-dot`, varian `--schedule/--pending/--approved/--holiday`, `.calendar-month-free(.has-free)`, dan blok `@media (max-width: 639px)` untuk kalender ringkas mobile. |
| `tests/Feature/CalendarMonthlyGridTest.php` | **File baru** (dibuat via `php artisan make:test --phpunit CalendarMonthlyGridTest`): 19 tes / 292 assertion. |

### File baru

| File | Keterangan |
|---|---|
| `resources/views/calendar/partials/month-grid.blade.php` | Partial grid 7 kolom (header `Senin`–`Minggu` + sel tanggal dengan indikator). |
| `tests/Feature/CalendarMonthlyGridTest.php` | Suite test baru (19 kasus, lihat §8). |
| `docs/reports/interactive-monthly-calendar-build-report.md` | Laporan ini. |

### Tidak disentuh pada build ini

`resources/views/calendar/index.blade.php`, `resources/views/calendar/week.blade.php`, `resources/views/calendar/partials/quick-reserve-button.blade.php`, `app/Http/Controllers/ReservationController.php`, `app/Models/Reservation.php`, `resources/views/reservations/create.blade.php`, `tests/Feature/CalendarQuickReservationTest.php`, `tests/Feature/ReservationOneHourCutoffTest.php`, test kalender lama lainnya. (Beberapa file tersebut memang sudah berstatus `M`/`??` dari pekerjaan sebelumnya — tidak diubah oleh build ini.)

### Artefak build

`npm run build` meregenerasi `public/build/manifest.json` dan `public/build/assets/dashboard-DxxUpuJz.css` (folder `public/build` di-ignore git). Kelas `.calendar-month-grid`, `.calendar-month-cell`, `.calendar-month-nav-btn`, `.calendar-month-ind--holiday` terverifikasi ada di CSS terkompilasi.

---

## 3. Implementasi grid

- **Grid 7 kolom** `.calendar-month-grid` (`grid-template-columns: repeat(7, minmax(0, 1fr))`), urutan kolom **Senin, Selasa, Rabu, Kamis, Jumat, Sabtu, Minggu**.
- **`generateMonthWeeks(int $year, int $month)`** (controller): minggu dimulai Senin; padding sebelum tanggal 1 = `dayOfWeekIso - 1` sel `null`; padding akhir agar kelipatan 7. Contoh Juni 2027 (1 Jun = Selasa): baris pertama `[null, 01, 02, 03, 04, 05, 06]`, 5 baris × 7 sel. Januari 2027 (1 Jan = Jumat): `[null, null, null, null, 01, 02, 03]`.
- **View data grid**: `monthWeeks` (matriks minggu×hari, `null` = sel kosong) dan `monthDayMeta` (peta `Y-m-d` → agregat, lihat §5); `days` tetap dikirim sebagai daftar tanggal bulan berjalan (urutan kronologis) untuk kompatibilitas.
- **Navigasi bulan** (GET links, tanpa JS/Alpine):
  - `prev` → `year`/`month` bulan sebelumnya (`subMonthNoOverflow`), `next` → bulan berikutnya (`addMonthNoOverflow`), keduanya menangani pergantian tahun (Jan 2027 ↔ Des 2026, Des 2026 → Jan 2027).
  - "Hari Ini" → bulan `now()` saat ini.
  - Semua link navigasi dan link sel mempertahankan filter `building` dan `room` aktif (serta `view=month`).
- **Parameter**:
  - `selected=YYYY-MM-DD` → memilih tanggal (hanya berlaku jika valid & berada di bulan yang ditampilkan).
  - `date=YYYY-MM` lama tetap didukung dan tidak berubah maknanya (menentukan bulan tampil). Bila keduanya dikirim: `date` menentukan bulan, `selected` menentukan tanggal.
  - `selected` invalid / mustahil (`2027-02-30`) / di luar bulan / berbentuk array → fallback ke anchor default.
- **Default anchor dipertahankan**: `firstAvailableQuickReserveDate($monthDates, $holidayDates)` → tanggal pertama di bulan yang bukan lampau & bukan hari libur (perilaku Quick Reservation lama). Untuk bulan lampau anchor disabled `Tidak ada tanggal tersedia`, `selectedDate = null`, grid tetap merender semua tanggal, panel menampilkan state lama "Tidak ada tanggal tersedia" (heading + tombol quick-reserve disabled per ruangan untuk mahasiswa, dengan `aria-disabled="true"`), sehingga test lama tetap hijau.
- **Indikator per sel** (dirender dari `monthDayMeta[date]`):
  - **Hari ini**: kelas `is-today` + `.calendar-month-today-dot`.
  - **Tanggal terpilih**: kelas `is-selected` + `aria-current="date"` (tepat satu sel).
  - **Hari libur**: badge merah `.calendar-month-ind--holiday` + `title="Hari libur: {nama}"` + label "Libur".
  - **Jadwal kuliah**: indikator hijau `.calendar-month-ind--schedule` + jumlah jadwal (`title="{n} jadwal kuliah"`).
  - **Reservasi pending**: indikator kuning `.calendar-month-ind--pending` + jumlah (hanya yang terlihat sesuai role).
  - **Reservasi approved**: indikator hijau `.calendar-month-ind--approved` + jumlah.
  - **Ruangan kosong**: `.calendar-month-free` menampilkan `{free_rooms} kosong` dengan `title="{free} dari {total} ruangan tanpa agenda pada tanggal ini"`.
  - Tanggal lampau: kelas `is-past` (opacity 0.55; tanggal lampau terpilih tetap opacity 1).
  - Sel padding: `.calendar-month-cell--empty` (`aria-hidden="true"`, tidak dapat diklik).
- **Setiap sel tanggal adalah `<a>`** ke `calendar.index` dengan parameter bulan, filter, dan `selected=YYYY-MM-DD` (GET link, tanpa JavaScript).
- **Aksesibilitas**: `aria-label="Pilih tanggal {dddd, D MMMM Y}"` pada tiap sel (locale `id`), `aria-current="date"` untuk terpilih, `aria-label` pada tombol navigasi.
- **Filter gedung existing** tetap bekerja: `rooms` (dan total/free ruangan pada agregat) mengikuti `building`/`room` aktif; dropdown gedung di `index.blade.php` tidak diubah.
- **Responsif**:
  - Desktop: grid penuh + panel detail di bawahnya.
  - Tablet: 7 kolom cair (`minmax(0, 1fr)`), wrap `overflow-x-auto` tersedia bila sempat sempit.
  - Mobile (`≤639px`): `gap` 0.2rem, `min-height` sel 3.75rem, padding & font diperkecil; label angka indikator dan label "N kosong" disembunyikan (menyisakan dot berwarna), header hari 0.5625rem. Tombol quick-reserve di panel memakai partial existing (lebar penuh, mudah disentuh).
  - Palet tetap Emerald/Slate UNCP (`#102B22`, `#087A43`, `#8FA898`, `#E0E9E2`, `uncp-card`).

Catatan: grid bulanan kini tidak memetakan jadwal ke hari Minggu (perilaku lama: tabel bulanan hanya menampilkan nama hari Senin–Sabtu; `mapDayName` mengembalikan `''` untuk Minggu), sehingga sel Minggu selalu `schedules = 0`. Minggu tetap dapat dipilih sebagai tanggal dan detailnya dirender oleh `calendar.day`.

---

## 4. Implementasi detail tanggal

- Panel detail memakai kembali **`calendar.day`** via `@include('calendar.day', [...])` — tidak ada mekanisme reservasi baru.
- Data yang diteruskan ke include (difilter di controller, bukan di view):
  - `date` = `selectedDate`
  - `holiday` = objek `Holiday` milik tanggal terpilih (atau `null`)
  - `rooms` = rooms terfilter (aktif, building/room filter) dengan eager `building:id,name`
  - `schedules` = `selectedSchedules` (hanya jadwal yang `day` cocok, rentang efektif mencakup tanggal terpilih, dan `room_id` ada di rooms terfilter)
  - `reservations` = `selectedReservations` (hanya reservasi pada tanggal terpilih, sudah role-scoped)
  - `showQuickReserve` = `shouldShowQuickReserve()` (mahasiswa)
  - `quickReserveDay` = `quickReserveDateStatus($selectedDate, $holidayDates)` (enabled/disabled + alasan: `Tanggal sudah lewat`, `Hari libur kampus`, dll.)
  - `showDateCaption => true` → partial quick-reserve menampilkan caption "Tanggal: 10 Jun 2027" (lewat perubahan 1 baris `day.blade.php`).
- **Tanggal terpilih ditampilkan**: header hari lokal Indonesia, mis. `Kamis, 10 Juni 2027` (karena `showMonth` memanggil `Carbon::setLocale('id')` seperti `showDay`/`showWeek`).
- **Kelas & kapasitas**: kartu ruangan `day.blade` menampilkan nama ruang, kapasitas (`40 orang`), tipe, gedung (`Gedung Panel`), jadwal (mata kuliah, jam, dosen, semester), reservasi (purpose, jam, pemohon `user->name`, status), status libur, dan tombol **Reservasi Kelas** khusus mahasiswa.
- **Empty state** (`selectedDate === null`, bulan lampau): kartu `uncp-card` dengan heading "Tidak ada tanggal tersedia" + penjelasan, dan untuk mahasiswa daftar kartu ruangan berisi tombol quick-reserve disabled (`aria-disabled="true"`, alasan `Tidak ada tanggal tersedia`) — mempertahankan kontrak test lama.
- **Backward compatibility view data**: key lama (`days`, `rooms`, `schedules`, `reservations`, `holidays`, `buildings`, `year`, `month`, `roomId`, `buildingId`, `view`, `showQuickReserve`, `quickReserveMonthAnchor`) tetap dikirim; `quickReserveMonthAnchor` tetap dihitung dengan logika anchor yang sama; `reservations`/`schedules` view data tetap berisi seluruh bulan (hanya panel yang difilter).
- Catatan kecil: link "Lihat Minggu Ini" di panel (bagian dari `day.blade`) membawa `selected` di URL, tetapi view minggu hanya membaca `start` sehingga membuka minggu berjalan (dokumentasi limitasi minor sesuai PLAN; `week.blade` tidak diubah).

---

## 5. Availability aggregation

`buildMonthDayMeta($monthWeeks, $rooms, $schedules, $reservations, $holidays)` menghitung seluruh 31/30 sel **in-memory** dari dataset satu bulan (tanpa query per tanggal):

- **Sumber data** (query tetap seperti sebelumnya, semua sekali per request): `rooms` (aktif + filter + eager `building`), `schedules` (`is_active`, overlap rentang bulan), `reservations` (`calendarReservations()` role-scoped, dalam rentang bulan, kini `with('user:id,name')`), `holidays` (dalam rentang bulan). `buildings` dari `getBuildingsForFilter()`.
- **Agregat per tanggal** (`monthDayMeta[Y-m-d]`):
  - `holiday`: nama hari libur atau `null` (dari map tanggal libur).
  - `is_today`: `date === Carbon::today()`.
  - `is_past`: `date < Carbon::today()`.
  - `schedules`: jumlah jadwal aktif yang `day`-nya cocok dengan tanggal tersebut, ruangnya ada di rooms terfilter, dan **rentang `effective_start_date`–`effective_end_date` mencakup tanggal tersebut** (`scheduleCoversDate`, memakai cast date).
  - `pending` / `approved`: jumlah reservasi pada tanggal tersebut dengan status terkait, dari dataset yang sudah **role-scoped oleh `calendarReservations()`** (mahasiswa: own pending + approved; dosen: own pending + approved; admin global: semua; petugas lab: sesuai lab tugas).
  - `free_rooms`: jumlah room terfilter yang **tidak punya jadwal cocok dan tidak punya reservasi terlihat pada tanggal itu** (`total_rooms - jumlah room unik yang terisi`).
  - `total_rooms`: jumlah rooms terfilter.
- **Ketersediaan level slot, bukan penuh sehari**: tidak ada flag "room penuh seharian"; satu jadwal 09:00–11:00 atau satu reservasi hanya menandai ruangan terpakai pada tanggal tersebut untuk agregat, sementara tombol quick-reserve ruangan yang sama pada panel tetap aktif (diuji di `test_cell_free_rooms_indicator_is_slot_based_not_full_day`).
- **Rentang efektif dihormati** di dua tempat: agregat grid (`buildMonthDayMeta`) dan panel (`filterSchedulesForDate` → `scheduleCoversDate`).
- **Konsistensi data**:
  - Reservasi pada tanggal lain dalam bulan yang sama tidak masuk `selectedReservations` (diuji).
  - Jadwal dengan rentang efektif tidak mencakup tanggal terpilih tidak masuk `selectedSchedules` (diuji).
  - Reservasi/pending user lain tidak bocor ke mahasiswa/dosen lain pada agregat (diuji untuk mahasiswa dan dosen vs admin).

---

## 6. Quick Reservation integration

- Alur tetap: tombol di panel → `reservations.create?room_id={id}&reservation_date={selectedDate}` → prefill form existing (`prefillRoomId`, `prefillDate`) → submit ke `reservations.store` existing.
- `room_id` tepat sesuai kartu ruangan (rooms terfilter); `reservation_date` selalu sama dengan tanggal terpilih (`selected=YYYY-MM-DD` → `date` panel → partial quick-reserve).
- Tombol quick-reserve hanya dirender untuk mahasiswa (`showQuickReserve` dari `shouldShowQuickReserve()`); admin dan dosen tidak melihat tombol/link ("Reservasi Kelas" tidak muncul — diuji untuk kedua role).
- Status tombol per tanggal:
  - tanggal terpilih di masa depan non-libur → enabled;
  - tanggal lampau → disabled dengan alasan `Tanggal sudah lewat`;
  - hari libur → disabled `Hari libur kampus`;
  - bulan lampau tanpa tanggal tersedia → disabled `Tidak ada tanggal tersedia` (empty state).
- **One-Hour Cutoff tidak diubah**: validasi backend di `ReservationController::create()/store()` dan `Reservation::isWithinSubmissionWindow()`/`earliestStartForDate()` tetap penentu final; `ReservationOneHourCutoffTest` (23 tes) lulus tanpa perubahan.
- Prefill diverifikasi di test baru: GET `reservations.create` dengan `room_id` + `reservation_date=2027-06-15` → `assertViewHas('prefillRoomId', ...)` dan `assertViewHas('prefillDate', '2027-06-15')`.
- Kompatibilitas `CalendarQuickReservationTest` (20 tes, tanpa editan): anchor default, caption `Tanggal: 10 Jun 2027`, tombol per ruangan di semua view (bulan/minggu/hari), bulan lampau "Tidak ada tanggal tersedia", gating role, filter gedung — semua tetap lulus.

---

## 7. Performance audit

- **Tidak ada query per sel tanggal**: `buildMonthDayMeta`, `filterSchedulesForDate`, dan `filterReservationsForDate` bekerja in-memory di atas koleksi yang sudah di-load.
- **Eager loading user**: ditambahkan `->with('user:id,name')` pada query reservations bulanan (sebelumnya tidak ada, sementara panel `calendar.day` merender `$reservation->user->name` per kartu → potensi N+1). Diuji: 4 reservasi dengan 4 pemohon berbeda → `assertSee` semua nama pemohon dan jumlah query `users` ≤ 2 (auth + eager), `schedules` tepat 1 query, `reservations` tepat 1 query, total query halaman ≤ 14 (konstan, tidak tumbuh dengan jumlah reservasi).
- **Jumlah query halaman bulan**: tetap konstan berapapun jumlah ruangan/tanggal/reservasi di bulan tsb. (rooms + building eager, schedules, reservations, users eager, holidays, pluck building_id, buildings filter + query auth/role) — tanpa loop query.
- **Scope role**: seluruh dataset reservasi bulanan berasal dari `calendarReservations()` yang sudah role-scoped (tidak ada kebocoran reservasi pending milik user lain ke mahasiswa/dosen; diuji pada agregat grid).
- **Agregat efisien**: pengelompokan `groupBy('day')` dan `groupBy(date)` dilakukan sekali di luar loop tanggal, look-up O(1) per sel; `mapDayName` per tanggal memakai regex/`isoFormat` ringan untuk 28–31 sel.
- **Filter gedung**: rooms terfilter juga memfilter himpunan jadwal/reservasi untuk agregat dan panel (room lain di luar filter tidak dihitung di `total_rooms`/`free_rooms`/`schedules`/`pending`).
- **Tidak ada perubahan skema/index**; query reservasi bulanan tetap memakai rentang tanggal existing.

---

## 8. Test results

**Suite baru:** `tests/Feature/CalendarMonthlyGridTest.php` — **19 tes, 292 assertion, PASS** (≈7–9 detik). Time-travel ke `2027-06-09 10:00` (Rabu), seed standar (tanpa room di testing).

| # | Test | Cakupan |
|---|---|---|
| 1 | `test_month_grid_renders_all_dates_in_monday_first_weeks` | Grid 7 kolom, 5 baris untuk Juni 2027, struktur Senin-first, header Senin–Minggu berurutan, 30 tanggal & link `selected=` lengkap, `monthDayMeta` 30 kunci |
| 2 | `test_month_grid_includes_sunday_dates_and_all_weekday_headers` | Tanggal Minggu (6/13/20/27) ada di grid, dapat dipilih, `schedules=0` |
| 3 | `test_month_navigation_links_point_to_adjacent_months_and_preserve_building_filter` | Link prev (Mei 2027), next (Juli 2027), "Hari Ini", filter `building` dipertahankan di navigasi & sel |
| 4 | `test_month_navigation_handles_year_boundary` | Jan 2027 (prev Des 2026) & Des 2026 (next Jan 2027), padding Januari (mulai Jumat), nilai input `date` legacy |
| 5 | `test_legacy_date_month_parameter_still_supported_and_separate_from_selected` | `date=YYYY-MM` lama tetap menentukan bulan; kombinasi `date` + `selected`; `selected` di luar bulan tidak mengubah bulan |
| 6 | `test_selected_date_within_month_renders_detail_panel_for_that_date` | Panel `calendar.day` untuk 2027-06-10: header "Kamis, 10 Juni 2027", ruang/kapasitas/gedung, jadwal & reservasi hanya tanggal itu + pemohon, `aria-current` tepat 1, sel terpilih `is-selected`, filter jadwal/reservasi |
| 7 | `test_invalid_out_of_month_and_array_selected_values_fall_back_to_anchor` | `selected` bulan lain, bulan sebelumnya, tanggal mustahil, non-tanggal, array → fallback anchor tanpa error |
| 8 | `test_default_selection_is_first_available_anchor_and_skips_holiday_today` | Default = anchor hari ini, penanda `is-today`, `is_past`; libur hari ini → anchor 2027-06-10 + caption `Tanggal: 10 Jun 2027` |
| 9 | `test_clicking_past_date_shows_panel_with_disabled_quick_reserve_button` | Klik tanggal lampau → panel "Selasa, 8 Juni 2027", tombol disabled `Tanggal sudah lewat`, `aria-disabled="true"`, tanpa link reservasi |
| 10 | `test_past_month_keeps_disabled_state_and_selected_date_stays_viewable` | Bulan lampau default: `selectedDate=null`, "Tidak ada tanggal tersedia", anchor disabled, grid tetap menampilkan 31 tanggal; memilih tanggal lampau menampilkan panel + `Tanggal sudah lewat` |
| 11 | `test_cell_holiday_indicator_and_holiday_panel_disables_quick_reserve` | Meta `holiday`, badge `calendar-month-ind--holiday` + title, panel memuat objek libur, tombol disabled `Hari libur kampus`, tanpa link reservasi |
| 12 | `test_cell_schedule_aggregation_respects_day_effective_range_and_room_filter` | Agregat jadwal per tanggal menghormati hari (Kamis/Jumat), rentang efektif (full month, single-day, awal bulan, di luar hari efektif), `is_active=false` diabaikan, Minggu = 0 |
| 13 | `test_cell_reservation_aggregation_counts_pending_and_approved_with_role_scoping` | Agregat `pending`/`approved` per tanggal dengan scoping role: mahasiswa (own pending + approved), dosen, admin global (semua pending) |
| 14 | `test_cell_free_rooms_indicator_is_slot_based_not_full_day` | `total_rooms`/`free_rooms`/`schedules`, label "1 kosong"/"2 kosong"; satu jadwal 09:00–11:00 tidak mematikan quick-reserve ruangan yang sama; reservasi menambah pemakaian ruangan |
| 15 | `test_panel_schedules_respect_effective_range_and_day_of_week` | Panel hanya memuat jadwal yang hari + rentang efektif cocok (tidak bocor jadwal Jumat atau jadwal Kamis yang berakhir 3 Juni) |
| 16 | `test_panel_reservations_only_include_selected_date` | Panel hanya memuat reservasi tanggal terpilih + nama pemohon; view data `reservations` bulan tetap utuh |
| 17 | `test_quick_reservation_button_matches_selected_date_for_student_and_hidden_for_other_roles` | Mahasiswa melihat tombol `reservations.create` untuk tiap ruang dengan `reservation_date` = tanggal terpilih (bukan tanggal lain) + prefill `reservations.create`; admin & dosen tidak melihat tombol |
| 18 | `test_building_filter_limits_grid_aggregates_and_panel_rooms` | Filter gedung membatasi rooms, `total_rooms`/`free_rooms`/`schedules`/`pending`, panel hanya ruangan gedung terpilih, link sel mempertahankan filter |
| 19 | `test_month_view_eager_loads_reservation_users_without_n_plus_one` | 4 reservasi/4 pemohon: semua nama tampil, query `users` ≤ 2, `schedules` = 1, `reservations` = 1, total query ≤ 14 |

Perintah: `php vendor/bin/phpunit tests/Feature/CalendarMonthlyGridTest.php` → `OK (19 tests, 292 assertions)`.

Catatan: `php artisan test` tidak tersedia di environment ini (`There is no command "test"`), sehingga dijalankan langsung via `vendor/bin/phpunit` sesuai panduan AGENTS.

---

## 9. Regression results

| Suite / kelompok | Hasil |
|---|---|
| `CalendarQuickReservationTest` (tanpa perubahan) | **20 tes / 271 assertion — PASS** |
| `ReservationOneHourCutoffTest` (tanpa perubahan) | **23 tes / 135 assertion — PASS** |
| Filter regresi gabungan: `Calendar*` + `ReservationOneHourCutoff` + `AuthorizationStage4Test` (termasuk suite baru) | **104 tes / 1029 assertion — PASS** (33,9 dtk) |
| Laravel Pint (file disentuh) | PASS |
| `php -l` `CalendarController.php` & `CalendarMonthlyGridTest.php` | Clean |
| `php artisan view:cache` / `view:clear` | PASS |
| `npm run build` | PASS |
| `git diff --check` | Clean |

Suite lama yang menyentuh kalender (CalendarTest, CalendarQueryTest, AuthorizationStage4Test, CalendarAssetRenderTest, CalendarCssVerificationTest, CalendarQuickReservationTest) semuanya lulus **tanpa modifikasi test lama**. Yang dijalankan dalam filter 104 tes: 19 (baru) + 20 (QuickReservation) + 23 (Cutoff) + AuthorizationStage4 + CalendarTest + CalendarQueryTest + CalendarAssetRenderTest + CalendarCssVerificationTest.

---

## 10. Full suite results

```
php vendor/bin/phpunit
→ 648 tests, 4011 assertions — PASSED (191,1 dtk)
```

Baseline sebelum build: **629 tes / 3718 assertion** → sesudah build: **648 tes / 4011 assertion** (+19 tes, +293 assertion; suite baru menyumbang 292 assertion, selisih 1 dari assertion kondisional existing). Tidak ada test lama yang diubah atau dihapus.

---

## 11. Git status

- **Tidak ada commit, tidak ada staging baru, tidak ada reset/clean.** `HEAD` tetap `6bc7fd2 chore: remove accidental files`.
- Perubahan build ini (relatif terhadap working tree sebelum build):
  - `M app/Http/Controllers/CalendarController.php` (sudah berstatus `M` sebelumnya; build ini menambah perubahan kalender bulanan)
  - `M resources/views/calendar/month.blade.php`
  - `M resources/views/calendar/day.blade.php`
  - `M resources/css/dashboard.css`
  - `?? resources/views/calendar/partials/month-grid.blade.php` (folder `partials/` sudah ada isinya dari pekerjaan Quick Reservation)
  - `?? tests/Feature/CalendarMonthlyGridTest.php`
  - `?? docs/reports/interactive-monthly-calendar-build-report.md`
- Perubahan uncommitted sebelumnya tetap utuh: Quick Reservation (`quick-reserve-button.blade.php`, `CalendarQuickReservationTest.php`, laporan), One-Hour Cutoff (`Reservation.php`, `ReservationController.php`, `reservations/create.blade.php`, `ReservationOneHourCutoffTest.php`, laporan), serta seluruh pekerjaan Stage 1–4 (status `M`/`A` lain di working tree).
- `public/build/*` ter-regenerasi dan di-ignore git.
- `git diff --check` bersih (exit 0).
- Status file lama yang belum di-stage (`index.blade.php`, `week.blade.php`, dll.) tidak berubah oleh build ini.

Rekomendasi: user memutuskan kapan commit/stage untuk rangkaian perubahan (Quick Reservation, One-Hour Cutoff, Interactive Monthly Calendar) — agent tidak melakukan commit.

---

## 12. Risiko dan pekerjaan tersisa

### Risiko / limitasi yang diketahui

1. **QA browser manual belum dilakukan** (desktop/tablet/mobile): verifikasi UI dilakukan lewat feature test (HTML/view data) dan pengecekan CSS terkompilasi. Perilaku visual nyata (lebar sel di 360px, overflow, kontras badge, kerapian grid pada 7 kolom) perlu dicek manual di browser — belum ada alat browser pada sesi ini.
2. **Sel Minggu tanpa jadwal**: mengikuti pola lama `mapDayName` (Senin–Sabtu), jadwal kuliah tidak dipetakan ke hari Minggu. Tanggal Minggu tetap bisa dipilih, detail panel tetap dirender, dan reservasi tetap bisa diajukan (selama bukan libur/lampau).
3. **Label mobile disembunyikan**: pada ≤639px, angka indikator dan label "N kosong" disembunyikan (menyisakan dot berwarna) agar grid 7 kolom muat. Selalu ada fallback `title` di desktop; pada perangkat sentuh informasi jumlah terlihat di panel detail / melalui tanggal terpilih.
4. **`grid overflow-x-auto`**: pada layar sangat sempit, wrap menyediakan scroll horizontal bila konten sel tidak muat, tetapi sel sudah diperkecil agar umumnya muat tanpa scroll.
5. **Link "Lihat Minggu Ini"** di panel (bawaan `day.blade`) mengabaikan tanggal terpilih (membuka minggu berjalan) — perilaku lama yang dipertahankan sesuai PLAN; kandidat penyempurnaan berikutnya.
6. **Agregat `free_rooms`** bersifat informasi ringkas per tanggal (room tanpa jadwal/reservasi terlihat); tidak memperhitungkan tumpang-tindih jam atau kapasitas — sesuai desain slot-level.
7. **Carbon global locale**: `showMonth` memanggil `Carbon::setLocale('id')` seperti `showDay`/`showWeek`; konsisten dengan perilaku existing.
8. **Eager load memakai kolom terbatas** `user:id,name` — jika suatu saat panel butuh kolom user lain, eager load harus disesuaikan (N+1 test akan menangkap regresi query count).

### Pekerjaan tersisa

- Manual browser QA (desktop, tablet, mobile) untuk grid & panel; sesuaikan CSS bila ada tumpang-tindih visual.
- Keputusan user untuk commit/stage seluruh perubahan uncommitted (Quick Reservation, One-Hour Cutoff, Interactive Monthly Calendar) — belum ada commit.
- Opsional (di luar scope build ini, sesuai PLAN): dukungan pemetaan jadwal hari Minggu bila kebijakan jadwal berubah; link "Lihat Minggu Ini" agar mengikuti tanggal terpilih.
