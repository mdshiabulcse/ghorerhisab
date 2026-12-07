<script setup>
const model = defineModel({ type: [String, Number, null], default: null });

defineProps({
    // [{ value, label }]
    options: { type: Array, required: true },
    accent: { type: String, default: 'brand' },
    // md: 38px chips (entry screen) · sm: 36px (statement periods) · xs: 34px (filters)
    size: { type: String, default: 'md' },
    label: { type: String, default: '' },
});

const selected = {
    brand: 'border-brand bg-brand text-white',
    in: 'border-in bg-in text-white',
    out: 'border-out bg-out text-white',
};

const sizes = {
    md: 'h-[38px] border-[1.5px] px-3.5 font-medium',
    sm: 'h-9 border px-3.5 font-medium',
    xs: 'h-[34px] border px-3.5',
};
</script>

<template>
    <div role="group" :aria-label="label || undefined" class="flex flex-wrap gap-2">
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            :aria-pressed="model === option.value"
            class="relative whitespace-nowrap rounded-full text-sm transition after:absolute after:inset-x-0 after:-inset-y-[5px] after:content-['']"
            :class="[sizes[size], model === option.value ? selected[accent] : 'border-surface-input bg-white text-ink']"
            @click="model = option.value"
        >
            {{ option.label }}
        </button>
    </div>
</template>
