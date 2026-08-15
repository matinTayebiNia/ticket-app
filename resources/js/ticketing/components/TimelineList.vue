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
    <ol class="m-0 list-none p-0">
        <li v-for="(e, i) in props.events" :key="e.id" class="relative ps-[42px] pb-5">
            <span
                aria-hidden="true"
                class="absolute start-[13px] top-[30px] bottom-0 w-0.5 bg-[oklch(0.92_0.005_260)]"
                :class="{ hidden: i === props.events.length - 1 }"
            />
            <span
                aria-hidden="true"
                class="absolute start-0 top-0.5 grid h-7 w-7 place-items-center rounded-full border text-[13px] font-bold"
                :class="view(e).classes"
            >
                {{ view(e).glyph }}
            </span>
            <div class="flex flex-wrap items-baseline gap-2">
                <span class="text-[13.5px] font-semibold">{{ e.step_name ?? view(e).label }}</span>
                <span class="rounded-full border px-[9px] py-0.5 text-[11.5px] font-medium" :class="view(e).classes">{{ view(e).label }}</span>
                <span class="ms-auto whitespace-nowrap text-xs text-[oklch(0.56_0.015_260)]">{{ formatTs(e.occurred_at) }}</span>
            </div>
            <p class="mt-[3px] text-[12.5px] text-[oklch(0.5_0.015_260)]">{{ actorLine(e) }}</p>
            <p v-if="e.reason" class="mt-2 rounded-lg bg-[oklch(0.975_0.003_260)] px-3 py-[9px] text-[12.5px] leading-[1.8] text-[oklch(0.36_0.014_260)] [border-inline-start:3px_solid_#ccc]">{{ e.reason }}</p>
        </li>
    </ol>
</template>
