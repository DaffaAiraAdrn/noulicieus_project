@extends('layouts.app')

@section('title', 'Overview')
@section('page_title', 'Overview Operasional')
@section('main_class', 'page-overview')

@section('content')
<div class="row g-3 mb-4 align-items-stretch">
    <div class="col-12 col-lg-6 col-xl-5 d-flex">
        <div class="row g-3 flex-grow-1">
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Total Pendapatan"
                    value="Rp {{ number_format($kpis['total_revenue'] / 1000000, 2, ',', '.') }} Jt"
                    subtitle="Rata-rata Rp {{ number_format($kpis['avg_order_value'], 0, ',', '.') }} / pesanan" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Total Pesanan"
                    value="{{ number_format($kpis['total_orders'], 0, ',', '.') }}"
                    subtitle="Rating {{ number_format($kpis['avg_rating'], 2, ',', '.') }}/5 dari {{ number_format($kpis['rating_rate_pct'], 1, ',', '.') }}% pesanan" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Rata-rata Waktu Saji"
                    value="{{ number_format($kpis['avg_prep_min'], 2, ',', '.') }} menit"
                    subtitle="Target rata-rata ≤ 15 menit"
                    :badge="$kpis['avg_prep_min'] <= 15 ? 'Aman' : 'Perlu Tindakan'"
                    :tone="$kpis['avg_prep_min'] <= 15 ? 'pass' : 'fail'" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Ketepatan SLA (≤ 15 Mnt)"
                    value="{{ number_format($kpis['on_time_rate_pct'], 2, ',', '.') }}%"
                    subtitle="Target > 90% · Toleransi ≤ 20 mnt: {{ number_format($kpis['within_20_rate_pct'], 2, ',', '.') }}%"
                    :badge="$kpis['on_time_rate_pct'] > 90 ? 'Aman' : 'Perlu Tindakan'"
                    :tone="$kpis['on_time_rate_pct'] > 90 ? 'pass' : 'fail'" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Okupansi Meja"
                    value="{{ number_format($kpis['occupancy_rate_pct'], 1, ',', '.') }}%"
                    subtitle="{{ $kpis['occupied_tables'] }} dari {{ $kpis['total_tables'] }} meja terisi (snapshot)"
                    badge="Status Meja" tone="live" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Gross Profit Margin"
                    value="{{ number_format($kpis['gross_margin_pct'], 2, ',', '.') }}%"
                    subtitle="Net Margin: {{ number_format($kpis['net_margin_pct'], 2, ',', '.') }}% (target ≥ 10%)"
                    :badge="$kpis['net_margin_pct'] >= 10 ? 'Aman' : 'Perlu Tindakan'"
                    :tone="$kpis['net_margin_pct'] >= 10 ? 'pass' : 'fail'" />
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6 col-xl-7 d-flex">
        <div class="card-noulicieus p-3 flex-grow-1 d-flex flex-column w-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 class="h6 fw-bold mb-0">Tren Pendapatan &amp; Volume Pesanan Harian</h2>
                <span class="small text-muted">Arsir abu = akhir pekan (Sabtu–Minggu)</span>
            </div>
            <div id="chart-overview-trend" class="flex-grow-1 overview-trend-chart plotly-chart-box" role="img"
                 aria-label="Grafik kombinasi tren pendapatan harian dan jumlah pesanan bulan Oktober 2026 beserta penanda akhir pekan dan titik puncak"></div>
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
                        <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>{{ $activeAlertsCount }} Perlu Tindakan
                    </span>
                @else
                    <span class="badge rounded-pill badge-pass">
                        <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Semua Indikator Aman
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

    <div class="col-12 col-lg-6 col-xl-7">
        <div class="card-noulicieus p-3 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h2 class="h6 fw-bold mb-0">Perbandingan &amp; Peta Lokasi Cabang</h2>
                    <span class="small text-muted">Skala warna aman buta warna (Biru → Oranye/Merah)</span>
                </div>
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Cabang</th>
                                <th class="text-end">Pendapatan</th>
                                <th class="text-end">Pesanan</th>
                                <th class="text-end">SLA ≤ 15 Mnt</th>
                                <th class="text-end">% Telat</th>
                                <th class="text-center">Status SLA</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($branchMap as $branchItem)
                                <tr>
                                    <td class="fw-semibold">{{ $branchItem['branch_name'] }}</td>
                                    <td class="text-end">Rp {{ number_format($branchItem['revenue'] / 1000000, 2, ',', '.') }} Jt</td>
                                    <td class="text-end">{{ number_format($branchItem['orders'], 0, ',', '.') }}</td>
                                    <td class="text-end">{{ number_format($branchItem['on_time_pct'], 1, ',', '.') }}%</td>
                                    <td class="text-end">{{ number_format($branchItem['delayed_pct'], 1, ',', '.') }}%</td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill {{ $branchItem['sla_passed'] ? 'badge-pass' : 'badge-fail' }}">
                                            {{ $branchItem['sla_passed'] ? 'Aman' : 'Perlu Tindakan' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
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

const weekendShapes = [];
if (trend.dates.length > 0) {
    trend.dates.forEach((isoDate) => {
        const dayOfWeek = new Date(isoDate + 'T00:00:00').getDay();
        if (dayOfWeek === 0 || dayOfWeek === 6) {
            const d = new Date(isoDate + 'T00:00:00');
            const prev = new Date(d.getTime() - 12 * 3600 * 1000).toISOString().slice(0, 19);
            const next = new Date(d.getTime() + 12 * 3600 * 1000).toISOString().slice(0, 19);
            weekendShapes.push({
                type: 'rect',
                xref: 'x',
                yref: 'paper',
                x0: prev,
                x1: next,
                y0: 0,
                y1: 1,
                fillcolor: 'rgba(27, 22, 36, 0.055)',
                line: { width: 0 },
                layer: 'below',
            });
        }
    });
}

const peakAnnotations = [];
if (trend.revenues.length > 0) {
    let maxIdx = 0;
    trend.revenues.forEach((val, idx) => {
        if (val > trend.revenues[maxIdx]) maxIdx = idx;
    });
    peakAnnotations.push({
        x: trend.dates[maxIdx],
        y: trend.revenues[maxIdx],
        yref: 'y',
        text: '<b>Puncak: Rp ' + formatIdNumber(trend.revenues[maxIdx], 2) + ' Jt</b>',
        showarrow: true,
        arrowhead: 2,
        ax: 0,
        ay: -24,
        bgcolor: '#F3EBF7',
        bordercolor: NOULICIEUS.colors.primary,
        borderwidth: 1,
        borderpad: 3,
        font: { size: 11, color: NOULICIEUS.colors.primary },
    });
}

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
            color: 'rgba(74, 35, 90, 0.58)',
            line: { color: NOULICIEUS.colors.primary, width: 1.3 },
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
    shapes: weekendShapes,
    annotations: peakAnnotations,
    legend: { orientation: 'h', y: 1.13 },
    margin: { t: 32, b: 58 },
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
