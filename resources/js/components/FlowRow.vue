<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { FILL } from '@/lib/bars';

const props = defineProps<{ label: string; long: string; dayNumber: number; modelValue: number }>();
const emit = defineEmits<{ 'update:modelValue': [value: number] }>();

const flowNames = usePage().props.vocab.flow;

function pick(level: number) {
    emit('update:modelValue', props.modelValue === level ? 0 : level);
}
</script>

<template>
    <div class="flex items-center gap-2 py-1.5">
        <div class="w-[68px] flex-none leading-tight">
            <div class="font-semibold">{{ label }}</div>
            <div class="text-[13px] text-muted">Day {{ dayNumber }}</div>
        </div>
        <div class="grid flex-1 grid-cols-5 gap-1">
            <button
                v-for="level in [1, 2, 3, 4, 5]"
                :key="level"
                type="button"
                :aria-label="`${flowNames[level]}, ${long}`"
                :aria-pressed="modelValue === level"
                class="flex h-11 items-end justify-center rounded-xl pb-1.5"
                :class="modelValue === level ? 'bg-rose-soft shadow-[inset_0_0_0_1.5px_var(--color-ink)]' : 'bg-white shadow-[inset_0_0_0_1.5px_var(--color-line)]'"
                @click="pick(level)"
            >
                <span aria-hidden="true" class="flex h-7 w-3 items-end overflow-hidden rounded bg-track">
                    <span class="w-full bg-rose" :style="{ height: `${FILL[level]}%` }" />
                </span>
            </button>
        </div>
    </div>
</template>
