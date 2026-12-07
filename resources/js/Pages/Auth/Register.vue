<script setup>
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    phone: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="অ্যাকাউন্ট খুলুন" />

    <AuthLayout compact>
        <form class="flex flex-col gap-4 px-6 pb-10 pt-7" novalidate @submit.prevent="submit">
            <h1 class="text-[22px] font-semibold">নতুন অ্যাকাউন্ট</h1>

            <TextField id="name" v-model="form.name" label="আপনার নাম" autocomplete="name" placeholder="যেমন: করিম সাহেব" required autofocus :error="form.errors.name" />
            <TextField id="phone" v-model="form.phone" label="মোবাইল নম্বর (ঐচ্ছিক)" type="tel" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" :error="form.errors.phone" />
            <TextField id="email" v-model="form.email" label="ইমেইল" type="email" autocomplete="email" placeholder="you@example.com" required hint="লগইন সতর্কতা এই ইমেইলে যাবে।" :error="form.errors.email" />
            <TextField id="password" v-model="form.password" label="পাসওয়ার্ড" type="password" autocomplete="new-password" required hint="কমপক্ষে ৮ অক্ষর।" :error="form.errors.password" />
            <TextField id="password_confirmation" v-model="form.password_confirmation" label="পাসওয়ার্ড আবার" type="password" autocomplete="new-password" required :error="form.errors.password_confirmation" />

            <PrimaryButton type="submit" :loading="form.processing" class="mt-1">অ্যাকাউন্ট খুলুন</PrimaryButton>

            <p class="text-center text-[15px] text-ink-2">
                আগেই অ্যাকাউন্ট আছে?
                <Link :href="route('login')" class="font-semibold text-brand hover:text-brand-dark">লগইন করুন</Link>
            </p>
        </form>
    </AuthLayout>
</template>
