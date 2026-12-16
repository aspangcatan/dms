<script setup>
import { Link } from '@inertiajs/vue3';
import { formatDate, formatDateTime } from '@/format';

/** Which doctor can open which document, for staff. */
defineProps({
    access: { type: Array, required: true },
    empty: { type: String, required: true },
});

const statuses = {
    active: { label: 'Open', color: 'bg-emerald-100 text-emerald-900' },
    blocked: { label: 'Blocked', color: 'bg-red-100 text-red-900' },
    unpublished: { label: 'Not published', color: 'bg-amber-100 text-amber-900' },
    expired: { label: 'Ended', color: 'bg-surface-container text-on-surface-variant' },
    revoked: { label: 'Revoked', color: 'bg-surface-container text-on-surface-variant' },
};
const badge = (row) => (row.status === 'active' && row.ends_soon ? { label: 'Ending soon', color: 'bg-amber-100 text-amber-900' } : statuses[row.status]);
</script>

<template>
    <div class="overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Document</th>
                    <th class="max-md:hidden">Doctor</th>
                    <th class="max-lg:hidden">Given</th>
                    <th class="max-sm:hidden">Ends</th>
                    <th class="max-lg:hidden">Shared with</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="!access.length"><td colspan="6" class="text-outline">{{ empty }}</td></tr>
                <tr v-for="row in access" :key="row.id" class="relative hover:bg-surface-container-low transition-colors">
                    <td>
                        <!-- The link covers the whole row. -->
                        <Link :href="`/requests/${row.reference_number}`" class="font-semibold break-words after:absolute after:inset-0">{{ row.title }}</Link>
                        <span class="block text-body-sm text-outline">{{ row.reference_number }}</span>
                        <span class="block text-body-sm text-outline md:hidden">{{ row.doctor }}</span>
                        <span class="block text-body-sm text-outline sm:hidden">{{ formatDateTime(row.ends_at) }}</span>
                    </td>
                    <td class="max-md:hidden">{{ row.doctor }}</td>
                    <td class="whitespace-nowrap max-lg:hidden">{{ formatDate(row.granted_at) }}</td>
                    <td class="whitespace-nowrap max-sm:hidden">{{ formatDateTime(row.ends_at) }}</td>
                    <td class="max-lg:hidden">{{ row.shares ? `${row.shares} ${row.shares === 1 ? 'doctor' : 'doctors'}` : '—' }}</td>
                    <td><span class="px-2.5 py-0.5 rounded-full text-body-sm font-semibold whitespace-nowrap" :class="badge(row).color">{{ badge(row).label }}</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
