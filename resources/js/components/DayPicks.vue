<script setup lang="ts">
import type { DayOption } from '@/types';

defineProps<{ options: DayOption[]; modelValue: string }>();
const emit = defineEmits<{ 'update:modelValue': [value: string] }>();
</script>

<template>
    <div class="grid grid-cols-7 gap-[5px]">
        <button
            v-for="d in options"
            :key="d.date"
            type="button"
            :aria-label="d.label"
            :aria-pressed="d.date === modelValue"
            class="flex h-16 flex-col items-center justify-center rounded-2xl text-[13px] font-medium"
            :class="d.date === modelValue ? 'bg-ink text-white shadow-[inset_0_0_0_1.5px_var(--color-ink)]' : 'bg-white text-ink shadow-[inset_0_0_0_1.5px_var(--color-chip)]'"
            @click="emit('update:modelValue', d.date)"
        >
            <span>{{ d.weekday }}</span>
            <span class="text-[19px] leading-tight font-bold">{{ d.number }}</span>
        </button>
    </div>
</template>
