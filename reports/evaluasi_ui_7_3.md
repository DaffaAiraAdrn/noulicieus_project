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
| **User feedback** | Daftar periksa status *hover*, indikator *loading*, pesan *error* validasi, dan konfirmasi *sukses* pada seluruh alur interaksi | Status *hover* pada *topbar*, tombol, baris tabel, dan *tooltip* Plotly sudah responsif, namun versi awal belum memiliki indikator *loading* saat filter dikirim/grafik dimuat, pesan *error* bila tanggal `Mulai > Sampai`, maupun konfirmasi *sukses* filter aktif. | 1) Menambahkan *spinner loading* (`Memuat...`) pada tombol *Terapkan/Reset* dan indikator `Memuat visualisasi data...` pada kanvas grafik.<br>2) Menambahkan *banner error* validasi (`role="alert"`) saat `Mulai > Sampai` serta *fallback error* jika CDN grafik gagal.<br>3) Menambahkan *banner sukses* (`role="status"`) rincian filter aktif dan lencana `3 ALERT AKTIF`. |
| **Accessibility** | Pemeriksaan rasio kontras WCAG 2.1 AA ($\ge 4,5:1$), navigasi tombol `Tab` keyboard, tautan lewati konten, atribut `<label for>`, dan `alt` / `aria-label` | Rasio kontras memenuhi WCAG AA (teks utama `#1B1624` di `#FAF8FC` = `17,5:1`; tombol `#4A235A` = `11,4:1`; lencana merah `#B42318` dengan teks putih = `5,97:1`). Seluruh input filter memiliki `<label for>`, kanvas grafik memiliki `role="img"` + `aria-label`, dan indikator status memadukan warna + ikon + teks. | Menambahkan *focus ring* `:focus-visible` untuk navigasi keyboard, tautan *Lewati ke konten utama*, serta pembeda ganda (ikon + teks + garis tepi) agar tidak bergantung pada warna semata. |
