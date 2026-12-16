import { ref, watch } from 'vue';

/** The server's time in milliseconds, so that end dates are right on a computer with the wrong clock. */
export function useServerClock(sentNow) {
    const gap = ref(0);
    watch(sentNow, (now) => now && (gap.value = Date.parse(now) - Date.now()), { immediate: true });

    return () => Date.now() + gap.value;
}
