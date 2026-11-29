@props(['title', 'status' => 'fail', 'metric', 'action', 'linkRoute' => null, 'linkHash' => '', 'linkLabel' => null])

@php
    $isPass = $status === 'pass';
    $iconName = $isPass ? 'check-circle-fill' : 'exclamation-triangle-fill';
    $statusLabel = $isPass ? 'Aman' : 'Perlu Tindakan';
    $query = request()->only(['start_date', 'end_date', 'branch_id', 'category']);
@endphp

<div class="card-noulicieus {{ $isPass ? 'card-insight-pass py-2 px-3' : 'card-insight-alert p-3' }} mb-3" role="status">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
        <strong class="insight-title">{{ $title }}</strong>
        <span class="badge rounded-pill {{ $isPass ? 'badge-pass' : 'badge-fail' }}">
            <i class="bi bi-{{ $iconName }} me-1" aria-hidden="true"></i>{{ $statusLabel }} · {{ $metric }}
        </span>
    </div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <p class="small text-muted mb-0">{{ $action }}</p>
        @if(!$isPass && $linkRoute && $linkLabel)
            <a href="{{ route($linkRoute, $query) . $linkHash }}" class="insight-action-link">
                {{ $linkLabel }}
            </a>
        @endif
    </div>
</div>
