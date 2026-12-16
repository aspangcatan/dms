<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AttachmentLinks from '@/Components/AttachmentLinks.vue';
import AttachmentPicker from '@/Components/AttachmentPicker.vue';
import { formatDateTime } from '@/format';

const props = defineProps({
    request: { type: Object, required: true },
    messages: { type: Array, required: true },
    canWrite: { type: Boolean, required: true },
    upload: { type: Object, required: true },
});

const list = ref(null);
const showNewest = () => nextTick(() => list.value && (list.value.scrollTop = list.value.scrollHeight));
onMounted(showNewest);
watch(() => props.messages.length, showNewest);

const form = useForm({ message: '', attachments: [] });
const empty = computed(() => !form.message.trim() && !form.attachments.length);
const send = () =>
    form.post(`/requests/${props.request.reference_number}/messages`, {
        preserveScroll: true,
        onSuccess: () => Object.assign(form, { message: '', attachments: [] }),
    });

const refreshing = ref(false);
const refresh = () => router.reload({ onStart: () => (refreshing.value = true), onFinish: () => (refreshing.value = false) });
</script>

<template>
    <section class="card flex flex-col overflow-hidden lg:sticky lg:top-20 lg:h-[calc(100vh-6.5rem)]" aria-label="Messages">
        <div class="card-title flex items-center justify-between">
            <h2>Messages</h2>
            <button type="button" :disabled="refreshing" class="text-body-md text-primary font-semibold disabled:opacity-60" @click="refresh">{{ refreshing ? 'Checking…' : 'Refresh' }}</button>
        </div>

        <ol ref="list" class="flex-1 min-h-40 max-lg:max-h-[28rem] overflow-y-auto bg-surface-container-low p-space-md flex flex-col gap-space-md">
            <li v-if="!messages.length" class="m-auto text-center text-body-md text-outline">No messages yet.</li>
            <li v-for="entry in messages" :key="entry.id" class="max-w-[85%] flex flex-col gap-1" :class="entry.is_mine ? 'self-end items-end' : 'self-start'">
                <span v-if="!entry.is_mine" class="text-body-sm text-on-surface-variant font-semibold">{{ entry.sender }}</span>
                <div class="rounded-xl px-3.5 py-2.5 flex flex-col gap-1 shadow-sm" :class="entry.is_mine ? 'bg-primary text-on-primary [&_a]:text-on-primary [&_span]:text-on-primary' : 'bg-surface-container-lowest'">
                    <p v-if="entry.message" class="text-body-md whitespace-pre-line break-words">{{ entry.message }}</p>
                    <AttachmentLinks :reference="request.reference_number" :files="entry.attachments" />
                </div>
                <span class="text-body-sm text-outline">{{ formatDateTime(entry.created_at) }}</span>
            </li>
        </ol>

        <form v-if="canWrite" class="p-space-md border-t border-outline-variant flex flex-col gap-space-sm" @submit.prevent="send">
            <textarea id="message" v-model="form.message" rows="2" maxlength="5000" aria-label="Message" placeholder="Type a message…" class="w-full" />
            <span v-if="form.errors.message" class="field-error" role="alert">{{ form.errors.message }}</span>
            <div class="flex items-start justify-between gap-space-md">
                <AttachmentPicker v-model="form.attachments" compact :errors="form.errors" :limits="upload" />
                <button type="submit" :disabled="form.processing || empty" class="btn-primary"><FontAwesomeIcon icon="paper-plane" /> {{ form.processing ? 'Sending…' : 'Send' }}</button>
            </div>
        </form>
        <p v-else class="p-space-md border-t border-outline-variant text-body-md text-outline">Messages are closed because the request is {{ request.status.label }}.</p>
    </section>
</template>
