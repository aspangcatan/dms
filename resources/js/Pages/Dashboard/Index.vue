<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const user = computed(() => usePage().props.auth.user);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <div class="flex flex-col gap-1">
            <h1 class="font-headline-sm text-headline-sm text-on-surface">Welcome, {{ user.name }}</h1>
            <p class="font-body-md text-body-md text-outline">You are signed in as {{ user.role_label }}.</p>
        </div>
    </AuthenticatedLayout>
</template>
