<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Toaster } from '@/components/ui/sonner';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="bg-muted/30 flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10"
    >
        <div class="w-full max-w-md">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link
                        href="/"
                        class="flex flex-col items-center gap-2 font-medium"
                    >
                        <img
                            src="/assets/images/shea254-logo.jpg"
                            alt="Shea254"
                            class="h-16 w-16 rounded-full object-cover shadow"
                        />
                        <span class="text-lg font-bold">Shea254</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-2xl font-semibold">{{ title }}</h1>
                        <p
                            v-if="description"
                            class="text-muted-foreground text-center text-sm"
                        >
                            {{ description }}
                        </p>
                    </div>
                </div>
                <div
                    class="bg-card text-card-foreground rounded-xl border p-6 shadow-sm"
                >
                    <slot />
                </div>
                <div class="text-center text-sm">
                    <Link
                        href="/"
                        class="text-muted-foreground hover:text-foreground"
                    >
                        &larr; Back to Shea254
                    </Link>
                </div>
            </div>
        </div>
        <Toaster rich-colors position="top-right" />
    </div>
</template>
