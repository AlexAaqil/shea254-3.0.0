<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Star, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useDebounceFn } from '@vueuse/core';
import DeleteConfirmation from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Badge } from '@/components/ui/badge';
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
import { formatDate } from '@/lib/format';
import { getPaginationMeta } from '@/lib/pagination';
import type { Paginated, ProductReview } from '@/types/models';

const props = defineProps<{
    reviews: Paginated<ProductReview>;
    filters: { search?: string };
    count_reviews: number;
}>();

const search = ref(props.filters.search ?? '');
const meta = computed(() => getPaginationMeta(props.reviews));

const debouncedSearch = useDebounceFn((value: string) => {
    router.get(
        '/product-reviews',
        { search: value || undefined },
        { preserveState: true, replace: true },
    );
}, 350);

watch(search, (value) => debouncedSearch(value));
</script>

<template>
    <Head title="Product Reviews" />

    <div class="space-y-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-bold">Product reviews</h1>
            <p class="text-muted-foreground text-sm">
                {{ count_reviews }} reviews submitted by customers
            </p>
        </div>

        <Input
            v-model="search"
            type="search"
            placeholder="Search by customer name or email..."
            class="max-w-sm"
        />

        <div class="border-border bg-card overflow-x-auto rounded-xl border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Product</TableHead>
                        <TableHead>Customer</TableHead>
                        <TableHead>Rating</TableHead>
                        <TableHead>Review</TableHead>
                        <TableHead>Visible</TableHead>
                        <TableHead>Order</TableHead>
                        <TableHead>Date</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="review in reviews.data" :key="review.id">
                        <TableCell class="font-medium">
                            {{ review.product?.title || '-' }}
                        </TableCell>
                        <TableCell>
                            <p>
                                {{
                                    review.user?.full_name ||
                                    review.user?.name ||
                                    [
                                        review.user?.first_name,
                                        review.user?.last_name,
                                    ]
                                        .filter(Boolean)
                                        .join(' ') ||
                                    '-'
                                }}
                            </p>
                            <p class="text-muted-foreground text-xs">
                                {{ review.user?.email }}
                            </p>
                        </TableCell>
                        <TableCell>
                            <span class="flex items-center gap-1">
                                <Star
                                    class="h-4 w-4 fill-amber-400 text-amber-400"
                                />
                                {{ review.rating }}
                            </span>
                        </TableCell>
                        <TableCell class="max-w-xs">
                            <p class="line-clamp-2 text-sm">
                                {{ review.review }}
                            </p>
                        </TableCell>
                        <TableCell>
                            <Badge
                                :variant="
                                    review.is_visible ? 'default' : 'secondary'
                                "
                            >
                                {{ review.is_visible ? 'Yes' : 'No' }}
                            </Badge>
                        </TableCell>
                        <TableCell>{{ review.ordering ?? 0 }}</TableCell>
                        <TableCell class="text-sm">
                            {{ formatDate(review.created_at) }}
                        </TableCell>
                        <TableCell>
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link
                                        :href="`/product-reviews/${review.id}/edit`"
                                        title="Edit"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <DeleteConfirmation
                                    :url="`/product-reviews/${review.id}`"
                                    title="Delete review?"
                                    description="This review will be deleted permanently."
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
                    <TableRow v-if="reviews.data.length === 0">
                        <TableCell
                            colspan="8"
                            class="text-muted-foreground py-8 text-center"
                        >
                            No reviews found.
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Pagination :meta="meta" />
    </div>
</template>
