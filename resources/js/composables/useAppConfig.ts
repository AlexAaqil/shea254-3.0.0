import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export type AppConfig = {
    name: string;
    slogan?: string;
    email?: string;
    phone_number?: string;
    address?: string;
    location?: string;
    whatsapp?: string;
    instagram?: string;
    facebook?: string;
    tiktok?: string;
};

export function useAppConfig() {
    const page = usePage();
    const config = computed<AppConfig>(
        () =>
            (page.props.app as AppConfig) ?? {
                name: 'Shea254',
            },
    );

    return {
        config,
        brandName: computed(() => config.value.name || 'Shea254'),
        brandDescription: computed(
            () =>
                config.value.slogan ||
                'Pure, handcrafted shea butter and natural skincare made in Kenya.',
        ),
        location: computed(() => ({
            city: config.value.location || 'Nairobi, Kenya',
            address: config.value.address || '',
            shop: config.value.location || '',
        })),
        socials: computed(() => ({
            tiktok_url:
                config.value.tiktok || 'https://www.tiktok.com/@shea254',
            whatsapp_url: config.value.whatsapp || 'https://wa.me/254769696309',
            instagram_url:
                config.value.instagram || 'https://www.instagram.com/shea254',
            facebook_url:
                config.value.facebook || 'https://www.facebook.com/shea254',
        })),
        whatsappUrl: computed(() => {
            const raw = config.value.whatsapp || '';
            if (raw.startsWith('http')) return raw;
            const digits = raw.replace(/[^0-9]/g, '') || '254769696309';
            return `https://wa.me/${digits}`;
        }),
        phone: computed(() => config.value.phone_number || '+254 769 696 309'),
        email: computed(() => config.value.email || 'info@shea254.co.ke'),
    };
}
