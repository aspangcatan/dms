<script setup>
import { formatSize } from '@/format';

defineProps({
    reference: { type: String, required: true },
    files: { type: Array, required: true },
});
</script>

<template>
    <ul v-if="files.length" class="flex flex-col gap-1 text-body-md">
        <li v-for="file in files" :key="file.id">
            <a :href="`/requests/${reference}/attachments/${file.id}`" target="_blank" rel="noopener noreferrer" class="text-primary underline break-all">
                <FontAwesomeIcon icon="paperclip" class="mr-1" />{{ file.name }}
            </a>
            <span class="ml-2 text-body-sm text-outline">{{ formatSize(file.size) }}</span>
        </li>
    </ul>
</template>
