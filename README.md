<p align="center">
  <img src="public/images/og-basoku.jpg" alt="BASOKU — Spesialis Bahan Baku & Selepan Bakso Pasar" width="100%" />
</p>

<h1 align="center">BASOKU — Aplikasi Perencanaan Racikan &amp; Kios Selepan Bakso Pasar</h1>

<p align="center">
  <em>Kejujuran Takaran, Kemurnian Rasa.</em><br />
  Kalkulator takaran racikan bakso presisi, papan harga pasar transparan, pemesanan WhatsApp terintegrasi, konsultan adonan berbasis AI, dan panel manajemen kios selepan.
</p>

<p align="center">
  <a href="https://basoku.devisrumi.my.id/"><img src="https://img.shields.io/badge/Live%20Demo-basoku.devisrumi.my.id-2D4235?style=for-the-badge" alt="Live Demo"></a>
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Livewire-4.x-FB70A9?style=for-the-badge&logo=livewire&logoColor=white" alt="Livewire 4">
  <img src="https://img.shields.io/badge/Tailwind%20CSS-4.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4">
  <img src="https://img.shields.io/badge/PHPUnit-168%20Tests%20Pass-15803D?style=for-the-badge" alt="PHPUnit 168 Tests">
</p>

---

## Deskripsi Singkat Aplikasi

**BASOKU** adalah aplikasi web *full-stack* berbasis **Laravel 13** dan **Livewire 4** yang dirancang untuk membantu keluarga maupun pedagang bakso merencanakan racikan adonan secara akurat sebelum datang ke los selepan pasar tradisional (**Pasar Klakah, Lumajang**).

Aplikasi ini menyelesaikan masalah umum saat berbelanja bahan bakso di pasar: ketidakpastian perbandingan daging–tepung–bumbu serta selisih antara *nilai bahan murni terpakai* dan *uang tunai riil* akibat pembelian kemasan utuh (seperti tepung kemasan 250g/500g dan pembulatan tunai bumbu curah). Seluruh pesanan dicatat ke database kios dengan kode pelacakan unik dan diteruskan otomatis ke format pesan WhatsApp agar bahan bisa disiapkan tanpa antre.

- **Live Demo Produksi:** https://basoku.devisrumi.my.id/
- **Repository GitHub:** https://github.com/DevisRoomi/project-basoku-abudevis-260558302012

---

## Fitur Utama

### 1. Pelanggan & Publik
- **Kalkulator Racikan & Checkout 1 Pintu (`/kalkulator` & Beranda):**
  - **Mulai dari Nol:** Hitung berdasarkan **Berat Daging** (timbangan interaktif 500g–50kg) atau **Sesuaikan Anggaran** (*binary search* terhadap total uang belanja pasar riil agar checkout tidak pernah melampaui anggaran).
  - **Bawa Daging Sendiri:** Masukkan jenis & berat daging bawaan dari rumah untuk menghitung kebutuhan tepung, bumbu, pelengkap, dan ongkos selepan saja.
  - **Beli Bahan Saja:** Pilih bebas seluruh kategori bahan kios (daging per kg, tepung, bumbu, telur, dan pelengkap) tanpa jasa giling.
  - **Preset Formula & Rasio Kustom (10%–450%):** Mendukung preset resmi kios (*Enak*, *Seimbang*, *Ekonomis*) maupun rasio kustom bebas hingga adonan bakso aci/cilok, lengkap dengan **2 estimasi biaya transparan** (*Biaya Bahan Terpakai* vs *Uang Belanja Pasar*).
- **Papan Daftar Harga Transparan (`/daftar-harga`):** Referensi harga bahan pasar *real-time* dari database dilengkapi pencarian live, filter kategori, label mode jual (*Timbang Bebas*, *Kemasan Utuh*, *Eceran Satuan*), dan informasi tarif jasa selepan.
- **Pelacakan Pesanan Mandiri (`/lacak-pesanan`):** Lacak status antrean penggilingan tanpa login menggunakan kode pelacakan acak non-sekuensial (`#BSK-XXXXXX`) + verifikasi nomor WhatsApp, serta pembatalan mandiri untuk pesanan tamu berstatus *Menunggu*.
- **Konsultan Adonan AI ("Tanya BASOKU"):** Widget chat interaktif berbasis **Google Gemini API** (dengan *graceful degradation* ke basis pengetahuan lokal cerdas bila API Key kosong atau koneksi bermasalah) yang terhubung langsung dengan data harga & formula resmi database kios.
- **Akun Pelanggan & Laboratorium Racikan (`/racikan-saya`, `/pesanan-saya`, `/pengaturan-akun`):** Simpan resep favorit ke database untuk dimuat ulang kapan saja, pantau riwayat pesanan pribadi, ubah email/sandi dengan verifikasi kata sandi saat ini dan pemutusan sesi perangkat lain.
- **Arsip Sejarah & Sains Bakso (`/sejarah-bakso`):** Halaman dokumentasi sejarah kuliner bakso, sains protein miosin dingin, dan logika takaran pasar.
- **Dukungan PWA & SEO:** Manifest PWA (`public/manifest.json`), Service Worker (`public/sw.js`), ikon PNG (`180/192/512`), dan metadata Open Graph (`og-basoku.jpg`).

### 2. Panel Manajemen Admin (`/admin/*`)
- **Dashboard Analitik (`/admin/dashboard`):** Ringkasan omzet tervalidasi, distribusi status pesanan, preferensi racikan terpopuler, dan grafik **Chart.js** (dibundel lokal lewat Vite tanpa CDN eksternal) untuk tren 6 bulan terakhir.
- **Kelola Harga & Stok Bahan (`/admin/bahan`):** Tambah, ubah harga/kemasan/mode jual, hapus bahan non-inti, serta toggle ketersediaan stok yang langsung tersinkronisasi ke halaman publik.
- **Konfigurasi Formula Resep (`/admin/resep`):** Atur rasio daging–tepung–bumbu resmi kios, status *Resmi* vs *Simulasi*, atau pulihkan ke standar bawaan.
- **Manajemen Pesanan & Ekspor CSV (`/admin/pesanan`):** Filter status, ubah status pesanan secara transparan & atomik (`DB::transaction` + `lockForUpdate`), detail struk & cetak struk thermal, tombol WhatsApp pelanggan, serta ekspor rekap CSV anti-*formula injection*.
- **Pengaturan Operasional Kios (`/admin/pengaturan-kios`):** Atur nomor WhatsApp resmi kios, tarif jasa selepan per kg, serta jam buka–tutup operasional WIB secara dinamis.

---

## Teknologi yang Digunakan

| Lapisan | Teknologi | Versi / Keterangan |
| :--- | :--- | :--- |
| **Backend** | PHP & Laravel Framework | PHP `^8.3` (diuji pada PHP 8.4), Laravel `^13.17` |
| **Full-Stack Reaktif** | Livewire & Alpine.js | Livewire `^4.4` |
| **Styling & UI** | Tailwind CSS | Tailwind CSS `^4.0` (`@tailwindcss/vite`) |
| **Asset Bundler** | Vite | Vite `^8.0`, `laravel-vite-plugin ^3.1` |
| **Visualisasi Grafik** | Chart.js | `chart.js ^4.6.2` (di-bundle lokal khusus layout Admin) |
| **Integrasi AI** | Google Gemini API | `gemini-2.5-flash` + fallback lokal otomatis |
| **Database** | MySQL / MariaDB / SQLite | Mendukung MySQL/MariaDB produksi & SQLite WAL lokal |
| **Testing & Kualitas Kode** | PHPUnit & Laravel Pint | PHPUnit `^12.5`, Pint `^1.27` (168 tests, 943 assertions) |

---

## Screenshot / Preview Tampilan

### 1. Halaman Beranda (Hero & Navigasi)
![Halaman Beranda BASOKU](docs/screenshots/beranda-hero.png)

### 2. Kalkulator Takaran & Anggaran Bakso (Struk Live 1 Pintu)
![Kalkulator Takaran & Anggaran BASOKU](docs/screenshots/kalkulator-racikan.png)

### 3. Papan Daftar Harga Transparan & Jasa Selepan
![Daftar Harga Transparan BASOKU](docs/screenshots/daftar-harga.png)

### 4. Pelacakan Status Pesanan (`#BSK-XXXXXX`)
![Lacak Status Pesanan BASOKU](docs/screenshots/lacak-pesanan.png)

---

## Cara Instalasi

### Prasyarat
- **PHP >= 8.3** (dengan ekstensi `pdo_mysql` atau `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `xml`)
- **Composer >= 2.x**
- **Node.js >= 20.x** & **npm**
- **Database:** SQLite (bawaan paling cepat) atau MySQL / MariaDB

### Langkah Instalasi

1. **Clone repository:**
   ```bash
   git clone https://github.com/DevisRoomi/project-basoku-abudevis-260558302012.git
   cd project-basoku-abudevis-260558302012
   ```

2. **Install dependensi PHP & JavaScript:**
   ```bash
   composer install
   npm install
   ```

3. **Salin file environment & buat application key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Di Windows PowerShell, gunakan `copy .env.example .env`.)*

4. **Konfigurasi database di file `.env`:**
   - **Opsi SQLite (paling praktis di lokal):** pastikan `DB_CONNECTION=sqlite`, lalu buat file kosong `database/database.sqlite`.
   - **Opsi MySQL / MariaDB:** ubah konfigurasi berikut di `.env`:
     ```dotenv
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=basoku
     DB_USERNAME=root
     DB_PASSWORD=
     ```
   - *(Opsional)* Isi `GEMINI_API_KEY` di `.env` jika ingin mengaktifkan jawaban live dari Google Gemini pada widget **Tanya BASOKU**. Jika dikosongkan, aplikasi tetap berjalan lancar menggunakan panduan cerdas lokal.

5. **Jalankan migrasi database & seeder data awal (bahan baku, formula resep, akun admin):**
   ```bash
   php artisan migrate --seed
   ```

6. **Build aset frontend (CSS, JS, dan Chart.js lokal):**
   ```bash
   npm run build
   ```

> **Pintasan 1 perintah (opsional):** Anda juga dapat menjalankan `composer run setup` untuk mengeksekusi instalasi dependensi, penyalinan `.env`, `key:generate`, migrasi + seeder, dan build Vite secara otomatis.

---

## Cara Menjalankan Project

### Mode Development Lokal
Jalankan server aplikasi dan Vite secara bersamaan:
```bash
composer run dev
```
Atau jalankan secara terpisah di dua terminal:
```bash
# Terminal 1 — Server Laravel
php artisan serve

# Terminal 2 — Vite HMR (opsional saat mengedit CSS/JS)
npm run dev
```
Buka aplikasi di browser pada **`http://127.0.0.1:8000`** (atau `http://basoku.test` jika menggunakan Laravel Herd).

### Akun Demo Admin (Lokal / Development)
Setelah menjalankan `php artisan db:seed` pada lingkungan lokal (`APP_ENV=local`):
- **Halaman Login:** `/masuk`
- **Email:** `admin@basoku.com`
- **Password:** `password` *(dapat dikustomisasi lewat `ADMIN_EMAIL` & `ADMIN_PASSWORD` di `.env`; di produksi `ADMIN_PASSWORD` wajib diisi)*

### Menjalankan Automated Tests
Untuk memverifikasi seluruh fitur berjalan tanpa error (menggunakan SQLite `:memory:` sehingga aman terhadap database utama):
```bash
php artisan test
```

---

## Struktur Direktori Penting

```text
├── app/
│   ├── Http/
│   │   ├── Controllers/Auth/   # Controller logout
│   │   └── Middleware/         # EnsureAdmin (403) & SecurityHeaders (CSP, HSTS, dll.)
│   ├── Livewire/
│   │   ├── Account/            # ManageAccount (ubah profil/email/sandi + revokasi sesi)
│   │   ├── Admin/              # Dashboard, ManageMaterials, ManageRecipes, ManageOrders, ManageKioskSettings
│   │   ├── Auth/               # Login, Register, ForgotPassword, ResetPassword
│   │   ├── Customer/           # MyRecipeLab & MyOrders
│   │   ├── AiConsultant.php    # Widget Konsultan AI "Tanya BASOKU"
│   │   ├── MaterialCatalog.php # Papan Daftar Harga Transparan
│   │   ├── RecipeCalculator.php# Kalkulator Racikan, Mode Anggaran & Checkout 1 Pintu
│   │   └── TrackOrder.php      # Pelacakan pesanan publik (#BSK-XXXXXX)
│   ├── Models/                 # Material, Order, OrderItem, RecipeFormula, SavedRecipe, KioskSetting, User
│   ├── Services/               # GeminiConsultantService
│   └── Support/                # CheckoutHelper
├── config/                     # Konfigurasi Laravel & trustedproxy.php
├── database/
│   ├── migrations/             # Skema tabel, indeks komposit & tracking_code
│   └── seeders/                # MaterialSeeder, RecipeFormulaSeeder, AdminUserSeeder
├── docs/                       # Dokumen perancangan, ERD, audit & screenshot tampilan
├── public/                     # Aset ter-build (Vite), ikon PWA, OG image, manifest & Service Worker
├── resources/
│   ├── css/ & js/              # Tailwind CSS v4, app.js, dan admin-charts.js (Chart.js lokal)
│   └── views/                  # Blade layouts, components & Livewire views
├── routes/                     # web.php, auth.php, user.php, admin.php
└── tests/Feature/              # 168 automated tests (943 assertions)
```

---

## Lisensi

Proyek ini menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).
