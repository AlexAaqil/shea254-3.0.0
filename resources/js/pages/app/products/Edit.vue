<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import ProductForm from '@/components/custom/ProductForm.vue';
import type {
    Product,
    ProductCategory,
    ProductMeasurement,
} from '@/types/models';

defineProps<{
    product: Product;
    categories: ProductCategory[];
    measurements: ProductMeasurement[];
}>();
</script>

<template>
    <Head :title="`Edit ${product.title}`" />

    <div class="p-4 md:p-6">
        <div class="mb-6">
            <Link
                href="/products"
                class="text-muted-foreground hover:text-foreground mb-2 inline-flex items-center gap-1 text-sm"
            >
                <ArrowLeft class="h-4 w-4" />
                Back to products
            </Link>
            <h1 class="text-2xl font-bold">Edit product</h1>
            <p class="text-muted-foreground text-sm">{{ product.title }}</p>
        </div>

        <ProductForm
            :product="product"
            :categories="categories"
            :measurements="measurements"
        />
    </div>
</template>
