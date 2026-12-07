<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';
import bn from '@/lang/bn';

defineProps({
    title: { type: String, required: true },
    // URL of the back button; no button when empty.
    back: { type: String, default: '' },
});
</script>

<template>
    <div class="flex items-center gap-2">
        <Link
            v-if="back"
            :href="back"
            :aria-label="bn.actions.back"
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-surface-border bg-white text-ink"
        >
            <ChevronLeft :size="20" :stroke-width="2.2" aria-hidden="true" />
        </Link>
        <h1 class="min-w-0 flex-grow truncate text-xl font-semibold">{{ title }}</h1>
        <slot name="right" />
    </div>
</template>
