export type SectionNavItem = {
    title: string;
    href: string;
};

export const catalogTabs: SectionNavItem[] = [
    { title: 'Products', href: '/products' },
    { title: 'Categories', href: '/product-categories' },
    { title: 'Measurements', href: '/product-measurements' },
    { title: 'Offers', href: '/product-offers' },
    { title: 'Reviews', href: '/product-reviews' },
];

export const blogTabs: SectionNavItem[] = [
    { title: 'Blog posts', href: '/blogs' },
    { title: 'Categories', href: '/blog-categories' },
];

export const deliveryTabs: SectionNavItem[] = [
    { title: 'Locations', href: '/delivery-locations' },
    { title: 'Areas', href: '/delivery-areas' },
];

const startsWithSegment = (path: string, base: string): boolean =>
    path === base || path.startsWith(`${base}/`);

/**
 * Returns the tab navigation for sectioned admin pages so related screens are
 * kept out of the main sidebar and grouped together instead.
 */
export function sectionTabsFor(url: string): SectionNavItem[] {
    const path = url.split('?')[0].replace(/\/+$/, '') || '/';

    if (
        [
            '/products',
            '/product-categories',
            '/product-measurements',
            '/product-offers',
            '/product-reviews',
        ].some((base) => startsWithSegment(path, base))
    ) {
        return catalogTabs;
    }

    if (
        ['/blogs', '/blog-categories'].some((base) =>
            startsWithSegment(path, base),
        )
    ) {
        return blogTabs;
    }

    if (
        ['/delivery-locations', '/delivery-areas'].some((base) =>
            startsWithSegment(path, base),
        )
    ) {
        return deliveryTabs;
    }

    return [];
}
