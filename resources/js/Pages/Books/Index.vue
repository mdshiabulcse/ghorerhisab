<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import BottomSheet from '@/Components/gh/BottomSheet.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { money } from '@/lib/format';
import { Head, router, useForm } from '@inertiajs/vue3';
import { BookOpen, Check, Pencil, Plus } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps({
    books: { type: Array, required: true },
});

const createOpen = ref(false);
const renameOpen = ref(false);
const renaming = ref(null);

const createForm = useForm({ name: '', opening_balance: '' });
const renameForm = useForm({ name: '' });

const create = () =>
    createForm.post(route('books.store'), {
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });

const startRename = (book) => {
    renaming.value = book;
    renameForm.name = book.name;
    renameForm.clearErrors();
    renameOpen.value = true;
};

const rename = () =>
    renameForm.patch(route('books.update', renaming.value.id), {
        preserveScroll: true,
        onSuccess: () => (renameOpen.value = false),
    });

const open = (book) => !book.current && router.post(route('books.switch', book.id));
</script>

<template>
    <Head title="খাতা" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-3 px-5 pt-4">
            <AppHeader title="খাতা" :back="route('more')">
                <template #right>
                    <button type="button" class="flex h-11 shrink-0 items-center gap-1.5 rounded-full bg-brand px-4 text-[15px] font-semibold text-white hover:bg-brand-dark" @click="createOpen = true">
                        <Plus :size="18" :stroke-width="2.5" aria-hidden="true" />{{ bn.actions.new }}
                    </button>
                </template>
            </AppHeader>

            <p class="text-sm text-ink-muted">সংসার আর ব্যবসার হিসাব আলাদা রাখতে আলাদা খাতা খুলুন।</p>

            <ul class="rounded-2xl border border-surface-border bg-white px-3.5">
                <li v-for="book in books" :key="book.id" class="flex min-h-[60px] items-center gap-2 border-b border-surface-divider last:border-b-0">
                    <button type="button" class="flex min-h-[60px] min-w-0 flex-grow items-center gap-3 text-left" :aria-current="book.current ? 'true' : undefined" @click="open(book)">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl" :class="book.current ? 'bg-brand text-white' : 'bg-brand-tint text-brand'" aria-hidden="true">
                            <Check v-if="book.current" :size="20" :stroke-width="2.5" />
                            <BookOpen v-else :size="20" :stroke-width="2" />
                        </span>
                        <span class="flex min-w-0 flex-col">
                            <span class="truncate text-[15px] font-medium">{{ book.name }}</span>
                            <span class="text-xs text-ink-muted">{{ book.current ? 'এখন খোলা আছে · ' : '' }}{{ money(book.balance) }}</span>
                        </span>
                    </button>
                    <button type="button" :aria-label="`${book.name} — নাম বদলান`" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-ink-muted" @click="startRename(book)">
                        <Pencil :size="18" :stroke-width="2" aria-hidden="true" />
                    </button>
                </li>
            </ul>
        </div>

        <BottomSheet v-model="createOpen" title="নতুন খাতা">
            <form class="flex flex-col gap-3" novalidate @submit.prevent="create">
                <TextField id="book-name" v-model="createForm.name" label="খাতার নাম" placeholder="যেমন: ব্যবসার খাতা" required :error="createForm.errors.name" />
                <TextField id="book-cash" v-model="createForm.opening_balance" label="শুরুর ক্যাশ (ঐচ্ছিক)" inputmode="decimal" placeholder="০" :error="createForm.errors.opening_balance" />
                <PrimaryButton type="submit" :loading="createForm.processing">খাতা খুলুন</PrimaryButton>
            </form>
        </BottomSheet>

        <BottomSheet v-model="renameOpen" title="খাতার নাম বদলান">
            <form class="flex flex-col gap-3" novalidate @submit.prevent="rename">
                <TextField id="rename" v-model="renameForm.name" label="খাতার নাম" required :error="renameForm.errors.name" />
                <PrimaryButton type="submit" :loading="renameForm.processing">{{ bn.actions.save }}</PrimaryButton>
            </form>
        </BottomSheet>
    </MobileLayout>
</template>
