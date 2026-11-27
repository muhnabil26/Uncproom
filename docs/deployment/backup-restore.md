# Backup & Restore — UNCOK Room v1.0.0

---

## 1. Backup Database

### Backup Sebelum Deployment (Wajib)

```bash
# Backup seluruh database staging sebelum apapun diubah
mysqldump -u root -p uncok_staging \
  --single-transaction \
  --routines \
  --triggers \
  > backups/uncok-staging-$(date +%Y%m%d-%H%M%S).sql

# Verifikasi ukuran backup
ls -lh backups/
```

### Backup Rutin (jika staging aktif dipakai)

Tambahkan ke crontab:

```cron
# Backup harian jam 02:00 pagi
0 2 * * * mysqldump -u uncok_staging -p'<password>' uncok_staging --single-transaction | gzip > /var/backups/uncok-$(date +\%Y\%m\%d).sql.gz
```

---

## 2. Restore Database

### Dari dump SQL

```bash
# Restore ke database kosong
mysql -u root -p uncok_staging < backups/uncok-staging-YYYYMMDD-HHMMSS.sql

# Atau dari file gzip
zcat backups/uncok-staging-YYYYMMDD.sql.gz | mysql -u root -p uncok_staging
```

### Dari snapshot source code

Jika perlu rollback ke versi aplikasi sebelumnya:

```bash
# Simpan snapshot saat ini sebelum upgrade
cp -r /var/www/uncok-room /var/www/uncok-room.bak.$(date +%s)

# Setelah deploy versi baru
# Untuk rollback: hapus yang baru, kembalikan backup
rm -rf /var/www/uncok-room
mv /var/www/uncok-room.bak.<timestamp> /var/www/uncok-room
chown -R www-data:www-data /var/www/uncok-room
```

---

## 3. Prosedur Rollback Aplikasi

### Skenario A: Deploy gagal sebelum migration selesai

1. Hentikan service web server sementara (opsional)
2. Kembalikan direktori aplikasi ke snapshot sebelum deploy:
   ```bash
   rm -rf /var/www/uncok-room
   mv /var/www/uncok-room.bak.<pre-deploy-timestamp> /var/www/uncok-room
   chown -R www-data:www-data /var/www/uncok-room
   ```
3. Jalankan kembali cache:
   ```bash
   cd /var/www/uncok-room
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. Nyalakan service web server
5. Smoke test halaman utama

### Skenario B: Bug ditemukan setelah deployment berhasil

1. Evaluasi bug — tentukan apakah perlu rollback penuh atau hotfix
2. Jika perlu rollback:
   ```bash
   # Kembalikan source code
   rm -rf /var/www/uncok-room
   mv /var/www/uncok-room.bak.<timestamp> /var/www/uncok-room
   chown -R www-data:www-data /var/www/uncok-room
   php artisan config:cache && php artisan route:cache
   ```
3. **Database TIDAK perlu di-rollback** kecuali migration menyebabkan damage struktural yang tidak bisa dibatalkan
4. Jika migration memang perlu di-revert, gunakan file migration down manual (hati-hati, bisa hilang data):
   ```bash
   php artisan migrate:rollback --step=1
   ```
   > Perintah ini hanya menghapus table terakhir yang dibuat migration. Gunakan hanya jika memahami dampaknya.

### Skenario C: Kerusakan data database

1. Stop aplikasi (maintenance mode):
   ```bash
   php artisan down
   ```
2. Restore database dari backup terbaru:
   ```bash
   mysql -u root -p uncok_staging < backups/uncok-staging-TERBARU.sql
   ```
3. Uji integritas:
   ```bash
   php artisan migrate:status   # harus semua "Ran"
   php artisan tinker --execute='echo Role::count();'  # contoh sanity check
   ```
4. Naikkan aplikasi:
   ```bash
   php artisan up
   ```

---

## 4. Checklist Pra-Rollback

Sebelum melakukan rollback, jawab pertanyaan ini:

- [ ] Backup database terbaru sudah ada?
- [ ] Snapshot source code sebelum deploy masih tersimpan?
- [ ] Tim telah mengidentifikasi akar masalah?
- [ ] Rollback tidak akan menghapus data penting pengguna?
- [ ] Ada plan untuk memperbaiki bug sebelum deploy ulang?

---

## 5. Catatan Penting

- **Jangan** menjalankan `migrate:fresh` sebagai bagian dari rollback — itu menghapus SEMUA data
- **Jangan** menghapus direktori `storage/` tanpa backup — berisi log, cache, dan foto uploaded
- Selalu lakukan `php artisan down` sebelum manipulasi besar, dan `php artisan up` setelah selesai
- Dokumentasikan setiap rollback dalam change log untuk audit trail
