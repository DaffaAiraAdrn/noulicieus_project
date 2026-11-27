@php
    $normalizeIso = function (string $raw, string $fallback): string {
        $trimmed = trim($raw);
        if (preg_match('/^(\d{2})[-\/](\d{2})[-\/](\d{4})$/', $trimmed, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) ? $trimmed : $fallback;
    };

    $startDate = $normalizeIso((string) request('start_date', '2026-10-01'), '2026-10-01');
    $endDate = $normalizeIso((string) request('end_date', '2026-10-31'), '2026-10-31');
    $selectedBranch = request('branch_id', '');
    $selectedCategory = request('category', '');

    $validBranches = [
        'BR-PDG' => 'Noulicieus Padang',
        'BR-BKT' => 'Noulicieus Bukittinggi',
    ];
    $validCategories = ['Main Course', 'Appetizer', 'Dessert', 'Trendy Beverages'];

    $fmtDmy = function (string $iso): string {
        $p = explode('-', $iso);
        return count($p) === 3 ? "{$p[2]}-{$p[1]}-{$p[0]}" : $iso;
    };

    $monthsId = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
    $fmtId = function (string $iso) use ($monthsId): string {
        $p = explode('-', $iso);
        return count($p) === 3 ? ((int) $p[2]) . ' ' . ($monthsId[(int) $p[1]] ?? $p[1]) . ' ' . $p[0] : $iso;
    };

    $hasDateOrderError = $startDate > $endDate;
    $hasInvalidBranch = $selectedBranch !== '' && !array_key_exists($selectedBranch, $validBranches);
    $hasInvalidCategory = $selectedCategory !== '' && !in_array($selectedCategory, $validCategories, true);
    $filterErrorMessage = null;

    if ($hasDateOrderError) {
        $filterErrorMessage = "Rentang tidak valid: Mulai ({$fmtDmy($startDate)}) melebihi Sampai ({$fmtDmy($endDate)}).";
    } elseif ($hasInvalidBranch || $hasInvalidCategory) {
        $filterErrorMessage = 'Parameter cabang atau kategori tidak dikenali.';
    }

    $isFilterApplied = request()->hasAny(['start_date', 'end_date', 'branch_id', 'category']) && $filterErrorMessage === null;
    $activeBranchLabel = $validBranches[$selectedBranch] ?? 'Semua Cabang';
    $activeCategoryLabel = $selectedCategory !== '' ? $selectedCategory : 'Semua Kategori';

    $presets = [
        ['label' => '1–7 Okt',   'start' => '2026-10-01', 'end' => '2026-10-07'],
        ['label' => '1–14 Okt',  'start' => '2026-10-01', 'end' => '2026-10-14'],
        ['label' => 'Okt Penuh', 'start' => '2026-10-01', 'end' => '2026-10-31'],
    ];
@endphp

<div class="filter-collapsed-bar d-none flex-column align-items-center gap-2 py-2" id="filter-collapsed-chip">
    <button type="button" class="btn btn-sm btn-preset px-2 py-1" data-sidebar-toggle aria-label="Buka Panel Filter" title="Buka Panel Filter">
        <i class="bi bi-chevron-double-right" aria-hidden="true"></i>
    </button>
    <span class="collapsed-vertical-label" title="{{ $fmtDmy($startDate) }} s.d. {{ $fmtDmy($endDate) }} · {{ $activeBranchLabel }} · {{ $activeCategoryLabel }}">
        <i class="bi bi-sliders me-1" aria-hidden="true"></i>Filter: {{ $fmtId($startDate) }}–{{ $fmtId($endDate) }}
    </span>
</div>

<form method="GET" action="{{ url()->current() }}" data-filter-form aria-label="Panel Filter global seluruh halaman" {{ $attributes->merge(['class' => 'card-noulicieus card-filter-panel p-3']) }} id="filter-expanded-form">
    <div class="pb-2 mb-3 filter-panel-header">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
            <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-sliders text-brand-primary" aria-hidden="true"></i>
                <span>Panel Filter</span>
            </h2>
            <button type="button" class="btn btn-sm btn-collapse-sidebar d-none d-xl-inline-flex align-items-center"
                    data-sidebar-toggle aria-label="Ciutkan Panel Filter" title="Ciutkan Panel Filter («)">
                <i class="bi bi-chevron-double-left" aria-hidden="true"></i>
            </button>
        </div>
        <div class="filter-active-summary">
            <div><i class="bi bi-calendar3 me-1" aria-hidden="true"></i>{{ $fmtDmy($startDate) }} s.d. {{ $fmtDmy($endDate) }}</div>
            <div><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $activeBranchLabel }} · {{ $activeCategoryLabel }}</div>
        </div>
    </div>

    <div class="filter-feedback filter-feedback-dirty mb-3 d-none" data-filter-dirty role="status" aria-live="polite">
        <i class="bi bi-pencil-square me-2 flex-shrink-0" aria-hidden="true"></i>
        <span>Ada perubahan belum diterapkan</span>
    </div>

    @if($filterErrorMessage)
        <div class="filter-feedback filter-feedback-error mb-3" data-filter-server-msg role="alert">
            <i class="bi bi-exclamation-octagon-fill me-2 flex-shrink-0" aria-hidden="true"></i>
            <span>{{ $filterErrorMessage }}</span>
        </div>
    @elseif($isFilterApplied)
        <div class="filter-feedback filter-feedback-success mb-3" data-filter-server-msg role="status" aria-live="polite">
            <i class="bi bi-check-circle-fill me-2 flex-shrink-0" aria-hidden="true"></i>
            <span>Filter aktif diterapkan</span>
        </div>
    @endif

    <div class="mb-3">
        <span class="form-label small fw-semibold d-block mb-1">Pintasan Periode</span>
        <div class="preset-segmented-group d-flex gap-1" role="group" aria-label="Pintasan rentang tanggal Oktober 2026">
            @foreach($presets as $preset)
                @php
                    $isPresetActive = $startDate === $preset['start'] && $endDate === $preset['end'];
                    $presetQuery = array_filter([
                        'start_date' => $preset['start'],
                        'end_date'   => $preset['end'],
                        'branch_id'  => $selectedBranch ?: null,
                        'category'   => $selectedCategory ?: null,
                    ]);
                @endphp
                <a href="{{ url()->current() . '?' . http_build_query($presetQuery) }}"
                   class="btn btn-preset btn-sm flex-grow-1 {{ $isPresetActive ? 'active' : '' }}">
                    {{ $preset['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="row g-2 g-xl-3">
        <div class="col-6 col-md-3 col-xl-12">
            <label for="filter-start-date" class="form-label small fw-semibold mb-1">Mulai</label>
            <div class="input-group input-group-sm position-relative" data-dmy-group>
                <input type="hidden" name="start_date" value="{{ $startDate }}" data-dmy-iso>
                <input type="date" value="{{ $startDate }}" min="2026-10-01" max="2026-10-31"
                       tabindex="-1" aria-hidden="true" class="native-date-anchor" data-dmy-picker>
                <input id="filter-start-date" type="text" inputmode="numeric" maxlength="10" autocomplete="off"
                       placeholder="01-10-2026" value="{{ $fmtDmy($startDate) }}" data-dmy-display
                       class="form-control form-control-sm {{ $hasDateOrderError ? 'is-invalid' : '' }}"
                       @if($hasDateOrderError) aria-invalid="true" @endif>
                <button type="button" class="btn btn-calendar-trigger" data-dmy-trigger aria-label="Pilih tanggal mulai dari kalender">
                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-12">
            <label for="filter-end-date" class="form-label small fw-semibold mb-1">Sampai</label>
            <div class="input-group input-group-sm position-relative" data-dmy-group>
                <input type="hidden" name="end_date" value="{{ $endDate }}" data-dmy-iso>
                <input type="date" value="{{ $endDate }}" min="2026-10-01" max="2026-10-31"
                       tabindex="-1" aria-hidden="true" class="native-date-anchor" data-dmy-picker>
                <input id="filter-end-date" type="text" inputmode="numeric" maxlength="10" autocomplete="off"
                       placeholder="31-10-2026" value="{{ $fmtDmy($endDate) }}" data-dmy-display
                       class="form-control form-control-sm {{ $hasDateOrderError ? 'is-invalid' : '' }}"
                       @if($hasDateOrderError) aria-invalid="true" @endif>
                <button type="button" class="btn btn-calendar-trigger" data-dmy-trigger aria-label="Pilih tanggal akhir dari kalender">
                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="col-6 col-md-3 col-xl-12">
            <label for="filter-branch" class="form-label small fw-semibold mb-1">Cabang</label>
            <select id="filter-branch" name="branch_id" class="form-select form-select-sm">
                <option value="">Semua Cabang</option>
                @foreach($validBranches as $branchCode => $branchLabel)
                    <option value="{{ $branchCode }}" @selected($selectedBranch === $branchCode)>{{ $branchLabel }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-3 col-xl-12">
            <label for="filter-category" class="form-label small fw-semibold mb-1">Kategori Menu</label>
            <select id="filter-category" name="category" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                @foreach($validCategories as $cat)
                    <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="d-flex d-xl-grid gap-2 mt-3 pt-2 border-top justify-content-end">
        <button type="submit" data-filter-submit class="btn btn-brand btn-sm py-2 px-4">
            <i class="bi bi-funnel-fill me-1" aria-hidden="true"></i>Terapkan Filter
        </button>
        <a href="{{ url()->current() }}" data-filter-reset class="btn btn-reset-filter btn-sm">
            Reset ke Default
        </a>
    </div>
</form>
