import { createApp } from 'vue';
import TicketDetail from '../pages/TicketDetail.vue';

const el = document.getElementById('app') as HTMLElement;

createApp(TicketDetail, {
    ticketId: Number(el.dataset.ticketId),
    backHref: el.dataset.backHref ?? '/tickets',
    backLabel: el.dataset.backLabel ?? 'تیکت‌های من',
}).mount(el);
