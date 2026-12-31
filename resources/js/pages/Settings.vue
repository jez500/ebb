<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Sheet from '@/components/Sheet.vue';
import Toggle from '@/components/Toggle.vue';
import AppShell from '@/layouts/AppShell.vue';

type Key = 'remind_period' | 'remind_daily' | 'discreet' | 'show_fertile';

const props = defineProps<{ email: string; settings: Record<Key, boolean> }>();

const confirmDelete = ref(false);
const picker = ref<HTMLInputElement | null>(null);
const importForm = useForm<{ file: File | null }>({ file: null });

function importFile(event: Event) {
    const input = event.target as HTMLInputElement;
    importForm.file = input.files?.[0] ?? null;
    // Clearing the input lets someone pick the same file again after they correct it.
    input.value = '';
    if (importForm.file) importForm.post('/settings/import', { preserveScroll: true });
}

function flip(key: Key) {
    router.patch('/settings', { [key]: !props.settings[key] }, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <Head title="Settings" />
    <AppShell tab="settings">
        <h1 class="px-1 py-1.5 font-display text-[28px] leading-tight font-bold">Settings</h1>

        <section class="card pb-2">
            <h2 class="mb-1 text-[17px] font-bold">Reminders</h2>
            <Toggle label="Period coming up" description="2 days before it’s expected" :on="settings.remind_period" @flip="flip('remind_period')" />
            <Toggle label="Daily log" description="Every evening at 8 pm" :on="settings.remind_daily" @flip="flip('remind_daily')" />
            <Toggle
                label="Discreet wording"
                :description="settings.discreet ? 'Shows “You have a reminder”' : 'Shows “Period likely in 2 days”'"
                :on="settings.discreet"
                @flip="flip('discreet')"
            />
        </section>

        <section class="card pb-2">
            <h2 class="mb-1 text-[17px] font-bold">Show in the app</h2>
            <Toggle label="Fertile window" description="An estimate. Don’t rely on it as contraception." :on="settings.show_fertile" @flip="flip('show_fertile')" />
        </section>

        <section class="card">
            <h2 class="mb-0.5 text-[17px] font-bold">Your data</h2>
            <p class="mb-3.5 text-muted">It's yours. Take a copy as a CSV file, bring one back, or remove everything. An import only adds what is missing. It doesn't change what you've already logged.</p>
            <div class="flex flex-col gap-2">
                <a href="/settings/export" download class="btn bg-soft text-ink">Export to CSV</a>
                <input ref="picker" type="file" accept=".csv,text/csv" class="hidden" aria-label="CSV file to import" @change="importFile" />
                <button class="btn bg-soft text-ink" :disabled="importForm.processing" @click="picker?.click()">
                    {{ importForm.processing ? 'Importing…' : 'Import from CSV' }}
                </button>
                <p v-if="importForm.errors.file" role="alert" class="text-[15px] text-danger">{{ importForm.errors.file }} Nothing was imported.</p>
                <button class="btn text-danger" @click="confirmDelete = true">Delete everything</button>
            </div>
        </section>

        <button class="btn" @click="router.delete('/session')">Sign out</button>
        <p class="text-center text-sm text-muted">Signed in as {{ email }}</p>
    </AppShell>

    <Sheet v-if="confirmDelete" label="Delete everything" @close="confirmDelete = false">
        <h2 class="mb-0.5 font-display text-[26px] leading-tight font-bold">Delete everything?</h2>
        <p class="mb-[18px] text-muted">This removes your account and every period, symptom and note you've logged. It can't be undone.</p>
        <button class="btn bg-rose text-white" @click="router.delete('/account')">Delete everything</button>
        <button class="btn mt-1" data-autofocus @click="confirmDelete = false">Keep my data</button>
    </Sheet>
</template>
