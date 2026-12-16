<script setup>
import { onMounted } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormDialog from '@/Components/FormDialog.vue';
import { newRequestOpen } from '@/newRequest';

defineProps({ categories: { type: Array, required: true } });

const form = useForm({ title: '', document_category_id: '', additional_information: '' });
// Not an event: submitting opens the request's page, and events from a replaced page are lost.
const close = () => (newRequestOpen.value = false);
const submit = () => form.post('/requests', { onSuccess: close });

onMounted(() => document.getElementById('request_title').focus());
</script>

<template>
    <FormDialog title="New request" submit-label="Submit request" :processing="form.processing" @submit="submit" @close="close">
        <div class="field">
            <label for="request_title">Title</label>
            <input id="request_title" v-model="form.title" type="text" maxlength="255" required placeholder="For example: Discharge summary, March 2025" />
            <span v-if="form.errors.title" class="field-error" role="alert">{{ form.errors.title }}</span>
        </div>
        <div class="field">
            <label for="request_category">Category</label>
            <select id="request_category" v-model="form.document_category_id" required>
                <option value="" disabled>Choose a category</option>
                <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
            </select>
            <span v-if="form.errors.document_category_id" class="field-error" role="alert">{{ form.errors.document_category_id }}</span>
        </div>
        <div class="field">
            <label for="request_information">Additional information (optional)</label>
            <textarea id="request_information" v-model="form.additional_information" rows="5" maxlength="5000" placeholder="Anything that helps Medical Records find the right document" />
            <span v-if="form.errors.additional_information" class="field-error" role="alert">{{ form.errors.additional_information }}</span>
        </div>
    </FormDialog>
</template>
