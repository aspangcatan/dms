<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AccessHistory from '@/Components/AccessHistory.vue';
import AttachmentPicker from '@/Components/AttachmentPicker.vue';
import DaysField from '@/Components/DaysField.vue';
import FormDialog from '@/Components/FormDialog.vue';
import MoreMenu from '@/Components/MoreMenu.vue';
import { formatDateTime, formatSize } from '@/format';
import { useServerClock } from '@/serverClock';

/** Documents of one request: the doctor opens them; staff upload, publish and control access, each with its own permission. */
const props = defineProps({
    request: { type: Object, required: true },
    documents: { type: Array, required: true },
    publishing: { type: Object, default: null }, // null = this person does not manage documents
    durations: { type: Object, default: null }, // null = not staff
    can: { type: Object, required: true },
    upload: { type: Object, required: true },
});

const base = computed(() => `/requests/${props.request.reference_number}/documents`);
const fileLimits = computed(() => ({ max_files: 1, max_mb: props.upload.max_mb }));

const serverNow = useServerClock(() => props.durations?.now);
const openedAt = ref(0);

const dialog = ref(null); // { type: a key of dialogs, document }
const form = useForm({});
const picked = ref([]);

function open(type, document = null) {
    const fields = {
        upload: () => ({ title: props.request.title, description: '', document_category_id: props.request.category_id, file: null }),
        edit: () => ({ title: document.title, description: document.description ?? '', document_category_id: document.category_id }),
        replace: () => ({ file: null, reason: '' }),
        publish: () => newAccess(document),
        access: () => newAccess(document),
        extend: () => ({ days: extensionDays(document), reason: '' }),
    }[type]?.() ?? { reason: '' };
    form.defaults(fields);
    form.reset();
    form.clearErrors();
    picked.value = [];
    openedAt.value = serverNow();
    dialog.value = { type, document };
}
const close = () => (dialog.value = null);
const newAccess = (document) => ({ days: startingDays(document), can_download: props.publishing.can_download, can_share: props.publishing.can_share });

/** The category's days, or the closest listed choice below it when only listed choices are allowed. */
function startingDays(document) {
    const { allow_custom, choices, max_days } = props.durations;
    const days = Math.min(document.default_days, max_days);
    return allow_custom || choices.includes(days) ? days : Math.max(choices[0], ...choices.filter((choice) => choice < days));
}

/** The first listed choice that ends later than the access does now. */
function extensionDays({ access }) {
    const left = Math.ceil((Date.parse(access.expires_at) - serverNow()) / 86400000);
    const { allow_custom, choices, max_days } = props.durations;
    return choices.find((choice) => choice >= left) ?? (allow_custom ? max_days : choices.at(-1));
}

const givesAccess = computed(() => dialog.value?.type === 'access' || (dialog.value?.type === 'publish' && dialog.value.document.needs_access));
const categoryNote = computed(() => {
    const { category, default_days: days } = dialog.value.document;
    return `${days ? `${category} is normally ${days} ${days === 1 ? 'day' : 'days'}. ` : ''}Up to ${props.durations.max_days}.`;
});

function submit() {
    const { type, document } = dialog.value;
    const options = { preserveScroll: true, onSuccess: close };
    if (type === 'upload' || type === 'replace') {
        form.file = picked.value[0] ?? null;
    }
    if (type === 'edit') {
        form.put(`${base.value}/${document.id}`, options);
    } else {
        form.post(type === 'upload' ? base.value : `${base.value}/${document.id}/${dialogs[type].path}`, options);
    }
}
const liftBlock = (document) => router.delete(`${base.value}/${document.id}/restriction`, { preserveScroll: true });

const dialogs = {
    upload: { title: 'Upload document', submit: 'Upload' },
    edit: { title: 'Edit details', submit: 'Save' },
    replace: { title: 'Replace file', submit: 'Replace file', path: 'versions', reason: 'Reason for replacing' },
    publish: { title: 'Publish document', submit: 'Publish', path: 'publish' },
    unpublish: {
        title: 'Unpublish document', submit: 'Unpublish', path: 'unpublish', reason: 'Reason (the doctor can read this)',
        note: 'Takes the document down for a while, for example to check the scan. The doctor, and anyone it was shared with, cannot open it until you publish it again.',
    },
    access: { title: 'Give new access', submit: 'Give access', path: 'access' },
    extend: { title: 'Extend access', submit: 'Extend', path: 'access/extend', reason: 'Reason (only staff can read this)' },
    revoke: {
        title: 'Revoke access', submit: 'Revoke access', path: 'access/revoke', reason: 'Reason (only staff can read this)', danger: true,
        note: 'Ends this access now and for good, also for anyone the doctor shared it with. To let the doctor open the document again, you give new access.',
    },
    restrict: {
        title: 'Block document', submit: 'Block', path: 'restriction', reason: 'Reason (only staff can read this)', danger: true,
        note: 'Nobody can open the document until the block is lifted, whatever access they have. Use this for a problem with the document itself.',
    },
};

const canGive = (document) => props.publishing && document.is_published && document.needs_access && !document.is_restricted;
const canPublish = (document) => !document.is_published && !document.is_restricted && (document.published_at ? props.can.replace_document : props.can.upload_document);
const moreItems = (document) =>
    [
        props.publishing && document.is_published && ['Unpublish', 'unpublish'],
        document.can_revoke && ['Revoke access', 'revoke'],
        document.can_restrict && !document.is_restricted && ['Block document', 'restrict'],
    ].filter(Boolean).map(([label, type]) => ({ label, run: () => open(type, document) }));

function badge(document) {
    if (document.is_restricted) {
        return { label: 'Blocked', color: 'bg-red-100 text-red-900' };
    }
    return document.is_published ? { label: 'Published', color: 'bg-emerald-100 text-emerald-900' } : { label: 'Not published', color: 'bg-amber-100 text-amber-900' };
}

function accessText({ access, is_published: published, is_restricted: blocked, can_open: mine }) {
    if (access.status === 'pending') {
        return 'Not published yet. The doctor cannot see it.';
    }
    const until = formatDateTime(access.expires_at);
    if (blocked && access.status === 'active') {
        return `Nobody can open it while it is blocked. Access was given until ${until}.`;
    }
    return {
        active: published ? `${mine ? 'You' : 'The doctor'} can open it until ${until}.` : `Taken down. Access was given until ${until}.`,
        expired: `Access ended ${until}.`,
        revoked: 'Access was revoked.',
    }[access.status];
}
</script>

<template>
    <section v-if="documents.length || can.upload_document" class="card p-space-lg flex flex-col gap-space-md">
        <div class="flex items-center justify-between gap-space-md">
            <h2 class="text-title-md">Documents</h2>
            <button v-if="can.upload_document" type="button" :class="documents.length ? 'btn-secondary' : 'btn-primary'" @click="open('upload')">Upload document</button>
        </div>

        <p v-if="!documents.length" class="text-body-md text-outline">
            Nothing uploaded yet.
        </p>

        <article v-for="document in documents" :key="document.id" class="border-t border-outline-variant pt-space-md flex flex-col gap-space-sm">
            <div class="flex flex-wrap items-start justify-between gap-space-md">
                <div class="min-w-0 flex flex-col gap-0.5">
                    <h3 class="text-body-md font-semibold break-words">{{ document.title }}</h3>
                    <span class="text-body-sm text-outline">{{ document.category }}</span>
                    <p v-if="document.description" class="text-body-md whitespace-pre-line break-words">{{ document.description }}</p>
                    <span class="text-body-sm text-on-surface-variant">{{ accessText(document) }}</span>
                    <span v-if="document.restriction_reason" class="text-body-sm break-words whitespace-pre-line">Reason for the block: {{ document.restriction_reason }}</span>
                </div>
                <span
                    v-if="document.history"
                    class="px-2.5 py-0.5 rounded-full text-body-sm font-semibold"
                    :class="badge(document).color"
                >
                    {{ badge(document).label }}
                </span>
            </div>

            <ul v-if="document.versions.length" class="rounded-lg bg-surface-container-low px-space-md py-2 flex flex-col gap-2 text-body-sm">
                <li v-for="(version, index) in document.versions" :key="version.version" class="flex flex-col">
                    <span>
                        <a :href="`${base}/${document.id}/versions/${version.version}/file`" target="_blank" rel="noopener noreferrer" class="text-primary underline font-semibold break-all">Version {{ version.version }}: {{ version.filename }}</a>
                        <span class="ml-2 text-outline">{{ formatSize(version.size) }}{{ index === 0 && document.versions.length > 1 ? ', current' : '' }}</span>
                    </span>
                    <span class="text-outline">{{ version.uploaded_by }}, {{ formatDateTime(version.uploaded_at) }}</span>
                    <span v-if="version.reason" class="break-words">Reason: {{ version.reason }}</span>
                </li>
            </ul>

            <AccessHistory v-if="document.history?.length" :grants="document.history" />

            <div class="flex flex-wrap gap-space-sm">
                <button v-if="document.can_restrict && document.is_restricted" type="button" class="btn-primary" @click="liftBlock(document)">Lift block</button>
                <Link v-if="document.can_open" :href="`/documents/${document.id}`" class="btn-primary">View document</Link>
                <template v-if="publishing">
                    <button v-if="canPublish(document)" type="button" class="btn-primary" @click="open('publish', document)">Publish</button>
                    <button v-if="canGive(document)" type="button" class="btn-primary" @click="open('access', document)">Give access</button>
                    <button v-if="can.replace_document" type="button" class="btn-secondary" @click="open('replace', document)">Replace file</button>
                    <button v-if="!document.published_at && can.upload_document" type="button" class="btn-secondary" @click="open('edit', document)">Edit details</button>
                </template>
                <button v-if="document.can_extend && durations.allow_extension" type="button" class="btn-secondary" @click="open('extend', document)">Extend access</button>
                <MoreMenu :items="moreItems(document)" />
            </div>
        </article>

        <FormDialog v-if="dialog" :title="dialogs[dialog.type].title" :submit-label="dialogs[dialog.type].submit" :danger="dialogs[dialog.type].danger" :processing="form.processing" @submit="submit" @close="close">
            <p class="text-body-md text-on-surface-variant">{{ request.reference_number }}<template v-if="dialog.document">: {{ dialog.document.title }}</template></p>

            <AttachmentPicker v-if="dialog.type === 'upload' || dialog.type === 'replace'" v-model="picked" field="file" :errors="form.errors" :limits="fileLimits" />

            <template v-if="dialog.type === 'upload' || dialog.type === 'edit'">
                <div class="field">
                    <label for="document_title">Title</label>
                    <input id="document_title" v-model="form.title" type="text" maxlength="255" required class="w-full" />
                    <span v-if="form.errors.title" class="field-error" role="alert">{{ form.errors.title }}</span>
                </div>
                <div class="field">
                    <label for="document_category">Category</label>
                    <select id="document_category" v-model="form.document_category_id" required class="w-full">
                        <option v-for="category in publishing.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                    <span class="text-body-sm text-outline">Sets how many days of access are suggested when you publish.</span>
                    <span v-if="form.errors.document_category_id" class="field-error" role="alert">{{ form.errors.document_category_id }}</span>
                </div>
                <div class="field">
                    <label for="document_description">Description (optional)</label>
                    <textarea id="document_description" v-model="form.description" rows="2" maxlength="1000" class="w-full" />
                    <span v-if="form.errors.description" class="field-error" role="alert">{{ form.errors.description }}</span>
                </div>
            </template>

            <p v-if="dialogs[dialog.type].note" class="text-body-md">{{ dialogs[dialog.type].note }}</p>
            <p v-if="dialog.type === 'publish'" class="text-body-md">{{ request.requester }} will be able to open this document. Check the scan and the patient before you publish.</p>
            <p v-if="dialog.type === 'publish' && !givesAccess" class="text-body-md">Access continues until {{ formatDateTime(dialog.document.access.expires_at) }}, as set before.</p>
            <p v-if="dialog.type === 'extend'" class="text-body-md">Access now ends {{ formatDateTime(dialog.document.access.expires_at) }}.</p>

            <DaysField
                v-if="givesAccess || dialog.type === 'extend'"
                v-model="form.days"
                :label="dialog.type === 'extend' ? 'Days from today' : 'Days access lasts'"
                :durations="durations"
                :note="categoryNote"
                :now="openedAt"
                :later="dialog.type === 'extend' ? dialog.document.access.expires_at : null"
                :error="form.errors.days"
            />
            <template v-if="givesAccess">
                <label class="flex items-center gap-2 text-body-md"><input v-model="form.can_download" type="checkbox" /> The doctor can download it</label>
                <label class="flex items-center gap-2 text-body-md"><input v-model="form.can_share" type="checkbox" /> The doctor can share it with other doctors</label>
                <p class="text-body-sm text-outline">Without download, the system offers no download button. It cannot stop someone from copying what is on their screen.</p>
            </template>

            <div v-if="dialogs[dialog.type].reason" class="field">
                <label for="document_reason">{{ dialogs[dialog.type].reason }}</label>
                <textarea id="document_reason" v-model="form.reason" rows="3" maxlength="1000" required class="w-full" />
                <span v-if="dialog.type === 'replace'" class="text-body-sm text-outline">The old file is kept for Medical Records. {{ dialog.document.is_published ? 'The doctor sees the new one right away.' : '' }}</span>
                <span v-if="form.errors.reason" class="field-error" role="alert">{{ form.errors.reason }}</span>
            </div>
        </FormDialog>
    </section>
</template>
