<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Menu;
use App\Models\Order;
use App\Models\RestaurantTable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardAnalyticsService
{
    private const SLA_STD_MIN = 15.0;
    private const SLA_MAX_MIN = 20.0;
    private const MIN_MARGIN_PCT = 20.0;
    private const CRITICAL_STOCK = 15;
    private const OPEX_RATIO_PCT = 25.0;
    private const TARGET_ON_TIME_PCT = 90.0;
    private const TARGET_WITHIN_20_PCT = 95.0;
    private const TARGET_NET_MARGIN_PCT = 10.0;
    private const PRICE_INCREASE = 0.15;
    private const ELASTICITY = -0.6;

    public function extractFilters(Request $request): array
    {
        return [
            'start_date' => $this->normalizeIsoDate((string) $request->input('start_date', '2026-10-01'), '2026-10-01'),
            'end_date'   => $this->normalizeIsoDate((string) $request->input('end_date', '2026-10-31'), '2026-10-31'),
            'branch_id'  => $request->input('branch_id') ?: null,
            'category'   => $request->input('category') ?: null,
        ];
    }

    private function normalizeIsoDate(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        if (preg_match('/^(\d{2})[-\/](\d{2})[-\/](\d{4})$/', $trimmed, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return $trimmed;
        }
        return $fallback;
    }

    public function getMenus(array $filters): Collection
    {
        return Menu::query()
            ->when($filters['category'], fn ($q, $cat) => $q->where('category', $cat))
            ->orderBy('margin_pct')
            ->get();
    }

    public function getTables(array $filters): Collection
    {
        return RestaurantTable::with('branch')
            ->when($filters['branch_id'], fn ($q, $id) => $q->where('branch_id', $id))
            ->orderBy('branch_id')
            ->orderBy('table_id')
            ->get();
    }

    public function getOrders(array $filters, ?Collection $menus = null): Collection
    {
        $menus ??= $this->getMenus($filters);

        return Order::with(['branch', 'menu'])
            ->where('order_date', '>=', $filters['start_date'])
            ->where('order_date', '<=', $filters['end_date'])
            ->when($filters['branch_id'], fn ($q, $id) => $q->where('branch_id', $id))
            ->when($filters['category'], fn ($q) => $q->whereIn('menu_id', $menus->pluck('menu_id')))
            ->orderBy('order_datetime')
            ->get();
    }

    public function computeKpis(Collection $orders, Collection $tables): array
    {
        $count = $orders->count();
        $revenue = (float) $orders->sum('revenue');
        $grossProfit = (float) $orders->sum('gross_profit');
        $grossMargin = $revenue > 0 ? ($grossProfit / $revenue) * 100 : 0.0;
        $onTimeCount = $orders->where('prep_minutes', '<=', self::SLA_STD_MIN)->count();
        $onTime = $count > 0 ? ($onTimeCount / $count) * 100 : 0.0;
        $within20 = $count > 0 ? ($orders->where('prep_minutes', '<=', self::SLA_MAX_MIN)->count() / $count) * 100 : 0.0;
        $rated = $orders->whereNotNull('rating');
        $tableCount = $tables->count();
        $occupied = $tables->where('status', 'Occupied')->count();

        return [
            'total_revenue'      => $revenue,
            'total_orders'       => $count,
            'avg_order_value'    => $count > 0 ? $revenue / $count : 0.0,
            'avg_prep_min'       => $count > 0 ? (float) $orders->avg('prep_minutes') : 0.0,
            'delayed_orders'     => $count - $onTimeCount,
            'on_time_rate_pct'   => $onTime,
            'delayed_rate_pct'   => $count > 0 ? 100.0 - $onTime : 0.0,
            'within_20_rate_pct' => $within20,
            'gross_profit'       => $grossProfit,
            'gross_margin_pct'   => $grossMargin,
            'net_margin_pct'     => $revenue > 0 ? $grossMargin - self::OPEX_RATIO_PCT : 0.0,
            'rating_rate_pct'    => $count > 0 ? ($rated->count() / $count) * 100 : 0.0,
            'avg_rating'         => $rated->isNotEmpty() ? (float) $rated->avg('rating') : 0.0,
            'occupancy_rate_pct' => $tableCount > 0 ? ($occupied / $tableCount) * 100 : 0.0,
            'occupied_tables'    => $occupied,
            'total_tables'       => $tableCount,
        ];
    }

    public function evaluateInsights(array $kpis, Collection $menus): array
    {
        $lowMargin = $menus->where('margin_pct', '<', self::MIN_MARGIN_PCT);
        $lowStock = $menus->where('stock_qty', '<=', self::CRITICAL_STOCK);
        $slaPassed = $kpis['on_time_rate_pct'] > self::TARGET_ON_TIME_PCT;
        $tolPassed = $kpis['within_20_rate_pct'] >= self::TARGET_WITHIN_20_PCT;
        $netPassed = $kpis['net_margin_pct'] >= self::TARGET_NET_MARGIN_PCT;

        $rules = [
            [
                'title'      => $slaPassed
                    ? 'Ketepatan SLA ≤ 15 Menit Memenuhi Target (> 90%)'
                    : 'Ketepatan SLA ≤ 15 Menit di Bawah Target (> 90%)',
                'status'     => $slaPassed ? 'pass' : 'fail',
                'metric'     => number_format($kpis['on_time_rate_pct'], 2, ',', '.') . '%',
                'action'     => $slaPassed
                    ? 'Kecepatan penyajian dapur sudah melampaui target layanan standar.'
                    : 'Tambah staf prep pada jam puncak (12:00–14:00 WIB) di cabang dengan antrean tinggi.',
                'link_route' => 'dashboard.kitchen',
                'link_label' => 'Buka Performa Dapur →',
            ],
            [
                'title'      => $lowMargin->isEmpty()
                    ? 'Seluruh Menu Memiliki Margin Sehat (≥ 20%)'
                    : $lowMargin->count() . ' Menu Memiliki Margin di Bawah 20%',
                'status'     => $lowMargin->isEmpty() ? 'pass' : 'fail',
                'metric'     => $lowMargin->count() . ' menu',
                'action'     => $lowMargin->isEmpty()
                    ? 'Tidak ada menu dengan margin kotor di bawah batas minimum 20%.'
                    : 'Evaluasi HPP atau harga jual: ' . $lowMargin->pluck('menu_name')->join(', ') . '.',
                'link_route' => 'dashboard.profit',
                'link_label' => 'Buka Food Cost & Profit →',
            ],
            [
                'title'      => $lowStock->isEmpty()
                    ? 'Stok Bahan Baku Seluruh Menu Aman (> 15 Unit)'
                    : $lowStock->count() . ' Menu Berada pada Stok Kritis (≤ 15 Unit)',
                'status'     => $lowStock->isEmpty() ? 'pass' : 'fail',
                'metric'     => $lowStock->count() . ' menu',
                'action'     => $lowStock->isEmpty()
                    ? 'Ketersediaan stok bahan baku berada di atas batas minimum.'
                    : 'Segera restock bahan baku: ' . $lowStock->pluck('menu_name')->join(', ') . '.',
                'link_route' => 'dashboard.profit',
                'link_hash'  => '#tabel-stok-menu',
                'link_label' => 'Lihat Tabel Stok →',
            ],
            [
                'title'      => 'Toleransi Waktu Saji ≤ 20 Menit (Target ≥ 95%)',
                'status'     => $tolPassed ? 'pass' : 'fail',
                'metric'     => number_format($kpis['within_20_rate_pct'], 2, ',', '.') . '%',
                'action'     => $tolPassed
                    ? 'Keterlambatan ekstrem terkendali di bawah batas toleransi maksimum.'
                    : 'Audit bottleneck dapur untuk pesanan yang melewati 20 menit.',
                'link_route' => 'dashboard.kitchen',
                'link_label' => 'Lihat Distribusi Saji →',
            ],
            [
                'title'      => 'Net Profit Margin ≥ 10% (Asumsi OPEX 25%)',
                'status'     => $netPassed ? 'pass' : 'fail',
                'metric'     => number_format($kpis['net_margin_pct'], 2, ',', '.') . '%',
                'action'     => $netPassed
                    ? 'Profitabilitas bersih terjaga di atas ambang batas aman.'
                    : 'Kendalikan biaya bahan baku dan dorong kategori bermargin tinggi.',
                'link_route' => 'dashboard.profit',
                'link_label' => 'Lihat Analisis Laba →',
            ],
        ];

        usort($rules, fn (array $first, array $second) => ($first['status'] === 'fail' ? 0 : 1) <=> ($second['status'] === 'fail' ? 0 : 1));

        return $rules;
    }

    public function dailyTrend(Collection $orders): array
    {
        $grouped = $orders->groupBy('order_date')->sortKeys();

        return [
            'dates'    => $grouped->keys()->values()->all(),
            'revenues' => $grouped->map(fn ($g) => round($g->sum('revenue') / 1_000_000, 2))->values()->all(),
            'counts'   => $grouped->map->count()->values()->all(),
        ];
    }

    public function branchMapData(Collection $orders): array
    {
        return Branch::all()->map(function (Branch $branch) use ($orders) {
            $subset = $orders->where('branch_id', $branch->branch_id);
            $count = $subset->count();
            $onTimePct = $count > 0 ? ($subset->where('prep_minutes', '<=', self::SLA_STD_MIN)->count() / $count) * 100 : 0.0;
            $delayedPct = $count > 0 ? 100.0 - $onTimePct : 0.0;

            return [
                'branch_id'    => $branch->branch_id,
                'branch_name'  => $branch->branch_name,
                'city'         => $branch->city,
                'lat'          => (float) $branch->latitude,
                'lon'          => (float) $branch->longitude,
                'revenue'      => (float) $subset->sum('revenue'),
                'orders'       => $count,
                'avg_prep'     => $count > 0 ? round((float) $subset->avg('prep_minutes'), 1) : 0.0,
                'on_time_pct'  => round($onTimePct, 2),
                'delayed_pct'  => round($delayedPct, 2),
                'sla_passed'   => $onTimePct > self::TARGET_ON_TIME_PCT,
            ];
        })->values()->all();
    }

    public function priceSimulation(Collection $orders, Collection $menus): ?array
    {
        $topQtyByMenu = $orders->groupBy('menu_id')->map->sum('quantity')->sortDesc();
        if ($topQtyByMenu->isEmpty()) {
            return null;
        }

        $topId = $topQtyByMenu->keys()->first();
        $menu = $menus->firstWhere('menu_id', $topId);
        if (! $menu) {
            return null;
        }

        $q0 = (int) $topQtyByMenu->first();
        $p0 = (float) $menu->selling_price;
        $cost = (float) $menu->food_cost;
        $p1 = $p0 * (1 + self::PRICE_INCREASE);
        $q1 = (int) round($q0 * (1 + self::PRICE_INCREASE * self::ELASTICITY));
        $rev0 = $p0 * $q0;
        $rev1 = $p1 * $q1;
        $gp0 = ($p0 - $cost) * $q0;
        $gp1 = ($p1 - $cost) * $q1;

        return [
            'menu_name'    => $menu->menu_name,
            'p0' => $p0, 'p1' => $p1, 'q0' => $q0, 'q1' => $q1,
            'rev0' => $rev0, 'rev1' => $rev1,
            'rev_diff_pct' => $rev0 > 0 ? (($rev1 - $rev0) / $rev0) * 100 : 0.0,
            'gp0' => $gp0, 'gp1' => $gp1,
            'gp_diff_pct'  => $gp0 > 0 ? (($gp1 - $gp0) / $gp0) * 100 : 0.0,
        ];
    }
}
