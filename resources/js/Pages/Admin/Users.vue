<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormDialog from '@/Components/FormDialog.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, required: true },
    roles: { type: Array, required: true },
});

const me = computed(() => usePage().props.auth.user.id);

const search = ref(props.filters.search);
const role = ref(props.filters.role);
const applyFilters = () =>
    router.get('/admin/users', { search: search.value || undefined, role: role.value || undefined }, { preserveState: true, replace: true });

const editing = ref(null);
const form = useForm({ permissions: [] });
const options = computed(() => props.roles.find((entry) => entry.value === editing.value?.role)?.permissions ?? []);

function openForm(user) {
    editing.value = user;
    form.clearErrors();
    form.permissions = options.value
        .filter((option) => (user.overrides[option.value] ? user.overrides[option.value] === 'grant' : option.default))
        .map((option) => option.value);
}

const closeForm = () => (editing.value = null);
const useDefaults = () => (form.permissions = options.value.filter((option) => option.default).map((option) => option.value));
const save = () => form.put(`/admin/users/${editing.value.id}/permissions`, { preserveScroll: true, onSuccess: closeForm });

function permissionSummary(user) {
    const count = Object.keys(user.overrides).length;
    return count ? `${count} changed` : 'Role defaults';
}
</script>

<template>
    <Head title="Users" />

    <AuthenticatedLayout :crumbs="[{ label: 'Users' }]">
        <p class="text-outline max-w-2xl">Accounts and roles come from the hospital user database. Here you can change what each person may do.</p>

        <form class="flex flex-wrap items-end gap-space-md" @submit.prevent="applyFilters">
            <div class="field w-full sm:w-72">
                <label for="user_search">Name or username</label>
                <input id="user_search" v-model="search" type="search" maxlength="100" class="w-full" />
            </div>
            <div class="field">
                <label for="user_role">Role</label>
                <select id="user_role" v-model="role" @change="applyFilters">
                    <option value="">All roles</option>
                    <option v-for="entry in roles" :key="entry.value" :value="entry.value">{{ entry.label }}</option>
                </select>
            </div>
            <button type="submit" class="btn-secondary">Search</button>
        </form>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Section</th>
                        <th>Account</th>
                        <th>Permissions</th>
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!users.data.length">
                        <td colspan="6" class="text-outline">No users found.</td>
                    </tr>
                    <tr v-for="user in users.data" :key="user.id">
                        <td>
                            <span class="font-semibold">{{ user.name }}</span>
                            <span v-if="user.designation" class="block text-body-sm text-outline">{{ user.designation }}</span>
                        </td>
                        <td class="whitespace-nowrap">{{ user.role_label }}</td>
                        <td>{{ user.section ?? '—' }}</td>
                        <td>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-body-sm font-semibold"
                                :class="user.is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-surface-container text-on-surface-variant'"
                            >
                                {{ user.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap">{{ permissionSummary(user) }}</td>
                        <td class="text-right">
                            <span v-if="user.id === me" class="text-body-sm text-outline">You</span>
                            <button v-else type="button" class="btn-secondary" @click="openForm(user)">
                                Edit permissions
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <Pagination :paginator="users" />
        </div>

        <FormDialog v-if="editing" :title="`Permissions for ${editing.name}`" submit-label="Save" :processing="form.processing" @submit="save" @close="closeForm">
            <p class="text-body-sm text-outline">{{ editing.role_label }}. Only permissions available to this role are listed.</p>
            <div class="flex flex-col">
                <label v-for="option in options" :key="option.value" class="flex items-center gap-3 py-2 text-body-md">
                    <input v-model="form.permissions" type="checkbox" :value="option.value" />
                    <span class="flex-1">{{ option.label }}</span>
                    <span v-if="form.permissions.includes(option.value) !== option.default" class="text-body-sm font-semibold text-secondary">Changed</span>
                </label>
            </div>
            <span v-if="form.hasErrors" class="field-error" role="alert">{{ Object.values(form.errors)[0] }}</span>
            <template #extra><button type="button" class="btn-text" @click="useDefaults">Use role defaults</button></template>
        </FormDialog>
    </AuthenticatedLayout>
</template>
