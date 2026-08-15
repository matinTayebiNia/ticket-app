import { ref } from 'vue';
import api from '../../services/api';
import type { TicketStatusValue } from '../design/tokens';

export interface TicketListItem {
    id: number;
    tracking_code: string;
    title: string;
    description: string;
    status: TicketStatusValue;
    display_status: string;
    current_step_order: number;
    created_at: string;
}

interface PaginatedResponse<T> {
    data: T[];
    links: { first: string | null; last: string | null; prev: string | null; next: string | null };
    meta: { current_page: number; last_page: number; per_page: number; total: number };
}

export type ViewState = 'loading' | 'ok' | 'empty' | 'error';

/**
 * Always exposes loading/ok/empty/error explicitly (CLAUDE.md §17) — no
 * state where the UI can only infer "still working" from a stale screen.
 */
export function useTicketList(endpoint = '/tickets') {
    const tickets = ref<TicketListItem[]>([]);
    const meta = ref<PaginatedResponse<TicketListItem>['meta'] | null>(null);
    const view = ref<ViewState>('loading');
    const errorMessage = ref('');
    const filter = ref<TicketStatusValue | 'all'>('all');
    const page = ref(1);

    async function load(): Promise<void> {
        view.value = 'loading';
        try {
            const params: Record<string, string | number> = { page: page.value };
            if (filter.value !== 'all') params.status = filter.value;

            const { data } = await api.get<PaginatedResponse<TicketListItem>>(endpoint, { params });
            tickets.value = data.data;
            meta.value = data.meta;
            view.value = data.data.length === 0 ? 'empty' : 'ok';
        } catch (e: unknown) {
            errorMessage.value = (e as { message?: string })?.message ?? 'خطای غیرمنتظره رخ داد.';
            view.value = 'error';
        }
    }

    function setFilter(next: TicketStatusValue | 'all'): void {
        filter.value = next;
        page.value = 1;
        void load();
    }

    function goToPage(p: number): void {
        if (!meta.value || p < 1 || p > meta.value.last_page) return;
        page.value = p;
        void load();
    }

    return { tickets, meta, view, errorMessage, filter, page, load, setFilter, goToPage };
}
