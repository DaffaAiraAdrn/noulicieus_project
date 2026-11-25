@extends('layouts.app')

@section('title', 'Tables')
@section('page_title', 'Status & Denah Meja')
@section('page_subtitle', 'Pemantauan ketersediaan 20 meja operasional per cabang dan zona')

@section('content')
@php
    $occRate = $summary['total'] > 0 ? ($summary['occupied'] / $summary['total']) * 100 : 0;
@endphp

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-kpi-card title="Total Meja" value="{{ $summary['total'] }}" subtitle="Kapasitas aktif" />
    </div>
    <div class="col-6 col-lg-3">
        <x-kpi-card title="Occupied" value="{{ $summary['occupied'] }}"
            subtitle="Okupansi {{ number_format($occRate, 1) }}%" badge="TERISI" tone="warn" />
    </div>
    <div class="col-6 col-lg-3">
        <x-kpi-card title="Available" value="{{ $summary['available'] }}"
            subtitle="Siap menerima tamu" badge="KOSONG" tone="pass" />
    </div>
    <div class="col-6 col-lg-3">
        <x-kpi-card title="Reserved" value="{{ $summary['reserved'] }}"
            subtitle="Sudah dipesan" badge="BOOKED" tone="fail" />
    </div>
</div>

@forelse($byBranch as $branchName => $branchTables)
    <div class="card-noulicieus p-3 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold mb-0">{{ $branchName }}</h2>
            <span class="small text-muted">{{ $branchTables->count() }} meja</span>
        </div>
        <div class="row g-3">
            @foreach($branchTables as $table)
                @php
                    [$tone, $border] = match ($table->status) {
                        'Available' => ['pass', 'var(--status-success)'],
                        'Occupied'  => ['warn', 'var(--status-warning)'],
                        default     => ['fail', 'var(--brand-primary)'],
                    };
                @endphp
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="card-noulicieus p-3 h-100" style="border-top: 4px solid {{ $border }};">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                            <span class="fw-bold">{{ $table->table_id }}</span>
                            <span class="badge rounded-pill badge-{{ $tone }}">{{ $table->status }}</span>
                        </div>
                        <div class="small text-muted">{{ $table->zone }}</div>
                        <div class="small fw-semibold mt-1"><i class="bi bi-people me-1"></i>{{ $table->capacity }} Kursi</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@empty
    <div class="card-noulicieus p-4 text-center text-muted">Tidak ada data meja untuk cabang ini.</div>
@endforelse
@endsection