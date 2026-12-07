<script setup>
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps({
    endpoint: { type: String, required: true },
    query: { type: String, required: true },
    placeholder: { type: String, required: true },
});

const search = ref(props.query);

watch(
    () => props.query,
    (value) => {
        search.value = value;
    },
);

function submitSearch() {
    const query = search.value.trim();

    router.get(props.endpoint, query === '' ? {} : { q: query }, {
        preserveScroll: true,
    });
}

function clearSearch() {
    search.value = '';
    submitSearch();
}
</script>

<template>
    <form
        role="search"
        aria-label="Ricerca"
        class="flex flex-wrap items-center gap-2 border-b p-4"
        @submit.prevent="submitSearch"
    >
        <Label for="catalog-search" class="sr-only">{{ placeholder }}</Label>
        <Input
            id="catalog-search"
            v-model="search"
            type="search"
            name="q"
            maxlength="100"
            :placeholder="placeholder"
            class="w-full sm:max-w-xs"
        />
        <Button type="submit" variant="outline">Cerca</Button>
        <Button v-if="query" type="button" variant="ghost" @click="clearSearch">
            Azzera ricerca
        </Button>
    </form>
</template>
