<script setup lang="ts">
import { Input } from '@/components/ui/input';

const modelValue = defineModel<string>({ default: '' });

const props = defineProps<{
    id?: string;
    name?: string;
    placeholder?: string;
    required?: boolean;
    autofocus?: boolean;
}>();
</script>

<template>
    <Input
        :id="props.id"
        :name="props.name"
        :placeholder="props.placeholder || '254712345678'"
        :required="props.required"
        :autofocus="props.autofocus"
        v-model="modelValue"
        autocomplete="tel"
    />
</template>
