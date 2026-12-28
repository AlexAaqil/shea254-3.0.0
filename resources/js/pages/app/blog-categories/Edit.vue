<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

const props = defineProps<{
    blog_category: { id: number; title: string };
}>();

const form = useForm({ title: props.blog_category.title });

const submit = () => {
    form.put(`/blog-categories/${props.blog_category.id}`);
};
</script>

<template>
    <Head title="Edit Blog Category" />

    <div class="mx-auto max-w-xl p-4 md:p-6">
        <Link
            href="/blog-categories"
            class="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-1 text-sm"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to blog categories
        </Link>
        <h1 class="mb-6 text-2xl font-bold">Edit blog category</h1>

        <form
            class="border-border bg-card space-y-4 rounded-xl border p-5"
            @submit.prevent="submit"
        >
            <div class="grid gap-2">
                <Label for="title" class="required">Title</Label>
                <Input
                    id="title"
                    v-model="form.title"
                    maxlength="200"
                    autofocus
                    required
                />
                <InputError :message="form.errors.title" />
            </div>
            <div class="flex gap-3">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Update category
                </Button>
                <Button variant="outline" as-child>
                    <Link href="/blog-categories">Cancel</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
