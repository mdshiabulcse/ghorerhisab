<script setup>
import BottomSheet from '@/Components/gh/BottomSheet.vue';
import ChipGroup from '@/Components/gh/ChipGroup.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import SelectField from '@/Components/gh/SelectField.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { bnRange, ddmm, formatNumber, money, signedMoney } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, Share2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    period: { type: String, required: true },
    from: { type: String, required: true },
    to: { type: String, required: true },
    filters: { type: Object, required: true },
    wallets: { type: Array, required: true },
    contacts: { type: Array, required: true },
    opening: { type: String, required: true },
    closing: { type: String, required: true },
    totalIn: { type: String, required: true },
    totalOut: { type: String, required: true },
    rows: { type: Array, required: true },
});

const periods = [
    { value: 'today', label: 'আজ' },
    { value: 'week', label: 'এই সপ্তাহ' },
    { value: 'month', label: 'এই মাস' },
    { value: 'custom', label: 'তারিখ বাছাই' },
];

const accountId = ref(props.filters.account_id);
const contactId = ref(props.filters.contact_id);
const rangeOpen = ref(false);
const customFrom = ref(props.from);
const customTo = ref(props.to);
const rangeError = ref('');

const query = (overrides = {}) => {
    const q = { period: props.period, account_id: accountId.value, contact_id: contactId.value, ...overrides };
    if (q.period !== 'custom') {
        delete q.from;
        delete q.to;
    } else {
        q.from ??= props.from;
        q.to ??= props.to;
    }
    return Object.fromEntries(Object.entries(q).filter(([, v]) => v !== null && v !== undefined && v !== ''));
};

const visit = (overrides) => router.get(route('statement.index'), query(overrides), { preserveState: true, preserveScroll: true, replace: true });

const periodModel = computed({
    get: () => props.period,
    set: (value) => {
        if (value === 'custom') {
            rangeOpen.value = true;
            return;
        }
        visit({ period: value });
    },
});

const applyRange = () => {
    if (!customFrom.value || !customTo.value || customTo.value < customFrom.value) {
        rangeError.value = 'শেষের তারিখ শুরুর তারিখের পরে হতে হবে।';
        return;
    }
    rangeError.value = '';
    rangeOpen.value = false;
    visit({ period: 'custom', from: customFrom.value, to: customTo.value });
};

watch([accountId, contactId], () => visit());

const pdfUrl = computed(() => route('statement.pdf', query()));
const rangeText = computed(() => bnRange(props.from, props.to));
const running = (value) => (Number(value) < 0 ? `\u2212 ${formatNumber(value)}` : formatNumber(value));

const share = async () => {
    const text = [
        `ঘরের হিসাব · স্টেটমেন্ট (${rangeText.value})`,
        `${bn.labels.opening}: ${money(props.opening)}`,
        `${bn.labels.totalIn}: ${money(props.totalIn)}`,
        `${bn.labels.totalOut}: ${money(props.totalOut)}`,
        `${bn.labels.closing}: ${money(props.closing)}`,
    ].join('\n');

    if (navigator.share) {
        try {
            await navigator.share({ title: 'স্টেটমেন্ট', text });
            return;
        } catch (e) {
            if (e?.name === 'AbortError') return;
        }
    }
    window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, '_blank', 'noopener');
};
</script>

<template>
    <Head title="স্টেটমেন্ট" />

    <MobileLayout active="transactions">
        <div class="flex flex-col gap-3 px-5 pt-4">
            <div class="flex items-center gap-2">
                <h1 class="flex-grow text-xl font-semibold">স্টেটমেন্ট</h1>
                <a
                    :href="pdfUrl"
                    aria-label="PDF ডাউনলোড"
                    class="flex h-11 w-11 items-center justify-center rounded-full border border-surface-border bg-white text-ink"
                >
                    <Download :size="20" :stroke-width="2" aria-hidden="true" />
                </a>
                <button
                    type="button"
                    aria-label="WhatsApp-এ শেয়ার"
                    class="flex h-11 w-11 items-center justify-center rounded-full border border-surface-border bg-white text-ink"
                    @click="share"
                >
                    <Share2 :size="20" :stroke-width="2" aria-hidden="true" />
                </button>
            </div>

            <ChipGroup v-model="periodModel" :options="periods" size="sm" label="সময়কাল" />

            <div class="grid grid-cols-2 gap-2">
                <SelectField id="filter-wallet" v-model="accountId" :options="wallets" :placeholder="bn.labels.allWallets" size="sm" aria-label="ওয়ালেট বাছাই" />
                <SelectField id="filter-contact" v-model="contactId" :options="contacts" :placeholder="bn.labels.allPeople" size="sm" aria-label="ব্যক্তি বাছাই" />
            </div>

            <section class="flex flex-col gap-2.5 rounded-card bg-brand px-4 py-3.5 text-white" aria-label="সারসংক্ষেপ">
                <p class="text-[13px] text-ink-ongreen">{{ rangeText }}</p>
                <dl class="grid grid-cols-2 gap-x-3 gap-y-2">
                    <div>
                        <dt class="text-xs text-ink-ongreen">{{ bn.labels.opening }}</dt>
                        <dd class="text-[17px] font-semibold">{{ money(opening) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-ongreen">{{ bn.labels.closing }}</dt>
                        <dd class="text-[17px] font-bold text-gold">{{ money(closing) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-ongreen">{{ bn.labels.totalIn }}</dt>
                        <dd class="text-[17px] font-semibold">{{ money(totalIn) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-ongreen">{{ bn.labels.totalOut }}</dt>
                        <dd class="text-[17px] font-semibold">{{ money(totalOut) }}</dd>
                    </div>
                </dl>
            </section>

            <div class="overflow-hidden rounded-2xl border border-surface-border bg-white" role="table" aria-label="লেনদেনের তালিকা">
                <div role="row" class="grid grid-cols-[44px_1fr_96px] gap-2 bg-surface-divider px-3 py-2 text-xs font-semibold text-ink-2">
                    <span role="columnheader">তারিখ</span>
                    <span role="columnheader">বিবরণ</span>
                    <span role="columnheader" class="text-right">টাকা / ব্যালেন্স</span>
                </div>
                <Link
                    v-for="row in rows"
                    :key="row.id"
                    role="row"
                    :href="route('transactions.edit', row.id)"
                    class="grid min-h-[46px] grid-cols-[44px_1fr_96px] items-center gap-2 border-t border-surface-divider px-3 py-1"
                >
                    <span role="cell" class="text-[13px] text-ink-muted">{{ ddmm(row.txn_at) }}</span>
                    <span role="cell" class="min-w-0">
                        <span class="block truncate text-sm font-medium">{{ row.title }}</span>
                        <span class="block truncate text-[11px] text-ink-muted">{{ row.wallet }}</span>
                    </span>
                    <span role="cell" class="text-right">
                        <span class="block whitespace-nowrap text-sm font-semibold" :class="row.direction === 'in' ? 'text-in' : 'text-out'">
                            {{ signedMoney(row.amount, row.direction, { currency: false }) }}
                        </span>
                        <span class="block whitespace-nowrap text-[11px] text-ink-muted">{{ running(row.running) }}</span>
                    </span>
                </Link>
                <p v-if="!rows.length" class="border-t border-surface-divider px-3 py-6 text-center text-sm text-ink-muted">{{ bn.empty.period }}</p>
            </div>
        </div>

        <BottomSheet v-model="rangeOpen" title="তারিখ বাছাই">
            <form class="flex flex-col gap-3" @submit.prevent="applyRange">
                <div class="grid grid-cols-2 gap-3">
                    <TextField id="range-from" v-model="customFrom" type="date" label="শুরুর তারিখ" required />
                    <TextField id="range-to" v-model="customTo" type="date" label="শেষের তারিখ" required />
                </div>
                <p v-if="rangeError" class="text-[13px] text-out">{{ rangeError }}</p>
                <PrimaryButton type="submit">{{ bn.actions.show }}</PrimaryButton>
            </form>
        </BottomSheet>
    </MobileLayout>
</template>
