<script setup lang="ts">
import { tone } from '../design/tokens';
import type { ChainStep } from '../types';

defineProps<{ chain: ChainStep[] }>();

function glyph(state: ChainStep['state']): string {
    return { done: '✓', current: '●', upcoming: '○', rejected: '✕' }[state];
}
function kind(state: ChainStep['state']): 'green' | 'amber' | 'neutral' | 'red' {
    return { done: 'green', current: 'amber', upcoming: 'neutral', rejected: 'red' }[state] as 'green' | 'amber' | 'neutral' | 'red';
}
</script>

<template>
    <ol style="list-style: none; margin: 0; padding: 0; display: flex; gap: 8px; flex-wrap: wrap; align-items: center">
        <li v-for="(step, i) in chain" :key="step.order" style="display: flex; align-items: center; gap: 8px">
            <span
                :style="{
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '6px',
                    padding: '4px 11px',
                    borderRadius: '999px',
                    fontSize: '12.5px',
                    fontWeight: step.state === 'current' ? 600 : 400,
                    color: tone(kind(step.state)).fg,
                    background: tone(kind(step.state)).bg,
                    border: `1px solid ${tone(kind(step.state)).bd}`,
                }"
            >
                <span aria-hidden="true">{{ glyph(step.state) }}</span>{{ step.name }}
            </span>
            <span v-if="i < chain.length - 1" aria-hidden="true" style="color: oklch(0.72 0.01 260)">‹</span>
        </li>
    </ol>
</template>
