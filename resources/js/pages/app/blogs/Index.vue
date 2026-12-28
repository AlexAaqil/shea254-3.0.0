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
import { formatDate } from '@/lib/format';
import { getPaginationMeta } from '@/lib/pagination';
import type { Blog, Paginated } from '@/types/models';

const props = defineProps<{
    blogs: Paginated<Blog>;
    filters: { search?: string };
    count_blogs: number;
}>();

const search = ref(props.filters.search ?? '');
const meta = computed(() => getPaginationMeta(props.blogs));

const debouncedSearch = useDebounceFn((value: string) => {
    router.get(
        '/blogs',
        { search: value || undefined },
        { preserveState: true, replace: true },
    );
}, 350);

watch(search, (value) => debouncedSearch(value));
</script>

<template>
    <Head title="Blogs" />

    <div class="space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Blogs</h1>
                <p class="text-muted-foreground text-sm">
                    {{ count_blogs }} blog posts
                </p>
            </div>
            <Button as-child>
                <Link href="/blogs/create">
                    <Plus class="h-4 w-4" />
                    New blog post
                </Link>
            </Button>
        </div>

        <Input
            v-model="search"
            type="search"
            placeholder="Search blogs..."
            class="max-w-sm"
        />

        <div class="border-border bg-card overflow-x-auto rounded-xl border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Title</TableHead>
                        <TableHead>Category</TableHead>
                        <TableHead>Slug</TableHead>
                        <TableHead>Published</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="blog in blogs.data" :key="blog.id">
                        <TableCell class="font-medium">
                            {{ blog.title }}
                        </TableCell>
                        <TableCell>
                            {{ blog.blog_category?.title || '-' }}
                        </TableCell>
                        <TableCell class="text-muted-foreground text-sm">
                            {{ blog.slug }}
                        </TableCell>
                        <TableCell class="text-sm">
                            {{ formatDate(blog.created_at) }}
                        </TableCell>
                        <TableCell>
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link
                                        :href="`/blogs/${blog.id}/edit`"
                                        title="Edit"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <DeleteConfirmation
                                    :url="`/blogs/${blog.id}`"
                                    title="Delete blog post?"
                                    :description="`This will delete ${blog.title}.`"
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
                    <TableRow v-if="blogs.data.length === 0">
                        <TableCell
                            colspan="5"
                            class="text-muted-foreground py-8 text-center"
                        >
                            No blog posts found.
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Pagination :meta="meta" />
    </div>
</template>
