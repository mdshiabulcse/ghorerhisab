<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import NoticeBox from '@/Components/gh/NoticeBox.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import SelectField from '@/Components/gh/SelectField.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { Head, useForm } from '@inertiajs/vue3';

defineProps({
    relationTypes: { type: Array, required: true },
});

const form = useForm({
    identifier: '',
    relation_type_id: null,
    nickname: '',
});

const submit = () => form.post(route('family.store'));
</script>

<template>
    <Head title="পরিবার যোগ করুন" />

    <MobileLayout active="people">
        <form class="flex flex-col gap-4 px-5 pt-4" novalidate @submit.prevent="submit">
            <AppHeader title="পরিবার যোগ করুন" :back="route('family.index')" />

            <NoticeBox>
                তাদের <strong>ফোন</strong> বা <strong>ইমেইল</strong> দিয়ে খুঁজুন — নাম দিয়ে নয়। অ্যাপে যে নাম আছে সেটা লক; আপনি শুধু ডাকনাম (যেমন আব্বা) রাখতে পারবেন।
            </NoticeBox>

            <TextField
                id="identifier"
                v-model="form.identifier"
                label="ফোন নম্বর অথবা ইমেইল"
                placeholder="01XXXXXXXXX বা name@email.com"
                required
                autofocus
                autocomplete="tel"
                :error="form.errors.identifier"
            />

            <SelectField
                id="relation"
                v-model="form.relation_type_id"
                label="সম্পর্ক (আপনার দিক থেকে)"
                :options="relationTypes"
                :placeholder="bn.labels.choose"
                :error="form.errors.relation_type_id"
            />

            <TextField
                id="nickname"
                v-model="form.nickname"
                label="ডাকনাম (ঐচ্ছিক)"
                placeholder="যেমন: আব্বা, স্ত্রী"
                hint="শুধু আপনার হিসাবে দেখাবে। তাদের অ্যাপের নাম বদলাবে না।"
                :error="form.errors.nickname"
            />

            <PrimaryButton type="submit" :loading="form.processing">রিকোয়েস্ট পাঠান</PrimaryButton>
        </form>
    </MobileLayout>
</template>
