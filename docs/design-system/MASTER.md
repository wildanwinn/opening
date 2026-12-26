# Design System — OPENING (Operasional Provisioning)

Dokumen acuan tunggal untuk seluruh pembaruan antarmuka **OPENING** (`magangsto`) tanpa mengubah stack (Laravel 13 + Bootstrap 5.3 + CSS murni), data database, maupun alur operasional teknisi.

Prinsip kerja mengikuti tiga referensi yang diadopsi:
- **Ponytail**: ubah langsung CSS/Blade yang ada, hindari dependency baru (tanpa migrasi ke Tailwind/Node), jaga perubahan minimal dan teruji.
- **UI UX Pro Max**: satu sumber kebenaran token visual (`MASTER.md`) agar halaman desktop dan mobile konsisten.
- **Impeccable (anti-AI-slop)**: hindari font generik (`Inter`), gradasi ungu-biru, nested card-in-card, blob dekoratif berlebihan, teks kontras rendah, serta bayangan tebal pada elemen datar.

---

## 1. Hasil Audit UI Saat Ini

Temuan nyata dari codebase sebelum Tahap 11b:

| Area | Temuan | Lokasi | Dampak |
|---|---|---|---|
| **Cascade CSS berlapis 3** | Token didefinisikan di `layouts/app.blade.php`, ditimpa `merahputih.css`, lalu ditimpa lagi oleh `desain-hero.css` (termasuk banyak `!important`) | [app.blade.php](../../resources/views/layouts/app.blade.php), [merahputih.css](../../public/css/merahputih.css), [desain-hero.css](../../public/css/desain-hero.css) | Perubahan warna/spacing sulit diprediksi dan file membengkak |
| **Tumpang-tindih 3 font** | `Fraunces` + `Nunito` dimuat di `<link>`, lalu `Poppins` di-`@import` dua kali di CSS dan menimpa ulang heading serta angka KPI; `Nunito` terunduh sia-sia | `app.blade.php:218`, `desain-hero.css:1`, `mobile-teknisi.css:1` | Render-blocking CSS `@import`, inkonsistensi visual, beban unduhan dobel |
| **Monospace tidak konsisten** | `font-family: monospace` polos dipakai inline di tabel tanpa font terkurasi | `validasi/index.blade.php`, `dashboard.blade.php`, dll. | Kolom WONUM/SC/ODP terlihat renggang dan tidak sejajar |
| **Kontras WCAG AA gagal** | Light mode `--teks-mute` `#8A7774` pada `#FFFFFF` = **4.22:1**; teks rel ikon `#8F7C7F` pada `#FFFFFF` = **3.92:1** | `merahputih.css:11`, `desain-hero.css:56` | Teks sekunder dan label sidebar sulit dibaca di layar terang |
| **Ukuran label rel terlalu kecil** | `font-size: .6rem` (9,6 px) pada label menu rel kiri dan tombol logout | `desain-hero.css:67,86` | Di bawah batas nyaman keterbacaan (minimal 11 px) |
| **Badge Validasi menempel di label 66 px** | `<b class="badge ...">` ditaruh di dalam `<span>` rel ikon | `layouts/app.blade.php:279` | Berpotensi membungkus/terpotong di rel `92px` |
| **Scrollbar global disembunyikan** | `html { scrollbar-width: none }` dan `::-webkit-scrollbar { display: none }` | `desain-hero.css:15-20` | Pengguna desktop kehilangan indikator posisi gulir |
| **Focus ring dihapus** | `.form-control:focus { box-shadow: none !important }` | `monitoring/index.blade.php:45` | Mengganggu aksesibilitas keyboard (WCAG) |
| **Urutan DOM vs visual** | `display: contents` + `order: -2/-1` pada `.kartu-gelap` | `desain-hero.css:198-204` | Urutan baca screen reader tidak selaras dengan tata letak visual |
| **Splash login berkedip (FOUC)** | CSS `#splash` dikirim lewat `@push('skrip')` di akhir `<body>` dan `bootstrap-icons` dimuat dua kali | `auth/login.blade.php:4-27` | Layar sempat tampil polos sebelum CSS selesai dibaca |
| **Aset & referensi lama** | `bglogin.png` (~1,8 MB), `logo-opera.png` (~511 KB), `maskot-telkom.png` (~250 KB); referensi file tak ada `images/gege.jpg`; komentar usang "dijadikan hijau" | `public/images/`, `app.blade.php:210`, `merahputih.css:270` | Waktu muat awal lambat dan kode membingungkan |
| **Style inline duplikat** | 21 file Blade memuat blok `<style>` sendiri (duplikasi `.tabel-data`, `.form-control`, `!important`) | `resources/views/**/*.blade.php` | Tampilan antarhalaman mudah belang |
| **Tanda anti-AI-slop lain** | Gradient text pada `.kartu-login h4`, lingkaran dekoratif `.banner-sapa::before/::after`, `hover { translateY(-3px) }` pada kartu angka statis, `backdrop-filter` di chip, bayangan berat berlapis | `merahputih.css`, `desain-hero.css`, `login.blade.php` | Terasa dekoratif berlebihan untuk alat operasional data padat |

---

## 2. Identitas & Karakter Visual

- **Arah desain**: *Crisp Operational Telecom* — tegas, tenang, padat data namun lapang dibaca, dengan aksen **merah Telkom** yang disiplin (bukan merah neon, bukan gradasi ungu-biru).
- **Hierarki lewat tipografi, garis batas, dan ruang kosong** — bukan lewat bayangan tebal atau tumpukan kartu di dalam kartu.
- **Dual tema** (`data-tema="light"` default & `data-tema="dark"` charcoal hangat, bukan hitam pekat `#000000`).

---

## 3. Palet Warna & Verifikasi Kontras WCAG

Seluruh rasio telah dihitung matematis terhadap luminance sRGB. Target minimal teks normal: **≥ 4.5:1 (AA)**.

### Light Mode (`html[data-tema="light"]`)

| Token CSS | Hex | Penggunaan | Kontras terverifikasi |
|---|---|---|---|
| `--bg-app` | `#F4F1F0` | Latar halaman utama | — |
| `--bg-panel` | `#FFFFFF` | Rel sidebar, topbar, panel filter | — |
| `--bg-card` | `#FFFFFF` | Kartu KPI, tabel, modal | — |
| `--bg-hover` | `#F7EFEF` | Baris tabel disorot, latar menu hover | — |
| `--border` | `#DDD3D1` | Garis batas kartu, input, pemisah utama | — |
| `--border-soft` | `#EAE2E0` | Garis antarbaris tabel | — |
| `--teks` | `#231819` | Teks utama, judul, angka KPI | **17.27:1** vs `#FFFFFF` |
| `--teks-mute` | `#655457` | Label sekunder, header tabel, placeholder, ikon non-aktif | **7.10:1** vs `#FFFFFF`, **6.32:1** vs `#F4F1F0` |
| `--primary` | `#C81E30` | Tombol aksi utama, tab/menu aktif, indikator fokus | **5.70:1** vs `#FFFFFF` |
| `--primary-hover` | `#A51626` | State hover tombol utama | — |
| `--primary-soft` | `#FCECEE` | Latar menu aktif & alert merah lembut | — |
| `--ok` | `#166B45` | `COMPWORK`, `COMPLETE`, valid, sukses | **6.52:1** vs `#FFFFFF` |
| `--info` | `#1E5A99` | `STARTWORK`, tahap `lokasi`, info proses | **7.05:1** vs `#FFFFFF` |
| `--amber` | `#945B00` | `CONTWORK`, tahap `pre`, menunggu verifikasi/kendala | **5.59:1** vs `#FFFFFF` |
| `--bad` | `#C81E30` | `WORKFAIL`, error validasi, aksi tolak/hapus | **5.70:1** vs `#FFFFFF` |

### Dark Mode (`html[data-tema="dark"]`)

| Token CSS | Hex | Penggunaan | Kontras terverifikasi |
|---|---|---|---|
| `--bg-app` | `#120E0F` | Latar halaman utama | — |
| `--bg-panel` | `#181213` | Rel sidebar, topbar | — |
| `--bg-card` | `#1C1617` | Kartu KPI, tabel, modal | — |
| `--bg-hover` | `#282021` | Baris tabel disorot, hover | — |
| `--border` | `#3F3234` | Garis batas kartu, input | — |
| `--border-soft` | `#2E2426` | Garis antarbaris tabel | — |
| `--teks` | `#F3ECEB` | Teks utama, judul, angka KPI | **15.31:1** vs `#1C1617` |
| `--teks-mute` | `#B29F9D` | Label sekunder, header tabel | **7.09:1** vs `#1C1617`, **7.61:1** vs `#120E0F` |
| `--primary` | `#FF6B7A` | Aksen aktif & tombol utama (teks tombol `#24080B`) | **6.85:1** vs `#24080B` |
| `--primary-soft` | `rgba(255,107,122,.14)` | Latar menu aktif | — |
| `--ok` | `#5ED19B` | Status selesai / sukses | **9.41:1** vs `#1C1617` |
| `--info` | `#7BB4F0` | Status berjalan / info | **8.18:1** vs `#1C1617` |
| `--amber` | `#F0B64C` | Status menunggu / kendala | **9.78:1** vs `#1C1617` |
| `--bad` | `#FF7F8C` | Error / gagal | — |

Aturan warna:
- **90% netral, 10% aksen.** Merah `--primary` hanya dipakai untuk CTA utama, state aktif, dan identitas brand — bukan mewarnai semua border atau teks biasa.
- Warna makna (`--ok`, `--info`, `--amber`, `--bad`) selalu disertai **teks label**, tidak pernah hanya titik warna (ramah buta warna).

---

## 4. Tipografi

Ganti seluruh kombinasi lama (`Fraunces` + `Nunito` + `Poppins`) dengan **satu pasangan fungsional**:

1. **Sans utama:** `Plus Jakarta Sans` (`400`, `500`, `600`, `700`, `800`)
   - Fallback: `'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif`
   - Dipakai untuk semua judul, paragraf, tombol, input, menu, dan angka KPI.
2. **Mono data:** `JetBrains Mono` (`500`, `600`)
   - Fallback: `'JetBrains Mono', ui-monospace, SFMono-Regular, Consolas, monospace`
   - Kelas bantu bersama `.kode-mono`: khusus `WONUM`, `SC ORDER`, `ODP_NAME`, `NIK`, koordinat `lat/long`, dan ID teknis.

Cara memuat:
- Muat lewat satu `<link rel="stylesheet">` dengan `display=swap` di `layouts/app.blade.php` dan `layouts/mobile.blade.php`.
- **Dilarang** memakai `@import url(...)` di dalam file `.css`.

Skala ukuran & `font-variant-numeric`:

| Peran | Ukuran | Berat | Tracking / Line-height |
|---|---|---|---|
| Judul hero / halaman | `1.5rem–1.75rem` | `700` | `-0.025em` / `1.2` |
| Judul panel / modal | `1.05rem` | `700` | `-0.015em` / `1.3` |
| Angka KPI utama | `2rem` (desktop), `1.65rem` (mobile) | `700` | `-0.03em`, `tabular-nums` |
| Teks tabel & form | `0.875rem` (14 px) | `400–500` | `1.45` |
| Header kolom tabel | `0.72rem` (11.5 px) | `700` | `0.05em`, uppercase |
| Label rel sidebar | `0.6875rem` (11 px minimal) | `600` | `0.01em` / `1.2` |
| Kode teknis (`.kode-mono`) | `0.82rem` | `500` | `tabular-nums` |

---

## 5. Layout, Spacing, Radius & Elevasi

- **Grid & jarak:** basis 4 px (`0.25rem`, `0.5rem`, `0.75rem`, `1rem`, `1.25rem`, `1.5rem`). Jarak antarseksi `1.25rem`, padding kartu `1.25rem` (tabel padat: `0.65rem 0.9rem` per sel).
- **Radius terkendali (bukan serba pil):**
  - `--radius-lg`: `16px` (kartu utama, panel, banner, modal)
  - `--radius-md`: `10px` (tombol, input, select, tab item, sub-panel)
  - `--radius-sm`: `6px` (chip status kecil, kode badge)
  - `999px` hanya untuk badge angka notifikasi, avatar, dan indikator dot hidup.
- **Elevasi datar (*border-first*):**
  - Kartu & tabel biasa: `box-shadow: none` + `border: 1px solid var(--border)` (hindari efek kartu di dalam kartu berbayangan tebal).
  - Dropdown, modal, dan floating bar saja yang boleh memakai bayangan tipis: `--shadow-pop: 0 12px 32px rgba(25, 12, 14, 0.14)` (light) / `0 16px 40px rgba(0, 0, 0, 0.45)` (dark).
- **Scrollbar:** biarkan tampil halus (`scrollbar-width: thin`) dengan thumb `--border` agar posisi gulir tabel dan halaman tetap terbaca.
- **Sidebar rel (desktop ≥ 768 px):** lebar tetap `92px`, label `11px`, badge antrean Validasi diposisikan **absolut di pojok kanan atas tombol ikon** (`min-width: 18px; height: 18px`), bukan inline di dalam `<span>`.

---

## 6. Komponen Standar (Kelas Bersama)

Satu definisi CSS global untuk menggantikan duplikasi `<style>` di 21 Blade view:

1. **`.panel-utama` / `.kartu-kpi`**: permukaan `var(--bg-card)`, border `1px solid var(--border)`, radius `16px`. Kartu KPI **statis** tidak boleh meloncat (`translateY(-3px)`) saat hover; hanya tautan interaktif yang boleh mengubah warna border menjadi `var(--primary)`.
2. **`.tabel-data` (alias `.tabel-gelap`, `.tabel-monitoring`, `.tabel-odp`)**:
   - Header `var(--bg-hover)`, `border-bottom: 2px solid var(--border)`, teks `var(--teks-mute)` uppercase `0.72rem`.
   - Sel `border-bottom: 1px solid var(--border-soft)`, zebra halus di light/dark mode, `vertical-align: middle`.
   - Sel aksi `white-space: nowrap; text-align: right`.
   - Kolom `WONUM`, `SC ORDER`, `ODP` memakai `.kode-mono`.
3. **`.tab-pill`**: baris tab filter dengan border `var(--border)`, state aktif `background: var(--primary)` dengan teks kontras tinggi (`#FFFFFF` di light, `#24080B` di dark), dilengkapi `aria-current="page"` bila relevan.
4. **`.badge-status` + status warna**: `COMPWORK`/`COMPLETE` (`--ok`), `STARTWORK` (`--info`), `CONTWORK`/`KENDALA` (`--amber`), `WORKFAIL` (`--bad`), `CANCLWORK` (`--teks-mute`). Latar `color-mix` 12–15%, teks solid penuh agar kontras tetap ≥ 4.5:1.
5. **`.form-control` / `.form-select`**: border `1px solid var(--border)`, radius `10px`, **wajib memiliki focus ring jelas** (`outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 20%, transparent)`).
6. **Empty state**: ikon tipis + judul ringkas + 1 kalimat alasan atau saran aksi berikutnya (bukan sekadar `"Tidak ada data"`).
7. **Gerak & aksesibilitas**: hormati `@media (prefers-reduced-motion: reduce)`, pastikan semua tombol ikon punya `aria-label`, dan area sentuh mobile minimal **44×44 px**.

---

## 7. Larangan Khusus (Anti-AI-Slop Checklist)

Sebelum sebuah tahap UI dianggap selesai, pastikan **tidak ada**:
- [ ] Font `Inter`, `Roboto`, atau `@import` Google Fonts di dalam file `.css`.
- [ ] Gradasi ungu-biru atau teks judul bergradasi (`background-clip: text`).
- [ ] Blob/lingkaran dekoratif transparan besar di atas banner operasional.
- [ ] Nested card-in-card dengan bayangan tebal berlapis.
- [ ] `box-shadow: none !important` pada state `:focus` / `:focus-visible`.
- [ ] `scrollbar-width: none` pada `html` / `body`.
- [ ] Teks dengan rasio kontras < 4.5:1 atau ukuran label < 11 px.
- [ ] `hover: translateY(...)` pada kartu data non-interaktif.

---

## 8. Peta Eksekusi Bertahap (Tahap 11)

| Tahap | Branch | Ruang lingkup |
|---|---|---|
| **11a** (ini) | `tahap11a-design-system` | Audit UI & dokumen acuan `docs/design-system/MASTER.md` |
| **11b** | `tahap11b-ui-shell-dan-login` | Satu sumber token di `merahputih.css`, rapikan `desain-hero.css` (hapus `@import Poppins`, tampilkan scrollbar halus, perbaiki posisi badge Validasi & label ≥11px), bersihkan CSS lama di `layouts/app.blade.php` + hapus referensi `gege.jpg`, pindahkan critical `#splash` CSS ke `<head>` `login.blade.php` & hapus duplikasi Bootstrap Icons + teks judul gradasi |
| **11c** | `tahap11c-ui-operasional` | Satukan gaya tabel/tab/filter/focus ring di CSS bersama dan rapikan inline `<style>` di `dashboard`, `dashboard_harian`, `monitoring`, `loker`, `validasi`, `corlap` (plus perbaiki fokus input `monitoring/index.blade.php` & urutan DOM `.kartu-gelap`) |
| **11d** | `tahap11d-ui-mobile-dan-audit` | Terapkan `Plus Jakarta Sans` + `JetBrains Mono` & token kontras ke `mobile-teknisi.css` dan `layouts/mobile.blade.php` **tanpa mengubah alur** `Mulai → Lokasi → Pre → Validasi → Selesai` maupun 10 kendala/10 slot eviden; audit akhir anti-AI-slop + full PHPUnit |

> **Catatan aset gambar:** Kompresi `public/images/bglogin.png` (~1,8 MB) menjadi WebP/JPEG teroptimasi (~200–350 KB) sangat disarankan untuk mempercepat loading login, tetapi dikerjakan terpisah jika disetujui agar tidak mengubah file biner gambar tanpa izin.
