<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Clock, FlaskConical, Leaf, MapPin, Truck } from '@lucide/vue';

defineProps<{
    address?: string | null;
}>();
</script>

<template>
    <Head title="About Us">
        <meta
            name="description"
            content="Learn about Shea254, our handcrafted shea butter and natural skincare products made in Nairobi, Kenya."
        />
    </Head>

    <section
        class="flex min-h-[20dvh] items-center justify-center overflow-hidden px-4 py-10 md:px-8"
    >
        <div class="text-center">
            <h1
                class="mb-2 bg-gradient-to-br from-[#1a237e] to-[#5c6bc0] bg-clip-text text-[clamp(2.5em,5vw,4em)] font-extrabold text-transparent"
            >
                Why Shea254?
            </h1>
            <p class="mx-auto max-w-[600px] text-[1.2em] text-slate-500">
                Transforming natural beauty through innovation
            </p>
        </div>
    </section>

    <section class="py-12">
        <div
            class="mx-auto grid max-w-6xl grid-cols-1 gap-8 px-4 md:px-8 lg:grid-cols-3"
        >
            <div class="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                <div
                    class="bg-primary text-primary-foreground flex h-[60px] w-[60px] items-center justify-center rounded-lg p-4"
                >
                    <Leaf class="h-full w-full" />
                </div>
                <h2 class="text-primary text-2xl font-bold">
                    Natural Ingredients
                </h2>
                <p class="text-muted-foreground leading-relaxed">
                    Ingredients are obtained from natural resources and maintain
                    their original chemical shape and structure.
                </p>
            </div>

            <div class="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                <div
                    class="bg-primary text-primary-foreground flex h-[60px] w-[60px] items-center justify-center rounded-lg p-4"
                >
                    <Truck class="h-full w-full" />
                </div>
                <h2 class="text-primary text-2xl font-bold">
                    Naturally Delivered
                </h2>
                <p class="text-muted-foreground leading-relaxed">
                    Ingredients are harvested or picked and made to undergo some
                    form of chemical reaction e.g. fermentation or distillation.
                </p>
            </div>

            <div class="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                <div
                    class="bg-primary text-primary-foreground flex h-[60px] w-[60px] items-center justify-center rounded-lg p-4"
                >
                    <FlaskConical class="h-full w-full" />
                </div>
                <h2 class="text-primary text-2xl font-bold">
                    Nature Identical
                </h2>
                <p class="text-muted-foreground leading-relaxed">
                    Ingredients are synthetically processed but identical in
                    their chemical structure to the ingredients found in nature.
                </p>
            </div>
        </div>
    </section>

    <section class="py-6">
        <div class="mx-auto max-w-6xl space-y-4 px-4 md:px-8">
            <p class="flex items-start gap-4">
                <MapPin class="text-primary mt-0.5 h-5 w-5 shrink-0" />
                <span v-if="address" class="leading-relaxed" v-html="address" />
                <span v-else class="leading-relaxed">Nairobi, Kenya</span>
            </p>

            <p class="flex items-start gap-4">
                <Clock class="text-primary mt-0.5 h-5 w-5 shrink-0" />
                <span class="leading-relaxed">
                    Business Hours <br />
                    08:00 AM - 05:00 PM
                </span>
            </p>
        </div>
    </section>

    <section class="bg-gradient-to-b from-slate-50 to-white px-4 py-16 md:px-8">
        <div
            class="relative mx-auto h-[65dvh] min-h-[400px] max-w-6xl overflow-hidden rounded-3xl shadow-[0_4px_30px_rgba(0,0,0,0.05),0_2px_4px_rgba(0,0,0,0.02)]"
        >
            <iframe
                src="https://www.google.com/maps/embed?pb=!4v1712003822208!6m8!1m7!1snjt8vM8lwBBNAfQHF3ccfw!2m2!1d-1.282796377812188!2d36.82287824180283!3f28.984308039843892!4f-0.7431016627225233!5f0.7820865974627469"
                class="absolute inset-0 h-full w-full border-0"
                allowfullscreen
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                title="Shea254 location map"
            ></iframe>
        </div>
    </section>
</template>
