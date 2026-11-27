@extends('layouts.app')

@section('title', 'Tables')
@section('page_title', 'Status & Denah Zona Meja')
@section('page_subtitle')
Snapshot status kapasitas {{ $summary['total'] }} meja ({{ $summary['total_seats'] }} kursi) per cabang · Metrik transaksi di tiap meja mengikuti filter periode &amp; kategori aktif
@endsection

@section('content')
@php
    $occRate = $summary['total'] > 0 ? ($summary['occupied'] / $summary['total']) * 100 : 0;
    $seatOccRate = $summary['total_seats'] > 0 ? ($summary['occupied_seats'] / $summary['total_seats']) * 100 : 0;

    $statusMap = [
        'Available' => [
            'badge_class' => 'badge-pass',
            'border'      => 'var(--status-success)',
            'dot_color'   => 'var(--status-success)',
            'label'       => 'Tersedia',
        ],
        'Occupied'  => [
            'badge_class' => 'badge-warn',
            'border'      => '#C27803',
            'dot_color'   => '#C27803',
            'label'       => 'Terisi',
        ],
        'Reserved'  => [
            'badge_class' => 'badge-reserved',
            'border'      => 'var(--status-reserved)',
            'dot_color'   => 'var(--status-reserved)',
            'label'       => 'Dipesan',
        ],
    ];

    $zoneOrder = ['Main Dining', 'Indoor VIP', 'Window Lounge', 'Garden Terrace'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <span class="small text-muted">
        <i class="bi bi-hand-index-thumb me-1" aria-hidden="true"></i>Klik kartu ringkasan di bawah untuk menyaring meja berdasarkan status:
    </span>
    <span class="small text-muted" id="table-filter-indicator">Menampilkan: <strong>Semua Status ({{ $summary['total'] }} meja)</strong></span>
</div>

<div class="row g-3 mb-4" role="group" aria-label="Filter status meja">
    <div class="col-6 col-lg-3">
        <button type="button" class="card-noulicieus kpi-filter-card active p-3 h-100 w-100 text-start d-flex flex-column justify-content-between"
                data-status-filter="all" aria-pressed="true">
            <div class="kpi-label d-flex align-items-center gap-2">
                <span class="status-legend-dot" style="background-color: var(--brand-primary);"></span>
                <span>Total Kapasitas Meja</span>
            </div>
            <div class="kpi-value my-2">{{ $summary['total'] }} <span class="fs-6 fw-semibold text-muted">meja</span></div>
            <div class="kpi-subtitle text-muted">Total {{ $summary['total_seats'] }} kursi dine-in</div>
        </button>
    </div>

    <div class="col-6 col-lg-3">
        <button type="button" class="card-noulicieus kpi-filter-card p-3 h-100 w-100 text-start d-flex flex-column justify-content-between"
                data-status-filter="Occupied" aria-pressed="false">
            <div class="kpi-label d-flex align-items-center gap-2">
                <span class="status-legend-dot" style="background-color: #C27803;"></span>
                <span>Meja Terisi</span>
            </div>
            <div class="kpi-value my-2">{{ $summary['occupied'] }} <span class="fs-6 fw-semibold text-muted">({{ number_format($occRate, 1, ',', '.') }}%)</span></div>
            <div class="kpi-subtitle text-muted">Kapasitas {{ $summary['occupied_seats'] }} dari {{ $summary['total_seats'] }} kursi ({{ number_format($seatOccRate, 1, ',', '.') }}%)</div>
        </button>
    </div>

    <div class="col-6 col-lg-3">
        <button type="button" class="card-noulicieus kpi-filter-card p-3 h-100 w-100 text-start d-flex flex-column justify-content-between"
                data-status-filter="Available" aria-pressed="false">
            <div class="kpi-label d-flex align-items-center gap-2">
                <span class="status-legend-dot" style="background-color: var(--status-success);"></span>
                <span>Meja Tersedia</span>
            </div>
            <div class="kpi-value my-2">{{ $summary['available'] }} <span class="fs-6 fw-semibold text-muted">meja</span></div>
            <div class="kpi-subtitle text-muted">Siap menampung {{ $summary['available_seats'] }} kursi tamu</div>
        </button>
    </div>

    <div class="col-6 col-lg-3">
        <button type="button" class="card-noulicieus kpi-filter-card p-3 h-100 w-100 text-start d-flex flex-column justify-content-between"
                data-status-filter="Reserved" aria-pressed="false">
            <div class="kpi-label d-flex align-items-center gap-2">
                <span class="status-legend-dot" style="background-color: var(--status-reserved);"></span>
                <span>Meja Dipesan</span>
            </div>
            <div class="kpi-value my-2">{{ $summary['reserved'] }} <span class="fs-6 fw-semibold text-muted">meja</span></div>
            <div class="kpi-subtitle text-muted">Alokasi reservasi {{ $summary['reserved_seats'] }} kursi</div>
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
    <div class="card-noulicieus p-3 mb-4" data-branch-section>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
            <div>
                <h2 class="h6 fw-bold mb-0">{{ $branchName }}</h2>
                <small class="text-muted">{{ $branchTables->count() }} meja ({{ $branchSeats }} kursi) · {{ $branchOccupied }} terisi · {{ $branchAvailable }} tersedia</small>
            </div>
            <span class="badge rounded-pill badge-live">
                <span class="live-dot me-1" aria-hidden="true"></span>Snapshot Status Meja
            </span>
        </div>

        <div class="row g-3">
            @foreach($groupedByZone as $zoneName => $zoneTables)
                @php
                    $zoneAvail = $zoneTables->where('status', 'Available')->count();
                    $zoneSeats = (int) $zoneTables->sum('capacity');
                @endphp
                <div class="col-12 col-xl-6" data-zone-section>
                    <div class="zone-group-box p-3 h-100">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2 pb-1 border-bottom">
                            <strong class="small text-uppercase" style="letter-spacing: 0.03em;">
                                <i class="bi bi-bounding-box-circles me-1 text-brand-primary" aria-hidden="true"></i>{{ $zoneName }}
                            </strong>
                            <span class="small text-muted">{{ $zoneAvail }}/{{ $zoneTables->count() }} tersedia · {{ $zoneSeats }} kursi</span>
                        </div>

                        <div class="row g-2">
                            @foreach($zoneTables as $table)
                                @php
                                    $meta = $statusMap[$table->status] ?? $statusMap['Reserved'];
                                    $parts = explode('-', $table->table_id);
                                    $humanLabel = 'Meja ' . end($parts);
                                    $stats = $tableStats[$table->table_id] ?? ['orders_count' => 0, 'revenue' => 0, 'avg_prep' => null];
                                    $hasSlowPrep = $stats['avg_prep'] !== null && $stats['avg_prep'] > 15;
                                @endphp
                                <div class="col-12 col-sm-6" data-table-card data-table-status="{{ $table->status }}">
                                    <div class="card-noulicieus p-2 px-3 h-100 d-flex flex-column justify-content-between"
                                         style="border-top: 4px solid {{ $meta['border'] }};">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-start gap-1 mb-1">
                                                <div>
                                                    <div class="fw-bold">{{ $humanLabel }}</div>
                                                    <div class="text-muted" style="font-size: 0.75rem;">Kode: {{ $table->table_id }}</div>
                                                </div>
                                                <span class="badge rounded-pill {{ $meta['badge_class'] }}">{{ $meta['label'] }}</span>
                                            </div>

                                            <div class="small fw-semibold mb-2">
                                                <i class="bi bi-people-fill me-1 text-brand-primary" aria-hidden="true"></i>Kapasitas {{ $table->capacity }} kursi
                                            </div>
                                        </div>

                                        <div class="pt-2 border-top small" style="font-size: 0.8rem;">
                                            @if($stats['orders_count'] > 0)
                                                <div class="d-flex justify-content-between text-muted">
                                                    <span>Riwayat periode:</span>
                                                    <strong class="text-dark">{{ $stats['orders_count'] }} pesanan · Rp {{ number_format($stats['revenue'] / 1000000, 2, ',', '.') }} Jt</strong>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <span class="text-muted">Rata-rata saji:</span>
                                                    <span class="{{ $hasSlowPrep ? 'text-danger fw-bold' : 'text-muted fw-semibold' }}">
                                                        @if($hasSlowPrep) ⚠ @endif{{ number_format($stats['avg_prep'], 1, ',', '.') }} mnt
                                                    </span>
                                                </div>
                                            @else
                                                <div class="text-muted">0 pesanan dine-in pada filter ini</div>
                                            @endif
                                        </div>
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
