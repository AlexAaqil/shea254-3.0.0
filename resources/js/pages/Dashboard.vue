<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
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
    Truck,
    Users,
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
    gross_sales?: number;
    net_sales?: number;
    cost_of_sales?: number;
    gross_profit?: number;
    sales_data?: number[];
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
    dashboard: DashboardData & {
        orders?: Order[] | number;
    };
}>();

const data = computed(() => props.dashboard);
const isAdmin = computed(() => props.variant === 'admin');
const isCashier = computed(() => props.variant === 'cashier');
const isCustomer = computed(() => props.variant === 'user');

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

const salesData = computed(() =>
    monthLabels.map((label, index) => ({
        label,
        value: Number(props.dashboard.sales_data?.[index] ?? 0),
    })),
);

const maxSale = computed(() =>
    Math.max(...salesData.value.map((item) => item.value), 1),
);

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

const trendText = (value: number | undefined): string => {
    const amount = Number(value ?? 0);
    return `${amount >= 0 ? '+' : ''}${amount.toFixed(1)}%`;
};

const trendIsUp = (value: number | undefined): boolean =>
    Number(value ?? 0) >= 0;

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

    <div class="space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Dashboard</h1>
                <p class="text-muted-foreground text-sm">
                    <template v-if="isAdmin">
                        Store performance overview
                    </template>
                    <template v-else-if="isCashier">
                        Sales overview for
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
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Card>
                    <CardContent class="p-5">
                        <div class="flex items-center justify-between gap-2">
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
                                <ArrowDownRight v-else class="mr-1 h-3 w-3" />
                                {{ trendText(data.gross_sales_trend) }}
                            </Badge>
                        </div>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatKes(data.gross_sales) }}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-5">
                        <div class="flex items-center justify-between gap-2">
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
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-muted-foreground text-sm">
                                Cost of sales
                            </p>
                            <Ruler class="text-muted-foreground h-4 w-4" />
                        </div>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatKes(data.cost_of_sales) }}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-5">
                        <div class="flex items-center justify-between gap-2">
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
                    </CardContent>
                </Card>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Card>
                    <CardContent class="p-5">
                        <div class="flex items-center justify-between">
                            <p class="text-muted-foreground text-sm">Orders</p>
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
                <Card>
                    <CardContent class="p-5">
                        <div class="flex items-center justify-between">
                            <p class="text-muted-foreground text-sm">
                                Products
                            </p>
                            <Package class="text-muted-foreground h-4 w-4" />
                        </div>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatNumber(data.count_products) }}
                        </p>
                        <p class="text-muted-foreground mt-1 text-xs">
                            {{ data.count_product_categories ?? 0 }}
                            categories
                        </p>
                    </CardContent>
                </Card>
                <Card>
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
                <Card>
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

            <div class="grid gap-6 lg:grid-cols-3">
                <Card class="lg:col-span-2">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <TrendingUp class="h-5 w-5" />
                            Monthly sales ({{ new Date().getFullYear() }})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div
                            class="flex h-56 items-end gap-2 sm:gap-3"
                            role="img"
                            aria-label="Monthly sales chart"
                        >
                            <div
                                v-for="month in salesData"
                                :key="month.label"
                                class="flex h-full flex-1 flex-col items-center justify-end gap-1"
                            >
                                <span
                                    class="text-muted-foreground hidden text-[10px] sm:block"
                                >
                                    {{
                                        month.value > 0
                                            ? formatKes(month.value)
                                            : ''
                                    }}
                                </span>
                                <div
                                    class="bg-primary/80 w-full rounded-t transition-all"
                                    :style="{
                                        height: `${Math.max(
                                            (month.value / maxSale) * 100,
                                            month.value > 0 ? 4 : 0,
                                        )}%`,
                                    }"
                                    :title="`${month.label}: ${formatKes(month.value)}`"
                                />
                                <span class="text-muted-foreground text-xs">
                                    {{ month.label }}
                                </span>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Top products</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div
                            v-for="(product, index) in data.top_products ?? []"
                            :key="`${product.name}-${index}`"
                            class="flex items-start justify-between gap-3 border-b pb-3 last:border-0 last:pb-0"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ product.name }}
                                </p>
                                <p class="text-muted-foreground text-xs">
                                    {{ product.sold }} sold
                                </p>
                            </div>
                            <span class="text-sm font-semibold">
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
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <Card class="lg:col-span-2">
                    <CardHeader
                        class="flex-row items-center justify-between space-y-0"
                    >
                        <CardTitle>Recent orders</CardTitle>
                        <Button variant="outline" size="sm" as-child>
                            <Link href="/orders">View all</Link>
                        </Button>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div
                            v-for="order in data.recent_orders ?? []"
                            :key="order.id"
                            class="flex flex-wrap items-center justify-between gap-2 border-b pb-3 last:border-0 last:pb-0"
                        >
                            <div>
                                <p class="text-sm font-medium">
                                    {{ order.order_number }}
                                </p>
                                <p class="text-muted-foreground text-xs">
                                    {{ order.customer }} &middot;
                                    {{ order.date }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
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

                <Card>
                    <CardHeader>
                        <CardTitle>Store content</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3 text-sm">
                        <Link
                            href="/blogs"
                            class="hover:bg-muted flex items-center justify-between rounded-lg border p-3 transition-colors"
                        >
                            <span class="flex items-center gap-2">
                                <BookOpen class="h-4 w-4" />
                                Blogs
                            </span>
                            <span class="font-semibold">
                                {{ data.count_blogs ?? 0 }}
                            </span>
                        </Link>
                        <Link
                            href="/blog-categories"
                            class="hover:bg-muted flex items-center justify-between rounded-lg border p-3 transition-colors"
                        >
                            <span class="flex items-center gap-2">
                                <FolderTree class="h-4 w-4" />
                                Blog categories
                            </span>
                            <span class="font-semibold">
                                {{ data.count_blog_categories ?? 0 }}
                            </span>
                        </Link>
                        <Link
                            href="/delivery-locations"
                            class="hover:bg-muted flex items-center justify-between rounded-lg border p-3 transition-colors"
                        >
                            <span class="flex items-center gap-2">
                                <MapPin class="h-4 w-4" />
                                Delivery locations
                            </span>
                            <span class="font-semibold">
                                {{ data.count_delivery_locations ?? 0 }}
                            </span>
                        </Link>
                        <Link
                            href="/delivery-areas"
                            class="hover:bg-muted flex items-center justify-between rounded-lg border p-3 transition-colors"
                        >
                            <span class="flex items-center gap-2">
                                <Truck class="h-4 w-4" />
                                Delivery areas
                            </span>
                            <span class="font-semibold">
                                {{ data.count_delivery_areas ?? 0 }}
                            </span>
                        </Link>
                        <Link
                            href="/product-categories"
                            class="hover:bg-muted flex items-center justify-between rounded-lg border p-3 transition-colors"
                        >
                            <span class="flex items-center gap-2">
                                <Tags class="h-4 w-4" />
                                Product categories
                            </span>
                            <span class="font-semibold">
                                {{ data.count_product_categories ?? 0 }}
                            </span>
                        </Link>
                    </CardContent>
                </Card>
            </div>
        </template>

        <!-- Cashier dashboard -->
        <template v-else-if="isCashier">
            <div class="grid gap-4 sm:grid-cols-3">
                <Card>
                    <CardContent class="p-5">
                        <p class="text-muted-foreground text-sm">Revenue</p>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatKes(data.revenue) }}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-5">
                        <p class="text-muted-foreground text-sm">Orders</p>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatNumber(data.orders) }}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-5">
                        <p class="text-muted-foreground text-sm">Units sold</p>
                        <p class="mt-2 text-2xl font-bold">
                            {{ formatNumber(data.units_sold) }}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <Card class="lg:col-span-2">
                    <CardHeader
                        class="flex-row items-center justify-between space-y-0"
                    >
                        <CardTitle>Recent orders</CardTitle>
                        <Button variant="outline" size="sm" as-child>
                            <Link href="/orders">View all</Link>
                        </Button>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div
                            v-for="order in data.recent_orders ?? []"
                            :key="order.id"
                            class="flex flex-wrap items-center justify-between gap-2 border-b pb-3 last:border-0 last:pb-0"
                        >
                            <div>
                                <p class="text-sm font-medium">
                                    {{ order.order_number }}
                                </p>
                                <p class="text-muted-foreground text-xs">
                                    {{ order.customer }} &middot;
                                    {{ order.date }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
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

                <Card>
                    <CardHeader>
                        <CardTitle>Top products</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div
                            v-for="(product, index) in data.top_products ?? []"
                            :key="`${product.name}-${index}`"
                            class="border-b pb-3 last:border-0 last:pb-0"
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
            <div class="grid gap-4 sm:grid-cols-3">
                <Card>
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
                <Card>
                    <CardContent class="p-5">
                        <p class="text-muted-foreground text-sm">Paid</p>
                        <p class="mt-2 text-2xl font-bold">
                            {{ data.count_paid ?? 0 }}
                        </p>
                    </CardContent>
                </Card>
                <Card>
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

            <div class="grid gap-6 lg:grid-cols-3">
                <Card class="lg:col-span-2">
                    <CardHeader
                        class="flex-row items-center justify-between space-y-0"
                    >
                        <CardTitle>Your recent orders</CardTitle>
                        <Button variant="outline" size="sm" as-child>
                            <Link href="/users-orders">View all</Link>
                        </Button>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div
                            v-for="order in customerOrders"
                            :key="order.id"
                            class="border-b pb-4 last:border-0 last:pb-0"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <div>
                                    <p class="text-sm font-semibold">
                                        {{ order.order_number }}
                                    </p>
                                    <p class="text-muted-foreground text-xs">
                                        {{ formatDate(order.created_at) }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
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
                                class="text-muted-foreground mt-2 space-y-1 text-xs"
                            >
                                <li
                                    v-for="item in order.order_items"
                                    :key="item.id"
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

                <Card>
                    <CardHeader
                        class="flex-row items-center justify-between space-y-0"
                    >
                        <CardTitle>Your reviews</CardTitle>
                        <Button variant="outline" size="sm" as-child>
                            <Link href="/users-reviews">View all</Link>
                        </Button>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div
                            v-for="review in data.reviews ?? []"
                            :key="review.id"
                            class="border-b pb-4 last:border-0 last:pb-0"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <p class="truncate text-sm font-medium">
                                    {{
                                        review.product?.title ||
                                        'Deleted product'
                                    }}
                                </p>
                                <span class="flex items-center gap-1 text-xs">
                                    <Star
                                        class="h-3.5 w-3.5 fill-amber-400 text-amber-400"
                                    />
                                    {{ review.rating }}
                                </span>
                            </div>
                            <p
                                class="text-muted-foreground mt-1 line-clamp-2 text-xs"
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
