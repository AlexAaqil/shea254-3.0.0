<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import SectionTabs from '@/components/custom/SectionTabs.vue';
import { Toaster } from '@/components/ui/sonner';
import { buildBreadcrumbs } from '@/lib/breadcrumbs';
import { sectionTabsFor } from '@/lib/sectionNav';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();

const effectiveBreadcrumbs = computed<BreadcrumbItem[]>(() =>
    props.breadcrumbs.length > 0
        ? props.breadcrumbs
        : buildBreadcrumbs(page.url),
);

const sectionTabs = computed(() => sectionTabsFor(page.url));
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <AppSidebarHeader :breadcrumbs="effectiveBreadcrumbs" />
            <div
                v-if="sectionTabs.length > 0"
                class="px-4 pt-4 md:px-6 md:pt-6"
            >
                <SectionTabs :items="sectionTabs" />
            </div>
            <slot />
        </AppContent>
        <Toaster />
    </AppShell>
</template>
