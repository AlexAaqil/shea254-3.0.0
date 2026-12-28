<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { DeliveryArea, DeliveryLocation } from '@/types/models';

const props = defineProps<{
    delivery_area: DeliveryArea;
    locations: DeliveryLocation[];
}>();

const form = useForm({
    area_name: props.delivery_area.area_name,
    price: props.delivery_area.price,
    delivery_location_id: String(props.delivery_area.delivery_location_id),
});

const submit = () => {
    form.put(`/delivery-areas/${props.delivery_area.id}`);
};
</script>

<template>
    <Head title="Edit Delivery Area" />

    <div class="mx-auto max-w-xl p-4 md:p-6">
        <Link
            href="/delivery-areas"
            class="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-1 text-sm"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to areas
        </Link>
        <h1 class="mb-6 text-2xl font-bold">Edit delivery area</h1>

        <form
            class="border-border bg-card space-y-4 rounded-xl border p-5"
            @submit.prevent="submit"
        >
            <div class="grid gap-2">
                <Label for="delivery_location_id" class="required">
                    Location
                </Label>
                <select
                    id="delivery_location_id"
                    v-model="form.delivery_location_id"
                    class="border-input bg-background h-9 w-full rounded-md border px-3 text-sm shadow-xs outline-none"
                    required
                >
                    <option
                        v-for="location in props.locations"
                        :key="location.id"
                        :value="String(location.id)"
                    >
                        {{ location.location_name }}
                    </option>
                </select>
                <InputError :message="form.errors.delivery_location_id" />
            </div>
            <div class="grid gap-2">
                <Label for="area_name" class="required">Area name</Label>
                <Input
                    id="area_name"
                    v-model="form.area_name"
                    maxlength="100"
                    required
                />
                <InputError :message="form.errors.area_name" />
            </div>
            <div class="grid gap-2">
                <Label for="price" class="required">Delivery price (KES)</Label>
                <Input
                    id="price"
                    v-model="form.price"
                    type="number"
                    step="0.01"
                    min="0"
                    required
                />
                <InputError :message="form.errors.price" />
            </div>
            <div class="flex gap-3">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Update area
                </Button>
                <Button variant="outline" as-child>
                    <Link href="/delivery-areas">Cancel</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
