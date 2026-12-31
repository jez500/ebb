<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import BackButton from '@/components/BackButton.vue';
import AppShell from '@/layouts/AppShell.vue';

defineProps<{
    range: string;
    cycle: number;
    period: number;
    cycle_range: string;
    heavy_days: string;
    rows: { start: string; length: string; cycle: string; heaviest: string; pain: string }[];
}>();

// The browser's print dialog saves the page as a PDF, and the print styles hide the controls.
const download = () => window.print();
</script>

<template>
    <Head title="Cycle summary" />
    <AppShell>
        <div class="no-print -ml-2.5"><BackButton href="/insights" /></div>
        <div class="px-1">
            <h1 class="font-display text-[28px] leading-tight font-bold">Cycle summary</h1>
            <div class="mt-0.5 text-muted">{{ range }}</div>
        </div>
        <section class="flex gap-5 rounded-3xl bg-white p-5">
            <div class="flex-1">
                <div class="font-semibold">Average cycle</div>
                <div class="font-display text-2xl font-bold">{{ cycle }} days</div>
                <div class="text-sm text-muted">{{ cycle_range }}</div>
            </div>
            <div class="flex-1">
                <div class="font-semibold">Average period</div>
                <div class="font-display text-2xl font-bold">{{ period }} days</div>
                <div class="text-sm text-muted">{{ heavy_days }}</div>
            </div>
        </section>
        <section class="rounded-3xl bg-white px-3.5 py-2">
            <table class="w-full border-separate border-spacing-0 text-sm tabular-nums">
                <thead>
                    <tr class="text-left text-muted">
                        <th scope="col" class="w-[20%] border-b border-chip px-1 py-2.5 font-semibold">Start</th>
                        <th scope="col" class="w-[17%] border-b border-chip px-1 py-2.5 font-semibold">Period</th>
                        <th scope="col" class="w-[19%] border-b border-chip px-1 py-2.5 font-semibold">Cycle</th>
                        <th scope="col" class="w-[23%] border-b border-chip px-1 py-2.5 font-semibold">Heaviest</th>
                        <th scope="col" class="w-[21%] border-b border-chip px-1 py-2.5 font-semibold">Pain</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="r in rows" :key="r.start" class="text-left">
                        <th scope="row" class="border-b border-track px-1 py-[11px] font-semibold">{{ r.start }}</th>
                        <td class="border-b border-track px-1 py-[11px]">{{ r.length }}</td>
                        <td class="border-b border-track px-1 py-[11px]">{{ r.cycle }}</td>
                        <td class="border-b border-track px-1 py-[11px]">{{ r.heaviest }}</td>
                        <td class="border-b border-track px-1 py-[11px]">{{ r.pain }}</td>
                    </tr>
                </tbody>
            </table>
            <p class="px-1 pt-2.5 pb-2 text-sm text-muted">Period and cycle are in days. Heaviest and pain show the highest level logged.</p>
        </section>
        <button class="no-print btn bg-ink text-white" @click="download">Download PDF</button>
    </AppShell>
</template>
