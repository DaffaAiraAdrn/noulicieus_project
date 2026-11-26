# Dokumentasi Evaluasi Kualitas UI — Sub-Bab 7.3 (Visual Hierarchy & Tindak Lanjut 5 Penguji)

Dokumen ini merangkum hasil pengujian **Uji 3 Detik (*Visual Hierarchy*)** dan pengamatan prototipe awal dari **5 responden** pada berkas pengujian di folder `reports/`, beserta perbaikan antarmuka yang telah diterapkan pada **Dashboard v2**.

---

## 1. Rekapitulasi Data Mentah 5 Responden (`reports/Panduan_Pengujian_Pengguna_Noulicieus_*.docx`)

| Kode | Nama Penguji | Peran Simulasi | Elemen Pertama Menonjol (Q1) | Keterlihatan Indikator `ALERT` (Q2) | Ketepatan Menunjuk Filter `<= 3 Detik` (Q3) | Masukan Utama Prototipe (`P1-B` & `P1-C`) |
| :---: | :--- | :--- | :--- | :---: | :---: | :--- |
| **R-01** | **Saskia** | General Manager | Kartu KPI & Peta | Ragu-ragu | Meleset / Tidak kelihatan | Kata kunci ulasan belum tampil; teks KPI diperbesar; `ALERT` kurang mencolok |
| **R-02** | **Dhani** | Pemilik / Keuangan | Grafik (*Line Chart*) | Tidak terlihat | Meleset / Belum terlihat | Kata kunci ulasan belum tampil; teks KPI diperbesar; `ALERT` kurang mencolok |
| **R-03** | **Ibra** | Head Chef / Operasional Dapur | Grafik (*Line Chart*) | Tidak terlihat | Meleset / Belum terlihat | Kata kunci ulasan belum tampil; teks KPI diperbesar; `ALERT` kurang mencolok |
| **R-04** | **Jiyad** | Staf Pengadaan / Inventaris | Kartu KPI / Peringatan | Tidak terlihat | Meleset / Belum terlihat | Kata kunci ulasan belum tampil; teks KPI diperbesar; `ALERT` kurang mencolok |
| **R-05** | **Zahran** | General Manager | Kartu KPI & Peta | Ragu-ragu | Meleset / Tidak kelihatan | Kata kunci ulasan belum tampil; teks KPI diperbesar; `ALERT` kurang mencolok |

### Sintesis Temuan *Visual Hierarchy*:
1. **Keterlihatan Informasi Utama (KPI & Grafik)**: **5 dari 5 responden (100%)** langsung menangkap elemen analitik utama berupa kartu KPI (`3/5`) dan visualisasi grafik/peta (`4/5`).
2. **Keterlihatan Aksi Utama Filter (`<= 3 Detik`)**: **0 dari 5 responden (0%)** berhasil menemukan letak panel filter tanggal/cabang dan tombol aksi utama `Terapkan` dalam 3 detik karena panel diletakkan di bawah grafik tren tanpa judul penanda eksplisit.
3. **Penonjolan Status Kritis (`ALERT`) & Ukuran Teks KPI**: **3 responden** menyatakan indikator `ALERT` tidak terlihat dalam 3 detik dan **2 responden** ragu-ragu akibat warna lencana merah muda pucat yang kurang kontras, disertai masukan seragam untuk memperbesar ukuran teks KPI serta menambahkan informasi kata kunci keluhan ulasan pelanggan.

---

## 2. Tabel 7.3 Evaluasi Kualitas UI (Siap Salin ke Laporan Proyek Akhir)

Berikut adalah format tabel yang selaras persis dengan **Sub-Bab 7.3 Evaluasi Kualitas UI (4 prinsip)** pada *Template Laporan Proyek Akhir Visualisasi Data*:

| Prinsip | Cara uji | Hasil | Perbaikan |
| :--- | :--- | :--- | :--- |
| **Visual hierarchy** | Uji 3 detik kepada 5 responden (Saskia, Dhani, Ibra, Jiyad, dan Zahran) pada halaman *Overview* untuk menunjuk informasi dan aksi utama | **5/5 responden (100%)** langsung mengenali kartu KPI atau grafik utama, namun **0/5 responden** menemukan letak panel filter/tombol *Terapkan* dalam $\le 3$ detik karena berada di bawah *line chart* tanpa judul. Selain itu, **3/5 responden** tidak melihat lencana `ALERT` dan **2/5** ragu-ragu karena warna peringatan kurang kontras dan ukuran angka KPI dinilai perlu diperbesar. | 1) Memindahkan panel filter ke **atas *line chart*** pada kolom kanan atas *Overview*, memberi judul eksplisit **"Panel Filter"** berikon dengan aksen tepi ungu `#4A235A`, serta mempertegas tombol utama **Terapkan**.<br>2) Mengubah lencana `ALERT` menjadi merah solid kontras tinggi (`#B42318`, teks putih + ikon peringatan), memberi bingkai aksen merah pada kartu KPI/aturan yang melanggar target, serta menambahkan penghitung `3 ALERT AKTIF`.<br>3) Memperbesar tipografi angka KPI (`1.9rem` $\rightarrow$ `2.18rem`, *extra-bold*) dan label KPI, serta menampilkan *Word Cloud* & teks keluhan ulasan di halaman *Sales & Reports* dan *Orders*. |
| **Consistency** | Audit token warna, komponen kartu/lencana, dan tipografi `Montserrat` pada seluruh 6 halaman (`Overview`, `Orders`, `Tables`, `Kitchen`, `Sales & Reports`, `Food Cost & Profit`) | Seluruh 6 halaman telah menggunakan komponen Blade yang sama (`<x-kpi-card>`, `<x-filter-bar>`, `<x-insight-alert>`), skala radius `12px`, spasi grid `8px`, serta sinkronisasi penuh token warna antara `src/config.py`, `assets/design_tokens.css`, `noulicieus.css`, dan `noulicieus-charts.js`. | Menyelaraskan definisi variabel CSS pada berkas token desain dengan stylesheet aktif aplikasi serta menyeragamkan header **Panel Filter** di keenam modul. |
| **User feedback** | Daftar periksa status *hover*, navigasi aktif, umpan balik penerapan/reset filter, kondisi data kosong (*empty state*), dan status aturan bisnis | Penanda menu aktif (*topbar* emas), *hover tooltip* interaktif pada seluruh grafik & peta Plotly, pesan tabel kosong, serta status dinamis `PASS` / `ALERT` berjalan responsif saat filter diterapkan maupun di-*reset*. | Menambahkan lencana ringkasan jumlah peringatan aktif (`ALERT AKTIF`) pada header panel insight dan ikon semantik langsung pada kartu KPI maupun tabel ulasan. |
| **Accessibility** | Pemeriksaan rasio kontras WCAG 2.1 AA ($\ge 4,5:1$), navigasi tombol `Tab` keyboard, tautan lewati konten, atribut `<label for>`, dan `alt` / `aria-label` | Rasio kontras memenuhi WCAG AA (teks utama `#1B1624` di `#FAF8FC` = `17,5:1`; tombol `#4A235A` = `11,4:1`; lencana merah `#B42318` dengan teks putih = `5,97:1`). Seluruh input filter memiliki `<label for>`, kanvas grafik memiliki `role="img"` + `aria-label`, dan indikator status memadukan warna + ikon + teks. | Menambahkan *focus ring* `:focus-visible` untuk navigasi keyboard, tautan *Lewati ke konten utama*, serta pembeda ganda (ikon + teks + garis tepi) agar tidak bergantung pada warna semata. |
