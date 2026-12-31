<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import Chips from '@/components/Chips.vue';
import EndSheet from '@/components/EndSheet.vue';
import FlowPicker from '@/components/FlowPicker.vue';
import LogSheet from '@/components/LogSheet.vue';
import PeriodLogSheet from '@/components/PeriodLogSheet.vue';
import StartSheet from '@/components/StartSheet.vue';
import AppShell from '@/layouts/AppShell.vue';
import { bar } from '@/lib/bars';
import type { DayKind, DayOption, EditablePeriod, Entry } from '@/types';

const props = defineProps<{
    date: string;
    date_label: string;
    status: { label: string; title: string; subtitle: string };
    active: boolean;
    show_fertile: boolean;
    chart: { kind: DayKind; flow: number; today: boolean }[];
    coming_up: { label: string; value: string; tone: 'period' | 'fertile' }[];
    entry: Entry;
    has_entry: boolean;
    in_period: boolean;
    log_title: string;
    start_options: DayOption[];
    end_options: DayOption[];
    period_start: string | null;
    period: EditablePeriod | null;
}>();

const vocab = usePage().props.vocab;
const sheet = ref<'log' | 'start' | 'end' | 'period' | null>(null);

// The chart sits on the hero card, which turns rose during a period, so the bar colours flip with it.
const colours = computed(() =>
    props.active
        ? { flow: '#FFFFFF', plain: '#D66A86', empty: '#F0B3C3', fertile: '#B9DCFF' }
        : { flow: '#F4698A', plain: '#4A5578', empty: '#8E4A63', fertile: '#559FE6' },
);
const bars = computed(() => props.chart.map((d) => ({ ...bar(d.kind, d.flow, 84, colours.value), today: d.today })));

function quickSave(changes: Partial<Entry>) {
    router.put(`/days/${props.date}`, { ...props.entry, ...changes }, { preserveScroll: true, preserveState: true });
}

function toggleSymptom(symptom: string) {
    const symptoms = props.entry.symptoms.includes(symptom) ? props.entry.symptoms.filter((s) => s !== symptom) : [...props.entry.symptoms, symptom];
    quickSave({ symptoms });
}

onMounted(() => {
    if (new URLSearchParams(window.location.search).has('log')) {
        sheet.value = 'log';
        router.replace({ url: '/today', preserveState: true });
    }
});
</script>

<template>
    <Head title="Today" />
    <AppShell tab="today" logs-here @log="sheet = 'log'">
        <div class="px-1 font-semibold">{{ date_label }}</div>

        <section class="flex flex-col rounded-[28px] px-5 pt-[22px] pb-5 text-white" :class="active ? 'bg-rose' : 'bg-ink'">
            <div class="font-semibold" :class="active ? 'text-[#FFE3EA]' : 'text-[#C9D1E6]'">{{ status.label }}</div>
            <h1 class="mt-1 mb-1.5 font-display text-[32px] leading-[1.1] font-bold text-balance">{{ status.title }}</h1>
            <div class="text-pretty" :class="active ? 'text-[#FFE3EA]' : 'text-[#C9D1E6]'">{{ status.subtitle }}</div>

            <template v-if="chart.length">
                <div role="img" :aria-label="`Bar for each day of this cycle. Taller bars mean heavier flow. ${status.title}`" class="mt-[18px] flex gap-0.5">
                    <div v-for="(b, i) in bars" :key="i" class="flex h-[116px] min-w-0 flex-1 flex-col items-center justify-end">
                        <div class="w-full rounded box-border border-[1.5px]" :style="{ height: `${b.height}px`, background: b.background, borderColor: b.border }" />
                        <div class="mt-[5px] size-1.5 flex-none rounded-[3px]" :class="b.today ? 'bg-white' : ''" />
                        <div class="mt-px h-[18px] w-10 flex-none text-center text-[13px] leading-[18px] font-semibold">{{ b.today ? 'Today' : '' }}</div>
                    </div>
                </div>
                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm" :class="active ? 'text-[#FFE3EA]' : 'text-[#C9D1E6]'">
                    <span class="flex items-center gap-1.5"><span class="h-3.5 w-2 rounded-[3px]" :style="{ background: colours.flow }" />Flow</span>
                    <span class="flex items-center gap-1.5"><span class="h-3.5 w-2 rounded-[3px] border-[1.5px]" :style="{ borderColor: colours.flow }" />Period likely</span>
                    <span v-if="show_fertile" class="flex items-center gap-1.5"><span class="h-3.5 w-2 rounded-[3px]" :style="{ background: colours.fertile }" />Fertile</span>
                </div>
            </template>

            <button v-if="active" class="btn mt-[18px] bg-white text-ink" @click="sheet = 'end'">My period ended</button>
            <button v-else class="btn mt-[18px] bg-white text-ink" @click="sheet = 'start'">My period started</button>
        </section>

        <section class="card">
            <template v-if="active">
                <h2 class="mb-3 text-[17px] font-bold">How heavy is it today?</h2>
                <FlowPicker :model-value="entry.flow" @update:model-value="quickSave({ flow: $event })" />
                <p class="mt-2 text-[15px] text-muted">{{ vocab.flow_hints[entry.flow] }}</p>
                <button v-if="period" class="btn mt-3 mb-[18px] bg-soft text-ink" @click="sheet = 'period'">Log the whole period</button>
                <div v-else class="mb-[18px]" />
            </template>
            <h2 class="mb-3 text-[17px] font-bold">Feeling any of these?</h2>
            <Chips :options="vocab.symptoms.slice(0, 4)" :selected="entry.symptoms" @toggle="toggleSymptom" />
            <button class="btn mt-4 bg-soft text-ink" @click="sheet = 'log'">{{ has_entry ? 'Edit today’s full log' : 'Add pain, mood or a note' }}</button>
        </section>

        <section v-if="coming_up.length" class="card">
            <h2 class="mb-3 text-[17px] font-bold">Coming up</h2>
            <div class="flex flex-col gap-3">
                <div v-for="item in coming_up" :key="item.label" class="flex items-center gap-2.5">
                    <span aria-hidden="true" class="h-[18px] w-2 rounded" :class="item.tone === 'period' ? 'bg-rose' : 'bg-sky'" />
                    <span class="flex-1">{{ item.label }}</span>
                    <span class="font-semibold">{{ item.value }}</span>
                </div>
            </div>
        </section>
    </AppShell>

    <LogSheet v-if="sheet === 'log'" :date="date" :title="log_title" :entry="entry" :in-period="in_period" @close="sheet = null" />
    <StartSheet v-if="sheet === 'start'" :options="start_options" @close="sheet = null" />
    <PeriodLogSheet v-if="sheet === 'period' && period" :period="period" @close="sheet = null" />
    <EndSheet v-if="sheet === 'end' && period_start" :options="end_options" :period-start="period_start" @close="sheet = null" />
</template>
