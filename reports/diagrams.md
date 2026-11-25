# Diagram Arsitektur Data & Proses Operasional Noulicieus

Dokumen ini menyajikan dua visualisasi kualitatif utama untuk ekosistem analitik **Noulicieus** (periode operasional Oktober 2026, pukul 08:00–18:00):

1. **Entity Relationship Diagram (ERD)** — Skema relasional 4 tabel utama beserta kolom mentah (*raw*) dan kolom turunan hasil pembersihan (*clean/derived*).
2. **Flowchart Proses Pesanan Dine-in & Takeaway (Visualisasi Kualitatif #1)** — Alur layanan end-to-end dari kedatangan pelanggan hingga pengumpulan ulasan, mencakup titik *bottleneck* jam makan siang dan evaluasi SLA dapur.

---

## 1. Entity Relationship Diagram (ERD) — 4 Tabel Noulicieus

Model data Noulicieus terdiri atas tiga tabel master (`branches`, `menus`, `tables`) dan satu tabel fakta transaksi (`orders`). Pemisahan ini menjaga integritas referensial antar cabang, katalog menu, kapasitas meja, dan pencatatan pesanan harian.

```mermaid
erDiagram
    branches ||--|{ tables : "memiliki"
    branches ||--o{ orders : "mencatat"
    menus ||--o{ orders : "dipesan_dalam"
    tables |o--o{ orders : "digunakan_untuk_dine_in"

    branches {
        varchar branch_id PK "ID unik cabang (BR-PDG, BR-BKT)"
        varchar branch_name "Nama cabang Noulicieus"
        varchar city "Kota cabang (Padang, Bukittinggi)"
        float latitude "Koordinat lintang cabang"
        float longitude "Koordinat bujur cabang"
    }

    menus {
        varchar menu_id PK "ID unik item menu (MN-01 .. MN-12)"
        varchar menu_name "Nama produk atau menu"
        varchar category "Main Course, Appetizer, Dessert, Trendy Beverages"
        float selling_price "Harga jual satuan dalam IDR"
        float food_cost "Biaya bahan baku atau HPP per porsi"
        int stock_qty "Stok tersedia (ambang kritis <= 15)"
        float margin_pct "Derived clean: (selling_price - food_cost) / selling_price * 100"
    }

    tables {
        varchar table_id PK "ID unik meja dine-in (20 meja total)"
        varchar branch_id FK "Referensi ke branches.branch_id"
        varchar zone "Area meja (Main Dining, Indoor VIP, Garden Terrace, Window Lounge)"
        int capacity "Kapasitas kursi per meja"
        varchar status "Status meja (Occupied, Available, Reserved)"
    }

    orders {
        varchar order_id PK "ID unik transaksi pesanan"
        varchar branch_id FK "Referensi ke branches.branch_id"
        varchar menu_id FK "Referensi ke menus.menu_id"
        varchar table_id FK "Nullable: terisi untuk Dine-in, NULL untuk Takeaway"
        datetime order_datetime "Waktu transaksi (1-31 Okt 2026, 08:00-18:00)"
        varchar service_type "Tipe layanan (Dine-in atau Takeaway)"
        int quantity "Jumlah porsi yang dipesan"
        float prep_minutes "Durasi persiapan dapur dalam menit (valid 2-60)"
        int rating "Nullable: rating pelanggan 1-5 (~40 persen partisipasi)"
        text review_text "Nullable: ulasan teks Bahasa Indonesia (~40 persen)"
        date order_date "Derived clean: tanggal transaksi dari order_datetime"
        int order_hour "Derived clean: jam pemesanan (8-17)"
        varchar day_of_week "Derived clean: nama hari transaksi"
        float revenue "Derived clean: selling_price * quantity"
        float food_cost_total "Derived clean: food_cost * quantity"
        float gross_profit "Derived clean: revenue - food_cost_total"
        boolean is_peak "Derived clean: True jika order_hour pada 12 atau 13"
        boolean is_delayed "Derived clean: True jika prep_minutes > 15 menit"
    }
```

### Penjelasan Kardinalitas & Kolom Turunan (*Clean/Derived*)

- **`branches ||--|{ tables` (1 ke 1..N):** Setiap cabang Noulicieus wajib memiliki minimal satu meja *dine-in*, dan setiap meja hanya dimiliki oleh tepat satu cabang.
- **`branches ||--o{ orders` (1 ke 0..N):** Satu cabang dapat mencatat nol atau banyak pesanan selama periode observasi, sedangkan setiap transaksi hanya terjadi di satu cabang.
- **`menus ||--o{ orders` (1 ke 0..N):** Satu item menu dapat muncul pada nol atau banyak pesanan, sementara setiap baris pesanan mengacu pada satu item menu.
- **`tables |o--o{ orders` (0..1 ke 0..N):** Relasi bersifat opsional di sisi `tables` (`|o`) karena pesanan bertipe **Dine-in** menempati tepat satu meja (`table_id` terisi), sedangkan pesanan bertipe **Takeaway** diproses melalui konter tanpa penempatan meja (`table_id = NULL`).
- **Kolom Turunan (*Clean/Derived*):**
  - Pada tabel `menus`: `margin_pct` dihitung pada tahap *data cleaning* untuk memvalidasi kepatuhan margin kontribusi minimum (`>= 20%`).
  - Pada tabel `orders`: `order_date`, `order_hour`, dan `day_of_week` digunakan untuk agregasi temporal; `revenue`, `food_cost_total`, dan `gross_profit` menopang analisis profitabilitas dan simulasi kenaikan harga +15%; `is_peak` menandai jam makan siang (12:00–14:00); serta `is_delayed` menandai pesanan yang melewati batas SLA standar 15 menit.

---

## 2. Flowchart Proses Pesanan Dine-in & Takeaway (Visualisasi Kualitatif #1)

Diagram alir berikut memetakan perjalanan pesanan secara *end-to-end* di operasional cabang Noulicieus, menyoroti percabangan layanan **Dine-in vs Takeaway**, risiko *bottleneck* dapur pada jam sibuk makan siang (**12:00–14:00**), gerbang evaluasi SLA dua tingkat (**<= 15 menit** dan **<= 20 menit**), hingga tahapan pembayaran serta partisipasi ulasan pelanggan.

```mermaid
flowchart TD
    start(["Pelanggan Datang ke Cabang Noulicieus (08:00 - 18:00)"])
    service_type{"Pilih Tipe Layanan"}
    dine_in["Dine-in: Penetapan Meja Tersedia (table_id terisi)"]
    takeaway["Takeaway: Layanan Langsung di Counter (table_id = NULL)"]
    record_order["Pencatatan Pesanan di POS (order_id, menu_id, quantity, order_datetime)"]
    peak_check{"Cek Jam Sibuk Makan Siang (12:00 - 14:00 / is_peak)?"}
    peak_queue["Antrean Padat Jam Makan Siang: Risiko Bottleneck Dapur Meningkat"]
    normal_queue["Antrean Reguler (Off-Peak): Beban Kerja Dapur Stabil"]
    kitchen_prep["Proses Persiapan Dapur (pencatatan prep_minutes, rentang valid 2 - 60 menit)"]
    sla_std{"Evaluasi SLA Standar: prep_minutes <= 15 menit? (Target > 90%)"}
    sla_ontime["Tepat Waktu: Memenuhi SLA Standar (is_delayed = False)"]
    sla_tol{"Evaluasi Batas Toleransi: prep_minutes <= 20 menit? (Target >= 95%)"}
    sla_minor["Terlambat Ringan: 15 - 20 menit, Masih dalam Toleransi (is_delayed = True)"]
    sla_breach["Pelanggaran SLA: > 20 menit, Indikasi Bottleneck Kritis (is_delayed = True)"]
    handover["Penyajian ke Meja (Dine-in) atau Penyerahan Kemasan di Counter (Takeaway)"]
    payment["Pembayaran Pelanggan & Pencatatan Revenue / Gross Profit"]
    review_gate{"Pelanggan Memberikan Rating & Ulasan? (~40% Partisipasi)"}
    submit_review["Simpan Rating 1-5 & Ulasan Bahasa Indonesia (rating, review_text)"]
    skip_review["Tanpa Umpan Balik (rating = NULL, review_text = NULL)"]
    done(["Transaksi Selesai & Tersimpan di Tabel orders"])

    start --> service_type
    service_type -->|"Dine-in"| dine_in
    service_type -->|"Takeaway"| takeaway
    dine_in --> record_order
    takeaway --> record_order
    record_order --> peak_check
    peak_check -->|"Ya (12:00 - 14:00)"| peak_queue
    peak_check -->|"Tidak (Off-Peak)"| normal_queue
    peak_queue --> kitchen_prep
    normal_queue --> kitchen_prep
    kitchen_prep --> sla_std
    sla_std -->|"Ya (<= 15 mnt)"| sla_ontime
    sla_std -->|"Tidak (> 15 mnt)"| sla_tol
    sla_tol -->|"Ya (15 - 20 mnt)"| sla_minor
    sla_tol -->|"Tidak (> 20 mnt)"| sla_breach
    sla_ontime --> handover
    sla_minor --> handover
    sla_breach --> handover
    handover --> payment
    payment --> review_gate
    review_gate -->|"Ya (~40%)"| submit_review
    review_gate -->|"Tidak (~60%)"| skip_review
    submit_review --> done
    skip_review --> done

    classDef primary fill:#4A235A,stroke:#1B1624,color:#FAF8FC,stroke-width:2px
    classDef decision fill:#FAF8FC,stroke:#4A235A,color:#1B1624,stroke-width:2px
    classDef neutral fill:#F5EFF8,stroke:#8B5A2B,color:#1B1624,stroke-width:1.5px
    classDef success fill:#E8F5EE,stroke:#1E7B4C,color:#1B1624,stroke-width:1.5px
    classDef warning fill:#FDF6E7,stroke:#9A6700,color:#1B1624,stroke-width:1.5px
    classDef danger fill:#FDECEC,stroke:#B42318,color:#1B1624,stroke-width:1.5px

    class start,done primary
    class service_type,peak_check,sla_std,sla_tol,review_gate decision
    class dine_in,takeaway,record_order,normal_queue,kitchen_prep,handover,payment,submit_review,skip_review neutral
    class sla_ontime success
    class peak_queue,sla_minor warning
    class sla_breach danger
```

### Penjelasan Alur Operasional & Titik Evaluasi

1. **Penerimaan & Percabangan Layanan:** Pelanggan yang datang pada jam operasional **08:00–18:00** diarahkan ke alur **Dine-in** (mendapat alokasi `table_id` sesuai kapasitas meja cabang) atau **Takeaway** (dilayani di *counter* tanpa penempatan meja sehingga `table_id` bernilai `NULL`).
2. **Deteksi *Bottleneck* Jam Makan Siang (12:00–14:00):** Setiap pesanan diperiksa apakah masuk dalam rentang jam sibuk (`order_hour` 12 atau 13, ditandai `is_peak = True`). Pada jendela ini, lonjakan volume pesanan secara simultan menciptakan potensi antrean dapur yang memperlama `prep_minutes`.
3. **Evaluasi SLA Dua Tingkat:**
   - **SLA Standar (`<= 15 menit`):** Target operasional Noulicieus mensyaratkan **> 90%** pesanan selesai maksimal 15 menit (`is_delayed = False`).
   - **Batas Toleransi (`<= 20 menit`):** Pesanan di atas 15 menit dievaluasi kembali terhadap ambang toleransi maksimum 20 menit dengan target kepatuhan **>= 95%**. Pesanan yang melampaui 20 menit diklasifikasikan sebagai pelanggaran SLA kritis yang memerlukan intervensi kapasitas dapur atau *prep-ahead* menjelang pukul 12:00.
4. **Penyelesaian Transaksi & Umpan Balik Opsional:** Setelah penyajian atau penyerahan pesanan, sistem menyelesaikan pembayaran dan menghitung `revenue`, `food_cost_total`, serta `gross_profit`. Pada tahap akhir, pelanggan diberi opsi mengisi penilaian skala 1–5 dan ulasan berbahasa Indonesia dengan tingkat partisipasi sekitar **40%**, sedangkan ~60% transaksi selesai tanpa catatan ulasan.
