<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { Pencil, Plus, Power, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import DeleteConfirmation from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDate } from '@/lib/format';
import { getPaginationMeta } from '@/lib/pagination';
import type { Paginated, UserItem } from '@/types/models';

const props = defineProps<{
    users: Paginated<UserItem>;
    role_counts: Record<
        string,
        { count: number; label: string; value: number }
    >;
    filters: { search?: string; role?: string };
}>();

const search = ref(props.filters.search ?? '');
const selectedRole = ref(props.filters.role ?? '');
const meta = computed(() => getPaginationMeta(props.users));

const roleFilters = computed(() =>
    Object.entries(props.role_counts).map(([value, role]) => ({
        value,
        label: role.label,
        count: role.count,
    })),
);

const totalUsers = computed(() =>
    roleFilters.value.reduce((sum, role) => sum + role.count, 0),
);

const hasActiveFilters = computed(
    () => search.value !== '' || selectedRole.value !== '',
);

const applyFilters = () => {
    router.get(
        '/users',
        {
            search: search.value || undefined,
            role: selectedRole.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const debouncedSearch = useDebounceFn(applyFilters, 350);

watch(search, () => debouncedSearch());

const filterByRole = (role: string) => {
    selectedRole.value = selectedRole.value === role ? '' : role;
    applyFilters();
};

const clearFilters = () => {
    search.value = '';
    selectedRole.value = '';
    applyFilters();
};

const toggleStatus = (user: UserItem) => {
    router.patch(
        `/users/${user.id}/toggle-status`,
        {},
        { preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Users" />

    <div class="space-y-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Users</h1>
                <p class="text-muted-foreground text-sm">
                    {{ totalUsers }} {{ totalUsers === 1 ? 'user' : 'users' }}
                    in your store
                </p>
            </div>
            <Button as-child>
                <Link href="/users/create">
                    <Plus class="h-4 w-4" />
                    New user
                </Link>
            </Button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <Button
                variant="outline"
                size="sm"
                :class="{ 'bg-primary text-primary-foreground': !selectedRole }"
                @click="filterByRole('')"
            >
                All ({{ totalUsers }})
            </Button>
            <Button
                v-for="role in roleFilters"
                :key="role.value"
                variant="outline"
                size="sm"
                :class="{
                    'bg-primary text-primary-foreground':
                        selectedRole === role.value,
                }"
                @click="filterByRole(role.value)"
            >
                {{ role.label }} ({{ role.count }})
            </Button>
            <Button
                v-if="hasActiveFilters"
                variant="ghost"
                size="sm"
                class="text-destructive"
                @click="clearFilters"
            >
                Clear filters
            </Button>
        </div>

        <Input
            v-model="search"
            type="search"
            placeholder="Search by name or email..."
            class="max-w-sm"
        />

        <div
            class="border-border bg-card hidden overflow-x-auto rounded-xl border md:block"
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>#</TableHead>
                        <TableHead>Name</TableHead>
                        <TableHead>Email</TableHead>
                        <TableHead>Phone</TableHead>
                        <TableHead>Role</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead>Joined</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="(user, index) in users.data"
                        :key="user.id"
                        :class="{ 'opacity-60': !user.is_active }"
                    >
                        <TableCell class="text-muted-foreground text-sm">
                            {{ meta.from + index }}
                        </TableCell>
                        <TableCell class="font-medium">
                            {{ user.full_name || user.name }}
                        </TableCell>
                        <TableCell>
                            <span
                                :class="
                                    user.email_verified
                                        ? ''
                                        : 'text-destructive font-medium'
                                "
                                :title="
                                    user.email_verified
                                        ? 'Email verified'
                                        : 'Email not verified'
                                "
                            >
                                {{ user.email || '-' }}
                            </span>
                        </TableCell>
                        <TableCell>
                            {{ user.phone_number || user.phone || '-' }}
                        </TableCell>
                        <TableCell>
                            <Badge variant="outline">
                                {{ user.role_label || '-' }}
                            </Badge>
                        </TableCell>
                        <TableCell>
                            <Badge
                                :variant="
                                    user.is_active ? 'default' : 'secondary'
                                "
                            >
                                {{
                                    user.status_label ||
                                    (user.is_active ? 'Active' : 'Inactive')
                                }}
                            </Badge>
                        </TableCell>
                        <TableCell class="text-sm">
                            {{ formatDate(user.created_at) }}
                        </TableCell>
                        <TableCell>
                            <div class="flex justify-end gap-1">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    :title="
                                        user.is_active
                                            ? 'Deactivate user'
                                            : 'Activate user'
                                    "
                                    @click="toggleStatus(user)"
                                >
                                    <Power class="h-4 w-4" />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    as-child
                                    title="Edit"
                                >
                                    <Link :href="`/users/${user.id}/edit`">
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                                <DeleteConfirmation
                                    :url="`/users/${user.id}`"
                                    title="Delete user?"
                                    :description="`This will permanently delete ${user.full_name || user.name || user.email}.`"
                                    confirm-text="Delete"
                                >
                                    <template #trigger>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive"
                                            title="Delete"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </template>
                                </DeleteConfirmation>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="users.data.length === 0">
                        <TableCell
                            colspan="8"
                            class="text-muted-foreground py-8 text-center"
                        >
                            No users found.
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <div class="space-y-3 md:hidden">
            <Card v-for="user in users.data" :key="user.id">
                <CardContent class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold">
                                {{ user.full_name || user.name }}
                            </p>
                            <p class="text-muted-foreground text-xs">
                                {{ user.email }}
                            </p>
                        </div>
                        <Badge
                            :variant="user.is_active ? 'default' : 'secondary'"
                        >
                            {{ user.role_label }}
                        </Badge>
                    </div>
                    <div class="text-muted-foreground space-y-1 text-sm">
                        <p>
                            Phone: {{ user.phone_number || user.phone || '-' }}
                        </p>
                        <p>Joined: {{ formatDate(user.created_at) }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            @click="toggleStatus(user)"
                        >
                            <Power class="h-4 w-4" />
                            {{ user.is_active ? 'Deactivate' : 'Activate' }}
                        </Button>
                        <Button variant="outline" size="sm" as-child>
                            <Link :href="`/users/${user.id}/edit`">
                                <Pencil class="h-4 w-4" />
                                Edit
                            </Link>
                        </Button>
                        <DeleteConfirmation
                            :url="`/users/${user.id}`"
                            title="Delete user?"
                            description="This user will be deleted permanently."
                            confirm-text="Delete"
                        >
                            <template #trigger>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="text-destructive"
                                >
                                    <Trash2 class="h-4 w-4" />
                                    Delete
                                </Button>
                            </template>
                        </DeleteConfirmation>
                    </div>
                </CardContent>
            </Card>
            <div
                v-if="users.data.length === 0"
                class="border-border text-muted-foreground rounded-xl border border-dashed p-8 text-center"
            >
                No users found.
            </div>
        </div>

        <Pagination :meta="meta" />
    </div>
</template>
