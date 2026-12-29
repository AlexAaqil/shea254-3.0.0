<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import ProductForm from '@/components/custom/ProductForm.vue';
import type { ProductCategory, ProductMeasurement } from '@/types/models';

defineProps<{
    categories: ProductCategory[];
    measurements: ProductMeasurement[];
}>();
</script>

<template>
    <Head title="Create Product" />

    <div class="p-4 md:p-6">
        <div class="mb-6">
            <Link
                href="/products"
                class="text-muted-foreground hover:text-foreground mb-2 inline-flex items-center gap-1 text-sm"
            >
                <ArrowLeft class="h-4 w-4" />
                Back to products
            </Link>
            <h1 class="text-2xl font-bold">Create product</h1>
        </div>

        <ProductForm :categories="categories" :measurements="measurements" />
    </div>
</template>
