<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ProductCard from '@/components/custom/ProductCard.vue';
import { Button } from '@/components/ui/button';
import type { Product, ProductCategory } from '@/types/models';

defineProps<{
    category: ProductCategory;
    categories: ProductCategory[];
    products: Product[];
}>();
</script>

<template>
    <Head :title="category.title" />

    <section class="bg-muted/40 py-10">
        <div class="mx-auto max-w-7xl px-4 lg:px-8">
            <p class="text-muted-foreground text-sm">
                <Link href="/shop" class="hover:underline">Shop</Link>
                <span class="mx-2">/</span>
                <span>{{ category.title }}</span>
            </p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">
                {{ category.title }}
            </h1>
            <p class="text-muted-foreground mt-1">
                {{ products.length }}
                {{ products.length === 1 ? 'product' : 'products' }}
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-8 lg:px-8">
        <div v-if="categories.length" class="mb-6 flex flex-wrap gap-2">
            <Button
                v-for="other in categories"
                :key="other.id"
                variant="outline"
                size="sm"
                as-child
            >
                <Link :href="`/products/categorized/${other.slug}`">
                    {{ other.title }}
                </Link>
            </Button>
        </div>

        <div
            v-if="products.length"
            class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4"
        >
            <ProductCard
                v-for="product in products"
                :key="product.id"
                :product="product"
            />
        </div>
        <div
            v-else
            class="border-border text-muted-foreground rounded-xl border border-dashed p-12 text-center"
        >
            No products in this category yet.
            <Link href="/shop" class="text-primary ml-1 underline">
                Browse the shop
            </Link>
        </div>
    </section>
</template>
