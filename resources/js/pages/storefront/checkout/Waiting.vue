<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, LoaderCircle, RefreshCw, XCircle } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { formatKes } from '@/lib/format';
import type { Order } from '@/types/models';

const props = defineProps<{
    order_number: string;
    order: Order;
}>();

type StatusResponse = {
    order_status?: string;
    payment_status?: string | null;
    message?: string | null;
    status?: string;
};

const status = ref<StatusResponse>({
    order_status: props.order.status,
    payment_status: props.order.payment?.status ?? null,
    message: props.order.payment?.customer_message ?? null,
});

const checking = ref(false);
const retryForm = useForm({});
let timer: ReturnType<typeof setInterval> | null = null;

const paymentStatus = computed(() => status.value.payment_status || 'pending');
const orderStatus = computed(
    () => status.value.order_status || 'payment_pending',
);

const isPaid = computed(
    () =>
        paymentStatus.value === 'paid' ||
        ['paid', 'completed'].includes(orderStatus.value),
);
const isFailed = computed(
    () => paymentStatus.value === 'failed' || orderStatus.value === 'failed',
);
const isPending = computed(() => !isPaid.value && !isFailed.value);

const checkStatus = async () => {
    if (checking.value || isPaid.value) {
        return;
    }

    checking.value = true;

    try {
        const response = await fetch(
            `/api/orders/${encodeURIComponent(props.order_number)}/status`,
            {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            },
        );

        if (!response.ok) {
            return;
        }

        const data = (await response.json()) as StatusResponse;
        status.value = data;

        if (
            data.payment_status === 'paid' ||
            ['paid', 'completed'].includes(data.order_status ?? '')
        ) {
            stopPolling();
            router.visit('/checkout/success');
        }
    } catch {
        // Keep polling on transient network failures.
    } finally {
        checking.value = false;
    }
};

const stopPolling = () => {
    if (timer) {
        clearInterval(timer);
        timer = null;
    }
};

const retryPayment = () => {
    retryForm.post(`/checkout/${props.order.order_number}/retry-stk`, {
        preserveScroll: true,
        onSuccess: () => {
            checkStatus();
        },
    });
};

onMounted(() => {
    if (isPaid.value) {
        router.visit('/checkout/success');
        return;
    }

    timer = setInterval(checkStatus, 4000);
});

onBeforeUnmount(stopPolling);
</script>

<template>
    <Head title="Payment in progress" />

    <div class="mx-auto max-w-2xl px-4 py-12 lg:px-8">
        <Card>
            <CardContent class="space-y-6 p-8 text-center">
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
                    <LoaderCircle class="h-9 w-9 animate-spin" />
                </div>

                <div class="space-y-2">
                    <h1 class="text-2xl font-bold">
                        <template v-if="isPaid">Payment received</template>
                        <template v-else-if="isFailed">
                            Payment failed
                        </template>
                        <template v-else>
                            Waiting for payment confirmation
                        </template>
                    </h1>
                    <p class="text-muted-foreground">
                        Order
                        <span class="text-foreground font-semibold">
                            {{ order_number }}
                        </span>
                        &middot; {{ formatKes(order.total_amount) }}
                    </p>
                </div>

                <div
                    class="bg-muted/50 rounded-lg border p-4 text-sm"
                    aria-live="polite"
                >
                    <div
                        class="flex flex-wrap items-center justify-center gap-2"
                    >
                        <span class="text-muted-foreground">
                            Order status:
                        </span>
                        <Badge variant="outline">
                            {{ orderStatus.replace(/_/g, ' ') }}
                        </Badge>
                        <span class="text-muted-foreground"> Payment: </span>
                        <Badge
                            :variant="
                                isPaid
                                    ? 'default'
                                    : isFailed
                                      ? 'destructive'
                                      : 'secondary'
                            "
                        >
                            {{ paymentStatus }}
                        </Badge>
                    </div>
                    <p v-if="status.message" class="text-muted-foreground mt-3">
                        {{ status.message }}
                    </p>
                    <p v-if="isPending" class="text-muted-foreground mt-3">
                        Check your phone and enter your M-Pesa PIN if prompted.
                        This page updates automatically.
                    </p>
                </div>

                <div
                    v-if="isPending"
                    class="text-muted-foreground flex items-center justify-center gap-2 text-sm"
                >
                    <Spinner />
                    Checking payment status...
                </div>

                <div class="flex flex-wrap justify-center gap-3">
                    <template v-if="isPaid">
                        <Button as-child>
                            <Link href="/checkout/success">
                                View order confirmation
                            </Link>
                        </Button>
                    </template>
                    <template v-else-if="isFailed">
                        <Button
                            :disabled="retryForm.processing"
                            @click="retryPayment"
                        >
                            <Spinner v-if="retryForm.processing" />
                            <RefreshCw v-else class="h-4 w-4" />
                            Retry payment
                        </Button>
                        <Button variant="outline" as-child>
                            <Link href="/shop">Continue shopping</Link>
                        </Button>
                        <Button variant="outline" as-child>
                            <Link href="/cart">Back to cart</Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button
                            variant="outline"
                            :disabled="checking"
                            @click="checkStatus"
                        >
                            <RefreshCw
                                class="h-4 w-4"
                                :class="{ 'animate-spin': checking }"
                            />
                            Check now
                        </Button>
                        <Button variant="outline" as-child>
                            <Link href="/shop">Continue shopping</Link>
                        </Button>
                    </template>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
