<script setup lang="ts">
import Footer from '@/components/custom/Footer.vue';
import Navbar from '@/components/custom/Navbar/Index.vue';
import { Toaster } from '@/components/ui/sonner';

withDefaults(defineProps<{ fluid?: boolean }>(), { fluid: false });
</script>

<template>
    <div class="bg-background flex min-h-screen flex-col">
        <Navbar />
        <main class="flex-1">
            <slot />
        </main>
        <Footer />
        <Toaster rich-colors position="top-right" />
    </div>
</template>
