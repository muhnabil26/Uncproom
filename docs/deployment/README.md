# UNCOK Room — Deployment Guide

**Versi:** v1.0.0  
**Nama resmi:** SIRU UC Palopo  
**Framework:** Laravel 13.42.0 / PHP 8.4  

---

## Isi Panduan

| Dokumen | Deskripsi |
|---------|-----------|
| [server-requirements.md](./server-requirements.md) | Spesifikasi server minimum dan software yang diperlukan |
| [environment-configuration.md](./environment-configuration.md) | Konfigurasi `.env` untuk staging dan production |
| [database-migration.md](./database-migration.md) | Prosedur migrasi database aman (tanpa `migrate:fresh`) |
| [backup-restore.md](./backup-restore.md) | Backup database, restore, dan rollback source code |
| [staging-checklist.md](./staging-checklist.md) | Checklist pengujian setelah deployment staging |
| [production-checklist.md](./production-checklist.md) | Checklist pra-deployment ke production |

---

## Ringkasan Proses Deployment

```
1. Siapkan server → instalasi software (Stage 2)
2. Upload source code   (Stage 5)
3. Konfigurasikan .env  (Stage 4)
4. Jalankan migration   (Stage 3)
5. Optimasi cache       (Stage 5)
6. Setup cron scheduler (Stage 6)
7. Jalankan checklist   (Stage 6 & 7)
```

**DILARANG:** menjalankan `php artisan migrate:fresh` di server manapun yang berisi data penting.
