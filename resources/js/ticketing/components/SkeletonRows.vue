<script setup lang="ts">
withDefaults(defineProps<{ count?: number; label?: string }>(), { count: 6, label: 'در حال بارگذاری…' });

const widths = ['max-w-[82%]', 'max-w-[64%]', 'max-w-[74%]', 'max-w-[58%]', 'max-w-[70%]', 'max-w-[66%]', 'max-w-[60%]', 'max-w-[76%]'];
</script>

<template>
    <div aria-busy="true" aria-live="polite" class="list-card">
        <div v-for="i in count" :key="i" class="flex items-center gap-5 border-b border-[oklch(0.94_0.004_260)] px-[18px] py-4">
            <div class="skeleton-bar h-3 w-24" />
            <div class="skeleton-bar h-3 flex-1" :class="widths[(i - 1) % widths.length]" />
            <div class="skeleton-bar h-[22px] w-[132px] rounded-full" />
            <div class="skeleton-bar h-3 w-[78px]" />
        </div>
        <p class="m-0 px-[18px] py-3 text-xs text-muted">{{ label }}</p>
    </div>
</template>
