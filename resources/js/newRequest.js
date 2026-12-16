import { ref } from 'vue';

/** Whether the New request pop-up is open. Any page can open it; AuthenticatedLayout shows it. */
export const newRequestOpen = ref(false);
