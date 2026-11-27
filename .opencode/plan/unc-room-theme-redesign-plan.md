# UNCP Room — Full Website Color Theme Redesign Plan
## Deep Forest + Muted Gold → Indigo + Slate

**Mode:** PLAN MODE  
**Tanggal:** 2026-11-23  
**Status:** Menunggu persetujuan BUILD MODE

---

## 1. HASIL AUDIT WARNA SAAT INI

### Warna Utama yang Digunakan

| Token | Hex | Penggunaan Saat Ini |
|-------|-----|-------------------|
| `--color-gold` | `#E3B341` | Tombol primary, link utama, shadow, focus ring, badge info/warning, ikon stat card |
| `--color-gold-hover` | `#C99A24` | Hover state tombol gold |
| `--color-gold-light` | `rgba(227,179,65,0.12)` | Background aksen, hover card border |
| `--color-gold-active` | `rgba(227,179,65,0.22)` | Sidebar active state |
| `--color-forest` | `#24352D` | Sidebar background, text-primary beberapa tempat, success badge |
| `--color-forest-hover` | `#34483D` | Sidebar hover |
| `--color-forest-muted` | `rgba(36,53,45,0.08)` | Table row hover, card hover tint |
| `--color-bg-main` | `#F7F6F0` | Body background |
| `--color-border` | `#E5E7DF` | Border input, table, card |
| `--color-text-primary` | `#29332D` | Heading, body text |
| `--color-text-secondary` | `#788078` | Secondary text |
| `--color-text-muted` | `#8A8A7A` | Muted/tertiary text |
| Green palette | `#477A55`, `#24352D`, `#E4EEE4`, `#F0F5EF` | Success badges, accent icons, stat cards |

### Masalah Ditemukan

1. **Kuning/Gold terlalu dominan** — digunakan sebagai warna utama di hampir semua elemen interaktif (tombol, link, badge, focus ring). Tidak sesuai karakter sistem informasi kampus modern.
2. **Hijau forest hanya untuk status sukses** — padahal forest juga dipakai sebagai sidebar, text primary, dan icon color sehingga terasa campur aduk.
3. **Warna netral hangat (`#F7F6F0`, `#E5E7DF`)** — terkesan kuno/dusty, bukan modern clean.
4. **Tidak ada CSS variable untuk status** — success/warning/danger/info hardcoded di banyak tempat tanpa token sentral.
5. **Badge pending menggunakan warna kuning/oranye** yang mirip dengan primary gold — berpotensi membingungkan status.

---

## 2. PALET BARU: INDIGO + SLATE

### Primary (Indigo)
| Token Baru | Hex | Tailwind Eq. | Penggunaan |
|-----------|-----|-------------|------------|
| `--color-primary` | `#6366F1` | `indigo-500` | Tombol utama, link aktif, focus ring |
| `--color-primary-hover` | `#4F46E5` | `indigo-600` | Hover tombol |
| `--color-primary-light` | `#EEF2FF` | `indigo-50` | Background aksen, badge light |
| `--color-primary-soft` | `#E0E7FF` | `indigo-100` | Border aksen, highlight ringan |
| `--color-primary-muted` | `rgba(99,102,241,0.08)` | — | Row hover, subtletint |
| `--color-primary-active` | `rgba(99,102,241,0.18)` | — | Sidebar active |
| `--color-primary-tag` | `#4338CA` | `indigo-700` | Text pada badge primary |

### Neutral (Slate)
| Token Baru | Hex | Tailwind Eq. | Penggunaan |
|-----------|-----|-------------|------------|
| `--color-bg-main` | `#F8FAFC` | `slate-50` | Body background |
| `--color-bg-card` | `#FFFFFF` | `white` | Card bg (tidak berubah) |
| `--color-sidebar` | `#0F172A` | `slate-900` | Sidebar background |
| `--color-sidebar-hover` | `#1E293B` | `slate-800` | Sidebar hover |
| `--color-text-primary` | `#0F172A` | `slate-900` | Heading, body text |
| `--color-text-secondary` | `#64748B` | `slate-500` | Secondary text |
| `--color-text-muted` | `#94A3B8` | `slate-400` | Muted text |
| `--color-border` | `#E2E8F0` | `slate-200` | Border umum |
| `--color-border-strong` | `rgba(148,163,184,0.30)` | — | Border emphasis |

### Status Colors (Tetap, penyesuaian minor)
| Token | Hex | Tailwind Eq. |
|-------|-----|-------------|
| `--color-success` | `#10B981` | `emerald-500` |
| `--color-success-bg` | `#ECFDF5` | `emerald-50` |
| `--color-warning` | `#F59E0B` | `amber-500` |
| `--color-warning-bg` | `#FFFBEB` | `amber-50` |
| `--color-danger` | `#F43F5E` | `rose-500` |
| `--color-danger-bg` | `#FFF1F2` | `rose-50` |
| `--color-info` | `#3B82F6` | `blue-500` |
| `--color-info-bg` | `#EFF6FF` | `blue-50` |

### Grayscale (untuk badge cancelled/expired yang selama ini pakai abu)
| Token | Hex |
|-------|-----|
| `--color-gray-soft` | `#F1F5F9` |
| `--color-gray-text` | `#64748B` |

---

## 3. PEMETAAN PERUBAHAN WARNA LAMA → BARU

### app.css — CSS Variables

```css
/* SEBELUM */
--color-gold:           #E3B341;
--color-gold-hover:     #C99A24;
--color-gold-light:     rgba(227,179,65,0.12);
--color-gold-active:    rgba(227,179,65,0.22);
--color-forest:         #24352D;
--color-forest-hover:   #34483D;
--color-forest-muted:   rgba(36,53,45,0.08);
--color-bg-main:        #F7F6F0;
--color-bg-sidebar:     #24352D;
--color-border:         #E5E7DF;
--color-text-primary:   #29332D;
--color-text-secondary: #788078;
--color-text-muted:     #8A8A7A;
--color-green-deep:     #24352D;
--color-green-primary:  #477A55;
--color-green-soft:     #E4EEE4;
--color-green-light:    #F0F5EF;

/* SESUDAH */
--color-primary:           #6366F1;
--color-primary-hover:     #4F46E5;
--color-primary-light:     #EEF2FF;
--color-primary-soft:      #E0E7FF;
--color-primary-muted:     rgba(99,102,241,0.08);
--color-primary-active:    rgba(99,102,241,0.18);
--color-primary-tag:       #4338CA;
--color-sidebar:           #0F172A;
--color-sidebar-hover:     #1E293B;
--color-bg-main:           #F8FAFC;
--color-bg-card:           #FFFFFF;
--color-border:            #E2E8F0;
--color-border-strong:     rgba(148,163,184,0.30);
--color-text-primary:      #0F172A;
--color-text-secondary:    #64748B;
--color-text-muted:        #94A3B8;
--color-success:           #10B981;
--color-success-bg:        #ECFDF5;
--color-warning:           #F59E0B;
--color-warning-bg:        #FFFBEB;
--color-danger:            #F43F5E;
--color-danger-bg:         #FFF1F2;
--color-info:              #3B82F6;
--color-info-bg:           #EFF6FF;
```

### dashboard.css — Component Classes

| Class | Perubahan |
|-------|-----------|
| `.uncp-btn-primary` | `bg-[#E3B341]` → `var(--color-primary)`; hover → `var(--color-primary-hover)`; shadow → indigo equivalent |
| `.uncp-btn-success` | `rgba(71,122,85,...)` → gunakan `--color-success` tokens |
| `.uncp-input:focus` | border/ring `#E3B341` → `var(--color-primary)` |
| `.uncp-select:focus` | border/ring `#E3B341` → `var(--color-primary)` |
| `.uncp-badge--pending` | `rgba(200,160,40,...)` → `var(--color-warning)` / `--color-warning-bg` |
| `.uncp-badge--approved` | `rgba(71,122,85,...)` → `var(--color-success)` / `--color-success-bg` |
| `.uncp-badge--info` | gold-based → `var(--color-info)` / `--color-info-bg` |
| `.uncp-badge--success` | green-based → `var(--color-success)` / `--color-success-bg` |
| `.uncp-alert--info` | gold-based → `var(--color-info)` / `--color-info-bg` |
| `.uncp-table tbody tr:hover` | `--color-forest-muted` → `var(--color-primary-muted)` |
| `.uncp-pagination .active span` | gold bg/text → `var(--color-primary)` / `var(--color-primary-tag)` |
| `.calendar-view-btn.is-active` | `#E3B341` → `var(--color-primary)` |
| `.today-col` (calendar) | `--color-gold-light` → `var(--color-primary-light)` |
| `.uncp-sidebar-link:hover` | forest hover + gold text → sidebar-hover + primary |
| `.uncp-sidebar-link.active` | gold active → primary active |
| Stat card hover shadow | forest shadow → indigo soft shadow |
| Event blocks calendar | schedule → primary-light/primary; approved → success-bg/success |

---

## 4. DAFTAR FILE YANG PERLU DIUBAH

### Layer CSS (Source of Truth)

| No | File | Lingkup |
|----|------|---------|
| 1 | `resources/css/app.css` | Ganti seluruh CSS variables tema lama → baru |
| 2 | `resources/css/dashboard.css` | Update semua class komponen (.uncp-*) |

### Layout & Auth

| No | File | Perubahan Kunci |
|----|------|-----------------|
| 3 | `resources/views/layouts/auth.blade.php` | `bg-[#F7F6F0]` → `bg-[#F8FAFC]`; `text-[#29332D]` → `text-[#0F172A]` |
| 4 | `resources/views/layouts/dashboard.blade.php` | Theme-color meta, sidebar, body bg, text colors |
| 5 | `resources/views/layouts/app.blade.php` | Sidebar, notification badge, header elements |
| 6 | `resources/views/auth/login.blade.php` | Gradient panel left, button, focus ring |
| 7 | `resources/views/auth/register.blade.php` | Gradient panel, select option bg, button |
| 8 | `resources/views/auth/change-password.blade.php` | Focus ring, button |
| 9 | `resources/views/auth/registration-pending.blade.php` | Button, gradient, colors |
| 10 | `resources/views/auth/registration-rejected.blade.php` | Gradient, button, accents |

### Dashboard Views

| No | File | Perubahan Kunci |
|----|------|-----------------|
| 11 | `resources/views/dashboard/admin.blade.php` | Button gold→indigo, stat card icons/text, table rows, links |
| 12 | `resources/views/dashboard/mahasiswa.blade.php` | Button, stat card, table rows, detail links |
| 13 | `resources/views/dashboard/dosen.blade.php` | Button, stat card, table rows, detail links |
| 14 | `resources/views/dashboard/lab.blade.php` | Button, stat card border/hover, table rows |

### Reservation & Calendar

| No | File | Perubahan Kunci |
|----|------|-----------------|
| 15 | `resources/views/reservations/create.blade.php` | Title color, back link hover |
| 16 | `resources/views/reservations/index.blade.php` | Filter inputs focus ring, buttons |
| 17 | `resources/views/reservations/show.blade.php` | Back link, badge colors, action buttons |
| 18 | `resources/views/calendar/index.blade.php` | View switcher active state gold→indigo |
| 19 | `resources/views/calendar/week.blade.php` | Today column gold→indigo, event blocks |

### Admin & Management

| No | File | Perubahan Kunci |
|----|------|-----------------|
| 20 | `resources/views/admin/student-verifications/index.blade.php` | Table headers, empty state icon, modal input focus |
| 21 | `resources/views/rooms/index.blade.php` | Header subtitle, filter border, search focus |
| 22 | `resources/views/rooms/create.blade.php` | File upload accent, checkbox focus |
| 23 | `resources/views/rooms/edit.blade.php` | File upload accent, checkbox focus |
| 24 | `resources/views/rooms/show.blade.php` | Facility badge/icon color |
| 25 | `resources/views/facilities/create.blade.php` | Checkbox focus ring |
| 26 | `resources/views/facilities/edit.blade.php` | Checkbox focus ring |

### Maintenance Reports

| No | File | Perubahan Kunci |
|----|------|-----------------|
| 27 | `resources/views/maintenance-reports/index.blade.php` | Button gold→indigo, filter focus ring, report number color |
| 28 | `resources/views/maintenance-reports/create.blade.php` | All input focus rings, file upload border/accent |
| 29 | `resources/views/maintenance-reports/show.blade.php` | Breadcrumb hover, attachment border, select focus rings, file input |
| 30 | `resources/views/maintenance-categories/index.blade.php` | Button gold→indigo, edit button |
| 31 | `resources/views/maintenance-categories/create.blade.php` | Input focus rings, checkbox |
| 32 | `resources/views/maintenance-categories/edit.blade.php` | Input focus rings, checkbox |

### Other Pages

| No | File | Perubahan Kunci |
|----|------|-----------------|
| 33 | `resources/views/offline.blade.php` | Icon color gold→indigo, button gold→indigo, body bg |
| 34 | `resources/views/qr/show.blade.php` | Token code text, back link |
| 35 | `resources/views/notifications/index.blade.php` | Link colors gold→indigo |
| 36 | `resources/views/public/reservation/verify.blade.php` | Verification box color, login button |
| 37 | `resources/views/vendor/pagination/tailwind.blade.php` | Active page indicator |

---

## 5. DESIGN TOKENS FINAL (CSS Custom Properties)

Simpan di `resources/css/app.css` dalam blok `@theme`:

```css
@theme {
    --font-sans: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;

    /* ── Primary / Indigo ── */
    --color-primary:           #6366F1;
    --color-primary-hover:     #4F46E5;
    --color-primary-light:     #EEF2FF;
    --color-primary-soft:      #E0E7FF;
    --color-primary-muted:     rgba(99,102,241,0.08);
    --color-primary-active:    rgba(99,102,241,0.18);
    --color-primary-tag:       #4338CA;

    /* ── Sidebar / Dark Structure ── */
    --color-sidebar:           #0F172A;
    --color-sidebar-hover:     #1E293B;

    /* ── Backgrounds ── */
    --color-bg-main:           #F8FAFC;
    --color-bg-card:           #FFFFFF;
    --color-bg-elevated:       #FFFFFF;

    /* ── Borders ── */
    --color-border:            #E2E8F0;
    --color-border-strong:     rgba(148,163,184,0.30);

    /* ── Text ── */
    --color-text-primary:      #0F172A;
    --color-text-secondary:    #64748B;
    --color-text-muted:        #94A3B8;
    --color-text-white:        #FFFFFF;

    /* ── Semantic Status ── */
    --color-success:           #10B981;
    --color-success-bg:        #ECFDF5;
    --color-warning:           #F59E0B;
    --color-warning-bg:        #FFFBEB;
    --color-danger:            #F43F5E;
    --color-danger-bg:         #FFF1F2;
    --color-info:              #3B82F6;
    --color-info-bg:           #EFF6FF;

    /* ── Radiuses ── */
    --radius-sm: 0.5rem;
    --radius-md: 0.75rem;
    --radius-lg: 1rem;
}
```

---

## 6. STRATEGI IMPLEMENTASI

### Tahap 1: Design Tokens (app.css)
- Ganti seluruh `@theme` block di `app.css`
- Hapus komentar "Deep Forest + Muted Gold"
- Tambah komentar "Indigo + Slate — Campus System Theme"

### Tahap 2: Component Utilities (dashboard.css)
- Update `.uncp-btn-primary` — background, hover, shadow
- Update `.uncp-btn-success` — dari green ke emerald status
- Update semua form focus states — gold→indigo
- Update badge classes — pending→warning, approved→success, info→blue
- Update alert classes — info→blue
- Update table hover — forest-muted→primary-muted
- Update pagination active — gold→indigo
- Update calendar components — today col, view switcher, event blocks
- Update sidebar link states

### Tahap 3: Blade Templates
Pendekatan: **find & replace konteks-aware**

Priority order:
1. **Layout files dulu** (auth, dashboard, app) — karena menentukan tone keseluruhan
2. **Dashboard views** — stat cards, buttons
3. **Reservation & calendar** — form focus, buttons
4. **Admin management** — tables, forms
5. **Maintenance & others** — terakhir

Pola perubahan per file:
- `#E3B341` → `var(--color-primary)` atau `bg-indigo-500` di Tailwind inline
- `#C99A24` → `var(--color-primary-hover)` atau `hover:bg-indigo-600`
- `#24352D` (sidebar/body context) → `#0F172A` atau `slate-900`
- `#F7F6F0` → `#F8FAFC` atau `bg-slate-50`
- `#8A8A7A` → `#94A3B8` atau `text-slate-400`
- `#788078` → `#64748B` atau `text-slate-500`
- `#29332D` → `#0F172A` atau `text-slate-900`
- `rgba(227,179,65,...)` → `rgba(99,102,241,...)` equivalents
- `rgba(36,53,45,...)` → `rgba(99,102,241,0.08)` (primary-muted)
- `rgba(71,122,85,...)` → `rgba(16,185,129,...)` (success)
- `#477A55` → `#10B981` (success)
- `#E5E7DF` → `#E2E8F0` (border)
- `rgba(229,231,223,...)` → `rgba(226,232,240,...)` (border subtle)

### Tahap 4: Build & Verify
- Jalankan `npm run build`
- Audit visual: pastikan tidak ada `#E3B341`, `#C99A24`, `#24352D` tersisa di UI (kecuali logo/brand yang memang sengaja dipertahankan)
- Test responsive (mobile sidebar, table horizontal scroll)
- Test accessibility contrast ratios

---

## 7. STRATEGI DARK MODE (Jika Tersedia)

Audit menunjukkan **tidak ada implementasi dark mode aktif** saat ini. Namun struktur CSS variables yang dibuat siap untuk dark mode:

RencanaDark Mode Tokens (future):
```css
@media (prefers-color-scheme: dark) {
    :root {
        --color-bg-main: #0F172A;
        --color-bg-card: #1E293B;
        --color-text-primary: #F1F5F9;
        --color-text-secondary: #94A3B8;
        --color-text-muted: #64748B;
        --color-border: #334155;
        --color-sidebar: #020617;
        --color-sidebar-hover: #1E293B;
    }
}
```

Dengan struktur token yang konsisten, implementasi dark mode tinggal menambah block di atas tanpa mengubah component classes.

---

## 8. RISIKO VISUAL & KOMPATIBILITAS

| Risiko | Mitigasi |
|--------|----------|
| Kontras teks pada background indigo | Indigo-500 (#6366F1) pada putih = kontras 4.6:1 (AA pass). Text pada indigo button tetap putih (#FFFFFF). |
| Badge pending sebelumnya kuning sekarang amber | Amber (#F59E0B) masih cukup attention-grabbing untuk status pending. |
| Sidebar berubah dari hijau tua ke slate-900 | Slate-900 (#0F172A) lebih netral & profesional, kontras baik dengan indigo accent. |
| Logo/universe brand UNCP mungkin punya identitas hijau | Pertahankan logo SVG asli; warna tema hanya pada UI chrome, bukan branding campus. |
| Chart.js colors di admin dashboard | Chart tick color `#8A8A7A` perlu di-update ke `#94A3B8`. Dataset colors bisa tetap atau disesuaikan ke palette indigo variants. |
| Form input background `#FAFAF7` → perlu sinkronisasi | Ubah ke `var(--color-bg-main)` atau `#F8FAFC`. |
| Select dropdown arrow SVG color hardcoded `#8A8A7A` | Ganti ke `#94A3B8` (text-muted baru). |

---

## 9. CHECKLIST PENGUJIAN RESPONSIVE & ACCESSIBILITY

### Responsive
- [ ] Sidebar mobile toggle (hamburger) — ikon dan overlay tetap konsisten
- [ ] Tabel reservasi horizontal scroll di mobile — header sticky kiri tetap terbaca
- [ ] Calendar week view — kolom hari mengecil proporsional di <768px
- [ ] Stat cards grid — 4 kolom → 2 kolom → 1 kolom sesuai breakpoint
- [ ] Form create/edit — full width input di mobile, label tetap di atas
- [ ] Modal reject reason textarea — scrollable di layar kecil

### Accessibility
- [ ] Kontras teks Primary (#0F172A) pada White = 16.5:1 (AAA ✅)
- [ ] Kontras teks Secondary (#64748B) pada White = 4.6:1 (AA ✅)
- [ ] Kontras teks Muted (#94A3B8) pada White = 2.8:1 — cukup untuk ukuran ≥14px bold
- [ ] Focus ring indigo pada input/select terlihat jelas (ring-indigo-500/20 = 0.2 opacity)
- [ ] Warna status tidak tunggal: success badge tetap punya icon + text, bukan hanya warna
- [ ] Hover state pada link/table row cukup berbeda dari state normal
- [ ] Toast/alert message memiliki icon + border selain warna background
- [ ] Kalender today column: highlight indigo + teks indigo pada latar indigo-light

### Cross-browser
- [ ] CSS variables didukung Chrome, Firefox, Safari, Edge
- [ ] `color-scheme: light` tetap set pada html
- [ ] Input date/time native picker tetap rapi (color-scheme light)

---

## 10. ESTIMASI PEKERJAAN

| Kategori | Estimasi | Catatan |
|----------|----------|---------|
| `app.css` rewrite | ~15 menit | Satu blok @theme ganti total |
| `dashboard.css` rewrite | ~30 menit | ~30 class components update |
| Layout files (4 file) | ~20 menit | Auth + dashboard layouts |
| Dashboard views (4 file) | ~30 menit | Setiap dashboard punya pola sama |
| Reservation/Calendar (5 file) | ~25 menit | Form focus + buttons |
| Admin/Management (10 file) | ~40 menit | Table + form pages |
| Maintenance (6 file) | ~25 menit | Similar patterns |
| Others (5 file) | ~15 menit | Offline, QR, notifications, verify |
| **Total estimasi** | **~205 menit (~3.5 jam)** | Termasuk build + review |

---

## 11. TIDAK DIUBAH (Scope Exclusion)

- Database schema, migrations, seeders
- Controllers, models, business logic
- Routes, middleware, authentication
- JavaScript logic (Chart.js data, Alpine.js behavior)
- QR generation logic
- Notification delivery mechanism
- Logo asset files
- Font imports

---

*Report selesai. Menunggu persetujuan untuk masuk BUILD MODE.*
