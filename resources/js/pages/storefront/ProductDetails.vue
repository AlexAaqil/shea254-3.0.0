<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Minus, Plus, ShoppingCart, Star, Truck } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import CartPlusIcon from '@/components/custom/CartPlusIcon.vue';
import ProductCard from '@/components/custom/ProductCard.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import { useCartQuantities } from '@/composables/useCartQuantities';
import { formatKes, productImageUrl, productPrice } from '@/lib/format';
import { trackMetaEvent } from '@/lib/meta';
import type { Product, ProductReview } from '@/types/models';

const props = defineProps<{
    product: Product;
    related_products: Product[];
    reviews: ProductReview[];
    meta?: {
        event_id?: string;
        value?: number | string;
        content_name?: string;
        content_ids?: string[];
    };
}>();

const form = useForm({
    product_id: props.product.id,
    quantity: 1,
});

const cartQuantities = useCartQuantities();
const quantityInCart = computed(() =>
    Number(cartQuantities.value[String(props.product.id)] ?? 0),
);

const activeImage = ref(
    props.product.product_images?.[0]
        ? productImageUrl(props.product.product_images[0].image)
        : props.product.image_url || '/assets/images/default_image.jpg',
);

const gallery = computed(() => {
    const images = (props.product.product_images ?? []).map((image) =>
        productImageUrl(image.image),
    );

    if (images.length > 0) {
        return images;
    }

    return [props.product.image_url || '/assets/images/default_image.jpg'];
});

const price = computed(() => productPrice(props.product));
const originalPrice = computed(() => Number(props.product.selling_price ?? 0));
const hasDiscount = computed(() => price.value < originalPrice.value);
const inStock = computed(() => Number(props.product.stock_count ?? 0) > 0);
const stockCount = computed(() => Number(props.product.stock_count ?? 0));
const rating = computed(() => Number(props.product.average_rating ?? 0));
const descriptionMeta = computed(() =>
    (props.product.description ?? '')
        .replace(/<[^>]*>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim(),
);

const priceTiers = computed(
    () => props.product.price_tiers ?? props.product.priceTiers ?? [],
);

const decrement = () => {
    if (form.quantity > 1) {
        form.quantity -= 1;
    }
};

const increment = () => {
    if (!inStock.value || form.quantity < stockCount.value) {
        form.quantity += 1;
    }
};

const addToCart = () => {
    form.post('/cart/add', {
        preserveScroll: true,
        preserveState: true,
    });
};

onMounted(() => {
    if (props.meta?.event_id) {
        trackMetaEvent(
            'ViewContent',
            {
                content_name: props.meta.content_name,
                content_ids: props.meta.content_ids,
                content_type: 'product',
                value: Number(props.meta.value ?? price.value),
                currency: 'KES',
            },
            props.meta.event_id,
        );
    }
});
</script>

<template>
    <Head :title="product.title">
        <meta
            name="description"
            :content="
                descriptionMeta || `Buy ${product.title} online at Shea254.`
            "
        />
        <meta property="og:title" :content="product.title" />
        <meta property="og:type" content="product" />
        <meta property="og:image" :content="product.image_url" />
    </Head>

    <div class="mx-auto max-w-7xl px-4 py-8 lg:px-8">
        <nav class="text-muted-foreground mb-6 flex flex-wrap gap-2 text-sm">
            <Link href="/" class="hover:underline">Home</Link>
            <span>/</span>
            <Link href="/shop" class="hover:underline">Shop</Link>
            <template v-if="product.category_slug">
                <span>/</span>
                <Link
                    :href="`/products/categorized/${product.category_slug}`"
                    class="hover:underline"
                >
                    {{ product.category_title }}
                </Link>
            </template>
            <span>/</span>
            <span class="text-foreground truncate">{{ product.title }}</span>
        </nav>

        <div class="grid gap-8 lg:grid-cols-2">
            <div class="space-y-4">
                <div
                    class="bg-muted border-border relative aspect-square overflow-hidden rounded-2xl border"
                >
                    <img
                        :src="activeImage"
                        :alt="product.title"
                        class="h-full w-full object-cover"
                    />
                    <Badge
                        v-if="hasDiscount"
                        variant="destructive"
                        class="absolute top-3 left-3"
                    >
                        Sale
                    </Badge>
                </div>
                <div v-if="gallery.length > 1" class="grid grid-cols-5 gap-2">
                    <button
                        v-for="(image, index) in gallery"
                        :key="index"
                        type="button"
                        class="bg-muted aspect-square overflow-hidden rounded-lg border-2 transition"
                        :class="
                            activeImage === image
                                ? 'border-primary'
                                : 'border-transparent'
                        "
                        @click="activeImage = image"
                    >
                        <img
                            :src="image"
                            :alt="`${product.title} image ${index + 1}`"
                            class="h-full w-full object-cover"
                        />
                    </button>
                </div>
            </div>

            <div class="space-y-5">
                <div>
                    <p class="text-muted-foreground text-sm">
                        {{ product.category_title || 'Skincare' }}
                    </p>
                    <h1
                        class="text-primary mt-1 text-3xl font-bold tracking-tight"
                    >
                        {{ product.title }}
                    </h1>
                    <div class="mt-2 flex items-center gap-2 text-sm">
                        <div class="flex items-center">
                            <Star
                                v-for="star in 5"
                                :key="star"
                                class="h-4 w-4"
                                :class="
                                    star <= Math.round(rating)
                                        ? 'fill-amber-400 text-amber-400'
                                        : 'text-muted-foreground/40'
                                "
                            />
                        </div>
                        <span class="text-muted-foreground">
                            {{
                                rating > 0
                                    ? rating.toFixed(1)
                                    : 'No ratings yet'
                            }}
                            ({{ reviews.length }} reviews)
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-baseline gap-3">
                    <span class="text-primary text-3xl font-bold">
                        {{ formatKes(price) }}
                    </span>
                    <span
                        v-if="hasDiscount"
                        class="text-muted-foreground text-lg line-through"
                    >
                        {{ formatKes(originalPrice) }}
                    </span>
                </div>

                <p v-if="inStock" class="text-sm text-green-600">
                    In stock ({{ stockCount }} available)
                </p>
                <p v-else class="text-destructive text-sm font-medium">
                    Out of stock
                </p>

                <div
                    v-if="priceTiers.length"
                    class="bg-muted/50 border-border rounded-lg border p-4"
                >
                    <p class="mb-2 text-sm font-medium">Wholesale pricing</p>
                    <ul class="space-y-1 text-sm">
                        <li
                            v-for="tier in priceTiers"
                            :key="tier.min_quantity"
                            class="flex justify-between gap-4"
                        >
                            <span class="text-muted-foreground">
                                Buy {{ tier.min_quantity }} or more
                            </span>
                            <span class="font-medium">
                                {{ formatKes(tier.price) }} each
                            </span>
                        </li>
                    </ul>
                </div>

                <form
                    v-if="inStock"
                    class="flex flex-wrap items-center gap-3"
                    @submit.prevent="addToCart"
                >
                    <div
                        class="border-input flex items-center rounded-md border"
                    >
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="rounded-r-none"
                            aria-label="Decrease quantity"
                            @click="decrement"
                        >
                            <Minus class="h-4 w-4" />
                        </Button>
                        <Input
                            v-model.number="form.quantity"
                            type="number"
                            min="1"
                            :max="stockCount"
                            class="h-9 w-16 rounded-none border-0 text-center shadow-none focus-visible:ring-0"
                            aria-label="Quantity"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="rounded-l-none"
                            aria-label="Increase quantity"
                            @click="increment"
                        >
                            <Plus class="h-4 w-4" />
                        </Button>
                    </div>

                    <Button
                        type="submit"
                        size="lg"
                        :disabled="form.processing"
                        data-test="add-to-cart"
                    >
                        <CartPlusIcon
                            v-if="quantityInCart > 0"
                            class="h-5 w-5"
                        />
                        <ShoppingCart v-else class="h-5 w-5" />
                        Add to cart
                        <span
                            v-if="quantityInCart > 0"
                            class="bg-primary-foreground text-primary ml-1 rounded-full px-2 py-0.5 text-xs leading-none font-bold"
                        >
                            {{ quantityInCart }} in cart
                        </span>
                    </Button>
                    <InputError
                        :message="
                            form.errors.product_id || form.errors.quantity
                        "
                    />
                </form>

                <div v-else class="flex gap-3">
                    <Button size="lg" disabled class="flex-1">
                        <ShoppingCart class="h-5 w-5" />
                        Out of stock
                    </Button>
                </div>

                <div
                    class="text-muted-foreground flex items-start gap-3 rounded-lg border p-4 text-sm"
                >
                    <Truck class="mt-0.5 h-5 w-5 shrink-0" />
                    <p>
                        Fast delivery across Kenya, or pick up from our shop.
                        Pay securely via M-Pesa or Paystack at checkout.
                    </p>
                </div>

                <div
                    class="flex items-center justify-between gap-2 border-t pt-4"
                >
                    <h2 class="text-lg font-semibold">Customer reviews</h2>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="`/product-reviews/${product.slug}`">
                            Write a review
                        </Link>
                    </Button>
                </div>
            </div>
        </div>

        <section
            v-if="product.description"
            class="border-border mt-10 border-t pt-8"
        >
            <h2 class="text-primary text-2xl font-bold">Description</h2>
            <div
                class="rich-content mt-4 max-w-none"
                v-html="product.description"
            />
        </section>

        <section class="mt-14">
            <h2 class="mb-6 text-2xl font-bold">Related products</h2>
            <div
                v-if="related_products.length"
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4"
            >
                <ProductCard
                    v-for="related in related_products"
                    :key="related.id"
                    :product="related"
                />
            </div>
            <p v-else class="text-muted-foreground">
                No related products yet.
                <Link href="/shop" class="text-primary underline">
                    Browse the shop
                </Link>
            </p>
        </section>

        <section v-if="reviews.length" class="mt-14">
            <h2 class="mb-6 text-2xl font-bold">What customers say</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <Card v-for="review in reviews" :key="review.id">
                    <CardContent class="space-y-3 p-5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="font-medium">
                                    {{
                                        review.user?.full_name ||
                                        review.user?.name ||
                                        [
                                            review.user?.first_name,
                                            review.user?.last_name,
                                        ]
                                            .filter(Boolean)
                                            .join(' ') ||
                                        'Verified customer'
                                    }}
                                </p>
                                <p class="text-muted-foreground text-xs">
                                    {{ review.created_at }}
                                </p>
                            </div>
                            <div class="flex items-center">
                                <Star
                                    v-for="star in 5"
                                    :key="star"
                                    class="h-4 w-4"
                                    :class="
                                        star <= review.rating
                                            ? 'fill-amber-400 text-amber-400'
                                            : 'text-muted-foreground/40'
                                    "
                                />
                            </div>
                        </div>
                        <p class="text-sm whitespace-pre-line">
                            {{ review.review }}
                        </p>
                        <img
                            v-if="review.image"
                            :src="`/storage/reviews/${review.image}`"
                            :alt="`Review by ${review.user?.full_name || 'customer'}`"
                            class="max-h-60 rounded-lg object-cover"
                        />
                    </CardContent>
                </Card>
            </div>
        </section>
    </div>
</template>
