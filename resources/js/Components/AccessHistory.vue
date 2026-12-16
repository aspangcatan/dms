<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormDialog from '@/Components/FormDialog.vue';
import { formatDateTime } from '@/format';

/** Every time a doctor was given access to one document, and who they shared it with. For staff only. */
defineProps({ grants: { type: Array, required: true } });

const statuses = { active: 'Active', expired: 'Ended', revoked: 'Revoked' };

const stopping = ref(null);
const form = useForm({ reason: '' });
function openStop(share) {
    form.reason = '';
    form.clearErrors();
    stopping.value = share;
}
const stop = () => form.post(`/shares/${stopping.value.id}/revoke`, { preserveScroll: true, onSuccess: () => (stopping.value = null) });
</script>

<template>
    <div>
        <details class="text-body-sm">
            <summary class="cursor-pointer select-none font-semibold text-on-surface-variant">Access history ({{ grants.length }})</summary>
            <ol class="mt-2 flex flex-col gap-2">
                <li v-for="grant in grants" :key="grant.id" class="rounded-lg bg-surface-container-low px-space-md py-2 flex flex-col gap-1.5 break-words">
                    <span><strong>{{ statuses[grant.status] }}.</strong> Given by {{ grant.granted_by }}, {{ formatDateTime(grant.granted_at) }}</span>
                    <span v-for="extension in grant.extensions" :key="extension.id">
                        Extended by {{ extension.by }}, {{ formatDateTime(extension.at) }}: from {{ formatDateTime(extension.from) }} to {{ formatDateTime(extension.to) }}
                        <span class="block whitespace-pre-line text-on-surface-variant">Reason: {{ extension.reason }}</span>
                    </span>
                    <span v-if="grant.revoked">
                        Revoked by {{ grant.revoked.by }}, {{ formatDateTime(grant.revoked.at) }}
                        <span class="block whitespace-pre-line text-on-surface-variant">Reason: {{ grant.revoked.reason }}</span>
                    </span>
                    <span v-else>{{ grant.status === 'active' ? 'Ends' : 'Ended' }} {{ formatDateTime(grant.expires_at) }}</span>

                    <ul v-if="grant.shares.length" class="mt-1 pl-space-md border-l-2 border-outline-variant flex flex-col gap-2">
                        <li v-for="share in grant.shares" :key="share.id" class="flex flex-wrap items-center justify-between gap-space-sm">
                            <span class="min-w-0">
                                Shared with <strong>{{ share.recipient }}</strong>, {{ formatDateTime(share.shared_at) }}
                                <span v-if="share.revoked" class="block">
                                    Stopped by {{ share.revoked.by }}, {{ formatDateTime(share.revoked.at) }}
                                    <span class="block whitespace-pre-line text-on-surface-variant">Reason: {{ share.revoked.reason }}</span>
                                </span>
                                <span v-else class="block">{{ share.status === 'active' ? 'Ends' : 'Ended' }} {{ formatDateTime(share.expires_at) }}</span>
                            </span>
                            <button v-if="share.can_stop" type="button" class="btn-secondary" @click="openStop(share)">Stop sharing</button>
                        </li>
                    </ul>
                </li>
            </ol>
        </details>

        <FormDialog v-if="stopping" title="Stop sharing" submit-label="Stop sharing" danger :processing="form.processing" @submit="stop" @close="stopping = null">
            <p>{{ stopping.recipient }} will no longer be able to open this document. The doctor who requested it keeps their access. Both are notified.</p>
            <div class="field">
                <label for="stop_reason">Reason (only staff can read this)</label>
                <textarea id="stop_reason" v-model="form.reason" rows="3" maxlength="1000" required class="w-full" />
                <span v-if="form.errors.reason" class="field-error" role="alert">{{ form.errors.reason }}</span>
            </div>
        </FormDialog>
    </div>
</template>
