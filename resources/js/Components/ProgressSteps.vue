<script setup>
import { computed } from 'vue';

const props = defineProps({ status: { type: String, required: true } });

const steps = ['Submitted', 'Verification', 'Processing', 'Published', 'Finished'];
const position = { submitted: 0, received: 1, under_verification: 1, for_clarification: 1, approved: 2, processing: 2, document_published: 3, completed: 4, closed: 4 };
const current = computed(() => position[props.status] ?? -1); // -1: rejected or cancelled
</script>

<template>
    <ol v-if="current >= 0" class="flex" aria-label="Progress">
        <li v-for="(step, index) in steps" :key="step" class="flex-1 flex flex-col items-center gap-1.5 relative" :aria-current="index === current ? 'step' : undefined">
            <span v-if="index > 0" class="absolute top-3 right-1/2 w-full h-0.5" :class="index <= current ? 'bg-primary' : 'bg-outline-variant'" />
            <span
                class="relative z-10 w-6 h-6 rounded-full flex items-center justify-center text-body-sm font-bold"
                :class="index < current || current === 4 ? 'bg-primary text-on-primary' : index === current ? 'bg-surface-container-lowest border-2 border-primary text-primary' : 'bg-surface-container text-outline'"
            >
                <FontAwesomeIcon v-if="index < current || current === 4" icon="check" class="text-body-sm" />
                <template v-else>{{ index + 1 }}</template>
            </span>
            <span class="text-body-sm text-center" :class="index === current ? 'font-semibold text-on-surface' : 'text-outline max-sm:sr-only'">{{ step }}</span>
        </li>
    </ol>
</template>
