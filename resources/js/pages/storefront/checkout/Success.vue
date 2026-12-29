<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, Clock, XCircle } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { formatDate, formatKes } from '@/lib/format';
import type { Order } from '@/types/models';

const props = defineProps<{
    order_number: string;
    order: Order;
    payment_method?: string | null;
}>();

const paymentStatus = computed(() => props.order.payment?.status ?? 'pending');
const isPaid = computed(
    () => paymentStatus.value === 'paid' || props.order.status === 'paid',
);
const isFailed = computed(
    () => paymentStatus.value === 'failed' || props.order.status === 'failed',
);

const delivery = computed(() => props.order.order_delivery);
const items = computed(() => props.order.order_items ?? []);
</script>

<template>
    <Head title="Order confirmation" />

    <div class="mx-auto max-w-3xl px-4 py-12 lg:px-8">
        <Card>
            <CardContent class="space-y-6 p-8">
                <div class="text-center">
                    <div
                        v-if="isPaid"
                        class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-green-600"
                    >
                        <CheckCircle2 class="h-9 w-9" />
                    </div>
                    <div
                        v-else-if="isFailed"
                        class="bg-destructive/10 text-destructive mx-auto flex h-16 w-16 items-center justify-center rounded-full"
                    >
                        <XCircle class="h-9 w-9" />
                    </div>
                    <div
                        v-else
                        class="bg-primary/10 text-primary mx-auto flex h-16 w-16 items-center justify-center rounded-full"
                    >
                        <Clock class="h-9 w-9" />
                    </div>

                    <h1 class="mt-4 text-2xl font-bold">
                        <template v-if="isPaid">
                            Thank you for your order!
                        </template>
                        <template v-else-if="isFailed">
                            Payment failed
                        </template>
                        <template v-else> Order received </template>
                    </h1>
                    <p class="text-muted-foreground mt-2">
                        Order
                        <span class="text-foreground font-semibold">
                            {{ order_number }}
                        </span>
                        <template v-if="order.created_at">
                            &middot; {{ formatDate(order.created_at) }}
                        </template>
                    </p>
                    <div class="mt-3 flex justify-center gap-2">
                        <Badge
                            :variant="
                                isPaid
                                    ? 'default'
                                    : isFailed
                                      ? 'destructive'
                                      : 'secondary'
                            "
                        >
                            Payment: {{ paymentStatus }}
                        </Badge>
                        <Badge variant="outline">
                            {{
                                (
                                    payment_method ||
                                    order.payment_method ||
                                    ''
                                ).toUpperCase()
                            }}
                        </Badge>
                    </div>
                    <p
                        v-if="!isPaid && !isFailed"
                        class="text-muted-foreground mt-3 text-sm"
                    >
                        We are waiting for your payment provider to confirm this
                        order.
                    </p>
                </div>

                <Separator />

                <div>
                    <h2 class="mb-3 font-semibold">Items</h2>
                    <ul class="space-y-2 text-sm">
                        <li
                            v-for="item in items"
                            :key="item.id"
                            class="flex justify-between gap-4"
                        >
                            <span>
                                {{ item.title }}
                                <span class="text-muted-foreground">
                                    &times; {{ item.quantity }}
                                </span>
                            </span>
                            <span class="font-medium">
                                {{
                                    formatKes(
                                        Number(item.selling_price ?? 0) *
                                            item.quantity,
                                    )
                                }}
                            </span>
                        </li>
                    </ul>
                </div>

                <Separator />

                <div class="space-y-2 text-sm">
                    <div class="flex justify-between font-semibold">
                        <span>Total</span>
                        <span>{{ formatKes(order.total_amount) }}</span>
                    </div>
                    <div
                        v-if="Number(order.amount_paid ?? 0) > 0"
                        class="text-muted-foreground flex justify-between"
                    >
                        <span>Amount paid</span>
                        <span>{{ formatKes(order.amount_paid) }}</span>
                    </div>
                </div>

                <div
                    v-if="delivery"
                    class="bg-muted/50 rounded-lg border p-4 text-sm"
                >
                    <h2 class="mb-2 font-semibold">Delivery details</h2>
                    <p>{{ delivery.full_name }}</p>
                    <p class="text-muted-foreground">
                        {{ delivery.phone_number }} &middot;
                        {{ delivery.email }}
                    </p>
                    <p class="text-muted-foreground mt-1">
                        {{ delivery.location }} &middot; {{ delivery.area }}
                    </p>
                    <p class="text-muted-foreground">{{ delivery.address }}</p>
                    <p
                        v-if="delivery.additional_information"
                        class="text-muted-foreground mt-1"
                    >
                        {{ delivery.additional_information }}
                    </p>
                </div>

                <div class="flex flex-wrap justify-center gap-3">
                    <Button as-child>
                        <Link href="/shop">Continue shopping</Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link href="/users-orders">View my orders</Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
