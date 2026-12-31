<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ChevronDown,
    LayoutDashboard,
    LogOut,
    Menu,
    Moon,
    ShoppingBag,
    Sun,
    User,
    X,
} from '@lucide/vue';
import { useAppConfig } from '@/composables/useAppConfig';
import { useAppearance } from '@/composables/useAppearance';
import { useClickOutside } from '@/composables/useClickOutside';

const { appearance, updateAppearance } = useAppearance();
const { brandName } = useAppConfig();
const page = usePage();

const user = computed(() => page.props.auth?.user);
const cartCount = computed(() => Number(page.props.cart_count ?? 0));

const mobileOpen = ref(false);
const userMenuOpen = ref(false);
const userMenuRef = ref<HTMLElement | null>(null);
useClickOutside(userMenuRef, () => (userMenuOpen.value = false));

const closeMobile = () => (mobileOpen.value = false);
const logout = () => {
    userMenuOpen.value = false;
    router.post('/logout');
};

const userInitial = computed(() => {
    const name = (user.value?.name ?? user.value?.first_name) as
        | string
        | undefined;
    return name ? name.charAt(0).toUpperCase() : '?';
});

const onKey = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        userMenuOpen.value = false;
        mobileOpen.value = false;
    }
};
onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));

const navLinks = [
    { label: 'Home', href: '/' },
    { label: 'Shop', href: '/shop' },
    { label: 'Blog', href: '/blog' },
    { label: 'About', href: '/about' },
    { label: 'Contact', href: '/contact' },
];
</script>

<template>
    <header
        class="border-border bg-background/95 sticky top-0 z-50 border-b backdrop-blur-sm"
    >
        <nav
            class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 lg:px-8"
        >
            <Link href="/" class="flex items-center gap-2">
                <img
                    src="/assets/images/shea254-logo.jpg"
                    alt="Shea254"
                    class="h-10 w-10 rounded-full object-cover"
                />
                <span class="text-lg font-bold tracking-tight">{{
                    brandName
                }}</span>
            </Link>

            <div class="hidden items-center gap-8 lg:flex">
                <Link
                    v-for="link in navLinks"
                    :key="link.href"
                    :href="link.href"
                    class="hover:text-primary text-sm font-medium transition-colors"
                >
                    {{ link.label }}
                </Link>
                <Link
                    v-if="user"
                    href="/dashboard"
                    class="hover:text-primary text-sm font-medium transition-colors"
                >
                    Dashboard
                </Link>
            </div>

            <div class="flex items-center gap-2 lg:gap-3">
                <button
                    type="button"
                    class="hover:bg-accent rounded-md p-2"
                    title="Toggle theme"
                    @click="
                        updateAppearance(
                            appearance === 'light' ? 'dark' : 'light',
                        )
                    "
                >
                    <Sun v-if="appearance === 'light'" class="h-5 w-5" />
                    <Moon v-else class="h-5 w-5" />
                </button>

                <Link
                    href="/cart"
                    class="hover:bg-accent relative rounded-md p-2"
                    title="Cart"
                >
                    <ShoppingBag class="h-5 w-5" />
                    <span
                        v-if="cartCount > 0"
                        class="bg-primary text-primary-foreground absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full px-1 text-[10px] font-bold"
                    >
                        {{ cartCount }}
                    </span>
                </Link>

                <div v-if="user" ref="userMenuRef" class="relative">
                    <button
                        type="button"
                        class="hover:bg-accent flex items-center gap-2 rounded-full p-1 pr-2 transition-colors"
                        :aria-expanded="userMenuOpen"
                        aria-haspopup="true"
                        @click="userMenuOpen = !userMenuOpen"
                    >
                        <img
                            v-if="user.avatar"
                            :src="user.avatar"
                            :alt="user.name"
                            class="h-8 w-8 rounded-full object-cover"
                        />
                        <span
                            v-else
                            class="bg-primary text-primary-foreground flex h-8 w-8 items-center justify-center rounded-full text-sm font-semibold"
                        >
                            {{ userInitial }}
                        </span>
                        <span class="hidden text-sm font-medium lg:inline">{{
                            user.name
                        }}</span>
                        <ChevronDown
                            class="hidden h-4 w-4 transition-transform lg:block"
                            :class="{ 'rotate-180': userMenuOpen }"
                        />
                    </button>

                    <div
                        v-if="userMenuOpen"
                        class="border-border bg-background absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-md border shadow-lg"
                    >
                        <div class="border-border border-b px-4 py-3">
                            <p class="truncate text-sm font-medium">
                                {{ user.name }}
                            </p>
                            <p class="text-muted-foreground truncate text-xs">
                                {{ user.email }}
                            </p>
                        </div>
                        <div class="py-1">
                            <Link
                                href="/dashboard"
                                class="hover:bg-accent flex items-center gap-2 px-4 py-2 text-sm"
                                @click="userMenuOpen = false"
                            >
                                <LayoutDashboard class="h-4 w-4" />
                                Dashboard
                            </Link>
                            <Link
                                href="/users-orders"
                                class="hover:bg-accent flex items-center gap-2 px-4 py-2 text-sm"
                                @click="userMenuOpen = false"
                            >
                                <ShoppingBag class="h-4 w-4" />
                                My Orders
                            </Link>
                            <Link
                                href="/profile"
                                class="hover:bg-accent flex items-center gap-2 px-4 py-2 text-sm"
                                @click="userMenuOpen = false"
                            >
                                <User class="h-4 w-4" />
                                Profile
                            </Link>
                        </div>
                        <div class="border-border border-t py-1">
                            <button
                                type="button"
                                class="hover:bg-accent flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-red-600"
                                @click="logout"
                            >
                                <LogOut class="h-4 w-4" />
                                Log out
                            </button>
                        </div>
                    </div>
                </div>

                <div v-else class="flex items-center gap-2">
                    <Link
                        href="/login"
                        class="hover:bg-accent rounded-md border border-border px-3 py-1.5 text-sm font-medium"
                    >
                        Login
                    </Link>
                    <Link
                        href="/signup"
                        class="hidden lg:inline-block bg-primary text-primary-foreground hover:bg-primary/90 rounded-md px-3 py-1.5 text-sm font-medium"
                    >
                        Sign up
                    </Link>
                </div>

                <button
                    type="button"
                    class="hover:bg-accent -ml-2 rounded-md p-2 lg:hidden"
                    :aria-expanded="mobileOpen"
                    aria-label="Toggle menu"
                    @click="mobileOpen = !mobileOpen"
                >
                    <X v-if="mobileOpen" class="h-5 w-5" />
                    <Menu v-else class="h-5 w-5" />
                </button>
            </div>
        </nav>

        <div
            v-if="mobileOpen"
            class="border-border flex flex-col gap-1 border-t px-4 py-3 lg:hidden"
        >
            <Link
                v-for="link in navLinks"
                :key="link.href"
                :href="link.href"
                class="hover:bg-accent rounded-md px-2 py-2"
                @click="closeMobile"
            >
                {{ link.label }}
            </Link>
            <Link
                v-if="user"
                href="/dashboard"
                class="hover:bg-accent rounded-md px-2 py-2"
                @click="closeMobile"
            >
                Dashboard
            </Link>
        </div>
    </header>
</template>
