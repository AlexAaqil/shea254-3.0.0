<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, EyeOff, Pencil, Plus, Star, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useDebounceFn } from '@vueuse/core';
import DeleteConfirmation from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatKes, productPrice } from '@/lib/format';
import { getPaginationMeta } from '@/lib/pagination';
import type { Paginated, Product } from '@/types/models';

const props = defineProps<{
    products: Paginated<Product>;
    filters: { search?: string; filter?: string | null };
    count_products: number;
    count_invisible: number;
    count_featured: number;
    count_out_of_stock: number;
}>();

const search = ref(props.filters.search ?? '');
const activeFilter = ref(props.filters.filter ?? '');
const meta = computed(() => getPaginationMeta(props.products));

const applyFilter = (filter: string) => {
    activeFilter.value = activeFilter.value === filter ? '' : filter;
    router.get(
        '/products',
        {
            search: search.value || undefined,
            filter: activeFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const debouncedSearch = useDebounceFn((value: string) => {
    router.get(
        '/products',
        {
            search: value || undefined,
            filter: activeFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}, 350);

watch(search, (value) => debouncedSearch(value));

const toggleFeatured = (product: Product) => {
    router.patch(
        `/products/${product.id}/toggle-featured`,
        {},
        { preserveScroll: true },
    );
};

const toggleVisibility = (product: Product) => {
    router.patch(
        `/products/${product.id}/toggle-visibility`,
        {},
        { preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Products" />

    <div class="space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Products</h1>
                <p class="text-muted-foreground text-sm">
                    {{ count_products }} products in your catalogue
                </p>
            </div>
            <Button as-child>
                <Link href="/products/create">
                    <Plus class="h-4 w-4" />
                    New product
                </Link>
            </Button>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardContent class="p-4">
                    <p class="text-muted-foreground text-xs">Total</p>
                    <p class="text-2xl font-bold">{{ count_products }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="p-4">
                    <p class="text-muted-foreground text-xs">Featured</p>
                    <p class="text-2xl font-bold">{{ count_featured }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="p-4">
                    <p class="text-muted-foreground text-xs">Invisible</p>
                    <p class="text-2xl font-bold">{{ count_invisible }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="p-4">
                    <p class="text-muted-foreground text-xs">Out of stock</p>
                    <p class="text-2xl font-bold">{{ count_out_of_stock }}</p>
                </CardContent>
            </Card>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :class="{
                        'bg-primary text-primary-foreground': !activeFilter,
                    }"
                    @click="applyFilter('')"
                >
                    All
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :class="{
                        'bg-primary text-primary-foreground':
                            activeFilter === 'featured',
                    }"
                    @click="applyFilter('featured')"
                >
                    Featured
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :class="{
                        'bg-primary text-primary-foreground':
                            activeFilter === 'invisible',
                    }"
                    @click="applyFilter('invisible')"
                >
                    Invisible
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :class="{
                        'bg-primary text-primary-foreground':
                            activeFilter === 'out_of_stock',
                    }"
                    @click="applyFilter('out_of_stock')"
                >
                    Out of stock
                </Button>
            </div>
            <Input
                v-model="search"
                type="search"
                placeholder="Search products..."
                class="w-full sm:w-72"
            />
        </div>

        <div class="border-border bg-card overflow-x-auto rounded-xl border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Product</TableHead>
                        <TableHead>Category</TableHead>
                        <TableHead>Price</TableHead>
                        <TableHead>Stock</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="product in products.data"
                        :key="product.id"
                    >
                        <TableCell>
                            <div class="flex items-center gap-3">
                                <img
                                    :src="
                                        product.image_url ||
                                        '/assets/images/default_image.jpg'
                                    "
                                    :alt="product.title"
                                    class="bg-muted h-12 w-12 rounded-md object-cover"
                                />
                                <div>
                                    <p class="font-medium">
                                        {{ product.title }}
                                    </p>
                                    <p
                                        v-if="product.product_code"
                                        class="text-muted-foreground text-xs"
                                    >
                                        Code: {{ product.product_code }}
                                    </p>
                                </div>
                            </div>
                        </TableCell>
                        <TableCell>{{
                            product.category_title || '-'
                        }}</TableCell>
                        <TableCell>
                            {{ formatKes(productPrice(product)) }}
                            <span
                                v-if="product.has_discount"
                                class="text-muted-foreground block text-xs line-through"
                            >
                                {{ formatKes(product.selling_price) }}
                            </span>
                        </TableCell>
                        <TableCell>
                            <span
                                :class="
                                    Number(product.stock_count ?? 0) <= 0
                                        ? 'text-destructive font-medium'
                                        : ''
                                "
                            >
                                {{ product.stock_count ?? 0 }}
                            </span>
                        </TableCell>
                        <TableCell>
                            <div class="flex flex-wrap gap-1">
                                <Badge
                                    :variant="
                                        product.is_visible
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    {{
                                        product.is_visible
                                            ? 'Visible'
                                            : 'Hidden'
                                    }}
                                </Badge>
                                <Badge
                                    v-if="product.featured"
                                    variant="outline"
                                >
                                    Featured
                                </Badge>
                            </div>
                        </TableCell>
                        <TableCell>
                            <div class="flex justify-end gap-1">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    :title="
                                        product.featured
                                            ? 'Unfeature'
                                            : 'Feature'
                                    "
                                    @click="toggleFeatured(product)"
                                >
                                    <Star
                                        class="h-4 w-4"
                                        :class="{
                                            'fill-amber-400 text-amber-400':
                                                product.featured,
                                        }"
                                    />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    :title="
                                        product.is_visible ? 'Hide' : 'Show'
                                    "
                                    @click="toggleVisibility(product)"
                                >
                                    <EyeOff
                                        v-if="product.is_visible"
                                        class="h-4 w-4"
                                    />
                                    <Eye v-else class="h-4 w-4" />
                                </Button>
                                <Button variant="ghost" size="icon" as-child>
                                    <Link
                                        :href="`/products/${product.id}/edit`"
                                        title="Edit"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <DeleteConfirmation
                                    :url="`/products/${product.id}`"
                                    title="Delete product?"
                                    :description="`This will permanently delete ${product.title}.`"
                                    confirm-text="Delete"
                                >
                                    <template #trigger>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive"
                                            title="Delete"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </template>
                                </DeleteConfirmation>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="products.data.length === 0">
                        <TableCell
                            colspan="6"
                            class="text-muted-foreground py-8 text-center"
                        >
                            No products found.
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Pagination :meta="meta" />
    </div>
</template>
