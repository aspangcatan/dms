<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: { type: String, required: true },
    icon: { type: String, required: true }, // 'folder' for a request, 'file' for a document
    title: { type: String, required: true },
    note: { type: String, required: true },
    action: { type: String, required: true },
});
</script>

<template>
    <Link :href="href" class="group flex flex-col rounded-lg">
        <span class="h-24 rounded-lg bg-surface-container group-hover:bg-surface-container-high transition-colors flex items-center justify-center text-[2rem]">
            <FontAwesomeIcon v-if="icon === 'folder'" icon="folder" class="text-folder" />
            <FontAwesomeIcon v-else :icon="['far', 'file-lines']" class="text-outline" />
        </span>
        <span class="mt-2 font-semibold text-body-md truncate">{{ title }}</span>
        <span class="text-body-sm text-outline truncate">{{ note }}</span>
        <span class="text-body-sm text-primary font-semibold">{{ action }}</span>
    </Link>
</template>
