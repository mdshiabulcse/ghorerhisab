<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const display = ref('0');
const prev = ref(null);
const op = ref(null);
const fresh = ref(true);

const shown = computed(() => display.value);

function input(digit) {
    if (fresh.value || display.value === '0') {
        display.value = digit === '.' ? '0.' : digit;
        fresh.value = false;
        return;
    }
    if (digit === '.' && display.value.includes('.')) return;
    if (display.value.replace('.', '').length >= 12) return;
    display.value += digit;
}

function setOp(next) {
    const current = Number(display.value);
    if (prev.value !== null && op.value && !fresh.value) {
        display.value = String(calc(prev.value, current, op.value));
    }
    prev.value = Number(display.value);
    op.value = next;
    fresh.value = true;
}

function calc(a, b, operator) {
    switch (operator) {
        case '+':
            return round(a + b);
        case '-':
            return round(a - b);
        case '×':
            return round(a * b);
        case '÷':
            return b === 0 ? 0 : round(a / b);
        default:
            return b;
    }
}

function round(n) {
    return Math.round(n * 1e8) / 1e8;
}

function equals() {
    if (prev.value === null || !op.value) return;
    display.value = String(calc(prev.value, Number(display.value), op.value));
    prev.value = null;
    op.value = null;
    fresh.value = true;
}

function clearAll() {
    display.value = '0';
    prev.value = null;
    op.value = null;
    fresh.value = true;
}

function backspace() {
    if (fresh.value) return;
    display.value = display.value.length <= 1 ? '0' : display.value.slice(0, -1);
}

const keys = [
    ['C', '⌫', '÷', '×'],
    ['7', '8', '9', '-'],
    ['4', '5', '6', '+'],
    ['1', '2', '3', '='],
    ['0', '.', '', ''],
];

function press(key) {
    if (key === 'C') return clearAll();
    if (key === '⌫') return backspace();
    if (key === '=') return equals();
    if (['+', '-', '×', '÷'].includes(key)) return setOp(key);
    if (key) input(key);
}
</script>

<template>
    <Head title="ক্যালকুলেটর" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-4 px-5 pt-4">
            <AppHeader title="ক্যালকুলেটর" :back="route('apps.index')" />

            <div class="rounded-2xl border border-surface-border bg-white px-4 py-5 text-right">
                <p class="truncate text-[34px] font-bold tabular-nums text-ink">{{ shown }}</p>
                <p v-if="op" class="mt-1 text-[13px] text-ink-muted">{{ prev }} {{ op }}</p>
            </div>

            <div class="grid grid-cols-4 gap-2">
                <template v-for="(row, ri) in keys" :key="ri">
                    <button
                        v-for="(key, ki) in row"
                        :key="`${ri}-${ki}`"
                        type="button"
                        class="flex h-14 items-center justify-center rounded-2xl text-[18px] font-semibold disabled:opacity-0"
                        :disabled="!key"
                        :class="
                            ['+', '-', '×', '÷', '='].includes(key)
                                ? 'bg-brand text-white'
                                : key === 'C' || key === '⌫'
                                  ? 'bg-gold-soft text-gold-ink'
                                  : 'bg-white text-ink border border-surface-border'
                        "
                        @click="press(key)"
                    >
                        {{ key }}
                    </button>
                </template>
            </div>
        </div>
    </MobileLayout>
</template>
