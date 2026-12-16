<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

/** Less common actions behind one button. A single action is shown as a plain button. */
defineProps({ items: { type: Array, required: true } }); // [{ label, run }]

const isOpen = ref(false);
const root = ref(null);

function choose(item) {
    isOpen.value = false;
    item.run();
}
const closeOutside = (event) => root.value && !root.value.contains(event.target) && (isOpen.value = false);
onMounted(() => document.addEventListener('click', closeOutside));
onBeforeUnmount(() => document.removeEventListener('click', closeOutside));
</script>

<template>
    <button v-if="items.length === 1" type="button" class="btn-secondary" @click="items[0].run()">{{ items[0].label }}</button>
    <div v-else-if="items.length" ref="root" class="relative" @keydown.esc="isOpen = false">
        <button type="button" class="btn-secondary" :aria-expanded="isOpen" @click="isOpen = !isOpen">More <FontAwesomeIcon icon="chevron-down" class="text-body-sm" /></button>
        <div v-if="isOpen" class="absolute left-0 top-full mt-1 z-20 min-w-[12rem] rounded-lg border border-outline-variant bg-surface-container-lowest shadow-lg py-1">
            <button v-for="item in items" :key="item.label" type="button" class="block w-full px-space-md py-2 text-left text-body-md hover:bg-surface-container-low" @click="choose(item)">{{ item.label }}</button>
        </div>
    </div>
</template>
