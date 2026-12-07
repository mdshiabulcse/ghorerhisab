<script setup>
import BottomSheet from '@/Components/gh/BottomSheet.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import SelectField from '@/Components/gh/SelectField.vue';
import TextField from '@/Components/gh/TextField.vue';
import bn from '@/lang/bn';
import { evalAmount, formatNumber } from '@/lib/format';
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const open = defineModel({ type: Boolean, default: false });

const props = defineProps({
    title: { type: String, required: true },
    // POST URL (loans.pay / cards.pay)
    action: { type: String, default: '' },
    amount: { type: [String, Number], default: '' },
    // [{ value, label, balance }]
    wallets: { type: Array, required: true },
    now: { type: String, required: true },
    accent: { type: String, default: 'brand' },
    submitLabel: { type: String, default: 'সেভ করুন' },
    walletLabel: { type: String, default: 'কোন ওয়ালেট থেকে' },
    hint: { type: String, default: '' },
});

const form = useForm({ amount: null, account_id: null, txn_at: '', note: '' });
const amountText = ref('');
const amountError = ref('');

watch(open, (value) => {
    if (!value) return;
    form.reset();
    form.clearErrors();
    form.amount = props.amount ? Number(props.amount) : null;
    form.account_id = props.wallets[0]?.value ?? null;
    form.txn_at = props.now;
    amountText.value = props.amount ? formatNumber(props.amount) : '';
    amountError.value = '';
});

const walletOptions = computed(() => props.wallets.map((w) => ({ value: w.value, label: `${w.label} · ৳${formatNumber(w.balance)}` })));

function commitAmount() {
    const value = evalAmount(amountText.value);
    if (value === null || value <= 0) {
        amountError.value = 'সঠিক টাকার পরিমাণ লিখুন।';
        form.amount = null;
        return;
    }
    amountError.value = '';
    form.amount = value;
    amountText.value = formatNumber(value);
}

function submit() {
    commitAmount();
    if (amountError.value) return;
    form.post(props.action, { preserveScroll: true, onSuccess: () => (open.value = false) });
}

const colour = computed(() => ({ in: 'text-in', out: 'text-out', brand: 'text-brand' })[props.accent] ?? 'text-brand');
</script>

<template>
    <BottomSheet v-model="open" :title="title">
        <form class="flex flex-col gap-3" novalidate @submit.prevent="submit">
            <p v-if="hint" class="-mt-1 text-[13px] text-ink-muted">{{ hint }}</p>
            <div class="flex flex-col gap-1">
                <label for="pay-amount" class="text-[13px] font-medium text-ink-2">{{ bn.labels.amount }}</label>
                <div class="flex h-14 items-center gap-1.5 rounded-xl border bg-white px-3" :class="amountError || form.errors.amount ? 'border-out' : 'border-surface-input'">
                    <span class="text-2xl font-bold" :class="colour" aria-hidden="true">৳</span>
                    <input
                        id="pay-amount"
                        v-model="amountText"
                        type="text"
                        inputmode="decimal"
                        autocomplete="off"
                        class="w-full border-0 bg-transparent p-0 text-2xl font-bold focus:ring-0"
                        :class="colour"
                        :aria-invalid="amountError || form.errors.amount ? 'true' : undefined"
                        @blur="commitAmount"
                    />
                </div>
                <p v-if="amountError || form.errors.amount" class="text-[13px] text-out">{{ amountError || form.errors.amount }}</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <SelectField id="pay-wallet" v-model="form.account_id" :label="walletLabel" :options="walletOptions" :error="form.errors.account_id" />
                <TextField id="pay-date" v-model="form.txn_at" type="datetime-local" :label="bn.labels.dateTime" :error="form.errors.txn_at" />
            </div>
            <TextField id="pay-note" v-model="form.note" :label="bn.labels.note" maxlength="255" :error="form.errors.note" />
            <PrimaryButton type="submit" :variant="accent" :loading="form.processing">{{ submitLabel }}</PrimaryButton>
        </form>
    </BottomSheet>
</template>
