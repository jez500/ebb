<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{ token: string; valid: boolean }>();
const form = useForm({});
</script>

<template>
    <Head title="Sign in" />
    <div class="mx-auto flex min-h-dvh max-w-[480px] flex-col px-5 pt-[60px] pb-safe-6">
        <div class="font-display text-[28px] font-bold">Ebb</div>
        <template v-if="valid">
            <h1 class="mt-10 mb-2 font-display text-[32px] leading-[1.12] font-bold text-balance">Sign in to Ebb</h1>
            <p class="text-[17px] text-pretty text-muted">Tap the button to finish signing in on this device.</p>
            <div class="flex-1" />
            <button class="btn bg-ink text-white" :disabled="form.processing" @click="form.post(`/sign-in/${props.token}`)">Continue to Ebb</button>
        </template>
        <template v-else>
            <h1 class="mt-10 mb-2 font-display text-[32px] leading-[1.12] font-bold text-balance">This link has expired</h1>
            <p class="text-[17px] text-pretty text-muted">Each link works once, for 15 minutes. Ask for a new one and use the latest email.</p>
            <div class="flex-1" />
            <Link href="/sign-in" class="btn bg-ink text-white">Email me a new link</Link>
        </template>
    </div>
</template>
