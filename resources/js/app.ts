import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import StorefrontLayout from '@/layouts/StorefrontLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Shea254';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [StorefrontLayout, SettingsLayout];
            case name.startsWith('app/') || name === 'Dashboard':
                return AppLayout;
            case name.startsWith('storefront/') || name.startsWith('account/'):
                return StorefrontLayout;
            default:
                return StorefrontLayout;
        }
    },
    progress: {
        color: '#1a237e',
    },
});

initializeTheme();
initializeFlashToast();
