<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmationDialog from '@/Components/ConfirmationDialog.vue';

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

function closeOnEscape(event) {
    if (event.key === 'Escape') {
        closeForm();
        deleting.value = null;
    }
}
onMounted(() => window.addEventListener('keydown', closeOnEscape));
onBeforeUnmount(() => window.removeEventListener('keydown', closeOnEscape));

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

    <AuthenticatedLayout>
        <div class="flex flex-wrap items-end justify-between gap-space-md">
            <div class="flex flex-col gap-1">
                <h1 class="font-headline-sm text-headline-sm text-on-surface">Document Categories</h1>
                <p class="font-body-sm text-body-sm text-outline max-w-2xl">
                    Set how many days a doctor can access each kind of document. Medical Records can change the number when publishing.
                </p>
            </div>
            <button type="button" class="px-4 py-2 rounded-lg bg-primary text-on-primary font-label-md text-label-md font-semibold" @click="openForm()">
                Add category
            </button>
        </div>

        <div class="rounded-xl bg-surface-container-lowest shadow-sm overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-surface-container-low font-label-md text-label-md text-on-surface-variant">
                    <tr>
                        <th class="px-space-md py-3">Category</th>
                        <th class="px-space-md py-3 whitespace-nowrap">Days access lasts</th>
                        <th class="px-space-md py-3">Status</th>
                        <th class="px-space-md py-3">Requests</th>
                        <th class="px-space-md py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="font-body-md text-body-md text-on-surface">
                    <tr v-if="!categories.length">
                        <td colspan="5" class="px-space-md py-4 text-outline">No categories yet. Add the first one.</td>
                    </tr>
                    <tr v-for="category in categories" :key="category.id" class="border-t border-outline-variant">
                        <td class="px-space-md py-3">
                            <span class="font-semibold">{{ category.name }}</span>
                            <span v-if="category.description" class="block text-body-sm text-outline">{{ category.description }}</span>
                        </td>
                        <td class="px-space-md py-3 whitespace-nowrap">{{ days(category.access_days) }}</td>
                        <td class="px-space-md py-3">
                            <span
                                class="px-2.5 py-0.5 rounded-full text-body-sm font-semibold"
                                :class="category.is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-surface-container text-on-surface-variant'"
                            >
                                {{ category.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-space-md py-3">{{ category.requests_count }}</td>
                        <td class="px-space-md py-3">
                            <div class="flex justify-end gap-space-sm">
                                <button type="button" class="px-3 py-1.5 rounded-lg bg-surface-container font-label-md text-label-md text-on-surface" @click="openForm(category)">
                                    Edit
                                </button>
                                <button
                                    v-if="category.can_delete"
                                    type="button"
                                    class="px-3 py-1.5 rounded-lg bg-error text-on-error font-label-md text-label-md"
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

        <div v-if="formOpen" class="fixed inset-0 z-[100] flex items-center justify-center p-space-md" role="dialog" aria-modal="true" aria-labelledby="category_form_title">
            <div class="absolute inset-0 bg-inverse-surface/60 backdrop-blur-sm" @click="closeForm" />
            <form
                class="relative w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-xl bg-surface-container-lowest shadow-xl p-space-lg flex flex-col gap-space-md"
                @submit.prevent="save"
            >
                <h2 id="category_form_title" class="font-title-lg text-title-lg text-primary font-bold">
                    {{ editing ? 'Edit category' : 'Add category' }}
                </h2>

                <div class="flex flex-col gap-1.5">
                    <label for="category_name" class="font-label-md text-label-md font-semibold">Category name</label>
                    <input id="category_name" v-model="form.name" type="text" maxlength="150" required class="w-full p-3 rounded-lg bg-surface-container-low" />
                    <span v-if="form.errors.name" class="text-body-sm text-error" role="alert">{{ form.errors.name }}</span>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="category_days" class="font-label-md text-label-md font-semibold">Days access lasts</label>
                    <input id="category_days" v-model.number="form.access_days" type="number" min="1" :max="props.maxDays" required class="w-32 p-3 rounded-lg bg-surface-container-low" />
                    <span class="text-body-sm text-outline">
                        From 1 to {{ props.maxDays }} days.{{ editing ? ' Changes apply only to documents published from now on.' : '' }}
                    </span>
                    <span v-if="form.errors.access_days" class="text-body-sm text-error" role="alert">{{ form.errors.access_days }}</span>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="category_description" class="font-label-md text-label-md font-semibold">Description (optional)</label>
                    <textarea id="category_description" v-model="form.description" rows="2" maxlength="500" class="w-full p-3 rounded-lg bg-surface-container-low" />
                    <span v-if="form.errors.description" class="text-body-sm text-error" role="alert">{{ form.errors.description }}</span>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="flex items-center gap-2 font-label-md text-label-md font-semibold">
                        <input v-model="form.is_active" type="checkbox" />
                        Active
                    </label>
                    <span class="text-body-sm text-outline">Doctors can choose only active categories. Existing requests are not affected.</span>
                </div>

                <div class="flex justify-end gap-space-sm">
                    <button type="button" class="px-4 py-2 rounded-lg bg-surface-container font-label-md text-label-md" @click="closeForm">Cancel</button>
                    <button type="submit" :disabled="form.processing" class="px-4 py-2 rounded-lg bg-primary text-on-primary font-label-md text-label-md font-semibold disabled:opacity-60">
                        {{ form.processing ? 'Saving…' : 'Save' }}
                    </button>
                </div>
            </form>
        </div>

        <ConfirmationDialog
            :show="deleting !== null"
            title="Delete category"
            :message="`Delete &quot;${deleting?.name}&quot;? This cannot be undone.`"
            confirm-label="Delete"
            :processing="deleteBusy"
            @confirm="destroy"
            @cancel="deleting = null"
        />
    </AuthenticatedLayout>
</template>
