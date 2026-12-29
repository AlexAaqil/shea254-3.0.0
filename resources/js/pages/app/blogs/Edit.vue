<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import BlogForm from '@/components/custom/BlogForm.vue';
import type { Blog, BlogCategory } from '@/types/models';

defineProps<{
    blog: Blog;
    categories: BlogCategory[];
}>();
</script>

<template>
    <Head title="Edit Blog Post" />

    <div class="p-4 md:p-6">
        <div class="mx-auto mb-6 max-w-3xl">
            <Link
                href="/blogs"
                class="text-muted-foreground hover:text-foreground mb-2 inline-flex items-center gap-1 text-sm"
            >
                <ArrowLeft class="h-4 w-4" />
                Back to blogs
            </Link>
            <h1 class="text-2xl font-bold">Edit blog post</h1>
        </div>
        <BlogForm :blog="blog" :categories="categories" />
    </div>
</template>
