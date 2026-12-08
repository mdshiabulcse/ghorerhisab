<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { pushToast } from '@/lib/toast';
import { Head } from '@inertiajs/vue3';
import { Copy, MessageCircle, Share2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    share: { type: Object, required: true },
});

const custom = ref(props.share.text || '');
const message = computed(() => `${custom.value.trim()}\n${props.share.url}`.trim());

function openUrl(url) {
    window.open(url, '_blank', 'noopener');
}

function shareWhatsApp() {
    openUrl(`https://wa.me/?text=${encodeURIComponent(message.value)}`);
}

function shareTelegram() {
    openUrl(`https://t.me/share/url?url=${encodeURIComponent(props.share.url)}&text=${encodeURIComponent(custom.value)}`);
}

function shareFacebook() {
    openUrl(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(props.share.url)}`);
}

function shareSms() {
    openUrl(`sms:?body=${encodeURIComponent(message.value)}`);
}

async function copyLink() {
    try {
        await navigator.clipboard.writeText(message.value);
        pushToast('success', 'কপি হয়েছে। এখন পেস্ট করে শেয়ার করুন।');
    } catch {
        pushToast('error', 'কপি করা যায়নি।');
    }
}

async function nativeShare() {
    if (!navigator.share) {
        pushToast('error', 'এই ডিভাইসে শেয়ার সাপোর্ট নেই — WhatsApp ব্যবহার করুন।');
        return;
    }
    try {
        await navigator.share({ title: 'ঘরের হিসাব', text: custom.value, url: props.share.url });
    } catch (e) {
        if (e?.name !== 'AbortError') pushToast('error', 'শেয়ার বাতিল/ব্যর্থ।');
    }
}
</script>

<template>
    <Head title="কুইক শেয়ার" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-4 px-5 pt-4 pb-8">
            <AppHeader title="কুইক শেয়ার" :back="route('apps.index')" />
            <p class="text-[13px] text-ink-muted">অ্যাপের লিংক WhatsApp, Facebook, Telegram বা কপি করে শেয়ার করুন।</p>

            <TextField id="share-text" v-model="custom" label="মেসেজ" />
            <p class="rounded-xl bg-surface-segment px-3 py-2 text-[12px] text-ink-muted break-all">{{ share.url }}</p>

            <div class="grid grid-cols-2 gap-2">
                <PrimaryButton size="md" @click="shareWhatsApp">
                    <MessageCircle :size="18" aria-hidden="true" />WhatsApp
                </PrimaryButton>
                <PrimaryButton size="md" variant="outline-brand" @click="shareFacebook">Facebook</PrimaryButton>
                <PrimaryButton size="md" variant="outline-brand" @click="shareTelegram">Telegram</PrimaryButton>
                <PrimaryButton size="md" variant="ghost" @click="shareSms">SMS</PrimaryButton>
            </div>

            <PrimaryButton size="md" variant="ghost" @click="copyLink">
                <Copy :size="18" aria-hidden="true" />লিংক কপি
            </PrimaryButton>
            <PrimaryButton size="md" variant="outline-brand" @click="nativeShare">
                <Share2 :size="18" aria-hidden="true" />ডিভাইস শেয়ার
            </PrimaryButton>
        </div>
    </MobileLayout>
</template>
