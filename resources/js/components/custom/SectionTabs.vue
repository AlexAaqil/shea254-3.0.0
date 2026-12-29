<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { SectionNavItem } from '@/lib/sectionNav';

defineProps<{
    items: SectionNavItem[];
}>();

const { currentUrl } = useCurrentUrl();

const isActive = (href: string): boolean =>
    currentUrl.value === href || currentUrl.value.startsWith(`${href}/`);
</script>

<template>
    <nav
        class="bg-muted/50 border-border inline-flex max-w-full flex-wrap gap-1 overflow-x-auto rounded-lg border p-1"
        aria-label="Section navigation"
    >
        <Link
            v-for="item in items"
            :key="item.href"
            :href="item.href"
            class="rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors"
            :class="
                isActive(item.href)
                    ? 'bg-primary text-primary-foreground shadow-sm'
                    : 'text-muted-foreground hover:bg-background hover:text-foreground'
            "
            :aria-current="isActive(item.href) ? 'page' : undefined"
        >
            {{ item.title }}
        </Link>
    </nav>
</template>
