<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, ref, watch } from 'vue';
import type { Toast } from '@/types';

defineProps<{ raised: boolean }>();

const page = usePage();
const toast = ref<Toast | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;

function show(next: Toast | undefined) {
    if (!next) return;
    clearTimeout(timer);
    toast.value = next;
    timer = setTimeout(() => (toast.value = null), 5000);
}

watch(() => page.flash.toast, show, { immediate: true });
const stop = router.on('flash', (event) => show(event.detail.flash.toast));

onBeforeUnmount(() => {
    clearTimeout(timer);
    stop();
});

function undo() {
    clearTimeout(timer);
    toast.value = null;
    router.post('/undo', {}, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <div role="status" class="pointer-events-none fixed inset-x-0 z-50 mx-auto max-w-[480px] px-4" :style="{ bottom: `calc(${raised ? 96 : 24}px + env(safe-area-inset-bottom))` }">
        <div
            v-if="toast"
            class="pointer-events-auto flex min-h-[52px] items-center gap-2 rounded-2xl bg-ink py-1 pr-1.5 pl-[18px] text-white shadow-[0_0_0_1.5px_var(--color-page),0_8px_24px_rgba(27,35,64,0.28)]"
        >
            <span class="flex-1 py-2 font-medium">{{ toast.message }}</span>
            <button v-if="toast.undo" class="h-11 px-3.5 font-bold text-white underline underline-offset-[3px]" @click="undo">Undo</button>
        </div>
    </div>
</template>
