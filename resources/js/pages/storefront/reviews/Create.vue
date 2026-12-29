<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Star } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatKes, productPrice } from '@/lib/format';
import type { Product } from '@/types/models';

const props = defineProps<{
    product: Product;
    alreadyReviewed: boolean;
}>();

const form = useForm<{
    rating: number;
    review: string;
    image: File | null;
}>({
    rating: 5,
    review: '',
    image: null,
});

const hoveredRating = ref(0);

const previewUrl = ref<string | null>(null);

const price = computed(() => productPrice(props.product));

const onFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    form.image = file;

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }

    previewUrl.value = file ? URL.createObjectURL(file) : null;
};

const submit = () => {
    form.post(`/product-reviews/${props.product.slug}`, {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="`Review ${product.title}`" />

    <div class="mx-auto max-w-3xl px-4 py-10 lg:px-8">
        <div class="mb-6 flex items-center gap-4">
            <img
                :src="product.image_url || '/assets/images/default_image.jpg'"
                :alt="product.title"
                class="bg-muted h-20 w-20 rounded-lg object-cover"
            />
            <div>
                <p class="text-muted-foreground text-sm">Reviewing</p>
                <h1 class="text-2xl font-bold">{{ product.title }}</h1>
                <p class="text-muted-foreground text-sm">
                    {{ formatKes(price) }}
                </p>
            </div>
        </div>

        <Alert v-if="alreadyReviewed" class="mb-6">
            <AlertTitle>You have already reviewed this product</AlertTitle>
            <AlertDescription>
                Thank you for your feedback. You can view your reviews under
                your account.
                <Link href="/shop" class="text-primary ml-1 underline">
                    Continue shopping
                </Link>
            </AlertDescription>
        </Alert>

        <Card v-else>
            <CardContent class="p-6">
                <form class="grid gap-5" @submit.prevent="submit">
                    <div class="grid gap-2">
                        <Label class="required">Your rating</Label>
                        <div class="flex items-center gap-1">
                            <button
                                v-for="star in 5"
                                :key="star"
                                type="button"
                                class="rounded p-1 transition"
                                :aria-label="`Rate ${star} out of 5`"
                                @click="form.rating = star"
                                @mouseenter="hoveredRating = star"
                                @mouseleave="hoveredRating = 0"
                            >
                                <Star
                                    class="h-7 w-7"
                                    :class="
                                        star <= (hoveredRating || form.rating)
                                            ? 'fill-amber-400 text-amber-400'
                                            : 'text-muted-foreground/40'
                                    "
                                />
                            </button>
                            <span class="text-muted-foreground ml-2 text-sm">
                                {{ form.rating }} / 5
                            </span>
                        </div>
                        <InputError :message="form.errors.rating" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="review" class="required">
                            Your review
                        </Label>
                        <Textarea
                            id="review"
                            v-model="form.review"
                            rows="6"
                            maxlength="1500"
                            placeholder="Share your experience with this product..."
                            required
                        />
                        <div class="flex justify-between text-xs">
                            <InputError :message="form.errors.review" />
                            <span class="text-muted-foreground ml-auto">
                                {{ form.review.length }} / 1500
                            </span>
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="image">Photo (optional)</Label>
                        <Input
                            id="image"
                            type="file"
                            accept="image/*"
                            @change="onFileChange"
                        />
                        <InputError :message="form.errors.image" />
                        <img
                            v-if="previewUrl"
                            :src="previewUrl"
                            alt="Selected review image"
                            class="mt-2 max-h-56 rounded-lg object-cover"
                        />
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <Button type="submit" :disabled="form.processing">
                            <Spinner v-if="form.processing" />
                            Submit review
                        </Button>
                        <Button variant="outline" as-child>
                            <Link href="/shop">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
