<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import ChipGroup from '@/Components/gh/ChipGroup.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import SegmentedTabs from '@/Components/gh/SegmentedTabs.vue';
import SelectField from '@/Components/gh/SelectField.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { evalAmount, formatNumber, relativeDateTime } from '@/lib/format';
import { pushToast } from '@/lib/toast';
import { enqueueEntry, flushPending, isOnline, refreshSnapshot } from '@/offline/sync';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Paperclip, Plus, Trash2, X } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps({
    mode: { type: String, default: 'out' },
    // Wallet / card to start with (?account=), e.g. from the credit card screen
    account: { type: Number, default: null },
    transaction: { type: Object, default: null },
    now: { type: String, required: true },
    // { in: [], out: [], transfer: [] } — each chip: key, label, type, category_id, contact_id, field, requires_contact
    chips: { type: Object, required: true },
    expenseCategories: { type: Array, required: true },
    contacts: { type: Array, required: true },
    purposes: { type: Array, required: true },
    wallets: { type: Array, required: true },
    cards: { type: Array, required: true },
});

const editing = computed(() => !!props.transaction);
const t = props.transaction;

const tabs = [
    { value: 'in', label: bn.modes.in, accent: 'in' },
    { value: 'out', label: bn.modes.out, accent: 'out' },
    { value: 'transfer', label: bn.modes.transfer, accent: 'brand' },
];

/** Chip that matches an existing transaction, and the tab it lives on. */
function chipFor(txn) {
    if (!txn) return [props.mode, props.chips[props.mode]?.[0]?.key];
    const find = (m, fn) => props.chips[m].find(fn)?.key;

    if (txn.to_account_id) {
        return ['transfer', txn.type === 'card_payment' ? 'card-bill' : 'own-wallet'];
    }
    if (props.mode === 'in') {
        return ['in', find('in', (c) => c.category_id === txn.category_id) ?? find('in', (c) => c.type === txn.type)];
    }
    if (txn.type === 'expense') return ['out', 'expense'];
    if (txn.type === 'transfer') {
        const contactChip = find('out', (c) => c.contact_id === txn.contact_id);
        return contactChip ? ['out', contactChip] : ['transfer', 'to-person'];
    }
    return ['out', find('out', (c) => c.type === txn.type) ?? 'expense'];
}

const [startMode, startChip] = chipFor(t);
const mode = ref(startMode);
const chipKey = ref(startChip);

const form = useForm({
    type: t?.type ?? 'expense',
    amount: t ? Number(t.amount) : null,
    account_id: t?.account_id ?? ([...props.wallets, ...props.cards].some((w) => w.value === props.account) ? props.account : props.wallets[0]?.value ?? null),
    to_account_id: t?.to_account_id ?? null,
    contact_id: t?.contact_id ?? null,
    category_id: t?.category_id ?? null,
    purpose_id: t?.purpose_id ?? null,
    txn_at: t?.txn_at ?? props.now,
    note: t?.note ?? '',
    attachment: null,
    another: false,
});

const amountText = ref(t ? formatNumber(t.amount) : '');
const amountError = ref('');

const accent = computed(() => ({ in: 'in', out: 'out', transfer: 'brand' })[mode.value]);
const amountColour = computed(() => ({ in: 'text-in', out: 'text-out', transfer: 'text-brand' })[mode.value]);
const chipOptions = computed(() => props.chips[mode.value].map((c) => ({ value: c.key, label: c.label })));
const chip = computed(() => props.chips[mode.value].find((c) => c.key === chipKey.value) ?? props.chips[mode.value][0]);

// Applies the chosen chip to the form. Skipped once on load so an edited transaction keeps its values.
let applyChip = !editing.value;
watch(
    chip,
    (current, previous) => {
        if (!current) return;
        form.type = current.type;

        if (applyChip) {
            if (current.field === 'expense_category') {
                form.category_id = props.expenseCategories.some((c) => c.value === form.category_id)
                    ? form.category_id
                    : props.expenseCategories[0]?.value ?? null;
            } else {
                form.category_id = current.category_id;
            }

            if (current.contact_id) form.contact_id = current.contact_id;
            else if (previous?.contact_id || current.field !== 'contact') form.contact_id = null;

            if (current.field === 'to_account') form.to_account_id = otherWallets.value[0]?.value ?? null;
            else if (current.field === 'card') form.to_account_id = props.cards[0]?.value ?? null;
            else form.to_account_id = null;
        }
        applyChip = true;
    },
    { immediate: true },
);

watch(mode, (value) => {
    chipKey.value = props.chips[value][0]?.key;
    if (value !== 'out' && props.cards.some((c) => c.value === form.account_id)) {
        form.account_id = props.wallets[0]?.value ?? null;
    }
});

const walletLabel = (w) => `${w.label} · ৳${formatNumber(w.balance)}`;
const sourceWallets = computed(() =>
    (mode.value === 'out' ? [...props.wallets, ...props.cards] : props.wallets).map((w) => ({ value: w.value, label: walletLabel(w) })),
);
const otherWallets = computed(() =>
    props.wallets.filter((w) => w.value !== form.account_id).map((w) => ({ value: w.value, label: walletLabel(w) })),
);

const leftSelect = computed(() => {
    switch (chip.value?.field) {
        case 'expense_category':
            return { label: 'কোন খরচ', model: 'category_id', options: props.expenseCategories, placeholder: '' };
        case 'to_account':
            return { label: 'কোন ওয়ালেটে', model: 'to_account_id', options: otherWallets.value, placeholder: '' };
        case 'card':
            return { label: 'কোন কার্ডে', model: 'to_account_id', options: props.cards.map((c) => ({ value: c.value, label: c.label })), placeholder: props.cards.length ? '' : 'কোনো কার্ড নেই' };
        default:
            return {
                label: bn.labels.who,
                model: 'contact_id',
                options: props.contacts,
                placeholder: chip.value?.requires_contact ? bn.labels.choose : bn.labels.none,
            };
    }
});

const leftValue = computed({
    get: () => form[leftSelect.value.model],
    set: (value) => {
        form[leftSelect.value.model] = value;
        if (leftSelect.value.model === 'contact_id' && mode.value === 'out') {
            const match = props.chips.out.find((c) => c.contact_id && c.contact_id === value);
            if (match && match.key !== chipKey.value && chip.value?.type === 'transfer') chipKey.value = match.key;
        }
    },
});

function commitAmount() {
    const value = evalAmount(amountText.value);
    if (value === null || value <= 0) {
        amountError.value = amountText.value ? 'সঠিক টাকার পরিমাণ লিখুন।' : '';
        form.amount = null;
        return;
    }
    amountError.value = '';
    form.amount = value;
    amountText.value = formatNumber(value);
}

const dateLabel = computed(() => (form.txn_at ? relativeDateTime(new Date(`${form.txn_at}:00+06:00`), { timeForOlder: true }) : ''));
const dateInput = ref(null);
const openPicker = () => {
    try {
        dateInput.value?.showPicker?.();
    } catch {
        dateInput.value?.focus();
    }
};

const fileInput = ref(null);
const onFile = (e) => (form.attachment = e.target.files?.[0] ?? null);
const clearFile = () => {
    form.attachment = null;
    if (fileInput.value) fileInput.value.value = '';
};

async function submitOffline(another) {
    if (form.attachment) {
        amountError.value = 'ছবি/রসিদ সেভ করতে ইন্টারনেট লাগবে। আপাতত ছাড়া সেভ করুন।';
        pushToast('error', amountError.value);
        return;
    }

    await enqueueEntry({
        type: form.type,
        amount: String(form.amount),
        account_id: form.account_id,
        to_account_id: form.to_account_id || null,
        contact_id: form.contact_id || null,
        category_id: form.category_id || null,
        purpose_id: form.purpose_id || null,
        txn_at: form.txn_at,
        note: form.note || null,
    });

    pushToast('success', another ? 'অফলাইনে সেভ হয়েছে। আরেকটা লিখুন।' : 'অফলাইনে সেভ হয়েছে। অনলাইন হলে সিঙ্ক হবে।');

    if (another) {
        amountText.value = '';
        form.amount = null;
        form.note = '';
        form.attachment = null;
        return;
    }

    router.visit(route('home'), { preserveState: false });
}

function submit(another = false) {
    commitAmount();
    if (amountError.value) return;
    form.another = another;

    if (!editing.value && !isOnline()) {
        submitOffline(another);
        return;
    }

    const options = {
        preserveScroll: true,
        forceFormData: !!form.attachment,
        onSuccess: () => {
            refreshSnapshot();
        },
    };

    if (editing.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(route('transactions.update', t.id), options);
    } else {
        form.post(route('transactions.store'), options);
    }
}

onMounted(() => {
    if (isOnline()) refreshSnapshot();
    else flushPending();
});

function destroy() {
    if (window.confirm(bn.confirmDelete)) {
        router.delete(route('transactions.destroy', t.id));
    }
}

const saveLabel = computed(() => (editing.value ? 'আপডেট করুন' : `${bn.modes[mode.value]} সেভ করুন`));
const errorText = computed(() => amountError.value || form.errors.amount);
</script>

<template>
    <Head :title="editing ? 'এন্ট্রি সম্পাদনা' : 'নতুন এন্ট্রি'" />

    <MobileLayout :show-nav="false">
        <form class="flex min-w-0 flex-col gap-3 overflow-x-hidden px-4 pb-[calc(120px+env(safe-area-inset-bottom))] pt-4 sm:gap-3.5 sm:px-5" novalidate @submit.prevent="submit(false)">
            <AppHeader :title="editing ? 'এন্ট্রি সম্পাদনা' : 'নতুন এন্ট্রি'" :back="editing ? route('statement.index') : route('home')">
                <template v-if="editing" #right>
                    <button
                        type="button"
                        :aria-label="bn.actions.delete"
                        class="flex h-11 w-11 items-center justify-center rounded-full border border-surface-border bg-white text-out"
                        @click="destroy"
                    >
                        <Trash2 :size="20" :stroke-width="2" aria-hidden="true" />
                    </button>
                </template>
            </AppHeader>

            <p v-if="editing" class="-mt-2 text-xs text-ink-muted">রেফ নং {{ t.ref_no }}</p>

            <SegmentedTabs v-model="mode" :options="tabs" label="এন্ট্রির ধরন" />

            <div class="flex flex-col gap-0.5 rounded-card border bg-white px-3 py-3 sm:px-4 sm:py-3.5" :class="errorText ? 'border-out' : 'border-surface-border'">
                <label for="amount" class="text-[13px] text-ink-muted">{{ bn.labels.amount }}</label>
                <div class="flex min-w-0 items-center gap-1.5">
                    <span class="shrink-0 text-[28px] font-bold sm:text-[32px]" :class="amountColour" aria-hidden="true">৳</span>
                    <input
                        id="amount"
                        v-model="amountText"
                        type="text"
                        inputmode="decimal"
                        autocomplete="off"
                        placeholder="০"
                        :aria-invalid="errorText ? 'true' : undefined"
                        aria-describedby="amount-help"
                        class="min-w-0 w-full border-0 bg-transparent p-0 text-[28px] font-bold placeholder:text-surface-input focus:ring-0 sm:text-[34px]"
                        :class="amountColour"
                        @blur="commitAmount"
                        @keydown.enter.prevent="commitAmount"
                    />
                </div>
                <p v-if="errorText" id="amount-help" class="text-[13px] text-out">{{ errorText }}</p>
                <p v-else id="amount-help" class="text-xs text-ink-muted">টিপস: ৫০০+৩০০ লিখলে নিজে থেকেই যোগ হবে</p>
            </div>

            <div class="flex min-w-0 flex-col gap-2">
                <p id="chip-label" class="text-sm font-semibold text-ink-2">খাত</p>
                <ChipGroup v-model="chipKey" :options="chipOptions" :accent="accent" label="খাত" />
                <p v-if="form.errors.type || form.errors.category_id" class="text-[13px] text-out">{{ form.errors.type || form.errors.category_id }}</p>
            </div>

            <div class="grid grid-cols-1 gap-3 min-[380px]:grid-cols-2">
                <div class="flex min-w-0 flex-col gap-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="truncate text-[13px] font-medium text-ink-2">{{ leftSelect.label }}</span>
                        <Link
                            v-if="chip?.field === 'expense_category'"
                            :href="route('categories.index')"
                            class="flex h-8 shrink-0 items-center gap-0.5 text-[12px] font-semibold text-brand"
                            aria-label="নতুন খরচ যোগ"
                        >
                            <Plus :size="14" :stroke-width="2.5" aria-hidden="true" />যোগ
                        </Link>
                    </div>
                    <SelectField
                        id="who"
                        v-model="leftValue"
                        label=""
                        :options="leftSelect.options"
                        :placeholder="leftSelect.placeholder"
                        :error="form.errors[leftSelect.model]"
                    />
                </div>

                <div class="flex min-w-0 flex-col gap-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="truncate text-[13px] font-medium text-ink-2">{{ bn.labels.purpose }}</span>
                        <Link
                            :href="route('purposes.index')"
                            class="flex h-8 shrink-0 items-center gap-0.5 text-[12px] font-semibold text-brand"
                            aria-label="নতুন কারণ যোগ"
                        >
                            <Plus :size="14" :stroke-width="2.5" aria-hidden="true" />যোগ
                        </Link>
                    </div>
                    <SelectField id="why" v-model="form.purpose_id" label="" :options="purposes" :placeholder="bn.labels.none" :error="form.errors.purpose_id" />
                </div>

                <div class="flex min-w-0 flex-col gap-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="truncate text-[13px] font-medium text-ink-2">{{ bn.labels.wallet }}</span>
                        <Link
                            :href="route('wallets.create')"
                            class="flex h-8 shrink-0 items-center gap-0.5 text-[12px] font-semibold text-brand"
                            aria-label="নতুন ওয়ালেট যোগ"
                        >
                            <Plus :size="14" :stroke-width="2.5" aria-hidden="true" />যোগ
                        </Link>
                    </div>
                    <SelectField id="wallet" v-model="form.account_id" label="" :options="sourceWallets" :error="form.errors.account_id" />
                </div>

                <div class="flex min-w-0 flex-col gap-1">
                    <label for="txn_at" class="text-[13px] font-medium text-ink-2">{{ bn.labels.dateTime }}</label>
                    <div class="relative">
                        <input
                            id="txn_at"
                            ref="dateInput"
                            v-model="form.txn_at"
                            type="datetime-local"
                            required
                            class="absolute inset-0 h-12 w-full cursor-pointer opacity-0"
                            @click="openPicker"
                        />
                        <div
                            class="pointer-events-none flex h-12 items-center truncate rounded-xl border bg-white px-3 text-[14px] sm:text-[15px]"
                            :class="form.errors.txn_at ? 'border-out' : 'border-surface-input'"
                            aria-hidden="true"
                        >
                            {{ dateLabel }}
                        </div>
                    </div>
                    <p v-if="form.errors.txn_at" class="text-[13px] text-out">{{ form.errors.txn_at }}</p>
                </div>
            </div>

            <TextField id="note" v-model="form.note" :label="bn.labels.note" placeholder="যেমন: ডায়াবেটিসের ওষুধ, ১ মাসের" maxlength="255" :error="form.errors.note" />

            <div class="flex flex-col gap-1">
                <input id="attachment" ref="fileInput" type="file" accept="image/*,application/pdf" class="sr-only" @change="onFile" />
                <label
                    for="attachment"
                    class="flex h-12 cursor-pointer items-center justify-center gap-2 rounded-xl border-[1.5px] border-dashed border-surface-dash px-3 text-[14px] text-ink-2 sm:text-[15px]"
                >
                    <Paperclip :size="18" :stroke-width="2" aria-hidden="true" />
                    <span class="truncate">{{ form.attachment ? form.attachment.name : 'রসিদ বা ছবি যোগ করুন' }}</span>
                </label>
                <div class="flex items-center justify-between gap-2 text-[13px]">
                    <a v-if="t?.has_attachment && !form.attachment" :href="route('transactions.attachment', t.id)" target="_blank" class="flex min-h-touch items-center font-medium text-brand">আগের রসিদ দেখুন</a>
                    <button v-if="form.attachment" type="button" class="flex min-h-touch items-center gap-1 text-ink-muted" @click="clearFile">
                        <X :size="16" aria-hidden="true" />ফাইল বাদ দিন
                    </button>
                </div>
                <p v-if="form.errors.attachment" class="text-[13px] text-out">{{ form.errors.attachment }}</p>
            </div>

            <div class="fixed bottom-0 left-1/2 z-20 grid w-full max-w-phone -translate-x-1/2 grid-cols-2 gap-2 bg-surface-bg px-4 pb-[calc(16px+env(safe-area-inset-bottom))] pt-3 sm:gap-2.5 sm:px-5 sm:pb-[calc(24px+env(safe-area-inset-bottom))]">
                <PrimaryButton v-if="!editing" size="md" :variant="`outline-${accent}`" :disabled="form.processing" class="!px-2 !text-[13px] leading-tight sm:!text-[15px]" @click="submit(true)">
                    {{ bn.actions.saveAnother }}
                </PrimaryButton>
                <PrimaryButton v-else size="md" variant="ghost" :href="route('statement.index')">{{ bn.actions.cancel }}</PrimaryButton>
                <PrimaryButton type="submit" size="md" :variant="accent" :loading="form.processing" class="!px-2 !text-[13px] leading-tight sm:!text-[15px]">{{ saveLabel }}</PrimaryButton>
            </div>
        </form>
    </MobileLayout>
</template>
