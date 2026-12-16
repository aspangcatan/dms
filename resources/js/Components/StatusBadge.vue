<script setup>
defineProps({
    status: { type: Object, required: true }, // { value, label }
});

const colors = {
    submitted: 'bg-sky-100 text-sky-900',
    received: 'bg-sky-100 text-sky-900',
    under_verification: 'bg-indigo-100 text-indigo-900',
    for_clarification: 'bg-amber-100 text-amber-900',
    approved: 'bg-teal-100 text-teal-900',
    processing: 'bg-teal-100 text-teal-900',
    document_published: 'bg-emerald-100 text-emerald-900',
    completed: 'bg-emerald-100 text-emerald-900',
    rejected: 'bg-error-container text-on-error-container',
};
</script>

<template>
    <span class="inline-block px-2.5 py-0.5 rounded-full text-body-sm font-semibold whitespace-nowrap" :class="colors[status.value] ?? 'bg-surface-container text-on-surface-variant'">
        {{ status.label }}
    </span>
</template>
