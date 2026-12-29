<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useDebounceFn } from '@vueuse/core';
import DeleteConfirmation from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { getPaginationMeta } from '@/lib/pagination';
import type { Paginated, ProductCategory } from '@/types/models';

const props = defineProps<{
    categories: Paginated<ProductCategory>;
    filters: { search?: string };
    count_categories: number;
}>();

const search = ref(props.filters.search ?? '');
const meta = computed(() => getPaginationMeta(props.categories));

const debouncedSearch = useDebounceFn((value: string) => {
    router.get(
        '/product-categories',
        { search: value || undefined },
        { preserveState: true, replace: true },
    );
}, 350);

watch(search, (value) => debouncedSearch(value));
</script>

<template>
    <Head title="Product Categories" />

    <div class="space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Product categories</h1>
                <p class="text-muted-foreground text-sm">
                    {{ count_categories }} categories
                </p>
            </div>
            <Button as-child>
                <Link href="/product-categories/create">
                    <Plus class="h-4 w-4" />
                    New category
                </Link>
            </Button>
        </div>

        <Input
            v-model="search"
            type="search"
            placeholder="Search categories..."
            class="max-w-sm"
        />

        <div class="border-border bg-card overflow-x-auto rounded-xl border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Title</TableHead>
                        <TableHead>Slug</TableHead>
                        <TableHead>Products</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="category in categories.data"
                        :key="category.id"
                    >
                        <TableCell class="font-medium">
                            {{ category.title }}
                        </TableCell>
                        <TableCell class="text-muted-foreground">
                            {{ category.slug }}
                        </TableCell>
                        <TableCell>
                            {{ category.products_count ?? 0 }}
                        </TableCell>
                        <TableCell>
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link
                                        :href="`/product-categories/${category.id}/edit`"
                                        title="Edit"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <DeleteConfirmation
                                    :url="`/product-categories/${category.id}`"
                                    title="Delete category?"
                                    :description="`This will delete ${category.title}.`"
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
                    <TableRow v-if="categories.data.length === 0">
                        <TableCell
                            colspan="4"
                            class="text-muted-foreground py-8 text-center"
                        >
                            No categories found.
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Pagination :meta="meta" />
    </div>
</template>
