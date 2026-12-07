<script setup>
defineOptions({ inheritAttrs: false });

const model = defineModel({ type: [String, Number, null], default: null });

defineProps({
    id: { type: String, required: true },
    label: { type: String, default: '' },
    // [{ value, label }]
    options: { type: Array, required: true },
    placeholder: { type: String, default: '' },
    error: { type: String, default: '' },
    // md: 48px (forms) · sm: 44px (statement filters, label hidden)
    size: { type: String, default: 'md' },
});
</script>

<template>
    <div class="flex min-w-0 flex-col gap-1">
        <label v-if="label" :for="id" class="text-[13px] font-medium text-ink-2">{{ label }}</label>
        <select
            :id="id"
            v-model="model"
            v-bind="$attrs"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? `${id}-error` : undefined"
            class="w-full min-w-0 truncate border bg-white pl-2.5 pr-8 text-ink focus:border-brand focus:ring-brand"
            :class="[
                size === 'sm' ? 'h-11 rounded-[10px] text-sm' : 'h-12 rounded-xl text-[15px]',
                error ? 'border-out' : 'border-surface-input',
            ]"
        >
            <option v-if="placeholder" :value="null">{{ placeholder }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
        <p v-if="error" :id="`${id}-error`" class="text-[13px] text-out">{{ error }}</p>
    </div>
</template>
