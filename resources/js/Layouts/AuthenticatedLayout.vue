<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppLogo from '@/Components/AppLogo.vue';
import FlashBanner from '@/Components/FlashBanner.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const permissions = computed(() => page.props.auth?.permissions ?? []);
const initials = computed(() =>
    (user.value?.name ?? '')
        .split(' ')
        .map((part) => part[0])
        .slice(0, 2)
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

const allNavGroups = [
    { label: null, items: [{ label: 'Dashboard', icon: 'gauge-high', href: '/' }] },
    {
        label: 'Requests',
        items: [
            { label: 'My Requests', icon: 'folder-open', href: '/requests', permission: 'requests.view_own' },
            { label: 'New Request', icon: 'file-circle-plus', href: '/requests/create', permission: 'requests.create' },
            { label: 'All Requests', icon: 'folder-open', href: '/requests', permission: 'requests.view_all' },
        ],
    },
    {
        label: 'Administration',
        items: [
            { label: 'Document Categories', icon: 'tags', href: '/admin/document-categories', permission: 'document_categories.manage' },
            { label: 'User Management', icon: 'user-shield', href: '/admin/users', permission: 'permissions.manage' },
        ],
    },
];

const navGroups = computed(() =>
    allNavGroups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => !item.permission || permissions.value.includes(item.permission)),
        }))
        .filter((group) => group.items.length > 0),
);

const isActive = (href) => page.url.split('?')[0] === href;
</script>

<template>
    <div class="min-h-screen bg-background font-body-md text-on-surface">
        <header class="fixed top-0 inset-x-0 z-50 bg-surface-container-lowest/95 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
            <div class="h-16 px-space-md lg:px-margin flex items-center justify-between gap-space-md">
                <div class="flex items-center gap-space-md min-w-0">
                    <button
                        type="button"
                        class="lg:hidden p-2 rounded-lg text-on-surface-variant hover:bg-surface-container"
                        aria-label="Menu"
                        :aria-expanded="showSidebar"
                        @click="showSidebar = !showSidebar"
                    >
                        <FontAwesomeIcon icon="bars" />
                    </button>
                    <AppLogo class="h-8 w-8 shrink-0" />
                    <div class="hidden sm:flex flex-col">
                        <span class="font-label-sm text-label-sm uppercase tracking-wider text-primary font-bold">Philippine National Health System</span>
                        <span class="font-title-sm text-title-sm text-on-surface font-semibold tracking-tight">Medical Records DMS</span>
                    </div>
                </div>

                <div ref="userMenuRoot" class="relative">
                    <button type="button" class="flex items-center gap-space-sm" :aria-expanded="showUserMenu" aria-label="Account" @click="showUserMenu = !showUserMenu">
                        <span class="w-8 h-8 rounded-full bg-primary-container text-on-primary flex items-center justify-center text-body-sm font-bold">{{ initials }}</span>
                        <span class="hidden md:flex flex-col text-left">
                            <span class="font-title-sm text-title-sm text-on-surface leading-tight">{{ user?.name }}</span>
                            <span class="text-body-sm text-outline leading-tight">{{ user?.role_label }}</span>
                        </span>
                        <FontAwesomeIcon icon="chevron-down" class="text-outline text-body-sm" />
                    </button>

                    <div v-if="showUserMenu" class="absolute right-0 mt-2 w-48 rounded-lg bg-surface-container-lowest shadow-lg border border-outline-variant/30 py-1">
                        <Link
                            href="/logout"
                            method="post"
                            as="button"
                            class="w-full text-left flex items-center gap-2 px-3 py-2 font-body-sm text-body-sm text-on-surface hover:bg-surface-container-low"
                        >
                            <FontAwesomeIcon icon="right-from-bracket" />
                            Log out
                        </Link>
                    </div>
                </div>
            </div>
        </header>

        <div v-if="showSidebar" class="fixed inset-0 z-30 bg-inverse-surface/60 lg:hidden" @click="showSidebar = false" />

        <aside
            class="fixed left-0 inset-y-0 w-72 bg-surface-container-lowest z-40 pt-20 pb-4 overflow-y-auto shadow-[0_1px_8px_rgba(0,0,0,0.03)] transition-transform lg:translate-x-0 lg:visible"
            :class="showSidebar ? 'translate-x-0' : '-translate-x-full invisible'"
        >
            <nav class="px-space-sm flex flex-col gap-0.5">
                <template v-for="group in navGroups" :key="group.label">
                    <span v-if="group.label" class="pt-3 pb-1 px-3 text-body-sm text-outline uppercase tracking-wider font-semibold">{{ group.label }}</span>
                    <Link
                        v-for="item in group.items"
                        :key="item.href"
                        :href="item.href"
                        :aria-current="isActive(item.href) ? 'page' : undefined"
                        class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition-colors"
                        :class="isActive(item.href) ? 'bg-primary-container text-on-primary font-semibold' : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'"
                    >
                        <FontAwesomeIcon :icon="item.icon" class="text-title-md w-5" />
                        <span class="font-body-md text-body-md">{{ item.label }}</span>
                    </Link>
                </template>
            </nav>
        </aside>

        <div class="lg:pl-72">
            <FlashBanner />
            <main class="pt-16 pb-12 px-space-md lg:px-margin min-h-screen">
                <div class="flex flex-col gap-space-lg py-space-lg">
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
