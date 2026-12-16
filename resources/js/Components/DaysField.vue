<script setup>
import { computed } from 'vue';
import { endOfDay, formatDateTime } from '@/format';

/** Choosing how long access lasts, showing the date it leads to. The server works out the real date. */
const props = defineProps({
    modelValue: { type: [Number, String], required: true },
    label: { type: String, required: true },
    durations: { type: Object, required: true },
    note: { type: String, required: true },
    now: { type: Number, required: true }, // the server's time, in milliseconds
    later: { type: String, default: null }, // the new end must be after this
    cap: { type: String, default: null }, // access never ends after this
    error: { type: String, default: null },
});
const emit = defineEmits(['update:modelValue']);

const choose = (days) => emit('update:modelValue', days === '' ? '' : Number(days));
const listed = computed(() => props.durations.choices.filter((choice) => choice <= props.durations.max_days));
const end = computed(() => {
    const days = Number(props.modelValue);
    if (!Number.isInteger(days) || days < 1 || days > props.durations.max_days) {
        return null;
    }
    const moment = new Date(props.now + days * 86400000);
    const end = props.durations.calendar_days ? endOfDay(moment) : moment;
    return props.cap && end > new Date(props.cap) ? new Date(props.cap) : end;
});
const isTooEarly = computed(() => Boolean(props.later && end.value && end.value <= new Date(props.later)));
</script>

<template>
    <div class="field">
        <label for="access_days">{{ label }}</label>
        <div class="flex flex-wrap items-center gap-space-sm">
            <input v-if="durations.allow_custom" id="access_days" :value="modelValue" type="number" min="1" :max="durations.max_days" required class="w-24" @input="choose($event.target.value)" />
            <select v-else id="access_days" :value="modelValue" required @change="choose($event.target.value)">
                <option v-for="choice in listed" :key="choice" :value="choice">{{ choice }}</option>
            </select>
            <template v-if="durations.allow_custom">
                <button v-for="choice in listed" :key="choice" type="button" class="px-3 py-1.5 rounded-full text-label-md" :class="modelValue === choice ? 'bg-primary text-on-primary font-semibold' : 'bg-surface-container'" @click="choose(choice)">{{ choice }}</button>
            </template>
        </div>
        <span v-if="end" class="text-body-md" aria-live="polite">Access ends <strong>{{ formatDateTime(end) }}</strong>.</span>
        <span v-if="isTooEarly" class="field-error">This is not later than the current end. Choose more days.</span>
        <span class="text-body-sm text-outline">{{ note }}</span>
        <span v-if="error" class="field-error" role="alert">{{ error }}</span>
    </div>
</template>
