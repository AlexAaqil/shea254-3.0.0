<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays } from '@lucide/vue';
import { computed } from 'vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Card, CardContent } from '@/components/ui/card';
import { formatDate } from '@/lib/format';
import { getPaginationMeta } from '@/lib/pagination';
import type { Blog, Paginated } from '@/types/models';

const props = defineProps<{
    blogs: Paginated<Blog>;
}>();

const meta = computed(() => getPaginationMeta(props.blogs));
</script>

<template>
    <Head title="Blog">
        <meta
            name="description"
            content="Skincare tips, guides and news from Shea254."
        />
    </Head>

    <section class="bg-muted/40 py-12">
        <div class="mx-auto max-w-7xl px-4 text-center lg:px-8">
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
                Shea254 Journal
            </h1>
            <p class="text-muted-foreground mx-auto mt-3 max-w-2xl">
                Skincare tips, ingredient stories and news from our workshop.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-10 lg:px-8">
        <div
            v-if="blogs.data.length"
            class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
        >
            <Card
                v-for="blog in blogs.data"
                :key="blog.id"
                class="flex flex-col overflow-hidden"
            >
                <Link :href="`/blog/${blog.slug}`" class="block">
                    <img
                        v-if="blog.image_url"
                        :src="blog.image_url"
                        :alt="blog.title"
                        class="bg-muted aspect-video w-full object-cover"
                        loading="lazy"
                    />
                    <div
                        v-else
                        class="bg-muted text-muted-foreground flex aspect-video items-center justify-center text-sm"
                    >
                        Shea254
                    </div>
                </Link>
                <CardContent class="flex flex-1 flex-col gap-3 p-5">
                    <div
                        class="text-muted-foreground flex items-center gap-2 text-xs"
                    >
                        <CalendarDays class="h-3.5 w-3.5" />
                        <span>{{ formatDate(blog.created_at) }}</span>
                        <span v-if="blog.blog_category">
                            &middot; {{ blog.blog_category.title }}
                        </span>
                    </div>
                    <Link
                        :href="`/blog/${blog.slug}`"
                        class="hover:text-primary line-clamp-2 text-lg font-semibold transition-colors"
                    >
                        {{ blog.title }}
                    </Link>
                    <p class="text-muted-foreground line-clamp-3 text-sm">
                        {{ blog.content.replace(/<[^>]*>/g, '').slice(0, 160) }}
                    </p>
                    <Link
                        :href="`/blog/${blog.slug}`"
                        class="text-primary mt-auto text-sm font-medium hover:underline"
                    >
                        Read more
                    </Link>
                </CardContent>
            </Card>
        </div>
        <div
            v-else
            class="border-border text-muted-foreground rounded-xl border border-dashed p-12 text-center"
        >
            No blog posts published yet.
        </div>

        <Pagination :meta="meta" />
    </section>
</template>
