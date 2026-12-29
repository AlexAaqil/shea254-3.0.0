<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Check, Store, Truck } from '@lucide/vue';
import { computed, onMounted, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatKes } from '@/lib/format';
import { trackMetaEvent } from '@/lib/meta';
import type { DeliveryArea, DeliveryLocation } from '@/types/models';

// PayPal is disabled for now. Add 'paypal' back to re-enable it.
type PaymentMethod = 'mpesa' | 'paystack' | 'paypal';

type PaymentBrandIcon = {
    src: string;
    alt: string;
};

const props = defineProps<{
    cart_count: number;
    cart_subtotal: number;
    locations: DeliveryLocation[];
    areas: DeliveryArea[];
    defaults: {
        full_name: string;
        email: string;
        phone_number: string;
        delivery_method: 'delivery' | 'shop';
        location: string | number;
        area: string | number;
        address: string;
        additional_information: string;
        payment_method: PaymentMethod;
    };
    meta?: {
        initiate_checkout?: {
            value?: number;
            currency?: string;
            content_ids?: string[];
            num_items?: number;
            event_id?: string;
        } | null;
    };
}>();

const form = useForm({
    full_name: props.defaults.full_name ?? '',
    email: props.defaults.email ?? '',
    phone_number: props.defaults.phone_number ?? '',
    delivery_method: props.defaults.delivery_method ?? 'shop',
    location: props.defaults.location ? String(props.defaults.location) : '',
    area: props.defaults.area ? String(props.defaults.area) : '',
    address: props.defaults.address ?? '',
    additional_information: props.defaults.additional_information ?? '',
    payment_method: (props.defaults.payment_method === 'paypal'
        ? 'mpesa'
        : (props.defaults.payment_method ?? 'mpesa')) as PaymentMethod,
});

const paymentMethods: {
    value: PaymentMethod;
    label: string;
    description: string;
    icons: PaymentBrandIcon[];
}[] = [
    {
        value: 'mpesa',
        label: 'M-Pesa',
        description: 'Pay with M-Pesa STK push to your phone',
        icons: [
            {
                src: '/assets/images/brand-icons/icon-mpesa-2.svg',
                alt: 'M-Pesa',
            },
        ],
    },
    {
        value: 'paystack',
        label: 'Paystack',
        description: 'Card, bank transfer or mobile money via Paystack',
        icons: [
            {
                src: '/assets/images/brand-icons/icon-visa.svg',
                alt: 'Visa',
            },
            {
                src: '/assets/images/brand-icons/icon-mastercard.svg',
                alt: 'Mastercard',
            },
            {
                src: '/assets/images/brand-icons/icon-amex.svg',
                alt: 'American Express',
            },
        ],
    },
    // PayPal is disabled for now. Uncomment this option to re-enable it.
    // {
    //     value: 'paypal',
    //     label: 'PayPal',
    //     description: 'Pay securely with your PayPal account',
    //     icons: [],
    // },
];

const filteredAreas = computed(() => {
    if (!form.location) {
        return [];
    }

    return props.areas.filter(
        (area) => String(area.delivery_location_id) === String(form.location),
    );
});

const selectedArea = computed(() =>
    props.areas.find((area) => String(area.id) === String(form.area)),
);

const shippingCost = computed(() => {
    if (form.delivery_method !== 'delivery') {
        return 0;
    }

    return Number(selectedArea.value?.price ?? 0);
});

const total = computed(
    () => Number(props.cart_subtotal ?? 0) + shippingCost.value,
);

const locationLabel = computed(
    () =>
        props.locations.find(
            (location) => String(location.id) === String(form.location),
        )?.location_name ?? '',
);

const isMpesa = computed(() => form.payment_method === 'mpesa');

watch(
    () => form.location,
    () => {
        if (
            form.area &&
            !filteredAreas.value.some(
                (area) => String(area.id) === String(form.area),
            )
        ) {
            form.area = '';
        }
    },
);

const submit = () => {
    form.post('/checkout', {
        preserveScroll: true,
    });
};

onMounted(() => {
    const data = props.meta?.initiate_checkout;

    if (data?.event_id) {
        trackMetaEvent(
            'InitiateCheckout',
            {
                value: data.value ?? props.cart_subtotal,
                currency: data.currency ?? 'KES',
                content_ids: data.content_ids ?? [],
                num_items: data.num_items ?? props.cart_count,
            },
            data.event_id,
        );
    }
});
</script>

<template>
    <Head title="Checkout" />

    <div class="mx-auto max-w-7xl px-4 py-10 lg:px-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold tracking-tight">Checkout</h1>
            <p class="text-muted-foreground mt-1">
                Complete your order details and choose how to pay.
            </p>
        </div>

        <form class="grid gap-8 lg:grid-cols-3" @submit.prevent="submit">
            <div class="space-y-6 lg:col-span-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Contact details</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="full_name" class="required">
                                Full name
                            </Label>
                            <Input
                                id="full_name"
                                v-model="form.full_name"
                                autocomplete="name"
                                placeholder="Jane Doe"
                                required
                            />
                            <InputError :message="form.errors.full_name" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="email" class="required">Email</Label>
                            <Input
                                id="email"
                                v-model="form.email"
                                type="email"
                                autocomplete="email"
                                placeholder="jane@example.com"
                                required
                            />
                            <InputError :message="form.errors.email" />
                        </div>
                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="phone_number" class="required">
                                Phone number
                            </Label>
                            <Input
                                id="phone_number"
                                v-model="form.phone_number"
                                type="tel"
                                autocomplete="tel"
                                :placeholder="
                                    isMpesa ? '254712345678' : '+254712345678'
                                "
                                required
                            />
                            <p class="text-muted-foreground text-xs">
                                {{
                                    isMpesa
                                        ? 'Use the M-Pesa number in format 2547XXXXXXXX or 2541XXXXXXXX.'
                                        : 'Include your country code, e.g. +254712345678.'
                                }}
                            </p>
                            <InputError :message="form.errors.phone_number" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Delivery method</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <button
                                type="button"
                                class="flex items-center gap-3 rounded-lg border p-4 text-left transition"
                                :class="
                                    form.delivery_method === 'shop'
                                        ? 'border-primary bg-primary/5'
                                        : 'border-border hover:bg-muted/50'
                                "
                                @click="form.delivery_method = 'shop'"
                            >
                                <Store class="h-5 w-5 shrink-0" />
                                <div>
                                    <p class="font-medium">Pick up at shop</p>
                                    <p class="text-muted-foreground text-xs">
                                        No delivery fee
                                    </p>
                                </div>
                            </button>
                            <button
                                type="button"
                                class="flex items-center gap-3 rounded-lg border p-4 text-left transition"
                                :class="
                                    form.delivery_method === 'delivery'
                                        ? 'border-primary bg-primary/5'
                                        : 'border-border hover:bg-muted/50'
                                "
                                @click="form.delivery_method = 'delivery'"
                            >
                                <Truck class="h-5 w-5 shrink-0" />
                                <div>
                                    <p class="font-medium">Deliver to me</p>
                                    <p class="text-muted-foreground text-xs">
                                        Fee depends on your area
                                    </p>
                                </div>
                            </button>
                        </div>
                        <InputError :message="form.errors.delivery_method" />

                        <div
                            v-if="form.delivery_method === 'delivery'"
                            class="grid gap-4 pt-2"
                        >
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="location" class="required">
                                        Location / Town
                                    </Label>
                                    <select
                                        id="location"
                                        v-model="form.location"
                                        class="border-input bg-background focus-visible:border-ring focus-visible:ring-ring/50 h-9 w-full rounded-md border px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px]"
                                        required
                                    >
                                        <option value="" disabled>
                                            Select location
                                        </option>
                                        <option
                                            v-for="location in locations"
                                            :key="location.id"
                                            :value="String(location.id)"
                                        >
                                            {{ location.location_name }}
                                        </option>
                                    </select>
                                    <InputError
                                        :message="form.errors.location"
                                    />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="area" class="required">
                                        Area
                                    </Label>
                                    <select
                                        id="area"
                                        v-model="form.area"
                                        class="border-input bg-background focus-visible:border-ring focus-visible:ring-ring/50 h-9 w-full rounded-md border px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50"
                                        :disabled="!form.location"
                                        required
                                    >
                                        <option value="" disabled>
                                            {{
                                                form.location
                                                    ? 'Select area'
                                                    : 'Select a location first'
                                            }}
                                        </option>
                                        <option
                                            v-for="area in filteredAreas"
                                            :key="area.id"
                                            :value="String(area.id)"
                                        >
                                            {{ area.area_name }} —
                                            {{ formatKes(area.price) }}
                                        </option>
                                    </select>
                                    <InputError :message="form.errors.area" />
                                </div>
                            </div>
                            <div class="grid gap-2">
                                <Label for="address" class="required">
                                    Delivery address
                                </Label>
                                <Textarea
                                    id="address"
                                    v-model="form.address"
                                    rows="2"
                                    placeholder="Building, street, landmark..."
                                    required
                                />
                                <InputError :message="form.errors.address" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="additional_information">
                                Additional information (optional)
                            </Label>
                            <Textarea
                                id="additional_information"
                                v-model="form.additional_information"
                                rows="2"
                                maxlength="255"
                                placeholder="Anything we should know about your order?"
                            />
                            <InputError
                                :message="form.errors.additional_information"
                            />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Payment method</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-3">
                        <button
                            v-for="method in paymentMethods"
                            :key="method.value"
                            type="button"
                            class="flex items-start gap-3 rounded-lg border p-4 text-left transition"
                            :class="
                                form.payment_method === method.value
                                    ? 'border-primary bg-primary/5'
                                    : 'border-border hover:bg-muted/50'
                            "
                            @click="form.payment_method = method.value"
                        >
                            <div
                                class="mt-0.5 flex shrink-0 items-center gap-1.5"
                            >
                                <span
                                    v-for="icon in method.icons"
                                    :key="icon.alt"
                                    class="border-border flex h-9 w-9 items-center justify-center rounded-md border bg-white p-1"
                                >
                                    <img
                                        :src="icon.src"
                                        :alt="icon.alt"
                                        class="h-full w-full object-contain"
                                    />
                                </span>
                            </div>
                            <div class="flex-1">
                                <p class="font-medium">{{ method.label }}</p>
                                <p class="text-muted-foreground text-xs">
                                    {{ method.description }}
                                </p>
                            </div>
                            <span
                                v-if="form.payment_method === method.value"
                                class="bg-primary text-primary-foreground flex h-5 w-5 items-center justify-center rounded-full"
                            >
                                <Check class="h-3 w-3" />
                            </span>
                        </button>
                        <InputError :message="form.errors.payment_method" />
                    </CardContent>
                </Card>
            </div>

            <div>
                <Card class="sticky top-24">
                    <CardContent class="space-y-4 p-6">
                        <h2 class="text-lg font-semibold">Order summary</h2>
                        <div class="flex justify-between text-sm">
                            <span class="text-muted-foreground">
                                Items ({{ cart_count }})
                            </span>
                            <span>{{ formatKes(cart_subtotal) }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-muted-foreground">
                                Delivery
                                <span
                                    v-if="locationLabel"
                                    class="block text-xs"
                                >
                                    {{ locationLabel }}
                                    <template v-if="selectedArea">
                                        &middot; {{ selectedArea.area_name }}
                                    </template>
                                </span>
                            </span>
                            <span>
                                {{
                                    form.delivery_method === 'delivery'
                                        ? formatKes(shippingCost)
                                        : 'Shop pickup'
                                }}
                            </span>
                        </div>
                        <div class="border-t pt-4">
                            <div class="flex justify-between text-lg font-bold">
                                <span>Total</span>
                                <span>{{ formatKes(total) }}</span>
                            </div>
                        </div>
                        <Button
                            type="submit"
                            size="lg"
                            class="w-full"
                            :disabled="form.processing"
                        >
                            <Spinner v-if="form.processing" />
                            Place order
                        </Button>
                        <Button variant="outline" class="w-full" as-child>
                            <Link href="/cart">Back to cart</Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </form>
    </div>
</template>
