@props(['compact' => false, 'panel' => false])

@if($panel)
<form method="GET" action="{{ url()->current() }}" {{ $attributes->merge(['class' => 'card-noulicieus p-3 h-100 d-flex flex-column justify-content-between']) }}>
    <div class="row g-3">
        <div class="col-6">
            <label class="form-label small fw-semibold mb-1">Mulai</label>
            <input type="date" name="start_date" class="form-control form-control-sm"
                   value="{{ request('start_date', '2026-10-01') }}" min="2026-10-01" max="2026-10-31">
        </div>
        <div class="col-6">
            <label class="form-label small fw-semibold mb-1">Sampai</label>
            <input type="date" name="end_date" class="form-control form-control-sm"
                   value="{{ request('end_date', '2026-10-31') }}" min="2026-10-01" max="2026-10-31">
        </div>
        <div class="col-12 col-sm-6">
            <label class="form-label small fw-semibold mb-1">Cabang</label>
            <select name="branch_id" class="form-select form-select-sm">
                <option value="">Semua Cabang</option>
                <option value="BR-PDG" @selected(request('branch_id') === 'BR-PDG')>Noulicieus Padang</option>
                <option value="BR-BKT" @selected(request('branch_id') === 'BR-BKT')>Noulicieus Bukittinggi</option>
            </select>
        </div>
        <div class="col-12 col-sm-6">
            <label class="form-label small fw-semibold mb-1">Kategori Menu</label>
            <select name="category" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach(['Main Course', 'Appetizer', 'Dessert', 'Trendy Beverages'] as $cat)
                    <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="d-flex justify-content-sm-end gap-2 pt-3 mt-auto">
        <button type="submit" class="btn btn-brand btn-sm flex-grow-1 flex-sm-grow-0 px-4">Terapkan</button>
        <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm px-3">Reset</a>
    </div>
</form>
@else
<form method="GET" action="{{ url()->current() }}" {{ $attributes->merge(['class' => 'card-noulicieus p-3']) }}>
    <div class="row g-2 align-items-end">
        <div class="{{ $compact ? 'col-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-2' }}">
            <label class="form-label small fw-semibold mb-1">Mulai</label>
            <input type="date" name="start_date" class="form-control form-control-sm"
                   value="{{ request('start_date', '2026-10-01') }}" min="2026-10-01" max="2026-10-31">
        </div>
        <div class="{{ $compact ? 'col-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-2' }}">
            <label class="form-label small fw-semibold mb-1">Sampai</label>
            <input type="date" name="end_date" class="form-control form-control-sm"
                   value="{{ request('end_date', '2026-10-31') }}" min="2026-10-01" max="2026-10-31">
        </div>
        <div class="{{ $compact ? 'col-12 col-sm-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-3' }}">
            <label class="form-label small fw-semibold mb-1">Cabang</label>
            <select name="branch_id" class="form-select form-select-sm">
                <option value="">Semua Cabang</option>
                <option value="BR-PDG" @selected(request('branch_id') === 'BR-PDG')>Noulicieus Padang</option>
                <option value="BR-BKT" @selected(request('branch_id') === 'BR-BKT')>Noulicieus Bukittinggi</option>
            </select>
        </div>
        <div class="{{ $compact ? 'col-12 col-sm-6 col-md-3 col-lg-6 col-xl-3' : 'col-6 col-md-3 col-lg-3' }}">
            <label class="form-label small fw-semibold mb-1">Kategori Menu</label>
            <select name="category" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach(['Main Course', 'Appetizer', 'Dessert', 'Trendy Beverages'] as $cat)
                    <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>
        <div class="{{ $compact ? 'col-12 d-flex justify-content-sm-end gap-2 mt-2' : 'col-12 col-lg-2 d-flex gap-2' }}">
            <button type="submit" class="btn btn-brand btn-sm {{ $compact ? 'flex-grow-1 flex-sm-grow-0 px-3' : 'flex-grow-1' }}">Terapkan</button>
            <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm {{ $compact ? 'px-3' : '' }}">Reset</a>
        </div>
    </div>
</form>
@endif
