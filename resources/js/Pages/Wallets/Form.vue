<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import ChipGroup from '@/Components/gh/ChipGroup.vue';
import NoticeBox from '@/Components/gh/NoticeBox.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { money } from '@/lib/format';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    wallet: { type: Object, default: null },
    types: { type: Array, required: true },
    startType: { type: String, default: null },
});

const editing = computed(() => !!props.wallet);
const typeLocked = computed(() => !!props.wallet?.has_transactions);

const form = useForm({
    name: props.wallet?.name ?? '',
    type: props.wallet?.type ?? props.startType ?? 'mfs',
    opening_balance: '',
    credit_limit: props.wallet?.credit_limit ?? '',
    card_issuer: props.wallet?.card_issuer ?? '',
    card_last4: props.wallet?.card_last4 ?? '',
    statement_day: props.wallet?.statement_day ?? '',
    due_day: props.wallet?.due_day ?? '',
    is_active: props.wallet?.is_active ?? true,
});

const isCard = computed(() => form.type === 'credit_card');

const submit = () => (editing.value ? form.put(route('wallets.update', props.wallet.id)) : form.post(route('wallets.store')));

const destroy = () => {
    const message = typeLocked.value ? 'এই ওয়ালেটে লেনদেন আছে, তাই এটি বন্ধ করা হবে (হিসাব থেকে মুছবে না)। চালিয়ে যাবেন?' : bn.confirmDelete;
    if (window.confirm(message)) router.delete(route('wallets.destroy', props.wallet.id));
};
</script>

<template>
    <Head :title="editing ? 'ওয়ালেট সম্পাদনা' : 'নতুন ওয়ালেট'" />

    <MobileLayout active="more">
        <form class="flex flex-col gap-4 px-5 pt-4" novalidate @submit.prevent="submit">
            <AppHeader :title="editing ? 'ওয়ালেট সম্পাদনা' : 'নতুন ওয়ালেট'" :back="route('wallets.index')" />

            <NoticeBox>ওয়ালেট শুধু আপনার অ্যাকাউন্টে সেভ হয়। এখানে নাম, ধরন, লিমিট বদলাতে পারবেন।</NoticeBox>

            <TextField id="name" v-model="form.name" label="ওয়ালেটের নাম" placeholder="যেমন: bKash, City Bank" required :error="form.errors.name" />

            <div class="flex flex-col gap-2">
                <p class="text-[13px] font-medium text-ink-2">ধরন</p>
                <ChipGroup v-if="!typeLocked" v-model="form.type" :options="types" label="ধরন" />
                <p v-else class="text-[15px]">{{ types.find((t) => t.value === form.type)?.label }} <span class="text-xs text-ink-muted">(লেনদেন আছে, তাই বদলানো যাবে না)</span></p>
                <p v-if="form.errors.type" class="text-[13px] text-out">{{ form.errors.type }}</p>
            </div>

            <TextField
                v-if="!editing"
                id="opening_balance"
                v-model="form.opening_balance"
                :label="isCard ? 'এখন বকেয়া (ঐচ্ছিক)' : 'শুরুর ব্যালেন্স'"
                inputmode="decimal"
                placeholder="০"
                :hint="isCard ? 'কার্ডে এখন কত টাকা বকেয়া আছে।' : 'এখন এই ওয়ালেটে কত টাকা আছে।'"
                :error="form.errors.opening_balance"
            />
            <p v-else class="text-sm text-ink-2">বর্তমান ব্যালেন্স: <span class="font-semibold">{{ money(wallet.balance) }}</span></p>

            <template v-if="isCard">
                <TextField id="credit_limit" v-model="form.credit_limit" label="কার্ডের লিমিট" inputmode="decimal" placeholder="০" required :error="form.errors.credit_limit" />
                <div class="grid grid-cols-2 gap-3">
                    <TextField id="card_issuer" v-model="form.card_issuer" label="ব্যাংকের নাম" placeholder="City Bank" :error="form.errors.card_issuer" />
                    <TextField
                        id="card_last4"
                        v-model="form.card_last4"
                        label="শেষ ৪ সংখ্যা"
                        inputmode="numeric"
                        maxlength="4"
                        placeholder="4521"
                        autocomplete="off"
                        :error="form.errors.card_last4"
                    />
                    <TextField id="statement_day" v-model="form.statement_day" label="স্টেটমেন্টের দিন" inputmode="numeric" placeholder="২৫" hint="মাসের কত তারিখে বিল হয়" :error="form.errors.statement_day" />
                    <TextField id="due_day" v-model="form.due_day" label="বিল দেওয়ার শেষ দিন" inputmode="numeric" placeholder="১০" hint="মাসের কত তারিখ" :error="form.errors.due_day" />
                </div>
                <p class="text-xs text-ink-muted">নিরাপত্তার জন্য পুরো কার্ড নম্বর কখনো সেভ হয় না, শুধু শেষ ৪ সংখ্যা।</p>
            </template>

            <label v-if="editing" class="flex min-h-touch items-center gap-3 text-[15px]">
                <input v-model="form.is_active" type="checkbox" class="h-5 w-5 rounded border-surface-input text-brand focus:ring-brand" />
                চালু আছে
            </label>

            <NoticeBox v-if="!editing && isCard" variant="gold">কার্ডে খরচ করলে ব্যালেন্স মাইনাসে যাবে, লিমিট পর্যন্ত। বিল দিতে ট্রান্সফার থেকে "কার্ডের বিল" বেছে নিন।</NoticeBox>

            <PrimaryButton type="submit" :loading="form.processing">{{ bn.actions.save }}</PrimaryButton>
            <PrimaryButton v-if="editing" variant="outline-out" @click="destroy">{{ typeLocked ? 'ওয়ালেট বন্ধ করুন' : bn.actions.delete }}</PrimaryButton>
        </form>
    </MobileLayout>
</template>
