<script setup lang="ts">
import { computed } from 'vue';
import { tone } from '../design/tokens';

const props = withDefaults(
    defineProps<{
        kind: 'error' | 'empty';
        title: string;
        body?: string;
        padding?: string;
    }>(),
    { padding: '44px 32px' },
);

const glyph = computed(() => (props.kind === 'error' ? '✕' : ''));
const toneClasses = computed(() => tone(props.kind === 'error' ? 'red' : 'neutral'));
</script>

<template>
    <div
        :role="kind === 'error' ? 'alert' : undefined"
        class="rounded-xl border bg-white text-center"
        :class="kind === 'error' ? 'border-tone-red-bd' : 'border-card-border'"
        :style="{ padding }"
    >
        <div aria-hidden="true" class="mx-auto mb-3.5 grid h-[34px] w-[34px] place-items-center rounded-[9px] border font-bold" :class="toneClasses">
            {{ glyph }}
        </div>
        <h2 class="m-0 text-[15px] font-semibold">{{ title }}</h2>
        <p v-if="body" class="mx-auto mb-4 mt-1.5 max-w-[430px] text-[13px] text-muted">{{ body }}</p>
        <div class="mt-3 flex flex-wrap justify-center gap-2">
            <slot />
        </div>
    </div>
</template>
