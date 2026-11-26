@extends('layouts.app')

@section('title', 'Overview')
@section('page_title', 'Overview Operasional')
@section('page_subtitle', 'Ringkasan 6 KPI utama, tren harian, panel insight otomatis, dan sebaran cabang')
@section('main_class', 'page-overview')
@section('hide_top_filter', true)

@section('content')
<div class="row g-3 mb-4 align-items-stretch">
    <div class="col-12 col-lg-6 col-xl-5 d-flex">
        <div class="row g-3 flex-grow-1">
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Total Pendapatan"
                    value="Rp {{ number_format($kpis['total_revenue'] / 1000000, 2, ',', '.') }} Jt"
                    subtitle="AOV Rp {{ number_format($kpis['avg_order_value'], 0, ',', '.') }}" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Total Pesanan"
                    value="{{ number_format($kpis['total_orders'], 0, ',', '.') }}"
                    subtitle="Rating {{ number_format($kpis['avg_rating'], 2, ',', '.') }}/5 ({{ number_format($kpis['rating_rate_pct'], 1) }}%)" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Rata-rata Saji"
                    value="{{ number_format($kpis['avg_prep_min'], 2, ',', '.') }} menit"
                    subtitle="Target <= 15 menit"
                    :badge="$kpis['avg_prep_min'] <= 15 ? 'AMAN' : 'TINGGI'"
                    :tone="$kpis['avg_prep_min'] <= 15 ? 'pass' : 'fail'" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Ketepatan SLA"
                    value="{{ number_format($kpis['on_time_rate_pct'], 2, ',', '.') }}%"
                    subtitle="<= 20 menit: {{ number_format($kpis['within_20_rate_pct'], 2, ',', '.') }}%"
                    :badge="$kpis['on_time_rate_pct'] > 90 ? 'PASS' : 'ALERT'"
                    :tone="$kpis['on_time_rate_pct'] > 90 ? 'pass' : 'fail'" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Okupansi Meja"
                    value="{{ number_format($kpis['occupancy_rate_pct'], 1, ',', '.') }}%"
                    subtitle="{{ $kpis['occupied_tables'] }} / {{ $kpis['total_tables'] }} meja terisi"
                    badge="LIVE" tone="warn" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Gross Margin"
                    value="{{ number_format($kpis['gross_margin_pct'], 2, ',', '.') }}%"
                    subtitle="Net Margin: {{ number_format($kpis['net_margin_pct'], 2, ',', '.') }}%"
                    :badge="$kpis['net_margin_pct'] >= 10 ? 'PASS' : 'ALERT'"
                    :tone="$kpis['net_margin_pct'] >= 10 ? 'pass' : 'fail'" />
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6 col-xl-7 d-flex flex-column gap-3">
        <x-filter-bar :compact="true" />

        <div class="card-noulicieus p-3 flex-grow-1 d-flex flex-column">
            <h2 class="h6 fw-bold mb-2">Tren Pendapatan &amp; Volume Pesanan Harian</h2>
            <div id="chart-overview-trend" class="flex-grow-1 overview-trend-chart plotly-chart-box" role="img"
                 aria-label="Grafik kombinasi tren pendapatan harian dan jumlah pesanan bulan Oktober 2026"></div>
        </div>
    </div>
</div>

@php
    $activeAlertsCount = collect($insights)->where('status', 'fail')->count();
@endphp

<div class="row g-3 align-items-stretch">
    <div class="col-12 col-lg-6 col-xl-5">
        <div class="card-noulicieus p-3 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0">Panel Insight &amp; Peringatan Otomatis</h2>
                @if($activeAlertsCount > 0)
                    <span class="badge rounded-pill badge-fail">
                        <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>{{ $activeAlertsCount }} ALERT AKTIF
                    </span>
                @else
                    <span class="badge rounded-pill badge-pass">
                        <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>SEMUA TARGET TERPENUHI
                    </span>
                @endif
            </div>
            @foreach($insights as $item)
                <x-insight-alert :title="$item['title']" :status="$item['status']"
                    :metric="$item['metric']" :action="$item['action']" />
            @endforeach
        </div>
    </div>

    <div class="col-12 col-lg-6 col-xl-7">
        <div class="card-noulicieus p-3 h-100 d-flex flex-column">
            <h2 class="h6 fw-bold mb-2">Lokasi Cabang Noulicieus</h2>
            <div id="chart-branch-map" class="flex-grow-1 overview-branch-map plotly-chart-box" role="img"
                 aria-label="Peta interaktif lokasi cabang Noulicieus Padang dan Bukittinggi berdasarkan pendapatan dan tingkat keterlambatan"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const trend = @json($trend);
renderChart('chart-overview-trend', [
    {
        x: trend.dates,
        y: trend.revenues,
        name: 'Pendapatan (Jt Rp)',
        type: 'bar',
        marker: {
            color: 'rgba(74, 35, 90, 0.25)',
            line: { color: NOULICIEUS.colors.primary, width: 1.2 },
        },
        hovertemplate: 'Rp %{y:.2f} Juta<extra></extra>',
    },
    {
        x: trend.dates,
        y: trend.counts,
        name: 'Jumlah Pesanan',
        type: 'scatter',
        mode: 'lines+markers',
        yaxis: 'y2',
        line: { color: NOULICIEUS.colors.bronze, width: 2.5 },
        marker: { size: 6, color: NOULICIEUS.colors.bronze },
        hovertemplate: '%{y} pesanan<extra></extra>',
    },
], {
    hovermode: 'x unified',
    hoverlabel: {
        bgcolor: '#FFFFFF',
        bordercolor: '#D8D2E1',
        font: { family: NOULICIEUS.fontFamily, color: NOULICIEUS.colors.dark, size: 13 },
    },
    legend: { orientation: 'h', y: 1.1 },
    margin: { t: 28, b: 64 },
    xaxis: {
        title: { text: 'Tanggal (Oktober 2026)' },
        tickformat: '%d %b',
        hoverformat: '%d %b %Y',
    },
    yaxis: {
        title: { text: 'Pendapatan (Jt Rp)', font: { color: NOULICIEUS.colors.primary } },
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