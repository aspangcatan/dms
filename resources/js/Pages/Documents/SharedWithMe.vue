<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormDialog from '@/Components/FormDialog.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDate, formatDateTime } from '@/format';

defineProps({ shares: { type: Object, required: true } });

const statuses = {
    active: { label: 'Open', color: 'bg-emerald-100 text-emerald-900' },
    expired: { label: 'Ended', color: 'bg-surface-container text-on-surface-variant' },
    revoked: { label: 'Stopped', color: 'bg-surface-container text-on-surface-variant' },
    unavailable: { label: 'Not available right now', color: 'bg-amber-100 text-amber-900' },
};

const reporting = ref(null);
const form = useForm({ problem: '' });
function openReport(share) {
    form.problem = '';
    form.clearErrors();
    reporting.value = share;
}
const report = () => form.post(`/shares/${reporting.value.id}/issues`, { preserveScroll: true, onSuccess: () => (reporting.value = null) });
</script>

<template>
    <Head title="Shared with Me" />

    <AuthenticatedLayout :crumbs="[{ label: 'Shared with Me' }]">
        <p class="text-outline">Documents that other doctors shared with you.</p>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th class="max-md:hidden">Shared by</th>
                        <th class="max-lg:hidden">Date shared</th>
                        <th class="max-md:hidden">Open until</th>
                        <th class="max-sm:hidden">Status</th>
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!shares.data.length">
                        <td colspan="6" class="text-outline">Nothing has been shared with you yet.</td>
                    </tr>
                    <tr v-for="share in shares.data" :key="share.id">
                        <td>
                            <span class="font-semibold break-words">{{ share.title }}</span>
                            <span class="block text-body-sm text-outline">{{ share.category }}</span>
                            <span class="block text-body-sm text-outline md:hidden">{{ share.shared_by }}{{ share.status === 'revoked' ? '' : `, until ${formatDate(share.expires_at)}` }}</span>
                            <span class="block text-body-sm sm:hidden">{{ statuses[share.status].label }}</span>
                        </td>
                        <td class="max-md:hidden">{{ share.shared_by }}</td>
                        <td class="whitespace-nowrap max-lg:hidden">{{ formatDate(share.shared_at) }}</td>
                        <td class="whitespace-nowrap max-md:hidden">{{ share.status === 'revoked' ? '—' : formatDateTime(share.expires_at) }}</td>
                        <td class="max-sm:hidden"><span class="px-2.5 py-0.5 rounded-full text-body-sm font-semibold whitespace-nowrap" :class="statuses[share.status].color">{{ statuses[share.status].label }}</span></td>
                        <td>
                            <div class="flex flex-wrap justify-end gap-space-sm">
                                <Link v-if="share.document_id" :href="`/documents/${share.document_id}`" class="btn-primary">View</Link>
                                <button type="button" class="btn-secondary" @click="openReport(share)">Report a problem</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :paginator="shares" />

        <FormDialog v-if="reporting" title="Report a problem" submit-label="Send" :processing="form.processing" @submit="report" @close="reporting = null">
            <p class="text-on-surface-variant">{{ reporting.title }}</p>
            <div class="field">
                <label for="share_problem">What is wrong?</label>
                <textarea id="share_problem" v-model="form.problem" rows="4" maxlength="1000" required class="w-full" />
                <span class="text-body-sm text-outline">Medical Records and {{ reporting.shared_by }} will see this.</span>
                <span v-if="form.errors.problem" class="field-error" role="alert">{{ form.errors.problem }}</span>
            </div>
        </FormDialog>
    </AuthenticatedLayout>
</template>
