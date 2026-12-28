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
            return Inertia::render('Dashboard', [
                'variant' => 'admin',
                'dashboard' => $this->adminData(),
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

    private function adminData(): array
    {
        $now = Carbon::now();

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

        // Monthly sales for the current year (portable across MySQL & SQLite).
        $sales_data = array_fill(0, 12, 0.0);
        $yearSales = Sale::whereYear('created_at', $now->year)->get(['created_at', 'total_amount']);
        foreach ($yearSales as $sale) {
            $month = (int) $sale->created_at->format('n');
            $sales_data[$month - 1] += (float) $sale->total_amount;
        }

        $locations = OrderDelivery::select('location')->get()->countBy('location')->sortDesc();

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
            'gross_sales' => $gross_sales,
            'net_sales' => $net_sales,
            'cost_of_sales' => $cost_of_sales,
            'gross_profit' => $gross_profit,
            'sales_data' => $sales_data,
            'locations_labels' => $locations->keys()->all(),
            'locations_orders' => $locations->values()->all(),
            'order_trend' => $this->orderTrend(),
            'gross_sales_trend' => $this->grossSalesTrend(),
            'net_sales_trend' => $this->netSalesTrend(),
            'gross_profit_trend' => $this->grossProfitTrend(),
            'top_products' => $this->topProducts(),
            'recent_orders' => $this->recentOrders(),
        ];
    }

    private function orderTrend(): float
    {
        $now = Carbon::now();
        $currentStart = Carbon::create($now->year, 1, 1);
        $previousStart = $currentStart->copy()->subYear();
        $previousEnd = $now->copy()->subYear();

        $current = Sale::whereBetween('created_at', [$currentStart, $now])->count();
        $previous = Sale::whereBetween('created_at', [$previousStart, $previousEnd])->count();

        if ($previous == 0) {
            return 0;
        }

        return (($current - $previous) / $previous) * 100;
    }

    private function grossSalesTrend(): float
    {
        $now = Carbon::now();
        $currentStart = Carbon::create($now->year, 1, 1);
        $previousStart = $currentStart->copy()->subYear();
        $previousEnd = $now->copy()->subYear();

        $current = (float) Sale::whereBetween('created_at', [$currentStart, $now])->sum('total_amount');
        $previous = (float) Sale::whereBetween('created_at', [$previousStart, $previousEnd])->sum('total_amount');

        if ($previous == 0) {
            return 0;
        }

        return (($current - $previous) / $previous) * 100;
    }

    private function netSalesTrend(): float
    {
        $now = Carbon::now();
        $currentStart = Carbon::create($now->year, 1, 1);
        $previousStart = $currentStart->copy()->subYear();
        $previousEnd = $now->copy()->subYear();

        $currentData = Sale::whereBetween('created_at', [$currentStart, $now])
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

    private function grossProfitTrend(): float
    {
        $now = Carbon::now();
        $currentStart = Carbon::create($now->year, 1, 1);
        $previousStart = $currentStart->copy()->subYear();
        $previousEnd = $now->copy()->subYear();

        $currentData = Sale::whereBetween('sales.created_at', [$currentStart, $now])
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
