<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { plural } from '@/lib/dates';
import type { EditablePeriod } from '@/types';
import Chips from './Chips.vue';
import FlowPicker from './FlowPicker.vue';
import FlowRow from './FlowRow.vue';
import Icon from './Icon.vue';
import Sheet from './Sheet.vue';

type Coverage = 'all' | 'some' | 'none';

const props = defineProps<{ period: EditablePeriod }>();
const emit = defineEmits<{ close: [] }>();

const vocab = usePage().props.vocab;
const flows = reactive<Record<string, number>>(Object.fromEntries(props.period.days.map((d) => [d.date, d.flow])));
const note = ref(props.period.note);
const error = ref('');
const saving = ref(false);

// A symptom or mood can be on every day, some days or none. Tapping it sets it for every day, or clears it from every day.
function coverage(field: 'symptoms' | 'moods', options: string[]): Record<string, Coverage> {
    const count = (option: string) => props.period.days.filter((d) => d[field].includes(option)).length;
    return Object.fromEntries(options.map((o) => [o, count(o) === props.period.days.length ? 'all' : count(o) > 0 ? 'some' : 'none']));
}
const initial = { symptoms: coverage('symptoms', vocab.symptoms), moods: coverage('moods', vocab.moods) };
const chosen = reactive({ symptoms: { ...initial.symptoms }, moods: { ...initial.moods } });

const on = (field: 'symptoms' | 'moods') => Object.keys(chosen[field]).filter((o) => chosen[field][o] === 'all');
const some = (field: 'symptoms' | 'moods') => Object.keys(chosen[field]).filter((o) => chosen[field][o] === 'some');

function toggle(field: 'symptoms' | 'moods', option: string) {
    chosen[field][option] = chosen[field][option] === 'all' ? 'none' : 'all';
}

// One flow level covers the whole period unless the days already differ or someone asks to set each day.
const levels = props.period.days.map((d) => d.flow);
const eachDay = ref(new Set(levels).size > 1);
const wholeFlow = ref(levels[0] ?? 0);

function setWholeFlow(level: number) {
    wholeFlow.value = level;
    props.period.days.forEach((d) => (flows[d.date] = level));
}

function useSameFlow() {
    const counts = new Map<number, number>();
    Object.values(flows).filter((f) => f > 0).forEach((f) => counts.set(f, (counts.get(f) ?? 0) + 1));
    const common = [...counts.entries()].sort((a, b) => b[1] - a[1])[0]?.[0] ?? 0;
    setWholeFlow(common);
    eachDay.value = false;
}

const hasPattern = computed(() => props.period.typical_flows.some((f) => f > 0));

function useUsualPattern() {
    props.period.days.forEach((d, i) => (flows[d.date] = props.period.typical_flows[i] ?? props.period.typical_flows.at(-1) ?? 0));
    eachDay.value = true;
}

function changed(field: 'symptoms' | 'moods', to: Coverage) {
    return Object.keys(chosen[field]).filter((o) => chosen[field][o] === to && initial[field][o] !== to);
}

function save() {
    saving.value = true;
    const changedFlows = Object.fromEntries(props.period.days.filter((d) => flows[d.date] !== d.flow).map((d) => [d.date, flows[d.date]]));
    router.put(
        `/periods/${props.period.id}/log`,
        {
            flows: changedFlows,
            add_symptoms: changed('symptoms', 'all'),
            remove_symptoms: changed('symptoms', 'none'),
            add_moods: changed('moods', 'all'),
            remove_moods: changed('moods', 'none'),
            note: note.value,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => emit('close'),
            onError: (errors) => (error.value = Object.values(errors)[0] ?? 'That could not be saved.'),
            onFinish: () => (saving.value = false),
        },
    );
}
</script>

<template>
    <Sheet label="Log the whole period" full @close="emit('close')">
        <div class="flex flex-none items-center px-2.5 pt-3.5 pb-2">
            <button aria-label="Close without saving" class="icon-btn" @click="emit('close')"><Icon name="close" /></button>
            <div class="flex-1 text-center">
                <h1 class="font-display text-[21px] font-bold">Whole period</h1>
                <div class="text-sm text-muted">{{ period.range }} · {{ plural(period.days.length, 'day') }}</div>
            </div>
            <div class="w-11" />
        </div>

        <div class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto px-4 pt-1 pb-5">
            <section class="card">
                <h2 class="mb-3 text-[17px] font-bold">Flow</h2>
                <template v-if="!eachDay">
                    <FlowPicker :model-value="wholeFlow" @update:model-value="setWholeFlow" />
                    <p class="mt-2 text-[15px] text-muted">
                        {{ wholeFlow ? `${vocab.flow[wholeFlow]} on all ${plural(period.days.length, 'day')}.` : 'Pick one level for the whole period.' }}
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" class="h-11 rounded-[22px] bg-soft px-4 font-semibold" @click="eachDay = true">Set each day separately</button>
                        <button v-if="hasPattern" type="button" class="h-11 rounded-[22px] bg-soft px-4 font-semibold" @click="useUsualPattern">Use my usual pattern</button>
                    </div>
                </template>
                <template v-else>
                    <p class="mb-1 text-[15px] text-muted">Tap a level for each day. Tap it again to clear it.</p>
                    <FlowRow
                        v-for="(d, i) in period.days"
                        :key="d.date"
                        v-model="flows[d.date]"
                        :label="d.label"
                        :long="d.long"
                        :day-number="i + 1"
                    />
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button type="button" class="h-11 rounded-[22px] bg-soft px-4 font-semibold" @click="useSameFlow">Same flow every day</button>
                        <button v-if="hasPattern" type="button" class="h-11 rounded-[22px] bg-soft px-4 font-semibold" @click="useUsualPattern">Use my usual pattern</button>
                    </div>
                </template>
            </section>

            <section class="card">
                <h2 class="mb-1 text-[17px] font-bold">Symptoms</h2>
                <p class="mb-3 text-[15px] text-muted">These apply to every day of the period. A dashed outline means some days already have it.</p>
                <Chips :options="vocab.symptoms" :selected="on('symptoms')" :partial="some('symptoms')" @toggle="toggle('symptoms', $event)" />
            </section>

            <section class="card">
                <h2 class="mb-3 text-[17px] font-bold">Mood</h2>
                <Chips :options="vocab.moods" :selected="on('moods')" :partial="some('moods')" @toggle="toggle('moods', $event)" />
            </section>

            <section class="card">
                <label for="period-note" class="mb-3 block text-[17px] font-bold">Note for this period</label>
                <textarea id="period-note" v-model="note" rows="3" maxlength="2000" placeholder="Anything about this period as a whole" class="field block h-[88px] resize-none px-3.5 py-3" />
            </section>
        </div>

        <div class="flex-none border-t border-line bg-white px-4 pt-3 pb-safe-5">
            <p v-if="error" role="alert" class="mb-2 text-[15px] text-danger">{{ error }}</p>
            <button class="btn bg-ink text-white" :disabled="saving" @click="save">Save</button>
        </div>
    </Sheet>
</template>
