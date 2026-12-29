<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { AlertTriangle, Pencil, RefreshCw, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useDebounceFn } from '@vueuse/core';
import DeleteConfirmation from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDate, formatKes } from '@/lib/format';
import { getPaginationMeta } from '@/lib/pagination';
import type { Order, Paginated } from '@/types/models';

const props = defineProps<{
    orders: Paginated<Order>;
    orders_without_delivery: Order[];
    filters: { search?: string };
    count_orders: number;
    count_unpaid_orders: number;
    count_undelivered_orders: number;
    count_invalid_orders: number;
}>();

const search = ref(props.filters.search ?? '');
const meta = computed(() => getPaginationMeta(props.orders));

const debouncedSearch = useDebounceFn((value: string) => {
    router.get(
        '/orders',
        { search: value || undefined },
        { preserveState: true, replace: true },
    );
}, 350);

watch(search, (value) => debouncedSearch(value));

const retryPayment = (order: Order) => {
    router.post(
        `/orders/${order.id}/retry-payment`,
        {},
        { preserveScroll: true },
    );
};

const statusBadgeClass = (status?: string | null) => {
    const normalized = (status ?? '').toLowerCase();

    if (
        ['paid', 'success', 'completed', 'processed', 'delivered'].includes(
            normalized,
        )
    ) {
        return 'border-transparent bg-green-100 text-green-800 dark:bg-green-500/15 dark:text-green-400';
    }

    if (
        [
            'failed',
            'cancelled',
            'canceled',
            'declined',
            'rejected',
            'error',
        ].includes(normalized)
    ) {
        return 'border-transparent bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-400';
    }

    if (
        [
            'pending',
            'payment_pending',
            'processing',
            'awaiting',
            'unpaid',
        ].includes(normalized)
    ) {
        return 'border-transparent bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-400';
    }

    return 'border-transparent bg-muted text-muted-foreground';
};

const paymentLabel = (order: Order) => order.payment?.status ?? 'unpaid';
</script>

<template>
    <Head title="Orders" />

    <div class="space-y-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-bold">Orders</h1>
            <p class="text-muted-foreground text-sm">
                Manage customer orders, payments and deliveries
            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardContent class="p-4">
                    <p class="text-muted-foreground text-xs">Total orders</p>
                    <p class="text-2xl font-bold">{{ count_orders }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="p-4">
                    <p class="text-muted-foreground text-xs">Unpaid</p>
                    <p class="text-2xl font-bold">{{ count_unpaid_orders }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="p-4">
                    <p class="text-muted-foreground text-xs">Undelivered</p>
                    <p class="text-2xl font-bold">
                        {{ count_undelivered_orders }}
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="p-4">
                    <p class="text-muted-foreground text-xs">
                        Missing delivery info
                    </p>
                    <p class="text-2xl font-bold">{{ count_invalid_orders }}</p>
                </CardContent>
            </Card>
        </div>

        <Card v-if="orders_without_delivery.length">
            <CardContent class="space-y-3 p-4">
                <div class="flex items-center gap-2 font-medium">
                    <AlertTriangle class="h-4 w-4 text-amber-500" />
                    Orders without delivery information
                </div>
                <ul class="space-y-2 text-sm">
                    <li
                        v-for="order in orders_without_delivery"
                        :key="order.id"
                        class="flex flex-wrap items-center justify-between gap-2 border-t pt-2"
                    >
                        <span>
                            {{ order.order_number }} &middot;
                            {{ formatKes(order.total_amount) }} &middot;
                            {{ formatDate(order.created_at) }}
                        </span>
                        <Button variant="outline" size="sm" as-child>
                            <Link :href="`/orders/${order.id}/edit`">
                                Open order
                            </Link>
                        </Button>
                    </li>
                </ul>
            </CardContent>
        </Card>

        <Input
            v-model="search"
            type="search"
            placeholder="Search order number, name, email or phone..."
            class="max-w-sm"
        />

        <div class="border-border bg-card overflow-x-auto rounded-xl border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Order</TableHead>
                        <TableHead>Customer</TableHead>
                        <TableHead>Total</TableHead>
                        <TableHead>Payment</TableHead>
                        <TableHead>Delivery</TableHead>
                        <TableHead>Date</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="order in orders.data" :key="order.id">
                        <TableCell class="font-medium">
                            {{ order.order_number }}
                        </TableCell>
                        <TableCell>
                            <p>{{ order.order_delivery?.full_name || '-' }}</p>
                            <p class="text-muted-foreground text-xs">
                                {{ order.order_delivery?.phone_number }}
                            </p>
                        </TableCell>
                        <TableCell>
                            {{ formatKes(order.total_amount) }}
                        </TableCell>
                        <TableCell>
                            <div class="flex flex-col items-start gap-1">
                                <Badge
                                    variant="outline"
                                    :class="
                                        statusBadgeClass(order.payment?.status)
                                    "
                                >
                                    {{ paymentLabel(order) }}
                                </Badge>
                                <span
                                    v-if="order.payment_method"
                                    class="text-muted-foreground text-xs uppercase"
                                >
                                    {{ order.payment_method }}
                                </span>
                            </div>
                        </TableCell>
                        <TableCell class="max-w-[220px]">
                            <Badge
                                variant="outline"
                                :class="
                                    statusBadgeClass(
                                        order.order_delivery?.delivery_status,
                                    )
                                "
                            >
                                {{
                                    order.order_delivery?.delivery_status ||
                                    'none'
                                }}
                            </Badge>
                            <p
                                v-if="order.order_delivery"
                                class="text-muted-foreground mt-1 truncate text-xs"
                                :title="`${order.order_delivery.location} / ${order.order_delivery.area}`"
                            >
                                {{ order.order_delivery.location }} /
                                {{ order.order_delivery.area }}
                            </p>
                        </TableCell>
                        <TableCell class="text-sm">
                            {{ formatDate(order.created_at) }}
                        </TableCell>
                        <TableCell>
                            <div class="flex justify-end gap-1">
                                <Button
                                    v-if="order.payment?.status !== 'paid'"
                                    variant="ghost"
                                    size="icon"
                                    title="Retry STK push"
                                    @click="retryPayment(order)"
                                >
                                    <RefreshCw class="h-4 w-4" />
                                </Button>
                                <Button variant="ghost" size="icon" as-child>
                                    <Link
                                        :href="`/orders/${order.id}/edit`"
                                        title="Edit"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <DeleteConfirmation
                                    :url="`/orders/${order.id}`"
                                    title="Delete order?"
                                    :description="`This will permanently delete order ${order.order_number}.`"
                                    confirm-text="Delete"
                                >
                                    <template #trigger>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive"
                                            title="Delete"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </template>
                                </DeleteConfirmation>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="orders.data.length === 0">
                        <TableCell
                            colspan="7"
                            class="text-muted-foreground py-8 text-center"
                        >
                            No orders found.
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Pagination :meta="meta" />
    </div>
</template>
