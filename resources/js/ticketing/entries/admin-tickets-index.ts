import { createApp } from 'vue';
import AdminQueue from '../pages/AdminQueue.vue';

const el = document.getElementById('app') as HTMLElement;

createApp(AdminQueue, {
    stepName: el.dataset.stepName ?? '',
}).mount(el);
