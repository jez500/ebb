<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BackButton from '@/components/BackButton.vue';
import Icon from '@/components/Icon.vue';
import { addDays, localToday } from '@/lib/dates';

const props = defineProps<{ earliest_month: string }>();

const step = ref<1 | 2 | 3>(1);
const today = localToday();
const thisMonth = today.slice(0, 7);
const month = ref(thisMonth);

const form = useForm({
    last_period_start: null as string | null,
    usual_period: 5,
    usual_cycle: 28,
    email: '',
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
});

const monthTitle = computed(() => new Date(`${month.value}-01T00:00:00Z`).toLocaleDateString('en-GB', { month: 'long', year: 'numeric', timeZone: 'UTC' }));
const cells = computed(() => {
    const first = `${month.value}-01`;
    const lead = (new Date(`${first}T00:00:00Z`).getUTCDay() + 6) % 7;
    const days: { date: string; number: number; label: string }[] = [];
    for (let date = first; date.startsWith(month.value); date = addDays(date, 1)) {
        const d = new Date(`${date}T00:00:00Z`);
        days.push({ date, number: d.getUTCDate(), label: d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' }) });
    }
    return { lead, days };
});
const chosen = computed(() =>
    form.last_period_start === null
        ? 'Pick the first day of bleeding. A best guess is fine.'
        : cells.value.days.find((c) => c.date === form.last_period_start)?.label ??
          new Date(`${form.last_period_start}T00:00:00Z`).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' }),
);

function shiftMonth(by: number) {
    const d = new Date(`${month.value}-01T00:00:00Z`);
    d.setUTCMonth(d.getUTCMonth() + by);
    month.value = d.toISOString().slice(0, 7);
}

const clamp = (value: number, low: number, high: number) => Math.min(high, Math.max(low, value));

function skipDay() {
    form.last_period_start = null;
    step.value = 2;
}

function useTypical() {
    form.usual_period = 5;
    form.usual_cycle = 28;
    step.value = 3;
}

function submit() {
    form.post('/start');
}
</script>

<template>
    <Head title="Get started" />
    <div class="mx-auto flex min-h-dvh max-w-[480px] flex-col px-5 pt-4 pb-safe-6">
        <div class="flex items-center justify-between">
            <BackButton v-if="step === 1" href="/" />
            <BackButton v-else @back="step = step === 3 ? 2 : 1" />
            <span class="font-medium text-muted">Step {{ step }} of 3</span>
        </div>

        <template v-if="step === 1">
            <h1 class="mt-3.5 mb-2 font-display text-[32px] leading-[1.12] font-bold text-balance">When did your last period start?</h1>
            <p class="mb-[22px] text-[17px] text-pretty text-muted">{{ chosen }}</p>
            <div class="rounded-3xl bg-white px-3 pt-3 pb-4">
                <div class="flex items-center justify-between">
                    <button aria-label="Previous month" class="icon-btn disabled:opacity-30" :disabled="month <= props.earliest_month" @click="shiftMonth(-1)"><Icon name="back" /></button>
                    <div class="text-[17px] font-semibold">{{ monthTitle }}</div>
                    <button aria-label="Next month" class="icon-btn disabled:opacity-30" :disabled="month >= thisMonth" @click="shiftMonth(1)"><Icon name="forward" /></button>
                </div>
                <div aria-hidden="true" class="grid grid-cols-7 py-1.5 text-center text-[13px] font-semibold text-muted">
                    <span v-for="d in ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']" :key="d">{{ d }}</span>
                </div>
                <div class="grid grid-cols-7 gap-y-0.5">
                    <button
                        v-for="(c, i) in cells.days"
                        :key="c.date"
                        type="button"
                        :aria-label="c.label"
                        :aria-pressed="c.date === form.last_period_start"
                        :disabled="c.date > today"
                        class="size-11 justify-self-center rounded-[22px] font-medium"
                        :class="[
                            c.date === form.last_period_start ? 'bg-rose text-white' : c.date > today ? 'text-faint' : 'text-ink',
                            c.date === today && c.date !== form.last_period_start ? 'shadow-[inset_0_0_0_1.5px_var(--color-ink)]' : '',
                        ]"
                        :style="i === 0 ? { gridColumnStart: cells.lead + 1 } : undefined"
                        @click="form.last_period_start = c.date"
                    >
                        {{ c.number }}
                    </button>
                </div>
            </div>
            <p v-if="form.errors.last_period_start" role="alert" class="mt-2 text-[15px] text-danger">{{ form.errors.last_period_start }}</p>
            <div class="min-h-6 flex-1" />
            <button class="btn bg-ink text-white disabled:opacity-40" :disabled="form.last_period_start === null" @click="step = 2">Continue</button>
            <button class="btn mt-1" @click="skipDay">I don't remember</button>
        </template>

        <template v-else-if="step === 2">
            <h1 class="mt-3.5 mb-2 font-display text-[32px] leading-[1.12] font-bold text-balance">What's usual for you?</h1>
            <p class="mb-[22px] text-[17px] text-pretty text-muted">This gets your first estimates going. After two cycles, Ebb works from what you've logged instead.</p>
            <div class="flex flex-col gap-3">
                <div class="rounded-3xl bg-white p-5">
                    <div class="text-[17px] font-semibold">Period length</div>
                    <div class="text-muted">First day to last day of bleeding</div>
                    <div class="mt-3.5 flex items-center justify-between">
                        <button aria-label="Shorter period length" class="icon-btn size-[52px] rounded-[26px] bg-soft" @click="form.usual_period = clamp(form.usual_period - 1, 1, 12)"><Icon name="minus" /></button>
                        <div aria-live="polite" class="font-display text-[30px] font-bold">{{ form.usual_period }} <span class="text-lg">days</span></div>
                        <button aria-label="Longer period length" class="icon-btn size-[52px] rounded-[26px] bg-soft" @click="form.usual_period = clamp(form.usual_period + 1, 1, 12)"><Icon name="plus" /></button>
                    </div>
                </div>
                <div class="rounded-3xl bg-white p-5">
                    <div class="text-[17px] font-semibold">Cycle length</div>
                    <div class="text-muted">Start of one period to the start of the next</div>
                    <div class="mt-3.5 flex items-center justify-between">
                        <button aria-label="Shorter cycle length" class="icon-btn size-[52px] rounded-[26px] bg-soft" @click="form.usual_cycle = clamp(form.usual_cycle - 1, 18, 60)"><Icon name="minus" /></button>
                        <div aria-live="polite" class="font-display text-[30px] font-bold">{{ form.usual_cycle }} <span class="text-lg">days</span></div>
                        <button aria-label="Longer cycle length" class="icon-btn size-[52px] rounded-[26px] bg-soft" @click="form.usual_cycle = clamp(form.usual_cycle + 1, 18, 60)"><Icon name="plus" /></button>
                    </div>
                </div>
            </div>
            <div class="min-h-6 flex-1" />
            <button class="btn bg-ink text-white" @click="step = 3">Continue</button>
            <button class="btn mt-1" @click="useTypical">Not sure, use typical lengths</button>
        </template>

        <form v-else class="flex flex-1 flex-col" @submit.prevent="submit">
            <h1 class="mt-3.5 mb-2 font-display text-[32px] leading-[1.12] font-bold text-balance">Keep your log safe</h1>
            <p class="mb-[22px] text-[17px] text-pretty text-muted">Add your email so you can sign in on any device. We'll send a link, so there's no password.</p>
            <label for="email" class="mb-2 font-semibold">Email</label>
            <input id="email" v-model="form.email" type="email" autocomplete="email" required placeholder="you@example.com" class="field" :aria-invalid="!!form.errors.email" />
            <p v-for="(message, key) in form.errors" :key="key" role="alert" class="mt-2 text-[15px] text-danger">{{ message }}</p>
            <p class="mt-4 text-pretty text-muted">You can export or delete everything you've logged at any time in Settings.</p>
            <div class="min-h-6 flex-1" />
            <button type="submit" class="btn bg-ink text-white" :disabled="form.processing">Create account</button>
        </form>
    </div>
</template>
