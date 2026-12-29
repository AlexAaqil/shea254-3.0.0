export function formatKes(value: number | string | null | undefined): string {
    const amount = Number(value ?? 0);
    const formatted = Number.isFinite(amount)
        ? amount.toLocaleString('en-KE', {
              minimumFractionDigits: 2,
              maximumFractionDigits: 2,
          })
        : '0.00';

    return `KES ${formatted}`;
}

export function productImageUrl(path: string | null | undefined): string {
    if (!path) {
        return '/assets/images/default_image.jpg';
    }

    if (path.startsWith('http') || path.startsWith('/')) {
        return path;
    }

    return `/storage/${path.startsWith('products/') ? path : `products/${path}`}`;
}

export function formatNumber(
    value: number | string | null | undefined,
): string {
    const amount = Number(value ?? 0);

    return Number.isFinite(amount) ? amount.toLocaleString('en-KE') : '0';
}

export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return date.toLocaleDateString('en-KE', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

export function initial(name: string | null | undefined): string {
    return (name ?? '').trim().charAt(0).toUpperCase() || '?';
}

export function productPrice(product: {
    effective_price?: number | string;
    selling_price?: number | string;
    discount_price?: number | string | null;
}): number {
    const effective = Number(product.effective_price);

    if (Number.isFinite(effective) && effective > 0) {
        return effective;
    }

    const discount = Number(product.discount_price ?? 0);
    const selling = Number(product.selling_price ?? 0);

    if (discount > 0 && discount < selling) {
        return discount;
    }

    return selling;
}
