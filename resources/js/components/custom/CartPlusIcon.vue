<script setup lang="ts">
import { Plus, ShoppingCart } from '@lucide/vue';
import { cn } from '@/lib/utils';

const props = withDefaults(defineProps<{ class?: string }>(), {
    class: 'h-4 w-4',
});
</script>

<template>
    <span
        class="relative inline-flex shrink-0"
        :class="cn(props.class)"
        aria-hidden="true"
    >
        <ShoppingCart class="h-full w-full" />
        <span
            class="bg-primary text-primary-foreground absolute -top-1 -right-1 flex aspect-square h-1/2 items-center justify-center rounded-full"
        >
            <Plus class="h-[70%] w-[70%] stroke-[3]" />
        </span>
    </span>
</template>
