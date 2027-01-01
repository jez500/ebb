<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import Icon from '@/components/Icon.vue';
import Toast from '@/components/Toast.vue';

type Tab = 'today' | 'calendar' | 'insights' | 'settings';

const props = defineProps<{ tab?: Tab; logsHere?: boolean }>();
const emit = defineEmits<{ log: [] }>();

const tabs: { key: Tab; label: string; href: string; icon: 'drop' | 'calendar' | 'chart' | 'sliders' }[] = [
    { key: 'today', label: 'Today', href: '/today', icon: 'drop' },
    { key: 'calendar', label: 'Calendar', href: '/calendar', icon: 'calendar' },
    { key: 'insights', label: 'Insights', href: '/insights', icon: 'chart' },
    { key: 'settings', label: 'Settings', href: '/settings', icon: 'sliders' },
];

function logToday() {
    if (props.logsHere) emit('log');
    else router.visit('/today?log=1');
}
</script>

<template>
    <div class="mx-auto flex min-h-dvh max-w-[480px] flex-col">
        <main class="flex flex-1 flex-col gap-3 px-4 pt-5" :class="tab ? 'pb-safe-26' : 'pb-safe-6'">
            <slot />
        </main>

        <nav
            v-if="tab"
            aria-label="Main"
            class="no-print fixed inset-x-0 bottom-0 z-30 mx-auto grid min-h-20 max-w-[480px] grid-cols-5 items-center border-t border-line bg-white px-2 pt-2 pb-safe-3"
        >
            <template v-for="(t, i) in tabs" :key="t.key">
                <button v-if="i === 2" aria-label="Log today" class="flex size-14 items-center justify-self-center rounded-[28px] bg-ink text-white justify-center" @click="logToday">
                    <Icon name="plus" :size="26" />
                </button>
                <Link
                    :href="t.href"
                    :aria-current="tab === t.key ? 'page' : undefined"
                    class="flex h-[58px] flex-col items-center justify-center gap-0.5 text-[13px] font-semibold"
                    :class="tab === t.key ? 'text-ink' : 'text-nav'"
                >
                    <span class="flex h-[30px] w-[52px] items-center justify-center rounded-[15px]" :class="tab === t.key ? 'bg-soft' : ''">
                        <Icon :name="t.icon" :size="23" />
                    </span>
                    {{ t.label }}
                </Link>
            </template>
        </nav>

        <Toast :raised="!!tab" />
    </div>
</template>
