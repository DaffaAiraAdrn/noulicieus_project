@props(['title', 'value', 'subtitle' => null, 'badge' => null, 'tone' => 'pass'])

<div class="card-noulicieus p-3 h-100 d-flex flex-column justify-content-between">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <span class="small text-uppercase fw-bold" style="color: var(--brand-dark);">{{ $title }}</span>
        @if($badge)
            <span class="badge rounded-pill badge-{{ $tone }}">{{ $badge }}</span>
        @endif
    </div>
    <div class="kpi-value my-2">{{ $value }}</div>
    @if($subtitle)
        <div class="small text-muted">{{ $subtitle }}</div>
    @endif
</div>