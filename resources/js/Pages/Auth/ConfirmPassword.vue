<script setup>
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({ password: '' });

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <Head title="পাসওয়ার্ড নিশ্চিত করুন" />

    <AuthLayout compact>
        <form class="flex flex-col gap-4 px-6 pt-7" novalidate @submit.prevent="submit">
            <h1 class="text-[22px] font-semibold">পাসওয়ার্ড নিশ্চিত করুন</h1>
            <p class="text-[15px] text-ink-2">নিরাপত্তার জন্য আগে আপনার পাসওয়ার্ড দিন।</p>

            <TextField id="password" v-model="form.password" label="পাসওয়ার্ড" type="password" autocomplete="current-password" required autofocus :error="form.errors.password" />

            <PrimaryButton type="submit" :loading="form.processing">নিশ্চিত করুন</PrimaryButton>
        </form>
    </AuthLayout>
</template>
