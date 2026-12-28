<script setup lang="ts">
import { Mail, MapPin, PhoneCall } from '@lucide/vue';
import { Link } from '@inertiajs/vue3';
import { useAppConfig } from '@/composables/useAppConfig';

const { brandName, brandDescription, location, socials, phone, email } =
    useAppConfig();
const year = new Date().getFullYear();
</script>

<template>
    <footer class="bg-muted/30 border-border mt-auto border-t">
        <div
            class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:grid-cols-2 lg:grid-cols-4 lg:px-8"
        >
            <div class="space-y-3">
                <p class="text-lg font-bold">{{ brandName }}</p>
                <p class="text-muted-foreground text-sm">
                    {{ brandDescription }}
                </p>
                <div class="text-muted-foreground space-y-1 text-sm">
                    <p class="flex items-center gap-2">
                        <MapPin class="h-4 w-4 shrink-0" />
                        {{ location.address || location.city }}
                    </p>
                </div>
            </div>

            <div>
                <p class="mb-3 font-semibold">Quick Links</p>
                <div class="text-muted-foreground grid gap-2 text-sm">
                    <Link href="/" class="hover:text-foreground">Home</Link>
                    <Link href="/shop" class="hover:text-foreground">Shop</Link>
                    <Link href="/blog" class="hover:text-foreground">Blog</Link>
                    <Link href="/about" class="hover:text-foreground"
                        >About</Link
                    >
                    <Link href="/contact" class="hover:text-foreground"
                        >Contact</Link
                    >
                </div>
            </div>

            <div>
                <p class="mb-3 font-semibold">Your Account</p>
                <div class="text-muted-foreground grid gap-2 text-sm">
                    <Link href="/cart" class="hover:text-foreground">Cart</Link>
                    <Link href="/users-orders" class="hover:text-foreground"
                        >My Orders</Link
                    >
                    <Link href="/users-reviews" class="hover:text-foreground"
                        >My Reviews</Link
                    >
                    <Link href="/dashboard" class="hover:text-foreground"
                        >Dashboard</Link
                    >
                </div>
            </div>

            <div>
                <p class="mb-3 font-semibold">Connect With Us</p>
                <div class="text-muted-foreground space-y-3 text-sm">
                    <p class="flex items-center gap-2">
                        <PhoneCall class="h-4 w-4" />
                        <a
                            :href="`tel:${phone}`"
                            class="hover:text-foreground"
                            >{{ phone }}</a
                        >
                    </p>
                    <p class="flex items-center gap-2">
                        <Mail class="h-4 w-4" />
                        <a
                            :href="`mailto:${email}`"
                            class="hover:text-foreground"
                            >{{ email }}</a
                        >
                    </p>
                    <div class="flex gap-3 pt-1">
                        <a
                            :href="socials.whatsapp_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="hover:opacity-80"
                            aria-label="WhatsApp"
                        >
                            <img
                                src="/assets/images/whatsapp.png"
                                alt="WhatsApp"
                                class="h-7 w-7"
                            />
                        </a>
                        <a
                            :href="socials.tiktok_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="hover:opacity-80"
                            aria-label="TikTok"
                        >
                            <img
                                src="/assets/images/tiktok.png"
                                alt="TikTok"
                                class="h-7 w-7"
                            />
                        </a>
                        <a
                            :href="socials.instagram_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="hover:opacity-80"
                            aria-label="Instagram"
                        >
                            <img
                                src="/assets/images/instagram.png"
                                alt="Instagram"
                                class="h-7 w-7"
                            />
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="border-border border-t">
            <div
                class="text-muted-foreground mx-auto flex max-w-7xl flex-col gap-2 px-4 py-4 text-sm sm:flex-row sm:items-center sm:justify-between lg:px-8"
            >
                <span
                    >&copy; {{ year }} {{ brandName }}. All rights
                    reserved.</span
                >
                <span>Made with care in Kenya.</span>
            </div>
        </div>
    </footer>
</template>
