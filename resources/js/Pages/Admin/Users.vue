<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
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

const closeOnEscape = (event) => event.key === 'Escape' && closeForm();
onMounted(() => window.addEventListener('keydown', closeOnEscape));
onBeforeUnmount(() => window.removeEventListener('keydown', closeOnEscape));

function permissionSummary(user) {
    const count = Object.keys(user.overrides).length;
    return count ? `${count} changed` : 'Role defaults';
}
</script>

<template>
    <Head title="User Management" />

    <AuthenticatedLayout>
        <div class="flex flex-col gap-1">
            <h1 class="font-headline-sm text-headline-sm text-on-surface">User Management</h1>
            <p class="font-body-sm text-body-sm text-outline max-w-2xl">
                People with a role in this system. Accounts and roles come from the hospital user database; here you can change what each person may do.
            </p>
        </div>

        <form class="flex flex-wrap items-end gap-space-md" @submit.prevent="applyFilters">
            <div class="flex flex-col gap-1.5 w-full sm:w-72">
                <label for="user_search" class="font-label-md text-label-md font-semibold">Name or username</label>
                <input id="user_search" v-model="search" type="search" maxlength="100" class="w-full p-2.5 rounded-lg bg-surface-container-lowest shadow-sm" />
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="user_role" class="font-label-md text-label-md font-semibold">Role</label>
                <select id="user_role" v-model="role" class="p-2.5 rounded-lg bg-surface-container-lowest shadow-sm" @change="applyFilters">
                    <option value="">All roles</option>
                    <option v-for="entry in roles" :key="entry.value" :value="entry.value">{{ entry.label }}</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-lg bg-surface-container font-label-md text-label-md font-semibold">Search</button>
        </form>

        <div class="rounded-xl bg-surface-container-lowest shadow-sm overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-surface-container-low font-label-md text-label-md text-on-surface-variant">
                    <tr>
                        <th class="px-space-md py-3">Name</th>
                        <th class="px-space-md py-3">Role</th>
                        <th class="px-space-md py-3">Section</th>
                        <th class="px-space-md py-3">Account</th>
                        <th class="px-space-md py-3">Permissions</th>
                        <th class="px-space-md py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="font-body-md text-body-md text-on-surface">
                    <tr v-if="!users.data.length">
                        <td colspan="6" class="px-space-md py-4 text-outline">No users found.</td>
                    </tr>
                    <tr v-for="user in users.data" :key="user.id" class="border-t border-outline-variant">
                        <td class="px-space-md py-3">
                            <span class="font-semibold">{{ user.name }}</span>
                            <span v-if="user.designation" class="block text-body-sm text-outline">{{ user.designation }}</span>
                        </td>
                        <td class="px-space-md py-3 whitespace-nowrap">{{ user.role_label }}</td>
                        <td class="px-space-md py-3">{{ user.section ?? '—' }}</td>
                        <td class="px-space-md py-3">
                            <span
                                class="px-2.5 py-0.5 rounded-full text-body-sm font-semibold"
                                :class="user.is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-surface-container text-on-surface-variant'"
                            >
                                {{ user.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-space-md py-3 whitespace-nowrap">{{ permissionSummary(user) }}</td>
                        <td class="px-space-md py-3 text-right">
                            <span v-if="user.id === me" class="text-body-sm text-outline">You</span>
                            <button v-else type="button" class="px-3 py-1.5 rounded-lg bg-surface-container font-label-md text-label-md whitespace-nowrap" @click="openForm(user)">
                                Edit permissions
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <Pagination :paginator="users" />
        </div>

        <div v-if="editing" class="fixed inset-0 z-[100] flex items-center justify-center p-space-md" role="dialog" aria-modal="true" aria-labelledby="permissions_title">
            <div class="absolute inset-0 bg-inverse-surface/60 backdrop-blur-sm" @click="closeForm" />
            <form
                class="relative w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-xl bg-surface-container-lowest shadow-xl p-space-lg flex flex-col gap-space-md"
                @submit.prevent="save"
            >
                <div class="flex flex-col gap-1">
                    <h2 id="permissions_title" class="font-title-lg text-title-lg text-primary font-bold">Permissions for {{ editing.name }}</h2>
                    <p class="text-body-sm text-outline">{{ editing.role_label }}. Only permissions available to this role are listed.</p>
                </div>

                <div class="flex flex-col">
                    <label v-for="option in options" :key="option.value" class="flex items-center gap-3 py-2 font-body-md text-body-md">
                        <input v-model="form.permissions" type="checkbox" :value="option.value" />
                        <span class="flex-1">{{ option.label }}</span>
                        <span v-if="form.permissions.includes(option.value) !== option.default" class="text-body-sm font-semibold text-secondary">Changed</span>
                    </label>
                </div>
                <span v-if="form.hasErrors" class="text-body-sm text-error" role="alert">{{ Object.values(form.errors)[0] }}</span>

                <div class="flex flex-wrap justify-between gap-space-sm">
                    <button type="button" class="px-4 py-2 rounded-lg font-label-md text-label-md text-primary font-semibold" @click="useDefaults">Use role defaults</button>
                    <div class="flex gap-space-sm">
                        <button type="button" class="px-4 py-2 rounded-lg bg-surface-container font-label-md text-label-md" @click="closeForm">Cancel</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-primary text-on-primary font-label-md text-label-md font-semibold disabled:opacity-60">
                            {{ form.processing ? 'Saving…' : 'Save' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
