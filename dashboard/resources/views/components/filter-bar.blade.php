@props(['compact' => false, 'panel' => false])

@if($panel)
<form method="GET" action="{{ url()->current() }}" aria-label="Panel Filter data operasional" {{ $attributes->merge(['class' => 'card-noulicieus card-filter-panel p-3 h-100 d-flex flex-column justify-content-between']) }}>
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 filter-panel-header">
            <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-sliders text-brand-primary" aria-hidden="true"></i>
                <span>Panel Filter</span>
            </h2>
            <span class="badge rounded-pill badge-filter-tag">Tanggal · Cabang · Kategori</span>
        </div>
        <div class="row g-3">
            <div class="col-6">
                <label for="filter-start-date" class="form-label small fw-semibold mb-1">Mulai</label>
                <input id="filter-start-date" type="date" name="start_date" class="form-control form-control-sm"
                       value="{{ request('start_date', '2026-10-01') }}" min="2026-10-01" max="2026-10-31">
            </div>
            <div class="col-6">
                <label for="filter-end-date" class="form-label small fw-semibold mb-1">Sampai</label>
                <input id="filter-end-date" type="date" name="end_date" class="form-control form-control-sm"
                       value="{{ request('end_date', '2026-10-31') }}" min="2026-10-01" max="2026-10-31">
            </div>
            <div class="col-12 col-sm-6">
                <label for="filter-branch" class="form-label small fw-semibold mb-1">Cabang</label>
                <select id="filter-branch" name="branch_id" class="form-select form-select-sm">
                    <option value="">Semua Cabang</option>
                    <option value="BR-PDG" @selected(request('branch_id') === 'BR-PDG')>Noulicieus Padang</option>
                    <option value="BR-BKT" @selected(request('branch_id') === 'BR-BKT')>Noulicieus Bukittinggi</option>
                </select>
            </div>
            <div class="col-12 col-sm-6">
                <label for="filter-category" class="form-label small fw-semibold mb-1">Kategori Menu</label>
                <select id="filter-category" name="category" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    @foreach(['Main Course', 'Appetizer', 'Dessert', 'Trendy Beverages'] as $cat)
                        <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-sm-end gap-2 pt-3 mt-auto">
        <button type="submit" class="btn btn-brand btn-sm flex-grow-1 flex-sm-grow-0 px-4">
            <i class="bi bi-funnel-fill me-1" aria-hidden="true"></i>Terapkan
        </button>
        <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm px-3">Reset</a>
    </div>
</form>
@else
<form method="GET" action="{{ url()->current() }}" aria-label="Panel Filter data operasional" {{ $attributes->merge(['class' => 'card-noulicieus card-filter-panel p-3']) }}>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 filter-panel-header">
        <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
            <i class="bi bi-sliders text-brand-primary" aria-hidden="true"></i>
            <span>Panel Filter</span>
        </h2>
        <span class="badge rounded-pill badge-filter-tag">Tanggal · Cabang · Kategori</span>
    </div>
    <div class="row g-2 align-items-end">
        <div class="{{ $compact ? 'col-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-2' }}">
            <label for="filter-start-date" class="form-label small fw-semibold mb-1">Mulai</label>
            <input id="filter-start-date" type="date" name="start_date" class="form-control form-control-sm"
                   value="{{ request('start_date', '2026-10-01') }}" min="2026-10-01" max="2026-10-31">
        </div>
        <div class="{{ $compact ? 'col-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-2' }}">
            <label for="filter-end-date" class="form-label small fw-semibold mb-1">Sampai</label>
            <input id="filter-end-date" type="date" name="end_date" class="form-control form-control-sm"
                   value="{{ request('end_date', '2026-10-31') }}" min="2026-10-01" max="2026-10-31">
        </div>
        <div class="{{ $compact ? 'col-12 col-sm-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-3' }}">
            <label for="filter-branch" class="form-label small fw-semibold mb-1">Cabang</label>
            <select id="filter-branch" name="branch_id" class="form-select form-select-sm">
                <option value="">Semua Cabang</option>
                <option value="BR-PDG" @selected(request('branch_id') === 'BR-PDG')>Noulicieus Padang</option>
                <option value="BR-BKT" @selected(request('branch_id') === 'BR-BKT')>Noulicieus Bukittinggi</option>
            </select>
        </div>
        <div class="{{ $compact ? 'col-12 col-sm-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-3' }}">
            <label for="filter-category" class="form-label small fw-semibold mb-1">Kategori Menu</label>
            <select id="filter-category" name="category" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach(['Main Course', 'Appetizer', 'Dessert', 'Trendy Beverages'] as $cat)
                    <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>
        <div class="{{ $compact ? 'col-12 d-flex justify-content-sm-end gap-2 mt-2' : 'col-12 col-lg-2 d-flex gap-2' }}">
            <button type="submit" class="btn btn-brand btn-sm {{ $compact ? 'flex-grow-1 flex-sm-grow-0 px-4' : 'flex-grow-1' }}">
                <i class="bi bi-funnel-fill me-1" aria-hidden="true"></i>Terapkan
            </button>
            <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm {{ $compact ? 'px-3' : '' }}">Reset</a>
        </div>
    </div>
</form>
@endif
