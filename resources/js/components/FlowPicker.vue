<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { FILL } from '@/lib/bars';

const props = defineProps<{ modelValue: number }>();
const emit = defineEmits<{ 'update:modelValue': [value: number] }>();

const page = usePage();
const levels = computed(() => [1, 2, 3, 4, 5].map((level) => ({ level, label: page.props.vocab.flow[level] })));

function pick(level: number) {
    emit('update:modelValue', props.modelValue === level ? 0 : level);
}
</script>

<template>
    <div class="grid grid-cols-5 gap-1.5">
        <button
            v-for="f in levels"
            :key="f.level"
            type="button"
            :aria-pressed="modelValue === f.level"
            class="flex h-[104px] flex-col items-center rounded-2xl pt-2.5 text-xs leading-tight font-semibold"
            :class="modelValue === f.level ? 'bg-rose-soft shadow-[inset_0_0_0_1.5px_var(--color-ink)]' : 'bg-white shadow-[inset_0_0_0_1.5px_var(--color-line)]'"
            @click="pick(f.level)"
        >
            <span aria-hidden="true" class="mb-2 flex h-11 w-5 flex-none items-end overflow-hidden rounded-[7px] bg-track">
                <span class="w-full bg-rose" :style="{ height: `${FILL[f.level]}%` }" />
            </span>
            <span class="max-w-[54px]">{{ f.label }}</span>
        </button>
    </div>
</template>
