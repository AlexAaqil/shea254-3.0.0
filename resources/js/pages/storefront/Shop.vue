<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import ProductCard from '@/components/custom/ProductCard.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { getPaginationMeta } from '@/lib/pagination';
import type { Paginated, Product, ProductCategory } from '@/types/models';

const props = defineProps<{
    categories: ProductCategory[];
    products: Paginated<Product>;
    count_products: number;
    filters: { search?: string };
}>();

const search = ref(props.filters?.search ?? '');
const meta = computed(() => getPaginationMeta(props.products));

const applySearch = () => {
    router.get(
        '/shop',
        { search: search.value || undefined },
        { preserveState: true, replace: true },
    );
};
</script>

<template>
    <Head title="Shop" />

    <section class="bg-muted/40 py-10">
        <div class="mx-auto max-w-7xl px-4 lg:px-8">
            <div
                class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between"
            >
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Shop</h1>
                    <p class="text-muted-foreground mt-2">
                        {{ count_products }} products available
                    </p>
                </div>

                <form
                    class="flex w-full gap-2 md:w-[28rem]"
                    role="search"
                    @submit.prevent="applySearch"
                >
                    <Input
                        v-model="search"
                        type="search"
                        :placeholder="`Search ${count_products} products by title...`"
                        aria-label="Search products"
                        class="bg-background h-11 rounded-full px-4"
                    />
                    <Button
                        type="submit"
                        class="h-11 shrink-0 rounded-full px-5"
                    >
                        <Search class="h-4 w-4" />
                        <span class="ml-1.5">Search</span>
                    </Button>
                </form>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-8 lg:px-8">
        <div class="mb-6 flex flex-wrap gap-2">
            <Button variant="secondary" size="sm" as-child>
                <Link href="/shop">All</Link>
            </Button>
            <Button
                v-for="category in categories"
                :key="category.id"
                variant="outline"
                size="sm"
                as-child
            >
                <Link :href="`/products/categorized/${category.slug}`">
                    {{ category.title }}
                </Link>
            </Button>
        </div>

        <div
            v-if="products.data.length"
            class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4"
        >
            <ProductCard
                v-for="product in products.data"
                :key="product.id"
                :product="product"
            />
        </div>
        <div
            v-else
            class="border-border text-muted-foreground rounded-xl border border-dashed p-12 text-center"
        >
            No products found.
            <Link
                v-if="search"
                href="/shop"
                class="text-primary ml-1 underline"
            >
                Clear search
            </Link>
        </div>

        <Pagination :meta="meta" />
    </section>
</template>
