<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

const props = defineProps<{
    product_measurement: { id: number; measurement_name: string };
}>();

const form = useForm({
    measurement_name: props.product_measurement.measurement_name,
});

const submit = () => {
    form.put(`/product-measurements/${props.product_measurement.id}`);
};
</script>

<template>
    <Head title="Edit Product Measurement" />

    <div class="mx-auto max-w-xl p-4 md:p-6">
        <Link
            href="/product-measurements"
            class="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-1 text-sm"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to measurements
        </Link>
        <h1 class="mb-6 text-2xl font-bold">Edit measurement</h1>

        <form
            class="border-border bg-card space-y-4 rounded-xl border p-5"
            @submit.prevent="submit"
        >
            <div class="grid gap-2">
                <Label for="measurement_name" class="required">Name</Label>
                <Input
                    id="measurement_name"
                    v-model="form.measurement_name"
                    maxlength="40"
                    autofocus
                    required
                />
                <InputError :message="form.errors.measurement_name" />
            </div>
            <div class="flex gap-3">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Update measurement
                </Button>
                <Button variant="outline" as-child>
                    <Link href="/product-measurements">Cancel</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
