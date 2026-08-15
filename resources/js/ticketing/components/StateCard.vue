<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        kind: 'error' | 'empty';
        title: string;
        body?: string;
        padding?: string;
    }>(),
    { padding: '44px 32px' },
);

const iconStyle = computed(() =>
    props.kind === 'error'
        ? { bg: 'oklch(0.965 0.022 25)', bd: 'oklch(0.88 0.05 25)', fg: 'oklch(0.5 0.16 25)', glyph: '✕' }
        : { bg: 'oklch(0.96 0.01 260)', bd: 'oklch(0.9 0.006 260)', fg: 'oklch(0.5 0.015 260)', glyph: '' },
);
</script>

<template>
    <div
        :role="kind === 'error' ? 'alert' : undefined"
        :style="{
            background: '#fff',
            border: `1px solid ${kind === 'error' ? 'oklch(0.88 0.05 25)' : 'oklch(0.9 0.006 260)'}`,
            borderRadius: '12px',
            padding,
            textAlign: 'center',
        }"
    >
        <div
            aria-hidden="true"
            :style="{
                width: '34px',
                height: '34px',
                borderRadius: '9px',
                background: iconStyle.bg,
                border: `1px solid ${iconStyle.bd}`,
                color: iconStyle.fg,
                display: 'grid',
                placeItems: 'center',
                margin: '0 auto 14px',
                fontWeight: 700,
            }"
        >
            {{ iconStyle.glyph }}
        </div>
        <h2 style="margin: 0; font-size: 15px; font-weight: 600">{{ title }}</h2>
        <p v-if="body" style="margin: 6px auto 16px; max-width: 430px; font-size: 13px; color: oklch(0.54 0.015 260)">{{ body }}</p>
        <div style="display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; margin-top: 12px">
            <slot />
        </div>
    </div>
</template>
