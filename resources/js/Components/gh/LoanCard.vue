<script setup>
import ProgressBar from '@/Components/gh/ProgressBar.vue';
import { initials, toBn } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    // Prepared by LoanService::present()
    loan: { type: Object, required: true },
});

defineEmits(['pay']);

const tones = {
    out: { badge: 'bg-out-tint text-out-ink', pill: 'bg-out-tint text-out-ink', button: 'bg-out text-white', bar: 'out' },
    in: { badge: 'bg-in-tint text-in-deep', pill: 'bg-in-tint text-in-deep', button: 'bg-in text-white', bar: 'in' },
    brand: { badge: 'bg-gold-soft text-gold-ink', pill: 'bg-in-tint text-in-deep', button: 'bg-brand text-white', bar: 'brand' },
    gold: { pill: 'bg-gold-soft text-gold-ink' },
};

const accent = computed(() => tones[props.loan.accent] ?? tones.brand);
const pill = computed(() => tones[props.loan.status.tone]?.pill ?? tones.brand.pill);
const badge = computed(() => props.loan.badge ?? initials(props.loan.badge_name));
</script>

<template>
    <article class="flex flex-col gap-2.5 rounded-card border border-surface-border bg-white px-4 py-3.5" :class="{ 'opacity-70': loan.finished }">
        <div class="flex items-center gap-3">
            <span class="flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-xl text-[15px] font-bold" :class="accent.badge" aria-hidden="true">
                {{ badge }}
            </span>
            <Link :href="route('loans.edit', loan.id)" class="min-w-0 flex-grow" :aria-label="`${loan.title} — সম্পাদনা`">
                <h3 class="truncate text-base font-semibold">{{ loan.title }}</h3>
                <p class="truncate text-xs text-ink-muted">{{ loan.sub }}</p>
            </Link>
            <span class="shrink-0 rounded-[10px] px-2.5 py-1 text-xs font-semibold" :class="pill">{{ loan.status.label }}</span>
        </div>

        <div class="flex flex-col gap-1">
            <div class="flex justify-between gap-2 text-[13px]">
                <span class="text-ink-2">{{ loan.progress.label }}</span>
                <span class="font-semibold">{{ toBn(loan.progress.percent) }}%</span>
            </div>
            <ProgressBar :value="loan.progress.percent" :color="accent.bar" :label="loan.progress.label" />
        </div>

        <dl class="grid grid-cols-2 gap-2">
            <div v-for="cell in loan.cells" :key="cell.label" class="min-w-0">
                <dt class="truncate text-xs text-ink-muted">{{ cell.label }}</dt>
                <dd class="truncate text-[15px] font-semibold">{{ cell.value }}</dd>
            </div>
        </dl>

        <button
            v-if="!loan.finished"
            type="button"
            class="h-11 rounded-xl text-[15px] font-semibold transition hover:brightness-95"
            :class="accent.button"
            @click="$emit('pay', loan)"
        >
            {{ loan.action }}
        </button>
    </article>
</template>
