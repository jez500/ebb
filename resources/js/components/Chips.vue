<script setup lang="ts">
withDefaults(defineProps<{ options: string[]; selected: string[]; partial?: string[] }>(), { partial: () => [] });
const emit = defineEmits<{ toggle: [value: string] }>();
</script>

<template>
    <div class="flex flex-wrap gap-2">
        <button
            v-for="option in options"
            :key="option"
            type="button"
            :aria-pressed="selected.includes(option) ? true : partial.includes(option) ? 'mixed' : false"
            class="h-11 rounded-[22px] px-4 font-medium"
            :class="
                selected.includes(option)
                    ? 'bg-ink text-white shadow-[inset_0_0_0_1.5px_var(--color-ink)]'
                    : partial.includes(option)
                      ? 'border-[1.5px] border-dashed border-ink bg-white text-ink'
                      : 'bg-white text-ink shadow-[inset_0_0_0_1.5px_var(--color-chip)]'
            "
            @click="emit('toggle', option)"
        >
            {{ option }}<span v-if="partial.includes(option) && !selected.includes(option)" class="sr-only">, some days</span>
        </button>
    </div>
</template>
