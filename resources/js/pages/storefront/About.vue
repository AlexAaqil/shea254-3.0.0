<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Leaf, MapPin, ShieldCheck, Sparkles } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

defineProps<{
    address?: string | null;
}>();
</script>

<template>
    <Head title="About Us">
        <meta
            name="description"
            content="Learn about Shea254, our handcrafted shea butter and natural skincare products made in Kenya."
        />
    </Head>

    <section class="bg-muted/40 py-14">
        <div class="mx-auto max-w-4xl px-4 text-center lg:px-8">
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
                About Shea254
            </h1>
            <p class="text-muted-foreground mx-auto mt-4 max-w-2xl">
                We are a Kenyan skincare brand passionate about pure, natural
                ingredients. From raw shea butter to whipped butters, African
                black soap and essential oils, every product is crafted with
                care to nourish your skin.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14 lg:px-8">
        <div class="grid items-center gap-10 lg:grid-cols-2">
            <img
                src="/assets/images/shea254-4.png"
                alt="Shea254 skincare"
                class="aspect-video w-full rounded-2xl object-cover shadow-lg"
            />
            <div class="space-y-4">
                <h2 class="text-2xl font-bold">Our story</h2>
                <p class="text-muted-foreground">
                    Shea254 began with a simple belief: great skincare should be
                    honest, affordable and rooted in nature. We source quality
                    shea butter and combine it with carefully selected natural
                    ingredients to create products that protect, soften and
                    restore your skin.
                </p>
                <p class="text-muted-foreground">
                    Every batch is handmade in small quantities, so you receive
                    fresh products made with attention to detail. Whether you
                    are shopping for yourself or gifting someone special, we are
                    here to help you build a skincare routine you love.
                </p>
            </div>
        </div>

        <div class="mt-14 grid gap-4 md:grid-cols-3">
            <Card>
                <CardContent class="space-y-2 p-6">
                    <Leaf class="h-8 w-8 text-green-600" />
                    <h3 class="font-semibold">Natural ingredients</h3>
                    <p class="text-muted-foreground text-sm">
                        We choose natural butters, oils and botanicals that are
                        gentle and effective for everyday skincare.
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="space-y-2 p-6">
                    <Sparkles class="h-8 w-8" />
                    <h3 class="font-semibold">Handcrafted quality</h3>
                    <p class="text-muted-foreground text-sm">
                        Our products are made in small batches to keep quality
                        consistent and ingredients fresh.
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="space-y-2 p-6">
                    <ShieldCheck class="h-8 w-8" />
                    <h3 class="font-semibold">Trusted service</h3>
                    <p class="text-muted-foreground text-sm">
                        Order online with secure payment options including
                        M-Pesa, Paystack and PayPal, delivered to your door.
                    </p>
                </CardContent>
            </Card>
        </div>

        <div
            class="bg-muted/40 mt-14 flex flex-col items-start justify-between gap-4 rounded-2xl p-6 sm:flex-row sm:items-center"
        >
            <div class="flex items-center gap-3">
                <MapPin class="text-primary h-5 w-5" />
                <div>
                    <p class="font-medium">Visit or contact us</p>
                    <p class="text-muted-foreground text-sm">
                        {{ address || 'Nairobi, Kenya' }}
                    </p>
                </div>
            </div>
            <div class="flex gap-2">
                <Button variant="outline" as-child>
                    <Link href="/contact">Contact us</Link>
                </Button>
                <Button as-child>
                    <Link href="/shop">Shop now</Link>
                </Button>
            </div>
        </div>
    </section>
</template>
