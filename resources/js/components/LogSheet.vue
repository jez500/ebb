<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import type { Entry } from '@/types';
import Chips from './Chips.vue';
import FlowPicker from './FlowPicker.vue';
import Icon from './Icon.vue';
import Sheet from './Sheet.vue';

const props = defineProps<{ date: string; title: string; entry: Entry; inPeriod: boolean }>();
const emit = defineEmits<{ close: [] }>();

const vocab = usePage().props.vocab;
const draft = reactive<Entry>({ ...props.entry, symptoms: [...props.entry.symptoms], moods: [...props.entry.moods] });
const saving = ref(false);
const error = ref('');

const joinsPeriod = computed(() => draft.flow >= vocab.period_flow && !props.inPeriod);

function flip(list: string[], value: string) {
    const i = list.indexOf(value);
    if (i >= 0) list.splice(i, 1);
    else list.push(value);
}

function save() {
    saving.value = true;
    router.put(`/days/${props.date}`, { ...draft }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => emit('close'),
        onError: (errors) => (error.value = Object.values(errors)[0] ?? 'That could not be saved.'),
        onFinish: () => (saving.value = false),
    });
}
</script>

<template>
    <Sheet label="Log a day" full @close="emit('close')">
        <div class="flex flex-none items-center px-2.5 pt-3.5 pb-2">
            <button aria-label="Close without saving" class="icon-btn" @click="emit('close')"><Icon name="close" /></button>
            <h1 class="flex-1 text-center font-display text-[21px] font-bold">{{ title }}</h1>
            <div class="w-11" />
        </div>

        <div class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto px-4 pt-1 pb-5">
            <section class="card">
                <h2 class="mb-3 text-[17px] font-bold">Flow</h2>
                <FlowPicker v-model="draft.flow" />
                <p class="mt-2 text-[15px] text-muted">{{ vocab.flow_hints[draft.flow] }}</p>
                <p v-if="joinsPeriod" class="mt-2.5 rounded-[14px] bg-rose-soft px-3.5 py-2.5 text-[15px]">
                    Saving this adds the day to a period. For bleeding between periods, choose Spotting.
                </p>
            </section>

            <section class="card">
                <h2 class="mb-3 text-[17px] font-bold">Pain</h2>
                <div class="mb-3 grid grid-cols-[1fr_1.05fr_1.3fr_1.1fr] rounded-2xl bg-track p-1">
                    <button
                        v-for="(label, level) in vocab.pain"
                        :key="label"
                        type="button"
                        :aria-pressed="draft.pain === level"
                        class="h-11 rounded-xl text-[15px] font-semibold"
                        :class="draft.pain === level ? 'bg-ink text-white' : ''"
                        @click="draft.pain = level"
                    >
                        {{ label }}
                    </button>
                </div>
                <Chips :options="['Took pain relief']" :selected="draft.relief ? ['Took pain relief'] : []" @toggle="draft.relief = !draft.relief" />
            </section>

            <section class="card">
                <h2 class="mb-3 text-[17px] font-bold">Symptoms</h2>
                <Chips :options="vocab.symptoms" :selected="draft.symptoms" @toggle="flip(draft.symptoms, $event)" />
            </section>

            <section class="card">
                <h2 class="mb-3 text-[17px] font-bold">Mood</h2>
                <Chips :options="vocab.moods" :selected="draft.moods" @toggle="flip(draft.moods, $event)" />
            </section>

            <section class="card">
                <label for="note" class="mb-3 block text-[17px] font-bold">Note</label>
                <textarea id="note" v-model="draft.note" rows="3" maxlength="2000" placeholder="Anything you'd like to remember" class="field block h-[88px] resize-none px-3.5 py-3" />
            </section>
        </div>

        <div class="flex-none border-t border-line bg-white px-4 pt-3 pb-safe-5">
            <p v-if="error" role="alert" class="mb-2 text-[15px] text-danger">{{ error }}</p>
            <button class="btn bg-ink text-white" :disabled="saving" @click="save">Save</button>
        </div>
    </Sheet>
</template>
