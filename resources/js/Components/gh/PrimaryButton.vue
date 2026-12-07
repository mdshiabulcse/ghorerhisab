<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    // brand | in | out | outline-brand | outline-in | outline-out | ghost
    variant: { type: String, default: 'brand' },
    href: { type: String, default: '' },
    type: { type: String, default: 'button' },
    disabled: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    // lg: 54px / 17px · md: 48px / 15px
    size: { type: String, default: 'lg' },
});

const variants = {
    brand: 'bg-brand text-white hover:bg-brand-dark',
    in: 'bg-in text-white hover:brightness-95',
    out: 'bg-out text-white hover:brightness-95',
    'outline-brand': 'border-[1.5px] border-brand bg-white text-brand',
    'outline-in': 'border-[1.5px] border-in bg-white text-in',
    'outline-out': 'border-[1.5px] border-out bg-white text-out',
    ghost: 'border border-surface-border bg-white text-ink',
};

const isOutline = computed(() => props.variant.startsWith('outline'));
const sizeClass = computed(() =>
    props.size === 'md' ? 'h-12 text-[15px]' : isOutline.value ? 'h-btn text-[15px]' : 'h-btn text-[17px]',
);
</script>

<template>
    <component
        :is="href ? Link : 'button'"
        :href="href || undefined"
        :type="href ? undefined : type"
        :disabled="href ? undefined : disabled || loading"
        :aria-busy="loading ? 'true' : undefined"
        class="flex w-full items-center justify-center gap-2 rounded-field px-3 font-semibold transition disabled:opacity-60"
        :class="[variants[variant] ?? variants.brand, sizeClass]"
    >
        <slot />
    </component>
</template>
