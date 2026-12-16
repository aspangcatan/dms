<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import RequestTable from '@/Components/RequestTable.vue';
import StageTabs from '@/Components/StageTabs.vue';

const props = defineProps({
    requests: { type: Object, required: true },
    queues: { type: Array, required: true },
    filters: { type: Object, required: true },
    categories: { type: Array, required: true },
});

const seesEveryone = computed(() => usePage().props.auth.permissions.includes('requests.view_all'));
const title = computed(() => (seesEveryone.value ? 'Requests' : 'My Requests'));

const filters = reactive({ ...props.filters });
const query = () => Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''));
const isFiltered = computed(() => ['search', 'category', 'from', 'to'].some((key) => props.filters[key] !== ''));
const showFilters = ref(['category', 'from', 'to'].some((key) => props.filters[key] !== ''));

function apply(changes = {}) {
    Object.assign(filters, changes);
    router.get('/requests', query(), { preserveState: true, preserveScroll: true, replace: true });
}
const clear = () => apply({ search: '', category: '', from: '', to: '' });
</script>

<template>
    <Head :title="title" />

    <AuthenticatedLayout :crumbs="[{ label: title }]">
        <StageTabs :queues="queues" :current="props.filters.queue" @select="(queue) => apply({ queue })" />

        <form class="flex flex-col gap-space-md" @submit.prevent="apply()">
            <div class="flex flex-wrap items-center gap-space-sm">
                <div class="relative flex-1 min-w-48 max-w-sm">
                    <FontAwesomeIcon icon="magnifying-glass" class="absolute left-3 top-1/2 -translate-y-1/2 text-outline" />
                    <input
                        id="request_search"
                        v-model="filters.search"
                        type="search"
                        maxlength="100"
                        autocomplete="off"
                        aria-label="Search"
                        :placeholder="seesEveryone ? 'Title, reference or doctor' : 'Title or reference'"
                        class="w-full pl-9"
                    />
                </div>
                <button type="submit" class="btn-secondary">Search</button>
                <button type="button" class="btn-text" :aria-expanded="showFilters" @click="showFilters = !showFilters">{{ showFilters ? 'Hide filters' : 'More filters' }}</button>
                <button v-if="isFiltered" type="button" class="btn-text" @click="clear">Clear</button>
            </div>
            <div v-if="showFilters" class="flex flex-wrap items-end gap-space-md">
                <div class="field">
                    <label for="filter_category">Category</label>
                    <select id="filter_category" v-model="filters.category" @change="apply()">
                        <option value="">All categories</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                </div>
                <div class="field">
                    <label for="filter_from">Submitted from</label>
                    <input id="filter_from" v-model="filters.from" type="date" @change="apply()" />
                </div>
                <div class="field">
                    <label for="filter_to">Submitted to</label>
                    <input id="filter_to" v-model="filters.to" type="date" @change="apply()" />
                </div>
            </div>
        </form>

        <div>
            <RequestTable :requests="requests.data" :show-doctor="seesEveryone" :empty="isFiltered ? 'No requests match your search.' : 'No requests here.'" />
            <Pagination :paginator="requests" />
        </div>
    </AuthenticatedLayout>
</template>
