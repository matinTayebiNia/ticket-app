import { ref } from 'vue';
import api from '../../services/api';
import type { LogActionValue, TicketStatusValue } from '../design/tokens';
import type { ChainStep } from '../types';

export interface TicketLogEntry {
    id: number;
    sequence: number;
    action: LogActionValue;
    actor_name: string | null;
    actor_role: string | null;
    step_name: string | null;
    from_status: TicketStatusValue | null;
    to_status: TicketStatusValue | null;
    reason: string | null;
    occurred_at: string;
}

export interface MediaFileAttachment {
    uuid: string;
    name: string;
    mime_type: string;
    size: number;
    src: string;
    download_url?: string;
}

export interface TicketDetail {
    id: number;
    tracking_code: string;
    title: string;
    description: string;
    status: TicketStatusValue;
    display_status: string;
    current_step_order: number;
    rejected_at_step_name: string | null;
    attachment: MediaFileAttachment | null;
    can_decide: boolean;
    current_step_name: string | null;
    approval_chain: ChainStep[];
    user: { id: number; name: string; email: string };
    logs: TicketLogEntry[];
    created_at: string;
}

export type ViewState = 'loading' | 'ok' | 'error';

export function useTicketDetail(ticketId: number) {
    const ticket = ref<TicketDetail | null>(null);
    const view = ref<ViewState>('loading');
    const errorMessage = ref('');
    const errorStatus = ref<number | null>(null);

    async function load(): Promise<void> {
        view.value = 'loading';
        try {
            const { data } = await api.get<{ data: TicketDetail }>(`/tickets/${ticketId}`);
            ticket.value = data.data;
            view.value = 'ok';
        } catch (e: unknown) {
            const err = e as { status?: number; message?: string };
            errorStatus.value = err?.status ?? null;
            errorMessage.value = err?.message ?? 'خطای غیرمنتظره رخ داد.';
            view.value = 'error';
        }
    }

    const deciding = ref(false);
    const decideErrors = ref<Record<string, string[]>>({});

    async function approve(): Promise<boolean> {
        deciding.value = true;
        decideErrors.value = {};
        try {
            await api.post(`/admin/tickets/${ticketId}/approve`);
            await load();
            return true;
        } catch (e: unknown) {
            const err = e as { errors?: Record<string, string[]>; message?: string };
            decideErrors.value = err?.errors ?? {};
            return false;
        } finally {
            deciding.value = false;
        }
    }

    async function reject(reason: string): Promise<boolean> {
        deciding.value = true;
        decideErrors.value = {};
        try {
            await api.post(`/admin/tickets/${ticketId}/reject`, { reason });
            await load();
            return true;
        } catch (e: unknown) {
            const err = e as { errors?: Record<string, string[]>; message?: string };
            decideErrors.value = err?.errors ?? {};
            return false;
        } finally {
            deciding.value = false;
        }
    }

    return { ticket, view, errorMessage, errorStatus, load, deciding, decideErrors, approve, reject };
}
