<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import BackButton from '@/components/BackButton.vue';

const form = useForm({ email: '' });
</script>

<template>
    <Head title="Sign in" />
    <form class="mx-auto flex min-h-dvh max-w-[480px] flex-col px-5 pt-4 pb-safe-6" @submit.prevent="form.post('/sign-in')">
        <BackButton href="/" />
        <h1 class="mt-3.5 mb-2 font-display text-[32px] leading-[1.12] font-bold text-balance">Welcome back</h1>
        <p class="mb-[22px] text-[17px] text-pretty text-muted">We'll email you a link to sign in. There's no password to remember.</p>
        <label for="email" class="mb-2 font-semibold">Email</label>
        <input id="email" v-model="form.email" type="email" autocomplete="email" required placeholder="you@example.com" class="field" :aria-invalid="!!form.errors.email" aria-describedby="email-error" />
        <p v-if="form.errors.email" id="email-error" role="alert" class="mt-2 text-[15px] text-danger">{{ form.errors.email }}</p>
        <div class="min-h-6 flex-1" />
        <button type="submit" class="btn bg-ink text-white" :disabled="form.processing">Email me a link</button>
        <Link href="/start" class="btn mt-1">New to Ebb? Get started</Link>
    </form>
</template>
