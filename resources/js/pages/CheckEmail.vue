<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import BackButton from '@/components/BackButton.vue';

defineProps<{ email: string }>();
</script>

<template>
    <Head title="Check your email" />
    <div class="mx-auto flex min-h-dvh max-w-[480px] flex-col px-5 pt-4 pb-safe-6">
        <BackButton href="/sign-in" />
        <h1 class="mt-3.5 mb-2 font-display text-[32px] leading-[1.12] font-bold text-balance">Check your email</h1>
        <p class="mb-4 text-[17px] text-pretty text-muted">
            If <strong class="font-semibold text-ink">{{ email }}</strong> has an Ebb account, a sign-in link is on its way. The link works once, for the next 15 minutes.
        </p>
        <p class="text-pretty text-muted">Nothing there after a few minutes? Check your spam folder. If you haven't set up Ebb with this address yet, get started to create your account.</p>
        <div class="flex-1" />
        <Link href="/start" class="btn bg-ink text-white">Get started</Link>
        <Link href="/sign-in" class="btn mt-1">Use a different email</Link>
    </div>
</template>
