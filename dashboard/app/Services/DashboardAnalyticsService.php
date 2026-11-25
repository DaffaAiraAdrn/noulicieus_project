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
            'start_date' => $request->input('start_date', '2026-10-01'),
            'end_date'   => $request->input('end_date', '2026-10-31'),
            'branch_id'  => $request->input('branch_id') ?: null,
            'category'   => $request->input('category') ?: null,
        ];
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
        $onTime = $count > 0 ? ($orders->where('prep_minutes', '<=', self::SLA_STD_MIN)->count() / $count) * 100 : 0.0;
        $within20 = $count > 0 ? ($orders->where('prep_minutes', '<=', self::SLA_MAX_MIN)->count() / $count) * 100 : 0.0;
        $rated = $orders->whereNotNull('rating');
        $tableCount = $tables->count();
        $occupied = $tables->where('status', 'Occupied')->count();

        return [
            'total_revenue'      => $revenue,
            'total_orders'       => $count,
            'avg_order_value'    => $count > 0 ? $revenue / $count : 0.0,
            'avg_prep_min'       => $count > 0 ? (float) $orders->avg('prep_minutes') : 0.0,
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

        return [
            [
                'title'  => 'SLA Penyajian <= 15 Menit (Target > 90%)',
                'status' => $kpis['on_time_rate_pct'] > self::TARGET_ON_TIME_PCT ? 'pass' : 'fail',
                'metric' => number_format($kpis['on_time_rate_pct'], 2) . '%',
                'action' => $kpis['on_time_rate_pct'] > self::TARGET_ON_TIME_PCT
                    ? 'Kecepatan dapur memenuhi standar layanan.'
                    : 'Tambah staf prep pada jam puncak (12:00–14:00) terutama di cabang dengan antrean tinggi.',
            ],
            [
                'title'  => 'Margin Menu >= 20% (Target 0 Menu Rendah)',
                'status' => $lowMargin->isEmpty() ? 'pass' : 'fail',
                'metric' => $lowMargin->count() . ' menu',
                'action' => $lowMargin->isEmpty()
                    ? 'Seluruh menu pada filter aktif memiliki margin sehat.'
                    : 'Evaluasi HPP atau harga jual: ' . $lowMargin->pluck('menu_name')->join(', ') . '.',
            ],
            [
                'title'  => 'Batas Toleransi <= 20 Menit (Target >= 95%)',
                'status' => $kpis['within_20_rate_pct'] >= self::TARGET_WITHIN_20_PCT ? 'pass' : 'fail',
                'metric' => number_format($kpis['within_20_rate_pct'], 2) . '%',
                'action' => $kpis['within_20_rate_pct'] >= self::TARGET_WITHIN_20_PCT
                    ? 'Keterlambatan ekstrem terkendali di bawah batas toleransi.'
                    : 'Audit bottleneck dapur untuk pesanan yang melewati 20 menit.',
            ],
            [
                'title'  => 'Stok Bahan Kritis <= 15 Unit (Target 0 Menu)',
                'status' => $lowStock->isEmpty() ? 'pass' : 'fail',
                'metric' => $lowStock->count() . ' menu',
                'action' => $lowStock->isEmpty()
                    ? 'Ketersediaan stok menu berada di level aman.'
                    : 'Segera restock bahan baku: ' . $lowStock->pluck('menu_name')->join(', ') . '.',
            ],
            [
                'title'  => 'Net Profit Margin >= 10% (OPEX 25%)',
                'status' => $kpis['net_margin_pct'] >= self::TARGET_NET_MARGIN_PCT ? 'pass' : 'fail',
                'metric' => number_format($kpis['net_margin_pct'], 2) . '%',
                'action' => $kpis['net_margin_pct'] >= self::TARGET_NET_MARGIN_PCT
                    ? 'Profitabilitas bersih berada di atas ambang aman.'
                    : 'Kendalikan biaya bahan baku dan dorong penjualan kategori margin tinggi.',
            ],
        ];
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
            $delayedPct = $count > 0 ? ($subset->where('prep_minutes', '>', self::SLA_STD_MIN)->count() / $count) * 100 : 0.0;

            return [
                'branch_id'   => $branch->branch_id,
                'branch_name' => $branch->branch_name,
                'city'        => $branch->city,
                'lat'         => (float) $branch->latitude,
                'lon'         => (float) $branch->longitude,
                'revenue'     => (float) $subset->sum('revenue'),
                'orders'      => $count,
                'avg_prep'    => $count > 0 ? round((float) $subset->avg('prep_minutes'), 1) : 0.0,
                'delayed_pct' => round($delayedPct, 1),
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