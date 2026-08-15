<script setup lang="ts">
withDefaults(defineProps<{ count?: number; label?: string }>(), { count: 6, label: 'در حال بارگذاری…' });

const widths = ['82%', '64%', '74%', '58%', '70%', '66%', '60%', '76%'];
</script>

<template>
    <div aria-busy="true" aria-live="polite" style="background: #fff; border: 1px solid oklch(0.9 0.006 260); border-radius: 12px; overflow: hidden">
        <div v-for="i in count" :key="i" style="display: flex; gap: 20px; align-items: center; padding: 16px 18px; border-bottom: 1px solid oklch(0.94 0.004 260)">
            <div style="width: 96px; height: 12px; border-radius: 6px; background: oklch(0.93 0.005 260); animation: sk 1.5s ease-in-out infinite" />
            <div :style="{ flex: 1, height: '12px', borderRadius: '6px', background: 'oklch(0.93 0.005 260)', animation: 'sk 1.5s ease-in-out infinite', maxWidth: widths[(i - 1) % widths.length] }" />
            <div style="width: 132px; height: 22px; border-radius: 999px; background: oklch(0.93 0.005 260); animation: sk 1.5s ease-in-out infinite" />
            <div style="width: 78px; height: 12px; border-radius: 6px; background: oklch(0.93 0.005 260); animation: sk 1.5s ease-in-out infinite" />
        </div>
        <p style="margin: 0; padding: 12px 18px; font-size: 12px; color: oklch(0.54 0.015 260)">{{ label }}</p>
    </div>
</template>

<style scoped>
@keyframes sk {
    0% {
        opacity: 0.5;
    }
    50% {
        opacity: 1;
    }
    100% {
        opacity: 0.5;
    }
}
</style>
