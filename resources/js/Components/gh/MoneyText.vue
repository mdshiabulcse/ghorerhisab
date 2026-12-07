<script setup>
import { computed } from 'vue';
import { money, signedMoney } from '@/lib/format';

const props = defineProps({
    amount: { type: [Number, String], required: true },
    // 'in' | 'out' | null. In/out always show + / − as well as colour.
    direction: { type: String, default: null },
    size: { type: String, default: 'md' },
    currency: { type: Boolean, default: true },
});

const text = computed(() =>
    props.direction ? signedMoney(props.amount, props.direction, { currency: props.currency }) : money(props.amount),
);

const colour = computed(() => ({ in: 'text-in', out: 'text-out' })[props.direction] ?? '');

const sizes = {
    xs: 'text-[13px] font-semibold',
    sm: 'text-sm font-semibold',
    md: 'text-[15px] font-semibold',
    lg: 'text-[17px] font-semibold',
    xl: 'text-[38px] font-bold leading-[1.15]',
};
</script>

<template>
    <span class="whitespace-nowrap" :class="[colour, sizes[size] ?? sizes.md]">{{ text }}</span>
</template>
