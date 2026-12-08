<script setup>
import BottomSheet from '@/Components/gh/BottomSheet.vue';
import ChipGroup from '@/Components/gh/ChipGroup.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import SelectField from '@/Components/gh/SelectField.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { bnRange, ddmm, formatNumber, money, signedMoney } from '@/lib/format';
import { downloadElementAsPdf } from '@/lib/statementPdf';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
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

const page = usePage();
const userName = computed(() => page.props.auth?.user?.name ?? '');
const bookName = computed(() => page.props.currentBook?.name ?? '');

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
const pdfBusy = ref(false);
const pdfSheet = ref(null);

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

const rangeText = computed(() => bnRange(props.from, props.to));
const running = (value) => (Number(value) < 0 ? `\u2212 ${formatNumber(value)}` : formatNumber(value));
const filterWallet = computed(() => props.wallets.find((w) => w.value === accountId.value)?.label ?? '');
const filterContact = computed(() => props.contacts.find((c) => c.value === contactId.value)?.label ?? '');

const downloadPdf = async () => {
    if (pdfBusy.value || !pdfSheet.value) return;
    pdfBusy.value = true;
    try {
        await downloadElementAsPdf(pdfSheet.value, `statement-${props.from}-${props.to}.pdf`);
    } catch (e) {
        window.alert('PDF তৈরি করা যায়নি। আবার চেষ্টা করুন।');
        console.error(e);
    } finally {
        pdfBusy.value = false;
    }
};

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
        <div class="flex min-w-0 flex-col gap-3 overflow-x-hidden px-4 pt-4 sm:px-5">
            <div class="flex min-w-0 items-center gap-2">
                <h1 class="min-w-0 flex-grow truncate text-xl font-semibold">স্টেটমেন্ট</h1>
                <button
                    type="button"
                    aria-label="PDF ডাউনলোড"
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-surface-border bg-white text-ink disabled:opacity-50"
                    :disabled="pdfBusy"
                    @click="downloadPdf"
                >
                    <Download :size="20" :stroke-width="2" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    aria-label="WhatsApp-এ শেয়ার"
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-surface-border bg-white text-ink"
                    @click="share"
                >
                    <Share2 :size="20" :stroke-width="2" aria-hidden="true" />
                </button>
            </div>

            <ChipGroup v-model="periodModel" :options="periods" size="sm" label="সময়কাল" />

            <div class="grid grid-cols-1 gap-2 min-[360px]:grid-cols-2">
                <SelectField id="filter-wallet" v-model="accountId" :options="wallets" :placeholder="bn.labels.allWallets" size="sm" aria-label="ওয়ালেট বাছাই" />
                <SelectField id="filter-contact" v-model="contactId" :options="contacts" :placeholder="bn.labels.allPeople" size="sm" aria-label="ব্যক্তি বাছাই" />
            </div>

            <section class="flex flex-col gap-2.5 rounded-card bg-brand px-4 py-3.5 text-white" aria-label="সারসংক্ষেপ">
                <p class="text-[13px] text-ink-ongreen">{{ rangeText }}</p>
                <dl class="grid grid-cols-2 gap-x-3 gap-y-2">
                    <div class="min-w-0">
                        <dt class="text-xs text-ink-ongreen">{{ bn.labels.opening }}</dt>
                        <dd class="truncate text-[16px] font-semibold sm:text-[17px]">{{ money(opening) }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-ink-ongreen">{{ bn.labels.closing }}</dt>
                        <dd class="truncate text-[16px] font-bold text-gold sm:text-[17px]">{{ money(closing) }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-ink-ongreen">{{ bn.labels.totalIn }}</dt>
                        <dd class="truncate text-[16px] font-semibold sm:text-[17px]">{{ money(totalIn) }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-ink-ongreen">{{ bn.labels.totalOut }}</dt>
                        <dd class="truncate text-[16px] font-semibold sm:text-[17px]">{{ money(totalOut) }}</dd>
                    </div>
                </dl>
            </section>

            <div class="overflow-x-auto rounded-2xl border border-surface-border bg-white" role="table" aria-label="লেনদেনের তালিকা">
                <div class="min-w-[300px]">
                    <div role="row" class="grid grid-cols-[40px_minmax(0,1fr)_88px] gap-2 bg-surface-divider px-3 py-2 text-xs font-semibold text-ink-2 sm:grid-cols-[44px_1fr_96px]">
                        <span role="columnheader">তারিখ</span>
                        <span role="columnheader">বিবরণ</span>
                        <span role="columnheader" class="text-right">টাকা / ব্যালেন্স</span>
                    </div>
                    <Link
                        v-for="row in rows"
                        :key="row.id"
                        role="row"
                        :href="route('transactions.edit', row.id)"
                        class="grid min-h-[46px] grid-cols-[40px_minmax(0,1fr)_88px] items-center gap-2 border-t border-surface-divider px-3 py-1 sm:grid-cols-[44px_1fr_96px]"
                    >
                        <span role="cell" class="text-[12px] text-ink-muted sm:text-[13px]">{{ ddmm(row.txn_at) }}</span>
                        <span role="cell" class="min-w-0">
                            <span class="block truncate text-[13px] font-medium sm:text-sm">{{ row.title }}</span>
                            <span class="block truncate text-[11px] text-ink-muted">{{ row.wallet }}</span>
                        </span>
                        <span role="cell" class="text-right">
                            <span class="block whitespace-nowrap text-[13px] font-semibold sm:text-sm" :class="row.direction === 'in' ? 'text-in' : 'text-out'">
                                {{ signedMoney(row.amount, row.direction, { currency: false }) }}
                            </span>
                            <span class="block whitespace-nowrap text-[11px] text-ink-muted">{{ running(row.running) }}</span>
                        </span>
                    </Link>
                    <p v-if="!rows.length" class="border-t border-surface-divider px-3 py-6 text-center text-sm text-ink-muted">{{ bn.empty.period }}</p>
                </div>
            </div>
        </div>

        <!-- Off-screen print sheet: html2canvas + jsPDF (Bangla via browser font) -->
        <div class="pointer-events-none fixed left-[-10000px] top-0 z-[-1] w-[794px] bg-white p-8 font-sans text-[#14201B]" aria-hidden="true">
            <div ref="pdfSheet" class="bg-white">
                <div class="rounded-xl bg-[#0B6E4F] px-5 py-4 text-white">
                    <h2 class="m-0 text-[22px] font-bold">ঘরের হিসাব — স্টেটমেন্ট</h2>
                    <p class="m-0 mt-1 text-[13px] text-[#CFE8DD]">
                        {{ userName }}<span v-if="bookName"> · {{ bookName }}</span> · {{ rangeText }}
                    </p>
                    <p v-if="filterWallet || filterContact" class="m-0 mt-1 text-[13px] text-[#CFE8DD]">
                        ফিল্টার: {{ [filterWallet, filterContact].filter(Boolean).join(' · ') }}
                    </p>
                </div>

                <div class="mt-4 grid grid-cols-4 gap-2">
                    <div class="rounded-lg border border-[#E1E6E3] bg-[#F6F7F5] px-3 py-2">
                        <div class="text-[11px] text-[#5B6B64]">প্রারম্ভিক ব্যালেন্স</div>
                        <div class="text-[15px] font-semibold">{{ money(opening) }}</div>
                    </div>
                    <div class="rounded-lg border border-[#E1E6E3] bg-[#F6F7F5] px-3 py-2">
                        <div class="text-[11px] text-[#5B6B64]">মোট Cash In</div>
                        <div class="text-[15px] font-semibold text-[#0B7A4B]">+ {{ money(totalIn) }}</div>
                    </div>
                    <div class="rounded-lg border border-[#E1E6E3] bg-[#F6F7F5] px-3 py-2">
                        <div class="text-[11px] text-[#5B6B64]">মোট Cash Out</div>
                        <div class="text-[15px] font-semibold text-[#C2412D]">− {{ money(totalOut) }}</div>
                    </div>
                    <div class="rounded-lg border border-[#E1E6E3] bg-[#F6F7F5] px-3 py-2">
                        <div class="text-[11px] text-[#5B6B64]">সমাপনী ব্যালেন্স</div>
                        <div class="text-[15px] font-semibold">{{ money(closing) }}</div>
                    </div>
                </div>

                <table class="mt-4 w-full border-collapse text-[12px]">
                    <thead>
                        <tr class="bg-[#EEF1EF] text-left text-[11px] font-semibold text-[#3F4D47]">
                            <th class="px-2 py-2">তারিখ</th>
                            <th class="px-2 py-2">বিবরণ</th>
                            <th class="px-2 py-2">রেফ নং</th>
                            <th class="px-2 py-2 text-right">টাকা</th>
                            <th class="px-2 py-2 text-right">ব্যালেন্স</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in rows" :key="`pdf-${row.id}`" class="border-b border-[#EEF1EF]">
                            <td class="px-2 py-2 align-top">{{ ddmm(row.txn_at) }}</td>
                            <td class="px-2 py-2 align-top">
                                <div class="font-medium">{{ row.title }}</div>
                                <div class="text-[11px] text-[#5B6B64]">{{ row.wallet }}</div>
                            </td>
                            <td class="px-2 py-2 align-top text-[#5B6B64]">{{ row.ref_no }}</td>
                            <td class="px-2 py-2 text-right align-top font-semibold" :style="{ color: row.direction === 'in' ? '#0B7A4B' : '#C2412D' }">
                                {{ signedMoney(row.amount, row.direction, { currency: false }) }}
                            </td>
                            <td class="px-2 py-2 text-right align-top">{{ running(row.running) }}</td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td colspan="5" class="px-2 py-6 text-center text-[#5B6B64]">{{ bn.empty.period }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <BottomSheet v-model="rangeOpen" title="তারিখ বাছাই">
            <form class="flex flex-col gap-3" @submit.prevent="applyRange">
                <div class="grid grid-cols-1 gap-3 min-[360px]:grid-cols-2">
                    <TextField id="range-from" v-model="customFrom" type="date" label="শুরুর তারিখ" required />
                    <TextField id="range-to" v-model="customTo" type="date" label="শেষের তারিখ" required />
                </div>
                <p v-if="rangeError" class="text-[13px] text-out">{{ rangeError }}</p>
                <PrimaryButton type="submit">{{ bn.actions.show }}</PrimaryButton>
            </form>
        </BottomSheet>
    </MobileLayout>
</template>
