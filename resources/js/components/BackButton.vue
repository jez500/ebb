<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';

defineProps<{ href?: string }>();
const emit = defineEmits<{ back: [] }>();
</script>

<template>
    <Link v-if="href" :href="href" aria-label="Back" class="icon-btn -ml-2.5">
        <Icon name="back" />
    </Link>
    <button v-else type="button" aria-label="Back" class="icon-btn -ml-2.5" @click="emit('back')">
        <Icon name="back" />
    </button>
</template>
