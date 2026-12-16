<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AttachmentLinks from '@/Components/AttachmentLinks.vue';
import AttachmentPicker from '@/Components/AttachmentPicker.vue';
import PatientFields from '@/Components/PatientFields.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate, formatDateTime } from '@/format';

const props = defineProps({
    request: { type: Object, required: true },
    timeline: { type: Array, required: true },
    conversation: { type: Array, default: null }, // null = this person may not read it
    attachments: { type: Array, required: true },
    actions: { type: Array, required: true },
    can: { type: Object, required: true },
    upload: { type: Object, required: true },
});

const url = computed(() => `/requests/${props.request.reference_number}`);
const secondary = ['request_clarification', 'reject', 'cancel', 'reopen'];

const details = computed(() => [
    ['Hospital number', props.request.patient.hospital_number],
    ['Date of birth', formatDate(props.request.patient.birthdate)],
    ['Requesting doctor', [props.request.requester, props.request.requester_designation].filter(Boolean).join(', ')],
    ['Submitted', formatDateTime(props.request.submitted_at)],
    ['Category', props.request.category],
    ['Document needed', props.request.document_requested],
    ['Purpose', props.request.purpose],
    ['Remarks', props.request.remarks],
    ['Reason for rejecting', props.request.rejection_reason],
    ['Reason for cancelling', props.request.cancellation_reason],
].filter(([, value]) => value));

const action = ref(null); // the action waiting for confirmation
const actionForm = useForm({ action: '', reason: '' });

function openAction(chosen) {
    // Not reset(): after a successful submit it brings back the text just sent.
    Object.assign(actionForm, { action: chosen.value, reason: '' });
    actionForm.clearErrors();
    action.value = chosen;
}
const closeAction = () => (action.value = null);
// Also closes when the server refuses: the page then shows why, and the current status.
const runAction = () => actionForm.post(`${url.value}/actions`, { preserveScroll: true, onSuccess: closeAction });

const correcting = ref(false);
const patientForm = useForm({});

function openCorrection() {
    const patient = Object.fromEntries(Object.entries(props.request.patient).map(([key, value]) => [`patient_${key}`, value ?? '']));
    patientForm.defaults(patient);
    patientForm.reset();
    patientForm.clearErrors();
    correcting.value = true;
}
const savePatient = () => patientForm.put(`${url.value}/patient`, { preserveScroll: true, onSuccess: () => (correcting.value = false) });

const messageForm = useForm({ message: '', attachments: [] });
const sendMessage = () => messageForm.post(`${url.value}/messages`, { preserveScroll: true, onSuccess: () => Object.assign(messageForm, { message: '', attachments: [] }) });

const refreshing = ref(false);
const refresh = () => router.reload({ onStart: () => (refreshing.value = true), onFinish: () => (refreshing.value = false) });

function closeOnEscape(event) {
    if (event.key === 'Escape') {
        closeAction();
        correcting.value = false;
    }
}
onMounted(() => window.addEventListener('keydown', closeOnEscape));
onBeforeUnmount(() => window.removeEventListener('keydown', closeOnEscape));
</script>

<template>
    <Head :title="request.reference_number" />

    <AuthenticatedLayout>
        <div class="flex flex-wrap items-start justify-between gap-space-md">
            <div class="flex flex-col gap-1">
                <Link href="/requests" class="text-body-sm text-primary font-semibold">← Back to requests</Link>
                <div class="flex flex-wrap items-center gap-space-sm">
                    <h1 class="font-headline-sm text-headline-sm text-on-surface">{{ request.reference_number }}</h1>
                    <StatusBadge :status="request.status" />
                </div>
            </div>
            <div v-if="actions.length" class="flex flex-wrap gap-space-sm">
                <button
                    v-for="option in actions"
                    :key="option.value"
                    type="button"
                    class="px-4 py-2 rounded-lg font-label-md text-label-md font-semibold"
                    :class="secondary.includes(option.value) ? 'bg-surface-container text-on-surface' : 'bg-primary text-on-primary'"
                    @click="openAction(option)"
                >
                    {{ option.label }}
                </button>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-space-lg items-start">
            <div class="lg:col-span-2 min-w-0 flex flex-col gap-space-lg">
                <section class="rounded-xl bg-surface-container-lowest shadow-sm p-space-lg flex flex-col gap-space-md">
                    <div class="flex items-start justify-between gap-space-md">
                        <h2 class="font-title-lg text-title-lg">{{ request.patient_name }}</h2>
                        <button v-if="can.correct_patient" type="button" class="shrink-0 px-3 py-1.5 rounded-lg bg-surface-container font-label-md text-label-md" @click="openCorrection">
                            Correct patient details
                        </button>
                    </div>
                    <dl class="grid sm:grid-cols-[11rem_1fr] gap-x-space-md gap-y-2 text-body-md">
                        <template v-for="[label, value] in details" :key="label">
                            <dt class="text-outline">{{ label }}</dt>
                            <dd class="whitespace-pre-line break-words mb-1 sm:mb-0">{{ value }}</dd>
                        </template>
                    </dl>
                    <div v-if="attachments.length" class="flex flex-col gap-1.5">
                        <h3 class="font-label-md text-label-md font-semibold">Supporting files</h3>
                        <AttachmentLinks :reference="request.reference_number" :files="attachments" />
                    </div>
                </section>

                <section v-if="conversation !== null" class="rounded-xl bg-surface-container-lowest shadow-sm p-space-lg flex flex-col gap-space-md">
                    <div class="flex items-center justify-between gap-space-md">
                        <h2 class="font-title-md text-title-md">Conversation</h2>
                        <button type="button" :disabled="refreshing" class="px-3 py-1.5 rounded-lg bg-surface-container font-label-md text-label-md disabled:opacity-60" @click="refresh">
                            {{ refreshing ? 'Checking…' : 'Check for new messages' }}
                        </button>
                    </div>

                    <ol class="flex flex-col gap-space-md">
                        <template v-for="entry in conversation" :key="entry.id">
                            <li v-if="entry.is_message" class="max-w-[85%] rounded-xl px-space-md py-3 flex flex-col gap-1" :class="entry.is_mine ? 'self-end bg-primary-fixed' : 'self-start bg-surface-container-low'">
                                <span class="text-body-sm text-on-surface-variant">
                                    <span class="font-semibold">{{ entry.is_mine ? 'You' : entry.sender }}</span>
                                    <template v-if="entry.sender_role && !entry.is_mine"> ({{ entry.sender_role }})</template>
                                    · {{ formatDateTime(entry.created_at) }}
                                </span>
                                <p v-if="entry.message" class="text-body-md whitespace-pre-line break-words">{{ entry.message }}</p>
                                <AttachmentLinks :reference="request.reference_number" :files="entry.attachments" />
                            </li>
                            <li v-else class="self-center text-center text-body-sm text-outline">
                                {{ entry.message }} {{ entry.sender }}, {{ formatDateTime(entry.created_at) }}
                            </li>
                        </template>
                    </ol>

                    <form v-if="can.message" class="flex flex-col gap-space-sm border-t border-outline-variant pt-space-md" @submit.prevent="sendMessage">
                        <label for="message" class="font-label-md text-label-md font-semibold">Message</label>
                        <textarea id="message" v-model="messageForm.message" rows="3" maxlength="5000" class="w-full p-3 rounded-lg bg-surface-container-low" />
                        <span v-if="messageForm.errors.message" class="text-body-sm text-error" role="alert">{{ messageForm.errors.message }}</span>
                        <div class="flex flex-wrap items-start justify-between gap-space-md">
                            <AttachmentPicker v-model="messageForm.attachments" :errors="messageForm.errors" :limits="upload" />
                            <button type="submit" :disabled="messageForm.processing" class="px-4 py-2 rounded-lg bg-primary text-on-primary font-label-md text-label-md font-semibold disabled:opacity-60">
                                {{ messageForm.processing ? 'Sending…' : 'Send' }}
                            </button>
                        </div>
                    </form>
                    <p v-else class="text-body-sm text-outline border-t border-outline-variant pt-space-md">This conversation is closed because the request is {{ request.status.label }}.</p>
                </section>
            </div>

            <section class="rounded-xl bg-surface-container-lowest shadow-sm p-space-lg flex flex-col gap-space-md">
                <h2 class="font-title-md text-title-md">Workflow timeline</h2>
                <ol class="flex flex-col gap-space-md border-l-2 border-outline-variant pl-space-md">
                    <li v-for="entry in timeline" :key="entry.id" class="flex flex-col">
                        <span class="text-body-md font-semibold">{{ entry.message }}</span>
                        <span v-if="entry.reason" class="text-body-md whitespace-pre-line break-words">{{ entry.reason }}</span>
                        <span class="text-body-sm text-outline">{{ entry.sender }}, {{ formatDateTime(entry.created_at) }}</span>
                    </li>
                </ol>
            </section>
        </div>

        <div v-if="action" class="fixed inset-0 z-[100] flex items-center justify-center p-space-md" role="dialog" aria-modal="true" aria-labelledby="action_title">
            <div class="absolute inset-0 bg-inverse-surface/60 backdrop-blur-sm" @click="closeAction" />
            <form class="relative w-full max-w-lg rounded-xl bg-surface-container-lowest shadow-xl p-space-lg flex flex-col gap-space-md" @submit.prevent="runAction">
                <h2 id="action_title" class="font-title-lg text-title-lg font-semibold">{{ action.label }}</h2>
                <p class="text-body-md text-on-surface-variant">{{ request.reference_number }}, {{ request.patient_name }}</p>
                <div v-if="action.reason_label" class="flex flex-col gap-1.5">
                    <label for="action_reason" class="font-label-md text-label-md font-semibold">{{ action.reason_label }}</label>
                    <textarea id="action_reason" v-model="actionForm.reason" rows="4" maxlength="2000" :required="action.needs_reason" class="w-full p-3 rounded-lg bg-surface-container-low" />
                </div>
                <span v-if="actionForm.hasErrors" class="text-body-sm text-error" role="alert">{{ Object.values(actionForm.errors)[0] }}</span>
                <div class="flex justify-end gap-space-sm">
                    <button type="button" class="px-4 py-2 rounded-lg bg-surface-container font-label-md text-label-md" @click="closeAction">Back</button>
                    <button type="submit" :disabled="actionForm.processing" class="px-4 py-2 rounded-lg bg-primary text-on-primary font-label-md text-label-md font-semibold disabled:opacity-60">
                        {{ actionForm.processing ? 'Saving…' : action.label }}
                    </button>
                </div>
            </form>
        </div>

        <div v-if="correcting" class="fixed inset-0 z-[100] flex items-center justify-center p-space-md" role="dialog" aria-modal="true" aria-labelledby="patient_title">
            <div class="absolute inset-0 bg-inverse-surface/60 backdrop-blur-sm" @click="correcting = false" />
            <form class="relative w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-xl bg-surface-container-lowest shadow-xl p-space-lg flex flex-col gap-space-md" @submit.prevent="savePatient">
                <h2 id="patient_title" class="font-title-lg text-title-lg font-semibold">Correct patient details</h2>
                <PatientFields :form="patientForm" />
                <div class="flex justify-end gap-space-sm">
                    <button type="button" class="px-4 py-2 rounded-lg bg-surface-container font-label-md text-label-md" @click="correcting = false">Cancel</button>
                    <button type="submit" :disabled="patientForm.processing" class="px-4 py-2 rounded-lg bg-primary text-on-primary font-label-md text-label-md font-semibold disabled:opacity-60">
                        {{ patientForm.processing ? 'Saving…' : 'Save' }}
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
