<script setup>
import { computed } from 'vue';

/** The headline numbers of a period, on the dashboard and the reports page. */
const props = defineProps({ figures: { type: Object, required: true } }); // { requests, days_to_document, access }

const days = (count) => (count === null ? '—' : `${count} ${count === 1 ? 'day' : 'days'}`);
const groups = computed(() => [
    {
        title: 'Requests',
        items: [
            ['Submitted', props.figures.requests.submitted],
            ['Not finished', props.figures.requests.open],
            ['Completed', props.figures.requests.completed],
            ['Rejected', props.figures.requests.rejected],
            ['Cancelled', props.figures.requests.cancelled],
            ['Typical wait for a document', days(props.figures.days_to_document)],
        ],
    },
    {
        title: 'Document access',
        items: [
            ['Given', props.figures.access.given],
            ['Open now', props.figures.access.open],
            ['Expired', props.figures.access.expired],
            ['Revoked', props.figures.access.revoked],
            ['Shared with other doctors', props.figures.access.shared],
        ],
    },
]);
</script>

<template>
    <section v-for="group in groups" :key="group.title" class="card">
        <h2 class="card-title">{{ group.title }}</h2>
        <dl class="px-space-lg py-space-md grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-space-md">
            <div v-for="[label, value] in group.items" :key="label" class="flex flex-col-reverse justify-end">
                <dt class="text-body-sm text-outline">{{ label }}</dt>
                <dd class="text-headline-sm whitespace-nowrap">{{ value }}</dd>
            </div>
        </dl>
    </section>
</template>
