<?php

namespace App\Http\Controllers;

use App\Services\DashboardAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardAnalyticsService $analytics) {}

    public function overview(Request $request): View
    {
        $filters = $this->analytics->extractFilters($request);
        $menus = $this->analytics->getMenus($filters);
        $tables = $this->analytics->getTables($filters);
        $orders = $this->analytics->getOrders($filters, $menus);
        $kpis = $this->analytics->computeKpis($orders, $tables);

        return view('dashboard.overview', [
            'kpis'      => $kpis,
            'insights'  => $this->analytics->evaluateInsights($kpis, $menus),
            'trend'     => $this->analytics->dailyTrend($orders),
            'branchMap' => $this->analytics->branchMapData($orders),
        ]);
    }

    public function orders(Request $request): View
    {
        $filters = $this->analytics->extractFilters($request);
        $orders = $this->analytics->getOrders($filters);

        return view('dashboard.orders', [
            'orders'       => $orders->sortByDesc('order_datetime')->take(60)->values(),
            'totalOrders'  => $orders->count(),
            'dineInCount'  => $orders->where('service_type', 'Dine-in')->count(),
            'takeawayCnt'  => $orders->where('service_type', 'Takeaway')->count(),
            'delayedCount' => $orders->where('prep_minutes', '>', 15)->count(),
        ]);
    }

    public function tables(Request $request): View
    {
        $filters = $this->analytics->extractFilters($request);
        $tables = $this->analytics->getTables($filters);
        $orders = $this->analytics->getOrders($filters);
        $ordersByTable = $orders->whereNotNull('table_id')->groupBy('table_id');
        $byBranch = $tables->groupBy(fn ($t) => $t->branch->branch_name ?? $t->branch_id);

        $zoneMetrics = [];
        foreach ($byBranch as $branchName => $branchTables) {
            $branchTotalRev = 0.0;
            $rawZones = [];
            foreach ($branchTables->groupBy('zone') as $zoneName => $zoneTables) {
                $zoneOrders = $zoneTables->flatMap(fn ($t) => $ordersByTable->get($t->table_id, collect()));
                $rev = (float) $zoneOrders->sum('revenue');
                $cnt = $zoneOrders->count();
                $branchTotalRev += $rev;
                $rawZones[$zoneName] = [
                    'orders_count' => $cnt,
                    'revenue'      => $rev,
                    'avg_spend'    => $cnt > 0 ? $rev / $cnt : 0.0,
                ];
            }
            $maxZoneRev = !empty($rawZones) ? max(array_column($rawZones, 'revenue')) : 0.0;
            foreach ($rawZones as $zoneName => $zData) {
                $zoneMetrics[$branchName][$zoneName] = [
                    ...$zData,
                    'rev_share_pct' => $branchTotalRev > 0 ? ($zData['revenue'] / $branchTotalRev) * 100 : 0.0,
                    'is_top_zone'   => $maxZoneRev > 0 && abs($zData['revenue'] - $maxZoneRev) < 0.01,
                ];
            }
        }

        return view('dashboard.tables', [
            'tables'      => $tables,
            'byBranch'    => $byBranch,
            'zoneMetrics' => $zoneMetrics,
            'summary'     => [
                'occupied'        => $tables->where('status', 'Occupied')->count(),
                'available'       => $tables->where('status', 'Available')->count(),
                'reserved'        => $tables->where('status', 'Reserved')->count(),
                'total'           => $tables->count(),
                'occupied_seats'  => (int) $tables->where('status', 'Occupied')->sum('capacity'),
                'available_seats' => (int) $tables->where('status', 'Available')->sum('capacity'),
                'reserved_seats'  => (int) $tables->where('status', 'Reserved')->sum('capacity'),
                'total_seats'     => (int) $tables->sum('capacity'),
            ],
        ]);
    }

    public function kitchen(Request $request): View
    {
        $filters = $this->analytics->extractFilters($request);
        $orders = $this->analytics->getOrders($filters);
        $byHour = $orders->groupBy('order_hour')->sortKeys();

        return view('dashboard.kitchen', [
            'prepValues' => $orders->pluck('prep_minutes')->map(fn ($v) => (float) $v)->values()->all(),
            'byBranch'   => $orders->groupBy(fn ($o) => $o->branch->branch_name ?? $o->branch_id)
                ->map(fn ($g) => $g->pluck('prep_minutes')->map(fn ($v) => (float) $v)->values()->all())->all(),
            'hourly'     => [
                'hours'   => $byHour->keys()->map(fn ($h) => sprintf('%02d:00', $h))->values()->all(),
                'total'   => $byHour->map->count()->values()->all(),
                'delayed' => $byHour->map(fn ($g) => $g->where('prep_minutes', '>', 15)->count())->values()->all(),
            ],
        ]);
    }

    public function sales(Request $request): View
    {
        $filters = $this->analytics->extractFilters($request);
        $orders = $this->analytics->getOrders($filters);
        $byCat = $orders->groupBy(fn ($o) => $o->menu->category ?? 'Lainnya')
            ->map(fn ($g) => (float) $g->sum('revenue'))->sortDesc();
        $reviewedOrders = $orders->whereNotNull('review_text');
        $complaintOrders = $reviewedOrders->filter(fn ($o) => (int) $o->rating <= 3);

        return view('dashboard.sales', [
            'trend'         => $this->analytics->dailyTrend($orders),
            'channelData'   => $orders->groupBy('service_type')
                ->map(fn ($g) => $g->pluck('revenue')->map(fn ($v) => (float) $v)->values()->all())->all(),
            'ratingData'    => $orders->groupBy(fn ($o) => $o->branch->branch_name ?? $o->branch_id)
                ->map(fn ($g) => [
                    'rated'   => round(($g->whereNotNull('rating')->count() / max($g->count(), 1)) * 100, 1),
                    'unrated' => round(($g->whereNull('rating')->count() / max($g->count(), 1)) * 100, 1),
                ])->all(),
            'categoryRev'   => ['labels' => $byCat->keys()->all(), 'values' => $byCat->values()->all()],
            'reviewSummary' => [
                'total_reviews'     => $reviewedOrders->count(),
                'positive_reviews'  => $reviewedOrders->filter(fn ($o) => (int) $o->rating >= 4)->count(),
                'complaint_reviews' => $complaintOrders->count(),
                'complaint_samples' => $complaintOrders->pluck('review_text')->unique()->take(3)->values()->all(),
            ],
        ]);
    }

    public function profit(Request $request): View
    {
        $filters = $this->analytics->extractFilters($request);
        $menus = $this->analytics->getMenus($filters);
        $orders = $this->analytics->getOrders($filters, $menus);
        $qtyByMenu = $orders->groupBy('menu_id')->map->sum('quantity');

        return view('dashboard.profit', [
            'menus'      => $menus->map(fn ($m) => [
                'menu_name'     => $m->menu_name,
                'category'      => $m->category,
                'selling_price' => (float) $m->selling_price,
                'food_cost'     => (float) $m->food_cost,
                'margin_pct'    => (float) $m->margin_pct,
                'stock_qty'     => (int) $m->stock_qty,
                'qty_sold'      => (int) ($qtyByMenu[$m->menu_id] ?? 0),
            ])->values()->all(),
            'simulation' => $this->analytics->priceSimulation($orders, $menus),
        ]);
    }
}