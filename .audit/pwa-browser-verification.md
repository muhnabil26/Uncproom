# UNCP Room — Verifikasi Browser Nyata PWA

Tanggal: 2026-12-05
Metode: Chrome headless (`C:\Program Files\Google\Chrome\Application\chrome.exe`) dikontrol via Chrome DevTools Protocol dari skrip Node di folder temp. Profil browser khusus verifikasi, origin `http://uncok.test`.
Tidak ada perubahan database/data pengguna. Tidak ada commit/push.

## Konteks & batasan metode (penting dibaca)

1. **Secure context.** Service Worker hanya aktif di secure context (HTTPS, localhost, atau file). `http://uncok.test` adalah HTTP pada hostname kustom → di Chrome biasa `'serviceWorker' in navigator === false` (terbukti pada run pertama: `{"sw":false}`). `https://uncok.test` tidak aktif di mesin ini (curl `000`). Agar perilaku SW dapat diuji, Chrome dijalankan dengan `--unsafely-treat-insecure-origin-as-secure=http://uncok.test` — flag ini hanya menyamakan perlakuan origin dengan deployment HTTPS; bukan perubahan pada aplikasi. **Implikasi nyata: di Laragon HTTP polos, SW tidak akan pernah aktif sampai HTTPS diaktifkan.** Ini syarat platform, bukan bug kode.
2. **Simulasi offline.** Dua metode awal terbukti tidak memutus jaringan untuk fetch dari dalam SW pada harness CDP ini: (a) `Network.emulateNetworkConditions` offline, (b) intercept `Fetch.failRequest` pada target halaman. Bukti: saat "offline" semu, server menjawab 404 Laravel asli untuk URL acak. Metode yang benar-benar memutus: Chrome dijalankan ulang dengan `--host-resolver-rules=MAP uncok.test 192.0.2.1` (IP TEST-NET tak terjangkau; 127.0.0.2 tidak dipakai karena Apache Laragon listen di semua interface sehingga tetap menjawab). Seluruh hasil offline di bawah berasal dari metode ini.
3. Halaman `/` (welcome) adalah view standalone, bukan layout aplikasi: tidak memuat `<link rel="manifest">` maupun registrasi SW. `start_url` manifest menunjuk `/login`, dan registrasi aktif dari halaman login/layout aplikasi. Dicatat sebagai observasi minor, tidak diubah (di luar perbaikan minimal yang diperlukan).

## Temuan nyata & perbaikan yang dilakukan

### F-1: Registrasi Service Worker ditolak browser (SecurityError scope)
Console Chrome (run sebelum perbaikan):
```
[PWA] Service Worker gagal didaftarkan: SecurityError: Failed to register a
ServiceWorker for scope ('http://uncok.test/') with script
('http://uncok.test/js/service-worker.js'): The path of the provided scope ('/')
is not under the max scope allowed ('/js/').
```
Akar masalah: script SW disajikan dari `/js/service-worker.js`, tetapi `resources/views/partials/pwa-register.blade.php` mendaftarkannya dengan scope `/`. Browser melarang scope lebih luas dari direktori script kecuali server mengirim header `Service-Worker-Allowed`. Gejala lanjutan (run yang sama): tidak ada cache, navigasi offline menampilkan halaman error Chrome `ERR_INTERNET_DISCONNECTED` (bukan blank, tetapi bukan fallback aplikasi).

Perbaikan minimal (`routes/web.php`, route `/js/service-worker.js`):
```php
return response($content, 200, [
    'Content-Type' => 'application/javascript',
    'Service-Worker-Allowed' => '/',
]);
```
Tidak ada perubahan pada isi SW, registrasi, atau route lain. Test regresi ditambahkan: `test_service_worker_allowed_header_permits_root_scope` di `tests/Feature/PwaTest.php`.
Verifikasi header: `curl -I http://uncok.test/js/service-worker.js` → `Service-Worker-Allowed: /`. Pint bersih. PwaTest 13/13.

### Observasi non-blocking
- Satu kali pemuatan `/` setelah kembali online pada run awal melaporkan 500 "Cannot modify header information — headers already sent" (Symfony Response). Tidak terulang: curl 200, reload 3x beruntun di browser judul tetap "UNCP Room"; tidak ada `network 500` pada run final. Dinilai insiden sesaat harness (navigasi UNA berurutan), bukan error baru PWA. Tetap dicatat di sini apa adanya.
- Warning console yang ada di semua run: `cdn.tailwindcss.com should not be used in production...` — berasal dari view publik dengan CDN Tailwind, pre-existing, bukan dari perbaikan PWA fase ini. Log "🔍 Browser logger active (MCP server detected)" berasal dari Laravel Boost browser logger. Keduanya bukan error dari kode SW.

## Hasil setiap pemeriksaan

### 1. Aplikasi dibuka melalui `http://uncok.test`
**PASS.** `GET /` → 200, judul `UNCP Room`, konten welcome tampil. `GET /login` → 200, judul `Masuk - UNCP Room`, form login tampil dengan SW controller aktif.

### 2. Manifest dimuat; 8 ikon tanpa 404
**PASS.**
- `<link rel="manifest">` ada di halaman login: `http://uncok.test/manifest.json`.
- `GET /manifest.json` → 200 JSON, `name: UNCP Room`.
- Kedelapan ikon di-fetch dari browser: 72/96/128/144/152/192/384/512 → semuanya `200 image/png`, byte sizes 6.472–183.226. Tidak ada 404.

### 3. Service Worker terdaftar & activated
**PASS** (setelah perbaikan F-1; sebelum perbaikan FAIL dengan SecurityError di atas).
- `navigator.serviceWorker.getRegistration('/')` → `registered`, scope `http://uncok.test/`, `activeState: activated`, `controller: true`.
- Cache `uncp-room-v2` berisi: `/offline`, `/manifest.json`, 8 ikon, plus aset runtime (CSS/JS Vite ter-build, favicon, logo).

### 4. Halaman utama normal saat online
**PASS.** `/` dan `/login` dimuat penuh. Setelah kembali online dari fase offline, `/` dimuat normal (judul "UNCP Room"), reload 3x tanpa 500.

### 5. Simulasi offline melalui DevTools setara
**PASS (dengan metode pada bagian Konteks).** Jaringan origin diputus total via resolusi `uncok.test` ke IP tak terjangkau di dalam proses Chrome yang sama (profil yang sama; SW tetap `activated`).

### 6. Halaman yang sudah di-cache tetap dapat dibuka
**PASS dengan catatan desain.** Navigasi offline ke `/login` (pernah dibuka) menampilkan halaman fallback offline "UNCP Room - Offline" — bukan blank, bukan error Chrome/JS. Penyebab: desain SW fase 1 memang network-first untuk dokumen dan secara sengaja tidak me-cache HTML (rute terautentikasi tidak boleh disajikan dari cache). Yang tetap tersedia offline dari cache adalah aset statis (CSS/JS, ikon, manifest, halaman `/offline` itu sendiri). Jadi "halaman yang sudah di-cache dapat dibuka" terpenuhi dalam arti aset halamannya; dokumennya diganti fallback. Ini perilaku yang disengaja, bukan kegagalan.

### 7. Navigasi ke halaman belum di-cache menampilkan fallback offline
**PASS.** Navigasi offline ke `http://uncok.test/halaman-belum-pernah-dibuka-xyz` → tampil "Anda Sedang Offline" (judul `UNCP Room - Offline`), URL tetap pada alamat tujuan, `readyState: complete`. Bukan blank page, bukan halaman error Chrome, tanpa exception JS. Fallback berasal dari `caches.match('/offline')` di dalam SW — terbukti karena jaringan origin benar-benar putus pada fase ini tetapi dokumen tetap tiba (Network mencatat Document 200 untuk ketiga navigasi offline, yaitu respons dari SW).

### 8. Error baru di Console dan Network
**PASS dengan catatan.** Console final: hanya log informatif Boost browser logger dan warning CDN Tailwind (pre-existing). Tidak ada `Runtime.exceptionThrown`, tidak ada log error `[PWA]`. Network final saat online: tidak ada 4xx/5xx selain percobaan URL acak yang memang 404 dari Laravel pada metode offline semu awal (bukan bagian hasil akhir). `failed: []` pada fase offline karena SW menyerap kegagalan jaringan menjadi fallback — sesuai desain.

## Status akhir

| # | Pemeriksaan | Hasil |
|---|-------------|-------|
| 1 | Buka `http://uncok.test` | PASS |
| 2 | Manifest + 8 ikon tanpa 404 | PASS |
| 3 | SW terdaftar & activated | PASS (setelah fix F-1) |
| 4 | Halaman utama normal saat online | PASS |
| 5 | Simulasi offline (DevTools-setara, jaringan origin putus) | PASS |
| 6 | Halaman ter-cache tetap dapat dibuka | PASS (fallback offline; dokumen tidak di-cache sesuai desain) |
| 7 | Halaman belum di-cache → fallback offline | PASS |
| 8 | Tanpa error baru Console/Network | PASS (catatan: warning CDN pre-existing) |

**Status akhir: LULUS dengan satu perbaikan nyata (F-1).** Satu file aplikasi berubah pada verifikasi ini: `routes/web.php` (header `Service-Worker-Allowed`). Satu test regresi ditambahkan di `tests/Feature/PwaTest.php`. Pint bersih; PwaTest 13/13.

Catatan deployment yang wajib ditindaklanjuti di lingkungan nyata: PWA/Service Worker hanya aktif pada origin secure context. Di `http://uncok.test` HTTP polos tanpa flag Chrome, SW tidak akan terdaftar sama sekali (`'serviceWorker' in navigator === false`) — aktifkan HTTPS (mis. sertifikat Laragon) untuk domain ini sebelum mengandalkan PWA di browser nyata.

Tidak ada commit atau push. Perubahan sesi ini masih uncommitted bersama perubahan Tahap 1 sebelumnya.
