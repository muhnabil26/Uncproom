# Build Report — Quick Reservation Kalender Ketersediaan

- **Fitur:** Tombol **Reservasi Kelas** pada halaman Kalender Ketersediaan untuk mahasiswa.
- **Status:** BUILD SELESAI — siap direview, **belum di-commit, di-stage, atau di-push**.
- **Tanggal:** 27 Desember 2026
- **Workspace:** `D:\laragon\www\uncok`
- **Rencana acuan:** `C:\Users\MSI GAMING\.opencode\plan\uncp-room-calendar-quick-reservation-plan.md`

---

## 1. Ringkasan Eksekutif

Quick Reservation diimplementasikan sebagai jalur cepat menuju halaman dan alur reservasi yang sudah ada:

- Tombol **Reservasi Kelas** hanya dirender untuk pengguna dengan role `mahasiswa`.
- Tombol mengarah ke `GET /reservations/create?room_id={id}&reservation_date={YYYY-MM-DD}`.
- `ReservationController@create` memvalidasi dan menormalisasi query prefill; `reservations.store` beserta validasi, transaksi, lock, approval, notifikasi, log, dan laporan tetap utuh.
- Tombol diintegrasikan ke mode **hari**, **minggu desktop**, **minggu mobile**, dan **bulan** tanpa mengubah `calendar.index`, route, middleware, policy, schema, seeder, atau dependensi.
- Tidak ada sistem reservasi baru. Backend reservasi existing tetap menjadi sumber kebenaran untuk bentrok jadwal, kapasitas, ruangan aktif, hari libur, serta reservasi `pending`/`approved`.

## 2. Keputusan Rencana yang Diimplementasikan

| Keputusan | Implementasi |
|---|---|
| GO memakai rute/page existing | Memakai `reservations.create` dan `reservations.store`; tidak ada route/controller pengganti. |
| Kontrak query prefill | `room_id` harus digit dan cocok dengan ruangan **aktif**; `reservation_date` harus berformat `Y-m-d`, tanggal valid, `>= today`, dan bukan holiday. Nilai tidak valid diabaikan dan tidak memicu 500. |
| `old()` lebih tinggi dari prefill | Opsi ruangan, input tanggal, dan state awal Alpine memakai `old(..., $prefill...)`. |
| Hanya mahasiswa melihat tombol | Flag server `$showQuickReserve = auth()->user()?->isMahasiswa ?? false`; partial juga menjaga flag ini. |
| Tombol aktif berbasis level tanggal | Aktif jika tanggal valid, `>= today`, bukan holiday, dan memiliki anchor; **bukan** dinonaktifkan hanya karena ada jadwal atau reservasi pada tanggal tersebut. |
| Mode hari | Meneruskan tanggal hari yang sedang dibuka. |
| Mode minggu desktop | Setiap sel ruangan × tanggal meneruskan tanggal kolom tersebut. |
| Mode minggu mobile | Memakai anchor mingguan deterministik: tanggal pertama pada minggu tampilan yang `>= today` dan bukan holiday, dengan caption tanggal terlihat. |
| Mode bulan | Memakai anchor bulanan deterministik: tanggal pertama pada bulan tampilan yang `>= today` dan bukan holiday, dengan caption tanggal; bulan lampau menampilkan tombol disabled. |
| Tombol disabled | Menampilkan alasan visual dan `title`/`aria-label`: `Hari libur kampus`, `Tanggal sudah lewat`, atau `Tidak ada tanggal tersedia`. |
| Filter gedung | Diteruskan melalui query existing; tombol hanya muncul untuk ruangan pada hasil filter. |

## 3. Daftar File dan Kesesuaian Scope

### File implementasi (tepat 8 file: 6 existing diubah + 2 baru)

| # | File | Ringkasan perubahan |
|---|---|---|
| 1 | `app/Http/Controllers/ReservationController.php` | `create(Request $request)` menormalisasi `room_id`/`reservation_date` ke `$prefillRoomId`/`$prefillDate`; hanya ruangan aktif yang dapat di-prefill. |
| 2 | `app/Http/Controllers/CalendarController.php` | Menambahkan `$showQuickReserve` dan helper metadata status tanggal; menghitung anchor/status per mode dari `$holidays` yang sudah di-query tanpa query per ruangan. |
| 3 | `resources/views/reservations/create.blade.php` | Menerapkan prefill pada opsi ruangan, nilai input tanggal, dan state awal Alpine dengan prioritas `old()`. |
| 4 | `resources/views/calendar/day.blade.php` | Card ruangan menjadi flex column dan footer berisi tombol. |
| 5 | `resources/views/calendar/week.blade.php` | Tombol di setiap sel tanggal desktop dan footer card mobile dengan caption anchor mingguan. |
| 6 | `resources/views/calendar/month.blade.php` | Tombol di sel ruangan sticky kiri dengan caption anchor bulanan; wrapper tabel `overflow-x-auto`. |
| 7 | `resources/views/calendar/partials/quick-reserve-button.blade.php` | **Baru.** Partial tombol bersama: ikon kalender existing, state aktif/disabled, caption, aksesibilitas, ukuran compact, dan label `Reservasi Kelas`. |
| 8 | `tests/Feature/CalendarQuickReservationTest.php` | **Baru.** 20 test fitur (271 assertion) untuk role, mode kalender, prefill, keamanan query, validasi backend, bentrok waktu, dan alur submit. |

### File laporan

| # | File | Keterangan |
|---|---|---|
| 9 | `docs/reports/calendar-quick-reservation-build-report.md` | Laporan BUILD ini; diminta eksplisit di luar estimasi 8 file implementasi. |

### Catatan scope

- Tidak ada perubahan pada `routes/web.php`, middleware, policy, request validation, model, migration, schema, seeder, factory, CSS, dependensi, layout, notifikasi, laporan, QR, atau PWA.
- `resources/views/calendar/index.blade.php` tercatat modified di working tree karena pekerjaan Stage 1–4 sebelumnya; **tidak diubah pada BUILD ini** dan tetap berfungsi (diverifikasi lewat 114 test terkait).
- Artefak `npm run build` dihasilkan di `public/build` (git-ignored) dan tidak menambah file source/scope.
- Perubahan Stage 1–4 yang sudah ada sebelumnya, termasuk isi Git index pengguna, dipertahankan apa adanya. Tidak ada reset, checkout paksa, clean, amend, commit, push, atau staging baru.

## 4. Implementasi Backend Prefill

`ReservationController@create(Request $request)`:

- Memuat ruangan aktif beserta `building` seperti perilaku sebelumnya.
- `room_id`:
  - Hanya menerima string digit atau integer.
  - Dikonversi ke integer dan harus ada di daftar ruangan aktif (`active()`).
  - Array, negatif, pecahan, non-digit, ID tidak ada, dan ruangan nonaktif diabaikan (`$prefillRoomId = null`).
- `reservation_date`:
  - Hanya menerima format persis `YYYY-MM-DD` dengan regex.
  - Divalidasi dengan `checkdate()` dan parsing Carbon format ketat.
  - Ditolak jika `< Carbon::today()` atau terdaftar sebagai holiday melalui `Holiday::whereDate('date', ...)->exists()`.
  - Tanggal lampau, holiday, format salah, atau tanggal kalender tidak valid diabaikan (`$prefillDate = null`).
- `$prefillRoomId` dan `$prefillDate` selalu dikirim ke `reservations.create`.
- Parameter query lain (`start_time`, `end_time`, `purpose`, `participant_count`, dll.) tidak dibaca dan tidak diprefill.
- `store()` dan seluruh method reservasi lain tidak diubah.

## 5. Implementasi UI Kalender dan Halaman Reservasi

### Partial tombol bersama

`resources/views/calendar/partials/quick-reserve-button.blade.php` menerima:

- `$room`, `$date`, `$enabled`, `$disabledReason`, `$showDateCaption`, opsional `$compact`.
- Guard `$showQuickReserve` agar tombol tidak pernah tampil jika flag role false.
- **State aktif:** anchor `<a>` menuju `reservations.create` dengan query `room_id` dan `reservation_date`, ikon kalender mengikuti ikon existing proyek, label selalu `Reservasi Kelas`.
- **State disabled:** `<button type="button" disabled aria-disabled="true">` dengan `title`, `aria-label`, dan teks alasan yang terlihat.
- **Caption:** menampilkan `Tanggal: {D MMM YYYY}` (locale `id`) hanya pada konteks yang memerlukannya (minggu mobile dan bulan).
- **Compact:** memakai `.uncp-btn-primary` + utilitas ber-`!` (`!px-2`, `!py-1.5`, `!text-[11px]`, `!gap-1`) agar benar-benar menimpa CSS komponen unlayered, ditambah `whitespace-nowrap`, `w-full`, dan ikon lebih kecil.

### Integrasi mode

- **Hari:** tombol berada di footer card ruangan (`mt-auto`), memakai tanggal halaman dan status holiday/validasi level tanggal.
- **Minggu desktop:** tombol compact ada di bagian bawah setiap sel `ruangan × tanggal`; tanggal diambil dari kolom masing-masing, status holiday/lampau dinonaktifkan per sel.
- **Minggu mobile:** tombol berada di footer setiap card ruangan; memakai anchor mingguan global dengan caption tanggal terlihat.
- **Bulan:** tombol compact berada di bawah nama/kapasitas ruangan pada sel sticky kiri; memakai anchor bulanan global dan caption tanggal. Wrapper tabel memakai `overflow-x-auto` agar tidak terpotong.
- **Halaman create:** `option` ruangan dan input tanggal memakai nilai prefill bila `old()` kosong; state Alpine (`room_id`, `reservation_date`) diinisialisasi dari nilai yang sama sehingga preview ruangan, validasi hari libur, dan alur `onRoomChange` existing tetap berjalan.

## 6. Keamanan, Otorisasi, dan Integritas Alur Lama

- Visibilitas tombol dihitung di server berdasarkan role `mahasiswa`; admin dan dosen tidak menerima markup tombol maupun link quick reservation.
- Tidak menambahkan middleware `role:mahasiswa` ke rute reservasi; akses `reservations.create` existing untuk admin/dosen tetap tersedia dan diuji.
- Query prefill divalidasi ketat terhadap array injection, nilai non-digit, ID tidak ada/nonaktif, format tanggal salah, tanggal lampau, dan holiday; tidak ada error 500.
- Output Blade tetap ter-escape; `@json` dipakai untuk state awal Alpine; tidak ada query parameter yang dirender mentah sebagai HTML.
- Submit tetap melalui `StoreReservationRequest` dan `ReservationController@store` existing:
  - ruangan nonaktif/tidak ada ditolak validasi;
  - tanggal lampau, holiday, dan format invalid ditolak;
  - jadwal kuliah yang overlap dan reservasi `pending`/`approved` yang overlap memblokir slot;
  - status `cancelled`, `expired`, `rejected` dan slot bersebelahan tidak memblokir sesuai perilaku existing;
  - `user_id`, `status`, `verification_token` yang dikirim klien tidak dipakai; reservasi baru tetap milik `auth()->user()` dengan status `pending`, transaksi/lock, log, dan notifikasi existing.
- Guest diarahkan ke login; mahasiswa belum terverifikasi tetap diarahkan middleware `ensure.student.verified`.

## 7. Cakupan Test Otomatis

File baru: `tests/Feature/CalendarQuickReservationTest.php` — **20 test, 271 assertion**, semuanya lulus.

| Kelompok requirement | Test |
|---|---|
| Visibilitas mahasiswa di semua mode | `test_mahasiswa_sees_quick_reservation_button_in_every_calendar_view` |
| Admin & dosen tidak melihat tombol; akses create existing tetap ada | `test_admin_and_dosen_do_not_see_quick_reservation_button` |
| Mode hari: link ruangan+tanggal membuka form existing | `test_day_button_link_opens_existing_create_form_with_prefill` |
| Prefill ruangan/tanggal & prioritas `old()` | `test_create_prefills_room_and_date_and_old_input_takes_precedence` |
| URL/query tampering: array, non-digit, ID/ruangan nonaktif, tanggal invalid/lampau/holiday, parameter ekstra | `test_create_ignores_invalid_and_malicious_prefill_parameters` |
| Tombol hari disabled untuk tanggal lampau/holiday + alasan | `test_day_button_is_disabled_for_past_and_holiday_dates` |
| Mode minggu: tanggal sel desktop, alasan disabled, anchor + caption mobile | `test_week_view_uses_cell_dates_and_holiday_aware_mobile_anchor` |
| Mode bulan: anchor deterministik, caption, bulan lampau disabled | `test_month_view_uses_deterministic_anchor_caption_and_disables_past_month` |
| Filter gedung di semua mode | `test_building_filter_limits_rooms_and_quick_reservation_buttons_in_all_views` |
| Jadwal/reservasi pada tanggal tidak menonaktifkan tombol | `test_existing_schedule_or_reservation_does_not_disable_quick_reservation_button` |
| Hanya ruangan aktif ditawarkan di kalender/create | `test_calendar_and_create_form_only_offer_active_rooms` |
| Backend menolak ruangan nonaktif/tidak ada | `test_backend_rejects_inactive_and_nonexistent_room_ids` |
| Backend menolak tanggal lampau, holiday, dan invalid | `test_backend_rejects_past_holiday_and_invalid_dates` |
| Konflik jadwal memblokir overlap | `test_schedule_conflict_blocks_overlapping_submission` |
| Slot bersebelahan dengan jadwal diterima | `test_adjacent_schedule_slot_is_accepted` |
| Reservasi `pending` dan `approved` memblokir overlap | `test_pending_and_approved_reservations_block_overlapping_submissions` |
| Status `cancelled`, `expired`, `rejected` tidak memblokir | `test_cancelled_expired_and_rejected_reservations_do_not_block_submission` |
| Slot bersebelahan dengan reservasi diterima | `test_adjacent_reservation_slot_is_accepted` |
| Submit lewat alur lama: status pending, owner, log, notifikasi, anti-spoof field | `test_prefilled_values_submit_through_existing_reservation_flow` |
| Guest dan mahasiswa belum terverifikasi tetap terblokir | `test_guest_and_unverified_student_cannot_access_quick_reserve_routes` |

## 8. Hasil Verifikasi

| Pemeriksaan | Hasil |
|---|---|
| Test baru `CalendarQuickReservationTest` | **LULUS** — 20/20 test, 271 assertion. |
| Test regresi terkait (Calendar, Reservation, Authorization Stage 4, BladeEncoding) | **LULUS** — 114/114 test, 792 assertion. |
| Full suite PHPUnit (dengan PATH PHP 8.4) | **LULUS** — 606/606 test, 3.583 assertion. |
| Isolasi `MaintenanceReportConcurrencyTest` | **LULUS** — 3/3 test, 42 assertion setelah `php` tersedia di PATH; kegagalan awal murni karena worker `proc_open` memanggil `php` tanpa PATH, bukan regresi kode. |
| `vendor/bin/pint --dirty --format agent` | **LULUS**. |
| `npm run build` | **LULUS**; CSS final `public/build/assets/app-CaesuT2h.css` memuat utilitas compact penting (`!gap-1`, `!px-2`, `!py-1.5`, `!text-[11px]`), `whitespace-nowrap`, `w-3.5`, `mt-auto`, dan border/opacity yang dipakai partial. |
| `php artisan view:cache` lalu `view:clear` | **LULUS** — seluruh Blade berhasil dikompilasi, lalu cache dibersihkan. |
| `php artisan route:list --path=reservations` / `--path=calendar` | **SESUAI** — 8 route reservasi existing dan 1 route kalender; tidak ada route baru. |
| `php -l` file PHP yang diubah/ditambah | **LULUS** — tidak ada syntax error. |
| `git diff --check` | **BERSIH** — tidak ada whitespace error. |
| Pemeriksaan log Laravel | Tidak ada error baru dari fitur ini; entri error di log merupakan riwayat lama di luar BUILD (koneksi MySQL/test lama). |
| Pemeriksaan halaman kalender & reservasi | Terverifikasi melalui render HTTP nyata pada feature test untuk keempat konteks tampilan, halaman create, role mahasiswa/admin/dosen, guest, filter gedung, serta submit ke halaman index. |

## 9. Perubahan yang Sengaja Tidak Dilakukan

- Tidak ada migration, perubahan schema, model, factory, seeder, atau data database.
- Tidak ada perubahan route, middleware, role/permission, policy, atau `StoreReservationRequest`.
- Tidak ada perubahan pada `store()`, approval/reject/cancel, notifikasi, log, laporan, QR, PWA, layout, service worker, atau dependensi.
- Tidak ada redesign kalender atau penambahan pemilihan tanggal individual pada mode bulan.
- Tidak ada perubahan pada test existing untuk meloloskan fitur baru.
- Tidak ada commit, push, amend, reset, checkout paksa, clean, atau staging baru.

## 10. Risiko, Keterbatasan, dan Tindak Lanjut

1. **Mode bulan memakai anchor deterministik**, bukan pemilihan hari individual, sesuai keputusan rencana; caption tanggal membuat tanggal yang diteruskan terlihat jelas. Jika produk menginginkan pemilihan hari per sel di mode bulan, diperlukan redesign terpisah.
2. **Mode minggu mobile memakai anchor mingguan**, sedangkan pemilihan tanggal individual tersedia pada sel tabel desktop. Ini sesuai keputusan rencana dan ditampilkan lewat caption.
3. **Ketersediaan sebenarnya per slot jam.** Tombol aktif tidak menjamin slot jam tertentu kosong; `pending` milik pengguna lain yang tersembunyi di kalender tetap ditolak backend saat overlap. Ini perilaku yang diinginkan dan diuji.
4. **Verifikasi visual browser manual** pada viewport 375px/768px/1280px belum dijalankan oleh agent ini; verifikasi dilakukan lewat render HTML feature test, kompilasi Blade, dan pengecekan CSS hasil build. Disarankan satu kali QA visual cepat sebelum rilis untuk memastikan kenyamanan scroll horizontal tabel minggu/bulan pada perangkat nyata.
5. **Lingkungan test Windows:** test concurrency membutuhkan direktori PHP 8.4 pada PATH agar proses worker `php artisan` dapat dijalankan. Ini catatan lingkungan, bukan perubahan kode.
6. **Pekerjaan Stage 1–4 yang belum di-commit** tetap ada di working tree/index pengguna dan tidak disentuh; review serta commit akhir tetap menjadi keputusan pengguna.

## 11. Kesimpulan dan Status Git

Implementasi Quick Reservation selesai dalam batas **8 file implementasi** (6 existing + 2 baru) ditambah **1 laporan build** yang diminta. Seluruh acceptance criteria yang dapat diverifikasi otomatis terpenuhi: role visibility, seluruh mode kalender, prefill tervalidasi, URL tampering ditolak aman, validasi backend existing tetap otoritatif, dan alur reservasi lama tetap berjalan. Test baru, regresi terkait, full suite, Pint, build Vite, kompilasi Blade, pemeriksaan route, lint PHP, dan `git diff --check` lulus.

**Status Git:** perubahan BUILD dibiarkan **uncommitted dan unstaged**; tidak ada commit atau push. Laporan tersimpan di `docs/reports/calendar-quick-reservation-build-report.md`.
