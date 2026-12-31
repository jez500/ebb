<script setup lang="ts">
defineProps<{
    name: 'back' | 'forward' | 'close' | 'minus' | 'plus' | 'drop' | 'calendar' | 'chart' | 'sliders' | 'check';
    size?: number;
}>();
</script>

<template>
    <svg
        aria-hidden="true"
        :width="size ?? 24"
        :height="size ?? 24"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        :stroke-width="name === 'plus' && size === 26 ? 2.2 : 2"
        stroke-linecap="round"
        stroke-linejoin="round"
    >
        <path v-if="name === 'back'" d="M15 5l-7 7 7 7" />
        <path v-else-if="name === 'forward'" d="M9 5l7 7-7 7" />
        <path v-else-if="name === 'close'" d="M6 6l12 12M18 6L6 18" />
        <path v-else-if="name === 'minus'" d="M5 12h14" />
        <path v-else-if="name === 'plus'" d="M12 5v14M5 12h14" />
        <path v-else-if="name === 'check'" d="M5 12.5l4.5 4.5L19 7.5" />
        <path v-else-if="name === 'drop'" d="M12 3.5c3.6 4.2 5.5 7.2 5.5 10a5.5 5.5 0 0 1-11 0c0-2.8 1.9-5.8 5.5-10z" />
        <template v-else-if="name === 'calendar'">
            <rect x="4" y="5.5" width="16" height="14.5" rx="3" />
            <path d="M4 10.5h16M8.5 3.5v4M15.5 3.5v4" />
        </template>
        <path v-else-if="name === 'chart'" d="M5 20v-6M10 20V9M15 20v-4M20 20V4" />
        <template v-else-if="name === 'sliders'">
            <path d="M4 7.5h9M19 7.5h1M4 16.5h1M11 16.5h9" />
            <circle cx="16" cy="7.5" r="2.5" />
            <circle cx="8" cy="16.5" r="2.5" />
        </template>
    </svg>
</template>
