<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Icon from '@/components/Icon.vue';
import LogSheet from '@/components/LogSheet.vue';
import PeriodDatesSheet from '@/components/PeriodDatesSheet.vue';
import PeriodLogSheet from '@/components/PeriodLogSheet.vue';
import AppShell from '@/layouts/AppShell.vue';
import { FILL } from '@/lib/bars';
import { addDays, daysBetween, mid, plural } from '@/lib/dates';
import type { DayKind, EditablePeriod, Entry, SummaryRow } from '@/types';

interface Cell {
    date: string;
    number: number;
    kind: DayKind;
    flow: number;
    has_notes: boolean;
    is_today: boolean;
    is_future: boolean;
    label: string;
    title: string;
    log_title: string;
    description: string;
    summary: SummaryRow[];
    entry: Entry;
    period_id: number | null;
    suggestion: number | null;
}

interface Suggestion {
    start: string;
    end: string;
    range: string;
}

const props = defineProps<{
    title: string;
    lead: number;
    prev: string | null;
    next: string | null;
    is_this_month: boolean;
    today: string;
    earliest: string;
    picked: string;
    adding: boolean;
    usual_period: number;
    cells: Cell[];
    periods: Record<string, EditablePeriod>;
    logged: { start: string; end: string }[];
    suggestions: Suggestion[];
    show_fertile: boolean;
}>();

const picked = ref(props.picked);
watch(() => props.title, () => (picked.value = props.picked));

const sheet = ref<'log' | 'dates' | 'period' | null>(null);
const pick = computed(() => props.cells.find((c) => c.date === picked.value) ?? props.cells[0]);
const pickedPeriod = computed(() => (pick.value.period_id ? props.periods[pick.value.period_id] : null));
const pickedSuggestion = computed(() => (pick.value.suggestion !== null ? props.suggestions[pick.value.suggestion] : null));

// Adding past periods: each day before today is a checkbox. Ticks stay while you move between months, and Save adds them all at once.
const adding = ref(props.adding);
const ticked = ref<string[]>([]);
const saveError = ref('');
const saving = ref(false);
const yesterday = addDays(props.today, -1);

function startAdding(start: string | null = null, end: string | null = null) {
    adding.value = true;
    ticked.value = start && end ? daysFrom(start, end) : [];
    saveError.value = '';
}

function stopAdding() {
    adding.value = false;
    ticked.value = [];
    saveError.value = '';
}

function daysFrom(start: string, end: string) {
    return Array.from({ length: daysBetween(start, end) + 1 }, (_, i) => addDays(start, i));
}

const isTicked = (date: string) => ticked.value.includes(date);
const periodNear = (date: string) => props.logged.some((p) => date >= addDays(p.start, -1) && date <= addDays(p.end, 1));
const selectable = (date: string) => date <= yesterday && date >= props.earliest && !periodNear(date);

/** The usual period length from the first day. It stops before today, a logged period, or days already ticked. */
function usualDays(start: string) {
    const days = [start];
    while (days.length < props.usual_period) {
        const next = addDays(start, days.length);
        if (!selectable(next) || isTicked(addDays(next, 1))) break;
        days.push(next);
    }
    return days;
}

/**
 * The days one tap ticks. The day is always the first day of a new period, even inside a suggestion,
 * unless it is next to ticked days: then it only makes that period longer.
 */
function daysToTick(date: string) {
    return isTicked(addDays(date, -1)) || isTicked(addDays(date, 1)) ? [date] : usualDays(date);
}

function choose(c: Cell) {
    if (!adding.value) {
        picked.value = c.date;
        return;
    }
    if (!selectable(c.date)) return;
    saveError.value = '';
    if (isTicked(c.date)) {
        ticked.value = ticked.value.filter((d) => d !== c.date);
        return;
    }
    ticked.value = [...new Set([...ticked.value, ...daysToTick(c.date)])].sort();
}

/** Ticked days next to each other make one period. */
const selection = computed(() => {
    const runs: { start: string; end: string }[] = [];
    for (const date of ticked.value) {
        const last = runs[runs.length - 1];
        if (last && addDays(last.end, 1) === date) {
            last.end = date;
        } else {
            runs.push({ start: date, end: date });
        }
    }
    return runs;
});

function untick(run: { start: string; end: string }) {
    ticked.value = ticked.value.filter((d) => d < run.start || d > run.end);
}

function savePeriods(runs: { start: string; end: string }[]) {
    saving.value = true;
    router.post('/periods/past', { periods: runs.map((r) => ({ starts_on: r.start, ends_on: r.end })) }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            picked.value = runs[0].start;
            stopAdding();
        },
        onError: (errors) => (saveError.value = Object.values(errors)[0] ?? 'Those periods could not be added.'),
        onFinish: () => (saving.value = false),
    });
}

function dismiss(suggestion: Suggestion) {
    router.post('/suggestions/dismissals', { start: suggestion.start }, { preserveScroll: true, preserveState: true });
}

// Neighbouring days in the same band join up: a period, a suggestion, or ticked days.
function band(i: number): string {
    const c = props.cells[i];
    if (adding.value && isTicked(c.date)) return 'ticked';
    if (c.suggestion !== null) return `suggestion-${c.suggestion}`;
    return c.kind;
}

function joins(i: number) {
    const col = (props.lead + i) % 7;
    return {
        left: col > 0 && i > 0 && band(i - 1) === band(i),
        right: col < 6 && i < props.cells.length - 1 && band(i + 1) === band(i),
    };
}

function cellStyle(i: number) {
    const { left, right } = joins(i);
    const l = left ? '0' : '14px';
    const r = right ? '0' : '14px';
    return { borderRadius: `${l} ${r} ${r} ${l}`, gridColumnStart: i === 0 ? props.lead + 1 : undefined };
}

function cellClass(i: number, c: Cell) {
    const kind = band(i);
    const { left, right } = joins(i);
    if (kind === 'ticked') return 'bg-rose-soft';
    if (kind.startsWith('suggestion')) {
        return ['border-y-[1.5px] border-dashed border-rose bg-white', left ? '' : 'border-l-[1.5px]', right ? '' : 'border-r-[1.5px]'];
    }
    if (adding.value && !selectable(c.date)) return ['opacity-40', c.kind === 'period' ? 'bg-rose-soft' : ''];
    return c.kind === 'period' ? 'bg-rose-soft' : c.kind === 'fertile' ? 'bg-sky-soft' : '';
}

function barHeight(c: Cell) {
    if (c.kind === 'predicted') return 10;
    return c.flow ? Math.max(4, Math.round((18 * FILL[c.flow]) / 100)) : 0;
}

const firstSuggestion = computed(() => props.suggestions[0] ?? null);
const suggestionsInView = computed(() => props.cells.some((c) => c.suggestion !== null));
</script>

<template>
    <Head :title="title" />
    <AppShell tab="calendar">
        <div class="flex items-center justify-between">
            <h1 class="font-display text-[28px] leading-tight font-bold">{{ title }}</h1>
            <div class="flex">
                <Link v-if="prev" :href="`/calendar?month=${prev}`" preserve-scroll :preserve-state="adding" aria-label="Previous month" class="icon-btn"><Icon name="back" /></Link>
                <span v-else aria-hidden="true" class="icon-btn opacity-30"><Icon name="back" /></span>
                <Link v-if="next" :href="`/calendar?month=${next}`" preserve-scroll :preserve-state="adding" aria-label="Next month" class="icon-btn"><Icon name="forward" /></Link>
                <span v-else aria-hidden="true" class="icon-btn opacity-30"><Icon name="forward" /></span>
            </div>
        </div>

        <section class="rounded-3xl bg-white px-2.5 pt-2 pb-3.5">
            <div aria-hidden="true" class="grid grid-cols-7 py-1.5 text-center text-[13px] font-semibold text-muted">
                <span v-for="d in ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']" :key="d">{{ d }}</span>
            </div>
            <div class="grid grid-cols-7 gap-y-1">
                <button
                    v-for="(c, i) in cells"
                    :key="c.date"
                    :aria-label="c.label"
                    :role="adding ? 'checkbox' : undefined"
                    :aria-checked="adding ? isTicked(c.date) : undefined"
                    :aria-pressed="adding ? undefined : c.date === picked"
                    :aria-disabled="adding && !selectable(c.date) ? true : undefined"
                    class="relative box-border flex h-14 flex-col items-center justify-between pt-1 pb-[5px]"
                    :class="cellClass(i, c)"
                    :style="cellStyle(i)"
                    @click="choose(c)"
                >
                    <span class="size-[26px] rounded-[13px] text-center text-[15px] leading-[26px]" :class="c.is_today ? 'bg-ink font-bold text-white' : 'font-medium'">{{ c.number }}</span>
                    <span
                        class="box-border w-3.5 rounded"
                        :class="c.kind === 'predicted' ? 'border-[1.5px] border-rose' : 'bg-rose'"
                        :style="{ height: `${barHeight(c)}px` }"
                    />
                    <span v-if="c.has_notes" class="absolute right-1.5 bottom-1.5 size-[5px] rounded-[3px] bg-ink" />
                    <span v-if="adding && isTicked(c.date)" class="absolute top-0.5 right-0.5 flex size-4 items-center justify-center rounded-full bg-rose text-white">
                        <Icon name="check" :size="12" />
                    </span>
                    <span
                        v-else-if="adding && selectable(c.date)"
                        class="absolute top-0.5 right-0.5 size-4 rounded-full border-[1.5px] border-field bg-white"
                    />
                    <span v-if="!adding && c.date === picked" class="absolute inset-x-px inset-y-0 rounded-[14px] shadow-[inset_0_0_0_2px_var(--color-ink)]" />
                </button>
            </div>
            <div class="flex flex-wrap gap-x-3.5 gap-y-1 px-1.5 pt-3 text-sm text-muted">
                <span class="flex items-center gap-1.5"><span class="h-3.5 w-2 rounded-[3px] bg-rose" />Flow</span>
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-3 rounded-[3px] border-[1.5px] border-rose" />Likely</span>
                <span v-if="show_fertile" class="flex items-center gap-1.5"><span class="size-3.5 rounded bg-sky-chip" />Fertile</span>
                <span v-if="suggestionsInView" class="flex items-center gap-1.5"><span class="size-3.5 rounded border-[1.5px] border-dashed border-rose" />Suggested</span>
                <span class="flex items-center gap-1.5"><span class="size-[5px] rounded-[3px] bg-ink" />Notes</span>
            </div>
        </section>

        <section v-if="adding" class="card" aria-live="polite">
            <h2 class="mb-0.5 text-[17px] font-bold">Add past periods</h2>
            <p v-if="!selection.length" class="text-pretty text-muted">
                Tap the first day of a period. Ebb ticks your usual {{ plural(usual_period, 'day') }}, and you can then tick or untick single days. Use the arrows to go back through the months, then save them all at once.
            </p>
            <template v-else>
                <p class="text-muted">{{ plural(selection.length, 'period') }} ticked. Days next to each other count as one period.</p>
                <ul class="mt-3 flex flex-col gap-1.5">
                    <li v-for="run in selection" :key="run.start" class="flex items-center justify-between gap-3 rounded-2xl bg-soft py-1.5 pr-1.5 pl-3.5">
                        <span>
                            <span class="font-semibold">{{ run.start === run.end ? mid(run.start) : `${mid(run.start)} to ${mid(run.end)}` }}</span>
                            <span class="text-muted"> · {{ plural(daysBetween(run.start, run.end) + 1, 'day') }}</span>
                        </span>
                        <button class="icon-btn" :aria-label="`Untick ${mid(run.start)} to ${mid(run.end)}`" @click="untick(run)"><Icon name="close" :size="20" /></button>
                    </li>
                </ul>
            </template>
            <p v-if="saveError" role="alert" class="mt-2 text-[15px] text-danger">{{ saveError }}</p>
            <button v-if="selection.length" class="btn mt-4 bg-ink text-white" :disabled="saving" @click="savePeriods(selection)">
                Save {{ plural(selection.length, 'period') }}
            </button>
            <button class="btn mt-2" :class="selection.length ? '' : 'bg-soft text-ink'" @click="stopAdding">{{ selection.length ? 'Cancel' : 'Done' }}</button>
        </section>

        <section v-else-if="pickedSuggestion" class="card">
            <h2 class="mb-0.5 text-[17px] font-bold">{{ pick.title }}</h2>
            <p class="text-pretty text-muted">
                Ebb thinks you may have had a period from <strong class="font-semibold text-ink">{{ pickedSuggestion.range }}</strong>, based on your usual cycle. Add it if that looks right.
            </p>
            <button class="btn mt-4 bg-ink text-white" @click="savePeriods([pickedSuggestion])">Add this period</button>
            <div class="mt-2 flex gap-2">
                <button class="btn flex-1 bg-soft text-ink" @click="startAdding(pickedSuggestion.start, pickedSuggestion.end)">Adjust dates</button>
                <button class="btn flex-1" @click="dismiss(pickedSuggestion)">Not a period</button>
            </div>
        </section>

        <section v-else class="card">
            <h2 class="mb-0.5 text-[17px] font-bold">{{ pick.title }}</h2>
            <div class="text-muted">{{ pick.description }}</div>
            <template v-if="!pick.is_future">
                <div class="mt-3.5 flex flex-col gap-2">
                    <div v-for="row in pick.summary" :key="row.label" class="flex gap-3">
                        <span class="w-[84px] flex-none text-muted">{{ row.label }}</span>
                        <span class="font-semibold">{{ row.value }}</span>
                    </div>
                    <div v-if="pickedPeriod?.note" class="flex gap-3">
                        <span class="w-[84px] flex-none text-muted">Period note</span>
                        <span class="font-semibold">{{ pickedPeriod.note }}</span>
                    </div>
                    <div v-if="!pick.summary.length && !pickedPeriod?.note">Nothing logged.</div>
                </div>
                <button class="btn mt-4 bg-ink text-white" @click="sheet = 'log'">{{ pick.summary.length ? 'Edit day' : 'Log this day' }}</button>
                <div v-if="pickedPeriod" class="mt-2 flex gap-2">
                    <button class="btn flex-1 bg-soft text-ink" @click="sheet = 'period'">Whole period</button>
                    <button class="btn flex-1 bg-soft text-ink" @click="sheet = 'dates'">Period dates</button>
                </div>
            </template>
            <div v-else class="mt-2.5">You can log this day once it arrives.</div>
        </section>

        <template v-if="!adding">
            <button class="btn bg-white text-ink" @click="startAdding()">Add past periods</button>
            <Link
                v-if="firstSuggestion && !suggestionsInView"
                :href="`/calendar?month=${firstSuggestion.start.slice(0, 7)}&day=${firstSuggestion.start}`"
                class="btn text-ink"
            >
                See {{ plural(suggestions.length, 'suggested period') }}
            </Link>
            <Link v-if="!is_this_month" href="/calendar" class="btn">Back to this month</Link>
        </template>
    </AppShell>

    <LogSheet v-if="sheet === 'log'" :date="pick.date" :title="pick.log_title" :entry="pick.entry" :in-period="pick.period_id !== null" @close="sheet = null" />
    <PeriodDatesSheet v-if="sheet === 'dates' && pickedPeriod" :period="pickedPeriod" :today="today" @close="sheet = null" />
    <PeriodLogSheet v-if="sheet === 'period' && pickedPeriod" :period="pickedPeriod" @close="sheet = null" />
</template>
