<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    Image,
    LayoutGrid,
    MessageSquare,
    Package,
    ShoppingCart,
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
            {
                title: 'Products',
                href: '/products',
                icon: Package,
                activeWhen: [
                    '/products',
                    '/product-categories',
                    '/product-measurements',
                    '/product-offers',
                    '/product-reviews',
                ],
            },
            {
                title: 'Deliveries',
                href: '/delivery-locations',
                icon: Truck,
                activeWhen: ['/delivery-locations', '/delivery-areas'],
            },
            {
                title: 'Blogs',
                href: '/blogs',
                icon: BookOpen,
                activeWhen: ['/blogs', '/blog-categories'],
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
