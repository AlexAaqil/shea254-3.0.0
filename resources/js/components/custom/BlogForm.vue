<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type { Blog, BlogCategory } from '@/types/models';

const props = defineProps<{
    blog?: Blog;
    categories: BlogCategory[];
}>();

const isEdit = computed(() => Boolean(props.blog?.id));
const previewUrl = ref<string | null>(props.blog?.image_url ?? null);

const form = useForm<{
    title: string;
    category_id: string;
    content: string;
    image: File | null;
}>({
    title: props.blog?.title ?? '',
    category_id: props.blog?.category_id ? String(props.blog.category_id) : '',
    content: props.blog?.content ?? '',
    image: null,
});

const onFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    form.image = file;

    if (
        typeof window !== 'undefined' &&
        previewUrl.value?.startsWith('blob:')
    ) {
        URL.revokeObjectURL(previewUrl.value);
    }

    previewUrl.value = file ? URL.createObjectURL(file) : null;
};

const submit = () => {
    const options = { forceFormData: true, preserveScroll: true };

    if (isEdit.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            `/blogs/${props.blog?.id}`,
            options,
        );
    } else {
        form.post('/blogs', options);
    }
};
</script>

<template>
    <form
        class="border-border bg-card mx-auto max-w-3xl space-y-5 rounded-xl border p-5"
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

        <div class="grid gap-2">
            <Label for="category_id">Category</Label>
            <select
                id="category_id"
                v-model="form.category_id"
                class="border-input bg-background h-9 w-full rounded-md border px-3 text-sm shadow-xs outline-none"
            >
                <option value="">No category</option>
                <option
                    v-for="category in categories"
                    :key="category.id"
                    :value="String(category.id)"
                >
                    {{ category.title }}
                </option>
            </select>
            <InputError :message="form.errors.category_id" />
        </div>

        <div class="grid gap-2">
            <Label for="content" class="required">Content</Label>
            <Textarea
                id="content"
                v-model="form.content"
                rows="14"
                placeholder="Write your blog post..."
                required
            />
            <InputError :message="form.errors.content" />
        </div>

        <div class="grid gap-2">
            <Label for="image">Cover image</Label>
            <Input
                id="image"
                type="file"
                accept="image/png,image/jpeg,image/webp"
                @change="onFileChange"
            />
            <p class="text-muted-foreground text-xs">
                PNG, JPG or WebP, up to 2MB.
            </p>
            <InputError :message="form.errors.image" />
            <img
                v-if="previewUrl"
                :src="previewUrl"
                alt="Cover preview"
                class="mt-2 aspect-video max-w-md rounded-lg object-cover"
            />
        </div>

        <div class="flex flex-wrap gap-3">
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                {{ isEdit ? 'Update blog post' : 'Publish blog post' }}
            </Button>
            <Button variant="outline" as-child>
                <a href="/blogs">Cancel</a>
            </Button>
        </div>
    </form>
</template>
