<script setup>
defineProps({
    class: { type: String, default: 'h-8 w-8' },
});
</script>

<template>
    <svg :class="class" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect width="48" height="48" rx="12" fill="#2563EB" />
        <path
            d="M24 8L37 14V24C37 32 31.5 39.5 24 42C16.5 39.5 11 32 11 24V14L24 8Z"
            stroke="#FFFFFF"
            stroke-width="2.5"
            stroke-linecap="round"
            stroke-linejoin="round"
            fill="#1D4ED8"
        />
        <path d="M24 16V32" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" />
        <path d="M16 24H32" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" />
    </svg>
</template>
