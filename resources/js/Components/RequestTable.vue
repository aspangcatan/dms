<script setup>
import { Link } from '@inertiajs/vue3';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDateTime } from '@/format';

defineProps({
    requests: { type: Array, required: true },
    showDoctor: { type: Boolean, required: true },
    empty: { type: String, required: true },
});
</script>

<template>
    <div class="overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th class="max-lg:hidden">Category</th>
                    <th v-if="showDoctor" class="max-md:hidden">Doctor</th>
                    <th class="max-md:hidden">Submitted</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="!requests.length">
                    <td :colspan="showDoctor ? 5 : 4" class="text-outline">{{ empty }}</td>
                </tr>
                <tr v-for="request in requests" :key="request.reference_number" class="relative hover:bg-surface-container-low transition-colors">
                    <td>
                        <div class="flex items-center gap-3">
                            <FontAwesomeIcon icon="folder" class="text-folder text-title-lg max-sm:hidden" />
                            <div class="min-w-0">
                                <!-- The link covers the whole row. -->
                                <Link :href="`/requests/${request.reference_number}`" class="font-semibold break-words after:absolute after:inset-0">{{ request.title }}</Link>
                                <span class="block text-body-sm text-outline">{{ request.reference_number }}</span>
                            </div>
                        </div>
                    </td>
                    <td class="max-lg:hidden">{{ request.category }}</td>
                    <td v-if="showDoctor" class="max-md:hidden">{{ request.requester }}</td>
                    <td class="whitespace-nowrap max-md:hidden">{{ formatDateTime(request.submitted_at) }}</td>
                    <td><StatusBadge :status="request.status" /></td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
