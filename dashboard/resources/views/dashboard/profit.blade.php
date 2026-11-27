@extends('layouts.app')

@section('title', 'Food Cost & Profit')
@section('page_title', 'Food Cost, Margin & Simulasi Harga')

@section('content')
@if($simulation)
<div class="row g-3 mb-4" id="simulasi-harga-card">
    <div class="col-12">
        <div class="card-noulicieus p-3" style="border-left: 4px solid var(--brand-primary);">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 pb-2 border-bottom">
                <div>
                    <h2 class="h6 fw-bold mb-0" id="sim-card-heading">
                        Simulasi Elastisitas Harga Menu: <span id="sim-menu-title" class="text-brand-primary">{{ $simulation['menu_name'] }}</span>
                    </h2>
                    <small class="text-muted" id="sim-mode-note">Acuan awal PB-08 (Menu Terlaris +15%) · Pilih menu bermargin &lt; 20% untuk menguji perbaikan margin</small>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge rounded-pill badge-info-neutral"
                          title="Elastisitas permintaan mengukur kepekaan volume penjualan terhadap perubahan harga. Nilai −0,6 berarti kenaikan harga 10% diperkirakan menurunkan porsi terjual sebesar 6%.">
                        <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>Info Elastisitas: <span id="sim-elast-badge">−0,6</span>
                    </span>
                    <button type="button" id="sim-reset-pb08" class="btn btn-preset btn-sm">
                        Reset Acuan PB-08
                    </button>
                </div>
            </div>

            <div class="row g-3 align-items-end mb-3">
                <div class="col-12 col-md-5">
                    <label for="sim-menu-select" class="form-label small fw-semibold mb-1">Pilih Menu yang Disimulasikan</label>
                    <select id="sim-menu-select" class="form-select form-select-sm">
                        @foreach($menus as $m)
                            <option value="{{ $m['menu_name'] }}" @selected($m['menu_name'] === $simulation['menu_name'])>
                                {{ $m['menu_name'] }}
                                @if($m['menu_name'] === $simulation['menu_name']) (★ Terlaris — Acuan PB-08)
                                @elseif($m['margin_pct'] < 20) (⚠ Margin {{ number_format($m['margin_pct'], 1, ',', '.') }}% &lt; 20%)
                                @else (Margin {{ number_format($m['margin_pct'], 1, ',', '.') }}%)
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-7 col-md-4">
                    <label for="sim-hike-range" class="form-label small fw-semibold mb-1 d-flex justify-content-between">
                        <span>Persentase Kenaikan Harga</span>
                        <strong class="text-brand-primary" id="sim-hike-label">+15%</strong>
                    </label>
                    <input id="sim-hike-range" type="range" class="form-range" min="0" max="35" step="1" value="15">
                </div>
                <div class="col-5 col-md-3">
                    <label for="sim-elasticity-input" class="form-label small fw-semibold mb-1">Asumsi Elastisitas</label>
                    <input id="sim-elasticity-input" type="number" class="form-control form-control-sm" step="0.1" min="-2.0" max="0.0" value="-0.6">
                </div>
            </div>

            <div class="row g-2 small">
                <div class="col-6 col-md-4 col-xl">
                    <div class="p-2 rounded border bg-light h-100">
                        <div class="text-muted">Harga Jual</div>
                        <div class="fw-bold" id="sim-out-price">
                            Rp {{ number_format($simulation['p0'], 0, ',', '.') }} &rarr; Rp {{ number_format($simulation['p1'], 0, ',', '.') }}
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-xl">
                    <div class="p-2 rounded border bg-light h-100">
                        <div class="text-muted">Margin Menu (Target ≥ 20%)</div>
                        <div class="fw-bold" id="sim-out-margin">—</div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-xl">
                    <div class="p-2 rounded border bg-light h-100">
                        <div class="text-muted">Proyeksi Volume</div>
                        <div class="fw-bold" id="sim-out-qty">
                            {{ number_format($simulation['q0'], 0, ',', '.') }} &rarr; {{ number_format($simulation['q1'], 0, ',', '.') }} porsi (−9,0%)
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-6 col-xl">
                    <div class="p-2 rounded border bg-light h-100">
                        <div class="text-muted">Proyeksi Pendapatan</div>
                        <div class="fw-bold text-success" id="sim-out-rev">
                            Rp {{ number_format($simulation['rev1'], 0, ',', '.') }} ({{ str_replace('.', ',', sprintf('%+.2f%%', $simulation['rev_diff_pct'])) }})
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl">
                    <div class="p-2 rounded border bg-light h-100">
                        <div class="text-muted">Proyeksi Laba Kotor</div>
                        <div class="fw-bold text-success" id="sim-out-gp">
                            Rp {{ number_format($simulation['gp1'], 0, ',', '.') }} ({{ str_replace('.', ',', sprintf('%+.2f%%', $simulation['gp_diff_pct'])) }})
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 class="h6 fw-bold mb-0">Margin Keuntungan per Menu</h2>
                <div class="small d-flex align-items-center gap-3">
                    <span><span class="legend-swatch" style="background-color: var(--status-danger);"></span>&lt; 20% Perlu Tindakan</span>
                    <span><span class="legend-swatch" style="background-color: var(--brand-primary);"></span>≥ 20% Aman</span>
                </div>
            </div>
            <div id="chart-menu-margin" class="plotly-chart-box" style="height: 380px;" role="img"
                 aria-label="Grafik batang horizontal persentase margin keuntungan per menu terhadap batas minimum 20 persen"></div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card-noulicieus p-3 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 class="h6 fw-bold mb-0">Matriks Kuadran Volume vs Margin</h2>
                <span class="small text-muted">Menu Engineering (Hover titik untuk detail)</span>
            </div>
            <div id="chart-vol-margin" class="plotly-chart-box" style="height: 380px;" role="img"
                 aria-label="Matriks kuadran scatter plot hubungan volume porsi terjual dengan persentase margin per menu"></div>
        </div>
    </div>
</div>

<div class="row g-3" id="tabel-stok-menu">
    <div class="col-12">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
            <h2 class="section-title fw-bold mb-0">Ringkasan HPP, Margin &amp; Stok Siap Saji</h2>
            <span class="small text-muted">Klik judul kolom (▲▼) untuk mengurutkan · Stok merupakan snapshot akhir periode (31 Okt 2026)</span>
        </div>
        <div class="card-noulicieus p-3">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small" id="menu-profit-table">
                    <thead class="table-light text-secondary">
                        <tr>
                            <th class="sortable-th" data-sort-col="0" data-sort-type="text">Menu <span class="sort-indicator">↕</span></th>
                            <th class="sortable-th" data-sort-col="1" data-sort-type="text">Kategori <span class="sort-indicator">↕</span></th>
                            <th class="text-end sortable-th" data-sort-col="2" data-sort-type="num">Harga Jual (Rp) <span class="sort-indicator">↕</span></th>
                            <th class="text-end sortable-th" data-sort-col="3" data-sort-type="num">HPP (Rp) <span class="sort-indicator">↕</span></th>
                            <th class="text-end sortable-th" data-sort-col="4" data-sort-type="num">Margin (Target ≥ 20%) <span class="sort-indicator">▲</span></th>
                            <th class="text-end sortable-th" data-sort-col="5" data-sort-type="num">Terjual (Porsi) <span class="sort-indicator">↕</span></th>
                            <th class="text-end sortable-th" data-sort-col="6" data-sort-type="num">Stok Bahan (Porsi, Kritis ≤ 15) <span class="sort-indicator">↕</span></th>
                            <th class="text-center">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($menus as $m)
                            <tr>
                                <td class="fw-semibold" data-val="{{ $m['menu_name'] }}">{{ $m['menu_name'] }}</td>
                                <td data-val="{{ $m['category'] }}">{{ $m['category'] }}</td>
                                <td class="text-end" data-val="{{ $m['selling_price'] }}">{{ number_format($m['selling_price'], 0, ',', '.') }}</td>
                                <td class="text-end" data-val="{{ $m['food_cost'] }}">{{ number_format($m['food_cost'], 0, ',', '.') }}</td>
                                <td class="text-end" data-val="{{ $m['margin_pct'] }}">
                                    @if($m['margin_pct'] < 20)
                                        <span class="badge rounded-pill badge-fail">
                                            <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>{{ number_format($m['margin_pct'], 1, ',', '.') }}% · Perlu Tindakan
                                        </span>
                                    @else
                                        <span class="fw-semibold">{{ number_format($m['margin_pct'], 1, ',', '.') }}%</span>
                                    @endif
                                </td>
                                <td class="text-end" data-val="{{ $m['qty_sold'] }}">{{ number_format($m['qty_sold'], 0, ',', '.') }}</td>
                                <td class="text-end" data-val="{{ $m['stock_qty'] }}">
                                    @if($m['stock_qty'] <= 15)
                                        <span class="badge rounded-pill badge-fail">
                                            <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>{{ $m['stock_qty'] }} · Kritis
                                        </span>
                                    @else
                                        <span>{{ $m['stock_qty'] }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($m['margin_pct'] < 20)
                                        <button type="button" class="btn btn-preset btn-sm text-brand-primary fw-bold"
                                                data-simulate-menu="{{ $m['menu_name'] }}">
                                            Simulasikan &rarr;
                                        </button>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada menu pada filter ini.</td></tr>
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
const defaultSimMenu = @json($simulation['menu_name'] ?? null);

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
    text: menus.map((m) => '\u00A0<b>' + formatIdNumber(m.margin_pct, 1) + '%</b>'),
    textposition: 'outside',
    textfont: { size: 11.5, weight: 700, color: NOULICIEUS.colors.dark },
    cliponaxis: false,
    hovertemplate:
        '<b>%{y}</b> (%{customdata[0]})<br>' +
        'Margin: <b>%{x:.1f}%</b><br>' +
        'Harga Jual: %{customdata[1]} | HPP: %{customdata[2]}<br>' +
        'Terjual: %{customdata[3]} porsi | Stok: %{customdata[4]} porsi<extra></extra>',
}], {
    margin: { l: 215, r: 68, t: 18, b: 56 },
    xaxis: {
        title: 'Margin (%)',
        range: [0, Math.max(...menus.map((m) => m.margin_pct), 25) * 1.24],
        tickfont: { size: 11.5, weight: 700 },
    },
    yaxis: {
        tickmode: 'array',
        tickvals: menus.map((m) => m.menu_name),
        ticktext: menus.map((m) => '<b>' + m.menu_name + '</b>'),
        tickfont: { size: 11.5, weight: 700 },
        ticks: 'outside',
        ticklen: 8,
        tickcolor: 'rgba(0,0,0,0)',
    },
    shapes: [{
        type: 'line', x0: 20, x1: 20, y0: 0, y1: 1, yref: 'paper',
        layer: 'above',
        line: { color: NOULICIEUS.colors.danger, width: 2, dash: 'dash' },
    }],
});

const sortedVolumes = [...menus.map((m) => m.qty_sold)].sort((a, b) => a - b);
const midIndex = Math.floor(sortedVolumes.length / 2);
const medianVolume = sortedVolumes.length === 0
    ? 0
    : sortedVolumes.length % 2 !== 0
        ? sortedVolumes[midIndex]
        : (sortedVolumes[midIndex - 1] + sortedVolumes[midIndex]) / 2;

const maxQty = Math.max(...menus.map((m) => m.qty_sold), 10);
const minQty = Math.min(...menus.map((m) => m.qty_sold), 0);
const maxMargin = Math.max(...menus.map((m) => m.margin_pct), 30);
const topQtyVal = sortedVolumes.length > 0 ? sortedVolumes[sortedVolumes.length - 1] : -1;

const classifyQuadrant = (qty, margin) => {
    if (margin >= 20 && qty >= medianVolume) return 'Star (Pertahankan)';
    if (margin < 20 && qty >= medianVolume) return 'Plowhorse (Naikkan Harga / Tekan HPP)';
    if (margin >= 20 && qty < medianVolume) return 'Puzzle (Promosikan)';
    return 'Dog (Evaluasi / Re-engineering)';
};

const scatterAnnotations = [];
menus.forEach((m) => {
    const isKeyOutlier = m.margin_pct < 20 || m.qty_sold === topQtyVal;
    if (!isKeyOutlier) return;
    const isRightEdge = m.qty_sold > maxQty * 0.82;
    const isLow = m.margin_pct < 16;
    scatterAnnotations.push({
        x: m.qty_sold,
        y: m.margin_pct,
        text: '<b>' + m.menu_name + '</b>',
        showarrow: true,
        arrowhead: 0,
        arrowwidth: 1,
        arrowcolor: m.margin_pct < 20 ? NOULICIEUS.colors.danger : NOULICIEUS.colors.primary,
        ax: isRightEdge ? -58 : 48,
        ay: isLow ? -20 : (m.margin_pct < 20 ? 20 : -18),
        font: {
            size: 10.5,
            color: m.margin_pct < 20 ? NOULICIEUS.colors.danger : NOULICIEUS.colors.primary,
        },
        bgcolor: 'rgba(255,255,255,0.88)',
        borderpad: 2,
    });
});

const quadrantLabels = [
    { x: maxQty * 1.08, y: maxMargin * 1.06, text: '<b>STAR</b> (Laris · Margin Sehat)', xanchor: 'right', color: NOULICIEUS.colors.success },
    { x: Math.max(minQty - 6, 0), y: maxMargin * 1.06, text: '<b>PUZZLE</b> (Margin Sehat · Kurang Laris)', xanchor: 'left', color: NOULICIEUS.colors.primary },
    { x: maxQty * 1.08, y: 5, text: '<b>PLOWHORSE</b> (Laris · Margin < 20%)', xanchor: 'right', color: NOULICIEUS.colors.danger },
    { x: Math.max(minQty - 6, 0), y: 5, text: '<b>DOG</b> (Kurang Laris · Margin < 20%)', xanchor: 'left', color: NOULICIEUS.colors.neutral },
].map((q) => ({
    x: q.x,
    y: q.y,
    text: q.text,
    showarrow: false,
    xanchor: q.xanchor,
    font: { size: 9.5, color: q.color },
    opacity: 0.85,
}));

renderChart('chart-vol-margin', [{
    x: menus.map((m) => m.qty_sold),
    y: menus.map((m) => m.margin_pct),
    customdata: menus.map((m) => [
        m.menu_name,
        m.category,
        m.stock_qty,
        classifyQuadrant(m.qty_sold, m.margin_pct),
    ]),
    hovertemplate:
        '<b>%{customdata[0]}</b> (%{customdata[1]})<br>' +
        'Kuadran: <b>%{customdata[3]}</b><br>' +
        'Terjual: <b>%{x} porsi</b><br>' +
        'Margin: <b>%{y:.1f}%</b> · Stok: %{customdata[2]} porsi<extra></extra>',
    mode: 'markers',
    type: 'scatter',
    marker: {
        size: 13,
        color: menus.map((m) => m.margin_pct < 20 ? NOULICIEUS.colors.danger : NOULICIEUS.colors.primary),
        line: { color: '#FFFFFF', width: 1.5 },
    },
}], {
    margin: { l: 64, r: 36, t: 24, b: 56 },
    xaxis: {
        title: 'Total Kuantitas Terjual (Porsi)',
        range: [Math.max(minQty - 12, 0), maxQty * 1.14],
    },
    yaxis: {
        title: 'Margin (%)',
        range: [0, maxMargin * 1.14],
    },
    shapes: [
        {
            type: 'line', y0: 20, y1: 20, x0: 0, x1: 1, xref: 'paper',
            line: { color: NOULICIEUS.colors.danger, width: 1.8, dash: 'dash' },
        },
        {
            type: 'line', x0: medianVolume, x1: medianVolume, y0: 0, y1: 1, yref: 'paper',
            line: { color: '#8C8499', width: 1.5, dash: 'dot' },
        },
    ],
    annotations: [...quadrantLabels, ...scatterAnnotations],
});

// Interactive Price Elasticity Simulator
const menuSelect = document.getElementById('sim-menu-select');
const hikeRange = document.getElementById('sim-hike-range');
const elastInput = document.getElementById('sim-elasticity-input');
const resetPb08Btn = document.getElementById('sim-reset-pb08');

function updatePriceSimulation() {
    if (!menuSelect || !hikeRange || !elastInput) return;
    const chosen = menus.find((m) => m.menu_name === menuSelect.value) || menus[0];
    if (!chosen) return;

    const hikePct = Number(hikeRange.value) / 100;
    const elasticity = Number(elastInput.value || -0.6);
    const p0 = chosen.selling_price;
    const cost = chosen.food_cost;
    const q0 = chosen.qty_sold;
    const p1 = Math.round(p0 * (1 + hikePct));
    const q1 = Math.max(0, Math.round(q0 * (1 + hikePct * elasticity)));

    const m0 = p0 > 0 ? ((p0 - cost) / p0) * 100 : 0;
    const m1 = p1 > 0 ? ((p1 - cost) / p1) * 100 : 0;
    const rev0 = p0 * q0;
    const rev1 = p1 * q1;
    const gp0 = (p0 - cost) * q0;
    const gp1 = (p1 - cost) * q1;

    const revDiff = rev0 > 0 ? ((rev1 - rev0) / rev0) * 100 : 0;
    const gpDiff = gp0 > 0 ? ((gp1 - gp0) / gp0) * 100 : 0;
    const qtyDiff = q0 > 0 ? ((q1 - q0) / q0) * 100 : 0;

    document.getElementById('sim-menu-title').textContent = chosen.menu_name;
    document.getElementById('sim-hike-label').textContent = '+' + hikeRange.value + '%';
    document.getElementById('sim-elast-badge').textContent = formatIdNumber(elasticity, 1).replace('-', '−');

    document.getElementById('sim-out-price').innerHTML =
        `Rp ${Math.round(p0).toLocaleString('id-ID')} &rarr; Rp ${p1.toLocaleString('id-ID')}`;

    const marginTone = m1 >= 20 ? 'text-success' : 'text-danger';
    const marginStatus = m1 >= 20 ? '✓ Aman' : '⚠ < 20%';
    document.getElementById('sim-out-margin').innerHTML =
        `${formatIdNumber(m0, 1)}% &rarr; <span class="${marginTone}">${formatIdNumber(m1, 1)}% (${marginStatus})</span>`;

    document.getElementById('sim-out-qty').innerHTML =
        `${q0.toLocaleString('id-ID')} &rarr; ${q1.toLocaleString('id-ID')} porsi (${qtyDiff >= 0 ? '+' : ''}${formatIdNumber(qtyDiff, 1)}%)`;

    const revClass = revDiff >= 0 ? 'text-success' : 'text-danger';
    document.getElementById('sim-out-rev').className = 'fw-bold ' + revClass;
    document.getElementById('sim-out-rev').textContent =
        `Rp ${rev1.toLocaleString('id-ID')} (${revDiff >= 0 ? '+' : ''}${formatIdNumber(revDiff, 2)}%)`;

    const gpClass = gpDiff >= 0 ? 'text-success' : 'text-danger';
    document.getElementById('sim-out-gp').className = 'fw-bold ' + gpClass;
    document.getElementById('sim-out-gp').textContent =
        `Rp ${gp1.toLocaleString('id-ID')} (${gpDiff >= 0 ? '+' : ''}${formatIdNumber(gpDiff, 2)}%)`;
}

if (menuSelect && hikeRange && elastInput) {
    menuSelect.addEventListener('change', updatePriceSimulation);
    hikeRange.addEventListener('input', updatePriceSimulation);
    elastInput.addEventListener('input', updatePriceSimulation);
    if (resetPb08Btn && defaultSimMenu) {
        resetPb08Btn.addEventListener('click', () => {
            menuSelect.value = defaultSimMenu;
            hikeRange.value = 15;
            elastInput.value = -0.6;
            updatePriceSimulation();
        });
    }
    updatePriceSimulation();
}

document.querySelectorAll('[data-simulate-menu]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const targetMenu = btn.getAttribute('data-simulate-menu');
        if (menuSelect && targetMenu) {
            menuSelect.value = targetMenu;
            const item = menus.find((m) => m.menu_name === targetMenu);
            if (item && item.margin_pct < 20) {
                const neededPrice = item.food_cost / 0.8;
                const neededPct = Math.min(35, Math.max(1, Math.ceil(((neededPrice - item.selling_price) / item.selling_price) * 100)));
                hikeRange.value = neededPct;
            }
            updatePriceSimulation();
            document.getElementById('simulasi-harga-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

// Client-side sortable table headers
const profitTable = document.getElementById('menu-profit-table');
if (profitTable) {
    let sortState = { col: 4, asc: true };
    profitTable.querySelectorAll('.sortable-th').forEach((th) => {
        th.addEventListener('click', () => {
            const colIdx = Number(th.getAttribute('data-sort-col'));
            const sortType = th.getAttribute('data-sort-type');
            sortState = { col: colIdx, asc: sortState.col === colIdx ? !sortState.asc : true };

            const tbody = profitTable.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr')).filter((r) => r.children.length > 1);
            rows.sort((rowA, rowB) => {
                const rawA = rowA.children[colIdx].getAttribute('data-val') || '';
                const rawB = rowB.children[colIdx].getAttribute('data-val') || '';
                const cmp = sortType === 'num'
                    ? Number(rawA) - Number(rawB)
                    : rawA.localeCompare(rawB, 'id');
                return sortState.asc ? cmp : -cmp;
            });
            rows.forEach((r) => tbody.appendChild(r));

            profitTable.querySelectorAll('.sortable-th .sort-indicator').forEach((ind) => { ind.textContent = '↕'; });
            th.querySelector('.sort-indicator').textContent = sortState.asc ? '▲' : '▼';
        });
    });
}
</script>
@endpush
