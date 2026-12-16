<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { formatDateTime } from '@/format';

const inbox = computed(() => usePage().props.notifications ?? { unread: 0, items: [] });
const open = ref(false);
const root = ref(null);
const fresh = ref([]); // stay highlighted while the list is open, even though they are now read

function toggle() {
    open.value = !open.value;
    if (open.value) {
        fresh.value = inbox.value.items.filter((item) => item.is_unread).map((item) => item.id);
        if (inbox.value.unread) {
            router.post('/notifications/read', {}, { preserveScroll: true, preserveState: true, only: ['notifications'], showProgress: false });
        }
    }
}

const closeOutside = (event) => root.value && !root.value.contains(event.target) && (open.value = false);
const closeOnEscape = (event) => event.key === 'Escape' && (open.value = false);
onMounted(() => {
    document.addEventListener('click', closeOutside);
    document.addEventListener('keydown', closeOnEscape);
});
onBeforeUnmount(() => {
    document.removeEventListener('click', closeOutside);
    document.removeEventListener('keydown', closeOnEscape);
});
</script>

<template>
    <div ref="root" class="relative">
        <button type="button" class="relative icon-button" :aria-expanded="open" :aria-label="inbox.unread ? `Notifications, ${inbox.unread} new` : 'Notifications'" @click="toggle">
            <FontAwesomeIcon :icon="['far', 'bell']" class="text-title-lg" />
            <span v-if="inbox.unread" class="absolute top-0 right-0 min-w-5 h-5 px-1 rounded-full bg-error text-on-error text-[0.7rem] font-bold flex items-center justify-center">{{ inbox.unread > 99 ? '99+' : inbox.unread }}</span>
        </button>

        <div v-if="open" class="fixed inset-x-2 top-14 sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:mt-2 sm:w-96 max-h-[70vh] overflow-y-auto rounded-xl bg-surface-container-lowest shadow-lg border border-outline-variant">
            <h2 class="px-space-md py-3 text-title-md border-b border-outline-variant">Notifications</h2>
            <p v-if="!inbox.items.length" class="px-space-md py-space-lg text-body-md text-outline">Nothing yet.</p>
            <Link
                v-for="item in inbox.items"
                :key="item.id"
                :href="item.url"
                class="block px-space-md py-3 border-b border-outline-variant hover:bg-surface-container-low"
                :class="{ 'bg-primary-fixed/50': fresh.includes(item.id) }"
                @click="open = false"
            >
                <span class="block text-body-md font-semibold">{{ item.title }}</span>
                <span class="block text-body-md text-on-surface-variant">{{ item.message }}</span>
                <span class="block text-body-sm text-outline">{{ item.reference_number ? `${item.reference_number}, ` : '' }}{{ formatDateTime(item.created_at) }}</span>
            </Link>
            <Link v-if="inbox.items.length" href="/notifications" class="block px-space-md py-3 text-center text-primary font-semibold" @click="open = false">See all</Link>
        </div>
    </div>
</template>
