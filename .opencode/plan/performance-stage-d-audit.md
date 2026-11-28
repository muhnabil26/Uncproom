# Phase 4 Stage D — Audit: Export Streaming & Limit

**Project:** UNCP Room (Laravel, PHP 8.4) · **Tanggal:** 2026-11-28 · **Branch:** `main` @ `896a012`
**Mode:** AUDIT ONLY — tidak ada kode produksi diubah.
**Kondisi lingkungan:** working tree bersih; MySQL Laragon **aktif** (EXPLAIN + uji junk-date dijalankan terhadap `uncok_room` dev; DB dev kecil: 1 reservasi, 6 user, 28 room, 1 gedung, 0 jadwal — skala dev tidak mewakili produksi).

---

## 1. Ringkasan Eksekutif

Fitur export (`reports.pdf`, `reports.excel`) memuat **seluruh** reservasi yang cocok filter ke memori PHP tanpa batas baris, tanpa validasi input, dan (untuk Excel) **duplikat data** (model Eloquent → array → workbook PhpSpreadsheet in-memory). PDF merender seluruh baris ke DOM DomPDF. Kombinasi: **risiko OOM/timeout kelas HIGH untuk admin tanpa filter**, ditunjang bukti EXPLAIN bahwa filter tanggal memakai `whereDate()` sehingga **index Stage A (`reservations_reservation_date_index`) tidak terpakai** (full scan `type=ALL`).

Tidak ditemukan kebocoran data antar-role: scoping `user_id` untuk mahasiswa/dosen dan 403 untuk role lain sudah benar di kedua method. Temuan lain: filename PDF mengandung karakter `:` (tidak valid Windows), logika scoping terduplikasi 2×, dan bug fungsional di halaman laporan (`$stats` tidak pernah di-pass → ringkasan selalu 0) yang **di-flag, bukan diperbaiki** di Stage D.

## 2. Inventaris Fitur Export

| Endpoint | Route | Controller | Library | Data & Relasi |
|---|---|---|---|---|
| `GET /reports` | `reports.index` (web.php:130) | `ReportsController::index` (17-34) | — (hanya render form) | tak ada query |
| `GET /reports/pdf` | `reports.pdf` (web.php:131) | `ReportsController::pdf` (39-90) | `barryvdh/laravel-dompdf` 3.1.2 | `Reservation` + eager `user:id,name,email,role_id` + `room:id,name,code,type,capacity,building` |
| `GET /reports/excel` | `reports.excel` (web.php:132) | `ReportsController::excel` (95-159) | `maatwebsite/excel` 4.0.6 (PhpSpreadsheet) | sama + array 13 kolom per baris (`$safeData`) |

Semua endpoint dalam grup `auth` (`web.php:48`) — **tanpa** middleware role; otorisasi via scoping di controller. View terkait: `reports/index.blade.php`, `reports/pdf/reservation_report.blade.php`.

QrCode (`/qr/…`, QrCodeController) export gambar per-reservasi tunggal — bukan dataset besar, **di luar scope**.

## 3. Temuan Berdasarkan Tingkat Risiko

### HIGH

**D-1 — Excel: tanpa batas baris, eager penuh, duplikasi memori.**
Bukti:
- `ReportsController.php:132-134` — `->orderBy(…)->orderBy(…)->get()` tanpa `limit`; admin tanpa filter = **seluruh tabel**.
- `ReportsController.php:112` — eager `user` + `room` (nested `building`) → 3 set model per N baris.
- `ReportsController.php:137-154` — seluruh N baris di-convert lagi ke `array $safeData` (13 kolom/baris) → **dua salinan data di memori**.
- `app/Exports/ReservationExport.php:11-23` — `FromArray`: PhpSpreadsheet menulis workbook **in-memory**; `Excel::download` (L158) menahan workbook penuh + buffer response.
Dampak estimasi: peak memori ≈ O(N) model×(1+relasi) + O(N) array + O(N) XML sharedStrings. Di produksi (riwayat audit: tabel reservasi akan tumbuh; 50 ribu baris → ratusan MB–GB) → OOM atau `memory_limit`/timeout request. **Terbukti** (struktur kode); ukuran produksi = estimasi.

**D-2 — PDF: tanpa batas baris, DOM linear.**
Bukti:
- `ReportsController.php:74-76` — `->get()` tanpa batas.
- `reservation_report.blade.php:115-127` — loop `@foreach` seluruh baris → DOM DomPDF O(N) (markup ~1 KB/baris) + PDF bytes in-memory.
Dampak: DomPDF jauh lebih lapar daripada xlsx; 10-50 ribu baris = crash hampir pasti. **Terbukti** (struktur); threshold = estimasi.

### MEDIUM

**D-3 — Tanpa limit, tanpa rentang default, tanpa validasi input.**
Bukti:
- Tak ada `limit()`/`maxRecords` di `pdf` maupun `excel` (39-159).
- Tak ada FormRequest/`validate()`; `start_date`/`end_date` dipakai mentah (`L58-63, 116-121`).
- **Terbukti (uji DB live, MySQL 8 strict):** `date(reservations.reservation_date) >= 'garbage'` → **error 1525 "Incorrect DATE value"** → endpoint export 500 (robustness/DoS ringan via URL langsung; UI form tak bisa mengirim ini karena `<input type=date>`).
- `status`/`building`/`room` tak divalidasi; bound parameter (tidak SQL-injection), nilai junk → 0 baris (aman).
- Mahasiswa/dosen tanpa filter tanggal = **sejarah pribadi tanpa batas** (data pribadi kecil, dampak minor).

**D-4 — `whereDate()` membuat index Stage A tidak terpakai (BUKTI EXPLAIN).**
Bukti:
- `ReportsController.php:59,62,117,120` — `whereDate('reservation_date','>=',…)` → SQL `date(reservation_date) >= ?` (fungsi membungkus kolom).
- EXPLAIN (dev DB, MySQL 8.0.30):
  - `date(reservation_date) >= ? AND … <= ?` → `type=ALL`, `key=NULL` (**full scan**).
  - `user_id = ?` saja → `type=ref`, `key=reservations_user_id_foreign` ✓.
  - tanpa filter → `type=ALL` + `Using filesort` (ORDER BY 2 kolom — wajar tanpa index sort komposit).
- Pola sama (keluar scope export, di-flag): `CalendarController.php:84` (`whereDate` view hari), `Room::hasConflict` (`app/Models/Room.php:103`), `Reservation::hasTimeConflict` (`app/Models/Reservation.php:185`).
- Perbaikan: `where('reservation_date','>=',$v)` pada kolom DATE identik hasil, memakai `reservations_reservation_date_index` (Stage A) → range scan.

**D-5 — Nama file PDF mengandung `:` dan spasi.**
Bukti: `ReportsController.php:79,89` — `$now = now()->format('d M Y H:i')` → `laporan-reservasi-28 Nov 2026 14:30.pdf`. `:` tidak valid di Windows (penanganan tergantung browser). Excel sudah benar (`L156`: `Y-m-d_H-i-s`).

### LOW

**D-6 — Logika scoping terduplikasi** di `pdf` (L49-55) dan `excel` (L101-109); risiko drift (perubahan role salah satu lupa).

**D-7 — Bug fungsional halaman laporan (di-flag, di luar Stage D):** `reports/index.blade.php:50-71` menampilkan ringkasan dari `$stats['total'] ?? 0`, tetapi `ReportsController::index` (L30-33) **tidak pernah** pass `$stats` → ringkasan selalu 0 saat filter aktif. Juga: form select `format` (L37-41) tak berdampak (action selalu `reports.pdf`; L14), `$canExportAll`/`$type`/`$buildingId`/`$roomId` tak dipakai view.

**D-8 — Artefak escape formula:** `escapeExcelValue` (L164-175) mem-prefix `'` ke nilai yang mulai `= + - @`. Nilai xlsx ditulis sebagai **string** shared (bukan formula) oleh FromArray → escape = defense-in-depth; efek samping: kutip `'` terlihat di sel (mis. tujuan "- sesuatu" tampil `'- sesuatu`).

**D-9 — Partial select dengan nested relation penuh:** `room:id,…,building` memuat seluruh kolom `building` per room (tabel kecil; minor).

## 4. Keamanan (D-5 audit)

| Aspek | Status |
|---|---|
| Authorization endpoint | ✅ grup `auth`; scoping: mahasiswa/dosen → `user_id` sendiri (pdf L49-52, excel L101-104); admin → semua; role lain → 403 (pdf L53-54, excel L107-108). Dibuktikan test existing (`ReportsExportTest:67-90, 143-148, 92-115`). |
| Kebocoran antar-role | ✅ tidak terdeteksi (scope user_id; data gedung/ruangan bukan rahasia). |
| Validasi input | ⚠️ tanggal tanpa validasi → HTTP 500 (bukti §D-3); status/gedung/ruangan bound & aman. |
| Formula injection CSV/XLSX | ✅ `escapeExcelValue` + sel xlsx bertipe string (dua lapis). |
| Nama file | ⚠️ PDF mengandung `:` (D-5); server-generated, bukan user-supplied (tidak ada filename-injection). |

## 5. Rekomendasi Teknis (D-4)

Kompatibilitas library: `maatwebsite/excel` 4.0.6 mendukung `FromQuery` + `WithChunkReading` + `WithMapping`; `barryvdh/laravel-dompdf` tidak mendukung streaming (DOM penuh) → PDF hanya bisa **dibatasi**.

1. **D-4 dulu (tanpa ubah hasil):** ganti `whereDate` → `where('reservation_date', …)` di `pdf()`/`excel()` (index-friendly, hasil identik untuk kolom DATE). Opsi terpisah (keputusan user): perbaiki juga `whereDate` di `CalendarController:84`, `Room::hasConflict:103`, `Reservation::hasTimeConflict:185`.
2. **Batasi baris (cap) via config:** `reports.excel_max_rows` (default 5000), `reports.pdf_max_rows` (default 1000) — cap `min()` pada query; bila terpotong, PDF menampilkan keterangan "Data ditampilkan: X dari Y (dibatasi)" di footer (hanya terlihat saat melebihi cap), Excel flag via header `X-Export-Truncated: 1` (tanpa ubah tampilan sheet).
3. **Excel streaming chunked:** `ReservationExport` → `FromQuery` + `WithChunkReading` (chunk 100) + `WithMapping` (pindahkan `escapeExcelValue` ke `map()`); `WithHeadings`/`WithStyles` dipertahankan (kompatibilitas; auto-size tetap dipanggil 1×). Konstruksi berubah: `new ReservationExport($query)` (Builder, bukan array) — internal, bukan public API. Efek: memori per-chunk, tanpa duplikat array N.
4. **PDF:** cap + keterangan terpotong + **sanitasi nama file** (`laporan-reservasi-2026-11-28_14-30.pdf`).
5. **Ekstraksi `scopedQuery(User, filters): Builder`** satu method dipakai `pdf()`/`excel()` (menghapus duplikat D-6; logika role tetap identik).
6. **Tidak direkomendasikan:** `cursor()`/`lazy()` (tak cocok untuk `Excel::download` in-memory; `FromQuery` sudah streaming-nya), `chunk()` ke array (membuang manfaat), temp file manual (Excel 4.x sudah tulis via temp internal).
7. **Timeout/OOM:** dengan cap + chunk, durasi & memori berbatas; `memory_limit`/`max_execution_time` produksi disarankan ditinjau (config saja, tanpa kode).

## 6. Rencana Test (D-6)

Test existing `ReportsExportTest` (8) **tetap pass tanpa diubah** (assert header/attachment/sharedStrings — kompatibel).

File baru `tests/Feature/ReportsExportStageDTest.php`:
1. **Akurasi hasil:** N reservasi (mix status/tanggal) → export excel: unzip xlsx, hitung baris `<row` di `xl/worksheets/sheet1.xml` = N + assert sharedStrings berisi tujuan spesifik.
2. **Filter tanggal:** reservasi di luar rentang tidak muncul; di rentang muncul (memvalidasi D-4: hasil identik vs `whereDate` lama).
3. **Cap:** config override kecil (mis. 5) + 12 baris → sheet = 5 baris data + header truncation (Excel)/keterangan (PDF).
4. **Authorization matriks:** 4 role × 2 endpoint — mahasiswa/dosen hanya baris sendiri (string purpose user lain tak ada di sharedStrings); role tak-terdefinisi → 403; admin → semua.
5. **Dataset besar:** 2.000 reservasi (SQLite) → 200 pada kedua endpoint; log durasi (proxy; xdebug di test environment tidak praktis — **tidak di-klaim** pengukuran memori).
6. **Konsistensi:** judul kolom xlsx = `WithHeadings` lama; PDF 200 + `Content-Type: application/pdf`.
7. **Regresi injeksi formula:** test existing tetap pass.

Benchmark (skrip sementara, **tidak di-commit**, dihapus setelahnya): 2.000 baris SQLite — ukur durasi + `memory_get_peak_usage()` sebelum (kode saat ini) vs sesudah (chunked+cap). MySQL dev terlalu kecil untuk benchmark query; metrik query-count tak relevan di sini (query per endpoint tetap 1× utama + cap).

## 7. Risiko Regresi

| Perubahan | Risiko | Mitigasi |
|---|---|---|
| `whereDate` → `where` | beda hasil? | Identik untuk kolom DATE (uji §test 2); EXPLAIN memvalidasi index terpakai |
| Cap baris | **perubahan output** (truncasi) | Default tinggi (5000/1000); hanya terpicu saat melebihi; keterangan terpotong ditampilkan; dikomunikasikan di laporan commit |
| FromArray → FromQuery+Chunk | urutan baris / tipe sel | `WithChunkReading` menjaga urutan global sesuai ORDER BY; `WithMapping` mempertahankan shape baris & escape |
| Sanitasi nama file | test header? | Test existing assert `attachment` saja ✓ |
| Ekstraksi scopedQuery | drift scoping | Test matriks role mengunci per endpoint |
| `WithStyles` auto-size | performa saat besar | tetap 1× (sifat `WithStyles` post-build) |

## 8. Kesimpulan & Urutan Implementasi

**Prioritas:**
1. **HIGH** — cap baris + chunked Excel (D-1/D-2/D-3): menghilangkan O(N) tanpa batas.
2. **MEDIUM** — `whereDate`→`where` (D-4, bukti EXPLAIN) + validasi tanggal (FormRequest ringan: `date` format, reject junk → 422 alih-alih 500).
3. **MEDIUM** — sanitasi nama file PDF (D-5).
4. **LOW** — unified `scopedQuery` (D-6); D-7/D-8/D-9/10: hanya flag (D-7 bug fungsional butuh keputusan user; escape quote-artifact dipertahankan demi kompatibilitas).

**Urutan commit yang diusulkan (build phase):**
- `perf(reports): use index-friendly date comparison for export queries` (D-4 + validasi tanggal → 422)
- `perf(reports): bound export size, stream Excel via chunked FromQuery` (cap + FromQuery/WithChunkReading/WithMapping + unified scopedQuery + filename PDF + keterangan truncasi)
- `docs: add performance stage D report and audit`

**Tidak dikerjakan:** migration baru, index baru, perubahan view form laporan (D-7), perubahan scoping/role, QrCode export.

---

## Status

Audit selesai — **kode belum diubah**. Menunggu persetujuan Build Mode Stage D.
