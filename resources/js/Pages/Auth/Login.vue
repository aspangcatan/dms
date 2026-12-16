<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const form = useForm({ username: '', password: '' });

function submit() {
    form.post('/login', { onFinish: () => form.reset('password') });
}
</script>

<template>
    <Head title="Sign in" />

    <GuestLayout>
        <h1 class="text-headline-sm text-on-surface mb-1">Sign in</h1>
        <p class="text-body-sm text-outline mb-space-lg">Use your hospital username and password.</p>

        <p v-if="page.props.flash?.error" class="text-body-sm text-error mb-space-md" role="alert">
            {{ page.props.flash.error }}
        </p>

        <form class="flex flex-col gap-space-md" @submit.prevent="submit">
            <div class="field">
                <label for="username">Username</label>
                <input id="username" v-model="form.username" type="text" autofocus autocomplete="username" />
                <span v-if="form.errors.username" class="field-error" role="alert">{{ form.errors.username }}</span>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" v-model="form.password" type="password" autocomplete="current-password" />
                <span v-if="form.errors.password" class="field-error" role="alert">{{ form.errors.password }}</span>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="btn-primary mt-1 w-full"
            >
                Sign in
            </button>
        </form>
    </GuestLayout>
</template>
