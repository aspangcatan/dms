<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AccessTable from '@/Components/AccessTable.vue';
import ReportFigures from '@/Components/ReportFigures.vue';
import RequestTable from '@/Components/RequestTable.vue';
import StageTabs from '@/Components/StageTabs.vue';
import Tile from '@/Components/Tile.vue';
import { formatDate } from '@/format';
import { todo } from '@/nextStep';

defineProps({
    queues: { type: Array, required: true },
    waiting: { type: Array, default: null }, // null = this person never has a turn
    documents: { type: Array, default: null }, // null = not a doctor
    ending: { type: Array, default: null }, // null = cannot extend access
    figures: { type: Object, default: null }, // null = does not see reports
    recent: { type: Array, required: true },
});

const isDoctor = computed(() => usePage().props.auth.user.role === 'doctor');
const openStage = (queue) => router.get('/requests', { queue });
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout :crumbs="[{ label: 'Dashboard' }]">
        <section v-if="waiting && (!isDoctor || waiting.length)" class="flex flex-col gap-space-md">
            <h2 class="text-title-md">{{ isDoctor ? 'Needs your reply' : 'Do next' }}</h2>
            <p v-if="!waiting.length" class="text-outline">You are all caught up.</p>
            <div v-else class="tiles">
                <Tile
                    v-for="request in waiting"
                    :key="request.reference_number"
                    :href="`/requests/${request.reference_number}`"
                    icon="folder"
                    :title="request.title"
                    :note="isDoctor ? request.reference_number : request.requester"
                    :action="todo[request.status.value]"
                />
            </div>
        </section>

        <section v-if="documents" class="flex flex-col gap-space-md">
            <div class="flex items-center justify-between gap-space-md">
                <h2 class="text-title-md">Ready to view</h2>
                <Link href="/documents" class="text-primary font-semibold">See all</Link>
            </div>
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

        <section v-if="ending?.length" class="flex flex-col gap-space-md">
            <div class="flex items-center justify-between gap-space-md">
                <h2 class="text-title-md">Access ending soon</h2>
                <Link href="/access?show=ending" class="text-primary font-semibold">See all</Link>
            </div>
            <AccessTable :access="ending" empty="" />
        </section>

        <section v-if="figures" class="flex flex-col gap-space-md">
            <div class="flex items-center justify-between gap-space-md">
                <h2 class="text-title-md">Last 30 days</h2>
                <Link href="/admin/reports" class="text-primary font-semibold">See reports</Link>
            </div>
            <ReportFigures :figures="figures" />
        </section>

        <section class="flex flex-col gap-space-md">
            <div class="flex items-center justify-between gap-space-md">
                <h2 class="text-title-md">Latest requests</h2>
                <Link href="/requests?queue=all" class="text-primary font-semibold">See all</Link>
            </div>
            <StageTabs :queues="queues" @select="openStage" />
            <RequestTable :requests="recent" :show-doctor="!isDoctor" :empty="isDoctor ? 'You have not made a request yet.' : 'No requests yet.'" />
        </section>
    </AuthenticatedLayout>
</template>
