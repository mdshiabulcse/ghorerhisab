<script setup>
import { CircleAlert, ShieldCheck } from 'lucide-vue-next';

defineProps({
    // info: green tint with shield · gold: due / reminder · danger: red tint
    variant: { type: String, default: 'info' },
});

const styles = {
    info: { box: 'bg-brand-tint', text: 'text-ink-notice', icon: 'text-brand' },
    gold: { box: 'bg-gold-tint border border-gold-border', text: 'text-gold-ink', icon: 'text-gold-ink' },
    danger: { box: 'bg-out-tint', text: 'text-out-ink', icon: 'text-out' },
};
</script>

<template>
    <div class="flex items-start gap-3 rounded-field px-4 py-3.5" :class="styles[variant].box">
        <slot name="icon">
            <ShieldCheck v-if="variant === 'info'" :size="22" :stroke-width="2" class="mt-0.5 shrink-0" :class="styles[variant].icon" aria-hidden="true" />
            <CircleAlert v-else :size="22" :stroke-width="2" class="mt-0.5 shrink-0" :class="styles[variant].icon" aria-hidden="true" />
        </slot>
        <div class="text-[13px] leading-[1.55]" :class="styles[variant].text">
            <slot />
        </div>
    </div>
</template>
