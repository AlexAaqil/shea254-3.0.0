<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useDebounceFn } from '@vueuse/core';
import DeleteConfirmation from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatKes } from '@/lib/format';
import { getPaginationMeta } from '@/lib/pagination';
import type { DeliveryLocation, Paginated } from '@/types/models';

const props = defineProps<{
    locations: Paginated<DeliveryLocation>;
    filters: { search?: string };
    count_areas: number;
}>();

const search = ref(props.filters.search ?? '');
const meta = computed(() => getPaginationMeta(props.locations));

const debouncedSearch = useDebounceFn((value: string) => {
    router.get(
        '/delivery-areas',
        { search: value || undefined },
        { preserveState: true, replace: true },
    );
}, 350);

watch(search, (value) => debouncedSearch(value));
</script>

<template>
    <Head title="Delivery Areas" />

    <div class="space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Delivery areas</h1>
                <p class="text-muted-foreground text-sm">
                    {{ count_areas }} areas grouped by location
                </p>
            </div>
            <Button as-child>
                <Link href="/delivery-areas/create">
                    <Plus class="h-4 w-4" />
                    New area
                </Link>
            </Button>
        </div>

        <Input
            v-model="search"
            type="search"
            placeholder="Search areas..."
            class="max-w-sm"
        />

        <div class="space-y-4">
            <Card v-for="location in locations.data" :key="location.id">
                <CardHeader
                    class="flex-row items-center justify-between space-y-0"
                >
                    <CardTitle class="text-lg">
                        {{ location.location_name }}
                    </CardTitle>
                    <span class="text-muted-foreground text-sm">
                        {{ location.delivery_areas?.length ?? 0 }} areas
                    </span>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Area</TableHead>
                                    <TableHead>Delivery price</TableHead>
                                    <TableHead class="text-right">
                                        Actions
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="area in location.delivery_areas ??
                                    []"
                                    :key="area.id"
                                >
                                    <TableCell class="font-medium">
                                        {{ area.area_name }}
                                    </TableCell>
                                    <TableCell>
                                        {{ formatKes(area.price) }}
                                    </TableCell>
                                    <TableCell>
                                        <div class="flex justify-end gap-1">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                as-child
                                            >
                                                <Link
                                                    :href="`/delivery-areas/${area.id}/edit`"
                                                    title="Edit"
                                                >
                                                    <Pencil class="h-4 w-4" />
                                                </Link>
                                            </Button>
                                            <DeleteConfirmation
                                                :url="`/delivery-areas/${area.id}`"
                                                title="Delete area?"
                                                :description="`This will delete ${area.area_name}.`"
                                                confirm-text="Delete"
                                            >
                                                <template #trigger>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        class="text-destructive"
                                                        title="Delete"
                                                    >
                                                        <Trash2
                                                            class="h-4 w-4"
                                                        />
                                                    </Button>
                                                </template>
                                            </DeleteConfirmation>
                                        </div>
                                    </TableCell>
                                </TableRow>
                                <TableRow
                                    v-if="
                                        !location.delivery_areas ||
                                        location.delivery_areas.length === 0
                                    "
                                >
                                    <TableCell
                                        colspan="3"
                                        class="text-muted-foreground py-4 text-center"
                                    >
                                        No areas for this location.
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                </CardContent>
            </Card>

            <div
                v-if="locations.data.length === 0"
                class="border-border text-muted-foreground rounded-xl border border-dashed p-10 text-center"
            >
                No delivery locations found. Create a location before adding
                areas.
            </div>
        </div>

        <Pagination :meta="meta" />
    </div>
</template>
