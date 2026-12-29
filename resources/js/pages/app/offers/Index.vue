<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Save, Trash2 } from '@lucide/vue';
import DeleteConfirmation from '@/components/custom/DeleteConfirmation.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatKes } from '@/lib/format';
import type { Product } from '@/types/models';

const props = defineProps<{
    products: Pick<
        Product,
        'id' | 'title' | 'buying_price' | 'selling_price' | 'discount_price'
    >[];
    discounts: Record<string, number | string>;
    count_products: number;
}>();

const form = useForm<{ discounts: Record<string, string | number> }>({
    discounts: { ...props.discounts },
});

const submit = () => {
    form.put('/product-offers', { preserveScroll: true });
};
</script>

<template>
    <Head title="Product Offers" />

    <div class="space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Product offers</h1>
                <p class="text-muted-foreground text-sm">
                    Set discounted prices for {{ count_products }} products. A
                    discount equal to the selling price means no offer.
                </p>
            </div>
            <DeleteConfirmation
                url="/product-offers"
                method="delete"
                title="Remove all discounts?"
                description="Every product will return to its regular selling price."
                confirm-text="Remove all"
            >
                <template #trigger>
                    <Button variant="outline" class="text-destructive">
                        <Trash2 class="h-4 w-4" />
                        Remove all discounts
                    </Button>
                </template>
            </DeleteConfirmation>
        </div>

        <div class="border-border bg-card overflow-x-auto rounded-xl border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Product</TableHead>
                        <TableHead>Selling price</TableHead>
                        <TableHead>Discount price (KES)</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="product in products" :key="product.id">
                        <TableCell class="font-medium">
                            {{ product.title }}
                        </TableCell>
                        <TableCell>
                            {{ formatKes(product.selling_price) }}
                        </TableCell>
                        <TableCell class="max-w-xs">
                            <Input
                                v-model="form.discounts[product.id]"
                                type="number"
                                step="0.01"
                                min="0"
                                :max="Number(product.selling_price)"
                                class="max-w-40"
                            />
                            <p
                                v-if="form.errors[`discounts.${product.id}`]"
                                class="text-destructive mt-1 text-xs"
                            >
                                {{ form.errors[`discounts.${product.id}`] }}
                            </p>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="products.length === 0">
                        <TableCell
                            colspan="3"
                            class="text-muted-foreground py-8 text-center"
                        >
                            No products available.
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <Button :disabled="form.processing" @click="submit">
            <Spinner v-if="form.processing" />
            <Save v-else class="h-4 w-4" />
            Save offers
        </Button>
    </div>
</template>
