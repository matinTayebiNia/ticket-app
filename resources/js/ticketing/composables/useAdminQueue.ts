import { computed, ref } from 'vue';
import api from '../../services/api';
import type { TicketListItem } from './useTicketList';

export type ViewState = 'loading' | 'ok' | 'empty' | 'error';

export interface BulkResult {
    approved_ticket_ids: number[];
    skipped_ticket_ids: number[];
}

export function useAdminQueue() {
    const queue = ref<TicketListItem[]>([]);
    const view = ref<ViewState>('loading');
    const errorMessage = ref('');
    const selected = ref<Set<number>>(new Set());
    const bulkResult = ref<BulkResult | null>(null);
    const bulkBusy = ref(false);

    async function load(): Promise<void> {
        view.value = 'loading';
        try {
            const { data } = await api.get<{ data: TicketListItem[] }>('/admin/tickets');
            queue.value = data.data;
            view.value = data.data.length === 0 ? 'empty' : 'ok';
        } catch (e: unknown) {
            errorMessage.value = (e as { message?: string })?.message ?? 'خطای غیرمنتظره رخ داد.';
            view.value = 'error';
        }
    }

    function toggle(id: number): void {
        const next = new Set(selected.value);
        next.has(id) ? next.delete(id) : next.add(id);
        selected.value = next;
    }

    function toggleAll(): void {
        selected.value = selected.value.size === queue.value.length ? new Set() : new Set(queue.value.map((t) => t.id));
    }

    function clearSelection(): void {
        selected.value = new Set();
    }

    async function bulkApprove(): Promise<void> {
        bulkBusy.value = true;
        try {
            const { data } = await api.post<BulkResult>('/admin/tickets/bulk-approve', {
                ticket_ids: Array.from(selected.value),
            });
            bulkResult.value = data;
            selected.value = new Set();
            await load();
        } catch (e: unknown) {
            errorMessage.value = (e as { message?: string })?.message ?? 'خطای غیرمنتظره رخ داد.';
        } finally {
            bulkBusy.value = false;
        }
    }

    function clearBulkResult(): void {
        bulkResult.value = null;
    }

    const allChecked = computed(() => queue.value.length > 0 && selected.value.size === queue.value.length);

    return { queue, view, errorMessage, selected, allChecked, toggle, toggleAll, clearSelection, bulkResult, bulkBusy, bulkApprove, clearBulkResult, load };
}
