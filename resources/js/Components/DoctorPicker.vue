<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';

/** Finds one doctor by name. The server lists only doctors who can receive the document, and checks again on sharing. */
const props = defineProps({
    modelValue: { type: Object, default: null }, // { id, name, detail }
    url: { type: String, required: true },
    error: { type: String, default: null },
});
const emit = defineEmits(['update:modelValue']);

const search = ref('');
const results = ref(null); // null = nothing searched yet
const failed = ref(false);
let timer = null;
let latest = 0;

watch(search, (value) => {
    clearTimeout(timer);
    const turn = ++latest; // a slow old answer must not replace a newer one
    failed.value = false;
    if (value.trim().length < 2) {
        results.value = null;
        return;
    }
    timer = setTimeout(async () => {
        try {
            const response = await fetch(`${props.url}?search=${encodeURIComponent(value.trim())}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                throw new Error(response.status);
            }
            const found = await response.json();
            if (turn === latest) {
                results.value = found;
            }
        } catch {
            if (turn === latest) {
                results.value = null;
                failed.value = true;
            }
        }
    }, 300);
});
onBeforeUnmount(() => {
    clearTimeout(timer);
    latest++;
});

function choose(doctor) {
    emit('update:modelValue', doctor);
    search.value = '';
}
</script>

<template>
    <div class="field">
        <label for="doctor_search">Doctor</label>
        <div v-if="modelValue" class="flex items-center justify-between gap-space-md rounded-lg border border-outline-variant px-3 py-2">
            <span class="min-w-0">
                <span class="block font-semibold break-words">{{ modelValue.name }}</span>
                <span v-if="modelValue.detail" class="block text-body-sm text-outline">{{ modelValue.detail }}</span>
            </span>
            <button type="button" class="btn-text" @click="emit('update:modelValue', null)">Change</button>
        </div>
        <template v-else>
            <input id="doctor_search" v-model="search" type="text" maxlength="100" autocomplete="off" placeholder="Type a name" class="w-full" @keydown.enter.prevent />
            <ul v-if="results?.length" class="rounded-lg border border-outline-variant max-h-56 overflow-y-auto" aria-label="Doctors found">
                <li v-for="doctor in results" :key="doctor.id" class="border-b border-outline-variant last:border-0">
                    <button type="button" class="w-full px-3 py-2 text-left hover:bg-surface-container-low" @click="choose(doctor)">
                        <span class="block font-medium">{{ doctor.name }}</span>
                        <span v-if="doctor.detail" class="block text-body-sm text-outline">{{ doctor.detail }}</span>
                    </button>
                </li>
            </ul>
            <span class="text-body-sm text-outline" role="status">{{ results?.length === 0 ? 'No doctor with this name can receive documents.' : 'Only doctors who use this system are listed.' }}</span>
            <span v-if="failed" class="field-error" role="alert">The search did not work. Try again in a moment.</span>
        </template>
        <span v-if="error" class="field-error" role="alert">{{ error }}</span>
    </div>
</template>
