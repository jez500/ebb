<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { FILL } from '@/lib/bars';

// A sample cycle: a period, quiet days, the fertile window, then the next period's likely days.
const art = [2, 4, 5, 4, 3, 1, 0, 0, 0, 0, 0, 6, 6, 6, 6, 6, 6, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 7, 7, 7, 7, 7].map((a) => {
    if (a === 7) return { height: 90, background: 'transparent', border: '#F4698A' };
    if (a === 6) return { height: 54, background: '#559FE6', border: 'transparent' };
    if (a) return { height: Math.round(2.1 * FILL[a]), background: '#F4698A', border: 'transparent' };
    return { height: 24, background: '#4A5578', border: 'transparent' };
});
</script>

<template>
    <Head title="Know where you are in your cycle" />
    <div class="min-h-dvh bg-ink">
        <div class="mx-auto flex min-h-dvh max-w-[480px] flex-col px-6 pt-10 pb-safe-7 text-white">
            <div class="font-display text-[28px] font-bold">Ebb</div>
            <div aria-hidden="true" class="flex min-h-[220px] flex-1 items-end gap-[3px] pb-9">
                <div v-for="(b, i) in art" :key="i" class="flex-1 rounded-md border-[1.5px]" :style="{ height: `${b.height}px`, background: b.background, borderColor: b.border }" />
            </div>
            <h1 class="font-display text-[40px] leading-[1.08] font-bold text-balance">Know where you are in your cycle</h1>
            <p class="mt-3.5 mb-7 text-[17px] text-pretty text-[#C9D1E6]">Log your period in a couple of taps, and see when the next one is likely.</p>
            <Link href="/start" class="btn bg-white text-ink">Get started</Link>
            <Link href="/sign-in" class="btn mt-1 text-white">I already have an account</Link>
        </div>
    </div>
</template>
