<script setup>
import { computed } from 'vue';

/** Compares amounts. One colour on purpose: the length shows the amount, and every number is written out. */
const props = defineProps({
    title: { type: String, required: true },
    rows: { type: Array, required: true }, // [{ label, total }], largest first
});

const most = computed(() => Math.max(1, ...props.rows.map((row) => row.total)));
const sum = computed(() => props.rows.reduce((total, row) => total + row.total, 0));
</script>

<template>
    <section class="card">
        <h2 class="card-title">{{ title }}</h2>
        <p v-if="!rows.length" class="px-space-lg py-space-md text-outline">No requests in this period.</p>
        <ul v-else class="px-space-lg py-space-md flex flex-col gap-3">
            <li v-for="row in rows" :key="row.label" :title="`${row.label}: ${row.total} of ${sum}`">
                <span class="flex justify-between gap-space-md"><span class="min-w-0 break-words">{{ row.label }}</span><span class="font-semibold tabular-nums">{{ row.total }}</span></span>
                <span class="block mt-1 h-2 rounded-r bg-primary" :style="{ width: `${(row.total / most) * 100}%` }" aria-hidden="true" />
            </li>
        </ul>
    </section>
</template>
