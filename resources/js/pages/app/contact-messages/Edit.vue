<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Mail, Phone } from '@lucide/vue';
import DeleteConfirmation from '@/components/custom/DeleteConfirmation.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDate } from '@/lib/format';
import type { CommentMessage } from '@/types/models';

defineProps<{
    message: CommentMessage;
}>();
</script>

<template>
    <Head title="Contact Message" />

    <div class="mx-auto max-w-2xl p-4 md:p-6">
        <Link
            href="/contact-messages"
            class="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-1 text-sm"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to messages
        </Link>

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">{{ message.full_name }}</h1>
                <p class="text-muted-foreground text-sm">
                    Received {{ formatDate(message.created_at) }}
                </p>
            </div>
            <DeleteConfirmation
                :url="`/contact-messages/${message.id}`"
                title="Delete message?"
                description="This message will be deleted permanently."
                confirm-text="Delete"
            >
                <template #trigger>
                    <Button variant="outline" class="text-destructive">
                        Delete
                    </Button>
                </template>
            </DeleteConfirmation>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Message</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="text-muted-foreground flex flex-wrap gap-4 text-sm">
                    <a
                        :href="`mailto:${message.email}`"
                        class="hover:text-foreground flex items-center gap-1.5"
                    >
                        <Mail class="h-4 w-4" />
                        {{ message.email }}
                    </a>
                    <a
                        :href="`tel:${message.phone_number}`"
                        class="hover:text-foreground flex items-center gap-1.5"
                    >
                        <Phone class="h-4 w-4" />
                        {{ message.phone_number }}
                    </a>
                </div>
                <p class="whitespace-pre-line">{{ message.message }}</p>
            </CardContent>
        </Card>
    </div>
</template>
