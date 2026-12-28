<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Star } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatDate } from '@/lib/format';
import type { ProductReview } from '@/types/models';

const props = defineProps<{
    product_review: ProductReview;
}>();

const form = useForm({
    ordering: props.product_review.ordering ?? 0,
    is_visible: props.product_review.is_visible ?? false,
});

const submit = () => {
    form.put(`/product-reviews/${props.product_review.id}`);
};
</script>

<template>
    <Head title="Edit Product Review" />

    <div class="mx-auto max-w-2xl p-4 md:p-6">
        <Link
            href="/product-reviews"
            class="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-1 text-sm"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to reviews
        </Link>
        <h1 class="mb-6 text-2xl font-bold">Edit review</h1>

        <div
            class="border-border bg-card mb-6 space-y-3 rounded-xl border p-5 text-sm"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-semibold">
                    {{ product_review.product?.title || 'Deleted product' }}
                </p>
                <span class="flex items-center gap-1">
                    <Star class="h-4 w-4 fill-amber-400 text-amber-400" />
                    {{ product_review.rating }} / 5
                </span>
            </div>
            <p>
                By
                {{
                    product_review.user?.full_name ||
                    product_review.user?.name ||
                    [
                        product_review.user?.first_name,
                        product_review.user?.last_name,
                    ]
                        .filter(Boolean)
                        .join(' ') ||
                    'Unknown customer'
                }}
                <span class="text-muted-foreground">
                    ({{ product_review.user?.email }})
                </span>
                &middot; {{ formatDate(product_review.created_at) }}
            </p>
            <p class="text-muted-foreground whitespace-pre-line">
                {{ product_review.review }}
            </p>
            <img
                v-if="product_review.image"
                :src="`/storage/reviews/${product_review.image}`"
                alt="Review image"
                class="max-h-48 rounded-lg object-cover"
            />
        </div>

        <form
            class="border-border bg-card space-y-4 rounded-xl border p-5"
            @submit.prevent="submit"
        >
            <div class="grid gap-2">
                <Label for="ordering" class="required">Ordering</Label>
                <Input
                    id="ordering"
                    v-model="form.ordering"
                    type="number"
                    min="0"
                    required
                />
                <InputError :message="form.errors.ordering" />
            </div>
            <label class="flex items-center gap-3 text-sm">
                <Checkbox
                    :model-value="form.is_visible"
                    @update:model-value="
                        (value: boolean | 'indeterminate') =>
                            (form.is_visible = value === true)
                    "
                />
                <span>Visible on the storefront</span>
            </label>
            <div class="flex flex-wrap gap-3">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Update review
                </Button>
                <Button variant="outline" as-child>
                    <Link href="/product-reviews">Cancel</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
