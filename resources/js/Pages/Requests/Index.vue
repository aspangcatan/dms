<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDateTime } from '@/format';

const props = defineProps({
    requests: { type: Object, required: true },
    queues: { type: Array, required: true },
    filters: { type: Object, required: true },
    categories: { type: Array, required: true },
});

const permissions = computed(() => usePage().props.auth.permissions);
const seesEveryone = computed(() => permissions.value.includes('requests.view_all'));
const canCreate = computed(() => permissions.value.includes('requests.create'));

const filters = reactive({ ...props.filters });
const query = (changes = {}) => Object.fromEntries(Object.entries({ ...filters, ...changes }).filter(([, value]) => value !== ''));
const isFiltered = computed(() => ['search', 'category', 'from', 'to'].some((key) => props.filters[key] !== ''));

function apply(changes = {}) {
    Object.assign(filters, changes);
    router.get('/requests', query(), { preserveState: true, preserveScroll: true, replace: true });
}
const clear = () => apply({ search: '', category: '', from: '', to: '' });
</script>

<template>
    <Head :title="seesEveryone ? 'Requests' : 'My Requests'" />

    <AuthenticatedLayout>
        <div class="flex flex-wrap items-end justify-between gap-space-md">
            <div class="flex flex-col gap-1">
                <h1 class="font-headline-sm text-headline-sm text-on-surface">{{ seesEveryone ? 'Requests' : 'My Requests' }}</h1>
                <p class="font-body-sm text-body-sm text-outline">
                    {{ seesEveryone ? 'Document requests from all doctors.' : 'Documents you asked Medical Records for.' }}
                </p>
            </div>
            <Link v-if="canCreate" href="/requests/create" class="px-4 py-2 rounded-lg bg-primary text-on-primary font-label-md text-label-md font-semibold">New request</Link>
        </div>

        <nav class="flex flex-wrap gap-space-sm" aria-label="Request stage">
            <button
                v-for="queue in queues"
                :key="queue.value"
                type="button"
                class="px-3 py-1.5 rounded-full font-label-md text-label-md"
                :class="queue.value === props.filters.queue ? 'bg-primary text-on-primary font-semibold' : 'bg-surface-container text-on-surface-variant'"
                :aria-current="queue.value === props.filters.queue ? 'true' : undefined"
                @click="apply({ queue: queue.value })"
            >
                {{ queue.label }} ({{ queue.count }})
            </button>
        </nav>

        <form class="flex flex-wrap items-end gap-space-md" @submit.prevent="apply()">
            <div class="flex flex-col gap-1.5 w-full sm:w-72">
                <label for="request_search" class="font-label-md text-label-md font-semibold">Search</label>
                <input
                    id="request_search"
                    v-model="filters.search"
                    type="search"
                    maxlength="100"
                    autocomplete="off"
                    :placeholder="seesEveryone ? 'Reference, patient or doctor' : 'Reference or patient'"
                    class="w-full p-2.5 rounded-lg bg-surface-container-lowest shadow-sm"
                />
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="request_category" class="font-label-md text-label-md font-semibold">Category</label>
                <select id="request_category" v-model="filters.category" class="p-2.5 rounded-lg bg-surface-container-lowest shadow-sm" @change="apply()">
                    <option value="">All categories</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="request_from" class="font-label-md text-label-md font-semibold">Submitted from</label>
                <input id="request_from" v-model="filters.from" type="date" class="p-2 rounded-lg bg-surface-container-lowest shadow-sm" />
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="request_to" class="font-label-md text-label-md font-semibold">to</label>
                <input id="request_to" v-model="filters.to" type="date" class="p-2 rounded-lg bg-surface-container-lowest shadow-sm" />
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-lg bg-surface-container font-label-md text-label-md font-semibold">Search</button>
            <button v-if="isFiltered" type="button" class="px-2 py-2.5 font-label-md text-label-md font-semibold text-primary" @click="clear">Clear</button>
        </form>

        <div class="rounded-xl bg-surface-container-lowest shadow-sm overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-surface-container-low font-label-md text-label-md text-on-surface-variant">
                    <tr>
                        <th class="px-space-md py-3">Reference</th>
                        <th class="px-space-md py-3">Patient</th>
                        <th class="px-space-md py-3">Document</th>
                        <th v-if="seesEveryone" class="px-space-md py-3">Doctor</th>
                        <th class="px-space-md py-3">Submitted</th>
                        <th class="px-space-md py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="font-body-md text-body-md text-on-surface">
                    <tr v-if="!requests.data.length">
                        <td :colspan="seesEveryone ? 6 : 5" class="px-space-md py-6 text-outline">
                            {{ isFiltered ? 'No requests match your search.' : 'No requests here.' }}
                        </td>
                    </tr>
                    <tr v-for="request in requests.data" :key="request.reference_number" class="border-t border-outline-variant">
                        <td class="px-space-md py-3 whitespace-nowrap">
                            <Link :href="`/requests/${request.reference_number}`" class="font-semibold text-primary underline">{{ request.reference_number }}</Link>
                        </td>
                        <td class="px-space-md py-3">
                            {{ request.patient_name }}
                            <span class="block text-body-sm text-outline">{{ request.patient_hospital_number }}</span>
                        </td>
                        <td class="px-space-md py-3">
                            {{ request.document_requested }}
                            <span class="block text-body-sm text-outline">{{ request.category }}</span>
                        </td>
                        <td v-if="seesEveryone" class="px-space-md py-3">{{ request.requester }}</td>
                        <td class="px-space-md py-3 whitespace-nowrap">{{ formatDateTime(request.submitted_at) }}</td>
                        <td class="px-space-md py-3"><StatusBadge :status="request.status" /></td>
                    </tr>
                </tbody>
            </table>
            <Pagination :paginator="requests" />
        </div>
    </AuthenticatedLayout>
</template>
