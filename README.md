# Dasbor Analitik Restoran Noulicieus: Pemantauan Operasional dan Profitabilitas

> **Proyek Akhir Mata Kuliah Visualisasi Data (DIF61143)**  
> Program Studi S1 Informatika, Departemen Informatika, Fakultas Teknologi Informasi, Universitas Andalas  
> **Dosen Pengampu:** Dr. Derisma, MT.

---

## Profil Brand & Sistem

**Noulicieus** (*nourriture délicieuse*) adalah restoran berkonsep *Fine Dining* yang menyajikan hidangan *Western Food & Trendy Beverages* pada dua cabang operasional di Sumatera Barat: **Noulicieus Padang (`BR-PDG`)** dan **Noulicieus Bukittinggi (`BR-BKT`)** dengan jam operasional pukul **08:00–18:00 WIB**.

Repositori ini mengimplementasikan pipeline rekayasa data, pembangkitan visualisasi analitik (kualitatif, kuantitatif, dan geografis), serta aplikasi **Dashboard Manajemen Restoran Interaktif** untuk mendukung pengambilan keputusan bisnis berbasis data.

---

## Fitur Utama

- **6 Modul Halaman Dashboard**:
  1. **Overview** (`/`) — Ringkasan 6 KPI utama (dengan narasi Waktu Saji & Ketepatan SLA yang selaras), *banner* indikator perlu tindakan di *header*, grafik tren harian *dual-axis*, panel peringatan otomatis 5 aturan bisnis bertautan langsung, serta peta interaktif kinerja cabang ramah buta warna.
  2. **Orders** (`/orders`) — Pemantauan rincian transaksi *Dine-in* dan *Takeaway*, indikator keterlambatan SLA, rating bintang, serta kolom teks **Ulasan Pelanggan** untuk penelusuran keluhan operasional.
  3. **Tables** (`/tables`) — Pemantauan *snapshot* ketersediaan 20 meja (96 kursi) yang dikelompokkan dalam 4 zona ruang makan (*Main Dining, Indoor VIP, Window Lounge, Garden Terrace*), dilengkapi kartu filter status interaktif serta *insight* kontribusi pesanan & omzet *dine-in* per zona (`★ Terlaris`) untuk mendukung keputusan General Manager.
  4. **Kitchen** (`/kitchen`) — Evaluasi beban pesanan dan keterlambatan per jam operasional (deteksi *bottleneck* makan siang `12:00–14:00 WIB`), distribusi waktu penyajian terhadap target SLA 15 menit, dan *box plot* perbandingan waktu saji antar cabang.
  5. **Sales & Reports** (`/sales`) — Analisis tren pendapatan harian, kontribusi per kategori menu, distribusi nilai transaksi per kanal layanan (*Dine-in* vs *Takeaway*), partisipasi rating per cabang, serta **Word Cloud & ringkasan sentimen keluhan ulasan pelanggan**.
  6. **Food Cost & Profit** (`/profit`) — Audit HPP & margin per menu (batas minimum 20%), pemetaan kuadran *Menu Engineering* (*Star, Plowhorse, Puzzle, Dog*) pada *scatter plot* volume vs margin, tabel stok kritis ($\le 15$ unit) yang dapat diurutkan (*sortable*), serta simulasi elastisitas kenaikan harga jual $+15\%$ dengan panel parameter kustom lipat (*progressive disclosure*).
- **Panel Filter Global di Sisi Kiri (*Sticky Full-Height Sidebar*)**: Bilah filter konsisten lintas halaman yang dapat diciutkan (`«`), dilengkapi pintasan periode Oktober 2026, input rentang tanggal format Indonesia (`hh-bb-tttt` / hari-bulan-tahun) berkalender, filter cabang (`branch_id`) & kategori menu (`category`), serta umpan balik status perubahan (*dirty state*), validasi *error*, dan *spinner* pemuatan.
- **Panel Insight Otomatis (5 Aturan Bisnis)**: Evaluasi otomatis kepatuhan SLA $\le 15$ menit ($>90\%$), batas toleransi $\le 20$ menit ($\ge 95\%$), margin menu ($\ge 20\%$), stok bahan kritis ($\le 15$ unit), dan *Net Profit Margin* ($\ge 10\%$).
- **Katalog Visualisasi Lengkap**:
  - **Kualitatif (2)**: Flowchart alur proses pesanan end-to-end (Mermaid) & Word Cloud ulasan pelanggan Bahasa Indonesia.
  - **Kuantitatif (7)**: Dual-Axis Line Chart, Horizontal Bar Chart, Histogram + KDE, Scatter Plot berkuadran, 2 Box Plot, dan Stacked Bar Chart (serta grafik interaktif Plotly.js dengan legenda tebal beraksesibilitas tinggi pada dashboard).
  - **Geografis (1)**: Peta titik interaktif lokasi cabang Sumatera Barat berukuran proporsional terhadap pendapatan dan berwarna sesuai tingkat keterlambatan SLA.

---

## Teknologi & Pustaka

| Kategori | Tool / Pustaka | Peran dalam Proyek |
| :--- | :--- | :--- |
| **Bahasa & Pipeline Data** | Python 3.11+, `pandas`, `numpy` | Pembangkitan dataset sintetis (`SEED=42`), pembersihan data (*deduplication, text normalization, outlier & missing imputation*), dan kalkulasi metrik/KPI |
| **Visualisasi Statis & Statistik** | `matplotlib`, `seaborn` | Pembuatan grafik analitik kuantitatif resolusi tinggi (`180 DPI`) bebas *chart junk* |
| **Visualisasi Kualitatif** | `wordcloud`, Mermaid | Pemetaan kata kunci ulasan pelanggan dan pemodelan diagram alur proses & ERD |
| **Visualisasi Geografis & Interaktif** | `plotly` (Python & Plotly.js) | Peta interaktif cabang dan seluruh grafik interaktif pada antarmuka web |
| **Antarmuka Dashboard & Database** | Laravel 12 (PHP 8.2+), Bootstrap 5, SQLite | Aplikasi web multi-halaman, pemfilteran relasional dinamis, dan penerapan *Design System* Noulicieus |
| **Desain UI/UX** | Figma | Perancangan *Wireframe Low-Fidelity* dan *Mockup High-Fidelity* 6 halaman |

---

## Struktur Folder Proyek

```text
noulicieus-dashboard/
├── assets/                  # Logo resmi brand & definisi CSS design tokens
├── data/
│   ├── raw/                 # Dataset sintetis mentah (sebelum pembersihan)
│   └── clean/               # Dataset bersih + kolom turunan siap analitik (4 tabel CSV)
├── dashboard/               # Aplikasi web dashboard interaktif (Laravel 12 + Plotly.js)
│   ├── app/                 # Controller, Model Eloquent, & DashboardAnalyticsService
│   ├── database/            # Migrasi tabel relasional & NoulicieusSeeder (dari data/clean/)
│   ├── public/              # Stylesheet kustom Noulicieus & modul helper Plotly.js
│   ├── resources/views/     # Layout utama, komponen reusable, & 6 halaman Blade
│   └── routes/web.php       # Definisi rute ke-6 modul dashboard
├── notebooks/
│   └── 01_eksplorasi_dan_pembersihan.ipynb  # Inspeksi skema mentah, audit 5 anomali, pembersihan, & validasi relasional
├── reports/
│   ├── figures/             # Keluaran grafik analitik (v01..v09 PNG & HTML)
│   ├── diagrams.md          # Dokumentasi ERD 4 tabel & Flowchart proses pesanan
│   ├── Dokumentasi Pengembangan Prototype.docx     # Dokumentasi Siklus 1 (Prototype v1 — 5 responden)
│   └── Dokumentasi Pengembangan Dashboard v2.docx  # Dokumentasi Siklus 2 (Dashboard v2 -> V2.3, SUS, & Tabel Bab 7.3–7.4)
├── src/
│   ├── __init__.py          # Penanda paket modul analitik Python
│   ├── config.py            # Konstanta path, seed, ambang batas SLA/margin, & palet warna
│   ├── generate_data.py     # Generator dataset sintetis 4 tabel beserta injeksi anomali uji
│   ├── clean_data.py        # Pipeline pembersihan data & pembentukan metrik turunan
│   ├── metrics.py           # Kalkulasi KPI, evaluasi 5 aturan bisnis, & proyeksi harga +15%
│   └── charts.py            # Mesin pembangkit ke-9 artefak visualisasi
├── main.py                  # Runner end-to-end pipeline Python
├── requirements.txt         # Daftar dependensi pustaka Python
└── README.md                # Dokumentasi utama proyek
```

---

## Ringkasan Dataset (`1–31 Oktober 2026`)

| Tabel | Jumlah Baris Bersih | Kunci Utama & Relasi | Deskripsi |
| :--- | :---: | :--- | :--- |
| `branches.csv` | 2 | `branch_id` (PK) | Data master cabang Padang & Bukittinggi beserta koordinat geografis |
| `menus.csv` | 12 | `menu_id` (PK) | Katalog menu 4 kategori, harga jual, HPP (`food_cost`), stok, dan `margin_pct` |
| `tables.csv` | 20 | `table_id` (PK), `branch_id` (FK) | Kapasitas, zona area makan, dan status okupansi meja per cabang |
| `orders.csv` | 650 *(dari 660 raw)* | `order_id` (PK), `branch_id`, `menu_id`, `table_id` (FK) | Transaksi pesanan, durasi saji dapur, rating & ulasan, serta metrik finansial turunan |

Detail lengkap audit *before vs after* pembersihan data, skema relasional ERD, serta alur proses pesanan dapat dilihat pada [`notebooks/01_eksplorasi_dan_pembersihan.ipynb`](notebooks/01_eksplorasi_dan_pembersihan.ipynb) dan [`reports/diagrams.md`](reports/diagrams.md).

---

## Cara Menjalankan Proyek

### 1. Prasyarat Lingkungan
- **Python** `>= 3.11` beserta `pip`
- **PHP** `>= 8.2` (dengan ekstensi `pdo_sqlite` & `sqlite3` aktif) dan **Composer** `>= 2.x`
- Koneksi internet saat membuka dashboard di peramban (untuk memuat aset CDN Plotly.js, Bootstrap 5, dan *map tiles*)

### 2. Menjalankan Pipeline Data & Visualisasi (Python)
Dari direktori utama `noulicieus-dashboard/`:

```bash
pip install -r requirements.txt
python main.py
```

Perintah di atas akan meregenerasi data mentah (`data/raw/`), membersihkan serta memvalidasi data ke `data/clean/`, menampilkan ringkasan audit & KPI di terminal, dan memperbarui seluruh file visualisasi di `reports/figures/`.

### 3. Menjalankan Aplikasi Dashboard Interaktif (Laravel + SQLite)

#### Pada Windows (PowerShell):
```powershell
cd dashboard
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File -Path database/database.sqlite -Force }
php artisan migrate:fresh --seed
php artisan serve
```

#### Pada macOS / Linux (Bash):
```bash
cd dashboard
composer install
cp -n .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

Setelah server aktif, buka peramban dan akses: **`http://127.0.0.1:8000`**
