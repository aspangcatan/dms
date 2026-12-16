<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import DaysField from '@/Components/DaysField.vue';
import DoctorPicker from '@/Components/DoctorPicker.vue';
import FormDialog from '@/Components/FormDialog.vue';
import { formatDateTime } from '@/format';
import { useServerClock } from '@/serverClock';

/** For the doctor who was given the document: who else can open it, sharing it, and stopping that. */
const props = defineProps({
    document: { type: Object, required: true },
    durations: { type: Object, default: null }, // null = may not share, only stop
    shares: { type: Array, required: true },
});

const serverNow = useServerClock(() => props.durations?.now);
const isSharing = ref(false);
const openedAt = ref(0);
const doctor = ref(null);
const form = useForm({ recipient_id: null, days: 1, can_download: false });

function openShare() {
    const { choices } = props.durations;
    Object.assign(form, { recipient_id: null, days: choices.filter((choice) => choice <= 7).at(-1) ?? choices[0], can_download: false });
    form.clearErrors();
    doctor.value = null;
    openedAt.value = serverNow();
    isSharing.value = true;
}
function share() {
    form.recipient_id = doctor.value?.id ?? null;
    form.post(`/documents/${props.document.id}/shares`, { preserveScroll: true, onSuccess: () => (isSharing.value = false) });
}

const stopping = ref(null);
const stopForm = useForm({});
const stop = () => stopForm.post(`/shares/${stopping.value.id}/revoke`, { preserveScroll: true, onSuccess: () => (stopping.value = null) });
</script>

<template>
    <section class="card">
        <div class="card-title flex items-center justify-between gap-space-md">
            <h2>Shared with</h2>
            <button v-if="durations" type="button" class="btn-primary" @click="openShare">Share</button>
        </div>
        <p v-if="!shares.length" class="px-space-lg py-space-md text-outline">Only you can open this document.</p>
        <ul class="px-space-lg">
            <li v-for="item in shares" :key="item.id" class="py-3 border-b border-outline-variant last:border-0 flex flex-wrap items-center justify-between gap-space-md">
                <span class="min-w-0">
                    <span class="block font-semibold break-words">{{ item.recipient }}</span>
                    <span class="block text-body-sm text-outline">Can open{{ item.can_download ? ' and download' : '' }} it until {{ formatDateTime(item.expires_at) }}</span>
                </span>
                <button type="button" class="btn-secondary" @click="stopping = item">Stop sharing</button>
            </li>
        </ul>

        <FormDialog v-if="isSharing" title="Share document" submit-label="Share" :processing="form.processing" @submit="share" @close="isSharing = false">
            <p class="text-on-surface-variant">{{ document.title }}</p>
            <DoctorPicker v-model="doctor" @update:model-value="form.clearErrors('recipient_id')" :url="`/documents/${document.id}/share-recipients`" :error="form.errors.recipient_id" />
            <DaysField
                v-model="form.days"
                label="Days they can open it"
                :durations="durations"
                :now="openedAt"
                :cap="document.expires_at"
                note="It also stops when your own access ends."
                :error="form.errors.days"
            />
            <label v-if="document.can_download" class="flex items-center gap-2"><input v-model="form.can_download" type="checkbox" /> They can download it</label>
            <p class="text-body-sm text-outline">They cannot share it with anyone else. Medical Records can see who you share with.</p>
        </FormDialog>

        <FormDialog v-if="stopping" title="Stop sharing" submit-label="Stop sharing" danger :processing="stopForm.processing" @submit="stop" @close="stopping = null">
            <p>{{ stopping.recipient }} will no longer be able to open "{{ document.title }}". Your own access stays the same.</p>
        </FormDialog>
    </section>
</template>
