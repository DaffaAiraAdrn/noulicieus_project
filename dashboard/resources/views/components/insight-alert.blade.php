@props(['title', 'status' => 'fail', 'metric', 'action'])

@php
    $isPass = $status === 'pass';
    $iconName = $isPass ? 'check-circle-fill' : 'exclamation-triangle-fill';
@endphp

<div class="card-noulicieus {{ $isPass ? 'card-insight-pass' : 'card-insight-alert' }} p-3 mb-2" role="status">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
        <strong class="insight-title">{{ $title }}</strong>
        <span class="badge rounded-pill {{ $isPass ? 'badge-pass' : 'badge-fail' }}">
            <i class="bi bi-{{ $iconName }} me-1" aria-hidden="true"></i>{{ $isPass ? 'PASS' : 'ALERT' }} · {{ $metric }}
        </span>
    </div>
    <p class="small text-muted mb-0">{{ $action }}</p>
</div>
