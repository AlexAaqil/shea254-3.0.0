<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    FolderTree,
    Gift,
    Image,
    LayoutGrid,
    MapPin,
    MessageSquare,
    Package,
    Ruler,
    ShoppingCart,
    Star,
    Tags,
    Truck,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useAppConfig } from '@/composables/useAppConfig';
import type { NavItem } from '@/types';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isAdmin = computed(() => !!user.value?.is_admin);
const { brandName } = useAppConfig();

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid },
        { title: 'Orders', href: '/orders', icon: ShoppingCart },
        {
            title: 'Contact Messages',
            href: '/contact-messages',
            icon: MessageSquare,
        },
    ];

    if (isAdmin.value) {
        items.push(
            { title: 'Products', href: '/products', icon: Package },
            { title: 'Categories', href: '/product-categories', icon: Tags },
            {
                title: 'Measurements',
                href: '/product-measurements',
                icon: Ruler,
            },
            { title: 'Offers', href: '/product-offers', icon: Gift },
            { title: 'Product Reviews', href: '/product-reviews', icon: Star },
            {
                title: 'Delivery Locations',
                href: '/delivery-locations',
                icon: MapPin,
            },
            { title: 'Delivery Areas', href: '/delivery-areas', icon: Truck },
            { title: 'Blogs', href: '/blogs', icon: BookOpen },
            {
                title: 'Blog Categories',
                href: '/blog-categories',
                icon: FolderTree,
            },
            { title: 'Users', href: '/users', icon: Users },
        );
    }

    return items;
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/dashboard">
                            <AppLogo />
                            <span class="truncate font-semibold">{{
                                brandName
                            }}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child>
                        <Link href="/">
                            <Image class="size-4" />
                            <span>View Storefront</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
