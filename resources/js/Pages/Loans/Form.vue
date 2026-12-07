<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import ChipGroup from '@/Components/gh/ChipGroup.vue';
import NoticeBox from '@/Components/gh/NoticeBox.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import SelectField from '@/Components/gh/SelectField.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { formatNumber } from '@/lib/format';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    loan: { type: Object, default: null },
    kind: { type: String, default: 'taken' },
    kinds: { type: Array, required: true },
    contacts: { type: Array, required: true },
    wallets: { type: Array, required: true },
    today: { type: String, required: true },
});

const editing = computed(() => !!props.loan);
const l = props.loan;
const page = usePage();

const form = useForm({
    kind: l?.kind ?? props.kind,
    title: l?.title ?? '',
    institution: l?.institution ?? '',
    contact_id: l?.contact_id ?? null,
    principal: l?.principal ?? '',
    interest_rate: l?.interest_rate ?? '',
    installment_amount: l?.installment_amount ?? '',
    installments_total: l?.installments_total ?? '',
    start_date: l?.start_date ?? props.today,
    due_date: l?.due_date ?? '',
    opening_paid_count: l?.opening_paid_count ?? '',
    opening_paid_amount: l && Number(l.opening_paid_amount) ? l.opening_paid_amount : '',
    note: l?.note ?? '',
    closed: l?.closed ?? false,
    account_id: null,
});

const isDps = computed(() => form.kind === 'dps');
const isGiven = computed(() => form.kind === 'given');
const scheduled = ref(isDps.value || !!l?.installments_total || (!l && form.kind === 'taken'));
const usesSchedule = computed(() => isDps.value || scheduled.value);

watch(
    () => form.kind,
    (kind) => {
        if (!editing.value) scheduled.value = kind === 'taken';
    },
);

const walletOptions = computed(() => props.wallets.map((w) => ({ value: w.value, label: `${w.label} · ৳${formatNumber(w.balance)}` })));

const submit = () => {
    const shape = (data) => {
        const out = { ...data };
        if (usesSchedule.value) {
            out.due_date = isDps.value ? '' : out.due_date;
            out.account_id = null;
        } else {
            out.installment_amount = '';
            out.installments_total = '';
            out.opening_paid_count = '';
        }
        if (editing.value) delete out.account_id;
        return out;
    };

    form.transform(shape);
    editing.value ? form.put(route('loans.update', l.id)) : form.post(route('loans.store'));
};

const destroy = () => {
    if (window.confirm(bn.confirmDelete)) router.delete(route('loans.destroy', l.id), { preserveScroll: true });
};

const deleteError = computed(() => page.props.errors?.loan);
const heading = computed(() => (editing.value ? 'হিসাব সম্পাদনা' : 'নতুন লোন / DPS'));
</script>

<template>
    <Head :title="heading" />

    <MobileLayout active="more">
        <form class="flex flex-col gap-4 px-5 pt-4" novalidate @submit.prevent="submit">
            <AppHeader :title="heading" :back="route('loans.index', { tab: form.kind })" />

            <div v-if="!editing" class="flex flex-col gap-2">
                <p class="text-[13px] font-medium text-ink-2">ধরন</p>
                <ChipGroup v-model="form.kind" :options="kinds" label="ধরন" />
            </div>

            <template v-if="!isDps">
                <SelectField
                    id="contact"
                    v-model="form.contact_id"
                    :label="isGiven ? 'কাকে দিয়েছেন' : 'কার কাছ থেকে (মানুষ)'"
                    :options="contacts"
                    :placeholder="bn.labels.none"
                    :error="form.errors.contact_id"
                />
                <TextField id="institution" v-model="form.institution" label="ব্যাংক / প্রতিষ্ঠান (ঐচ্ছিক)" placeholder="যেমন: City Bank" :error="form.errors.institution" />
            </template>
            <TextField v-else id="institution" v-model="form.institution" label="ব্যাংক / প্রতিষ্ঠান" placeholder="যেমন: Islami Bank" :error="form.errors.institution" />

            <TextField id="title" v-model="form.title" label="নাম" :placeholder="isDps ? 'যেমন: DPS, মাসিক সঞ্চয়' : 'যেমন: পার্সোনাল লোন, হাতে ধার'" :error="form.errors.title" />

            <label v-if="!isDps" class="flex min-h-touch items-center gap-3 text-[15px]">
                <input v-model="scheduled" type="checkbox" class="h-5 w-5 rounded border-surface-input text-brand focus:ring-brand" />
                মাসিক কিস্তিতে শোধ হবে (EMI)
            </label>

            <div class="grid grid-cols-2 gap-3">
                <TextField
                    id="principal"
                    v-model="form.principal"
                    :label="isDps ? 'মেয়াদে মোট (ঐচ্ছিক)' : 'টাকার পরিমাণ'"
                    inputmode="decimal"
                    placeholder="০"
                    :error="form.errors.principal"
                />
                <TextField id="interest_rate" v-model="form.interest_rate" :label="isDps ? 'মুনাফা % (ঐচ্ছিক)' : 'সুদ % (ঐচ্ছিক)'" inputmode="decimal" placeholder="০" :error="form.errors.interest_rate" />

                <template v-if="usesSchedule">
                    <TextField id="installment_amount" v-model="form.installment_amount" label="মাসিক কিস্তি" inputmode="decimal" placeholder="০" :error="form.errors.installment_amount" />
                    <TextField id="installments_total" v-model="form.installments_total" label="মোট কিস্তি (মাস)" inputmode="numeric" placeholder="০" :error="form.errors.installments_total" />
                    <TextField id="start_date" v-model="form.start_date" type="date" label="প্রথম কিস্তির তারিখ" :error="form.errors.start_date" />
                    <TextField id="opening_paid_count" v-model="form.opening_paid_count" label="আগে দেওয়া কিস্তি" inputmode="numeric" placeholder="০" hint="অ্যাপে যোগ করার আগে" :error="form.errors.opening_paid_count" />
                    <TextField v-if="isDps" id="opening_paid_amount" v-model="form.opening_paid_amount" label="আগে জমা টাকা" inputmode="decimal" placeholder="০" :error="form.errors.opening_paid_amount" />
                </template>
                <template v-else>
                    <TextField id="start_date" v-model="form.start_date" type="date" :label="isGiven ? 'দেওয়ার তারিখ' : 'নেওয়ার তারিখ'" :error="form.errors.start_date" />
                    <TextField id="due_date" v-model="form.due_date" type="date" label="ফেরতের তারিখ (ঐচ্ছিক)" :error="form.errors.due_date" />
                    <TextField
                        id="opening_paid_amount"
                        v-model="form.opening_paid_amount"
                        :label="isGiven ? 'আগে ফেরত পেয়েছি' : 'আগে ফেরত দিয়েছি'"
                        inputmode="decimal"
                        placeholder="০"
                        :error="form.errors.opening_paid_amount"
                    />
                </template>
            </div>

            <SelectField
                v-if="!editing && !usesSchedule"
                id="account"
                v-model="form.account_id"
                :label="isGiven ? 'টাকা কোন ওয়ালেট থেকে গেছে (ঐচ্ছিক)' : 'টাকা কোন ওয়ালেটে এসেছে (ঐচ্ছিক)'"
                :options="walletOptions"
                :placeholder="'লেনদেন হিসেবে লিখবেন না'"
                :error="form.errors.account_id || form.errors.amount"
            />

            <TextField id="note" v-model="form.note" :label="bn.labels.note" maxlength="255" :error="form.errors.note" />

            <label v-if="editing" class="flex min-h-touch items-center gap-3 text-[15px]">
                <input v-model="form.closed" type="checkbox" class="h-5 w-5 rounded border-surface-input text-brand focus:ring-brand" />
                এই হিসাব শেষ হয়েছে
            </label>

            <NoticeBox v-if="deleteError" variant="danger">{{ deleteError }}</NoticeBox>

            <PrimaryButton type="submit" :loading="form.processing">{{ bn.actions.save }}</PrimaryButton>
            <PrimaryButton v-if="editing" variant="outline-out" @click="destroy">{{ bn.actions.delete }}</PrimaryButton>
        </form>
    </MobileLayout>
</template>
