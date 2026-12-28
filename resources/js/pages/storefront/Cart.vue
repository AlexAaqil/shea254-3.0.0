<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Minus, Plus, ShoppingBag, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import { formatKes } from '@/lib/format';
import type { CartItem } from '@/types/models';

const props = defineProps<{
    cart_items: CartItem[];
    cart_subtotal: number;
    cart_count: number;
}>();

const processingId = ref<number | null>(null);

const items = computed(() => props.cart_items ?? []);
const isEmpty = computed(() => items.value.length === 0);

const updateQuantity = (item: CartItem, quantity: number) => {
    if (quantity < 1) {
        removeItem(item);
        return;
    }

    processingId.value = item.product_id;
    router.patch(
        '/cart/update',
        { product_id: item.product_id, quantity },
        {
            preserveScroll: true,
            onFinish: () => {
                processingId.value = null;
            },
        },
    );
};

const removeItem = (item: CartItem) => {
    processingId.value = item.product_id;
    router.delete('/cart/remove', {
        data: { product_id: item.product_id },
        preserveScroll: true,
        onFinish: () => {
            processingId.value = null;
        },
    });
};

const clearCart = () => {
    router.delete('/cart/clear', { preserveScroll: true });
};
</script>

<template>
    <Head title="Shopping Cart" />

    <div class="mx-auto max-w-7xl px-4 py-10 lg:px-8">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Shopping cart</h1>
                <p class="text-muted-foreground mt-1">
                    {{ cart_count }}
                    {{ cart_count === 1 ? 'item' : 'items' }} in your cart
                </p>
            </div>
            <Button
                v-if="!isEmpty"
                variant="outline"
                size="sm"
                @click="clearCart"
            >
                Clear cart
            </Button>
        </div>

        <div
            v-if="isEmpty"
            class="border-border flex flex-col items-center rounded-xl border border-dashed p-12 text-center"
        >
            <ShoppingBag class="text-muted-foreground mb-4 h-12 w-12" />
            <h2 class="text-xl font-semibold">Your cart is empty</h2>
            <p class="text-muted-foreground mt-2 max-w-sm">
                Discover our handcrafted shea butters, soaps and natural
                skincare products.
            </p>
            <Button class="mt-6" as-child>
                <Link href="/shop">Start shopping</Link>
            </Button>
        </div>

        <div v-else class="grid gap-8 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                <Card v-for="item in items" :key="item.product_id">
                    <CardContent class="flex gap-4 p-4">
                        <Link
                            :href="`/products/details/${item.slug}`"
                            class="bg-muted block h-24 w-24 shrink-0 overflow-hidden rounded-lg"
                        >
                            <img
                                :src="
                                    item.image_url ||
                                    '/assets/images/default_image.jpg'
                                "
                                :alt="item.title"
                                class="h-full w-full object-cover"
                            />
                        </Link>

                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <Link
                                        :href="`/products/details/${item.slug}`"
                                        class="hover:text-primary line-clamp-2 font-medium transition-colors"
                                    >
                                        {{ item.title }}
                                    </Link>
                                    <p
                                        class="text-muted-foreground mt-1 text-sm"
                                    >
                                        {{ formatKes(item.unit_price) }} each
                                    </p>
                                    <p
                                        v-if="
                                            item.stock_count !== undefined &&
                                            item.quantity > item.stock_count
                                        "
                                        class="text-destructive mt-1 text-xs"
                                    >
                                        Only {{ item.stock_count }} left in
                                        stock
                                    </p>
                                </div>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="text-destructive hover:text-destructive shrink-0"
                                    aria-label="Remove item"
                                    :disabled="processingId === item.product_id"
                                    @click="removeItem(item)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>

                            <div
                                class="mt-auto flex items-center justify-between gap-2"
                            >
                                <div
                                    class="border-input flex items-center rounded-md border"
                                >
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 rounded-r-none"
                                        aria-label="Decrease quantity"
                                        :disabled="
                                            processingId === item.product_id
                                        "
                                        @click="
                                            updateQuantity(
                                                item,
                                                item.quantity - 1,
                                            )
                                        "
                                    >
                                        <Minus class="h-3.5 w-3.5" />
                                    </Button>
                                    <Input
                                        :model-value="item.quantity"
                                        type="number"
                                        min="1"
                                        class="h-8 w-14 rounded-none border-0 text-center shadow-none focus-visible:ring-0"
                                        aria-label="Quantity"
                                        @change="
                                            updateQuantity(
                                                item,
                                                Math.max(
                                                    1,
                                                    Number(
                                                        (
                                                            $event.target as HTMLInputElement
                                                        ).value,
                                                    ) || 1,
                                                ),
                                            )
                                        "
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8 rounded-l-none"
                                        aria-label="Increase quantity"
                                        :disabled="
                                            processingId === item.product_id
                                        "
                                        @click="
                                            updateQuantity(
                                                item,
                                                item.quantity + 1,
                                            )
                                        "
                                    >
                                        <Plus class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                                <span class="font-semibold">
                                    {{ formatKes(item.subtotal) }}
                                </span>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div>
                <Card class="sticky top-24">
                    <CardContent class="space-y-4 p-6">
                        <h2 class="text-lg font-semibold">Order summary</h2>
                        <div class="flex justify-between text-sm">
                            <span class="text-muted-foreground">Subtotal</span>
                            <span>{{ formatKes(cart_subtotal) }}</span>
                        </div>
                        <p class="text-muted-foreground text-xs">
                            Delivery fees are calculated at checkout.
                        </p>
                        <Separator />
                        <div class="flex justify-between text-lg font-bold">
                            <span>Subtotal</span>
                            <span>{{ formatKes(cart_subtotal) }}</span>
                        </div>
                        <Button size="lg" class="w-full" as-child>
                            <Link href="/checkout">Proceed to checkout</Link>
                        </Button>
                        <Button variant="outline" class="w-full" as-child>
                            <Link href="/shop">Continue shopping</Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
