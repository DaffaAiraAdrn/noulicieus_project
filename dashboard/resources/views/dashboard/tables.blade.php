@extends('layouts.app')

@php
    $fmtSubDmy = function (string $iso): string {
        $p = explode('-', $iso);
        return count($p) === 3 ? "{$p[2]}-{$p[1]}-{$p[0]}" : $iso;
    };
    $subStart = $fmtSubDmy((string) request('start_date', '2026-10-01'));
    $subEnd = $fmtSubDmy((string) request('end_date', '2026-10-31'));
    $subCat = request('category') ?: 'Semua Kategori';
@endphp

@section('title', 'Tables')
@section('page_title', 'Kapasitas & Performa Zona Meja')
@section('page_subtitle')
Snapshot {{ $summary['total'] }} meja ({{ $summary['total_seats'] }} kursi) · Kontribusi dine-in ({{ $subStart }} – {{ $subEnd }})
@endsection

@section('content')
@php
    $occRate = $summary['total'] > 0 ? ($summary['occupied'] / $summary['total']) * 100 : 0;

    $statusMap = [
        'Available' => [
            'badge_class' => 'badge-pass',
            'border'      => 'var(--status-success)',
            'label'       => 'Tersedia',
        ],
        'Occupied'  => [
            'badge_class' => 'badge-warn',
            'border'      => '#C27803',
            'label'       => 'Terisi',
        ],
        'Reserved'  => [
            'badge_class' => 'badge-reserved',
            'border'      => 'var(--status-reserved)',
            'label'       => 'Dipesan',
        ],
    ];

    $zoneOrder = ['Main Dining', 'Indoor VIP', 'Window Lounge', 'Garden Terrace'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <span class="small text-muted">Pilih kartu status untuk menyaring meja:</span>
    <span class="small text-muted" id="table-filter-indicator">Menampilkan: <strong>Semua Status ({{ $summary['total'] }} meja)</strong></span>
</div>

<div class="row g-3 mb-4" role="group" aria-label="Filter status meja">
    <div class="col-6 col-lg-3">
        <button type="button" class="card-noulicieus kpi-filter-card active p-3 h-100 w-100 text-start d-flex flex-column justify-content-between"
                data-status-filter="all" aria-pressed="true">
            <div class="kpi-label d-flex align-items-center gap-2">
                <span class="status-legend-dot" style="background-color: var(--brand-primary);"></span>
                <span>Total Meja</span>
            </div>
            <div class="kpi-value my-2">{{ $summary['total'] }}</div>
            <div class="kpi-subtitle text-muted">Total {{ $summary['total_seats'] }} kursi</div>
        </button>
    </div>

    <div class="col-6 col-lg-3">
        <button type="button" class="card-noulicieus kpi-filter-card p-3 h-100 w-100 text-start d-flex flex-column justify-content-between"
                data-status-filter="Occupied" aria-pressed="false">
            <div class="kpi-label d-flex align-items-center gap-2">
                <span class="status-legend-dot" style="background-color: #C27803;"></span>
                <span>Meja Terisi</span>
            </div>
            <div class="kpi-value my-2">{{ $summary['occupied'] }} <span class="fs-6 fw-semibold text-muted">({{ number_format($occRate, 0, ',', '.') }}%)</span></div>
            <div class="kpi-subtitle text-muted">{{ $summary['occupied_seats'] }} kursi digunakan</div>
        </button>
    </div>

    <div class="col-6 col-lg-3">
        <button type="button" class="card-noulicieus kpi-filter-card p-3 h-100 w-100 text-start d-flex flex-column justify-content-between"
                data-status-filter="Available" aria-pressed="false">
            <div class="kpi-label d-flex align-items-center gap-2">
                <span class="status-legend-dot" style="background-color: var(--status-success);"></span>
                <span>Meja Tersedia</span>
            </div>
            <div class="kpi-value my-2">{{ $summary['available'] }}</div>
            <div class="kpi-subtitle text-muted">{{ $summary['available_seats'] }} kursi kosong</div>
        </button>
    </div>

    <div class="col-6 col-lg-3">
        <button type="button" class="card-noulicieus kpi-filter-card p-3 h-100 w-100 text-start d-flex flex-column justify-content-between"
                data-status-filter="Reserved" aria-pressed="false">
            <div class="kpi-label d-flex align-items-center gap-2">
                <span class="status-legend-dot" style="background-color: var(--status-reserved);"></span>
                <span>Meja Dipesan</span>
            </div>
            <div class="kpi-value my-2">{{ $summary['reserved'] }}</div>
            <div class="kpi-subtitle text-muted">{{ $summary['reserved_seats'] }} kursi reservasi</div>
        </button>
    </div>
</div>

@forelse($byBranch as $branchName => $branchTables)
    @php
        $branchAvailable = $branchTables->where('status', 'Available')->count();
        $branchOccupied = $branchTables->where('status', 'Occupied')->count();
        $branchSeats = (int) $branchTables->sum('capacity');
        $groupedByZone = $branchTables->groupBy('zone')->sortBy(function ($items, $zoneName) use ($zoneOrder) {
            $pos = array_search($zoneName, $zoneOrder, true);
            return $pos === false ? 99 : $pos;
        });
    @endphp
    <div class="card-noulicieus p-3 p-lg-4 mb-4" data-branch-section>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom">
            <div>
                <h2 class="h6 fw-bold mb-1">{{ $branchName }}</h2>
                <small class="text-muted">{{ $branchTables->count() }} meja ({{ $branchSeats }} kursi) · {{ $branchAvailable }} tersedia</small>
            </div>
            <span class="badge rounded-pill badge-live">
                <span class="live-dot me-1" aria-hidden="true"></span>Snapshot Status
            </span>
        </div>

        <div class="row g-4">
            @foreach($groupedByZone as $zoneName => $zoneTables)
                @php
                    $zoneAvail = $zoneTables->where('status', 'Available')->count();
                    $zMetric = $zoneMetrics[$branchName][$zoneName] ?? [
                        'orders_count' => 0, 'revenue' => 0.0, 'avg_spend' => 0.0, 'rev_share_pct' => 0.0, 'is_top_zone' => false,
                    ];
                    $isZoneFull = $zoneAvail === 0;
                @endphp
                <div class="col-12 col-xl-6" data-zone-section>
                    <div class="zone-group-box p-3 p-xl-4 h-100">
                        <div class="mb-3 pb-2 border-bottom">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold" style="font-size: 0.95rem;">{{ $zoneName }}</span>
                                    @if($zMetric['is_top_zone'])
                                        <span class="badge rounded-pill badge-zone-top">★ Terlaris</span>
                                    @endif
                                </div>
                                <span class="small fw-semibold {{ $isZoneFull ? 'text-danger' : 'text-muted' }}">
                                    {{ $zoneAvail }}/{{ $zoneTables->count() }} tersedia
                                </span>
                            </div>
                            <div class="small text-muted">
                                {{ number_format($zMetric['orders_count'], 0, ',', '.') }} pesanan · Omzet Rp {{ number_format($zMetric['revenue'] / 1000000, 2, ',', '.') }} Jt ({{ number_format($zMetric['rev_share_pct'], 0, ',', '.') }}%)
                            </div>
                        </div>

                        <div class="row g-3">
                            @foreach($zoneTables as $table)
                                @php
                                    $meta = $statusMap[$table->status] ?? $statusMap['Reserved'];
                                    $parts = explode('-', $table->table_id);
                                    $humanLabel = 'Meja ' . end($parts);
                                @endphp
                                <div class="col-12 col-sm-6" data-table-card data-table-status="{{ $table->status }}">
                                    <div class="table-status-tile d-flex justify-content-between align-items-center gap-2"
                                         style="border-left-color: {{ $meta['border'] }};">
                                        <div>
                                            <div class="fw-bold" style="font-size: 0.9rem;">{{ $humanLabel }}</div>
                                            <div class="text-muted" style="font-size: 0.78rem;">{{ $table->capacity }} kursi</div>
                                        </div>
                                        <span class="badge rounded-pill {{ $meta['badge_class'] }}">{{ $meta['label'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@empty
    <div class="card-noulicieus p-4 text-center text-muted">Tidak ada data meja untuk cabang ini.</div>
@endforelse
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterButtons = document.querySelectorAll('[data-status-filter]');
    const tableCards = document.querySelectorAll('[data-table-card]');
    const zoneSections = document.querySelectorAll('[data-zone-section]');
    const indicator = document.getElementById('table-filter-indicator');

    const statusLabels = {
        all: 'Semua Status',
        Occupied: 'Meja Terisi',
        Available: 'Meja Tersedia',
        Reserved: 'Meja Dipesan',
    };

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const currentActive = document.querySelector('.kpi-filter-card.active')?.getAttribute('data-status-filter');
            const chosen = btn.getAttribute('data-status-filter');
            const nextStatus = (chosen !== 'all' && currentActive === chosen) ? 'all' : chosen;

            filterButtons.forEach((b) => {
                const isActive = b.getAttribute('data-status-filter') === nextStatus;
                b.classList.toggle('active', isActive);
                b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });

            let visibleCount = 0;
            tableCards.forEach((card) => {
                const match = nextStatus === 'all' || card.getAttribute('data-table-status') === nextStatus;
                card.classList.toggle('d-none', !match);
                if (match) visibleCount++;
            });

            zoneSections.forEach((zone) => {
                const hasVisible = zone.querySelectorAll('[data-table-card]:not(.d-none)').length > 0;
                zone.classList.toggle('d-none', !hasVisible);
            });

            if (indicator) {
                indicator.innerHTML = `Menampilkan: <strong>${statusLabels[nextStatus] || nextStatus} (${visibleCount} meja)</strong>`;
            }
        });
    });
});
</script>
@endpush
