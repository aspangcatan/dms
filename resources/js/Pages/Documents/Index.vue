<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import Tile from '@/Components/Tile.vue';
import { formatDate } from '@/format';

defineProps({
    documents: { type: Array, required: true },
    ended: { type: Object, required: true },
});

const statusText = ({ status, ended_at: at }) =>
    ({ expired: `Ended ${formatDate(at)}`, revoked: `Revoked ${formatDate(at)}`, unavailable: 'Not available right now' })[status];
</script>

<template>
    <Head title="Documents" />

    <AuthenticatedLayout :crumbs="[{ label: 'Documents' }]">
        <section class="flex flex-col gap-space-md">
            <h2 class="text-title-md">Ready to view</h2>
            <p v-if="!documents.length" class="text-outline">No documents to open right now.</p>
            <div v-else class="tiles">
                <Tile
                    v-for="document in documents"
                    :key="document.id"
                    :href="`/documents/${document.id}`"
                    icon="file"
                    :title="document.title"
                    :note="document.shared_by ? `Shared by ${document.shared_by}` : document.category"
                    :action="`${document.ends_soon ? 'Ends soon:' : 'Open until'} ${formatDate(document.expires_at)}`"
                />
            </div>
        </section>

        <section v-if="ended.data.length" class="flex flex-col gap-space-md">
            <div>
                <h2 class="text-title-md">No longer open</h2>
                <p class="text-outline">To see one again, ask Medical Records.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr><th>Document</th><th>Request</th><th>Given</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="access in ended.data" :key="access.id">
                            <td>
                                <span class="font-semibold">{{ access.title }}</span>
                                <span class="block text-body-sm text-outline">{{ access.category }}</span>
                            </td>
                            <td class="whitespace-nowrap"><Link :href="`/requests/${access.reference_number}`" class="text-primary font-semibold">{{ access.reference_number }}</Link></td>
                            <td class="whitespace-nowrap">{{ formatDate(access.granted_at) }}</td>
                            <td class="whitespace-nowrap">{{ statusText(access) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :paginator="ended" />
        </section>
    </AuthenticatedLayout>
</template>
