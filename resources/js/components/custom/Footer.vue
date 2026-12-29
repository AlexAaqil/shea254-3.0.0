<script setup lang="ts">
import { Mail, MapPin, PhoneCall } from '@lucide/vue';
import { Link } from '@inertiajs/vue3';
import { useAppConfig } from '@/composables/useAppConfig';

const { brandName, brandDescription, location, socials, phone, email } =
    useAppConfig();
const year = new Date().getFullYear();
</script>

<template>
    <footer class="mt-auto bg-[#1a237e] text-white">
        <div
            class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:grid-cols-2 lg:grid-cols-4 lg:px-8"
        >
            <div class="space-y-3">
                <p class="text-lg font-bold">{{ brandName }}</p>
                <p class="text-sm text-white/80">
                    {{ brandDescription }}
                </p>
                <div class="space-y-1 text-sm text-white/80">
                    <p class="flex items-start gap-2">
                        <MapPin class="mt-0.5 h-4 w-4 shrink-0" />
                        <span
                            class="leading-relaxed"
                            v-html="location.address || location.city"
                        ></span>
                    </p>
                </div>
            </div>

            <div>
                <p class="mb-3 font-semibold">Quick Links</p>
                <div class="grid gap-2 text-sm text-white/80">
                    <Link href="/" class="transition-colors hover:text-white"
                        >Home</Link
                    >
                    <Link
                        href="/shop"
                        class="transition-colors hover:text-white"
                        >Shop</Link
                    >
                    <Link
                        href="/blog"
                        class="transition-colors hover:text-white"
                        >Blog</Link
                    >
                    <Link
                        href="/about"
                        class="transition-colors hover:text-white"
                        >About</Link
                    >
                    <Link
                        href="/contact"
                        class="transition-colors hover:text-white"
                        >Contact</Link
                    >
                </div>
            </div>

            <div>
                <p class="mb-3 font-semibold">Your Account</p>
                <div class="grid gap-2 text-sm text-white/80">
                    <Link
                        href="/cart"
                        class="transition-colors hover:text-white"
                        >Cart</Link
                    >
                    <Link
                        href="/users-orders"
                        class="transition-colors hover:text-white"
                        >My Orders</Link
                    >
                    <Link
                        href="/users-reviews"
                        class="transition-colors hover:text-white"
                        >My Reviews</Link
                    >
                    <Link
                        href="/dashboard"
                        class="transition-colors hover:text-white"
                        >Dashboard</Link
                    >
                </div>
            </div>

            <div>
                <p class="mb-3 font-semibold">Connect With Us</p>
                <div class="space-y-3 text-sm text-white/80">
                    <p class="flex items-center gap-2">
                        <PhoneCall class="h-4 w-4" />
                        <a
                            :href="`tel:${phone}`"
                            class="transition-colors hover:text-white"
                            >{{ phone }}</a
                        >
                    </p>
                    <p class="flex items-center gap-2">
                        <Mail class="h-4 w-4" />
                        <a
                            :href="`mailto:${email}`"
                            class="transition-colors hover:text-white"
                            >{{ email }}</a
                        >
                    </p>
                    <div class="flex gap-3 pt-1">
                        <a
                            :href="socials.whatsapp_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="transition-opacity hover:opacity-80"
                            aria-label="WhatsApp"
                        >
                            <img
                                src="/assets/images/whatsapp.png"
                                alt="WhatsApp"
                                class="h-7 w-7 brightness-0 invert"
                            />
                        </a>
                        <a
                            :href="socials.tiktok_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="transition-opacity hover:opacity-80"
                            aria-label="TikTok"
                        >
                            <img
                                src="/assets/images/tiktok.png"
                                alt="TikTok"
                                class="h-7 w-7 brightness-0 invert"
                            />
                        </a>
                        <a
                            :href="socials.instagram_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="transition-opacity hover:opacity-80"
                            aria-label="Instagram"
                        >
                            <img
                                src="/assets/images/instagram.png"
                                alt="Instagram"
                                class="h-7 w-7 brightness-0 invert"
                            />
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="border-t border-white/15">
            <div
                class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-4 text-sm text-white/75 sm:flex-row sm:items-center sm:justify-between lg:px-8"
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
