<script setup>
defineProps({
    queues: { type: Array, required: true }, // [{ value, label, count }]
    current: { type: String, default: null },
});
defineEmits(['select']);
</script>

<template>
    <nav class="flex flex-wrap gap-space-sm" aria-label="Request stage">
        <button
            v-for="queue in queues"
            :key="queue.value"
            type="button"
            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-body-md border transition-colors"
            :class="queue.value === current ? 'bg-primary-fixed border-primary-fixed text-primary font-semibold' : 'border-outline-variant text-on-surface-variant hover:bg-surface-container-low'"
            :aria-current="queue.value === current ? 'true' : undefined"
            @click="$emit('select', queue.value)"
        >
            {{ queue.label }} <span class="text-body-sm" :class="{ 'font-semibold': queue.count }">{{ queue.count }}</span>
        </button>
    </nav>
</template>
