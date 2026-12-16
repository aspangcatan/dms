<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDateTime } from '@/format';

defineProps({ inbox: { type: Object, required: true } });

const unread = computed(() => usePage().props.notifications.unread);
const markRead = () => router.post('/notifications/read', {}, { preserveScroll: true });
</script>

<template>
    <Head title="Notifications" />

    <AuthenticatedLayout :crumbs="[{ label: 'Notifications' }]">
        <div v-if="unread"><button type="button" class="btn-secondary" @click="markRead">Mark all as read</button></div>
        <p v-if="!inbox.data.length" class="text-outline">Nothing yet.</p>
        <div v-else class="card overflow-hidden">
            <Link
                v-for="item in inbox.data"
                :key="item.id"
                :href="item.url"
                class="block px-space-lg py-3 border-b border-outline-variant last:border-0 hover:bg-surface-container-low"
                :class="{ 'bg-primary-fixed/50': item.is_unread }"
            >
                <span class="block font-semibold">{{ item.title }}<span v-if="item.is_unread" class="ml-2 text-body-sm text-primary">New</span></span>
                <span class="block text-on-surface-variant">{{ item.message }}</span>
                <span class="block text-body-sm text-outline">{{ item.reference_number ? `${item.reference_number}, ` : '' }}{{ formatDateTime(item.created_at) }}</span>
            </Link>
        </div>
        <Pagination :paginator="inbox" />
    </AuthenticatedLayout>
</template>
