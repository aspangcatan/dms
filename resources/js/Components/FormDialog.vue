<script setup>
import { onBeforeUnmount, onMounted } from 'vue';

/** Every pop-up in the app. */
defineProps({
    title: { type: String, required: true },
    submitLabel: { type: String, required: true },
    processing: { type: Boolean, default: false },
    danger: { type: Boolean, default: false }, // for actions that cannot be undone
});
const emit = defineEmits(['submit', 'close']);

const closeOnEscape = (event) => event.key === 'Escape' && emit('close');
onMounted(() => window.addEventListener('keydown', closeOnEscape));
onBeforeUnmount(() => window.removeEventListener('keydown', closeOnEscape));
</script>

<template>
    <div class="fixed inset-0 z-[100] flex items-center justify-center p-space-md" role="dialog" aria-modal="true" aria-labelledby="dialog_title">
        <div class="absolute inset-0 bg-inverse-surface/40" @click="emit('close')" />
        <form class="relative w-full max-w-lg max-h-[90vh] flex flex-col rounded-xl bg-surface-container-lowest shadow-xl" @submit.prevent="emit('submit')">
            <div class="flex items-center justify-between gap-space-md px-space-lg py-space-md border-b border-outline-variant">
                <h2 id="dialog_title" class="text-title-lg min-w-0 break-words">{{ title }}</h2>
                <button type="button" class="icon-button -mr-2 shrink-0" aria-label="Close" @click="emit('close')"><FontAwesomeIcon icon="xmark" /></button>
            </div>
            <div class="px-space-lg py-space-md overflow-y-auto flex flex-col gap-space-md">
                <slot />
            </div>
            <div class="flex flex-wrap items-center justify-end gap-space-sm px-space-lg py-space-md border-t border-outline-variant">
                <div class="mr-auto"><slot name="extra" /></div>
                <button type="button" class="btn-secondary" @click="emit('close')">Cancel</button>
                <button type="submit" :disabled="processing" :class="danger ? 'btn-danger' : 'btn-primary'">{{ processing ? 'Please wait…' : submitLabel }}</button>
            </div>
        </form>
    </div>
</template>
