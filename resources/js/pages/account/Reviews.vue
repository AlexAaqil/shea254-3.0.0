<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { MessageSquare, Star } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDate } from '@/lib/format';
import type { ProductReview } from '@/types/models';

const props = defineProps<{
    reviews: ProductReview[];
    count_reviews: number;
}>();

const reviews = computed(() => props.reviews ?? []);
</script>

<template>
    <Head title="My Reviews" />

    <div class="mx-auto max-w-4xl px-4 py-10 lg:px-8">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">My reviews</h1>
                <p class="text-muted-foreground mt-1">
                    {{ count_reviews }}
                    {{ count_reviews === 1 ? 'review' : 'reviews' }} submitted
                </p>
            </div>
            <Button variant="outline" as-child>
                <Link href="/shop">Browse products</Link>
            </Button>
        </div>

        <div
            v-if="reviews.length === 0"
            class="border-border flex flex-col items-center rounded-xl border border-dashed p-12 text-center"
        >
            <MessageSquare class="text-muted-foreground mb-4 h-12 w-12" />
            <h2 class="text-xl font-semibold">No reviews yet</h2>
            <p class="text-muted-foreground mt-2">
                Share your experience with the products you have tried.
            </p>
            <Button class="mt-6" as-child>
                <Link href="/shop">Find a product to review</Link>
            </Button>
        </div>

        <div v-else class="space-y-4">
            <Card v-for="review in reviews" :key="review.id">
                <CardContent class="space-y-3 p-5">
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div>
                            <Link
                                v-if="review.product"
                                :href="`/products/details/${review.product.slug}`"
                                class="hover:text-primary font-semibold transition-colors"
                            >
                                {{ review.product.title }}
                            </Link>
                            <p class="text-muted-foreground text-xs">
                                {{ formatDate(review.created_at) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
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
                            <Badge
                                :variant="
                                    review.is_visible ? 'default' : 'secondary'
                                "
                            >
                                {{
                                    review.is_visible ? 'Published' : 'Pending'
                                }}
                            </Badge>
                        </div>
                    </div>
                    <p class="text-sm whitespace-pre-line">
                        {{ review.review }}
                    </p>
                    <img
                        v-if="review.image"
                        :src="`/storage/reviews/${review.image}`"
                        alt="Review image"
                        class="max-h-56 rounded-lg object-cover"
                    />
                </CardContent>
            </Card>
        </div>
    </div>
</template>
