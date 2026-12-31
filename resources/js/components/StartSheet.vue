<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import type { DayOption } from '@/types';
import DayPicks from './DayPicks.vue';
import FlowPicker from './FlowPicker.vue';
import Sheet from './Sheet.vue';

const props = defineProps<{ options: DayOption[] }>();
const emit = defineEmits<{ close: [] }>();

const vocab = usePage().props.vocab;
const day = ref(props.options[props.options.length - 1]?.date ?? '');
const flow = ref(0);
const error = ref('');
const label = computed(() => props.options.find((o) => o.date === day.value)?.label);

function save() {
    router.post('/periods', { day: day.value, flow: flow.value }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => emit('close'),
        onError: (errors) => (error.value = Object.values(errors)[0] ?? 'That could not be saved.'),
    });
}
</script>

<template>
    <Sheet label="Period start" @close="emit('close')">
        <h2 class="mb-0.5 font-display text-[26px] leading-tight font-bold">When did it start?</h2>
        <template v-if="!options.length">
            <p class="mt-2 mb-5 text-pretty text-muted">Your last period ended today. You can log a new one from tomorrow.</p>
            <button class="btn bg-ink text-white" @click="emit('close')">OK</button>
        </template>
        <template v-else>
        <p class="mb-3.5 text-muted">{{ label }}</p>
        <DayPicks v-model="day" :options="options" />
        <h3 class="mt-[22px] mb-3 text-[17px] font-bold">How heavy was it that day?</h3>
        <FlowPicker v-model="flow" />
        <p class="mt-2 mb-[18px] text-[15px] text-muted">{{ flow ? vocab.flow_hints[flow] : 'Optional. You can add this later.' }}</p>
        <p v-if="error" role="alert" class="mb-2 text-[15px] text-danger">{{ error }}</p>
        <button class="btn bg-ink text-white" @click="save">Save period start</button>
        </template>
    </Sheet>
</template>
