@props(['title', 'status' => 'fail', 'metric', 'action'])

@php
    $isPass = $status === 'pass';
    $borderColor = $isPass ? 'var(--status-success)' : 'var(--status-danger)';
@endphp

<div class="card-noulicieus p-3 mb-2" style="border-left: 4px solid {{ $borderColor }};">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
        <strong class="small">{{ $title }}</strong>
        <span class="badge rounded-pill {{ $isPass ? 'badge-pass' : 'badge-fail' }}">
            {{ $isPass ? 'PASS' : 'ALERT' }} · {{ $metric }}
        </span>
    </div>
    <p class="small text-muted mb-0">{{ $action }}</p>
</div>