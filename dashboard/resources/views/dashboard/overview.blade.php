@extends('layouts.app')

@section('title', 'Overview')
@section('page_title', 'Overview Operasional')
@section('main_class', 'page-overview')

@php
    $activeAlertsCount = collect($insights)->where('status', 'fail')->count();
@endphp

@section('header_badge')
    @if($activeAlertsCount > 0)
        <a href="#panel-insight" class="header-alert-banner text-decoration-none">
            <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
            <span><strong>{{ $activeAlertsCount }} Indikator Perlu Tindakan</strong> — Lihat Detail &darr;</span>
        </a>
    @else
        <span class="badge rounded-pill badge-pass px-3 py-2">
            <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Semua Target Operasional Aman
        </span>
    @endif
@endsection

@section('content')
<div class="row g-4 mb-4 align-items-stretch">
    <div class="col-12 col-xl-5 d-flex">
        <div class="row g-3 flex-grow-1">
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Total Pendapatan"
                    value="Rp {{ number_format($kpis['total_revenue'] / 1000000, 2, ',', '.') }} Jt"
                    subtitle="Rata-rata Rp {{ number_format($kpis['avg_order_value'], 0, ',', '.') }}" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Total Pesanan"
                    value="{{ number_format($kpis['total_orders'], 0, ',', '.') }}"
                    subtitle="Rating {{ number_format($kpis['avg_rating'], 2, ',', '.') }}/5 ({{ number_format($kpis['rating_rate_pct'], 1, ',', '.') }}%)" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Rata-rata Waktu Saji"
                    value="{{ number_format($kpis['avg_prep_min'], 2, ',', '.') }} mnt"
                    :subtitle="$kpis['delayed_orders'] > 0
                        ? number_format($kpis['delayed_orders'], 0, ',', '.') . ' pesanan melewati 15 mnt'
                        : 'Seluruh pesanan disajikan ≤ 15 mnt'" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Ketepatan SLA"
                    value="{{ number_format($kpis['on_time_rate_pct'], 2, ',', '.') }}%"
                    subtitle="Saji ≤ 15 mnt (target > 90%)"
                    :badge="$kpis['on_time_rate_pct'] > 90 ? 'Aman' : 'Perlu Tindakan'"
                    :tone="$kpis['on_time_rate_pct'] > 90 ? 'pass' : 'fail'" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Okupansi Meja"
                    value="{{ number_format($kpis['occupancy_rate_pct'], 1, ',', '.') }}%"
                    subtitle="{{ $kpis['occupied_tables'] }} / {{ $kpis['total_tables'] }} meja terisi"
                    badge="Snapshot" tone="live" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Gross Profit Margin"
                    value="{{ number_format($kpis['gross_margin_pct'], 2, ',', '.') }}%"
                    subtitle="Net Margin {{ number_format($kpis['net_margin_pct'], 2, ',', '.') }}%"
                    :badge="$kpis['net_margin_pct'] >= 10 ? 'Aman' : 'Perlu Tindakan'"
                    :tone="$kpis['net_margin_pct'] >= 10 ? 'pass' : 'fail'" />
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-7 d-flex">
        <div class="card-noulicieus p-3 p-lg-4 flex-grow-1 d-flex flex-column w-100">
            <h2 class="h6 fw-bold mb-2">Tren Pendapatan &amp; Volume Pesanan Harian</h2>
            <div id="chart-overview-trend" class="flex-grow-1 overview-trend-chart plotly-chart-box" role="img"
                 aria-label="Grafik kombinasi tren pendapatan harian dan jumlah pesanan bulan Oktober 2026"></div>
        </div>
    </div>
</div>

<div class="row g-4 align-items-stretch" id="panel-insight">
    <div class="col-12 col-xl-5">
        <div class="card-noulicieus p-3 p-lg-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0">Panel Insight &amp; Peringatan Otomatis</h2>
                @if($activeAlertsCount > 0)
                    <span class="badge rounded-pill badge-fail">
                        <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>{{ $activeAlertsCount }} Perlu Tindakan
                    </span>
                @else
                    <span class="badge rounded-pill badge-pass">
                        <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Semua Aman
                    </span>
                @endif
            </div>
            @foreach($insights as $item)
                <x-insight-alert :title="$item['title']" :status="$item['status']"
                    :metric="$item['metric']" :action="$item['action']"
                    :linkRoute="$item['link_route'] ?? null"
                    :linkHash="$item['link_hash'] ?? ''"
                    :linkLabel="$item['link_label'] ?? null" />
            @endforeach
        </div>
    </div>

    <div class="col-12 col-xl-7">
        <div class="card-noulicieus p-3 p-lg-4 h-100 d-flex flex-column">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 class="h6 fw-bold mb-0">Peta Lokasi &amp; Kinerja Cabang</h2>
                <span class="chart-legend-inline small">Ukuran = Pendapatan · Warna = % Terlambat</span>
            </div>
            <div id="chart-branch-map" class="flex-grow-1 overview-branch-map plotly-chart-box" role="img"
                 aria-label="Peta interaktif lokasi cabang Noulicieus Padang dan Bukittinggi berdasarkan pendapatan dan persentase keterlambatan"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const trend = @json($trend);

let xRange = undefined;
if (trend.dates.length > 0) {
    const startBound = new Date(trend.dates[0] + 'T00:00:00');
    const endBound = new Date(trend.dates[trend.dates.length - 1] + 'T00:00:00');
    xRange = [
        new Date(startBound.getTime() - 14 * 3600 * 1000).toISOString().slice(0, 19),
        new Date(endBound.getTime() + 14 * 3600 * 1000).toISOString().slice(0, 19),
    ];
}

renderChart('chart-overview-trend', [
    {
        x: trend.dates,
        y: trend.revenues,
        name: 'Pendapatan (Juta Rp)',
        type: 'bar',
        marker: {
            color: 'rgba(74, 35, 90, 0.55)',
            line: { color: NOULICIEUS.colors.primary, width: 1.2 },
        },
        hovertemplate: 'Pendapatan: <b>Rp %{y:.2f} Juta</b><extra></extra>',
    },
    {
        x: trend.dates,
        y: trend.counts,
        name: 'Jumlah Pesanan',
        type: 'scatter',
        mode: 'lines+markers',
        yaxis: 'y2',
        line: { color: NOULICIEUS.colors.bronze, width: 2.6 },
        marker: { size: 6, color: NOULICIEUS.colors.bronze },
        hovertemplate: 'Volume: <b>%{y} pesanan</b><extra></extra>',
    },
], {
    hovermode: 'x unified',
    hoverlabel: {
        bgcolor: '#FFFFFF',
        bordercolor: '#D8D2E1',
        font: { family: NOULICIEUS.fontFamily, color: NOULICIEUS.colors.dark, size: 12.5 },
    },
    legend: { orientation: 'h', y: 1.14 },
    margin: { t: 28, b: 56 },
    xaxis: {
        title: { text: 'Tanggal Transaksi' },
        tickformat: '%d %b',
        hoverformat: '%d-%m-%Y',
        ...(xRange ? { range: xRange } : {}),
    },
    yaxis: {
        title: { text: 'Pendapatan (Juta Rp)', font: { color: NOULICIEUS.colors.primary } },
        tickfont: { color: NOULICIEUS.colors.primary },
        rangemode: 'tozero',
    },
    yaxis2: {
        title: { text: 'Jumlah Pesanan', font: { color: NOULICIEUS.colors.bronze } },
        tickfont: { color: NOULICIEUS.colors.bronze },
        overlaying: 'y',
        side: 'right',
        showgrid: false,
        rangemode: 'tozero',
    },
});

renderBranchMap('chart-branch-map', @json($branchMap));
</script>
@endpush
