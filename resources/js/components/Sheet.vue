<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import Icon from './Icon.vue';

defineProps<{ label: string; full?: boolean }>();
const emit = defineEmits<{ close: [] }>();

const panel = ref<HTMLElement>();
let returnFocus: HTMLElement | null = null;

function onKey(event: KeyboardEvent) {
    if (event.key === 'Escape') emit('close');
}

onMounted(async () => {
    returnFocus = document.activeElement as HTMLElement | null;
    document.addEventListener('keydown', onKey);
    document.body.style.overflow = 'hidden';
    await nextTick();
    panel.value?.querySelector<HTMLElement>('[data-autofocus], button, input, textarea')?.focus();
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKey);
    document.body.style.overflow = '';
    returnFocus?.focus();
});

</script>

<template>
    <Teleport to="body">
        <div role="dialog" aria-modal="true" :aria-label="label" class="fixed inset-0 z-40 flex justify-center">
            <div v-if="full" ref="panel" class="flex h-dvh w-full max-w-[480px] flex-col bg-page">
                <slot />
            </div>
            <div v-else class="relative flex h-dvh w-full max-w-[480px] flex-col justify-end">
                <button aria-label="Close" tabindex="-1" class="absolute inset-0 bg-ink/55" @click="emit('close')" />
                <div ref="panel" class="relative max-h-[92dvh] overflow-y-auto rounded-t-[28px] bg-white px-5 pt-[26px] pb-safe-6">
                    <button aria-label="Close" class="icon-btn absolute top-[18px] right-3" @click="emit('close')">
                        <Icon name="close" />
                    </button>
                    <slot />
                </div>
            </div>
        </div>
    </Teleport>
</template>
