<script setup>
import { ref } from 'vue';

defineOptions({ inheritAttrs: false });

const model = defineModel({ type: [String, Number, null], default: '' });

defineProps({
    id: { type: String, required: true },
    label: { type: String, default: '' },
    type: { type: String, default: 'text' },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    // lg: 52px / 17px (login) · md: 48px / 15px (forms)
    size: { type: String, default: 'md' },
});

const input = ref(null);
defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <div class="flex flex-col" :class="size === 'lg' ? 'gap-1.5' : 'gap-1'">
        <label v-if="label" :for="id" class="font-medium text-ink-2" :class="size === 'lg' ? 'text-sm' : 'text-[13px]'">{{ label }}</label>
        <input
            :id="id"
            ref="input"
            v-model="model"
            :type="type"
            v-bind="$attrs"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? `${id}-error` : undefined"
            class="w-full border bg-white text-ink placeholder:text-ink-muted/70 focus:border-brand focus:ring-brand"
            :class="[
                size === 'lg' ? 'h-[52px] rounded-field px-4 text-[17px]' : 'h-12 rounded-xl px-3 text-[15px]',
                error ? 'border-out' : 'border-surface-input',
            ]"
        />
        <p v-if="hint && !error" class="text-xs text-ink-muted">{{ hint }}</p>
        <p v-if="error" :id="`${id}-error`" class="text-[13px] text-out">{{ error }}</p>
    </div>
</template>
