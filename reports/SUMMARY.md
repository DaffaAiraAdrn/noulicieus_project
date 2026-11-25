# Ringkasan Verifikasi Pipeline & Analitik — Noulicieus

> **Brand:** Noulicieus (*nourriture délicieuse*) — Fine Dining (*Western Food & Trendy Beverages*)  
> **Cabang:** Noulicieus Padang (`BR-PDG`) & Noulicieus Bukittinggi (`BR-BKT`) | **Periode:** 1–31 Oktober 2026 (08:00–18:00 WIB)  
> **Status Pipeline (`python main.py`):** **BERHASIL (Exit Code 0)** — 4 tabel bersih nol anomali, 9 visualisasi terbentuk, 2 diagram Mermaid selaras skema, seluruh batas baris & aturan *clean code* terpenuhi 100%.

---

## 1. Audit Batas Baris & Modularitas Kode (*Clean Code Compliance*)

| Berkas Python | Baris Aktual | Batas Maksimal | Jumlah Fungsi | Fungsi Terpanjang | Docstring & Type Hints | Status |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| `src/config.py` | **44** | `<= 45` | 0 *(konstanta)* | — | 100% | **PASS** |
| `src/generate_data.py` | **127** | `<= 130` | 9 | 17 baris (`build_orders`) | 100% | **PASS** |
| `src/clean_data.py` | **94** | `<= 100` | 7 | 16 baris (`clean_prep_minutes`) | 100% | **PASS** |
| `src/metrics.py` | **88** | `<= 90` | 5 | 22 baris (`compute_price_projection`) | 100% | **PASS** |
| `src/charts.py` | **178** | `<= 180` | 14 | 20 baris (`plot_branch_map`) | 100% | **PASS** |
| `main.py` | **39** | `<= 40` | 3 | 12 baris (`_print_summary`) | 100% | **PASS** |

*Seluruh konstanta path, `SEED = 42`, palet warna `BRAND_COLORS` (WCAG AA `>= 4,5:1`), dan ambang batas operasional terpusat di `src/config.py` tanpa magic numbers.*

---

## 2. Audit Pembersihan Data (*Before vs After*)

Sumber: `data/raw/` (`orders.csv` = 660 baris) &rarr; `data/clean/` (`branches.csv` = 2 baris × 5 kolom, `menus.csv` = 12 baris × 7 kolom, `tables.csv` = 20 baris × 5 kolom, `orders.csv` = 650 baris × 18 kolom).

| Jenis Anomali (`data/raw/orders.csv`) | Ditemukan (*Before*) | Tersisa (*After*) | Metode Penanganan (`src/clean_data.py`) |
| :--- | :---: | :---: | :--- |
| `duplicate_orders` (duplikat `order_id`) | **10** | **0** | Hapus duplikat mempertahankan baris pertama (`keep="first"`) |
| `inconsistent_service_type` (variasi kapital/spasi) | **10** | **0** | Normalisasi teks ke kategori baku `Dine-in` / `Takeaway` |
| `prep_outliers` (`prep_minutes < 2` atau `> 60` mnt) | **5** | **0** | Ganti ke `NaN` lalu imputasi median per `(branch_id, order_hour)` |
| `missing_prep_minutes` (nilai kosong `NaN`) | **10** | **0** | Imputasi median per `(branch_id, order_hour)` dengan fallback median global |

**Kolom Turunan Terverifikasi di `data/clean/`:**
- `menus.csv`: `margin_pct`
- `orders.csv`: `order_date`, `order_hour`, `day_of_week`, `revenue`, `food_cost_total`, `gross_profit`, `is_peak`, `is_delayed`

---

## 3. Baseline KPIs & Simulasi Kenaikan Harga +15% (PB-08)

| Indikator KPI | Nilai Aktual | Keterangan |
| :--- | :---: | :--- |
| **Total Pendapatan (`total_revenue`)** | **Rp 133.850.000** | 1–31 Oktober 2026 (2 cabang) |
| **Total Pesanan (`total_orders`)** | **650 transaksi** | Padang & Bukittinggi |
| **Rata-rata Nilai Pesanan (`avg_order_value`)** | **Rp 205.923,08** | Dine-in lebih tinggi dari Takeaway |
| **Rata-rata Waktu Penyajian (`avg_prep_min`)** | **11,39 menit** | Padang lebih bervariasi saat jam puncak |
| **Ketepatan Waktu SLA Standar (`on_time_rate_pct`)** | **85,23%** | Persentase pesanan `<= 15 menit` |
| **Kepatuhan Batas Toleransi (`within_20_rate_pct`)** | **98,92%** | Persentase pesanan `<= 20 menit` |
| **Gross Profit Margin (`gross_margin_pct`)** | **37,11%** | Margin kotor terhadap total pendapatan |
| **Net Profit Margin (`net_margin_pct`)** | **12,11%** | Setelah potongan rasio OPEX `25%` |
| **Partisipasi Rating (`rating_rate_pct`)** | **43,08%** | 280 transaksi berating dari 650 pesanan |
| **Rata-rata Rating (`avg_rating`)** | **4,03 / 5,00** | Lebih rendah pada pesanan terlambat (`> 15 mnt`) |

### Proyeksi Elastisitas Kenaikan Harga +15% (Menu Terlaris, Elastisitas `-0,6`)
- **Menu Terlaris:** `MN-06` — **Crispy Calamari Aioli**
- **Harga Jual:** `Rp 75.000` &rarr; **`Rp 86.250`** (`+15%`)
- **Kuantitas Terjual:** `154 porsi` &rarr; **`140 porsi`** (`-9,0%`)
- **Pendapatan:** `Rp 11.550.000` &rarr; **`Rp 12.075.000`** (`+4,55%`)
- **Laba Kotor:** `Rp 5.544.000` &rarr; **`Rp 6.615.000`** (**`+19,32%`**)

---

## 4. Evaluasi 5 Aturan Operasional

| # | Aturan Operasional | Target | Nilai Aktual | Status |
| :-: | :--- | :---: | :--- | :---: |
| 1 | **Standard Prep SLA `<= 15m`** | `> 90%` | **85,23%** | **FAIL (Alert)** |
| 2 | **Menu Margin `>= 20%`** | `0 menus` | **2 menu** (*Wagyu Striploin Steak*, *Pan-Seared Salmon*) | **FAIL (Alert)** |
| 3 | **Max Prep Tolerance `<= 20m`** | `>= 95%` | **98,92%** | **PASS** |
| 4 | **Critical Stock `<= 15`** | `0 menus` | **3 menu** (*Wagyu Striploin Steak*, *Pan-Seared Salmon*, *Seared Scallop Carpaccio*) | **FAIL (Alert)** |
| 5 | **Net Profit Margin `>= 10%`** | `>= 10%` | **12,11%** | **PASS** |

---

## 5. Daftar Keluaran Visualisasi & Diagram (`reports/`)

| Artefak | Jenis | Ukuran |
| :--- | :--- | :---: |
| `reports/figures/v01_daily_trend.png` | Dual-Axis Line Chart (Matplotlib — PB-01/PB-06) | 167,0 KB |
| `reports/figures/v02_menu_margin.png` | Horizontal Bar Chart + Batas 20% (Matplotlib — PB-02) | 111,0 KB |
| `reports/figures/v03_prep_distribution.png` | Histogram + KDE + Garis 15 mnt (Seaborn — PB-03/PB-04) | 81,1 KB |
| `reports/figures/v04_menu_volume_vs_margin.png` | Scatter Plot Volume vs Margin (Seaborn — PB-07/PB-08) | 83,8 KB |
| `reports/figures/v05_branch_prep_boxplot.png` | Box Plot Waktu Saji Antar Cabang (Seaborn — PB-09) | 53,3 KB |
| `reports/figures/v06_channel_spend_boxplot.png` | Box Plot Nilai Transaksi per Layanan (Seaborn — PB-10) | 54,7 KB |
| `reports/figures/v07_rating_participation.png` | Stacked Bar Partisipasi Rating (Matplotlib — PB-05) | 55,8 KB |
| `reports/figures/v08_branch_map.html` | Peta Geografis Interaktif OpenStreetMap (Plotly) | 8,8 KB |
| `reports/figures/v09_review_wordcloud.png` | Word Cloud Ulasan Pelanggan (WordCloud) | 424,6 KB |
| `reports/diagrams.md` | 2 Diagram Mermaid (ERD 4 Tabel & Flowchart Proses Pesanan) | 9,8 KB |
