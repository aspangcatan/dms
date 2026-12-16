<script setup>
import { useForm, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BarList from '@/Components/BarList.vue';
import ReportFigures from '@/Components/ReportFigures.vue';
import { formatDate } from '@/format';

const props = defineProps({
    report: { type: Object, required: true },
    waiting: { type: Array, required: true },
    filters: { type: Object, required: true },
    categories: { type: Array, required: true },
});

const form = useForm({ ...props.filters });
const apply = () => form.get('/admin/reports', { preserveState: true, preserveScroll: true, replace: true });
</script>

<template>
    <Head title="Reports" />

    <AuthenticatedLayout :crumbs="[{ label: 'Reports' }]">
        <form class="filter-bar" @submit.prevent="apply">
            <div class="field">
                <label for="report_from">From</label>
                <input id="report_from" v-model="form.from" type="date" required />
            </div>
            <div class="field">
                <label for="report_to">To</label>
                <input id="report_to" v-model="form.to" type="date" required />
            </div>
            <div class="field">
                <label for="report_category">Category</label>
                <select id="report_category" v-model="form.category">
                    <option value="">All categories</option>
                    <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
            </div>
            <button type="submit" class="btn-secondary" :disabled="form.processing">Show</button>
            <span v-if="form.hasErrors" class="field-error w-full" role="alert">{{ Object.values(form.errors)[0] }}</span>
        </form>

        <ReportFigures :figures="report" />

        <div class="grid lg:grid-cols-2 gap-space-lg items-start">
            <BarList title="Requests by category" :rows="report.categories" />
            <BarList title="Requests by department" :rows="report.departments" />
            <BarList title="Requests by doctor" :rows="report.doctors" />

            <section class="card">
                <h2 class="card-title">Waiting right now</h2>
                <p v-if="!waiting.length" class="px-space-lg py-space-md text-outline">No unfinished requests.</p>
                <ul v-else class="px-space-lg">
                    <li v-for="stage in waiting" :key="stage.status" class="py-3 border-b border-outline-variant last:border-0 flex justify-between gap-space-md">
                        <span>{{ stage.label }}<span class="block text-body-sm text-outline">Oldest from {{ formatDate(stage.oldest) }}</span></span>
                        <span class="font-semibold tabular-nums">{{ stage.total }}</span>
                    </li>
                </ul>
            </section>
        </div>

        <section class="flex flex-col gap-space-md">
            <div>
                <h2 class="text-title-md">User activity</h2>
                <p class="text-outline">The 20 most active people in this period, in all categories.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr><th>Name</th><th class="max-sm:hidden">Role</th><th>Sign-ins</th><th>Documents opened</th><th>Downloads</th><th>Refused</th></tr>
                    </thead>
                    <tbody>
                        <tr v-if="!report.activity.length"><td colspan="6" class="text-outline">No activity in this period.</td></tr>
                        <tr v-for="person in report.activity" :key="person.id" class="tabular-nums">
                            <td class="font-semibold">{{ person.name }}</td>
                            <td class="max-sm:hidden">{{ person.role ?? '—' }}</td>
                            <td>{{ person.sign_ins }}</td>
                            <td>{{ person.opened }}</td>
                            <td>{{ person.downloaded }}</td>
                            <td>{{ person.refused }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
