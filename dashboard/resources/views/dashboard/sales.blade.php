@extends('layouts.app')

@section('title', 'Sales & Reports')
@section('page_title', 'Penjualan, Kanal Layanan & Rating')
@section('page_subtitle', 'Kontribusi kategori menu, perbandingan Dine-in vs Takeaway, dan partisipasi ulasan')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 h-100">
            <h2 class="h6 fw-bold mb-2">Tren Pendapatan Harian (Juta Rp)</h2>
            <div id="chart-sales-trend" style="height: 330px;"></div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 h-100">
            <h2 class="h6 fw-bold mb-2">Pendapatan per Kategori Menu</h2>
            <div id="chart-category-rev" style="height: 330px;"></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 h-100">
            <h2 class="h6 fw-bold mb-2">Partisipasi Rating Pelanggan per Cabang</h2>
            <div id="chart-rating-bar" style="height: 330px;"></div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 h-100">
            <h2 class="h6 fw-bold mb-2">Distribusi Nilai Transaksi: Dine-in vs Takeaway</h2>
            <div id="chart-channel-box" style="height: 330px;"></div>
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
    text: catRev.values.map((v) => '\u00A0<b>Rp ' + (v / 1_000_000).toFixed(1) + ' Juta</b>'),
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
        '<b>%{x|%d %b %Y}</b><br>' +
        'Pendapatan: <b>Rp %{y:.2f} Juta</b><br>' +
        'Volume: <b>%{customdata} pesanan</b><extra></extra>',
}], {
    margin: { l: 84, r: 30, t: 24, b: 68 },
    xaxis: {
        title: 'Tanggal (Oktober 2026)',
        tickformat: '%d %b',
        hoverformat: '%d %b %Y',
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