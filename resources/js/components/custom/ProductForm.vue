<script setup lang="ts">
import { useForm, router } from '@inertiajs/vue3';
import { Minus, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import ProductImagePicker from '@/components/custom/ProductImagePicker.vue';
import RichTextEditor from '@/components/custom/RichTextEditor.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { productImageUrl } from '@/lib/format';
import type {
    Product,
    ProductCategory,
    ProductMeasurement,
} from '@/types/models';
import type { ProductImageItem } from '@/types/product';

const props = defineProps<{
    product?: Product;
    categories: ProductCategory[];
    measurements: ProductMeasurement[];
}>();

type PriceTierForm = {
    min_quantity: number | string;
    price: number | string;
};

const isEdit = computed(() => Boolean(props.product?.id));

const form = useForm({
    title: props.product?.title ?? '',
    product_code: props.product?.product_code ?? '',
    category_id: props.product?.category_id
        ? String(props.product.category_id)
        : '',
    measurement_id: (props.product as Record<string, unknown> | undefined)
        ?.measurement_id
        ? String((props.product as Record<string, unknown>).measurement_id)
        : '',
    buying_price: props.product?.buying_price ?? '',
    selling_price: props.product?.selling_price ?? '',
    discount_price: props.product?.discount_price ?? '',
    stock_count: props.product?.stock_count ?? 0,
    safety_stock: props.product?.safety_stock ?? 0,
    product_measurement: props.product?.product_measurement ?? '',
    product_order: props.product?.product_order ?? 200,
    description: props.product?.description ?? '',
    is_visible: props.product?.is_visible ?? true,
    featured: props.product?.featured ?? false,
    price_tiers: (
        (props.product?.priceTiers ??
            props.product?.price_tiers ??
            []) as PriceTierForm[]
    ).map((tier) => ({
        min_quantity: tier.min_quantity,
        price: tier.price,
    })),
    images: [] as File[],
});

const imageItems = ref<ProductImageItem[]>(
    (props.product?.product_images ?? []).map((image) => ({
        id: image.id,
        image: image.image,
        preview: productImageUrl(image.image),
    })),
);

const addTier = () => {
    form.price_tiers.push({ min_quantity: 2, price: '' });
};

const removeTier = (index: number) => {
    form.price_tiers.splice(index, 1);
};

const handleRemoveServerImage = (item: ProductImageItem) => {
    if (item.id) {
        router.delete(`/product-images/delete/${item.id}`, {
            preserveScroll: true,
        });
    }
};

const submit = () => {
    const options = {
        forceFormData: true,
        preserveScroll: true,
    };

    if (isEdit.value) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
            images: imageItems.value
                .filter((item) => item.file)
                .map((item) => item.file as File),
        })).post(`/products/${props.product?.id}`, options);
    } else {
        form.transform((data) => ({
            ...data,
            images: imageItems.value
                .filter((item) => item.file)
                .map((item) => item.file as File),
        })).post('/products', options);
    }
};
</script>

<template>
    <form class="space-y-8" @submit.prevent="submit">
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div
                    class="border-border bg-card space-y-4 rounded-xl border p-5"
                >
                    <h2 class="font-semibold">Product information</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="title" class="required">Title</Label>
                            <Input
                                id="title"
                                v-model="form.title"
                                maxlength="120"
                                placeholder="Raw Shea Butter 250g"
                                required
                            />
                            <InputError :message="form.errors.title" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="product_code">Product code</Label>
                            <Input
                                id="product_code"
                                v-model="form.product_code"
                                type="number"
                                min="0"
                                placeholder="Optional"
                            />
                            <InputError :message="form.errors.product_code" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="category_id">Category</Label>
                            <select
                                id="category_id"
                                v-model="form.category_id"
                                class="border-input bg-background h-9 w-full rounded-md border px-3 text-sm shadow-xs outline-none"
                            >
                                <option value="">Uncategorized</option>
                                <option
                                    v-for="category in categories"
                                    :key="category.id"
                                    :value="String(category.id)"
                                >
                                    {{ category.title }}
                                </option>
                            </select>
                            <InputError :message="form.errors.category_id" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="measurement_id">Measurement</Label>
                            <select
                                id="measurement_id"
                                v-model="form.measurement_id"
                                class="border-input bg-background h-9 w-full rounded-md border px-3 text-sm shadow-xs outline-none"
                            >
                                <option value="">None</option>
                                <option
                                    v-for="measurement in measurements"
                                    :key="measurement.id"
                                    :value="String(measurement.id)"
                                >
                                    {{ measurement.measurement_name }}
                                </option>
                            </select>
                            <InputError :message="form.errors.measurement_id" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="product_measurement">
                                Size / weight value
                            </Label>
                            <Input
                                id="product_measurement"
                                v-model="form.product_measurement"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="e.g. 250"
                            />
                            <InputError
                                :message="form.errors.product_measurement"
                            />
                        </div>
                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="description">Description</Label>
                            <RichTextEditor
                                id="description"
                                v-model="form.description"
                                placeholder="Describe ingredients, benefits and usage..."
                            />
                            <p class="text-muted-foreground text-xs">
                                Use the toolbar to format headings, lists, bold
                                text and links. Existing HTML descriptions are
                                loaded as-is and stay HTML.
                            </p>
                            <InputError :message="form.errors.description" />
                        </div>
                    </div>
                </div>

                <div
                    class="border-border bg-card space-y-4 rounded-xl border p-5"
                >
                    <h2 class="font-semibold">Pricing &amp; stock</h2>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="grid gap-2">
                            <Label for="buying_price" class="required">
                                Buying price
                            </Label>
                            <Input
                                id="buying_price"
                                v-model="form.buying_price"
                                type="number"
                                step="0.01"
                                min="0"
                                required
                            />
                            <InputError :message="form.errors.buying_price" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="selling_price" class="required">
                                Selling price
                            </Label>
                            <Input
                                id="selling_price"
                                v-model="form.selling_price"
                                type="number"
                                step="0.01"
                                min="0"
                                required
                            />
                            <InputError :message="form.errors.selling_price" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="discount_price">Discount price</Label>
                            <Input
                                id="discount_price"
                                v-model="form.discount_price"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="Optional"
                            />
                            <InputError :message="form.errors.discount_price" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="stock_count">Stock count</Label>
                            <Input
                                id="stock_count"
                                v-model="form.stock_count"
                                type="number"
                                min="0"
                            />
                            <InputError :message="form.errors.stock_count" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="safety_stock">Safety stock</Label>
                            <Input
                                id="safety_stock"
                                v-model="form.safety_stock"
                                type="number"
                                min="0"
                            />
                            <InputError :message="form.errors.safety_stock" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="product_order">Display order</Label>
                            <Input
                                id="product_order"
                                v-model="form.product_order"
                                type="number"
                                min="0"
                            />
                            <InputError :message="form.errors.product_order" />
                        </div>
                    </div>

                    <div class="space-y-3 border-t pt-4">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h3 class="font-medium">
                                    Wholesale price tiers
                                </h3>
                                <p class="text-muted-foreground text-xs">
                                    Offer a lower price when customers buy in
                                    bulk.
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addTier"
                            >
                                <Plus class="h-4 w-4" />
                                Add tier
                            </Button>
                        </div>
                        <div v-if="form.price_tiers.length" class="space-y-2">
                            <div
                                v-for="(tier, index) in form.price_tiers"
                                :key="index"
                                class="grid grid-cols-[1fr_1fr_auto] gap-2"
                            >
                                <div class="grid gap-1">
                                    <Label
                                        :for="`tier-min-${index}`"
                                        class="text-xs"
                                    >
                                        Minimum quantity
                                    </Label>
                                    <Input
                                        :id="`tier-min-${index}`"
                                        v-model="tier.min_quantity"
                                        type="number"
                                        min="2"
                                    />
                                </div>
                                <div class="grid gap-1">
                                    <Label
                                        :for="`tier-price-${index}`"
                                        class="text-xs"
                                    >
                                        Price per unit
                                    </Label>
                                    <Input
                                        :id="`tier-price-${index}`"
                                        v-model="tier.price"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="text-destructive mt-5"
                                    aria-label="Remove tier"
                                    @click="removeTier(index)"
                                >
                                    <Minus class="h-4 w-4" />
                                </Button>
                                <InputError
                                    :message="
                                        form.errors[
                                            `price_tiers.${index}.min_quantity`
                                        ] ||
                                        form.errors[
                                            `price_tiers.${index}.price`
                                        ] ||
                                        form.errors.price_tiers
                                    "
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="border-border bg-card space-y-4 rounded-xl border p-5"
                >
                    <h2 class="font-semibold">Product images</h2>
                    <ProductImagePicker
                        v-model="imageItems"
                        :max="5"
                        @remove="handleRemoveServerImage"
                    />
                    <InputError :message="form.errors.images" />
                </div>
            </div>

            <div class="space-y-6">
                <div
                    class="border-border bg-card space-y-4 rounded-xl border p-5"
                >
                    <h2 class="font-semibold">Visibility</h2>
                    <label class="flex items-start gap-3 text-sm">
                        <Checkbox
                            :model-value="form.is_visible"
                            @update:model-value="
                                (value: boolean | 'indeterminate') =>
                                    (form.is_visible = value === true)
                            "
                        />
                        <span>
                            <span class="block font-medium"
                                >Visible in shop</span
                            >
                            <span class="text-muted-foreground block text-xs">
                                Customers can see and buy this product.
                            </span>
                        </span>
                    </label>
                    <label class="flex items-start gap-3 text-sm">
                        <Checkbox
                            :model-value="form.featured"
                            @update:model-value="
                                (value: boolean | 'indeterminate') =>
                                    (form.featured = value === true)
                            "
                        />
                        <span>
                            <span class="block font-medium">Featured</span>
                            <span class="text-muted-foreground block text-xs">
                                Show this product on the home page.
                            </span>
                        </span>
                    </label>
                    <InputError :message="form.errors.is_visible" />
                    <InputError :message="form.errors.featured" />
                </div>

                <div class="space-y-3">
                    <Button
                        type="submit"
                        class="w-full"
                        :disabled="form.processing"
                    >
                        <Spinner v-if="form.processing" />
                        {{ isEdit ? 'Update product' : 'Create product' }}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        class="w-full"
                        @click="router.visit('/products')"
                    >
                        Cancel
                    </Button>
                </div>
            </div>
        </div>
    </form>
</template>
