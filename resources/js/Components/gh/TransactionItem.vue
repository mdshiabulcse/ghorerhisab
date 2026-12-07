<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeftRight } from 'lucide-vue-next';
import { computed } from 'vue';
import { initials, money, signedMoney } from '@/lib/format';

const props = defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    amount: { type: [Number, String], required: true },
    // 'in' | 'out' | null (transfer between own wallets)
    direction: { type: String, default: null },
    avatar: { type: String, default: '' },
    href: { type: String, default: '' },
});

const avatarText = computed(() => initials(props.avatar || props.title));
const tone = computed(
    () => ({ in: 'bg-in-tint text-in', out: 'bg-out-tint text-out' })[props.direction] ?? 'bg-brand-tint text-brand',
);
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href || undefined"
        class="flex h-[58px] items-center gap-3 border-b border-surface-divider last:border-b-0"
    >
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-[15px] font-bold" :class="tone" aria-hidden="true">
            <ArrowLeftRight v-if="!direction" :size="18" :stroke-width="2" />
            <template v-else>{{ avatarText }}</template>
        </span>
        <span class="flex min-w-0 flex-grow flex-col">
            <span class="truncate text-[15px] font-medium">{{ title }}</span>
            <span v-if="subtitle" class="truncate text-xs text-ink-muted">{{ subtitle }}</span>
        </span>
        <span class="shrink-0 whitespace-nowrap text-[15px] font-semibold" :class="{ 'text-in': direction === 'in', 'text-out': direction === 'out' }">
            {{ direction ? signedMoney(amount, direction) : money(amount) }}
        </span>
    </component>
</template>
