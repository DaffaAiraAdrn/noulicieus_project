@extends('layouts.app')

@section('title', 'Sales & Reports')
@section('page_title', 'Penjualan, Kanal Layanan & Ulasan')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 p-lg-4 h-100">
            <div class="card-header-divider">
                <h2 class="h6 fw-bold mb-0">Tren Pendapatan Harian (Juta Rp)</h2>
            </div>
            <div id="chart-sales-trend" class="plotly-chart-box" style="height: 330px;" role="img"
                 aria-label="Grafik garis tren pendapatan harian Noulicieus dalam jutaan rupiah"></div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 p-lg-4 h-100">
            <div class="card-header-divider">
                <h2 class="h6 fw-bold mb-0">Pendapatan per Kategori Menu</h2>
            </div>
            <div id="chart-category-rev" class="plotly-chart-box" style="height: 330px;" role="img"
                 aria-label="Grafik batang horizontal kontribusi pendapatan per kategori menu"></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 p-lg-4 h-100">
            <div class="card-header-divider">
                <h2 class="h6 fw-bold mb-0">Partisipasi Rating Pelanggan per Cabang</h2>
            </div>
            <div id="chart-rating-bar" class="plotly-chart-box" style="height: 330px;" role="img"
                 aria-label="Grafik batang bertumpuk persentase pesanan yang sudah dinilai dan belum dinilai per cabang"></div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 p-lg-4 h-100">
            <div class="card-header-divider">
                <h2 class="h6 fw-bold mb-0">Distribusi Nilai Transaksi: Dine-in vs Takeaway</h2>
            </div>
            <div id="chart-channel-box" class="plotly-chart-box" style="height: 330px;" role="img"
                 aria-label="Box plot perbandingan nilai transaksi antara layanan Dine-in dan Takeaway"></div>
        </div>
    </div>
</div>

<div class="row g-3 section-divider">
    <div class="col-12 col-lg-7">
        <div class="card-noulicieus p-3 p-lg-4 h-100 d-flex flex-column">
            <div class="card-header-divider">
                <h2 class="h6 fw-bold mb-0">Kata Kunci Ulasan Pelanggan (Word Cloud)</h2>
            </div>
            <img src="{{ asset('images/v09_review_wordcloud.png') }}"
                 alt="Word Cloud kata kunci ulasan pelanggan berbahasa Indonesia pada restoran Noulicieus"
                 class="img-fluid rounded border my-auto" style="max-height: 340px; object-fit: contain;">
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card-noulicieus p-3 p-lg-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="card-header-divider d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="h6 fw-bold mb-0">Sentimen &amp; Kata Kunci Keluhan</h2>
                    <span class="badge rounded-pill {{ $reviewSummary['complaint_reviews'] > 0 ? 'badge-fail' : 'badge-pass' }}">
                        {{ $reviewSummary['complaint_reviews'] }} Keluhan dari {{ $reviewSummary['total_reviews'] }} Ulasan
                    </span>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-2 px-3 rounded border" style="background-color: var(--status-success-soft); border-color: #9AD5B7 !important;">
                            <div class="small text-muted">Ulasan Positif (4–5 ★)</div>
                            <div class="fw-bold fs-5 text-status-success">{{ $reviewSummary['positive_reviews'] }} transaksi</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 px-3 rounded border" style="background-color: var(--status-danger-soft); border-color: #DF9590 !important;">
                            <div class="small text-muted">Keluhan Layanan (1–3 ★)</div>
                            <div class="fw-bold fs-5 text-status-danger">{{ $reviewSummary['complaint_reviews'] }} transaksi</div>
                        </div>
                    </div>
                </div>
                <div class="mb-2">
                    <strong class="small d-block mb-2">Kata Kunci Keluhan Dominan:</strong>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge rounded-pill complaint-keyword-chip">waktu tunggu lambat</span>
                        <span class="badge rounded-pill complaint-keyword-chip">jam makan siang</span>
                        <span class="badge rounded-pill complaint-keyword-chip">kurang hangat</span>
                        <span class="badge rounded-pill complaint-keyword-chip">kecewa</span>
                    </div>
                </div>
                <div>
                    <strong class="small d-block mb-1 mt-3">Sampel Teks Keluhan pada Filter Aktif:</strong>
                    @forelse($reviewSummary['complaint_samples'] as $complaintText)
                        <div class="small p-2 mb-2 rounded card-insight-alert">"{{ $complaintText }}"</div>
                    @empty
                        <div class="small text-muted">Tidak ada ulasan keluhan pada rentang filter ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const catRev = @json($categoryRev);
const channelData = @json($channelData);
const ratingData = @json($ratingData);
const trend = @json($trend);

const catMaxJt = Math.max(...catRev.values, 1) / 1_000_000;
renderChart('chart-category-rev', [{
    y: catRev.labels,
    x: catRev.values.map((v) => +(v / 1_000_000).toFixed(2)),
    customdata: catRev.values.map((v) => 'Rp ' + Math.round(v).toLocaleString('id-ID')),
    type: 'bar',
    orientation: 'h',
    marker: { color: NOULICIEUS.colors.primary },
    text: catRev.values.map((v) => '\u00A0<b>Rp ' + formatIdNumber(v / 1_000_000, 1) + ' Juta</b>'),
    textposition: 'outside',
    textfont: { size: 12, weight: 700, color: NOULICIEUS.colors.dark },
    cliponaxis: false,
    hovertemplate: '<b>%{y}</b><br>Total Pendapatan: <b>%{customdata}</b> (%{x:.2f} Juta)<extra></extra>',
}], {
    margin: { l: 180, r: 115, t: 24, b: 64 },
    xaxis: {
        title: 'Pendapatan (Juta Rp)',
        range: [0, catMaxJt * 1.32],
        tickfont: { size: 12, weight: 700 },
    },
    yaxis: {
        autorange: 'reversed',
        tickmode: 'array',
        tickvals: catRev.labels,
        ticktext: catRev.labels.map((l) => '<b>' + l + '</b>'),
        tickfont: { size: 12, weight: 700 },
        ticks: 'outside',
        ticklen: 10,
        tickcolor: 'rgba(0,0,0,0)',
    },
});

const chColors = [NOULICIEUS.colors.primary, NOULICIEUS.colors.bronze];
renderChart('chart-channel-box', Object.entries(channelData).map(([name, vals], i) => ({
    y: vals.map((v) => +(v / 1_000_000).toFixed(3)),
    name,
    type: 'box',
    marker: { color: chColors[i % chColors.length] },
    hovertemplate: '<b>' + name + '</b><br>Nilai Transaksi: <b>Rp %{y:.2f} Juta</b><extra></extra>',
})), {
    margin: { l: 105, r: 30, t: 24, b: 54 },
    xaxis: {
        tickfont: { size: 13, weight: 700 },
    },
    yaxis: {
        title: 'Nilai Transaksi (Juta Rp)',
        tickprefix: 'Rp ',
        ticksuffix: ' Juta',
        hoverformat: '.2f',
        rangemode: 'tozero',
        tickfont: { size: 12, weight: 600 },
        ticks: 'outside',
        ticklen: 8,
        tickcolor: 'rgba(0,0,0,0)',
    },
    showlegend: false,
});

const branches = Object.keys(ratingData);
renderChart('chart-rating-bar', [
    {
        x: branches,
        y: branches.map((b) => ratingData[b].rated),
        name: 'Sudah Dinilai',
        type: 'bar',
        marker: { color: NOULICIEUS.colors.primary },
        hovertemplate: '<b>%{x}</b><br>Sudah Dinilai: <b>%{y:.1f}%</b><extra></extra>',
    },
    {
        x: branches,
        y: branches.map((b) => ratingData[b].unrated),
        name: 'Belum Dinilai',
        type: 'bar',
        marker: { color: NOULICIEUS.colors.gold },
        hovertemplate: '<b>%{x}</b><br>Belum Dinilai: <b>%{y:.1f}%</b><extra></extra>',
    },
], {
    barmode: 'stack',
    legend: { orientation: 'h', y: 1.12 },
    xaxis: { tickfont: { size: 12, weight: 700 } },
    yaxis: { title: 'Persentase (%)', range: [0, 108] },
});

renderChart('chart-sales-trend', [{
    x: trend.dates,
    y: trend.revenues,
    customdata: trend.counts,
    name: 'Pendapatan Harian',
    type: 'scatter',
    mode: 'lines+markers',
    fill: 'tozeroy',
    fillcolor: 'rgba(74, 35, 90, 0.10)',
    line: { color: NOULICIEUS.colors.primary, width: 2.5 },
    marker: { size: 7, color: NOULICIEUS.colors.primary },
    hovertemplate:
        '<b>%{x|%d-%m-%Y}</b><br>' +
        'Pendapatan: <b>Rp %{y:.2f} Juta</b><br>' +
        'Volume: <b>%{customdata} pesanan</b><extra></extra>',
}], {
    margin: { l: 84, r: 30, t: 24, b: 68 },
    xaxis: {
        title: 'Tanggal (Oktober 2026)',
        tickformat: '%d %b',
        hoverformat: '%d-%m-%Y',
    },
    yaxis: {
        title: 'Pendapatan (Juta Rp)',
        rangemode: 'tozero',
        ticks: 'outside',
        ticklen: 8,
        tickcolor: 'rgba(0,0,0,0)',
    },
});
</script>
@endpush