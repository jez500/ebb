<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { addDays, daysBetween, mid, plural } from '@/lib/dates';
import type { EditablePeriod } from '@/types';
import Icon from './Icon.vue';
import Sheet from './Sheet.vue';

const props = defineProps<{ period: EditablePeriod; today: string }>();
const emit = defineEmits<{ close: [] }>();

const start = ref(props.period.start);
const end = ref<string | null>(props.period.end);
const error = ref('');

// A period still going on counts up to today until someone gives it a last day.
const lastDay = computed(() => end.value ?? props.today);
const length = computed(() => plural(daysBetween(start.value, lastDay.value) + 1, 'day') + (end.value === null ? ' so far' : ''));

const earlier = (date: string, floor: string) => (date > floor ? addDays(date, -1) : date);
const later = (date: string, ceiling: string) => (date < ceiling ? addDays(date, 1) : date);

const options = { preserveScroll: true, preserveState: true, onSuccess: () => emit('close'), onError: (errors: Record<string, string>) => (error.value = Object.values(errors)[0] ?? 'That could not be saved.') };

function save() {
    router.patch(`/periods/${props.period.id}`, { starts_on: start.value, ends_on: end.value }, options);
}

function remove() {
    router.delete(`/periods/${props.period.id}`, options);
}
</script>

<template>
    <Sheet label="Period dates" @close="emit('close')">
        <h2 class="mb-0.5 font-display text-[26px] leading-tight font-bold">Period dates</h2>
        <p class="mb-2 text-muted">{{ length }}</p>

        <div class="flex items-center gap-2 border-b border-track py-3">
            <div class="flex-1">
                <div class="text-[15px] text-muted">First day</div>
                <div aria-live="polite" class="text-lg font-bold">{{ mid(start) }}</div>
            </div>
            <button aria-label="First day, one day earlier" class="icon-btn size-12 bg-soft" @click="start = earlier(start, period.min_start)"><Icon name="back" /></button>
            <button aria-label="First day, one day later" class="icon-btn size-12 bg-soft" @click="start = later(start, lastDay)"><Icon name="forward" /></button>
        </div>
        <div class="flex items-center gap-2 border-b border-track py-3">
            <div class="flex-1">
                <div class="text-[15px] text-muted">Last day</div>
                <div aria-live="polite" class="text-lg font-bold">{{ end === null ? 'Still going' : mid(end) }}</div>
            </div>
            <button aria-label="Last day, one day earlier" class="icon-btn size-12 bg-soft" @click="end = earlier(lastDay, start)"><Icon name="back" /></button>
            <button aria-label="Last day, one day later" class="icon-btn size-12 bg-soft" @click="end = later(lastDay, period.max_end)"><Icon name="forward" /></button>
        </div>

        <p v-if="error" role="alert" class="mt-3 text-[15px] text-danger">{{ error }}</p>
        <button class="btn mt-4 bg-ink text-white" @click="save">Save dates</button>
        <button class="btn mt-1 text-danger" @click="remove">Remove this period</button>
    </Sheet>
</template>
