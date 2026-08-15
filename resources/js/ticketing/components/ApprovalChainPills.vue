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
    <ol class="m-0 flex list-none flex-wrap items-center gap-2 p-0">
        <li v-for="(step, i) in chain" :key="step.order" class="flex items-center gap-2">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-[11px] py-1 text-[12.5px]"
                :class="[tone(kind(step.state)), step.state === 'current' ? 'font-semibold' : 'font-normal']"
            >
                <span aria-hidden="true">{{ glyph(step.state) }}</span>{{ step.name }}
            </span>
            <span v-if="i < chain.length - 1" aria-hidden="true" class="text-[oklch(0.72_0.01_260)]">‹</span>
        </li>
    </ol>
</template>
