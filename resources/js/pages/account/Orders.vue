<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ShoppingBag } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDate, formatKes } from '@/lib/format';
import type { Order } from '@/types/models';

const props = defineProps<{
    orders: Order[];
    count_paid: number;
    count_unpaid: number;
    count_orders: number;
}>();

const statusVariant = (order: Order) => {
    const status = order.payment?.status;

    if (status === 'paid' || order.status === 'paid') {
        return 'default';
    }

    if (status === 'failed' || order.status === 'failed') {
        return 'destructive';
    }

    return 'secondary';
};

const statusLabel = (order: Order) => {
    const status = order.payment?.status ?? order.status ?? 'pending';
    return status.replace(/_/g, ' ');
};

const orders = computed(() => props.orders ?? []);
</script>

<template>
    <Head title="My Orders" />

    <div class="mx-auto max-w-5xl px-4 py-10 lg:px-8">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">My orders</h1>
                <p class="text-muted-foreground mt-1">
                    {{ count_orders }} orders &middot; {{ count_paid }} paid
                    &middot; {{ count_unpaid }} unpaid
                </p>
            </div>
            <Button variant="outline" as-child>
                <Link href="/shop">Continue shopping</Link>
            </Button>
        </div>

        <div
            v-if="orders.length === 0"
            class="border-border flex flex-col items-center rounded-xl border border-dashed p-12 text-center"
        >
            <ShoppingBag class="text-muted-foreground mb-4 h-12 w-12" />
            <h2 class="text-xl font-semibold">No orders yet</h2>
            <p class="text-muted-foreground mt-2">
                When you place an order it will appear here.
            </p>
            <Button class="mt-6" as-child>
                <Link href="/shop">Start shopping</Link>
            </Button>
        </div>

        <div v-else class="space-y-4">
            <Card v-for="order in orders" :key="order.id">
                <CardContent class="space-y-4 p-5">
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div>
                            <p class="font-semibold">
                                Order {{ order.order_number }}
                            </p>
                            <p class="text-muted-foreground text-sm">
                                {{ formatDate(order.created_at) }}
                                <template v-if="order.payment_method">
                                    &middot;
                                    {{ order.payment_method.toUpperCase() }}
                                </template>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <Badge :variant="statusVariant(order)">
                                {{ statusLabel(order) }}
                            </Badge>
                            <span class="font-semibold">
                                {{ formatKes(order.total_amount) }}
                            </span>
                        </div>
                    </div>

                    <ul
                        v-if="order.order_items?.length"
                        class="text-muted-foreground space-y-1 border-t pt-3 text-sm"
                    >
                        <li
                            v-for="item in order.order_items"
                            :key="item.id"
                            class="flex justify-between gap-4"
                        >
                            <span class="text-foreground">
                                {{ item.title }}
                                <span class="text-muted-foreground">
                                    &times; {{ item.quantity }}
                                </span>
                            </span>
                            <span>
                                {{
                                    formatKes(
                                        Number(item.selling_price ?? 0) *
                                            item.quantity,
                                    )
                                }}
                            </span>
                        </li>
                    </ul>

                    <div
                        v-if="order.order_delivery"
                        class="text-muted-foreground border-t pt-3 text-sm"
                    >
                        <p>
                            {{ order.order_delivery.full_name }} &middot;
                            {{ order.order_delivery.phone_number }}
                        </p>
                        <p>
                            {{ order.order_delivery.location }} &middot;
                            {{ order.order_delivery.area }} &middot;
                            {{ order.order_delivery.address }}
                        </p>
                        <p class="mt-1">
                            Delivery status:
                            <span
                                class="text-foreground font-medium capitalize"
                            >
                                {{
                                    order.order_delivery.delivery_status ||
                                    'pending'
                                }}
                            </span>
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
