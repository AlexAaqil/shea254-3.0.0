import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export function useCartQuantities() {
    const page = usePage();

    return computed<Record<string, number>>(() => {
        const quantities = page.props.cart_quantities;

        if (!quantities || typeof quantities !== 'object') {
            return {};
        }

        return quantities as Record<string, number>;
    });
}
