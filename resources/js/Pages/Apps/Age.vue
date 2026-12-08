<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { toBn } from '@/lib/format';
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const birth = ref('');

const parsed = computed(() => {
    if (!birth.value) return { error: '', result: null };
    const start = new Date(`${birth.value}T00:00:00`);
    const now = new Date();
    if (Number.isNaN(start.getTime()) || start > now) {
        return { error: 'সঠিক জন্ম তারিখ দিন।', result: null };
    }

    let years = now.getFullYear() - start.getFullYear();
    let months = now.getMonth() - start.getMonth();
    let days = now.getDate() - start.getDate();

    if (days < 0) {
        months -= 1;
        days += new Date(now.getFullYear(), now.getMonth(), 0).getDate();
    }
    if (months < 0) {
        years -= 1;
        months += 12;
    }

    const totalDays = Math.floor((now - start) / 86400000);
    const next = new Date(now.getFullYear(), start.getMonth(), start.getDate());
    if (next < now) next.setFullYear(now.getFullYear() + 1);
    const nextIn = Math.ceil((next - now) / 86400000);

    return { error: '', result: { years, months, days, totalDays, nextIn } };
});
</script>

<template>
    <Head title="বয়স হিসাব" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-4 px-5 pt-4">
            <AppHeader title="বয়স হিসাব" :back="route('apps.index')" />

            <TextField id="birth" v-model="birth" type="date" label="জন্ম তারিখ" />
            <p v-if="parsed.error" class="text-[13px] text-out">{{ parsed.error }}</p>

            <div v-if="parsed.result" class="rounded-2xl border border-surface-border bg-white p-4">
                <p class="text-[15px] font-semibold text-ink">আপনার বয়স</p>
                <p class="mt-2 text-[26px] font-bold leading-snug text-brand">
                    {{ toBn(parsed.result.years) }} বছর {{ toBn(parsed.result.months) }} মাস {{ toBn(parsed.result.days) }} দিন
                </p>
                <dl class="mt-3 grid grid-cols-2 gap-2 text-[13px]">
                    <div class="rounded-xl bg-surface-segment px-3 py-2">
                        <dt class="text-ink-muted">মোট দিন</dt>
                        <dd class="font-semibold">{{ toBn(parsed.result.totalDays) }}</dd>
                    </div>
                    <div class="rounded-xl bg-surface-segment px-3 py-2">
                        <dt class="text-ink-muted">পরের জন্মদিন</dt>
                        <dd class="font-semibold">{{ toBn(parsed.result.nextIn) }} দিন পর</dd>
                    </div>
                </dl>
            </div>
        </div>
    </MobileLayout>
</template>
