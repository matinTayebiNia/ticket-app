<script setup lang="ts">
import { computed } from 'vue';
import { statusView, type TicketStatusValue } from '../design/tokens';

const props = defineProps<{
    status: TicketStatusValue;
    stepName?: string | null;
}>();

const view = computed(() => statusView(props.status, props.stepName));
</script>

<template>
    <span
        :style="{
            display: 'inline-flex',
            alignItems: 'center',
            gap: '6px',
            padding: '4px 10px',
            borderRadius: '999px',
            fontSize: '12px',
            fontWeight: 500,
            whiteSpace: 'nowrap',
            color: view.fg,
            background: view.bg,
            border: `1px solid ${view.bd}`,
        }"
    >
        <span aria-hidden="true">{{ view.glyph }}</span>{{ view.label }}
    </span>
</template>
