<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowUpRight,
    BookOpen,
    FolderTree,
    MapPin,
    MessageSquare,
    Package,
    Ruler,
    ShoppingCart,
    Star,
    Tags,
    TrendingUp,
    TriangleAlert,
    Truck,
    User,
    Users,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDate, formatKes, formatNumber } from '@/lib/format';
import type { Order, ProductReview } from '@/types/models';

type TopProduct = {
    name: string;
    sold: number;
    revenue: number | string;
};

type RecentOrder = {
    id: number;
    customer: string;
    amount: number | string;
    status: string;
    order_number: string;
    date: string;
};

type SalesReportMode = 'today' | 'week' | 'month' | 'year';

type SalesChart = {
    mode: SalesReportMode;
    year: number;
    labels: string[];
    values: number[];
    orders: number;
    total: number | string;
    average_order_value: number | string;
};

type DashboardData = {
    // Admin
    count_super_admins?: number;
    count_admins?: number;
    count_users?: number;
    count_orders?: number;
    count_products?: number;
    count_product_categories?: number;
    count_delivery_locations?: number;
    count_delivery_areas?: number;
    count_blogs?: number;
    count_blog_categories?: number;
    count_messages?: number;
    count_out_of_stock?: number;
    count_low_stock?: number;
    count_low_stock_items?: number;
    count_pending_orders?: number;
    count_failed_orders?: number;
    count_needs_attention_orders?: number;
    today_revenue?: number;
    yesterday_revenue?: number;
    today_revenue_trend?: number;
    today_orders?: number;
    yesterday_orders?: number;
    today_orders_trend?: number;
    gross_sales?: number;
    net_sales?: number;
    cost_of_sales?: number;
    gross_profit?: number;
    sales_data?: number[];
    sales_chart?: SalesChart;
    available_years?: number[];
    locations_labels?: string[];
    locations_orders?: number[];
    order_trend?: number;
    gross_sales_trend?: number;
    net_sales_trend?: number;
    gross_profit_trend?: number;
    top_products?: TopProduct[];
    recent_orders?: RecentOrder[];
    // Cashier
    revenue?: number;
    orders?: number;
    units_sold?: number;
    date_range?: { start: string; end: string };
    // Customer
    count_paid?: number;
    count_unpaid?: number;
    count_reviews?: number;
    customer_orders?: Order[];
    reviews?: ProductReview[];
};

const props = defineProps<{
    variant: 'admin' | 'cashier' | 'user';
    period?: string;
    year?: number;
    report?: string;
    dashboard: DashboardData & {
        orders?: Order[] | number;
    };
}>();

const data = computed(() => props.dashboard);
const isAdmin = computed(() => props.variant === 'admin');
const isCashier = computed(() => props.variant === 'cashier');
const isCustomer = computed(() => props.variant === 'user');
const page = usePage();

const userName = computed(() => {
    const user = page.props.auth?.user as
        | {first_name?: string; name?:string}
        | undefined;
    
    return user?.first_name || user?.name?.split(' ')[0] || 'there';
})

const customerOrders = computed<Order[]>(() =>
    Array.isArray(props.dashboard.orders) ? props.dashboard.orders : [],
);

const monthLabels = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'May',
    'Jun',
    'Jul',
    'Aug',
    'Sep',
    'Oct',
    'Nov',
    'Dec',
];

const currentYear = new Date().getFullYear();

const selectedYear = computed(() =>
    Number(props.year ?? props.dashboard.sales_chart?.year ?? currentYear),
);

const selectedReport = computed<SalesReportMode>(() => {
    const mode = props.report ?? props.dashboard.sales_chart?.mode ?? 'year';

    return mode === 'today' ||
        mode === 'week' ||
        mode === 'month' ||
        mode === 'year'
        ? mode
        : 'year';
});

const quickReports: { value: SalesReportMode; label: string }[] = [
    { value: 'today', label: 'Today' },
    { value: 'week', label: 'This Week' },
    { value: 'month', label: 'This Month' },
];

const availableYears = computed<number[]>(() => {
    const years = props.dashboard.available_years ?? [];

    if (years.length > 0) {
        return years;
    }

    return [currentYear, currentYear - 1];
});

const salesChart = computed<SalesChart>(() => {
    const chart = props.dashboard.sales_chart;

    if (chart && Array.isArray(chart.values) && chart.values.length > 0) {
        return {
            ...chart,
            values: chart.values.map((value) => Number(value ?? 0)),
        };
    }

    const values = monthLabels.map((_, index) =>
        Number(props.dashboard.sales_data?.[index] ?? 0),
    );

    return {
        mode: 'year',
        year: selectedYear.value,
        labels: monthLabels,
        values,
        orders: 0,
        total: values.reduce((sum, value) => sum + value, 0),
        average_order_value: 0,
    };
});

const salesData = computed(() =>
    salesChart.value.labels.map((label, index) => ({
        label,
        value: Number(salesChart.value.values[index] ?? 0),
    })),
);

const maxSale = computed(() =>
    Math.max(...salesData.value.map((item) => item.value), 1),
);

const reportTitle = computed(() => {
    if (salesChart.value.mode === 'today') {
        return 'Sales today (hourly)';
    }

    if (salesChart.value.mode === 'week') {
        return 'Sales this week';
    }

    if (salesChart.value.mode === 'month') {
        return 'Sales this month';
    }

    return `Monthly sales (${salesChart.value.year})`;
});

const locationColors = [
    '#3b82f6',
    '#6366f1',
    '#10b981',
    '#f59e0b',
    '#ef4444',
    '#8b5cf6',
    '#ec4899',
    '#14b8a6',
];

const locationChart = computed(() => {
    const labels = data.value.locations_labels ?? [];
    const orders = data.value.locations_orders ?? [];
    const total = orders.reduce((sum, value) => sum + Number(value ?? 0), 0);

    return {
        total,
        locations: labels.map((label, index) => {
            const value = Number(orders[index] ?? 0);

            return {
                label,
                value,
                color: locationColors[index % locationColors.length],
                percent: total > 0 ? (value / total) * 100 : 0,
            };
        }),
    };
});

const locationDonutStyle = computed(() => {
    const { locations, total } = locationChart.value;

    if (total <= 0) {
        return { background: 'conic-gradient(#e5e7eb 0% 100%)' };
    }

    let cursor = 0;
    const stops = locations.map((location) => {
        const start = cursor;
        cursor += (location.value / total) * 100;

        return `${location.color} ${start}% ${cursor}%`;
    });

    return { background: `conic-gradient(${stops.join(', ')})` };
});

const periodLabels: Record<string, string> = {
    today: 'Today',
    yesterday: 'Yesterday',
    this_week: 'This week',
    this_month: 'This month',
};

const changePeriod = (event: Event) => {
    const period = (event.target as HTMLSelectElement).value;
    router.get(
        '/dashboard',
        { period: period === 'today' ? undefined : period },
        { preserveState: true, replace: true },
    );
};

const reloadAdminReport = (overrides: {
    report?: SalesReportMode;
    year?: number;
}) => {
    const report = overrides.report ?? selectedReport.value;
    const year = overrides.year ?? selectedYear.value;
    const params: Record<string, string | number | undefined> = {};

    if (report !== 'year') {
        params.report = report;
    }

    if (report === 'year' && year !== currentYear) {
        params.year = year;
    }

    router.get('/dashboard', params, {
        preserveState: true,
        replace: true,
    });
};

const selectReport = (report: SalesReportMode) => {
    if (report === selectedReport.value) {
        return;
    }

    reloadAdminReport({
        report,
        year: report === 'year' ? selectedYear.value : undefined,
    });
};

const changeYear = (event: Event) => {
    reloadAdminReport({
        report: 'year',
        year: Number((event.target as HTMLSelectElement).value),
    });
};

const trendText = (value: number | undefined): string => {
    const amount = Number(value ?? 0);
    return `${amount >= 0 ? '+' : ''}${amount.toFixed(1)}%`;
};

const trendIsUp = (value: number | undefined): boolean =>
    Number(value ?? 0) >= 0;

const profitMargin = computed(() => {
    const netSales = Number(data.value.net_sales ?? 0);
    const grossProfit = Number(data.value.gross_profit ?? 0);

    return netSales > 0 ? (grossProfit / netSales) * 100 : 0;
});

const orderStatusVariant = (status: string) => {
    if (status === 'paid' || status === 'completed') {
        return 'default';
    }

    if (status === 'failed' || status === 'cancelled') {
        return 'destructive';
    }

    return 'secondary';
};

const customerOrderStatus = (order: Order): string =>
    order.payment?.status ?? order.status ?? 'pending';
</script>

<template>
    <Head title="Dashboard" />

    <div class="min-w-0 space-y-6 overflow-x-clip p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Dashboard</h1>
                <p class="text-muted-foreground text-sm">
                    <template v-if="isAdmin">Hi {{ userName }}! Today at a glance </template>
                    <template v-else-if="isCashier">
                        Hi {{ userName }}! Sales overview for
                        {{ periodLabels[period ?? 'today'] ?? 'today' }}
                    </template>
                    <template v-else>
                        Your orders and reviews at a glance
                    </template>
                </p>
            </div>

            <select
                v-if="isCashier"
                :value="period ?? 'today'"
                class="border-input bg-background focus-visible:border-ring focus-visible:ring-ring/50 h-9 rounded-md border px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px]"
                aria-label="Reporting period"
                @change="changePeriod"
            >
                <option
                    v-for="(label, value) in periodLabels"
                    :key="value"
                    :value="value"
                >
                    {{ label }}
                </option>
            </select>

            <Button v-if="isCustomer" as-child>
                <Link href="/shop">Continue shopping</Link>
            </Button>
        </div>

        <!-- Admin dashboard -->
        <template v-if="isAdmin">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Card class="min-w-0 overflow-hidden">
                    <CardContent class="p-5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-muted-foreground text-sm">
                                Today's Revenue
                            </p>
                            <Wallet class="text-muted-foreground h-4 w-4" />
                        </div>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatKes(data.today_revenue) }}
                        </p>
                        <p class="text-muted-foreground mt-1 text-xs">
                            <span
                                :class="
                                    trendIsUp(data.today_revenue_trend)
                                        ? 'text-green-600'
                                        : 'text-destructive'
                                "
                                class="font-medium"
                            >
                                {{ trendText(data.today_revenue_trend) }}
                            </span>
                            vs yesterday
                        </p>
                    </CardContent>
                </Card>
                <Card class="min-w-0 overflow-hidden">
                    <CardContent class="p-5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-muted-foreground text-sm">
                                Today's Orders
                            </p>
                            <ShoppingCart
                                class="text-muted-foreground h-4 w-4"
                            />
                        </div>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatNumber(data.today_orders) }}
                        </p>
                        <p class="text-muted-foreground mt-1 text-xs">
                            <span
                                :class="
                                    trendIsUp(data.today_orders_trend)
                                        ? 'text-green-600'
                                        : 'text-destructive'
                                "
                                class="font-medium"
                            >
                                {{ trendText(data.today_orders_trend) }}
                            </span>
                            vs yesterday
                        </p>
                    </CardContent>
                </Card>
                <Card class="min-w-0 overflow-hidden">
                    <CardContent class="p-5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-muted-foreground text-sm">
                                Needs Attention
                            </p>
                            <TriangleAlert class="h-4 w-4 text-amber-500" />
                        </div>
                        <p
                            class="mt-2 text-2xl font-bold"
                            :class="
                                (data.count_needs_attention_orders ?? 0) > 0
                                    ? 'text-amber-600'
                                    : ''
                            "
                        >
                            {{
                                formatNumber(data.count_needs_attention_orders)
                            }}
                        </p>
                        <p class="text-muted-foreground mt-1 text-xs">
                            {{ formatNumber(data.count_pending_orders) }}
                            pending &middot;
                            {{ formatNumber(data.count_failed_orders) }} failed
                            today
                        </p>
                    </CardContent>
                </Card>
                <Card class="min-w-0 overflow-hidden">
                    <CardContent class="p-5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-muted-foreground text-sm">
                                Low Stock Items
                            </p>
                            <Package class="text-muted-foreground h-4 w-4" />
                        </div>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatNumber(data.count_low_stock_items) }}
                        </p>
                        <p class="text-muted-foreground mt-1 text-xs">
                            At or below threshold
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Performance chart -->
                <Card class="min-w-0 overflow-hidden lg:col-span-2">
                    <CardHeader
                        class="flex flex-row flex-wrap items-start justify-between gap-3 space-y-0"
                    >
                        <div class="min-w-0">
                            <CardTitle class="flex items-center gap-2">
                                <TrendingUp class="h-5 w-5 shrink-0" />
                                Performance
                            </CardTitle>
                            <p class="text-muted-foreground mt-1 text-xs">
                                {{ reportTitle }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <div
                                class="bg-muted inline-flex max-w-full flex-wrap rounded-md p-1"
                                role="group"
                                aria-label="Performance period"
                            >
                                <button
                                    v-for="option in quickReports"
                                    :key="option.value"
                                    type="button"
                                    class="rounded px-2.5 py-1.5 text-xs font-medium transition-colors sm:px-3 sm:text-sm"
                                    :class="
                                        selectedReport === option.value
                                            ? 'bg-background text-foreground shadow-sm'
                                            : 'text-muted-foreground hover:text-foreground'
                                    "
                                    @click="selectReport(option.value)"
                                >
                                    {{ option.label }}
                                </button>
                            </div>
                            <select
                                :value="String(selectedYear)"
                                class="border-input bg-background focus-visible:border-ring focus-visible:ring-ring/50 h-9 rounded-md border px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px]"
                                :class="
                                    selectedReport === 'year'
                                        ? 'border-primary font-semibold'
                                        : ''
                                "
                                aria-label="Performance year"
                                @change="changeYear"
                            >
                                <option
                                    v-for="yearOption in availableYears"
                                    :key="yearOption"
                                    :value="String(yearOption)"
                                >
                                    {{ yearOption }}
                                </option>
                            </select>
                        </div>
                    </CardHeader>
                    <CardContent class="min-w-0">
                        <div
                            class="mb-4 flex flex-wrap items-center gap-x-6 gap-y-1 text-sm"
                        >
                            <span class="text-muted-foreground">
                                Total
                                <strong class="text-foreground ml-1">
                                    {{ formatKes(salesChart.total) }}
                                </strong>
                            </span>
                            <span class="text-muted-foreground">
                                Orders
                                <strong class="text-foreground ml-1">
                                    {{ formatNumber(salesChart.orders) }}
                                </strong>
                            </span>
                            <span
                                v-if="Number(salesChart.orders) > 0"
                                class="text-muted-foreground"
                            >
                                Avg order
                                <strong class="text-foreground ml-1">
                                    {{
                                        formatKes(
                                            salesChart.average_order_value,
                                        )
                                    }}
                                </strong>
                            </span>
                        </div>
                        <div class="w-full max-w-full overflow-x-auto">
                            <div
                                class="flex h-56 items-end gap-2 sm:gap-3"
                                :class="
                                    salesData.length > 12
                                        ? 'min-w-[680px]'
                                        : 'min-w-[480px] sm:min-w-0'
                                "
                                role="img"
                                :aria-label="`${reportTitle} chart`"
                            >
                                <div
                                    v-for="bucket in salesData"
                                    :key="bucket.label"
                                    class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1"
                                >
                                    <span
                                        class="text-muted-foreground hidden text-[10px] sm:block"
                                        :class="
                                            salesData.length > 12
                                                ? 'hidden'
                                                : ''
                                        "
                                    >
                                        {{
                                            bucket.value > 0
                                                ? formatKes(bucket.value)
                                                : ''
                                        }}
                                    </span>
                                    <div
                                        class="bg-primary/80 w-full rounded-t transition-all"
                                        :style="{
                                            height: `${Math.max(
                                                (bucket.value / maxSale) * 100,
                                                bucket.value > 0 ? 4 : 0,
                                            )}%`,
                                        }"
                                        :title="`${bucket.label}: ${formatKes(bucket.value)}`"
                                    />
                                    <span
                                        class="text-muted-foreground text-xs"
                                        :class="
                                            salesData.length > 12
                                                ? 'text-[10px]'
                                                : ''
                                        "
                                    >
                                        {{ bucket.label }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Orders by location chart -->
                <Card class="min-w-0 overflow-hidden">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <MapPin class="h-5 w-5 shrink-0" />
                            Orders by location
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="min-w-0">
                        <div
                            v-if="locationChart.total > 0"
                            class="flex min-w-0 flex-col items-center gap-5 sm:flex-row"
                        >
                            <div
                                class="relative h-40 w-40 shrink-0 rounded-full"
                                :style="locationDonutStyle"
                            >
                                <div
                                    class="bg-card absolute inset-[22%] flex flex-col items-center justify-center rounded-full"
                                >
                                    <span class="text-lg font-bold">
                                        {{ formatNumber(locationChart.total) }}
                                    </span>
                                    <span
                                        class="text-muted-foreground text-[10px] tracking-wide uppercase"
                                    >
                                        orders
                                    </span>
                                </div>
                            </div>
                            <ul
                                class="max-h-52 w-full min-w-0 flex-1 space-y-2 overflow-y-auto pr-1"
                            >
                                <li
                                    v-for="location in locationChart.locations"
                                    :key="location.label"
                                    class="flex min-w-0 items-center justify-between gap-3 text-sm"
                                >
                                    <span
                                        class="flex min-w-0 items-center gap-2"
                                    >
                                        <span
                                            class="h-2.5 w-2.5 shrink-0 rounded-full"
                                            :style="{
                                                backgroundColor: location.color,
                                            }"
                                        ></span>
                                        <span class="truncate">
                                            {{ location.label }}
                                        </span>
                                    </span>
                                    <span
                                        class="text-muted-foreground shrink-0 text-xs font-medium"
                                    >
                                        {{ formatNumber(location.value) }}
                                        &middot;
                                        {{ location.percent.toFixed(0) }}%
                                    </span>
                                </li>
                            </ul>
                        </div>
                        <p
                            v-else
                            class="text-muted-foreground py-10 text-center text-sm"
                        >
                            No orders yet.
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Top products -->
                <Card class="min-w-0 overflow-hidden">
                    <CardHeader>
                        <CardTitle>Top products</CardTitle>
                    </CardHeader>
                    <CardContent class="min-w-0 space-y-3">
                        <div
                            v-for="(product, index) in data.top_products ?? []"
                            :key="`${product.name}-${index}`"
                            class="flex min-w-0 items-start justify-between gap-3 border-b pb-3 last:border-0 last:pb-0"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">
                                    {{ product.name }}
                                </p>
                                <p class="text-muted-foreground text-xs">
                                    {{ product.sold }} sold
                                </p>
                            </div>
                            <span class="shrink-0 text-sm font-semibold">
                                {{ formatKes(product.revenue) }}
                            </span>
                        </div>
                        <p
                            v-if="!(data.top_products ?? []).length"
                            class="text-muted-foreground text-sm"
                        >
                            No product sales yet.
                        </p>
                    </CardContent>
                </Card>

                <!-- Recent orders -->
                <Card class="min-w-0 overflow-hidden">
                    <CardHeader
                        class="flex-row items-center justify-between space-y-0"
                    >
                        <CardTitle>Recent orders</CardTitle>
                        <Button variant="outline" size="sm" as-child>
                            <Link href="/orders">View all</Link>
                        </Button>
                    </CardHeader>
                    <CardContent class="min-w-0 space-y-3">
                        <div
                            v-for="order in data.recent_orders ?? []"
                            :key="order.id"
                            class="flex min-w-0 flex-wrap items-center justify-between gap-2 border-b pb-3 last:border-0 last:pb-0"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ order.order_number }}
                                </p>
                                <p
                                    class="text-muted-foreground truncate text-xs"
                                >
                                    {{ order.customer }} &middot;
                                    {{ order.date }}
                                </p>
                            </div>
                            <div
                                class="flex shrink-0 items-center gap-3"
                            >
                                <Badge
                                    :variant="orderStatusVariant(order.status)"
                                >
                                    {{ order.status.replace(/_/g, ' ') }}
                                </Badge>
                                <span class="text-sm font-semibold">
                                    {{ formatKes(order.amount) }}
                                </span>
                            </div>
                        </div>
                        <p
                            v-if="!(data.recent_orders ?? []).length"
                            class="text-muted-foreground text-sm"
                        >
                            No orders yet.
                        </p>
                    </CardContent>
                </Card>
            </div>

            <Card class="min-w-0 overflow-hidden">
                <CardHeader>
                    <CardTitle>Store content</CardTitle>
                </CardHeader>
                <CardContent
                    class="grid min-w-0 grid-cols-1 gap-3 text-sm sm:grid-cols-2 xl:grid-cols-3"
                >
                    <Link
                        href="/blogs"
                        class="hover:bg-muted flex min-w-0 items-center justify-between gap-2 rounded-lg border p-3 transition-colors"
                    >
                        <span class="flex min-w-0 items-center gap-2">
                            <BookOpen class="h-4 w-4 shrink-0" />
                            <span class="truncate">Blogs</span>
                        </span>
                        <span class="shrink-0 font-semibold">
                            {{ data.count_blogs ?? 0 }}
                        </span>
                    </Link>
                    <Link
                        href="/blog-categories"
                        class="hover:bg-muted flex min-w-0 items-center justify-between gap-2 rounded-lg border p-3 transition-colors"
                    >
                        <span class="flex min-w-0 items-center gap-2">
                            <FolderTree class="h-4 w-4 shrink-0" />
                            <span class="truncate">Blog categories</span>
                        </span>
                        <span class="shrink-0 font-semibold">
                            {{ data.count_blog_categories ?? 0 }}
                        </span>
                    </Link>
                    <Link
                        href="/delivery-locations"
                        class="hover:bg-muted flex min-w-0 items-center justify-between gap-2 rounded-lg border p-3 transition-colors"
                    >
                        <span class="flex min-w-0 items-center gap-2">
                            <MapPin class="h-4 w-4 shrink-0" />
                            <span class="truncate">Delivery locations</span>
                        </span>
                        <span class="shrink-0 font-semibold">
                            {{ data.count_delivery_locations ?? 0 }}
                        </span>
                    </Link>
                    <Link
                        href="/delivery-areas"
                        class="hover:bg-muted flex min-w-0 items-center justify-between gap-2 rounded-lg border p-3 transition-colors"
                    >
                        <span class="flex min-w-0 items-center gap-2">
                            <Truck class="h-4 w-4 shrink-0" />
                            <span class="truncate">Delivery areas</span>
                        </span>
                        <span class="shrink-0 font-semibold">
                            {{ data.count_delivery_areas ?? 0 }}
                        </span>
                    </Link>
                    <Link
                        href="/product-categories"
                        class="hover:bg-muted flex min-w-0 items-center justify-between gap-2 rounded-lg border p-3 transition-colors"
                    >
                        <span class="flex min-w-0 items-center gap-2">
                            <Tags class="h-4 w-4 shrink-0" />
                            <span class="truncate">Product categories</span>
                        </span>
                        <span class="shrink-0 font-semibold">
                            {{ data.count_product_categories ?? 0 }}
                        </span>
                    </Link>
                </CardContent>
            </Card>

            <div class="min-w-0 space-y-3">
                <div>
                    <h2 class="text-lg font-semibold">Overall performance</h2>
                    <p class="text-muted-foreground text-sm">
                        Since you started
                    </p>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Card class="min-w-0 overflow-hidden">
                        <CardContent class="p-5">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <p class="text-muted-foreground text-sm">
                                    Gross sales
                                </p>
                                <Badge
                                    :variant="
                                        trendIsUp(data.gross_sales_trend)
                                            ? 'default'
                                            : 'destructive'
                                    "
                                >
                                    <ArrowUpRight
                                        v-if="trendIsUp(data.gross_sales_trend)"
                                        class="mr-1 h-3 w-3"
                                    />
                                    <ArrowDownRight
                                        v-else
                                        class="mr-1 h-3 w-3"
                                    />
                                    {{ trendText(data.gross_sales_trend) }}
                                </Badge>
                            </div>
                            <p class="mt-2 text-2xl font-bold">
                                {{ formatKes(data.gross_sales) }}
                            </p>
                            <p class="text-muted-foreground mt-1 text-xs">
                                All sales at full price
                            </p>
                        </CardContent>
                    </Card>
                    <Card class="min-w-0 overflow-hidden">
                        <CardContent class="p-5">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <p class="text-muted-foreground text-sm">
                                    Net sales
                                </p>
                                <Badge
                                    :variant="
                                        trendIsUp(data.net_sales_trend)
                                            ? 'default'
                                            : 'destructive'
                                    "
                                >
                                    {{ trendText(data.net_sales_trend) }}
                                </Badge>
                            </div>
                            <p class="mt-2 text-2xl font-bold">
                                {{ formatKes(data.net_sales) }}
                            </p>
                            <p class="text-muted-foreground mt-1 text-xs">
                                All sales minus discounts
                            </p>
                        </CardContent>
                    </Card>
                    <Card class="min-w-0 overflow-hidden">
                        <CardContent class="p-5">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <p class="text-muted-foreground text-sm">
                                    Cost of sales
                                </p>
                                <Ruler class="text-muted-foreground h-4 w-4" />
                            </div>
                            <p class="mt-2 text-2xl font-bold">
                                {{ formatKes(data.cost_of_sales) }}
                            </p>
                            <p class="text-muted-foreground mt-1 text-xs">
                                Buying cost of items sold
                            </p>
                        </CardContent>
                    </Card>
                    <Card class="min-w-0 overflow-hidden">
                        <CardContent class="p-5">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <p class="text-muted-foreground text-sm">
                                    Gross profit
                                </p>
                                <Badge
                                    :variant="
                                        trendIsUp(data.gross_profit_trend)
                                            ? 'default'
                                            : 'destructive'
                                    "
                                >
                                    {{ trendText(data.gross_profit_trend) }}
                                </Badge>
                            </div>
                            <p class="mt-2 text-2xl font-bold">
                                {{ formatKes(data.gross_profit) }}
                            </p>
                            <p class="text-muted-foreground mt-1 text-xs">
                                Net sales minus cost of sales &middot;
                                {{ profitMargin.toFixed(1) }}% margin
                            </p>
                        </CardContent>
                    </Card>
                    <Card class="min-w-0 overflow-hidden">
                        <CardContent class="p-5">
                            <div class="flex items-center justify-between">
                                <p class="text-muted-foreground text-sm">
                                    Orders
                                </p>
                                <ShoppingCart
                                    class="text-muted-foreground h-4 w-4"
                                />
                            </div>
                            <p class="mt-2 text-2xl font-bold">
                                {{ formatNumber(data.count_orders) }}
                            </p>
                            <p class="text-muted-foreground mt-1 text-xs">
                                <span
                                    :class="
                                        trendIsUp(data.order_trend)
                                            ? 'text-green-600'
                                            : 'text-destructive'
                                    "
                                >
                                    {{ trendText(data.order_trend) }}
                                </span>
                                vs last year
                            </p>
                        </CardContent>
                    </Card>
                    <Card class="min-w-0 overflow-hidden">
                        <CardContent class="p-5">
                            <div class="flex items-center justify-between">
                                <p class="text-muted-foreground text-sm">
                                    Products
                                </p>
                                <Package
                                    class="text-muted-foreground h-4 w-4"
                                />
                            </div>
                            <p class="mt-2 text-2xl font-bold">
                                {{ formatNumber(data.count_products) }}
                            </p>
                            <p class="text-muted-foreground mt-1 text-xs">
                                {{ data.count_product_categories ?? 0 }}
                                categories
                                <template
                                    v-if="
                                        (data.count_out_of_stock ?? 0) > 0 ||
                                        (data.count_low_stock ?? 0) > 0
                                    "
                                >
                                    &middot;
                                    <span class="text-destructive font-medium">
                                        {{ data.count_out_of_stock ?? 0 }} out
                                        of stock
                                    </span>
                                    <template
                                        v-if="(data.count_low_stock ?? 0) > 0"
                                    >
                                        &middot; {{ data.count_low_stock }} low
                                    </template>
                                </template>
                            </p>
                        </CardContent>
                    </Card>
                    <Card class="min-w-0 overflow-hidden">
                        <CardContent class="p-5">
                            <div class="flex items-center justify-between">
                                <p class="text-muted-foreground text-sm">
                                    Customers &amp; staff
                                </p>
                                <Users class="text-muted-foreground h-4 w-4" />
                            </div>
                            <p class="mt-2 text-2xl font-bold">
                                {{ formatNumber(data.count_users) }}
                            </p>
                            <p class="text-muted-foreground mt-1 text-xs">
                                {{ data.count_admins ?? 0 }} admins &middot;
                                {{ data.count_super_admins ?? 0 }} super admins
                            </p>
                        </CardContent>
                    </Card>
                    <Card class="min-w-0 overflow-hidden">
                        <CardContent class="p-5">
                            <div class="flex items-center justify-between">
                                <p class="text-muted-foreground text-sm">
                                    Contact messages
                                </p>
                                <MessageSquare
                                    class="text-muted-foreground h-4 w-4"
                                />
                            </div>
                            <p class="mt-2 text-2xl font-bold">
                                {{ formatNumber(data.count_messages) }}
                            </p>
                            <Link
                                href="/contact-messages"
                                class="text-primary mt-1 inline-block text-xs underline"
                            >
                                View messages
                            </Link>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </template>

        <!-- Cashier dashboard -->
        <template v-else-if="isCashier">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <Card class="min-w-0 overflow-hidden">
                    <CardContent class="p-5">
                        <p class="text-muted-foreground text-sm">Revenue</p>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatKes(data.revenue) }}
                        </p>
                    </CardContent>
                </Card>
                <Card class="min-w-0 overflow-hidden">
                    <CardContent class="p-5">
                        <p class="text-muted-foreground text-sm">Orders</p>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatNumber(data.orders) }}
                        </p>
                    </CardContent>
                </Card>
                <Card class="min-w-0 overflow-hidden">
                    <CardContent class="p-5">
                        <p class="text-muted-foreground text-sm">Units sold</p>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatNumber(data.units_sold) }}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card class="min-w-0 overflow-hidden lg:col-span-2">
                    <CardHeader
                        class="flex-row items-center justify-between space-y-0"
                    >
                        <CardTitle>Recent orders</CardTitle>
                        <Button variant="outline" size="sm" as-child>
                            <Link href="/orders">View all</Link>
                        </Button>
                    </CardHeader>
                    <CardContent class="min-w-0 space-y-3">
                        <div
                            v-for="order in data.recent_orders ?? []"
                            :key="order.id"
                            class="flex min-w-0 flex-wrap items-center justify-between gap-2 border-b pb-3 last:border-0 last:pb-0"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ order.order_number }}
                                </p>
                                <p
                                    class="text-muted-foreground truncate text-xs"
                                >
                                    {{ order.customer }} &middot;
                                    {{ order.date }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <Badge
                                    :variant="orderStatusVariant(order.status)"
                                >
                                    {{ order.status.replace(/_/g, ' ') }}
                                </Badge>
                                <span class="text-sm font-semibold">
                                    {{ formatKes(order.amount) }}
                                </span>
                            </div>
                        </div>
                        <p
                            v-if="!(data.recent_orders ?? []).length"
                            class="text-muted-foreground text-sm"
                        >
                            No orders in this period.
                        </p>
                    </CardContent>
                </Card>

                <Card class="min-w-0 overflow-hidden">
                    <CardHeader>
                        <CardTitle>Top products</CardTitle>
                    </CardHeader>
                    <CardContent class="min-w-0 space-y-3">
                        <div
                            v-for="(product, index) in data.top_products ?? []"
                            :key="`${product.name}-${index}`"
                            class="min-w-0 border-b pb-3 last:border-0 last:pb-0"
                        >
                            <p class="truncate text-sm font-medium">
                                {{ product.name }}
                            </p>
                            <p class="text-muted-foreground text-xs">
                                {{ product.sold }} sold &middot;
                                {{ formatKes(product.revenue) }}
                            </p>
                        </div>
                        <p
                            v-if="!(data.top_products ?? []).length"
                            class="text-muted-foreground text-sm"
                        >
                            No product sales yet.
                        </p>
                    </CardContent>
                </Card>
            </div>
        </template>

        <!-- Customer dashboard -->
        <template v-else>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <Card class="min-w-0 overflow-hidden">
                    <CardContent class="p-5">
                        <p class="text-muted-foreground text-sm">Orders</p>
                        <p class="mt-2 text-2xl font-bold">
                            {{ customerOrders.length }}
                        </p>
                        <Link
                            href="/users-orders"
                            class="text-primary mt-1 inline-block text-xs underline"
                        >
                            View all orders
                        </Link>
                    </CardContent>
                </Card>
                <Card class="min-w-0 overflow-hidden">
                    <CardContent class="p-5">
                        <p class="text-muted-foreground text-sm">Paid</p>
                        <p class="mt-2 text-2xl font-bold">
                            {{ data.count_paid ?? 0 }}
                        </p>
                    </CardContent>
                </Card>
                <Card class="min-w-0 overflow-hidden">
                    <CardContent class="p-5">
                        <p class="text-muted-foreground text-sm">
                            Unpaid / pending
                        </p>
                        <p class="mt-2 text-2xl font-bold">
                            {{ data.count_unpaid ?? 0 }}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card class="min-w-0 overflow-hidden lg:col-span-2">
                    <CardHeader
                        class="flex-row items-center justify-between space-y-0"
                    >
                        <CardTitle>Your recent orders</CardTitle>
                        <Button variant="outline" size="sm" as-child>
                            <Link href="/users-orders">View all</Link>
                        </Button>
                    </CardHeader>
                    <CardContent class="min-w-0 space-y-4">
                        <div
                            v-for="order in customerOrders"
                            :key="order.id"
                            class="min-w-0 border-b pb-4 last:border-0 last:pb-0"
                        >
                            <div
                                class="flex min-w-0 flex-wrap items-center justify-between gap-2"
                            >
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold">
                                        {{ order.order_number }}
                                    </p>
                                    <p class="text-muted-foreground text-xs">
                                        {{ formatDate(order.created_at) }}
                                    </p>
                                </div>
                                <div
                                    class="flex shrink-0 items-center gap-2"
                                >
                                    <Badge
                                        :variant="
                                            customerOrderStatus(order) ===
                                            'paid'
                                                ? 'default'
                                                : customerOrderStatus(order) ===
                                                    'failed'
                                                  ? 'destructive'
                                                  : 'secondary'
                                        "
                                    >
                                        {{
                                            customerOrderStatus(order).replace(
                                                /_/g,
                                                ' ',
                                            )
                                        }}
                                    </Badge>
                                    <span class="text-sm font-semibold">
                                        {{ formatKes(order.total_amount) }}
                                    </span>
                                </div>
                            </div>
                            <ul
                                v-if="order.order_items?.length"
                                class="text-muted-foreground mt-2 min-w-0 space-y-1 text-xs"
                            >
                                <li
                                    v-for="item in order.order_items"
                                    :key="item.id"
                                    class="break-words"
                                >
                                    {{ item.title }} &times; {{ item.quantity }}
                                </li>
                            </ul>
                        </div>
                        <p
                            v-if="customerOrders.length === 0"
                            class="text-muted-foreground text-sm"
                        >
                            You have not placed any orders yet.
                        </p>
                    </CardContent>
                </Card>

                <Card class="min-w-0 overflow-hidden">
                    <CardHeader
                        class="flex-row items-center justify-between space-y-0"
                    >
                        <CardTitle>Your reviews</CardTitle>
                        <Button variant="outline" size="sm" as-child>
                            <Link href="/users-reviews">View all</Link>
                        </Button>
                    </CardHeader>
                    <CardContent class="min-w-0 space-y-4">
                        <div
                            v-for="review in data.reviews ?? []"
                            :key="review.id"
                            class="min-w-0 border-b pb-4 last:border-0 last:pb-0"
                        >
                            <div
                                class="flex min-w-0 items-center justify-between gap-2"
                            >
                                <p class="min-w-0 truncate text-sm font-medium">
                                    {{
                                        review.product?.title ||
                                        'Deleted product'
                                    }}
                                </p>
                                <span
                                    class="flex shrink-0 items-center gap-1 text-xs"
                                >
                                    <Star
                                        class="h-3.5 w-3.5 fill-amber-400 text-amber-400"
                                    />
                                    {{ review.rating }}
                                </span>
                            </div>
                            <p
                                class="text-muted-foreground mt-1 line-clamp-2 text-xs break-words"
                            >
                                {{ review.review }}
                            </p>
                        </div>
                        <p
                            v-if="!(data.reviews ?? []).length"
                            class="text-muted-foreground text-sm"
                        >
                            You have not reviewed any products yet.
                        </p>
                    </CardContent>
                </Card>
            </div>
        </template>
    </div>
</template>