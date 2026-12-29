import type { BreadcrumbItem } from '@/types';

const dashboard: BreadcrumbItem = {
    title: 'Dashboard',
    href: '/dashboard',
};

const crumb = (title: string, href: string): BreadcrumbItem => ({
    title,
    href,
});

const titleCase = (value: string): string =>
    value
        .split('-')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');

/**
 * Builds breadcrumbs for admin pages that do not set explicit layout
 * breadcrumbs. Related catalogue, blog and delivery pages are grouped under a
 * single parent so they do not need separate sidebar entries.
 */
export function buildBreadcrumbs(url: string): BreadcrumbItem[] {
    const path = url.split('?')[0].replace(/\/+$/, '') || '/';
    const segments = path.split('/').filter(Boolean);
    const currentPath = `/${segments.join('/')}`;
    const base = segments[1];

    if (segments.length === 0) {
        return [];
    }

    if (segments[0] === 'dashboard') {
        return [dashboard];
    }

    if (segments[0] === 'products') {
        const product: BreadcrumbItem = crumb('Products', '/products');

        if (segments.length === 1) {
            return [dashboard, product];
        }

        return [
            dashboard,
            product,
            crumb(
                base === 'create' ? 'Create product' : 'Edit product',
                currentPath,
            ),
        ];
    }

    if (segments[0] === 'product-categories') {
        const categories: BreadcrumbItem = crumb(
            'Categories',
            '/product-categories',
        );

        if (segments.length === 1) {
            return [dashboard, crumb('Products', '/products'), categories];
        }

        return [
            dashboard,
            crumb('Products', '/products'),
            categories,
            crumb(
                base === 'create' ? 'Create category' : 'Edit category',
                currentPath,
            ),
        ];
    }

    if (segments[0] === 'product-measurements') {
        const measurements: BreadcrumbItem = crumb(
            'Measurements',
            '/product-measurements',
        );

        if (segments.length === 1) {
            return [dashboard, crumb('Products', '/products'), measurements];
        }

        return [
            dashboard,
            crumb('Products', '/products'),
            measurements,
            crumb(
                base === 'create' ? 'Create measurement' : 'Edit measurement',
                currentPath,
            ),
        ];
    }

    if (segments[0] === 'product-offers') {
        return [
            dashboard,
            crumb('Products', '/products'),
            crumb('Offers', '/product-offers'),
        ];
    }

    if (segments[0] === 'product-reviews') {
        const reviews: BreadcrumbItem = crumb('Reviews', '/product-reviews');

        if (segments.length === 1) {
            return [dashboard, crumb('Products', '/products'), reviews];
        }

        return [
            dashboard,
            crumb('Products', '/products'),
            reviews,
            crumb('Edit review', currentPath),
        ];
    }

    if (segments[0] === 'orders') {
        const orders: BreadcrumbItem = crumb('Orders', '/orders');

        if (segments.length === 1) {
            return [dashboard, orders];
        }

        return [dashboard, orders, crumb('Edit order', currentPath)];
    }

    if (segments[0] === 'contact-messages') {
        const messages: BreadcrumbItem = crumb(
            'Contact Messages',
            '/contact-messages',
        );

        if (segments.length === 1) {
            return [dashboard, messages];
        }

        return [dashboard, messages, crumb('View message', currentPath)];
    }

    if (segments[0] === 'delivery-locations') {
        const locations: BreadcrumbItem = crumb(
            'Locations',
            '/delivery-locations',
        );

        if (segments.length === 1) {
            return [
                dashboard,
                crumb('Deliveries', '/delivery-locations'),
                locations,
            ];
        }

        return [
            dashboard,
            crumb('Deliveries', '/delivery-locations'),
            locations,
            crumb(
                base === 'create' ? 'Create location' : 'Edit location',
                currentPath,
            ),
        ];
    }

    if (segments[0] === 'delivery-areas') {
        const areas: BreadcrumbItem = crumb('Areas', '/delivery-areas');

        if (segments.length === 1) {
            return [
                dashboard,
                crumb('Deliveries', '/delivery-locations'),
                areas,
            ];
        }

        return [
            dashboard,
            crumb('Deliveries', '/delivery-locations'),
            areas,
            crumb(base === 'create' ? 'Create area' : 'Edit area', currentPath),
        ];
    }

    if (segments[0] === 'blogs') {
        const blogs: BreadcrumbItem = crumb('Blogs', '/blogs');

        if (segments.length === 1) {
            return [dashboard, blogs];
        }

        return [
            dashboard,
            blogs,
            crumb(base === 'create' ? 'Create post' : 'Edit post', currentPath),
        ];
    }

    if (segments[0] === 'blog-categories') {
        const categories: BreadcrumbItem = crumb(
            'Categories',
            '/blog-categories',
        );

        if (segments.length === 1) {
            return [dashboard, crumb('Blogs', '/blogs'), categories];
        }

        return [
            dashboard,
            crumb('Blogs', '/blogs'),
            categories,
            crumb(
                base === 'create' ? 'Create category' : 'Edit category',
                currentPath,
            ),
        ];
    }

    if (segments[0] === 'users') {
        const users: BreadcrumbItem = crumb('Users', '/users');

        if (segments.length === 1) {
            return [dashboard, users];
        }

        return [
            dashboard,
            users,
            crumb(base === 'create' ? 'Create user' : 'Edit user', currentPath),
        ];
    }

    const fallback = segments.map((segment, index) =>
        crumb(
            /^\d+$/.test(segment) ? `#${segment}` : titleCase(segment),
            `/${segments.slice(0, index + 1).join('/')}`,
        ),
    );

    return [dashboard, ...fallback];
}
