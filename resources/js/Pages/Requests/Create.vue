<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AttachmentPicker from '@/Components/AttachmentPicker.vue';
import PatientFields from '@/Components/PatientFields.vue';

defineProps({
    categories: { type: Array, required: true },
    upload: { type: Object, required: true },
});

const form = useForm({
    patient_hospital_number: '',
    patient_last_name: '',
    patient_first_name: '',
    patient_middle_name: '',
    patient_suffix: '',
    patient_birthdate: '',
    document_category_id: '',
    document_requested: '',
    purpose: '',
    remarks: '',
    attachments: [],
});
</script>

<template>
    <Head title="New Request" />

    <AuthenticatedLayout>
        <div class="flex flex-col gap-1">
            <h1 class="font-headline-sm text-headline-sm text-on-surface">New Request</h1>
            <p class="font-body-sm text-body-sm text-outline">Medical Records will check that the document is available before approving your request.</p>
        </div>

        <form class="max-w-3xl flex flex-col gap-space-lg" @submit.prevent="form.post('/requests')">
            <section class="rounded-xl bg-surface-container-lowest shadow-sm p-space-lg flex flex-col gap-space-md">
                <h2 class="font-title-md text-title-md">Patient</h2>
                <PatientFields :form="form" />
            </section>

            <section class="rounded-xl bg-surface-container-lowest shadow-sm p-space-lg flex flex-col gap-space-md">
                <h2 class="font-title-md text-title-md">Document</h2>

                <div class="flex flex-col gap-1.5">
                    <label for="document_category_id" class="font-label-md text-label-md font-semibold">Category</label>
                    <select id="document_category_id" v-model="form.document_category_id" required class="w-full p-3 rounded-lg bg-surface-container-low">
                        <option value="" disabled>Choose a category</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                    <span v-if="form.errors.document_category_id" class="text-body-sm text-error" role="alert">{{ form.errors.document_category_id }}</span>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="document_requested" class="font-label-md text-label-md font-semibold">Document needed</label>
                    <input id="document_requested" v-model="form.document_requested" type="text" maxlength="255" required placeholder="For example: discharge summary, March 2025 admission" class="w-full p-3 rounded-lg bg-surface-container-low" />
                    <span v-if="form.errors.document_requested" class="text-body-sm text-error" role="alert">{{ form.errors.document_requested }}</span>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="purpose" class="font-label-md text-label-md font-semibold">Purpose</label>
                    <textarea id="purpose" v-model="form.purpose" rows="3" maxlength="2000" required class="w-full p-3 rounded-lg bg-surface-container-low" />
                    <span v-if="form.errors.purpose" class="text-body-sm text-error" role="alert">{{ form.errors.purpose }}</span>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="remarks" class="font-label-md text-label-md font-semibold">Remarks (optional)</label>
                    <textarea id="remarks" v-model="form.remarks" rows="2" maxlength="2000" class="w-full p-3 rounded-lg bg-surface-container-low" />
                    <span v-if="form.errors.remarks" class="text-body-sm text-error" role="alert">{{ form.errors.remarks }}</span>
                </div>

                <div class="flex flex-col gap-1.5">
                    <span class="font-label-md text-label-md font-semibold">Supporting files (optional)</span>
                    <AttachmentPicker v-model="form.attachments" :errors="form.errors" :limits="upload" />
                </div>
            </section>

            <div class="flex justify-end gap-space-sm">
                <Link href="/requests" class="px-4 py-2 rounded-lg bg-surface-container font-label-md text-label-md">Cancel</Link>
                <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-primary text-on-primary font-label-md text-label-md font-semibold disabled:opacity-60">
                    {{ form.processing ? 'Submitting…' : 'Submit request' }}
                </button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
