<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAppearance } from '@/composables/useAppearance';

const props = defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
    canDeleteAccount?: boolean;
    passwordRules?: string;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);

const profileForm = useForm({
    first_name: user.value?.first_name ?? '',
    last_name: user.value?.last_name ?? '',
    email: user.value?.email ?? '',
    phone_number: user.value?.phone_number ?? '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const deleteForm = useForm({
    password: '',
});

const submitProfile = () => {
    profileForm.patch('/profile', { preserveScroll: true });
};

const submitPassword = () => {
    passwordForm.put('/settings/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
};

const submitDelete = () => {
    if (
        !confirm(
            'Are you sure you want to delete your account? This cannot be undone.',
        )
    ) {
        return;
    }
    deleteForm.delete('/profile');
};

const { appearance, updateAppearance } = useAppearance();
const appearanceOptions = [
    { value: 'light', label: 'Light' },
    { value: 'dark', label: 'Dark' },
    { value: 'system', label: 'System' },
] as const;
</script>

<template>
    <Head title="Profile settings" />

    <div class="flex flex-col space-y-10">
        <div class="space-y-6">
            <Heading
                variant="small"
                title="Profile"
                description="Update your name, email and phone number"
            />

            <div
                v-if="props.mustVerifyEmail && !user?.email_verified_at"
                class="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200"
            >
                Your email address is unverified.
                <Link
                    href="/email/verify"
                    class="font-medium underline underline-offset-4"
                >
                    Verify your email
                </Link>
            </div>

            <form class="space-y-4" @submit.prevent="submitProfile">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="first_name">First name</Label>
                        <Input
                            id="first_name"
                            v-model="profileForm.first_name"
                            name="first_name"
                            required
                            autocomplete="given-name"
                            placeholder="Jane"
                        />
                        <InputError :message="profileForm.errors.first_name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="last_name">Last name</Label>
                        <Input
                            id="last_name"
                            v-model="profileForm.last_name"
                            name="last_name"
                            required
                            autocomplete="family-name"
                            placeholder="Doe"
                        />
                        <InputError :message="profileForm.errors.last_name" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
                    <Input
                        id="email"
                        v-model="profileForm.email"
                        type="email"
                        name="email"
                        required
                        autocomplete="username"
                        placeholder="Email address"
                    />
                    <InputError :message="profileForm.errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="phone_number">Phone number</Label>
                    <Input
                        id="phone_number"
                        v-model="profileForm.phone_number"
                        name="phone_number"
                        autocomplete="tel"
                        placeholder="254712345678"
                    />
                    <InputError :message="profileForm.errors.phone_number" />
                </div>

                <Button type="submit" :disabled="profileForm.processing">
                    Save profile
                </Button>
            </form>
        </div>

        <div class="space-y-6">
            <Heading
                variant="small"
                title="Update password"
                description="Ensure your account is using a long, random password to stay secure"
            />
            <form class="space-y-4" @submit.prevent="submitPassword">
                <div class="grid gap-2">
                    <Label for="current_password">Current password</Label>
                    <PasswordInput
                        id="current_password"
                        v-model="passwordForm.current_password"
                        name="current_password"
                        autocomplete="current-password"
                    />
                    <InputError
                        :message="passwordForm.errors.current_password"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="password">New password</Label>
                    <PasswordInput
                        id="password"
                        v-model="passwordForm.password"
                        name="password"
                        autocomplete="new-password"
                        :passwordrules="props.passwordRules"
                    />
                    <InputError :message="passwordForm.errors.password" />
                </div>
                <div class="grid gap-2">
                    <Label for="password_confirmation">Confirm password</Label>
                    <PasswordInput
                        id="password_confirmation"
                        v-model="passwordForm.password_confirmation"
                        name="password_confirmation"
                        autocomplete="new-password"
                        :passwordrules="props.passwordRules"
                    />
                    <InputError
                        :message="passwordForm.errors.password_confirmation"
                    />
                </div>
                <Button type="submit" :disabled="passwordForm.processing">
                    Update password
                </Button>
            </form>
        </div>

        <div class="space-y-6">
            <Heading
                variant="small"
                title="Appearance"
                description="Choose how Shea254 looks on this device"
            />
            <div class="flex flex-wrap gap-2">
                <Button
                    v-for="option in appearanceOptions"
                    :key="option.value"
                    type="button"
                    :variant="
                        appearance === option.value ? 'default' : 'outline'
                    "
                    @click="updateAppearance(option.value)"
                >
                    {{ option.label }}
                </Button>
            </div>
        </div>

        <div v-if="props.canDeleteAccount !== false" class="space-y-4">
            <Heading
                variant="small"
                title="Delete account"
                description="Permanently delete your account and all of its resources"
            />
            <div
                class="space-y-4 rounded-lg border border-red-200 bg-red-50 p-4 dark:border-red-900/40 dark:bg-red-950/20"
            >
                <p class="text-sm text-red-700 dark:text-red-300">
                    Warning: this action cannot be undone. Please enter your
                    password to confirm.
                </p>
                <form
                    class="flex flex-col gap-3 sm:flex-row sm:items-end"
                    @submit.prevent="submitDelete"
                >
                    <div class="grid flex-1 gap-2">
                        <Label for="delete_password" class="sr-only"
                            >Password</Label
                        >
                        <PasswordInput
                            id="delete_password"
                            v-model="deleteForm.password"
                            name="password"
                            placeholder="Password"
                        />
                        <InputError :message="deleteForm.errors.password" />
                    </div>
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="deleteForm.processing"
                    >
                        Delete account
                    </Button>
                </form>
            </div>
        </div>
    </div>
</template>
