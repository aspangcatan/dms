<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormDialog from '@/Components/FormDialog.vue';
import ProgressSteps from '@/Components/ProgressSteps.vue';
import RequestDocuments from '@/Components/RequestDocuments.vue';
import RequestMessages from '@/Components/RequestMessages.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDateTime } from '@/format';
import { nextStep } from '@/nextStep';

const props = defineProps({
    request: { type: Object, required: true },
    timeline: { type: Array, required: true },
    conversation: { type: Array, default: null }, // null = this person may not read it
    documents: { type: Array, required: true },
    publishing: { type: Object, default: null },
    durations: { type: Object, default: null },
    actions: { type: Array, required: true },
    can: { type: Object, required: true },
    upload: { type: Object, required: true },
});

const url = computed(() => `/requests/${props.request.reference_number}`);
const role = computed(() => usePage().props.auth.user.role);

// Messages and history are separate on the page: one to talk, one to look things up.
const messages = computed(() => props.conversation?.filter((entry) => entry.is_message) ?? []);
const history = computed(() => [...(props.conversation?.filter((entry) => !entry.is_message) ?? props.timeline)].reverse());

const needsReply = computed(() => role.value === 'doctor' && props.can.message && props.request.status.value === 'for_clarification');
function reply() {
    const box = document.getElementById('message');
    box.scrollIntoView({ block: 'center' });
    box.focus({ preventScroll: true });
}

const canOpen = computed(() => props.documents.some((document) => document.can_open || (document.is_published && !document.is_restricted && document.access.status === 'active')));

const secondary = ['request_clarification', 'reject', 'cancel', 'reopen'];
const reason = computed(() => props.request.rejection_reason ?? props.request.cancellation_reason);

const details = computed(() => [
    ['Doctor', role.value === 'doctor' ? null : [props.request.requester, props.request.requester_designation].filter(Boolean).join(', ')],
    ['Category', props.request.category],
    ['Additional information', props.request.additional_information],
    ['Submitted', formatDateTime(props.request.submitted_at)],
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
</script>

<template>
    <Head :title="request.reference_number" />

    <AuthenticatedLayout :crumbs="[{ label: role === 'doctor' ? 'My Requests' : 'Requests', href: '/requests' }, { label: request.reference_number }]">
        <div class="grid gap-space-lg items-start" :class="{ 'lg:grid-cols-[minmax(0,1fr)_22rem] 2xl:grid-cols-[minmax(0,1fr)_26rem]': conversation !== null }">
            <div class="min-w-0 flex flex-col gap-space-lg">
                <div class="flex flex-wrap items-center gap-space-sm">
                    <FontAwesomeIcon icon="folder" class="text-folder text-headline-sm" />
                    <h2 class="text-headline-sm min-w-0 break-words">{{ request.title }}</h2>
                    <StatusBadge :status="request.status" />
                </div>

                <section class="card p-space-lg flex flex-col gap-space-lg" aria-label="Next step">
                    <ProgressSteps :status="request.status.value" />
                    <div class="flex flex-wrap items-center justify-between gap-space-md">
                        <div class="text-body-lg font-semibold">
                            {{ nextStep(request.status.value, role, canOpen) }}
                            <p v-if="reason" class="text-body-md font-normal text-on-surface-variant whitespace-pre-line break-words">Reason: {{ reason }}</p>
                        </div>
                        <div v-if="actions.length || needsReply" class="flex flex-wrap gap-space-sm">
                            <button v-if="needsReply" type="button" class="btn-primary" @click="reply">Reply</button>
                            <button v-for="option in actions" :key="option.value" type="button" :class="secondary.includes(option.value) ? 'btn-secondary' : 'btn-primary'" @click="openAction(option)">{{ option.label }}</button>
                        </div>
                    </div>
                </section>

                <RequestDocuments :request="request" :documents="documents" :publishing="publishing" :durations="durations" :can="can" :upload="upload" />

                <section class="card">
                    <h2 class="card-title">Request details</h2>
                    <dl class="px-space-lg py-space-md grid sm:grid-cols-[10rem_1fr] gap-x-space-md sm:gap-y-2.5 text-body-md">
                        <template v-for="[label, value] in details" :key="label">
                            <dt class="text-outline">{{ label }}</dt>
                            <dd class="whitespace-pre-line break-words max-sm:mb-2.5">{{ value }}</dd>
                        </template>
                    </dl>
                </section>

                <details class="card group" :open="conversation === null">
                    <summary class="card-title group-[:not([open])]:border-0 cursor-pointer select-none">History ({{ history.length }})</summary>
                    <ol class="px-space-lg">
                        <li v-for="entry in history" :key="entry.id" class="py-3 border-b border-outline-variant last:border-0 flex flex-wrap justify-between gap-x-space-md">
                            <span class="text-body-md min-w-0 break-words">
                                {{ entry.message }}
                                <span v-if="entry.reason" class="block text-on-surface-variant whitespace-pre-line">Reason: {{ entry.reason }}</span>
                            </span>
                            <span class="text-body-sm text-outline">{{ entry.sender }}, {{ formatDateTime(entry.created_at) }}</span>
                        </li>
                    </ol>
                </details>
            </div>

            <RequestMessages v-if="conversation !== null" :request="request" :messages="messages" :can-write="can.message" :upload="upload" />
        </div>

        <FormDialog v-if="action" :title="action.label" :submit-label="action.label" :processing="actionForm.processing" @submit="runAction" @close="closeAction">
            <p class="text-body-md text-on-surface-variant">{{ request.title }}, {{ request.reference_number }}</p>
            <div v-if="action.reason_label" class="field">
                <label for="action_reason">{{ action.reason_label }}</label>
                <textarea id="action_reason" v-model="actionForm.reason" rows="4" maxlength="2000" :required="action.needs_reason" class="w-full" />
            </div>
            <span v-if="actionForm.hasErrors" class="field-error" role="alert">{{ Object.values(actionForm.errors)[0] }}</span>
        </FormDialog>
    </AuthenticatedLayout>
</template>
