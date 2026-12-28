<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

const props = defineProps<{
    delivery_location: { id: number; location_name: string };
}>();

const form = useForm({
    location_name: props.delivery_location.location_name,
});

const submit = () => {
    form.put(`/delivery-locations/${props.delivery_location.id}`);
};
</script>

<template>
    <Head title="Edit Delivery Location" />

    <div class="mx-auto max-w-xl p-4 md:p-6">
        <Link
            href="/delivery-locations"
            class="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-1 text-sm"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to locations
        </Link>
        <h1 class="mb-6 text-2xl font-bold">Edit delivery location</h1>

        <form
            class="border-border bg-card space-y-4 rounded-xl border p-5"
            @submit.prevent="submit"
        >
            <div class="grid gap-2">
                <Label for="location_name" class="required">
                    Location name
                </Label>
                <Input
                    id="location_name"
                    v-model="form.location_name"
                    maxlength="100"
                    autofocus
                    required
                />
                <InputError :message="form.errors.location_name" />
            </div>
            <div class="flex gap-3">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Update location
                </Button>
                <Button variant="outline" as-child>
                    <Link href="/delivery-locations">Cancel</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
