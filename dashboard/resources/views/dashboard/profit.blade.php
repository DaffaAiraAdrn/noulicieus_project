@extends('layouts.app')

@section('title', 'Food Cost & Profit')
@section('page_title', 'Food Cost, Margin & Simulasi Harga')
@section('page_subtitle', 'Identifikasi menu bermargin rendah (< 20%), stok kritis, dan proyeksi kenaikan harga +15%')
@section('hide_top_filter', true)

@section('content')
<div class="row g-3 mb-4 align-items-stretch">
    <div class="col-12 {{ $simulation ? 'col-lg-6' : '' }}">
        <x-filter-bar :panel="true" />
    </div>

    @if($simulation)
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 h-100 d-flex flex-column justify-content-between" style="border-left: 4px solid var(--brand-gold);">
            <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
                <h2 class="h6 fw-bold mb-0">Simulasi Kenaikan Harga +15% Menu Terlaris: {{ $simulation['menu_name'] }}</h2>
                <span class="badge rounded-pill badge-pass">Elastisitas Permintaan -0,6</span>
            </div>
            <div class="row g-3 small my-auto">
                <div class="col-12 col-sm-6">
                    <div class="text-muted">Harga Jual</div>
                    <div class="fw-bold">Rp {{ number_format($simulation['p0'], 0, ',', '.') }} &rarr; Rp {{ number_format($simulation['p1'], 0, ',', '.') }}</div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="text-muted">Proyeksi Volume</div>
                    <div class="fw-bold">{{ $simulation['q0'] }} &rarr; {{ $simulation['q1'] }} porsi (-9,0%)</div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="text-muted">Proyeksi Pendapatan</div>
                    <div class="fw-bold text-success">Rp {{ number_format($simulation['rev1'], 0, ',', '.') }} ({{ sprintf('%+.2f%%', $simulation['rev_diff_pct']) }})</div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="text-muted">Proyeksi Laba Kotor</div>
                    <div class="fw-bold text-success">Rp {{ number_format($simulation['gp1'], 0, ',', '.') }} ({{ sprintf('%+.2f%%', $simulation['gp_diff_pct']) }})</div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 h-100">
            <h2 class="h6 fw-bold mb-2">Margin Keuntungan per Menu (Batas Minimum 20%)</h2>
            <div id="chart-menu-margin" class="plotly-chart-box" style="height: 370px;" role="img"
                 aria-label="Grafik batang horizontal persentase margin keuntungan per menu terhadap batas minimum 20 persen"></div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 h-100">
            <h2 class="h6 fw-bold mb-2">Volume Penjualan vs Margin (%)</h2>
            <div id="chart-vol-margin" class="plotly-chart-box" style="height: 370px;" role="img"
                 aria-label="Scatter plot hubungan volume porsi terjual dengan persentase margin per menu"></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12">
        <h2 class="section-title fw-bold mb-2">Ringkasan HPP, Margin &amp; Stok Menu</h2>
        <div class="card-noulicieus p-3">
            <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small">
            <thead class="table-light text-uppercase text-secondary">
                <tr>
                    <th>Menu</th>
                    <th>Kategori</th>
                    <th class="text-end">Harga Jual</th>
                    <th class="text-end">HPP</th>
                    <th class="text-center">Margin</th>
                    <th class="text-end">Terjual</th>
                    <th class="text-center">Stok</th>
                </tr>
            </thead>
            <tbody>
                @forelse($menus as $m)
                    <tr>
                        <td class="fw-semibold">{{ $m['menu_name'] }}</td>
                        <td>{{ $m['category'] }}</td>
                        <td class="text-end">Rp {{ number_format($m['selling_price'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($m['food_cost'], 0, ',', '.') }}</td>
                        <td class="text-center">
                            <span class="badge rounded-pill {{ $m['margin_pct'] < 20 ? 'badge-fail' : 'badge-pass' }}">
                                {{ number_format($m['margin_pct'], 1) }}%
                            </span>
                        </td>
                        <td class="text-end">{{ $m['qty_sold'] }}</td>
                        <td class="text-center">
                            <span class="badge rounded-pill {{ $m['stock_qty'] <= 15 ? 'badge-fail' : 'badge-pass' }}">
                                {{ $m['stock_qty'] }} unit
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada menu pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const menus = @json($menus);

renderChart('chart-menu-margin', [{
    y: menus.map((m) => m.menu_name),
    x: menus.map((m) => m.margin_pct),
    customdata: menus.map((m) => [
        m.category,
        'Rp ' + Math.round(m.selling_price).toLocaleString('id-ID'),
        'Rp ' + Math.round(m.food_cost).toLocaleString('id-ID'),
        m.qty_sold,
        m.stock_qty,
    ]),
    type: 'bar',
    orientation: 'h',
    marker: { color: menus.map((m) => m.margin_pct < 20 ? NOULICIEUS.colors.danger : NOULICIEUS.colors.primary) },
    text: menus.map((m) => '\u00A0<b>' + m.margin_pct.toFixed(1) + '%</b>'),
    textposition: 'outside',
    textfont: { size: 12, weight: 700, color: NOULICIEUS.colors.dark },
    cliponaxis: false,
    hovertemplate:
        '<b>%{y}</b> (%{customdata[0]})<br>' +
        'Margin: <b>%{x:.1f}%</b><br>' +
        'Harga Jual: %{customdata[1]} | HPP: %{customdata[2]}<br>' +
        'Terjual: %{customdata[3]} porsi | Stok: %{customdata[4]} unit<extra></extra>',
}], {
    margin: { l: 235, r: 80, t: 24, b: 64 },
    xaxis: {
        title: 'Margin (%)',
        range: [0, Math.max(...menus.map((m) => m.margin_pct), 25) * 1.25],
        tickfont: { size: 12, weight: 700 },
    },
    yaxis: {
        tickmode: 'array',
        tickvals: menus.map((m) => m.menu_name),
        ticktext: menus.map((m) => '<b>' + m.menu_name + '</b>'),
        tickfont: { size: 12, weight: 700 },
        ticks: 'outside',
        ticklen: 10,
        tickcolor: 'rgba(0,0,0,0)',
    },
    shapes: [{
        type: 'line', x0: 20, x1: 20, y0: 0, y1: 1, yref: 'paper',
        layer: 'above',
        line: { color: '#FFFFFF', width: 2, dash: 'dash' },
    }],
});

renderChart('chart-vol-margin', [{
    x: menus.map((m) => m.qty_sold),
    y: menus.map((m) => m.margin_pct),
    text: menus.map((m) => m.menu_name),
    customdata: menus.map((m) => [m.category, m.stock_qty]),
    hovertemplate: '<b>%{text}</b><br>Kategori: %{customdata[0]}<br>Terjual: %{x} porsi<br>Margin: %{y:.1f}%<br>Stok: %{customdata[1]} unit<extra></extra>',
    mode: 'markers+text',
    type: 'scatter',
    textposition: 'top center',
    textfont: { size: 9, color: NOULICIEUS.colors.dark },
    marker: {
        size: 13,
        color: menus.map((m) => m.margin_pct < 20 ? NOULICIEUS.colors.danger : NOULICIEUS.colors.primary),
        line: { color: '#FFFFFF', width: 1.5 },
    },
}], {
    xaxis: { title: 'Total Kuantitas Terjual (Porsi)' },
    yaxis: { title: 'Margin (%)' },
    shapes: [{
        type: 'line', y0: 20, y1: 20, x0: 0, x1: 1, xref: 'paper',
        line: { color: NOULICIEUS.colors.danger, width: 1.8, dash: 'dash' },
    }],
});
</script>
@endpush