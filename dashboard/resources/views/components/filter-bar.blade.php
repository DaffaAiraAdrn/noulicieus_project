@props(['compact' => false, 'panel' => false])

@php
    $startDate = request('start_date', '2026-10-01');
    $endDate = request('end_date', '2026-10-31');
    $selectedBranch = request('branch_id', '');
    $selectedCategory = request('category', '');

    $validBranches = [
        'BR-PDG' => 'Noulicieus Padang',
        'BR-BKT' => 'Noulicieus Bukittinggi',
    ];
    $validCategories = ['Main Course', 'Appetizer', 'Dessert', 'Trendy Beverages'];

    $hasDateOrderError = $startDate > $endDate;
    $hasInvalidBranch = $selectedBranch !== '' && !array_key_exists($selectedBranch, $validBranches);
    $hasInvalidCategory = $selectedCategory !== '' && !in_array($selectedCategory, $validCategories, true);
    $filterErrorMessage = null;

    if ($hasDateOrderError) {
        $filterErrorMessage = "Rentang tanggal tidak valid: Tanggal Mulai ({$startDate}) tidak boleh melebihi Tanggal Sampai ({$endDate}).";
    } elseif ($hasInvalidBranch || $hasInvalidCategory) {
        $filterErrorMessage = 'Parameter cabang atau kategori menu yang dipilih tidak dikenali oleh sistem.';
    }

    $isFilterApplied = request()->hasAny(['start_date', 'end_date', 'branch_id', 'category']) && $filterErrorMessage === null;
    $activeBranchLabel = $validBranches[$selectedBranch] ?? 'Semua Cabang';
    $activeCategoryLabel = $selectedCategory !== '' ? $selectedCategory : 'Semua Kategori';
@endphp

@if($panel)
<form method="GET" action="{{ url()->current() }}" data-filter-form aria-label="Panel Filter data operasional" {{ $attributes->merge(['class' => 'card-noulicieus card-filter-panel p-3 h-100 d-flex flex-column justify-content-between']) }}>
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 filter-panel-header">
            <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-sliders text-brand-primary" aria-hidden="true"></i>
                <span>Panel Filter</span>
            </h2>
            <span class="badge rounded-pill badge-filter-tag">Tanggal · Cabang · Kategori</span>
        </div>

        @if($filterErrorMessage)
            <div class="filter-feedback filter-feedback-error mb-3" role="alert">
                <i class="bi bi-exclamation-octagon-fill me-2" aria-hidden="true"></i>
                <span>{{ $filterErrorMessage }}</span>
            </div>
        @elseif($isFilterApplied)
            <div class="filter-feedback filter-feedback-success mb-3" role="status" aria-live="polite">
                <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>
                <span>Filter diterapkan: <strong>{{ $startDate }}</strong> s.d. <strong>{{ $endDate }}</strong> · <strong>{{ $activeBranchLabel }}</strong> · <strong>{{ $activeCategoryLabel }}</strong></span>
            </div>
        @endif

        <div class="row g-3">
            <div class="col-6">
                <label for="filter-start-date" class="form-label small fw-semibold mb-1">Mulai</label>
                <input id="filter-start-date" type="date" name="start_date"
                       class="form-control form-control-sm {{ $hasDateOrderError ? 'is-invalid' : '' }}"
                       @if($hasDateOrderError) aria-invalid="true" @endif
                       value="{{ $startDate }}" min="2026-10-01" max="2026-10-31">
            </div>
            <div class="col-6">
                <label for="filter-end-date" class="form-label small fw-semibold mb-1">Sampai</label>
                <input id="filter-end-date" type="date" name="end_date"
                       class="form-control form-control-sm {{ $hasDateOrderError ? 'is-invalid' : '' }}"
                       @if($hasDateOrderError) aria-invalid="true" @endif
                       value="{{ $endDate }}" min="2026-10-01" max="2026-10-31">
            </div>
            <div class="col-12 col-sm-6">
                <label for="filter-branch" class="form-label small fw-semibold mb-1">Cabang</label>
                <select id="filter-branch" name="branch_id" class="form-select form-select-sm">
                    <option value="">Semua Cabang</option>
                    @foreach($validBranches as $branchCode => $branchLabel)
                        <option value="{{ $branchCode }}" @selected($selectedBranch === $branchCode)>{{ $branchLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6">
                <label for="filter-category" class="form-label small fw-semibold mb-1">Kategori Menu</label>
                <select id="filter-category" name="category" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    @foreach($validCategories as $cat)
                        <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-sm-end gap-2 pt-3 mt-auto">
        <button type="submit" data-filter-submit class="btn btn-brand btn-sm flex-grow-1 flex-sm-grow-0 px-4">
            <i class="bi bi-funnel-fill me-1" aria-hidden="true"></i>Terapkan
        </button>
        <a href="{{ url()->current() }}" data-filter-reset class="btn btn-outline-secondary btn-sm px-3">Reset</a>
    </div>
</form>
@else
<form method="GET" action="{{ url()->current() }}" data-filter-form aria-label="Panel Filter data operasional" {{ $attributes->merge(['class' => 'card-noulicieus card-filter-panel p-3']) }}>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 filter-panel-header">
        <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
            <i class="bi bi-sliders text-brand-primary" aria-hidden="true"></i>
            <span>Panel Filter</span>
        </h2>
        <span class="badge rounded-pill badge-filter-tag">Tanggal · Cabang · Kategori</span>
    </div>

    @if($filterErrorMessage)
        <div class="filter-feedback filter-feedback-error mb-2" role="alert">
            <i class="bi bi-exclamation-octagon-fill me-2" aria-hidden="true"></i>
            <span>{{ $filterErrorMessage }}</span>
        </div>
    @elseif($isFilterApplied)
        <div class="filter-feedback filter-feedback-success mb-2" role="status" aria-live="polite">
            <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>
            <span>Filter diterapkan: <strong>{{ $startDate }}</strong> s.d. <strong>{{ $endDate }}</strong> · <strong>{{ $activeBranchLabel }}</strong> · <strong>{{ $activeCategoryLabel }}</strong></span>
        </div>
    @endif

    <div class="row g-2 align-items-end">
        <div class="{{ $compact ? 'col-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-2' }}">
            <label for="filter-start-date" class="form-label small fw-semibold mb-1">Mulai</label>
            <input id="filter-start-date" type="date" name="start_date"
                   class="form-control form-control-sm {{ $hasDateOrderError ? 'is-invalid' : '' }}"
                   @if($hasDateOrderError) aria-invalid="true" @endif
                   value="{{ $startDate }}" min="2026-10-01" max="2026-10-31">
        </div>
        <div class="{{ $compact ? 'col-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-2' }}">
            <label for="filter-end-date" class="form-label small fw-semibold mb-1">Sampai</label>
            <input id="filter-end-date" type="date" name="end_date"
                   class="form-control form-control-sm {{ $hasDateOrderError ? 'is-invalid' : '' }}"
                   @if($hasDateOrderError) aria-invalid="true" @endif
                   value="{{ $endDate }}" min="2026-10-01" max="2026-10-31">
        </div>
        <div class="{{ $compact ? 'col-12 col-sm-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-3' }}">
            <label for="filter-branch" class="form-label small fw-semibold mb-1">Cabang</label>
            <select id="filter-branch" name="branch_id" class="form-select form-select-sm">
                <option value="">Semua Cabang</option>
                @foreach($validBranches as $branchCode => $branchLabel)
                    <option value="{{ $branchCode }}" @selected($selectedBranch === $branchCode)>{{ $branchLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="{{ $compact ? 'col-12 col-sm-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-3' }}">
            <label for="filter-category" class="form-label small fw-semibold mb-1">Kategori Menu</label>
            <select id="filter-category" name="category" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach($validCategories as $cat)
                    <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>
        <div class="{{ $compact ? 'col-12 d-flex justify-content-sm-end gap-2 mt-2' : 'col-12 col-lg-2 d-flex gap-2' }}">
            <button type="submit" data-filter-submit class="btn btn-brand btn-sm {{ $compact ? 'flex-grow-1 flex-sm-grow-0 px-4' : 'flex-grow-1' }}">
                <i class="bi bi-funnel-fill me-1" aria-hidden="true"></i>Terapkan
            </button>
            <a href="{{ url()->current() }}" data-filter-reset class="btn btn-outline-secondary btn-sm {{ $compact ? 'px-3' : '' }}">Reset</a>
        </div>
    </div>
</form>
@endif
