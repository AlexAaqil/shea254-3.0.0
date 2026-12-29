<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ShoppingCart, Star } from '@lucide/vue';
import { computed } from 'vue';
import CartPlusIcon from '@/components/custom/CartPlusIcon.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useCartQuantities } from '@/composables/useCartQuantities';
import { formatKes, formatNumber, productPrice } from '@/lib/format';
import type { Product } from '@/types/models';

const props = defineProps<{
    product: Product;
}>();

const form = useForm({
    product_id: props.product.id,
    quantity: 1,
});

const cartQuantities = useCartQuantities();
const quantityInCart = computed(() =>
    Number(cartQuantities.value[String(props.product.id)] ?? 0),
);

const price = computed(() => productPrice(props.product));
const originalPrice = computed(() => Number(props.product.selling_price ?? 0));
const hasDiscount = computed(() => price.value < originalPrice.value);
const discountPercent = computed(() =>
    hasDiscount.value && originalPrice.value > 0
        ? Math.round(
              ((originalPrice.value - price.value) / originalPrice.value) * 100,
          )
        : 0,
);
const stockCount = computed(() => Number(props.product.stock_count ?? 0));
const inStock = computed(() => stockCount.value > 0);
const rating = computed(() => Number(props.product.average_rating ?? 0));

const addToCart = () => {
    form.post('/cart/add', {
        preserveScroll: true,
        preserveState: true,
    });
};
</script>

<template>
    <div
        class="group bg-card border-border flex h-full flex-col overflow-hidden rounded-xl border transition-shadow hover:shadow-md"
    >
        <Link
            :href="`/products/details/${product.slug}`"
            class="bg-muted relative block aspect-square overflow-hidden"
        >
            <img
                :src="product.image_url || '/assets/images/default_image.jpg'"
                :alt="product.title"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                loading="lazy"
            />
            <div
                class="absolute top-2 left-2 z-10 flex flex-col items-start gap-1"
            >
                <Badge
                    v-if="product.featured"
                    class="bg-primary text-primary-foreground text-[10px] shadow-sm"
                >
                    Featured
                </Badge>
                <span
                    v-if="hasDiscount"
                    class="bg-destructive text-destructive-foreground rounded-full px-2 py-0.5 text-[10px] font-semibold shadow-sm"
                >
                    Sale
                </span>
            </div>
            <span
                v-if="!inStock"
                class="bg-background/90 text-foreground absolute right-2 bottom-2 rounded-full px-2 py-0.5 text-xs font-medium"
            >
                Out of stock
            </span>
        </Link>

        <div class="flex flex-1 flex-col gap-2 p-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex min-w-0 items-center gap-1.5">
                    <span class="text-muted-foreground truncate text-xs">
                        {{ product.category_title || 'Uncategorized' }}
                    </span>
                    <span class="text-muted-foreground/60 shrink-0 text-xs">
                        &middot;
                    </span>
                    <span
                        class="shrink-0 text-xs font-medium"
                        :class="inStock ? 'text-green-600' : 'text-destructive'"
                    >
                        {{
                            inStock
                                ? `${formatNumber(stockCount)} in stock`
                                : 'Out of stock'
                        }}
                    </span>
                </div>
                <span
                    v-if="rating > 0"
                    class="text-muted-foreground flex shrink-0 items-center gap-1 text-xs"
                >
                    <Star class="h-3 w-3 fill-amber-400 text-amber-400" />
                    {{ rating.toFixed(1) }}
                </span>
            </div>

            <Link
                :href="`/products/details/${product.slug}`"
                class="hover:text-primary line-clamp-2 font-semibold transition-colors"
            >
                {{ product.title }}
            </Link>

            <div class="mt-auto flex items-end justify-between gap-2 pt-2">
                <div>
                    <div class="flex flex-wrap items-baseline gap-x-2">
                        <p class="text-primary text-xl font-bold">
                            {{ formatKes(price) }}
                        </p>
                        <span
                            v-if="hasDiscount && discountPercent > 0"
                            class="text-destructive text-xs font-semibold"
                        >
                            {{ discountPercent }}% off
                        </span>
                    </div>
                    <p
                        v-if="hasDiscount"
                        class="text-muted-foreground text-sm line-through"
                    >
                        {{ formatKes(originalPrice) }}
                    </p>
                </div>
                <Button
                    size="sm"
                    :disabled="form.processing || !inStock"
                    :title="
                        quantityInCart > 0
                            ? `${quantityInCart} in cart`
                            : 'Add to cart'
                    "
                    data-test="add-to-cart"
                    @click="addToCart"
                >
                    <CartPlusIcon v-if="quantityInCart > 0" class="h-4 w-4" />
                    <ShoppingCart v-else class="h-4 w-4" />
                    Add
                    <span
                        v-if="quantityInCart > 0"
                        class="bg-primary-foreground text-primary ml-0.5 rounded-full px-1.5 py-0.5 text-[10px] leading-none font-bold"
                    >
                        {{ quantityInCart }}
                    </span>
                </Button>
            </div>
        </div>
    </div>
</template>
