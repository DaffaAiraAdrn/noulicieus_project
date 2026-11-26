@extends('layouts.app')

@section('title', 'Orders')
@section('page_title', 'Log Pesanan & Layanan')
@section('page_subtitle', 'Rincian transaksi Dine-in dan Takeaway beserta waktu penyajian dan rating')
@section('main_class', 'page-orders')
@section('hide_top_filter', true)

@section('content')
<div class="row g-3 mb-4 align-items-stretch">
    <div class="col-12 col-lg-6 d-flex">
        <div class="row g-3 flex-grow-1">
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Total Pesanan" value="{{ number_format($totalOrders, 0, ',', '.') }}" subtitle="Sesuai filter aktif" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Dine-in" value="{{ number_format($dineInCount, 0, ',', '.') }}"
                    subtitle="{{ $totalOrders > 0 ? number_format(($dineInCount / $totalOrders) * 100, 1) : 0 }}% dari total" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Takeaway" value="{{ number_format($takeawayCnt, 0, ',', '.') }}"
                    subtitle="{{ $totalOrders > 0 ? number_format(($takeawayCnt / $totalOrders) * 100, 1) : 0 }}% dari total" />
            </div>
            <div class="col-12 col-sm-6">
                <x-kpi-card title="Terlambat (> 15 menit)" value="{{ number_format($delayedCount, 0, ',', '.') }}"
                    subtitle="{{ $totalOrders > 0 ? number_format(($delayedCount / $totalOrders) * 100, 1) : 0 }}% melampaui SLA"
                    :badge="$delayedCount > 0 ? 'ALERT' : 'PASS'" :tone="$delayedCount > 0 ? 'fail' : 'pass'" />
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <x-filter-bar :panel="true" />
    </div>
</div>

<div class="row g-3">
    <div class="col-12">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
            <h2 class="orders-section-title fw-bold mb-0">Tabel Transaksi</h2>
            <span class="small text-muted">Menampilkan {{ $orders->count() }} dari {{ $totalOrders }} pesanan</span>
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
                            <th class="text-center">Saji (mnt)</th>
                            <th class="text-center">Rating</th>
                            <th>Ulasan Pelanggan</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($orders as $order)
                            <tr>
                                <td class="fw-semibold">{{ $order->order_id }}</td>
                                <td>{{ $order->order_datetime }}</td>
                                <td>{{ $order->branch->city ?? $order->branch_id }}</td>
                                <td>{{ $order->menu->menu_name ?? $order->menu_id }}</td>
                                <td>{{ $order->service_type }}</td>
                                <td class="text-end">{{ $order->quantity }}</td>
                                <td class="text-end">Rp {{ number_format($order->revenue, 0, ',', '.') }}</td>
                                <td class="text-center">
                                    <span class="badge rounded-pill {{ $order->prep_minutes > 15 ? 'badge-fail' : 'badge-pass' }}">
                                        {{ number_format($order->prep_minutes, 1) }}
                                    </span>
                                </td>
                                <td class="text-center">{{ $order->rating ? number_format($order->rating, 1) . ' ★' : '—' }}</td>
                                <td>
                                    @if($order->review_text)
                                        <span class="{{ (int) $order->rating <= 3 ? 'text-danger fw-semibold' : 'text-muted' }}">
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