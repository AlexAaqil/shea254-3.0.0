<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, CalendarDays } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import type { Blog } from '@/types/models';

defineProps<{
    blog: Blog;
    image_url?: string | null;
}>();
</script>

<template>
    <Head :title="blog.title">
        <meta
            name="description"
            :content="blog.content.replace(/<[^>]*>/g, '').slice(0, 160)"
        />
        <meta property="og:title" :content="blog.title" />
        <meta property="og:type" content="article" />
        <meta v-if="image_url" property="og:image" :content="image_url" />
    </Head>

    <article class="mx-auto max-w-3xl px-4 py-10 lg:px-8">
        <Button variant="ghost" size="sm" class="mb-6 -ml-2" as-child>
            <Link href="/blog">
                <ArrowLeft class="h-4 w-4" />
                All articles
            </Link>
        </Button>

        <div
            class="text-muted-foreground mb-3 flex flex-wrap items-center gap-2 text-sm"
        >
            <CalendarDays class="h-4 w-4" />
            <span>{{ formatDate(blog.created_at) }}</span>
            <span v-if="blog.blog_category">
                &middot; {{ blog.blog_category.title }}
            </span>
        </div>

        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
            {{ blog.title }}
        </h1>

        <img
            v-if="image_url || blog.image_url"
            :src="image_url || blog.image_url || ''"
            :alt="blog.title"
            class="bg-muted mt-6 aspect-video w-full rounded-2xl object-cover"
        />

        <div
            class="prose dark:prose-invert mt-8 max-w-none whitespace-pre-line"
        >
            {{ blog.content }}
        </div>

        <div class="mt-10 border-t pt-6">
            <Button as-child>
                <Link href="/shop">Shop skincare products</Link>
            </Button>
        </div>
    </article>
</template>
