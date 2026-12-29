<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import ProductCard from '@/components/custom/ProductCard.vue';
import { useAppConfig } from '@/composables/useAppConfig';
import { formatKes } from '@/lib/format';
import type { Order, Product } from '@/types/models';

const props = defineProps<{
    featured_products: Product[];
    latest_orders: Order[];
}>();

const { brandDescription } = useAppConfig();

const categoryGroups = [
    [
        { title: 'Raw Butters', slug: 'raw-butters' },
        { title: 'Whipped Butters', slug: 'whipped-butters' },
    ],
    [
        { title: 'African Black Soap', slug: 'black-soap' },
        { title: 'Scrubs', slug: 'scrubs' },
    ],
    [
        { title: 'Essential Oils', slug: 'essential-oils' },
        { title: 'Carrier Oils', slug: 'carrier-oils' },
    ],
    [
        { title: 'Toners & Serums', slug: 'toners-serums' },
        { title: 'Cream & Gels', slug: 'creams-gels' },
    ],
];

const heroImages = [
    '/assets/images/shea254-1.jpg',
    '/assets/images/shea254-2.png',
    '/assets/images/shea254-3.png',
    '/assets/images/shea254-4.png',
    '/assets/images/shea254-5.png',
    '/assets/images/shea254-6.jpeg',
    '/assets/images/shea254-7.jpeg',
    '/assets/images/shea254-8.jpeg',
];

const currentImage = ref(0);
let slideshowTimer: number | undefined;

onMounted(() => {
    slideshowTimer = window.setInterval(() => {
        currentImage.value = (currentImage.value + 1) % heroImages.length;
    }, 5000);
});

onBeforeUnmount(() => {
    if (slideshowTimer !== undefined) {
        window.clearInterval(slideshowTimer);
    }
});

const featured = computed(() => props.featured_products ?? []);

const blurredPhone = (phone?: string | null): string => {
    if (!phone) {
        return '';
    }

    let normalized = phone.replace(/[+\s]/g, '').trim();

    if (/^254\d{9}$/.test(normalized)) {
        normalized = `0${normalized.slice(3)}`;
    }

    if (!/^0\d{9}$/.test(normalized)) {
        return normalized;
    }

    return `${normalized.slice(0, 4)} *** *${normalized.slice(-2)}`;
};
</script>

<template>
    <Head title="Skin Care Experts in Nairobi, Kenya">
        <meta
            name="description"
            content="Best skin care experts in Nairobi, Kenya. We offer the best shea butter products, raw butters, african black soap, essential oils, toners & Serums, whipped butters, scrubs, carrier oils, cream and gels."
        />
        <meta
            name="keywords"
            content="shea butter, african black soap, essential oils, skincare Nairobi"
        />
        <meta property="og:title" content="Shea254" />
        <meta property="og:description" content="Best skin care experts" />
        <meta property="og:type" content="website" />
        <meta property="og:image" content="/assets/images/shea254-logo.jpg" />
    </Head>

    <!-- Category strip -->
    <section class="flex min-h-[200px] items-center">
        <div class="mx-auto w-full max-w-7xl px-4 lg:px-8">
            <div
                class="bg-secondary/50 flex gap-6 overflow-x-auto rounded-2xl px-6 py-6"
            >
                <div
                    v-for="(group, groupIndex) in categoryGroups"
                    :key="groupIndex"
                    class="flex shrink-0 flex-col gap-4"
                >
                    <Link
                        v-for="category in group"
                        :key="category.slug"
                        :href="`/products/categorized/${category.slug}`"
                        class="border-primary/10 text-primary hover:bg-primary hover:text-primary-foreground rounded-xl border bg-white px-6 py-3 text-[0.95rem] font-bold tracking-[0.01em] whitespace-nowrap shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md"
                    >
                        {{ category.title }}
                    </Link>
                </div>
            </div>
        </div>
    </section>

    <!-- Hero slideshow -->
    <section class="py-0">
        <div class="mx-auto max-w-7xl px-4 lg:px-8">
            <div
                class="relative h-[40dvh] min-h-[320px] overflow-hidden rounded-3xl md:h-[60dvh]"
            >
                <div class="absolute inset-0">
                    <div
                        v-for="(image, index) in heroImages"
                        :key="image"
                        class="absolute inset-0 transition-opacity duration-1000"
                        :class="
                            currentImage === index ? 'opacity-100' : 'opacity-0'
                        "
                    >
                        <img
                            :src="image"
                            alt="Shea254 natural skincare"
                            class="h-full w-full object-cover"
                            loading="lazy"
                        />
                    </div>
                </div>

                <div class="absolute inset-0 z-10 bg-black/60"></div>

                <div
                    class="absolute inset-0 z-20 flex flex-col items-center justify-center gap-4 px-4 text-center text-white md:gap-6"
                >
                    <div
                        class="h-[100px] w-[100px] overflow-hidden rounded-3xl"
                    >
                        <img
                            src="/assets/images/hero-logo.png"
                            alt="Shea254"
                            class="hero-logo-spin h-full w-full object-contain"
                        />
                    </div>
                    <h1
                        class="text-[clamp(2.5em,5vw,4em)] font-extrabold tracking-wide uppercase"
                    >
                        Shea.254
                    </h1>
                    <p class="text-[clamp(1.2em,2vw,1.6em)] font-bold">
                        {{ brandDescription }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- About intro -->
    <section class="py-10 text-center">
        <div class="mx-auto max-w-[800px] px-4">
            <h2
                class="text-primary mb-6 text-[clamp(2rem,5vw,2.5rem)] font-bold"
            >
                Discover the Power of Natural Skincare
            </h2>
            <p
                class="mb-8 text-[clamp(1rem,4.5vw,1.2rem)] leading-relaxed text-slate-500"
            >
                At Shea.254, we believe in the transformative power of natural
                ingredients. Our carefully curated collection of shea butters,
                whipped body butters, toners, and creams are designed to nourish
                and rejuvenate your skin, leaving you with a radiant, healthy
                glow.
            </p>
            <Link
                href="/shop"
                class="bg-primary hover:bg-primary/90 inline-block rounded-3xl px-6 py-3 text-white transition-colors"
            >
                Explore Our Collection
            </Link>
        </div>
    </section>

    <!-- Featured products -->
    <section class="py-8">
        <div class="mx-auto max-w-7xl px-4 lg:px-8">
            <div class="mb-8 flex items-center justify-between gap-4">
                <h2 class="text-lg font-bold uppercase lg:text-3xl">
                    Most Popular
                </h2>
                <Link
                    href="/shop"
                    class="bg-primary hover:bg-primary/90 rounded-lg px-4 py-2 text-sm font-medium text-white transition-colors"
                >
                    Shop All
                </Link>
            </div>

            <div
                v-if="featured.length"
                class="grid grid-cols-2 gap-6 sm:grid-cols-3 lg:grid-cols-4"
            >
                <ProductCard
                    v-for="product in featured"
                    :key="product.id"
                    :product="product"
                />
            </div>
            <p v-else class="text-muted-foreground py-6 text-center">
                No products found.
            </p>
        </div>
    </section>

    <!-- Recent orders -->
    <section class="py-8 pb-16">
        <div class="mx-auto max-w-7xl px-4 lg:px-8">
            <div class="mb-8 flex items-center justify-between gap-4">
                <h2 class="text-lg font-bold uppercase lg:text-3xl">
                    Recent Orders
                </h2>
            </div>

            <div v-if="latest_orders.length" class="space-y-1">
                <div
                    v-for="order in latest_orders"
                    :key="order.id"
                    class="flex items-center justify-between border-b border-gray-100 py-3 last:border-0"
                >
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-900">
                            #{{ order.order_number }}
                        </p>
                        <p class="mt-1 text-xs text-gray-500">
                            {{
                                order.order_delivery?.full_name ||
                                'A happy customer'
                            }}
                            <template v-if="order.order_delivery?.phone_number">
                                &middot;
                                {{
                                    blurredPhone(
                                        order.order_delivery.phone_number,
                                    )
                                }}
                            </template>
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span
                            class="rounded bg-green-100 px-2 py-1 text-sm font-semibold text-green-800"
                        >
                            {{ order.payment?.status || order.status }}
                        </span>
                        <span class="text-sm font-semibold text-gray-700">
                            {{ formatKes(order.total_amount) }}
                        </span>
                    </div>
                </div>
            </div>
            <p v-else class="py-4 text-center text-sm text-gray-500">
                No recent orders
            </p>
        </div>
    </section>
</template>

<style scoped>
@keyframes hero-spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(-360deg);
    }
}

.hero-logo-spin {
    animation: hero-spin 35s linear infinite;
}
</style>
