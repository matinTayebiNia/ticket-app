<script setup lang="ts">
import { logActionView } from '../design/tokens';
import type { TicketLogEntry } from '../composables/useTicketDetail';

const props = defineProps<{ events: TicketLogEntry[] }>();

function view(e: TicketLogEntry) {
    return logActionView(e.action);
}
function actorLine(e: TicketLogEntry): string {
    if (!e.actor_name) return 'سامانه · ارسال خودکار';
    return e.step_name ? `${e.actor_name} · ${e.step_name}` : e.actor_name;
}
function formatTs(iso: string): string {
    return new Date(iso).toLocaleString('fa-IR');
}
</script>

<template>
    <ol style="list-style: none; margin: 0; padding: 0">
        <li v-for="(e, i) in props.events" :key="e.id" style="position: relative; padding: 0 42px 20px 0">
            <span aria-hidden="true" :style="{ position: 'absolute', top: '30px', bottom: 0, right: '13px', width: '2px', background: 'oklch(0.92 0.005 260)', display: i === props.events.length - 1 ? 'none' : 'block' }" />
            <span
                aria-hidden="true"
                :style="{
                    position: 'absolute',
                    top: '2px',
                    right: 0,
                    width: '28px',
                    height: '28px',
                    borderRadius: '50%',
                    display: 'grid',
                    placeItems: 'center',
                    fontSize: '13px',
                    fontWeight: 700,
                    color: view(e).fg,
                    background: view(e).bg,
                    border: `1px solid ${view(e).bd}`,
                }"
            >
                {{ view(e).glyph }}
            </span>
            <div style="display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap">
                <span style="font-size: 13.5px; font-weight: 600">{{ e.step_name ?? view(e).label }}</span>
                <span :style="{ padding: '2px 9px', borderRadius: '999px', fontSize: '11.5px', fontWeight: 500, color: view(e).fg, background: view(e).bg, border: `1px solid ${view(e).bd}` }">{{ view(e).label }}</span>
                <span style="margin-inline-start: auto; font-size: 12px; color: oklch(0.56 0.015 260); white-space: nowrap">{{ formatTs(e.occurred_at) }}</span>
            </div>
            <p style="margin: 3px 0 0; font-size: 12.5px; color: oklch(0.5 0.015 260)">{{ actorLine(e) }}</p>
            <p v-if="e.reason" style="margin: 8px 0 0; padding: 9px 12px; border-radius: 8px; font-size: 12.5px; line-height: 1.8; color: oklch(0.36 0.014 260); background: oklch(0.975 0.003 260); border-inline-start: 3px solid #ccc">{{ e.reason }}</p>
        </li>
    </ol>
</template>
