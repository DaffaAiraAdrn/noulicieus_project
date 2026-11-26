@props(['title', 'value', 'subtitle' => null, 'badge' => null, 'tone' => 'pass'])

@php
    $isAlert = $tone === 'fail' && $badge;
    $badgeIcon = match ($tone) {
        'fail' => 'exclamation-triangle-fill',
        'pass' => 'check-circle-fill',
        default => 'circle-fill',
    };
@endphp

<div class="card-noulicieus {{ $isAlert ? 'card-kpi-alert' : '' }} p-3 h-100 d-flex flex-column justify-content-between">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <span class="kpi-label text-uppercase fw-bold">{{ $title }}</span>
        @if($badge)
            <span class="badge rounded-pill badge-{{ $tone }}">
                <i class="bi bi-{{ $badgeIcon }} me-1" aria-hidden="true"></i>{{ $badge }}
            </span>
        @endif
    </div>
    <div class="kpi-value my-2">{{ $value }}</div>
    @if($subtitle)
        <div class="kpi-subtitle text-muted">{{ $subtitle }}</div>
    @endif
</div>
