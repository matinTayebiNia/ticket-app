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
    <span class="badge whitespace-nowrap" :class="view.classes">
        <span aria-hidden="true">{{ view.glyph }}</span>{{ view.label }}
    </span>
</template>
