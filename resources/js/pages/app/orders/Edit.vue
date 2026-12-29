<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, RefreshCw } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatKes } from '@/lib/format';
import type { Order } from '@/types/models';

const props = defineProps<{
    order: Order;
}>();

const form = useForm({
    additional_information:
        props.order.order_delivery?.additional_information ?? '',
    delivery_status: props.order.order_delivery?.delivery_status ?? 'pending',
});

const submit = () => {
    form.put(`/orders/${props.order.id}`);
};

const retryPayment = () => {
    router.post(
        `/orders/${props.order.id}/retry-payment`,
        {},
        { preserveScroll: true },
    );
};
</script>

<template>
    <Head :title="`Order ${order.order_number}`" />

    <div class="space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <Link
                    href="/orders"
                    class="text-muted-foreground hover:text-foreground mb-2 inline-flex items-center gap-1 text-sm"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Back to orders
                </Link>
                <h1 class="text-2xl font-bold">
                    Order {{ order.order_number }}
                </h1>
                <p class="text-muted-foreground text-sm">
                    Placed {{ formatDate(order.created_at) }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Badge
                    :variant="
                        order.status === 'paid'
                            ? 'default'
                            : order.status === 'failed'
                              ? 'destructive'
                              : 'secondary'
                    "
                >
                    {{ order.status.replace(/_/g, ' ') }}
                </Badge>
                <Badge variant="outline">
                    Payment: {{ order.payment?.status ?? 'unpaid' }}
                </Badge>
                <Button
                    v-if="order.payment?.status !== 'paid'"
                    variant="outline"
                    size="sm"
                    @click="retryPayment"
                >
                    <RefreshCw class="h-4 w-4" />
                    Retry STK push
                </Button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Items</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ul class="space-y-3 text-sm">
                            <li
                                v-for="item in order.order_items ?? []"
                                :key="item.id"
                                class="flex items-start justify-between gap-4 border-b pb-3 last:border-0 last:pb-0"
                            >
                                <div>
                                    <p class="font-medium">
                                        {{ item.product?.title || item.title }}
                                    </p>
                                    <p class="text-muted-foreground text-xs">
                                        {{ item.quantity }} &times;
                                        {{ formatKes(item.selling_price) }}
                                    </p>
                                </div>
                                <span class="font-medium">
                                    {{
                                        formatKes(
                                            Number(item.selling_price ?? 0) *
                                                item.quantity,
                                        )
                                    }}
                                </span>
                            </li>
                            <li
                                v-if="!order.order_items?.length"
                                class="text-muted-foreground"
                            >
                                No items recorded.
                            </li>
                        </ul>
                        <div
                            class="mt-4 flex justify-between border-t pt-4 font-semibold"
                        >
                            <span>Total</span>
                            <span>{{ formatKes(order.total_amount) }}</span>
                        </div>
                    </CardContent>
                </Card>

                <Card v-if="order.order_delivery">
                    <CardHeader>
                        <CardTitle>Customer &amp; delivery</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-1 text-sm">
                        <p class="font-medium">
                            {{ order.order_delivery.full_name }}
                        </p>
                        <p class="text-muted-foreground">
                            {{ order.order_delivery.email }} &middot;
                            {{ order.order_delivery.phone_number }}
                        </p>
                        <p class="text-muted-foreground">
                            {{ order.order_delivery.location }} &middot;
                            {{ order.order_delivery.area }}
                        </p>
                        <p class="text-muted-foreground">
                            {{ order.order_delivery.address }}
                        </p>
                        <p
                            v-if="order.order_delivery.additional_information"
                            class="text-muted-foreground"
                        >
                            Notes:
                            {{ order.order_delivery.additional_information }}
                        </p>
                    </CardContent>
                </Card>

                <Card v-else>
                    <CardHeader>
                        <CardTitle>Customer &amp; delivery</CardTitle>
                    </CardHeader>
                    <CardContent class="text-muted-foreground text-sm">
                        No delivery information was recorded for this order.
                    </CardContent>
                </Card>

                <Card v-if="order.order_delivery">
                    <CardHeader>
                        <CardTitle>Update order</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form class="space-y-4" @submit.prevent="submit">
                            <div class="grid gap-2">
                                <Label for="delivery_status" class="required">
                                    Delivery status
                                </Label>
                                <select
                                    id="delivery_status"
                                    v-model="form.delivery_status"
                                    class="border-input bg-background h-9 w-full rounded-md border px-3 text-sm shadow-xs outline-none"
                                    required
                                >
                                    <option value="pending">Pending</option>
                                    <option value="processed">Processed</option>
                                </select>
                                <InputError
                                    :message="form.errors.delivery_status"
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label for="additional_information">
                                    Additional information
                                </Label>
                                <Textarea
                                    id="additional_information"
                                    v-model="form.additional_information"
                                    rows="3"
                                    maxlength="255"
                                />
                                <InputError
                                    :message="
                                        form.errors.additional_information
                                    "
                                />
                            </div>
                            <div class="flex gap-3">
                                <Button
                                    type="submit"
                                    :disabled="form.processing"
                                >
                                    <Spinner v-if="form.processing" />
                                    Save changes
                                </Button>
                                <Button variant="outline" as-child>
                                    <Link href="/orders">Cancel</Link>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>

            <div class="space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Payment</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-1 text-sm">
                        <p>
                            Status:
                            <span class="font-medium">
                                {{ order.payment?.status ?? 'unpaid' }}
                            </span>
                        </p>
                        <p>
                            Method:
                            <span class="font-medium uppercase">
                                {{
                                    order.payment?.payment_gateway ||
                                    order.payment_method ||
                                    '-'
                                }}
                            </span>
                        </p>
                        <p v-if="order.payment?.transaction_reference">
                            Reference:
                            {{ order.payment.transaction_reference }}
                        </p>
                        <p v-if="order.payment?.customer_message">
                            Message:
                            {{ order.payment.customer_message }}
                        </p>
                        <p v-if="order.amount_paid">
                            Amount paid:
                            {{ formatKes(order.amount_paid) }}
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
