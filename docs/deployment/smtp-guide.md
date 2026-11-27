# SMTP Configuration Guide

**UNCOK Room v1.0.0 — SIRU UC Palopo**

---

## Kondisi Saat Ini

Aplikasi menggunakan `MAIL_MAILER=log` (development mode). Notifikasi reservasi
(tentang approval, rejection, expiry) dikirim melalui Laravel Notification channel
database, **bukan** email. Sistem bekerja normal tanpa konfigurasi SMTP.

Email tidak terkirim secara nyata selama development/testing.

---

## Kapan SMTP Diperlukan?

SMTP diperlukan jika:
1. Pengguna ingin menerima notifikasi reservasi via email (selain notifikasi in-app)
2. Ada rencana implementasi fitur `forgot password` (saat ini belum ada)
3. Admin kampus memerlukan laporan berkala via email

---

## Konfigurasi SMTP yang Dibutuhkan

Tambahkan atau ubah baris berikut di `.env` staging/production:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=<smtp.uncok.ac.id>          # TODO: NEEDS CONFIRMATION — host SMTP kampus
MAIL_PORT=587                          # STARTTLS (gunakan 465 untuk SSL)
MAIL_USERNAME=<noreply@uncok.ac.id>   # TODO: NEEDS CONFIRMATION — akun email aplikasi
MAIL_PASSWORD=<app-password>           # TODO: NEEDS CONFIRMATION — password atau app key
MAIL_ENCRYPTION=tls                    # 'tls' untuk port 587, 'ssl' untuk port 465
MAIL_FROM_ADDRESS="noreply@uncok.ac.id"
MAIL_FROM_NAME="UNCOK Room"
```

---

## Testing SMTP Tanpa Mengirim Email Nyata

Untuk memverifikasi konfigurasi tanpa mengirim email sungguhan, gunakan command:

```bash
php artisan tinker --execute='
    Mail::fake();
    Notification::send(User::first(), new \App\Notifications\ReservationNotification(
        reservation: null, actionType: "test", title: "Test", message: "Test"
    ));
    Mail::assertSent(\App\Notifications\ReservationNotification::class);
    echo "SMTP config valid (fake send successful)\n";
'
```

---

## Yang Perlu Dikonfirmasi (NEEDS CONFIRMATION)

| Item | Status | Keterangan |
|------|--------|------------|
| Host SMTP kampus | ❌ Belum diketahui | Hubungi admin IT UNCOK Palopo |
| Port SMTP | ❌ Belum diketahui | Umumnya 587 (STARTTLS) atau 465 (SSL) |
| Username email aplikasi | ❌ Belum diketahui | Biasanya format `noreply@uncok.ac.id` atau `siru@uncok.ac.id` |
| Password/App key | ❌ Belum diketahui | Minta ke admin IT |
| Apakah notifikasi email diperlukan? | ❌ Belum dikonfirmasi | Saat ini notifikasi hanya in-app (database) |
| Apakah fitur forgot password akan ditambahkan? | ❌ Belum dikonfirmasi | Jika ya, SMTP wajib disiapkan bersamaan |

---

## Rekomendasi

Untuk Stage 6 (staging deployment), **SMTP tidak wajib**. Sistem notifikasi
berjalan normal dengan database channel. SMTP dapat dikonfigurasi kemudian
setelah informasi dari admin IT kampus diperoleh.

Jika nanti SMTP diperlukan, cukup update `.env` dan jalankan:

```bash
php artisan config:cache
# Tidak perlu restart service jika menggunakan PHP-FPM (config di-cache per-request)
```
