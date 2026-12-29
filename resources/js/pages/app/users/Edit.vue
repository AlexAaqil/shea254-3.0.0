<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { UserItem } from '@/types/models';

const props = defineProps<{
    user: UserItem;
    role_options: Record<string, string>;
    status_options: Record<string, string>;
    can_verify_email: boolean;
}>();

const roleOptions = computed(() => {
    const entries = Object.entries(props.role_options).map(
        ([value, label]) => ({
            value: Number(value),
            label,
        }),
    );

    const currentRole = props.user.user_level ?? props.user.role;

    if (
        currentRole !== undefined &&
        !entries.some((option) => option.value === currentRole)
    ) {
        entries.push({
            value: currentRole,
            label: props.user.role_label ?? `Role ${currentRole}`,
        });
    }

    return entries;
});

const statusOptions = computed(() =>
    Object.entries(props.status_options).map(([value, label]) => ({
        value: Number(value),
        label,
    })),
);

const initialStatus = props.user.user_status ?? props.user.status === 1;

const form = useForm({
    first_name: props.user.first_name ?? '',
    last_name: props.user.last_name ?? '',
    email: props.user.email ?? '',
    phone_number: props.user.phone_number ?? props.user.phone ?? '',
    password: '',
    password_confirmation: '',
    user_level: props.user.user_level ?? props.user.role ?? 2,
    user_status: initialStatus,
    email_verified: props.user.email_verified ?? false,
});

const submit = () => {
    form.transform((data) => {
        const payload: Record<string, unknown> = { ...data };

        if (!data.password) {
            delete payload.password;
            delete payload.password_confirmation;
        }

        if (!props.can_verify_email) {
            delete payload.email_verified;
        }

        return payload;
    }).put(`/users/${props.user.id}`, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Edit User" />

    <div class="mx-auto max-w-3xl p-4 md:p-6">
        <Link
            href="/users"
            class="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-1 text-sm"
        >
            <ArrowLeft class="h-4 w-4" />
            Back to users
        </Link>
        <div class="mb-6">
            <h1 class="text-2xl font-bold">Edit user</h1>
            <p class="text-muted-foreground text-sm">
                {{ user.full_name || user.name }} &middot; {{ user.role_label }}
            </p>
        </div>

        <form
            class="border-border bg-card space-y-6 rounded-xl border p-5"
            @submit.prevent="submit"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="first_name" class="required">First name</Label>
                    <Input
                        id="first_name"
                        v-model="form.first_name"
                        autocomplete="given-name"
                        maxlength="70"
                        required
                    />
                    <InputError :message="form.errors.first_name" />
                </div>
                <div class="grid gap-2">
                    <Label for="last_name" class="required">Last name</Label>
                    <Input
                        id="last_name"
                        v-model="form.last_name"
                        autocomplete="family-name"
                        maxlength="120"
                        required
                    />
                    <InputError :message="form.errors.last_name" />
                </div>
                <div class="grid gap-2">
                    <Label for="email" class="required">Email</Label>
                    <Input
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        required
                    />
                    <InputError :message="form.errors.email" />
                </div>
                <div class="grid gap-2">
                    <Label for="phone_number" class="required">
                        Phone number
                    </Label>
                    <Input
                        id="phone_number"
                        v-model="form.phone_number"
                        type="tel"
                        autocomplete="tel"
                        placeholder="254712345678"
                        required
                    />
                    <p class="text-muted-foreground text-xs">
                        Format: 2547XXXXXXXX or 2541XXXXXXXX.
                    </p>
                    <InputError :message="form.errors.phone_number" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="user_level" class="required">Role</Label>
                    <select
                        id="user_level"
                        v-model.number="form.user_level"
                        class="border-input bg-background focus-visible:border-ring focus-visible:ring-ring/50 h-9 w-full rounded-md border px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px]"
                        required
                    >
                        <option
                            v-for="option in roleOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.user_level" />
                </div>
                <div class="grid gap-2">
                    <Label for="user_status" class="required">
                        Account status
                    </Label>
                    <select
                        id="user_status"
                        v-model="form.user_status"
                        class="border-input bg-background focus-visible:border-ring focus-visible:ring-ring/50 h-9 w-full rounded-md border px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px]"
                        required
                    >
                        <option
                            v-for="option in statusOptions"
                            :key="option.value"
                            :value="option.value === 1"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.user_status" />
                </div>
            </div>

            <div
                v-if="can_verify_email"
                class="border-border flex items-center gap-3 rounded-lg border p-4"
            >
                <Checkbox
                    id="email_verified"
                    :model-value="form.email_verified"
                    @update:model-value="
                        (value: boolean | 'indeterminate') =>
                            (form.email_verified = value === true)
                    "
                />
                <Label for="email_verified" class="font-normal">
                    Email address is verified
                </Label>
                <InputError :message="form.errors.email_verified" />
            </div>

            <div class="space-y-4 border-t pt-4">
                <p class="text-sm font-medium">Change password</p>
                <p class="text-muted-foreground text-xs">
                    Leave both fields blank to keep the current password.
                </p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="password">New password</Label>
                        <PasswordInput
                            id="password"
                            v-model="form.password"
                            autocomplete="new-password"
                        />
                        <InputError :message="form.errors.password" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="password_confirmation">
                            Confirm new password
                        </Label>
                        <PasswordInput
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            autocomplete="new-password"
                        />
                        <InputError
                            :message="form.errors.password_confirmation"
                        />
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Update user
                </Button>
                <Button variant="outline" as-child>
                    <Link href="/users">Cancel</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
