<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { daysBetween, plural } from '@/lib/dates';
import type { DayOption } from '@/types';
import DayPicks from './DayPicks.vue';
import Sheet from './Sheet.vue';

const props = defineProps<{ options: DayOption[]; periodStart: string }>();
const emit = defineEmits<{ close: [] }>();

const day = ref(props.options[props.options.length - 1]?.date ?? '');
const error = ref('');
const label = computed(() => props.options.find((o) => o.date === day.value)?.label);
const length = computed(() => plural(daysBetween(props.periodStart, day.value) + 1, 'day'));

function save() {
    router.post('/periods/end', { day: day.value }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => emit('close'),
        onError: (errors) => (error.value = Object.values(errors)[0] ?? 'That could not be saved.'),
    });
}
</script>

<template>
    <Sheet label="Period end" @close="emit('close')">
        <h2 class="mb-0.5 font-display text-[26px] leading-tight font-bold">What was the last day?</h2>
        <p class="mb-3.5 text-muted">{{ label }}. That makes it {{ length }}.</p>
        <DayPicks v-model="day" :options="options" />
        <div class="h-5" />
        <p v-if="error" role="alert" class="mb-2 text-[15px] text-danger">{{ error }}</p>
        <button class="btn bg-ink text-white" @click="save">Save period end</button>
    </Sheet>
</template>
