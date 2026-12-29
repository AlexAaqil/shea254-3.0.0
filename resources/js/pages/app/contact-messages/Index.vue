<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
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
import type { CommentMessage, Paginated } from '@/types/models';

const props = defineProps<{
    messages: Paginated<CommentMessage>;
    filters: { search?: string };
    count_messages: number;
}>();

const search = ref(props.filters.search ?? '');
const meta = computed(() => getPaginationMeta(props.messages));

const debouncedSearch = useDebounceFn((value: string) => {
    router.get(
        '/contact-messages',
        { search: value || undefined },
        { preserveState: true, replace: true },
    );
}, 350);

watch(search, (value) => debouncedSearch(value));
</script>

<template>
    <Head title="Contact Messages" />

    <div class="space-y-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-bold">Contact messages</h1>
            <p class="text-muted-foreground text-sm">
                {{ count_messages }} messages from customers
            </p>
        </div>

        <Input
            v-model="search"
            type="search"
            placeholder="Search by name or email..."
            class="max-w-sm"
        />

        <div class="border-border bg-card overflow-x-auto rounded-xl border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>From</TableHead>
                        <TableHead>Contact</TableHead>
                        <TableHead>Message</TableHead>
                        <TableHead>Received</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="message in messages.data"
                        :key="message.id"
                    >
                        <TableCell class="font-medium">
                            {{ message.full_name }}
                        </TableCell>
                        <TableCell>
                            <p class="text-sm">{{ message.email }}</p>
                            <p class="text-muted-foreground text-xs">
                                {{ message.phone_number }}
                            </p>
                        </TableCell>
                        <TableCell class="max-w-md">
                            <p class="line-clamp-2 text-sm">
                                {{ message.message }}
                            </p>
                        </TableCell>
                        <TableCell class="text-sm">
                            {{ formatDate(message.created_at) }}
                        </TableCell>
                        <TableCell>
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link
                                        :href="`/contact-messages/${message.id}/edit`"
                                        title="View"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <DeleteConfirmation
                                    :url="`/contact-messages/${message.id}`"
                                    title="Delete message?"
                                    description="This message will be deleted permanently."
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
                    <TableRow v-if="messages.data.length === 0">
                        <TableCell
                            colspan="5"
                            class="text-muted-foreground py-8 text-center"
                        >
                            No messages found.
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Pagination :meta="meta" />
    </div>
</template>
