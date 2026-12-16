<script setup>
import { nextTick, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormDialog from '@/Components/FormDialog.vue';

const props = defineProps({
    categories: { type: Array, required: true },
    maxDays: { type: Number, required: true },
});

const blank = { name: '', description: '', access_days: 7, is_active: true };
const form = useForm({ ...blank });
const editing = ref(null); // the category being edited, or null when adding
const formOpen = ref(false);
const deleting = ref(null);
const deleteBusy = ref(false);

const days = (count) => `${count} ${count === 1 ? 'day' : 'days'}`;

function openForm(category = null) {
    editing.value = category;
    form.defaults(
        category
            ? {
                  name: category.name,
                  description: category.description ?? '',
                  access_days: category.access_days,
                  is_active: category.is_active,
              }
            : { ...blank },
    );
    form.reset();
    form.clearErrors();
    formOpen.value = true;
    nextTick(() => document.getElementById('category_name')?.focus());
}

function closeForm() {
    formOpen.value = false;
    editing.value = null;
}

function save() {
    const options = { preserveScroll: true, onSuccess: closeForm };
    if (editing.value) {
        form.put(`/admin/document-categories/${editing.value.id}`, options);
    } else {
        form.post('/admin/document-categories', options);
    }
}

function destroy() {
    router.delete(`/admin/document-categories/${deleting.value.id}`, {
        preserveScroll: true,
        onStart: () => (deleteBusy.value = true),
        onFinish: () => {
            deleteBusy.value = false;
            deleting.value = null;
        },
    });
}
</script>

<template>
    <Head title="Document Categories" />

    <AuthenticatedLayout :crumbs="[{ label: 'Document Categories' }]">
        <template #actions>
            <button type="button" class="btn-primary" @click="openForm()"><FontAwesomeIcon icon="plus" /> <span class="max-sm:sr-only">Add category</span></button>
        </template>

        <p class="text-outline max-w-2xl">Set how many days a doctor can access each kind of document. Medical Records can change the number when publishing.</p>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th class="whitespace-nowrap">Days access lasts</th>
                        <th>Status</th>
                        <th>Requests</th>
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!categories.length">
                        <td colspan="5" class="text-outline">No categories yet. Add the first one.</td>
                    </tr>
                    <tr v-for="category in categories" :key="category.id">
                        <td>
                            <span class="font-semibold">{{ category.name }}</span>
                            <span v-if="category.description" class="block text-body-sm text-outline">{{ category.description }}</span>
                        </td>
                        <td class="whitespace-nowrap">{{ days(category.access_days) }}</td>
                        <td>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-body-sm font-semibold"
                                :class="category.is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-surface-container text-on-surface-variant'"
                            >
                                {{ category.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>{{ category.requests_count }}</td>
                        <td>
                            <div class="flex justify-end gap-space-sm">
                                <button type="button" class="btn-secondary" @click="openForm(category)">
                                    Edit
                                </button>
                                <button
                                    v-if="category.can_delete"
                                    type="button"
                                    class="btn-secondary text-error"
                                    @click="deleting = category"
                                >
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <FormDialog v-if="formOpen" :title="editing ? 'Edit category' : 'Add category'" submit-label="Save" :processing="form.processing" @submit="save" @close="closeForm">
            <div class="field">
                <label for="category_name">Category name</label>
                <input id="category_name" v-model="form.name" type="text" maxlength="150" required class="w-full" />
                <span v-if="form.errors.name" class="field-error" role="alert">{{ form.errors.name }}</span>
            </div>

            <div class="field">
                <label for="category_days">Days access lasts</label>
                <input id="category_days" v-model.number="form.access_days" type="number" min="1" :max="props.maxDays" required class="w-32" />
                <span class="text-body-sm text-outline">
                    From 1 to {{ props.maxDays }} days.{{ editing ? ' Changes apply only to documents published from now on.' : '' }}
                </span>
                <span v-if="form.errors.access_days" class="field-error" role="alert">{{ form.errors.access_days }}</span>
            </div>

            <div class="field">
                <label for="category_description">Description (optional)</label>
                <textarea id="category_description" v-model="form.description" rows="2" maxlength="500" class="w-full" />
                <span v-if="form.errors.description" class="field-error" role="alert">{{ form.errors.description }}</span>
            </div>

            <div class="field">
                <label class="flex items-center gap-2 text-label-md font-semibold">
                    <input v-model="form.is_active" type="checkbox" />
                    Active
                </label>
                <span class="text-body-sm text-outline">Doctors can choose only active categories. Existing requests are not affected.</span>
            </div>
        </FormDialog>

        <FormDialog v-if="deleting" title="Delete category" submit-label="Delete" danger :processing="deleteBusy" @submit="destroy" @close="deleting = null">
            <p>Delete "{{ deleting.name }}"? This cannot be undone.</p>
        </FormDialog>
    </AuthenticatedLayout>
</template>
