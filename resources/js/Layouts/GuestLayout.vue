<script setup>
import AppLogo from '@/Components/AppLogo.vue';

defineProps({
    wide: { type: Boolean, default: false },
});
</script>

<template>
    <div class="min-h-screen bg-surface-container-low flex flex-col items-center justify-center px-space-md py-space-xl">
        <div class="flex items-center gap-space-sm mb-space-lg">
            <AppLogo class="h-10 w-10" />
            <div class="flex flex-col">
                <span class="text-label-sm uppercase tracking-wider text-primary font-bold">
                    Philippine National Health System
                </span>
                <span class="text-title-md text-on-surface font-semibold tracking-tight">
                    Medical Records DMS
                </span>
            </div>
        </div>

        <div class="w-full card p-space-lg" :class="wide ? 'max-w-2xl' : 'max-w-md'">
            <slot />
        </div>

        <p class="mt-space-lg text-body-sm text-outline text-center max-w-md">
            Medical Records Request and Document Access System. Access is restricted to authorized hospital personnel.
        </p>
    </div>
</template>
