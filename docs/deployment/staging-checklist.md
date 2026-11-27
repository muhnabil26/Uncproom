# Checklist Pengujian Staging

**UNCOK Room v1.0.0 — SIRU UC Palopo**

---

## Autentikasi & Role

- [ ] Login sebagai **Super Admin** → dashboard admin muncul, menu lengkap
- [ ] Login sebagai **Admin Kampus** → dashboard admin muncul, menu lengkap
- [ ] Login sebagai **Petugas Lab** → dashboard lab muncul, hanya lab yang ditugaskan
- [ ] Login sebagai **Dosen** → dashboard dosen muncul, hanya reservasi sendiri
- [ ] Login sebagai **Mahasiswa** → dashboard mahasiswa muncul, hanya reservasi sendiri
- [ ] Logout berfungsi → redirect ke `/login`, session bersih
- [ ] Akun nonaktif (`is_active=false`) ditolak login dengan pesan "Akun Anda telah dinonaktifkan"
- [ ] Akses langsung ke `/dashboard` tanpa login → redirect ke `/login`

## Rate Limiting (H1 Fix)

- [ ] 5× login gagal berturut-turut dari IP sama → request ke-6 menampilkan "Terlalu banyak percobaan login"
- [ ] Login sukses setelah 5 gagal berhasil (counter reset)
- [ ] Logout → login lagi dengan password salah → bukan rate-limit error
- [ ] Email case-insensitive: `ADMIN@UNCOK.AC.ID` dan `admin@uncok.ac.id` terkena rate limit bersama
- [ ] IP berbeda tidak berbagi rate limit (5 kegagalan dari IP A tidak blokir IP B)

## CRUD Gedung & Ruangan

- [ ] Super Admin dapat membuat gedung baru
- [ ] Super Admin dapat mengedit gedung
- [ ] Super Admin dapat menghapus gedung (jika tidak ada ruangan)
- [ ] Petugas Lab **tidak bisa** mengakses halaman manajemen gedung
- [ ] Dosen/Mahasiswa **tidak bisa** membuat gedung
- [ ] Upload foto ruangan berhasil (max 2MB, format jpeg/png/webp/gif)
- [ ] Foto tersimpan di `storage/app/public/rooms/` dan tampil via symlink
- [ ] Unique constraint `(building_id, code)` mencegah duplikat kode ruangan per gedung

## Pembatasan Akses Petugas Lab

- [ ] Petugas Lab hanya melihat lab yang ditugaskan di dashboard
- [ ] Petugas Lab bisa approve/reject reservasi lab tugasnya
- [ ] Petugas Lab **tidak bisa** approve reservasi lab di gedung lain
- [ ] Petugas Lab **tidak bisa** mengakses menu Gedung atau Fasilitas

## Jadwal & Reservasi

- [ ] Pengajuan reservasi berhasil untuk tanggal depan
- [ ] Tanggal masa lalu ditolak ("Tanggal reservasi tidak boleh di masa lalu")
- [ ] Tanggal hari libur kampus ditolak
- [ ] Waktu mulai < waktu selesai divalidasi
- [ ] Jumlah peserta ≤ kapasitas ruangan
- [ ] Reservasi dengan waktu bentrok ditolak (double booking protection)
- [ ] Reservasi bersebelahan (misal 08:00–10:00 dan 10:00–12:00) diterima
- [ ] Konflik dengan jadwal kuliah aktif terdeteksi dan ditolak

## Approval Workflow

- [ ] Admin approve → status berubah `approved`, notifikasi dikirim ke pemohon
- [ ] Admin reject → status `rejected`, alasan tercatat, notifikasi dikirim
- [ ] Pemohon cancel → status `cancelled`, notifikasi dikirim ke admin
- [ ] Admin cancel (atas nama sistem) → status `cancelled`, notifikasi dikirim ke pemohon
- [ ] Reservasi `expired` tidak bisa diubah kembali
- [ ] Audit log (`reservation_logs`) mencatat setiap perubahan status

## Double Booking (MySQL InnoDB)

- [ ] Concurrent test berjalan dengan koneksi MySQL `mysql_test`
- [ ] `lockForUpdate()` mencegah dua reservasi overlapping pada slot sama
- [ ] Foreign key constraints aktif (cascade on delete)

## Notifikasi

- [ ] Notifikasi masuk saat pengajuan reservasi dibuat
- [ ] Notifikasi masuk saat reservasi di-approve
- [ ] Notifikasi masuk saat reservasi di-reject
- [ ] Notifikasi masuk saat reservasi di-cancel
- [ ] Notifikasi masuk saat reservasi expired otomatis
- [ ] Tombol "mark as read" berfungsi per-notifikasi
- [ ] Tombol "mark all as read" berfungsi
- [ ] Badge unread count di navbar update real-time
- [ ] User A tidak bisa membaca notifikasi User B

## Scheduler Expiry

- [ ] Command `reservations:expire-pending` berjalan via cron setiap menit
- [ ] Reservasi pending dengan `expire_at <= now` berubah jadi `expired`
- [ ] Reservasi `approved` TIDAK ikut expired meski `expire_at` sudah lewat
- [ ] Log audit dibuat saat expiry
- [ ] Notifikasi expiry dikirim ke pemohon
- [ ] Running command kedua kali idempotent (tidak duplicate log)

## QR Code & Verifikasi Publik

- [ ] Halaman QR Code hanya bisa diakses pemilik reservasi, admin, atau petugas lab terkait
- [ ] QR hanya muncul untuk reservasi dengan status `approved`
- [ ] Token QR dihapus saat reservasi dibatalkan/ditolak/expired
- [ ] Halaman verifikasi publik `/verify/{token}` menampilkan: nama ruangan, gedung, tanggal, waktu
- [ ] Halaman verifikasi publik **TIDAK** menampilkan NIM, email, atau nama pemohon
- [ ] Token tidak valid → halaman "QR Tidak Dikenal"
- [ ] Status bukan `approved` → halaman "Reservasi Tidak Valid" dengan pesan status saja

## Export PDF

- [ ] Super Admin/export semua reservasi sesuai filter
- [ ] Admin Kampus export semua data
- [ ] Petugas Lab hanya export data lab tugasnya
- [ ] Dosen hanya export reservasi miliknya
- [ ] Mahasiswa hanya export reservasi miliknya
- [ ] Filter tanggal, gedung, ruangan, status bekerja
- [ ] File PDF bisa dibuka, layout rapi, QR code tercetak (jika ada)

## Export Excel

- [ ] Export Excel mengikuti scope yang sama dengan PDF
- [ ] Filter bekerja sama dengan PDF
- [ ] Nilai teks yang diawali `=`, `+`, `-`, `@` mendapat prefix `'` (anti formula injection)
- [ ] Field numerik (`Jumlah Peserta`) tetap numerik, bukan text
- [ ] File Excel bisa dibuka di LibreOffice / Microsoft Excel

## PWA

- [ ] `/manifest.json` accessible tanpa login, ContentType `application/json`
- [ ] Manifest berisi 8 ikon (72px–512px), display `standalone`
- [ ] Service Worker terdaftar hanya untuk user yang sudah login
- [ ] Route `/dashboard`, `/reservations`, `/notifications` tidak di-cache SW
- [ ] Semua request POST melewati network (bukan cache)
- [ ] `/offline` fallback page tersedia
- [ ] Tombol install PWA muncul di browser supportive

## Keamanan Umum

- [ ] CSRF token terpasang di semua form (cek `<meta name="csrf-token">`)
- [ ] Tidak ada XSS: output Blade menggunakan `{{ }}` (bukan `{!! !!}`) pada user input
- [ ] Tidak ada endpoint yang mengekspos data pribadi tanpa authorization
- [ ] Storage foto tidak bisa diakses langsung tanpa route controller

## Responsivitas

- [ ] Layout desktop rapi (grid, sidebar navigasi)
- [ ] Layout mobile: hamburger menu berfungsi, tabel scrollable
- [ ] Kalender bulan/minggu/hari responsif
