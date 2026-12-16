<script setup>
import { router } from '@inertiajs/vue3';

defineProps({
    paginator: { type: Object, required: true },
});

const visit = (url) => url && router.get(url, {}, { preserveState: true, preserveScroll: true });
</script>

<template>
    <div v-if="paginator.last_page > 1" class="flex flex-wrap items-center justify-between gap-space-sm pt-space-md text-body-sm text-outline">
        <span>Showing {{ paginator.from }}–{{ paginator.to }} of {{ paginator.total }}</span>
        <div class="flex items-center gap-space-sm">
            <button type="button" :disabled="!paginator.prev_page_url" class="btn-secondary" @click="visit(paginator.prev_page_url)">Previous</button>
            <span>Page {{ paginator.current_page }} of {{ paginator.last_page }}</span>
            <button type="button" :disabled="!paginator.next_page_url" class="btn-secondary" @click="visit(paginator.next_page_url)">Next</button>
        </div>
    </div>
</template>
