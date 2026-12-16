<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({ settings: { type: Object, required: true } });

const form = useForm({ ...props.settings, duration_choices: props.settings.duration_choices.join(', ') });
const choicesError = computed(() => Object.entries(form.errors).find(([field]) => field.startsWith('duration_choices'))?.[1]);

const save = () =>
    form
        .transform((data) => ({ ...data, duration_choices: data.duration_choices.split(',').map((days) => days.trim()).filter(Boolean) }))
        .put('/admin/access-settings', { preserveScroll: true });

const switches = [
    ['allow_custom_duration', 'Medical Records can type any number of days', 'When off, they can pick only from the quick choices.'],
    ['allow_extension', 'Access can be extended', 'When off, Medical Records has to wait until access ends and give it again.'],
    ['count_calendar_days', 'Access lasts until the end of the last day', 'When off, access ends at the same time of day it was given.'],
    ['sharing_enabled', 'Doctors can share documents with other doctors', 'When off, nothing new can be shared.'],
    ['default_can_download', 'Download is ticked when publishing', 'Medical Records can change it for each document.'],
    ['default_can_share', 'Sharing is ticked when publishing', 'Medical Records can change it for each document.'],
];
</script>

<template>
    <Head title="Access Settings" />

    <AuthenticatedLayout :crumbs="[{ label: 'Access Settings' }]">
        <p class="text-outline max-w-2xl">These apply from now on. Access that was already given keeps its end date.</p>

        <form class="card max-w-2xl p-space-lg flex flex-col gap-space-lg" @submit.prevent="save">
            <div class="field">
                <label for="max_access_days">Longest access, in days</label>
                <input id="max_access_days" v-model.number="form.max_access_days" type="number" min="1" max="365" required class="w-32" />
                <span v-if="form.errors.max_access_days" class="field-error" role="alert">{{ form.errors.max_access_days }}</span>
            </div>

            <div class="field">
                <label for="duration_choices">Quick choices, in days</label>
                <input id="duration_choices" v-model="form.duration_choices" type="text" required class="w-full" />
                <span class="text-body-sm text-outline">Separate them with commas. Each document category still has its own number of days.</span>
                <span v-if="choicesError" class="field-error" role="alert">{{ choicesError }}</span>
            </div>

            <div class="field">
                <label for="expiry_reminder_days">Remind doctors before access ends, in days</label>
                <input id="expiry_reminder_days" v-model.number="form.expiry_reminder_days" type="number" min="0" max="30" required class="w-32" />
                <span class="text-body-sm text-outline">0 turns reminders off.</span>
                <span v-if="form.errors.expiry_reminder_days" class="field-error" role="alert">{{ form.errors.expiry_reminder_days }}</span>
            </div>

            <label v-for="[key, label, note] in switches" :key="key" class="flex items-start gap-space-sm">
                <input v-model="form[key]" type="checkbox" class="mt-1" />
                <span>
                    <span class="block text-body-md font-medium">{{ label }}</span>
                    <span class="block text-body-sm text-outline">{{ note }}</span>
                </span>
            </label>

            <div><button type="submit" class="btn-primary" :disabled="form.processing">{{ form.processing ? 'Please wait…' : 'Save' }}</button></div>
        </form>
    </AuthenticatedLayout>
</template>
