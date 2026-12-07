<script setup>
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    email: { type: String, required: true },
    token: { type: String, required: true },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="নতুন পাসওয়ার্ড" />

    <AuthLayout compact>
        <form class="flex flex-col gap-4 px-6 pt-7" novalidate @submit.prevent="submit">
            <h1 class="text-[22px] font-semibold">নতুন পাসওয়ার্ড দিন</h1>

            <TextField id="email" v-model="form.email" label="ইমেইল" type="email" autocomplete="username" required :error="form.errors.email" />
            <TextField id="password" v-model="form.password" label="নতুন পাসওয়ার্ড" type="password" autocomplete="new-password" required autofocus :error="form.errors.password" />
            <TextField id="password_confirmation" v-model="form.password_confirmation" label="পাসওয়ার্ড আবার" type="password" autocomplete="new-password" required :error="form.errors.password_confirmation" />

            <PrimaryButton type="submit" :loading="form.processing">পাসওয়ার্ড সেভ করুন</PrimaryButton>
        </form>
    </AuthLayout>
</template>
