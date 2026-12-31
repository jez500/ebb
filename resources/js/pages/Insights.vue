<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppShell from '@/layouts/AppShell.vue';
import { bar } from '@/lib/bars';
import type { DayKind } from '@/types';

defineProps<{
    enough: boolean;
    cycle: number;
    period: number;
    cycle_range: string;
    heavy_days: string;
    cycles: { start: string; label: string; length: string; width: number; days: { kind: DayKind; flow: number }[] }[];
    common_symptoms: { label: string; count: number; of: number }[];
    show_fertile: boolean;
    suggestion_count: number;
    first_suggestion: string | null;
}>();

const colours = { flow: '#B8274D', plain: '#D3DAE6', empty: '#EBB4C3', fertile: '#2E77C9' };
</script>

<template>
    <Head title="Insights" />
    <AppShell tab="insights">
        <h1 class="px-1 py-1.5 font-display text-[28px] leading-tight font-bold">Insights</h1>

        <section v-if="!enough" class="card">
            <h2 class="mb-3 text-[17px] font-bold">Your patterns will show up here</h2>
            <p class="mb-4 text-muted">They start once you've logged three periods. You can add past periods from the calendar to get there sooner.</p>
            <Link href="/calendar?add=1" class="btn bg-ink text-white">Add a past period</Link>
        </section>

        <section v-if="suggestion_count && first_suggestion" class="card">
            <h2 class="mb-0.5 text-[17px] font-bold">{{ suggestion_count === 1 ? 'A past period may be missing' : `${suggestion_count} past periods may be missing` }}</h2>
            <p class="mb-3.5 text-pretty text-muted">Ebb used your usual cycle to suggest dates. Check each one in the calendar and add it with one tap.</p>
            <Link :href="`/calendar?month=${first_suggestion.slice(0, 7)}&day=${first_suggestion}`" class="btn bg-soft text-ink">Review suggestions</Link>
        </section>

        <template v-else>
            <section class="flex gap-5 rounded-3xl bg-white p-5">
                <div class="flex-1">
                    <div class="font-semibold">Usual cycle</div>
                    <div class="font-display text-[34px] leading-tight font-bold">{{ cycle }} <span class="text-lg">days</span></div>
                    <div class="text-sm text-muted">{{ cycle_range }}</div>
                </div>
                <div class="flex-1">
                    <div class="font-semibold">Usual period</div>
                    <div class="font-display text-[34px] leading-tight font-bold">{{ period }} <span class="text-lg">days</span></div>
                    <div class="text-sm text-muted">{{ heavy_days }}</div>
                </div>
            </section>

            <section class="card pb-3">
                <h2 class="mb-0.5 text-[17px] font-bold">Your cycles, side by side</h2>
                <p class="mb-2 text-sm text-muted">Taller bars mean heavier flow. Tap one to see it in the calendar.</p>
                <Link
                    v-for="row in cycles"
                    :key="row.start"
                    :href="`/calendar?month=${row.start.slice(0, 7)}&day=${row.start}`"
                    :aria-label="`Cycle from ${row.label}, ${row.days.length} days. Open in calendar`"
                    class="flex w-full items-end gap-2 py-[7px] text-left text-sm"
                >
                    <span class="w-12 flex-none font-semibold">{{ row.label }}</span>
                    <span class="flex h-[34px] min-w-0 flex-1">
                        <span class="flex items-end gap-0.5" :style="{ width: `${row.width}%` }">
                            <span
                                v-for="(d, i) in row.days"
                                :key="i"
                                class="min-w-0 flex-1 rounded-sm"
                                :style="{ height: `${bar(d.kind, d.flow, 34, colours).height}px`, background: d.kind === 'predicted' ? colours.plain : bar(d.kind, d.flow, 34, colours).background }"
                            />
                        </span>
                    </span>
                    <span class="w-[52px] flex-none text-right text-muted">{{ row.length }}</span>
                </Link>
            </section>

            <section v-if="common_symptoms.length" class="card">
                <h2 class="mb-3 text-[17px] font-bold">Around your period</h2>
                <div class="flex flex-col gap-3">
                    <div v-for="s in common_symptoms" :key="s.label" class="flex items-center gap-2.5">
                        <span class="flex-1">{{ s.label }}</span>
                        <span aria-hidden="true" class="flex gap-[3px]">
                            <span v-for="i in s.of" :key="i" class="h-2.5 w-3.5 rounded-[3px]" :class="i <= s.count ? 'bg-ink' : 'bg-[#D3DAE6]'" />
                        </span>
                        <span class="w-12 text-right font-semibold">{{ s.count }} of {{ s.of }}</span>
                    </div>
                </div>
            </section>

            <section class="card">
                <h2 class="mb-0.5 text-[17px] font-bold">Seeing a doctor?</h2>
                <p class="mb-3.5 text-muted">Take a one-page summary of your recent cycles with you.</p>
                <Link href="/insights/report" class="btn bg-soft text-ink">View summary</Link>
            </section>
        </template>
    </AppShell>
</template>
