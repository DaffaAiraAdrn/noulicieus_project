@props(['title', 'value', 'subtitle' => null, 'badge' => null, 'tone' => 'pass'])

@php
    $isAlert = $tone === 'fail' && $badge;
    $badgeClass = match ($tone) {
        'fail' => 'badge-fail',
        'pass' => 'badge-pass',
        'live' => 'badge-live',
        default => 'badge-warn',
    };
    $badgeIcon = match ($tone) {
        'fail' => 'exclamation-triangle-fill',
        'pass' => 'check-circle-fill',
        'live' => null,
        default => 'info-circle-fill',
    };
@endphp

<div class="card-noulicieus {{ $isAlert ? 'card-kpi-alert' : '' }} p-3 h-100 d-flex flex-column justify-content-between">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1">
        <span class="kpi-label">{{ $title }}</span>
        @if($badge)
            <span class="badge rounded-pill {{ $badgeClass }}">
                @if($tone === 'live')
                    <span class="live-dot me-1" aria-hidden="true"></span>
                @elseif($badgeIcon)
                    <i class="bi bi-{{ $badgeIcon }} me-1" aria-hidden="true"></i>
                @endif
                {{ $badge }}
            </span>
        @endif
    </div>
    <div class="kpi-value my-2">{{ $value }}</div>
    @if($subtitle)
        <div class="kpi-subtitle text-muted">{{ $subtitle }}</div>
    @endif
</div>
