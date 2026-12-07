<script setup>
import NoticeBox from '@/Components/gh/NoticeBox.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: { type: Boolean },
    status: { type: String },
});

const form = useForm({
    login: '',
    password: '',
    remember: true,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="লগইন" />

    <AuthLayout>
        <form class="flex flex-col gap-[18px] px-6 pt-8" novalidate @submit.prevent="submit">
            <h1 class="text-[22px] font-semibold">আবার স্বাগতম</h1>

            <p v-if="status" role="status" class="rounded-xl bg-brand-tint px-3 py-2 text-sm text-brand">{{ status }}</p>

            <TextField
                id="login"
                v-model="form.login"
                size="lg"
                label="মোবাইল নম্বর বা ইমেইল"
                autocapitalize="off"
                spellcheck="false"
                placeholder="01XXXXXXXXX"
                autocomplete="username"
                autofocus
                required
                :error="form.errors.login"
            />

            <TextField
                id="password"
                v-model="form.password"
                size="lg"
                type="password"
                label="পাসওয়ার্ড"
                placeholder="••••••••"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            />

            <div class="flex items-center justify-between gap-3">
                <label for="remember" class="flex min-h-touch items-center gap-2 text-sm text-ink-2">
                    <input id="remember" v-model="form.remember" type="checkbox" class="h-[18px] w-[18px] rounded border-surface-input text-brand focus:ring-brand" />
                    মনে রাখুন
                </label>
                <Link v-if="canResetPassword" :href="route('password.request')" class="flex min-h-touch items-center text-sm font-medium text-brand hover:text-brand-dark">
                    পাসওয়ার্ড ভুলে গেছেন?
                </Link>
            </div>

            <PrimaryButton type="submit" :loading="form.processing" class="!text-lg">লগইন করুন</PrimaryButton>

            <p class="text-center text-[15px] text-ink-2">
                নতুন ব্যবহারকারী?
                <Link :href="route('register')" class="font-semibold text-brand hover:text-brand-dark">অ্যাকাউন্ট খুলুন</Link>
            </p>
        </form>

        <div class="mx-6 mb-8 mt-auto pt-8">
            <NoticeBox>নতুন ডিভাইস থেকে লগইন হলে আপনার ইমেইলে সাথে সাথে জানানো হবে। লগইন ইতিহাস সেটিংসে দেখা যাবে।</NoticeBox>
        </div>
    </AuthLayout>
</template>
