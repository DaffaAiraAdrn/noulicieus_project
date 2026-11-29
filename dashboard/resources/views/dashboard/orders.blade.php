@extends('layouts.app')

@section('title', 'Orders')
@section('page_title', 'Log Pesanan & Layanan')
@section('main_class', 'page-orders')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-kpi-card title="Total Pesanan" value="{{ number_format($totalOrders, 0, ',', '.') }}" subtitle="Sesuai filter aktif" />
    </div>
    <div class="col-6 col-lg-3">
        <x-kpi-card title="Layanan Dine-in" value="{{ number_format($dineInCount, 0, ',', '.') }}"
            subtitle="{{ $totalOrders > 0 ? number_format(($dineInCount / $totalOrders) * 100, 1, ',', '.') : '0,0' }}% dari total pesanan" />
    </div>
    <div class="col-6 col-lg-3">
        <x-kpi-card title="Layanan Takeaway" value="{{ number_format($takeawayCnt, 0, ',', '.') }}"
            subtitle="{{ $totalOrders > 0 ? number_format(($takeawayCnt / $totalOrders) * 100, 1, ',', '.') : '0,0' }}% dari total pesanan" />
    </div>
    <div class="col-6 col-lg-3">
        <x-kpi-card title="Terlambat (> 15 Menit)" value="{{ number_format($delayedCount, 0, ',', '.') }}"
            subtitle="{{ $totalOrders > 0 ? number_format(($delayedCount / $totalOrders) * 100, 1, ',', '.') : '0,0' }}% melewati SLA standar"
            :badge="$delayedCount > 0 ? 'Perlu Tindakan' : 'Aman'" :tone="$delayedCount > 0 ? 'fail' : 'pass'" />
    </div>
</div>

<div class="row g-3 section-divider">
    <div class="col-12">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
            <h2 class="orders-section-title fw-bold mb-0">Tabel Transaksi Terbaru</h2>
            <span class="small text-muted">Menampilkan {{ $orders->count() }} dari {{ number_format($totalOrders, 0, ',', '.') }} pesanan</span>
        </div>
        <div class="card-noulicieus p-3">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th>ID</th>
                            <th>Waktu</th>
                            <th>Cabang</th>
                            <th>Menu</th>
                            <th>Layanan</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Pendapatan</th>
                            <th class="text-center">Saji (Mnt)</th>
                            <th class="text-center">Rating</th>
                            <th>Ulasan Pelanggan</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($orders as $order)
                            <tr>
                                <td class="fw-semibold">{{ $order->order_id }}</td>
                                <td>{{ \Carbon\Carbon::parse($order->order_datetime)->format('d-m-Y H:i') }}</td>
                                <td>{{ $order->branch->city ?? $order->branch_id }}</td>
                                <td>{{ $order->menu->menu_name ?? $order->menu_id }}</td>
                                <td>{{ $order->service_type }}</td>
                                <td class="text-end">{{ $order->quantity }}</td>
                                <td class="text-end">Rp {{ number_format($order->revenue, 0, ',', '.') }}</td>
                                <td class="text-center">
                                    <span class="badge rounded-pill {{ $order->prep_minutes > 15 ? 'badge-fail' : 'badge-pass' }}">
                                        {{ number_format($order->prep_minutes, 1, ',', '.') }}
                                    </span>
                                </td>
                                <td class="text-center">{{ $order->rating ? number_format($order->rating, 1, ',', '.') . ' ★' : '—' }}</td>
                                <td>
                                    @if($order->review_text)
                                        <span class="{{ (int) $order->rating <= 3 ? 'text-status-danger fw-semibold' : 'text-muted' }}">
                                            {{ $order->review_text }}
                                        </span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada transaksi pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
