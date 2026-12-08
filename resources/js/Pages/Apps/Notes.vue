<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import {
    browserNotify,
    dueNotes,
    ensureNotifyPermission,
    loadNotes,
    markNotified,
    removeNote,
    upsertNote,
} from '@/apps/notesStore';
import { relativeDateTime } from '@/lib/format';
import { pushToast } from '@/lib/toast';
import { Head, usePage } from '@inertiajs/vue3';
import { Bell, Plus, Trash2 } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

const page = usePage();
const userId = computed(() => page.props.auth?.user?.id);
const notes = ref([]);
const title = ref('');
const body = ref('');
const remindAt = ref('');

onMounted(async () => {
    notes.value = loadNotes(userId.value);
    await ensureNotifyPermission();
    flushDue();
});

function flushDue() {
    const due = dueNotes(userId.value);
    if (!due.length) return;
    due.forEach((n) => {
        pushToast('success', `রিমাইন্ডার: ${n.title}`);
        browserNotify('ঘরের হিসাব — কাজের রিমাইন্ডার', n.title + (n.body ? ` · ${n.body}` : ''));
    });
    notes.value = markNotified(
        userId.value,
        due.map((n) => n.id),
    );
}

async function addNote() {
    const t = title.value.trim();
    if (!t) {
        pushToast('error', 'নোটের শিরোনাম লিখুন।');
        return;
    }
    if (remindAt.value) await ensureNotifyPermission();

    const note = {
        id: crypto.randomUUID(),
        title: t,
        body: body.value.trim(),
        remind_at: remindAt.value ? new Date(remindAt.value).toISOString() : null,
        notified: false,
        created_at: new Date().toISOString(),
    };
    notes.value = upsertNote(userId.value, note);
    title.value = '';
    body.value = '';
    remindAt.value = '';
    pushToast('success', note.remind_at ? 'নোট সেভ + রিমাইন্ডার সেট হয়েছে।' : 'নোট সেভ হয়েছে।');
}

function destroy(id) {
    notes.value = removeNote(userId.value, id);
    pushToast('success', 'নোট মুছে ফেলা হয়েছে।');
}

const upcoming = computed(() =>
    [...notes.value].sort((a, b) => {
        const ta = a.remind_at ? new Date(a.remind_at).getTime() : Number.MAX_SAFE_INTEGER;
        const tb = b.remind_at ? new Date(b.remind_at).getTime() : Number.MAX_SAFE_INTEGER;
        return ta - tb;
    }),
);
</script>

<template>
    <Head title="নোট ও সময়সূচি" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-4 px-5 pt-4 pb-8">
            <AppHeader title="নোট ও সময়সূচি" :back="route('apps.index')" />
            <p class="text-[13px] text-ink-muted">কাজের নোট লিখুন, সময়সূচি দিন — সময় হলে অ্যাপে নোটিফিকেশন দেখাবে।</p>

            <form class="flex flex-col gap-3 rounded-2xl border border-surface-border bg-white p-3.5" @submit.prevent="addNote">
                <TextField id="note-title" v-model="title" label="শিরোনাম" placeholder="যেমন: বাজার করা" maxlength="80" />
                <TextField id="note-body" v-model="body" label="বিস্তারিত (ঐচ্ছিক)" placeholder="কী কী করতে হবে" maxlength="200" />
                <TextField id="note-remind" v-model="remindAt" type="datetime-local" label="রিমাইন্ডার সময়" />
                <PrimaryButton type="submit" size="md">
                    <Plus :size="18" :stroke-width="2" aria-hidden="true" />নোট যোগ
                </PrimaryButton>
            </form>

            <ul class="flex flex-col gap-2">
                <li v-for="n in upcoming" :key="n.id" class="rounded-2xl border border-surface-border bg-white px-3.5 py-3">
                    <div class="flex items-start gap-2">
                        <div class="min-w-0 flex-grow">
                            <p class="font-semibold text-ink">{{ n.title }}</p>
                            <p v-if="n.body" class="mt-0.5 text-[13px] text-ink-2">{{ n.body }}</p>
                            <p v-if="n.remind_at" class="mt-1 flex items-center gap-1 text-[12px] text-brand">
                                <Bell :size="14" :stroke-width="2" aria-hidden="true" />
                                {{ relativeDateTime(n.remind_at) }}
                                <span v-if="n.notified" class="text-ink-muted">· জানানো হয়েছে</span>
                            </p>
                        </div>
                        <button type="button" class="rounded-lg p-2 text-out" aria-label="মুছুন" @click="destroy(n.id)">
                            <Trash2 :size="18" :stroke-width="2" />
                        </button>
                    </div>
                </li>
                <li v-if="!upcoming.length" class="rounded-2xl border border-dashed border-surface-dash px-3 py-6 text-center text-sm text-ink-muted">
                    এখনো কোনো নোট নেই।
                </li>
            </ul>
        </div>
    </MobileLayout>
</template>
