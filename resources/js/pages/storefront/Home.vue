<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Leaf, ShieldCheck, Sparkles, Truck } from '@lucide/vue';
import { computed } from 'vue';
import ProductCard from '@/components/custom/ProductCard.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatKes } from '@/lib/format';
import type { Order, Product } from '@/types/models';

const props = defineProps<{
    featured_products: Product[];
    latest_orders: Order[];
}>();

const categories = computed(() => {
    const map = new Map<
        string,
        { title: string; slug: string; count: number }
    >();

    for (const product of props.featured_products) {
        const category = product.product_category;

        if (!category) {
            continue;
        }

        const existing = map.get(category.slug);

        if (existing) {
            existing.count += 1;
        } else {
            map.set(category.slug, {
                title: category.title,
                slug: category.slug,
                count: 1,
            });
        }
    }

    return Array.from(map.values());
});
</script>

<template>
    <Head title="Pure Handcrafted Shea & Skincare">
        <meta
            name="description"
            content="Best skin care experts in Nairobi, Kenya. Raw shea butter, African black soap, essential oils, whipped butters, scrubs, carrier oils, creams and gels."
        />
        <meta property="og:title" content="Shea254" />
        <meta
            property="og:description"
            content="Pure, handcrafted shea butter and natural skincare made in Kenya."
        />
        <meta property="og:type" content="website" />
        <meta property="og:image" content="/assets/images/shea254-logo.jpg" />
    </Head>

    <section class="relative overflow-hidden">
        <div
            class="from-muted/70 via-background to-background bg-gradient-to-br"
        >
            <div
                class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-16 lg:grid-cols-2 lg:px-8 lg:py-24"
            >
                <div class="space-y-6">
                    <Badge variant="secondary" class="px-3 py-1">
                        <Sparkles class="mr-1 h-3.5 w-3.5" />
                        Handmade in Kenya
                    </Badge>
                    <h1
                        class="text-4xl font-bold tracking-tight sm:text-5xl lg:text-6xl"
                    >
                        Pure shea butter &amp; natural skincare crafted for your
                        glow.
                    </h1>
                    <p class="text-muted-foreground max-w-xl text-lg">
                        Discover raw butters, African black soap, essential
                        oils, whipped butters and more — made with care in
                        Nairobi and delivered across Kenya.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <Button size="lg" as-child>
                            <Link href="/shop">
                                Shop products
                                <ArrowRight class="ml-2 h-4 w-4" />
                            </Link>
                        </Button>
                        <Button size="lg" variant="outline" as-child>
                            <Link href="/about">Our story</Link>
                        </Button>
                    </div>
                    <div class="flex flex-wrap gap-4 pt-2">
                        <div class="flex items-center gap-2 text-sm">
                            <Leaf class="h-4 w-4 text-green-600" />
                            Natural ingredients
                        </div>
                        <div class="flex items-center gap-2 text-sm">
                            <Truck class="h-4 w-4" />
                            Countrywide delivery
                        </div>
                        <div class="flex items-center gap-2 text-sm">
                            <ShieldCheck class="h-4 w-4" />
                            Secure payments
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <img
                        src="/assets/images/shea254-1.jpg"
                        alt="Shea254 products"
                        class="row-span-2 h-full w-full rounded-2xl object-cover shadow-lg"
                    />
                    <img
                        src="/assets/images/shea254-2.png"
                        alt="Shea butter"
                        class="aspect-square w-full rounded-2xl object-cover shadow"
                    />
                    <img
                        src="/assets/images/shea254-3.png"
                        alt="Natural skincare"
                        class="aspect-square w-full rounded-2xl object-cover shadow"
                    />
                </div>
            </div>
        </div>
    </section>

    <section v-if="categories.length" class="py-12">
        <div class="mx-auto max-w-7xl px-4 lg:px-8">
            <div class="mb-6 flex items-end justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Shop by category</h2>
                    <p class="text-muted-foreground text-sm">
                        Find exactly what your skin needs.
                    </p>
                </div>
                <Link
                    href="/shop"
                    class="text-primary text-sm font-medium hover:underline"
                >
                    View all
                </Link>
            </div>
            <div class="flex flex-wrap gap-3">
                <Link
                    v-for="category in categories"
                    :key="category.slug"
                    :href="`/products/categorized/${category.slug}`"
                    class="bg-card hover:bg-accent border-border rounded-full border px-4 py-2 text-sm font-medium transition-colors"
                >
                    {{ category.title }} ({{ category.count }})
                </Link>
            </div>
        </div>
    </section>

    <section class="py-12">
        <div class="mx-auto max-w-7xl px-4 lg:px-8">
            <div class="mb-6 flex items-end justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Featured products</h2>
                    <p class="text-muted-foreground text-sm">
                        Customer favourites, freshly made.
                    </p>
                </div>
                <Link
                    href="/shop"
                    class="text-primary text-sm font-medium hover:underline"
                >
                    Shop all
                </Link>
            </div>

            <div
                v-if="featured_products.length"
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4"
            >
                <ProductCard
                    v-for="product in featured_products"
                    :key="product.id"
                    :product="product"
                />
            </div>
            <div
                v-else
                class="border-border text-muted-foreground rounded-xl border border-dashed p-10 text-center"
            >
                Featured products will be available soon.
                <Link href="/shop" class="text-primary ml-1 underline">
                    Browse the shop
                </Link>
            </div>
        </div>
    </section>

    <section v-if="latest_orders.length" class="bg-muted/30 py-12">
        <div class="mx-auto max-w-7xl px-4 lg:px-8">
            <h2 class="mb-4 text-2xl font-bold">Recent orders</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <Card
                    v-for="order in latest_orders"
                    :key="order.id"
                    class="bg-card/70"
                >
                    <CardContent
                        class="flex items-center justify-between gap-3 p-4"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">
                                {{
                                    order.order_delivery?.full_name ||
                                    'A happy customer'
                                }}
                            </p>
                            <p class="text-muted-foreground truncate text-xs">
                                {{
                                    order.order_items?.[0]?.title ||
                                    `Order ${order.order_number}`
                                }}
                            </p>
                        </div>
                        <span class="shrink-0 text-sm font-semibold">
                            {{ formatKes(order.total_amount) }}
                        </span>
                    </CardContent>
                </Card>
            </div>
        </div>
    </section>

    <section class="py-16">
        <div
            class="bg-foreground text-background mx-auto max-w-7xl rounded-3xl px-6 py-12 text-center lg:px-8"
        >
            <h2 class="text-2xl font-bold sm:text-3xl">
                Ready for healthier, glowing skin?
            </h2>
            <p class="mt-2 opacity-80">
                Browse our range of handcrafted skincare and order online today.
            </p>
            <Button variant="secondary" size="lg" class="mt-6" as-child>
                <Link href="/shop">Start shopping</Link>
            </Button>
        </div>
    </section>
</template>
