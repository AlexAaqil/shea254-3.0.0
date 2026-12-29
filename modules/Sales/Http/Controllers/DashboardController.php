<?php

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Modules\Blog\Models\Blog;
use Modules\Blog\Models\BlogCategory;
use Modules\ContactMessage\Models\Comment;
use Modules\Delivery\Models\DeliveryArea;
use Modules\Delivery\Models\DeliveryLocation;
use Modules\Product\Models\Product;
use Modules\Product\Models\ProductCategory;
use Modules\Product\Models\ProductReview;
use Modules\Sales\Models\OrderDelivery;
use Modules\Sales\Models\OrderItem;
use Modules\Sales\Models\Sale;
use Modules\User\Enums\UserRoles;
use Modules\User\Models\User;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            $availableYears = $this->availableYears();
            $year = (int) $request->input('year', Carbon::now()->year);

            if (! in_array($year, $availableYears, true)) {
                $year = Carbon::now()->year;
            }

            $report = (string) $request->input('report', 'year');

            if (! in_array($report, ['today', 'week', 'month', 'year'], true)) {
                $report = 'year';
            }

            $dashboard = $this->adminData($year, $report);
            $dashboard['available_years'] = $availableYears;

            return Inertia::render('Dashboard', [
                'variant' => 'admin',
                'year' => $year,
                'report' => $report,
                'dashboard' => $dashboard,
            ]);
        }

        if ($user->isCashier()) {
            $period = (string) $request->input('period', 'today');

            return Inertia::render('Dashboard', [
                'variant' => 'cashier',
                'period' => $period,
                'dashboard' => $this->cashierData($period),
            ]);
        }

        return Inertia::render('Dashboard', [
            'variant' => 'user',
            'dashboard' => $this->userData($user),
        ]);
    }

    private function adminData(int $year, string $report): array
    {
        $user_counts = User::selectRaw('
            COUNT(CASE WHEN user_level = ? THEN 1 END) as super_admins,
            COUNT(CASE WHEN user_level = ? THEN 1 END) as admins,
            COUNT(CASE WHEN user_level NOT IN (?, ?) THEN 1 END) as users
        ', [
            UserRoles::SUPER_ADMIN->value,
            UserRoles::ADMIN->value,
            UserRoles::SUPER_ADMIN->value,
            UserRoles::ADMIN->value,
        ])->first();

        $gross_sales = (float) Sale::sum('total_amount');
        $total_discounts = (float) Sale::sum('discount');
        $net_sales = $gross_sales - $total_discounts;
        $cost_of_sales = (float) OrderItem::sum('buying_price');
        $gross_profit = $net_sales - $cost_of_sales;

        // Monthly sales for the selected year (portable across MySQL & SQLite).
        $yearStart = Carbon::create($year, 1, 1, 0, 0, 0);
        $yearEnd = Carbon::create($year, 12, 31, 23, 59, 59);
        $sales_data = array_fill(0, 12, 0.0);
        $yearSales = Sale::whereBetween('created_at', [$yearStart, $yearEnd])->get(['created_at', 'total_amount']);

        foreach ($yearSales as $sale) {
            $month = (int) $sale->created_at->format('n');
            $sales_data[$month - 1] += (float) $sale->total_amount;
        }

        $sales_chart = $this->salesChart($year, $report);

        $locations = OrderDelivery::select('location')->get()->countBy('location')->sortDesc();

        $todayStart = Carbon::today();
        $todayEnd = Carbon::today()->endOfDay();
        $yesterdayStart = Carbon::yesterday();
        $yesterdayEnd = Carbon::yesterday()->endOfDay();

        $todayRevenue = (float) Sale::where('status', 'paid')
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('total_amount');
        $yesterdayRevenue = (float) Sale::where('status', 'paid')
            ->whereBetween('created_at', [$yesterdayStart, $yesterdayEnd])
            ->sum('total_amount');
        $todayOrders = Sale::whereBetween('created_at', [$todayStart, $todayEnd])->count();
        $yesterdayOrders = Sale::whereBetween('created_at', [$yesterdayStart, $yesterdayEnd])->count();
        $countPendingOrders = Sale::whereIn('status', ['payment_pending', 'pending'])
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();
        $countFailedOrders = Sale::where('status', 'failed')
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();

        return [
            'count_super_admins' => (int) ($user_counts->super_admins ?? 0),
            'count_admins' => (int) ($user_counts->admins ?? 0),
            'count_users' => (int) ($user_counts->users ?? 0),
            'count_orders' => Sale::whereHas('order_delivery')->count(),
            'count_products' => Product::count(),
            'count_product_categories' => ProductCategory::count(),
            'count_delivery_locations' => DeliveryLocation::count(),
            'count_delivery_areas' => DeliveryArea::count(),
            'count_blogs' => Blog::count(),
            'count_blog_categories' => BlogCategory::count(),
            'count_messages' => Comment::count(),
            'count_out_of_stock' => Product::where('stock_count', '<=', 0)->count(),
            'count_low_stock' => Product::where('stock_count', '>', 0)
                ->whereColumn('stock_count', '<=', 'safety_stock')
                ->count(),
            'count_low_stock_items' => Product::whereColumn('stock_count', '<=', 'safety_stock')->count(),
            'count_pending_orders' => $countPendingOrders,
            'count_failed_orders' => $countFailedOrders,
            'count_needs_attention_orders' => $countPendingOrders + $countFailedOrders,
            'today_revenue' => $todayRevenue,
            'yesterday_revenue' => $yesterdayRevenue,
            'today_revenue_trend' => $this->percentChange($todayRevenue, $yesterdayRevenue),
            'today_orders' => $todayOrders,
            'yesterday_orders' => $yesterdayOrders,
            'today_orders_trend' => $this->percentChange($todayOrders, $yesterdayOrders),
            'gross_sales' => $gross_sales,
            'net_sales' => $net_sales,
            'cost_of_sales' => $cost_of_sales,
            'gross_profit' => $gross_profit,
            'sales_data' => $sales_data,
            'sales_chart' => $sales_chart,
            'locations_labels' => $locations->keys()->all(),
            'locations_orders' => $locations->values()->all(),
            'order_trend' => $this->orderTrend($year),
            'gross_sales_trend' => $this->grossSalesTrend($year),
            'net_sales_trend' => $this->netSalesTrend($year),
            'gross_profit_trend' => $this->grossProfitTrend($year),
            'top_products' => $this->topProducts(),
            'recent_orders' => $this->recentOrders(),
        ];
    }

    /**
     * @return array<int, int>
     */
    private function availableYears(): array
    {
        $now = Carbon::now();
        $earliestSaleDate = Sale::min('created_at');
        $earliestYear = $earliestSaleDate
            ? Carbon::parse((string) $earliestSaleDate)->year
            : $now->year;

        // Always include the previous year so year-over-year comparisons are one click away.
        $earliestYear = min($earliestYear, $now->year - 1);
        $latestYear = max($now->year, $earliestYear);

        return range($latestYear, $earliestYear);
    }

    /**
     * @return array{mode: string, year: int, labels: array<int, string>, values: array<int, float>, orders: int, total: float, average_order_value: float}
     */
    private function salesChart(int $year, string $report): array
    {
        $now = Carbon::now();

        if ($report === 'today') {
            $start = $now->copy()->startOfDay();
            $end = $now->copy()->endOfDay();
            $buckets = [];

            for ($hour = 0; $hour < 24; $hour++) {
                $buckets[$hour] = [
                    'label' => Carbon::createFromTime($hour, 0, 0)->format('ga'),
                    'value' => 0.0,
                    'orders' => 0,
                ];
            }

            $sales = Sale::whereBetween('created_at', [$start, $end])->get(['created_at', 'total_amount']);

            foreach ($sales as $sale) {
                $hour = (int) $sale->created_at->format('G');
                $buckets[$hour]['value'] += (float) $sale->total_amount;
                $buckets[$hour]['orders']++;
            }

            return $this->formatSalesChart('today', $year, array_values($buckets));
        }

        if ($report === 'week') {
            $start = $now->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $end = $now->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
            $buckets = [];

            for ($i = 0; $i < 7; $i++) {
                $date = $start->copy()->addDays($i);
                $buckets[$date->toDateString()] = [
                    'label' => $date->format('D'),
                    'value' => 0.0,
                    'orders' => 0,
                ];
            }

            $sales = Sale::whereBetween('created_at', [$start, $end])->get(['created_at', 'total_amount']);

            foreach ($sales as $sale) {
                $key = $sale->created_at->toDateString();

                if (isset($buckets[$key])) {
                    $buckets[$key]['value'] += (float) $sale->total_amount;
                    $buckets[$key]['orders']++;
                }
            }

            return $this->formatSalesChart('week', $year, array_values($buckets));
        }

        if ($report === 'month') {
            $start = $now->copy()->startOfMonth()->startOfDay();
            $end = $now->copy()->endOfMonth()->endOfDay();
            $buckets = [];

            for ($day = 1; $day <= $now->daysInMonth; $day++) {
                $date = $start->copy()->day($day);
                $buckets[$date->toDateString()] = [
                    'label' => (string) $day,
                    'value' => 0.0,
                    'orders' => 0,
                ];
            }

            $sales = Sale::whereBetween('created_at', [$start, $end])->get(['created_at', 'total_amount']);

            foreach ($sales as $sale) {
                $key = $sale->created_at->toDateString();

                if (isset($buckets[$key])) {
                    $buckets[$key]['value'] += (float) $sale->total_amount;
                    $buckets[$key]['orders']++;
                }
            }

            return $this->formatSalesChart('month', $year, array_values($buckets));
        }

        $monthLabels = [
            'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
            'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
        ];
        $buckets = array_map(
            fn (string $label): array => ['label' => $label, 'value' => 0.0, 'orders' => 0],
            $monthLabels,
        );
        $yearStart = Carbon::create($year, 1, 1, 0, 0, 0);
        $yearEnd = Carbon::create($year, 12, 31, 23, 59, 59);
        $sales = Sale::whereBetween('created_at', [$yearStart, $yearEnd])->get(['created_at', 'total_amount']);

        foreach ($sales as $sale) {
            $monthIndex = (int) $sale->created_at->format('n') - 1;
            $buckets[$monthIndex]['value'] += (float) $sale->total_amount;
            $buckets[$monthIndex]['orders']++;
        }

        return $this->formatSalesChart('year', $year, $buckets);
    }

    private function percentChange(float $current, float $previous): float
    {
        if ($previous == 0) {
            return 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 2);
    }

    /**
     * @param  array<int, array{label: string, value: float, orders: int}>  $buckets
     * @return array{mode: string, year: int, labels: array<int, string>, values: array<int, float>, orders: int, total: float, average_order_value: float}
     */
    private function formatSalesChart(string $mode, int $year, array $buckets): array
    {
        $values = array_map(
            fn (array $bucket): float => round($bucket['value'], 2),
            $buckets,
        );
        $orders = array_sum(array_column($buckets, 'orders'));
        $total = array_sum($values);

        return [
            'mode' => $mode,
            'year' => $year,
            'labels' => array_column($buckets, 'label'),
            'values' => $values,
            'orders' => (int) $orders,
            'total' => round((float) $total, 2),
            'average_order_value' => $orders > 0 ? round($total / $orders, 2) : 0.0,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon}
     */
    private function trendRanges(int $year): array
    {
        $now = Carbon::now();
        $start = Carbon::create($year, 1, 1, 0, 0, 0);

        if ($year === $now->year) {
            $currentStart = $start->copy();
            $currentEnd = $now->copy();
            $previousStart = $start->copy()->subYear();
            $previousEnd = $now->copy()->subYear();
        } else {
            $currentStart = $start->copy();
            $currentEnd = $start->copy()->endOfYear();
            $previousStart = $start->copy()->subYear();
            $previousEnd = $previousStart->copy()->endOfYear();
        }

        return [$currentStart, $currentEnd, $previousStart, $previousEnd];
    }

    private function orderTrend(int $year): float
    {
        [$currentStart, $currentEnd, $previousStart, $previousEnd] = $this->trendRanges($year);

        $current = Sale::whereBetween('created_at', [$currentStart, $currentEnd])->count();
        $previous = Sale::whereBetween('created_at', [$previousStart, $previousEnd])->count();

        if ($previous == 0) {
            return 0;
        }

        return (($current - $previous) / $previous) * 100;
    }

    private function grossSalesTrend(int $year): float
    {
        [$currentStart, $currentEnd, $previousStart, $previousEnd] = $this->trendRanges($year);

        $current = (float) Sale::whereBetween('created_at', [$currentStart, $currentEnd])->sum('total_amount');
        $previous = (float) Sale::whereBetween('created_at', [$previousStart, $previousEnd])->sum('total_amount');

        if ($previous == 0) {
            return 0;
        }

        return (($current - $previous) / $previous) * 100;
    }

    private function netSalesTrend(int $year): float
    {
        [$currentStart, $currentEnd, $previousStart, $previousEnd] = $this->trendRanges($year);

        $currentData = Sale::whereBetween('created_at', [$currentStart, $currentEnd])
            ->selectRaw('SUM(total_amount) as gross_sales, SUM(discount) as total_discount')->first();
        $current = (float) ($currentData->gross_sales ?? 0) - (float) ($currentData->total_discount ?? 0);

        $previousData = Sale::whereBetween('created_at', [$previousStart, $previousEnd])
            ->selectRaw('SUM(total_amount) as gross_sales, SUM(discount) as total_discount')->first();
        $previous = (float) ($previousData->gross_sales ?? 0) - (float) ($previousData->total_discount ?? 0);

        if ($previous == 0) {
            return 0;
        }

        return (($current - $previous) / $previous) * 100;
    }

    private function grossProfitTrend(int $year): float
    {
        [$currentStart, $currentEnd, $previousStart, $previousEnd] = $this->trendRanges($year);

        $currentData = Sale::whereBetween('sales.created_at', [$currentStart, $currentEnd])
            ->join('order_items', 'sales.id', '=', 'order_items.order_id')
            ->selectRaw('SUM(sales.total_amount) - SUM(sales.discount) as net_sales, SUM(order_items.buying_price) as cost_of_sales')
            ->first();
        $current = (float) ($currentData->net_sales ?? 0) - (float) ($currentData->cost_of_sales ?? 0);

        $previousData = Sale::whereBetween('sales.created_at', [$previousStart, $previousEnd])
            ->join('order_items', 'sales.id', '=', 'order_items.order_id')
            ->selectRaw('SUM(sales.total_amount) - SUM(sales.discount) as net_sales, SUM(order_items.buying_price) as cost_of_sales')
            ->first();
        $previous = (float) ($previousData->net_sales ?? 0) - (float) ($previousData->cost_of_sales ?? 0);

        if ($previous == 0) {
            return 0;
        }

        return (($current - $previous) / $previous) * 100;
    }

    private function topProducts(int $limit = 5)
    {
        return OrderItem::select('product_id', DB::raw('SUM(quantity) as total_sold'))
            ->with('product')
            ->groupBy('product_id')
            ->orderBy('total_sold', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($item) {
                return [
                    'name' => $item->product->title ?? 'Unknown Product',
                    'sold' => (int) $item->total_sold,
                    'revenue' => (int) $item->total_sold * (float) ($item->product->selling_price ?? 0),
                ];
            })
            ->values();
    }

    private function recentOrders(int $limit = 5)
    {
        return Sale::with(['user', 'order_delivery'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'customer' => $order->user->full_name ?? 'Guest',
                    'amount' => $order->total_amount,
                    'status' => $order->status,
                    'order_number' => $order->order_number ?? 'Unknown Order No.',
                    'date' => $order->created_at->format('M j, Y'),
                ];
            })
            ->values();
    }

    private function cashierData(string $period): array
    {
        $now = Carbon::now();

        [$start, $end] = match ($period) {
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            default => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
        };

        $orders = Sale::whereBetween('created_at', [$start, $end])->count();
        $revenue = (float) Sale::whereBetween('created_at', [$start, $end])->sum('total_amount');
        $units_sold = (int) Sale::whereBetween('sales.created_at', [$start, $end])
            ->join('order_items', 'sales.id', '=', 'order_items.order_id')
            ->sum('order_items.quantity');

        return [
            'revenue' => $revenue,
            'orders' => $orders,
            'units_sold' => $units_sold,
            'date_range' => [
                'start' => $start->toDateTimeString(),
                'end' => $end->toDateTimeString(),
            ],
            'top_products' => $this->topProducts(),
            'recent_orders' => $this->recentOrders(),
        ];
    }

    private function userData($user): array
    {
        $orders = Sale::with(['payment', 'order_delivery', 'order_items'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('order_delivery', function ($q2) use ($user) {
                        $q2->where('email', $user->email);
                    });
            })
            ->latest()
            ->take(10)
            ->get();

        $count_paid = $orders->filter(fn ($order) => optional($order->payment)->status === 'paid')->count();

        $reviews = ProductReview::with('product:id,title,slug')
            ->where('user_id', $user->id)
            ->latest()
            ->take(10)
            ->get();

        return [
            'orders' => $orders,
            'count_paid' => $count_paid,
            'count_unpaid' => $orders->count() - $count_paid,
            'reviews' => $reviews,
            'count_reviews' => ProductReview::where('user_id', $user->id)->count(),
        ];
    }
}
