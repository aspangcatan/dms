<script setup>
import { computed, ref, watch } from 'vue';
import { formatSize } from '@/format';

const props = defineProps({
    modelValue: { type: Array, required: true },
    errors: { type: Object, default: () => ({}) },
    limits: { type: Object, required: true }, // { max_files, max_mb }
});
const emit = defineEmits(['update:modelValue']);

const problem = ref('');
const outdated = ref(false); // the list changed since the server answered
watch(() => props.errors, () => (outdated.value = false));
const serverErrors = computed(() => outdated.value ? [] : [...new Set(Object.entries(props.errors).filter(([key]) => key.startsWith('attachments')).map(([, text]) => text))]);

// Early feedback only; the server checks every file again.
function add(event) {
    problem.value = '';
    const files = [...props.modelValue];
    for (const file of event.target.files) {
        if (!/\.(pdf|jpe?g|png)$/i.test(file.name)) {
            problem.value = `"${file.name}" was not added. Only PDF, JPG and PNG files can be uploaded.`;
        } else if (file.size > props.limits.max_mb * 1024 * 1024) {
            problem.value = `"${file.name}" was not added. Each file can be up to ${props.limits.max_mb} MB.`;
        } else if (files.length >= props.limits.max_files) {
            problem.value = `You can attach up to ${props.limits.max_files} files at a time.`;
        } else {
            files.push(file);
        }
    }
    event.target.value = '';
    change(files);
}

function change(files) {
    outdated.value = true;
    emit('update:modelValue', files);
}
const remove = (index) => change(props.modelValue.filter((_, position) => position !== index));
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label class="self-start cursor-pointer px-3 py-1.5 rounded-lg bg-surface-container font-label-md text-label-md focus-within:ring-2 focus-within:ring-primary">
            <FontAwesomeIcon icon="paperclip" class="mr-1" />
            Attach files
            <input type="file" multiple accept=".pdf,.jpg,.jpeg,.png" class="sr-only" @change="add" />
        </label>
        <span class="text-body-sm text-outline">PDF, JPG or PNG. Up to {{ limits.max_files }} files, {{ limits.max_mb }} MB each.</span>
        <ul v-if="modelValue.length" class="flex flex-col gap-1">
            <li v-for="(file, index) in modelValue" :key="index" class="flex items-center gap-2 text-body-md">
                <span class="break-all">{{ file.name }}</span>
                <span class="text-body-sm text-outline whitespace-nowrap">{{ formatSize(file.size) }}</span>
                <button type="button" class="text-body-sm text-error font-semibold" :aria-label="`Remove ${file.name}`" @click="remove(index)">Remove</button>
            </li>
        </ul>
        <span v-if="problem" class="text-body-sm text-error" role="alert">{{ problem }}</span>
        <span v-for="text in serverErrors" :key="text" class="text-body-sm text-error" role="alert">{{ text }}</span>
    </div>
</template>
