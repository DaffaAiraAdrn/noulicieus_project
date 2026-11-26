@extends('layouts.app')

@section('title', 'Kitchen')
@section('page_title', 'Performa Dapur & SLA Penyajian')
@section('page_subtitle', 'Distribusi waktu saji, perbandingan antar cabang, dan beban jam puncak')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card-noulicieus p-3">
            <h2 class="h6 fw-bold mb-2">Beban Pesanan &amp; Keterlambatan per Jam Operasional</h2>
            <div id="chart-hourly-load" class="plotly-chart-box" style="height: 340px;" role="img"
                 aria-label="Grafik batang perbandingan total pesanan dan pesanan terlambat per jam operasional"></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 h-100">
            <h2 class="h6 fw-bold mb-2">Distribusi Waktu Penyajian (SLA 15 Menit)</h2>
            <div id="chart-prep-hist" class="plotly-chart-box" style="height: 340px;" role="img"
                 aria-label="Histogram distribusi waktu penyajian pesanan terhadap batas SLA 15 menit"></div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 h-100">
            <h2 class="h6 fw-bold mb-2">Perbandingan Waktu Saji Antar Cabang</h2>
            <div id="chart-branch-box" class="plotly-chart-box" style="height: 340px;" role="img"
                 aria-label="Box plot perbandingan distribusi waktu penyajian antara cabang Padang dan Bukittinggi"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const prepValues = @json($prepValues);
const byBranch = @json($byBranch);
const hourly = @json($hourly);

renderChart('chart-prep-hist', [{
    x: prepValues,
    type: 'histogram',
    marker: { color: NOULICIEUS.colors.primary, line: { color: '#FFFFFF', width: 1 } },
    opacity: 0.85,
    name: 'Pesanan',
    hovertemplate:
        '<b>Waktu Saji:</b> %{x} menit<br>' +
        '<b>Jumlah:</b> %{y} pesanan<extra></extra>',
}], {
    xaxis: {
        title: 'Waktu Penyajian (Menit)',
        tickfont: { size: 12, weight: 700 },
    },
    yaxis: {
        title: 'Jumlah Pesanan',
        tickfont: { size: 12, weight: 700 },
        ticks: 'outside',
        ticklen: 8,
        tickcolor: 'rgba(0,0,0,0)',
    },
    shapes: [{
        type: 'line', x0: 15, x1: 15, y0: 0, y1: 1, yref: 'paper',
        line: { color: NOULICIEUS.colors.danger, width: 2, dash: 'dash' },
    }],
    annotations: [{
        x: 15,
        y: 1,
        yref: 'paper',
        xshift: 8,
        text: '<b>Target SLA 15 menit</b>',
        showarrow: false,
        xanchor: 'left',
        bgcolor: '#FDECEB',
        bordercolor: NOULICIEUS.colors.danger,
        borderwidth: 1,
        borderpad: 4,
        font: { color: NOULICIEUS.colors.danger, size: 12 },
    }],
});

function quantile(sorted, q) {
    const pos = (sorted.length - 1) * q;
    const base = Math.floor(pos);
    const rest = pos - base;
    return sorted[base + 1] !== undefined
        ? sorted[base] + rest * (sorted[base + 1] - sorted[base])
        : sorted[base];
}

const branchPalette = [NOULICIEUS.colors.primary, NOULICIEUS.colors.bronze];
const branchStats = Object.entries(byBranch)
    .filter(([, vals]) => vals.length > 0)
    .map(([name, vals]) => {
        const sorted = [...vals].sort((a, b) => a - b);
        const mean = vals.reduce((sum, v) => sum + v, 0) / vals.length;
        const delayed = vals.filter((v) => v > 15).length;

        return {
            name,
            vals,
            min: sorted[0],
            q1: quantile(sorted, 0.25),
            median: quantile(sorted, 0.5),
            q3: quantile(sorted, 0.75),
            max: sorted[sorted.length - 1],
            mean,
            count: vals.length,
            delayedPct: (delayed / vals.length) * 100,
        };
    });

const boxTraces = branchStats.map((s, i) => ({
    x: s.vals.map(() => s.name),
    y: s.vals,
    name: s.name,
    type: 'box',
    width: 0.35,
    marker: { color: branchPalette[i % branchPalette.length] },
    hoverinfo: 'skip',
}));

const summaryTrace = {
    x: branchStats.map((s) => s.name),
    y: branchStats.map((s) => s.median),
    customdata: branchStats.map((s) => [
        s.max.toFixed(1),
        s.q3.toFixed(1),
        s.median.toFixed(1),
        s.mean.toFixed(1),
        s.q1.toFixed(1),
        s.min.toFixed(1),
        s.count,
        s.delayedPct.toFixed(1),
    ]),
    type: 'scatter',
    mode: 'markers',
    marker: { opacity: 0, size: 1 },
    showlegend: false,
    hovertemplate:
        '<b>%{x}</b><br>' +
        'Maksimum: <b>%{customdata[0]} menit</b><br>' +
        'Kuartil 3 (Q3): <b>%{customdata[1]} menit</b><br>' +
        'Median: <b>%{customdata[2]} menit</b><br>' +
        'Rata-rata: <b>%{customdata[3]} menit</b><br>' +
        'Kuartil 1 (Q1): <b>%{customdata[4]} menit</b><br>' +
        'Minimum: <b>%{customdata[5]} menit</b><br>' +
        'Total: %{customdata[6]} pesanan (Telat: %{customdata[7]}%)<extra></extra>',
};

renderChart('chart-branch-box', [...boxTraces, summaryTrace], {
    margin: { l: 92, r: 30, t: 36, b: 56 },
    hovermode: 'x',
    hoverlabel: {
        bgcolor: '#FFFFFF',
        bordercolor: '#D8D2E1',
        align: 'left',
        font: { family: NOULICIEUS.fontFamily, color: NOULICIEUS.colors.dark, size: 13 },
    },
    xaxis: {
        tickfont: { size: 13, weight: 700 },
    },
    yaxis: {
        title: 'Waktu Penyajian (Menit)',
        tickfont: { size: 12, weight: 700 },
        ticks: 'outside',
        ticklen: 8,
        tickcolor: 'rgba(0,0,0,0)',
    },
    showlegend: false,
    shapes: [{
        type: 'line', y0: 15, y1: 15, x0: 0, x1: 1, xref: 'paper',
        line: { color: NOULICIEUS.colors.danger, width: 2, dash: 'dash' },
    }],
    annotations: [{
        x: 1,
        xref: 'paper',
        y: 15,
        yshift: 12,
        text: '<b>Batas SLA 15 menit</b>',
        showarrow: false,
        xanchor: 'right',
        bgcolor: '#FDECEB',
        bordercolor: NOULICIEUS.colors.danger,
        borderwidth: 1,
        borderpad: 3,
        font: { color: NOULICIEUS.colors.danger, size: 11 },
    }],
});

const delayedPct = hourly.total.map((total, idx) =>
    total > 0 ? ((hourly.delayed[idx] / total) * 100).toFixed(1) : '0.0'
);

renderChart('chart-hourly-load', [
    {
        x: hourly.hours,
        y: hourly.total,
        name: 'Total Pesanan',
        type: 'bar',
        marker: { color: NOULICIEUS.colors.primary },
        hovertemplate: 'Total Pesanan: <b>%{y} pesanan</b><extra></extra>',
    },
    {
        x: hourly.hours,
        y: hourly.delayed,
        customdata: delayedPct,
        name: 'Terlambat (> 15 menit)',
        type: 'bar',
        marker: { color: NOULICIEUS.colors.danger },
        hovertemplate: 'Terlambat (> 15 menit): <b>%{y} pesanan (%{customdata}%)</b><extra></extra>',
    },
], {
    barmode: 'group',
    hovermode: 'x unified',
    hoverlabel: {
        bgcolor: '#FFFFFF',
        bordercolor: '#D8D2E1',
        font: { family: NOULICIEUS.fontFamily, color: NOULICIEUS.colors.dark, size: 13 },
    },
    legend: { orientation: 'h', y: 1.14, font: { size: 13 } },
    xaxis: {
        title: 'Jam Operasional (WIB)',
        tickfont: { size: 12, weight: 700 },
    },
    yaxis: {
        title: 'Jumlah Pesanan',
        rangemode: 'tozero',
        tickfont: { size: 12, weight: 700 },
        ticks: 'outside',
        ticklen: 8,
        tickcolor: 'rgba(0,0,0,0)',
    },
});
</script>
@endpush