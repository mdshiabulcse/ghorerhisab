<script setup>
import { money } from '@/lib/format';

defineProps({
    label: { type: String, required: true },
    amount: { type: [Number, String], required: true },
    // green: on the green header · out: দিয়েছি · in: পেয়েছি · white: plain card
    variant: { type: String, default: 'green' },
});

const styles = {
    green: { box: 'bg-brand-soft rounded-field px-3 py-2.5', label: 'text-xs text-ink-ongreen', value: 'text-lg font-semibold text-white' },
    out: { box: 'bg-out-tint rounded-xl px-3 py-2', label: 'text-xs text-out-deep', value: 'text-[17px] font-semibold text-out-ink' },
    in: { box: 'bg-in-tint rounded-xl px-3 py-2', label: 'text-xs text-in-deep', value: 'text-[17px] font-semibold text-in' },
    white: { box: 'bg-white border border-surface-border rounded-field px-3 py-2.5', label: 'text-xs text-ink-muted', value: 'text-[17px] font-semibold' },
};
</script>

<template>
    <div class="min-w-0" :class="styles[variant].box">
        <p :class="styles[variant].label">{{ label }}</p>
        <p class="truncate" :class="styles[variant].value">{{ money(amount) }}</p>
    </div>
</template>
