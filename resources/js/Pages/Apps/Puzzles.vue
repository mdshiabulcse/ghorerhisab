<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { toBn } from '@/lib/format';
import { pushToast } from '@/lib/toast';
import { Head } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

const SYMBOLS = ['ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ', 'ছ', 'জ', 'ঝ', 'ঞ', 'ট', 'ঠ'];

const levels = [
    { level: 1, pairs: 2, label: 'লেভেল ১' },
    { level: 2, pairs: 3, label: 'লেভেল ২' },
    { level: 3, pairs: 4, label: 'লেভেল ৩' },
    { level: 4, pairs: 6, label: 'লেভেল ৪' },
    { level: 5, pairs: 8, label: 'লেভেল ৫' },
];

const level = ref(1);
const cards = ref([]);
const firstId = ref(null);
const secondId = ref(null);
const lock = ref(false);
const moves = ref(0);
const won = ref(false);

const meta = computed(() => levels.find((l) => l.level === level.value) ?? levels[0]);
const cols = computed(() => (meta.value.pairs <= 3 ? 2 : 4));

function shuffle(list) {
    const a = [...list];
    for (let i = a.length - 1; i > 0; i -= 1) {
        const j = Math.floor(Math.random() * (i + 1));
        [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
}

function start(nextLevel = 1) {
    const lvl = Number(nextLevel) || 1;
    level.value = lvl;
    const pairs = levels.find((l) => l.level === lvl)?.pairs ?? 2;
    const picked = SYMBOLS.slice(0, pairs);
    cards.value = shuffle(
        picked.flatMap((symbol, i) => [
            { id: `c-${lvl}-${i}-a-${Math.random().toString(36).slice(2, 7)}`, symbol, matched: false },
            { id: `c-${lvl}-${i}-b-${Math.random().toString(36).slice(2, 7)}`, symbol, matched: false },
        ]),
    );
    firstId.value = null;
    secondId.value = null;
    lock.value = false;
    moves.value = 0;
    won.value = false;
}

function isOpen(card) {
    return card.matched || card.id === firstId.value || card.id === secondId.value;
}

function flip(cardId) {
    if (lock.value || won.value) return;

    const card = cards.value.find((c) => c.id === cardId);
    if (!card || card.matched) return;
    if (cardId === firstId.value || cardId === secondId.value) return;

    if (firstId.value === null) {
        firstId.value = cardId;
        return;
    }

    secondId.value = cardId;
    moves.value += 1;
    lock.value = true;

    const a = cards.value.find((c) => c.id === firstId.value);
    const b = cards.value.find((c) => c.id === secondId.value);

    if (a && b && a.symbol === b.symbol) {
        cards.value = cards.value.map((c) =>
            c.id === a.id || c.id === b.id ? { ...c, matched: true } : c,
        );
        firstId.value = null;
        secondId.value = null;
        lock.value = false;

        if (cards.value.every((c) => c.matched)) {
            won.value = true;
            pushToast('success', `লেভেল ${toBn(level.value)} সম্পন্ন!`);
        }
        return;
    }

    window.setTimeout(() => {
        firstId.value = null;
        secondId.value = null;
        lock.value = false;
    }, 700);
}

function replay() {
    start(level.value);
}

function goNext() {
    start(Math.min(5, level.value + 1));
}

onMounted(() => start(1));
</script>

<template>
    <Head title="পাজল গেম" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-4 px-5 pt-4 pb-10">
            <AppHeader title="মেমোরি পাজল" :back="route('apps.index')" />
            <p class="text-[13px] text-ink-muted">দুইটা একই অক্ষর মিলান। ৫টা লেভেল আছে।</p>

            <div class="flex flex-wrap gap-2">
                <button
                    v-for="l in levels"
                    :key="l.level"
                    type="button"
                    class="min-h-9 rounded-full border px-3 py-1.5 text-[12px] font-semibold"
                    :class="level === l.level ? 'border-brand bg-brand text-white' : 'border-surface-border bg-white text-ink'"
                    @click="start(l.level)"
                >
                    {{ l.label }}
                </button>
            </div>

            <div class="flex items-center justify-between text-[13px] text-ink-muted">
                <span>{{ meta.label }} · {{ toBn(meta.pairs) }} জোড়া</span>
                <span>চাল: {{ toBn(moves) }}</span>
            </div>

            <div
                class="grid gap-2"
                :style="{ gridTemplateColumns: `repeat(${cols}, minmax(0, 1fr))` }"
            >
                <button
                    v-for="card in cards"
                    :key="card.id"
                    type="button"
                    class="flex min-h-[72px] items-center justify-center rounded-2xl border-2 text-[26px] font-bold transition active:scale-[0.98]"
                    :class="
                        isOpen(card)
                            ? card.matched
                                ? 'border-in bg-in-tint text-in'
                                : 'border-brand bg-brand-tint text-brand'
                            : 'border-surface-border bg-white text-brand'
                    "
                    :aria-label="isOpen(card) ? card.symbol : 'বন্ধ কার্ড'"
                    @click.prevent="flip(card.id)"
                >
                    {{ isOpen(card) ? card.symbol : '?' }}
                </button>
            </div>

            <p v-if="!cards.length" class="text-center text-sm text-ink-muted">লোড হচ্ছে…</p>

            <div v-if="won" class="rounded-2xl border border-brand/20 bg-brand-tint p-4 text-center">
                <p class="font-semibold text-brand">দারুণ! সব মিলিয়ে ফেলেছেন।</p>
                <div class="mt-3 flex gap-2">
                    <PrimaryButton type="button" size="md" variant="outline-brand" @click="replay">আবার</PrimaryButton>
                    <PrimaryButton v-if="level < 5" type="button" size="md" @click="goNext">পরের লেভেল</PrimaryButton>
                </div>
            </div>
        </div>
    </MobileLayout>
</template>
