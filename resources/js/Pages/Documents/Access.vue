<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AccessTable from '@/Components/AccessTable.vue';
import Pagination from '@/Components/Pagination.vue';
import StageTabs from '@/Components/StageTabs.vue';

const props = defineProps({
    access: { type: Object, required: true },
    tabs: { type: Array, required: true },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search);
const visit = (show = props.filters.show) => router.get('/access', { show, search: search.value || undefined }, { preserveState: true, preserveScroll: true, replace: true });
function clear() {
    search.value = '';
    visit();
}
const empty = { open: 'No doctor has open access.', ending: 'Nothing ends in the next 3 days.', ended: 'No access has ended yet.' };
</script>

<template>
    <Head title="Document Access" />

    <AuthenticatedLayout :crumbs="[{ label: 'Document Access' }]">
        <p class="text-outline">Open a row to extend, revoke or give access in its request.</p>
        <StageTabs :queues="tabs" :current="filters.show" label="Access" @select="visit" />

        <form class="flex flex-wrap items-center gap-space-sm" @submit.prevent="visit()">
            <input v-model="search" type="search" maxlength="100" autocomplete="off" aria-label="Search" placeholder="Document, reference or doctor" class="flex-1 min-w-48 max-w-sm" />
            <button type="submit" class="btn-secondary">Search</button>
            <button v-if="filters.search" type="button" class="btn-text" @click="clear">Clear</button>
        </form>

        <div>
            <AccessTable :access="access.data" :empty="filters.search ? 'No access matches your search.' : empty[filters.show]" />
            <Pagination :paginator="access" />
        </div>
    </AuthenticatedLayout>
</template>
