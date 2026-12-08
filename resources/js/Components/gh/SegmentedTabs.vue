<script setup>
const model = defineModel({ type: String, required: true });

defineProps({
    // [{ value, label, accent: 'in' | 'out' | 'brand' }]
    options: { type: Array, required: true },
    label: { type: String, default: '' },
    // md: 44px / 15px (entry screen) · sm: 44px / 14px (loans screen)
    size: { type: String, default: 'md' },
});

const accents = {
    in: 'bg-in text-white',
    out: 'bg-out text-white',
    brand: 'bg-brand text-white',
};

const columns = { 2: 'grid-cols-2', 3: 'grid-cols-3', 4: 'grid-cols-4' };
</script>

<template>
    <div role="tablist" :aria-label="label || undefined" class="grid gap-1 rounded-field bg-surface-segment p-1" :class="columns[options.length]">
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            role="tab"
            :aria-selected="model === option.value"
            class="min-w-0 truncate rounded-[11px] px-1 font-semibold transition"
            :class="[
                size === 'sm' ? 'h-11 text-[13px] sm:text-sm' : 'h-11 text-[13px] sm:text-[15px]',
                model === option.value ? accents[option.accent ?? 'brand'] : 'bg-transparent text-ink-2',
            ]"
            @click="model = option.value"
        >
            {{ option.label }}
        </button>
    </div>
</template>
