<script setup>
import { Link } from '@inertiajs/vue3';
import { money } from '@/lib/format';

defineProps({
    name: { type: String, required: true },
    amount: { type: [Number, String], required: true },
    href: { type: String, default: '' },
});
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href || undefined"
        class="min-w-0 rounded-field border border-surface-border bg-white px-3 py-2.5"
    >
        <p class="truncate text-[13px] text-ink-muted">{{ name }}</p>
        <p class="truncate text-base font-semibold">{{ money(amount) }}</p>
    </component>
</template>
