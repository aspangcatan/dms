<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppLogo from '@/Components/AppLogo.vue';
import FlashBanner from '@/Components/FlashBanner.vue';
import NewRequestDialog from '@/Components/NewRequestDialog.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import { newRequestOpen } from '@/newRequest';

/** The page title is the last crumb: [{ label, href }, { label }]. Page buttons go in the "actions" slot. */
defineProps({ crumbs: { type: Array, required: true } });

const page = usePage();
const user = computed(() => page.props.auth?.user);
const permissions = computed(() => page.props.auth?.permissions ?? []);
const categories = computed(() => page.props.requestCategories); // null = cannot make requests
const initials = computed(() =>
    (user.value?.name ?? '')
        .split(' ')
        .filter((part) => !/^(dr|engr|atty|mr|mrs|ms|prof)\.?$/i.test(part))
        .filter((part, index, parts) => index === 0 || index === parts.length - 1) // first and last name
        .map((part) => part[0])
        .join('')
        .toUpperCase(),
);

const showSidebar = ref(false); // small screens only; always visible from lg up
const showUserMenu = ref(false);
const userMenuRoot = ref(null);

function handleOutsideClick(event) {
    if (userMenuRoot.value && !userMenuRoot.value.contains(event.target)) {
        showUserMenu.value = false;
    }
}

onMounted(() => document.addEventListener('click', handleOutsideClick));
onBeforeUnmount(() => document.removeEventListener('click', handleOutsideClick));

const navGroups = computed(() =>
    [
        [
            { label: 'Dashboard', icon: 'house', href: '/' },
            { label: 'My Requests', icon: 'folder-open', href: '/requests', permission: 'requests.view_own' },
            { label: 'Documents', icon: 'file-lines', href: '/documents', permission: 'documents.access' },
            { label: 'Shared with Me', icon: 'share-from-square', href: '/shared-with-me', permission: 'documents.access' },
            { label: 'Requests', icon: 'folder-open', href: '/requests', permission: 'requests.view_all' },
            { label: 'Document Access', icon: 'calendar', href: '/access', permission: 'requests.view_all' },
        ],
        [
            { label: 'Document Categories', icon: 'bookmark', href: '/admin/document-categories', permission: 'document_categories.manage' },
            { label: 'Access Settings', icon: 'clock', href: '/admin/access-settings', permission: 'settings.manage' },
            { label: 'Users', icon: 'user', href: '/admin/users', permission: 'permissions.manage' },
            { label: 'Reports', icon: 'chart-bar', href: '/admin/reports', permission: 'reports.view' },
            { label: 'Audit Log', icon: 'clipboard', href: '/admin/audit-logs', permission: 'audit.view' },
        ],
    ]
        .map((items) => items.filter((item) => !item.permission || permissions.value.includes(item.permission)))
        .filter((items) => items.length),
);

const path = computed(() => page.url.split('?')[0]);
const isActive = (href) => path.value === href || (href !== '/' && path.value.startsWith(`${href}/`));
</script>

<template>
    <div class="min-h-screen bg-background text-body-md text-on-surface">
        <div v-if="showSidebar" class="fixed inset-0 z-40 bg-inverse-surface/40 lg:hidden" @click="showSidebar = false" />

        <aside
            class="fixed left-0 inset-y-0 w-60 z-50 p-3 flex flex-col gap-3 overflow-y-auto bg-surface-container-low border-r border-outline-variant max-lg:shadow-xl transition-transform lg:translate-x-0 lg:visible"
            :class="showSidebar ? 'translate-x-0' : '-translate-x-full invisible'"
        >
            <div ref="userMenuRoot" class="relative">
                <button
                    type="button"
                    class="w-full flex items-center gap-2.5 p-2 rounded-lg bg-surface-container-lowest border border-outline-variant text-left hover:border-outline"
                    :aria-expanded="showUserMenu"
                    aria-label="Account"
                    @click="showUserMenu = !showUserMenu"
                >
                    <span class="w-8 h-8 shrink-0 rounded-full bg-primary text-on-primary flex items-center justify-center text-body-sm font-bold">{{ initials }}</span>
                    <span class="flex-1 min-w-0">
                        <span class="block font-semibold leading-tight truncate">{{ user?.name }}</span>
                        <span class="block text-body-sm text-outline leading-tight truncate">{{ user?.role_label }}</span>
                    </span>
                    <FontAwesomeIcon icon="chevron-down" class="text-outline text-body-sm" />
                </button>
                <div v-if="showUserMenu" class="absolute z-10 inset-x-0 mt-1 rounded-lg bg-surface-container-lowest shadow-lg border border-outline-variant p-1">
                    <Link href="/logout" method="post" as="button" class="w-full text-left flex items-center gap-2 px-3 py-2 rounded-md hover:bg-surface-container-low">
                        <FontAwesomeIcon icon="right-from-bracket" /> Log out
                    </Link>
                </div>
            </div>

            <nav class="flex flex-col" aria-label="Main">
                <div v-for="(items, index) in navGroups" :key="index" class="flex flex-col gap-0.5" :class="{ 'mt-3 pt-3 border-t border-outline-variant': index }">
                    <Link
                        v-for="item in items"
                        :key="item.href"
                        :href="item.href"
                        :aria-current="isActive(item.href) ? 'page' : undefined"
                        class="flex items-center gap-3 px-3 py-2 rounded-lg font-medium transition-colors"
                        :class="isActive(item.href) ? 'bg-primary-fixed text-primary' : 'text-on-surface hover:bg-surface-container'"
                    >
                        <FontAwesomeIcon :icon="['far', item.icon]" fixed-width />
                        {{ item.label }}
                    </Link>
                </div>
            </nav>

            <Link href="/" class="mt-auto flex items-center gap-2.5 px-2 py-1 text-body-sm font-semibold text-on-surface-variant">
                <AppLogo class="h-7 w-7" /> Medical Records
            </Link>
        </aside>

        <div class="lg:pl-60 min-h-screen flex flex-col">
            <header class="sticky top-0 z-30 h-14 shrink-0 bg-background border-b border-outline-variant px-space-md lg:px-space-lg flex items-center gap-space-sm">
                <button type="button" class="lg:hidden icon-button -ml-2" aria-label="Menu" :aria-expanded="showSidebar" @click="showSidebar = !showSidebar">
                    <FontAwesomeIcon icon="bars" />
                </button>
                <div class="flex-1 min-w-0 flex items-baseline gap-1.5 text-title-md">
                    <template v-for="(crumb, index) in crumbs" :key="index">
                        <span v-if="index" class="text-outline" aria-hidden="true">/</span>
                        <Link v-if="crumb.href" :href="crumb.href" class="shrink-0 text-on-surface-variant hover:text-primary">{{ crumb.label }}</Link>
                        <h1 v-else class="truncate">{{ crumb.label }}</h1>
                    </template>
                </div>
                <NotificationBell />
                <slot name="actions" />
                <button v-if="categories" type="button" class="btn-primary" @click="newRequestOpen = true">
                    <FontAwesomeIcon icon="plus" /> <span class="max-sm:sr-only">New request</span>
                </button>
            </header>

            <FlashBanner />
            <main class="flex-1 px-space-md lg:px-space-lg py-space-lg flex flex-col gap-space-lg">
                <slot />
            </main>
        </div>

        <NewRequestDialog v-if="newRequestOpen && categories" :categories="categories" />
    </div>
</template>
