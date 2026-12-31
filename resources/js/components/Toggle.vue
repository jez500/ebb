<script setup lang="ts">
defineProps<{ label: string; description: string; on: boolean }>();
const emit = defineEmits<{ flip: [] }>();
</script>

<template>
    <button role="switch" :aria-checked="on" class="flex w-full items-center gap-3.5 py-2.5 text-left leading-snug" @click="emit('flip')">
        <span class="flex-1">
            <span class="block font-medium">{{ label }}</span>
            <span class="block text-[15px] text-muted">{{ description }}</span>
        </span>
        <span aria-hidden="true" class="h-[30px] w-[50px] flex-none rounded-[15px] p-[3px] transition-colors" :class="on ? 'bg-ink' : 'bg-field'">
            <span class="block size-6 rounded-xl bg-white transition-transform" :class="on ? 'translate-x-5' : ''" />
        </span>
    </button>
</template>
