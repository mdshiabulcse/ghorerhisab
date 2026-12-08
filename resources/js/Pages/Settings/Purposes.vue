<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import BottomSheet from '@/Components/gh/BottomSheet.vue';
import NoticeBox from '@/Components/gh/NoticeBox.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps({
    items: { type: Array, required: true },
});

const sheetOpen = ref(false);
const editing = ref(null);

const form = useForm({ name: '' });

function openCreate() {
    editing.value = null;
    form.clearErrors();
    form.name = '';
    sheetOpen.value = true;
}

function openEdit(item) {
    if (!item.can_edit || item.is_system) return;
    editing.value = item;
    form.clearErrors();
    form.name = item.name;
    sheetOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.put(route('purposes.update', editing.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                sheetOpen.value = false;
            },
        });
    } else {
        form.post(route('purposes.store'), {
            preserveScroll: true,
            onSuccess: () => {
                sheetOpen.value = false;
                form.reset('name');
            },
        });
    }
}

function destroy(item) {
    if (!item.can_edit || item.is_system) return;
    if (!window.confirm(bn.confirmDelete)) return;
    router.delete(route('purposes.destroy', item.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="কারণের তালিকা" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-3 px-5 pt-4">
            <AppHeader title="কারণের তালিকা" :back="route('more')">
                <template #right>
                    <button
                        type="button"
                        class="flex h-11 items-center gap-1.5 rounded-full bg-brand px-4 text-[15px] font-semibold text-white"
                        @click="openCreate"
                    >
                        <Plus :size="18" :stroke-width="2.5" aria-hidden="true" />{{ bn.actions.new }}
                    </button>
                </template>
            </AppHeader>

            <NoticeBox>সিস্টেমের কারণ লক করা — এডিট/ডিলিট করা যায় না। আপনার যোগ করা কারণ শুধু আপনার হিসাবে দেখাবে।</NoticeBox>

            <div class="rounded-2xl border border-surface-border bg-white px-3.5">
                <div
                    v-for="item in items"
                    :key="item.id"
                    class="flex min-h-[54px] items-center gap-3 border-b border-surface-divider last:border-b-0"
                >
                    <span class="min-w-0 flex-grow truncate text-[15px] font-medium" :class="item.is_system ? 'text-ink-2' : ''">{{ item.name }}</span>
                    <span
                        v-if="item.is_system"
                        class="shrink-0 rounded-full bg-surface-divider px-2 py-0.5 text-[11px] font-medium text-ink-muted"
                        title="সিস্টেম সেটিংস পরিবর্তনযোগ্য নয়"
                    >সিস্টেম · লক</span>
                    <template v-else-if="item.can_edit">
                        <button
                            type="button"
                            class="flex h-11 w-11 items-center justify-center rounded-full border border-surface-border"
                            :aria-label="`${item.name} সম্পাদনা`"
                            @click="openEdit(item)"
                        >
                            <Pencil :size="18" :stroke-width="2" aria-hidden="true" />
                        </button>
                        <button
                            type="button"
                            class="flex h-11 w-11 items-center justify-center rounded-full border border-surface-border text-out"
                            :aria-label="`${item.name} মুছুন`"
                            @click="destroy(item)"
                        >
                            <Trash2 :size="18" :stroke-width="2" aria-hidden="true" />
                        </button>
                    </template>
                </div>
                <p v-if="!items.length" class="py-6 text-center text-sm text-ink-muted">এখনো কোনো কারণ নেই।</p>
            </div>
        </div>

        <BottomSheet v-model="sheetOpen" :title="editing ? 'কারণ সম্পাদনা' : 'নতুন কারণ'">
            <form class="flex flex-col gap-3" @submit.prevent="submit">
                <TextField id="purpose-name" v-model="form.name" label="কারণের নাম" placeholder="যেমন: ভাড়া" required autofocus :error="form.errors.name" />
                <p v-if="form.errors.purpose" class="text-[13px] text-out">{{ form.errors.purpose }}</p>
                <PrimaryButton type="submit" :loading="form.processing">{{ bn.actions.save }}</PrimaryButton>
            </form>
        </BottomSheet>
    </MobileLayout>
</template>
