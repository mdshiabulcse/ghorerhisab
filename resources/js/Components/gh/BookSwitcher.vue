<script setup>
import BottomSheet from '@/Components/gh/BottomSheet.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Check, ChevronDown, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const page = usePage();
const open = ref(false);

const current = computed(() => page.props.currentBook);
const books = computed(() => page.props.books ?? []);

const switchTo = (book) => {
    if (book.id === current.value?.id) {
        open.value = false;
        return;
    }
    router.post(route('books.switch', book.id), {}, { onFinish: () => (open.value = false) });
};
</script>

<template>
    <button
        type="button"
        class="relative flex h-9 max-w-[150px] items-center gap-1 rounded-[18px] bg-brand-soft px-3 text-sm text-white after:absolute after:inset-x-0 after:-inset-y-1 after:content-['']"
        aria-haspopup="dialog"
        :aria-label="`খাতা বদলান, এখন: ${current?.name ?? ''}`"
        @click="open = true"
    >
        <span class="truncate">{{ current?.name }}</span>
        <ChevronDown :size="14" :stroke-width="2.5" class="shrink-0" aria-hidden="true" />
    </button>

    <BottomSheet v-model="open" title="খাতা বাছাই করুন">
        <ul class="flex flex-col">
            <li v-for="book in books" :key="book.id">
                <button
                    type="button"
                    class="flex min-h-[52px] w-full items-center justify-between gap-3 border-b border-surface-divider text-left text-[15px]"
                    :aria-current="book.id === current?.id ? 'true' : undefined"
                    @click="switchTo(book)"
                >
                    <span :class="book.id === current?.id ? 'font-semibold text-brand' : ''">{{ book.name }}</span>
                    <Check v-if="book.id === current?.id" :size="20" :stroke-width="2" class="text-brand" aria-hidden="true" />
                </button>
            </li>
        </ul>
        <Link :href="route('books.index')" class="mt-3 flex min-h-touch items-center justify-center gap-2 rounded-field border-[1.5px] border-dashed border-surface-dash text-[15px] text-ink-2">
            <Plus :size="18" :stroke-width="2" aria-hidden="true" />
            নতুন খাতা / খাতা ম্যানেজ
        </Link>
    </BottomSheet>
</template>
