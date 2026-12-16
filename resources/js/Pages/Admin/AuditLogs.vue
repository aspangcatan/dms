<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDateTime } from '@/format';

const props = defineProps({
    logs: { type: Object, required: true },
    filters: { type: Object, required: true },
    actions: { type: Array, required: true },
});

const filters = reactive({ ...props.filters });
const isFiltered = computed(() => Object.values(props.filters).some((value) => value !== ''));
const apply = () => router.get('/admin/audit-logs', Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== '')), { preserveState: true, preserveScroll: true, replace: true });
function clear() {
    Object.keys(filters).forEach((key) => (filters[key] = ''));
    apply();
}
</script>

<template>
    <Head title="Audit Log" />

    <AuthenticatedLayout :crumbs="[{ label: 'Audit Log' }]">
        <p class="text-outline">Everything that happened in the system, newest first. Entries cannot be changed or deleted.</p>

        <form class="filter-bar" @submit.prevent="apply">
            <div class="field">
                <label for="audit_person">Person</label>
                <input id="audit_person" v-model="filters.person" type="search" maxlength="100" placeholder="Name or username" class="w-48" />
            </div>
            <div class="field">
                <label for="audit_reference">Request</label>
                <input id="audit_reference" v-model="filters.reference" type="search" maxlength="30" placeholder="Reference number" class="w-48" />
            </div>
            <div class="field">
                <label for="audit_action">Action</label>
                <select id="audit_action" v-model="filters.action">
                    <option value="">All actions</option>
                    <option v-for="action in actions" :key="action.value" :value="action.value">{{ action.label }}</option>
                </select>
            </div>
            <div class="field">
                <label for="audit_from">From</label>
                <input id="audit_from" v-model="filters.from" type="date" />
            </div>
            <div class="field">
                <label for="audit_to">To</label>
                <input id="audit_to" v-model="filters.to" type="date" />
            </div>
            <button type="submit" class="btn-secondary">Search</button>
            <button v-if="isFiltered" type="button" class="btn-text" @click="clear">Clear</button>
        </form>

        <div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr><th>Action</th><th class="max-md:hidden">Person</th><th>About</th><th class="max-md:hidden">When</th><th class="max-lg:hidden">Computer (IP)</th></tr>
                    </thead>
                    <tbody>
                        <tr v-if="!logs.data.length"><td colspan="5" class="text-outline">Nothing found.</td></tr>
                        <tr v-for="log in logs.data" :key="log.id" class="align-top">
                            <td>
                                <span class="font-semibold">{{ log.action }}</span>
                                <span class="block text-body-sm text-outline md:hidden">{{ log.person ?? 'System' }}, {{ formatDateTime(log.at) }}</span>
                                <details v-if="log.details.length" class="text-body-sm">
                                    <summary class="cursor-pointer select-none text-primary">Details</summary>
                                    <dl class="mt-1">
                                        <div v-for="detail in log.details" :key="detail.label" class="break-all"><dt class="inline text-outline">{{ detail.label }}: </dt><dd class="inline">{{ detail.value }}</dd></div>
                                    </dl>
                                </details>
                            </td>
                            <td class="max-md:hidden">{{ log.person ?? 'System' }}</td>
                            <td>
                                <template v-if="log.subject">
                                    <span class="break-words">{{ log.subject.title }}</span>
                                    <Link v-if="log.subject.reference_number" :href="`/requests/${log.subject.reference_number}`" class="block text-body-sm text-primary">{{ log.subject.reference_number }}</Link>
                                </template>
                                <span v-else class="text-outline">—</span>
                            </td>
                            <td class="whitespace-nowrap max-md:hidden">{{ formatDateTime(log.at) }}</td>
                            <td class="max-lg:hidden">{{ log.ip_address ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :paginator="logs" />
        </div>
    </AuthenticatedLayout>
</template>
