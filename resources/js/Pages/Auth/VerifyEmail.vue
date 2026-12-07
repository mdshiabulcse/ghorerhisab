<script setup>
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    status: { type: String },
});

const form = useForm({});

const submit = () => form.post(route('verification.send'));

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <Head title="ইমেইল যাচাই" />

    <AuthLayout compact>
        <form class="flex flex-col gap-4 px-6 pt-7" @submit.prevent="submit">
            <h1 class="text-[22px] font-semibold">ইমেইল যাচাই করুন</h1>
            <p class="text-[15px] text-ink-2">আপনার ইমেইলে একটি লিংক পাঠানো হয়েছে। লিংকে চাপ দিয়ে যাচাই শেষ করুন।</p>

            <p v-if="verificationLinkSent" role="status" class="rounded-xl bg-brand-tint px-3 py-2 text-sm text-brand">নতুন লিংক পাঠানো হয়েছে।</p>

            <PrimaryButton type="submit" :loading="form.processing">আবার লিংক পাঠান</PrimaryButton>

            <Link :href="route('logout')" method="post" as="button" class="flex min-h-touch items-center justify-center text-[15px] font-semibold text-brand">লগআউট</Link>
        </form>
    </AuthLayout>
</template>
