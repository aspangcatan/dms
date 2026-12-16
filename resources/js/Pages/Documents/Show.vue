<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DocumentSharing from '@/Components/DocumentSharing.vue';
import { formatDateTime } from '@/format';

const props = defineProps({
    document: { type: Object, required: true },
    sharing: { type: Object, default: null },
    shares: { type: Array, required: true },
});

const fileUrl = computed(() => `/documents/${props.document.id}/file`);
</script>

<template>
    <Head title="Document" />

    <AuthenticatedLayout :crumbs="[document.shared_by ? { label: 'Shared with Me', href: '/shared-with-me' } : { label: 'Documents', href: '/documents' }, { label: document.title }]">
        <div class="flex flex-wrap items-start justify-between gap-space-md">
            <div class="min-w-0 flex flex-col gap-1">
                <h2 class="text-headline-sm break-words">{{ document.title }}</h2>
                <span class="text-body-sm text-outline">{{ document.category }}</span>
                <p v-if="document.description" class="text-body-md whitespace-pre-line break-words">{{ document.description }}</p>
                <span class="text-body-md">You can open this document until <strong>{{ formatDateTime(document.expires_at) }}</strong>.</span>
                <span v-if="document.shared_by" class="text-body-md">Shared by {{ document.shared_by }}.</span>
            </div>
            <div class="flex flex-wrap gap-space-sm">
                <Link v-if="document.request_url" :href="document.request_url" class="btn-secondary">See request</Link>
                <a v-if="document.can_download" :href="`/documents/${document.id}/download`" class="btn-primary">Download</a>
            </div>
        </div>

        <DocumentSharing v-if="sharing || shares.length" :document="document" :durations="sharing?.durations" :shares="shares" />

        <div class="card overflow-hidden">
            <img v-if="document.is_image" :key="document.version" :src="fileUrl" :alt="document.title" class="max-w-full mx-auto" />
            <iframe v-else :key="document.version" :src="document.can_download ? fileUrl : `${fileUrl}#toolbar=0`" :title="document.title" class="w-full h-[80vh] border-0" />
        </div>
    </AuthenticatedLayout>
</template>
