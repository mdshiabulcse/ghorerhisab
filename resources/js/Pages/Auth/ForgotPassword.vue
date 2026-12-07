<script setup>
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    status: { type: String },
});

const form = useForm({ email: '' });

const submit = () => form.post(route('password.email'));
</script>

<template>
    <Head title="পাসওয়ার্ড ভুলে গেছেন" />

    <AuthLayout compact>
        <form class="flex flex-col gap-4 px-6 pt-7" novalidate @submit.prevent="submit">
            <h1 class="text-[22px] font-semibold">পাসওয়ার্ড ভুলে গেছেন?</h1>
            <p class="text-[15px] text-ink-2">আপনার ইমেইল লিখুন। নতুন পাসওয়ার্ড দেওয়ার লিংক পাঠানো হবে।</p>

            <p v-if="status" role="status" class="rounded-xl bg-brand-tint px-3 py-2 text-sm text-brand">{{ status }}</p>

            <TextField id="email" v-model="form.email" label="ইমেইল" type="email" autocomplete="username" required autofocus :error="form.errors.email" />

            <PrimaryButton type="submit" :loading="form.processing">রিসেট লিংক পাঠান</PrimaryButton>

            <Link :href="route('login')" class="flex min-h-touch items-center justify-center text-[15px] font-semibold text-brand">লগইনে ফিরে যান</Link>
        </form>
    </AuthLayout>
</template>
