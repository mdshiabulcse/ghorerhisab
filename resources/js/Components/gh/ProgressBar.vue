<script setup>
import { computed } from 'vue';

const props = defineProps({
    value: { type: Number, required: true },
    label: { type: String, default: '' },
    // brand | in | out | gold
    color: { type: String, default: 'brand' },
    // md: 8px (lists) · lg: 10px (card limit)
    size: { type: String, default: 'md' },
});

const width = computed(() => `${Math.min(100, Math.max(0, props.value))}%`);
const fills = { brand: 'bg-brand', in: 'bg-in', out: 'bg-out', gold: 'bg-gold' };
const height = computed(() => (props.size === 'lg' ? 'h-2.5' : 'h-2'));
</script>

<template>
    <div
        role="progressbar"
        :aria-valuenow="Math.round(value)"
        aria-valuemin="0"
        aria-valuemax="100"
        :aria-label="label || undefined"
        class="w-full overflow-hidden rounded bg-surface-divider"
        :class="height"
    >
        <div class="rounded" :class="[height, fills[color] ?? fills.brand]" :style="{ width }" />
    </div>
</template>
