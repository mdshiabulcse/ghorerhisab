<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import AppLogo from '@/Components/gh/AppLogo.vue';
import BottomSheet from '@/Components/gh/BottomSheet.vue';
import ChipGroup from '@/Components/gh/ChipGroup.vue';
import GreenHeader from '@/Components/gh/GreenHeader.vue';
import MoneyText from '@/Components/gh/MoneyText.vue';
import NoticeBox from '@/Components/gh/NoticeBox.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import ProgressBar from '@/Components/gh/ProgressBar.vue';
import SegmentedTabs from '@/Components/gh/SegmentedTabs.vue';
import SelectField from '@/Components/gh/SelectField.vue';
import StatTile from '@/Components/gh/StatTile.vue';
import TextField from '@/Components/gh/TextField.vue';
import TransactionItem from '@/Components/gh/TransactionItem.vue';
import WalletCard from '@/Components/gh/WalletCard.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { bnRange, evalAmount, formatNumber, relativeDateTime, signedMoney } from '@/lib/format';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

const mode = ref('out');
const chip = ref('bazar');
const text = ref('');
const select = ref(null);
const sheet = ref(false);
const sum = ref('৫০০+৩০০');

const now = new Date();
const yesterday = new Date(now.getTime() - 86400000);
</script>

<template>
    <Head title="UI টেস্ট" />

    <MobileLayout active="more">
        <GreenHeader>
            <div class="flex items-center gap-3">
                <AppLogo variant="light" :size="40" />
                <h1 class="text-xl font-semibold">UI টেস্ট</h1>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <StatTile label="এই মাসে এসেছে ↓" amount="85000" />
                <StatTile label="এই মাসে গেছে ↑" amount="39800" />
            </div>
        </GreenHeader>

        <div class="flex flex-col gap-5 px-5 py-4">
            <AppHeader title="AppHeader" back="#" />

            <section class="flex flex-col gap-2">
                <h2 class="font-semibold">লোগো</h2>
                <div class="flex items-center gap-3">
                    <AppLogo :size="48" />
                    <AppLogo variant="mono" :size="48" />
                    <span class="rounded-xl bg-brand p-1"><AppLogo variant="white" :size="40" /></span>
                </div>
            </section>

            <section class="flex flex-col gap-2">
                <h2 class="font-semibold">টাকা</h2>
                <p><MoneyText amount="2000" direction="out" /> · <MoneyText amount="50000" direction="in" /> · <MoneyText amount="45200" /></p>
                <p class="text-sm text-ink-muted">{{ signedMoney(4520000, 'in') }} · {{ formatNumber(1234.5) }} · "{{ sum }}" = {{ formatNumber(evalAmount(sum)) }}</p>
                <p class="text-sm text-ink-muted">{{ relativeDateTime(now) }} · {{ relativeDateTime(yesterday) }} · {{ bnRange('2026-12-01', '2026-12-07') }}</p>
            </section>

            <SegmentedTabs
                v-model="mode"
                label="ধরন"
                :options="[
                    { value: 'in', label: 'Cash In', accent: 'in' },
                    { value: 'out', label: 'Cash Out', accent: 'out' },
                    { value: 'transfer', label: 'ট্রান্সফার', accent: 'brand' },
                ]"
            />

            <ChipGroup
                v-model="chip"
                :accent="mode === 'in' ? 'in' : mode === 'out' ? 'out' : 'brand'"
                :options="[
                    { value: 'bazar', label: 'বাজার' },
                    { value: 'abba', label: 'আব্বাকে' },
                    { value: 'bill', label: 'বিল' },
                    { value: 'dps', label: 'DPS কিস্তি' },
                ]"
            />

            <div class="grid grid-cols-2 gap-3">
                <TextField id="t1" v-model="text" label="নাম" placeholder="লিখুন" />
                <SelectField id="s1" v-model="select" label="ওয়ালেট" placeholder="বাছাই করুন" :options="[{ value: 1, label: 'bKash' }, { value: 2, label: 'ক্যাশ' }]" />
                <TextField id="t2" model-value="" label="ভুল সহ" error="এই ঘরটি পূরণ করুন।" />
                <TextField id="t3" model-value="" label="হিন্ট সহ" hint="ঐচ্ছিক" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <PrimaryButton variant="in">Cash In</PrimaryButton>
                <PrimaryButton variant="out">Cash Out</PrimaryButton>
                <PrimaryButton variant="outline-out">সেভ + আরেকটা</PrimaryButton>
                <PrimaryButton variant="ghost" @click="sheet = true">শিট খুলুন</PrimaryButton>
            </div>
            <PrimaryButton loading>লোড হচ্ছে</PrimaryButton>

            <div class="grid grid-cols-3 gap-2.5">
                <WalletCard name="ক্যাশ" amount="5200" />
                <WalletCard name="bKash" amount="8500" />
                <WalletCard name="City Bank" amount="31500" />
            </div>

            <div class="grid grid-cols-2 gap-2">
                <StatTile label="দিয়েছি" amount="24000" variant="out" />
                <StatTile label="পেয়েছি" amount="0" variant="in" />
            </div>

            <div class="rounded-2xl border border-surface-border bg-white px-3.5">
                <TransactionItem title="আব্বাকে · ওষুধ" subtitle="আজ, রাত ৯:১০ · bKash" amount="2000" direction="out" avatar="আব্বা" />
                <TransactionItem title="মাসিক বেতন" subtitle="১ ডিসেম্বর · City Bank" amount="50000" direction="in" />
                <TransactionItem title="City Bank → bKash" subtitle="১ ডিসেম্বর" amount="20000" />
            </div>

            <div class="flex flex-col gap-2">
                <ProgressBar :value="50" label="ওষুধ ৫০%" />
                <ProgressBar :value="42" color="gold" />
                <ProgressBar :value="8" color="out" />
            </div>

            <NoticeBox>আপনার তথ্য সুরক্ষিত।</NoticeBox>
            <NoticeBox variant="gold">এই মাসে ৩টি কিস্তি বাকি।</NoticeBox>
            <NoticeBox variant="danger">bKash-এ যথেষ্ট টাকা নেই।</NoticeBox>
        </div>

        <BottomSheet v-model="sheet" title="বটম শিট">
            <p class="pb-2 text-[15px]">এখানে বাছাই করার জিনিস থাকবে।</p>
        </BottomSheet>
    </MobileLayout>
</template>
