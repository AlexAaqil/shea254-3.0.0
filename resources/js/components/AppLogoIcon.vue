<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <div class="image" :class="className">
        <img src="/assets/images/shea254-logo.jpg" alt="Shea254 Logo" />
    </div>
</template>
