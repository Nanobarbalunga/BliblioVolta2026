<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import CatalogSearch from '@/components/CatalogSearch.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, index, store, update } from '@/routes/books';
import BooksDataTable from './BooksDataTable.vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Catalogo libri', href: index() }],
    },
});

defineProps({
    books: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const fields = [
    { name: 'title', label: 'Titolo', type: 'text', maxlength: 255 },
    { name: 'author', label: 'Autore', type: 'text', maxlength: 255 },
    { name: 'genre', label: 'Genere', type: 'text', maxlength: 255 },
    {
        name: 'publication_year',
        label: 'Anno di pubblicazione',
        type: 'number',
        min: 1,
        max: 9999,
    },
    {
        name: 'total_copies',
        label: 'Copie totali',
        type: 'number',
        min: 0,
        max: 4294967295,
    },
];

const bookForm = useForm({
    title: '',
    author: '',
    genre: '',
    publication_year: '',
    total_copies: 1,
});
const deleteForm = useForm({});
const formOpen = ref(false);
const deleteOpen = ref(false);
const editingId = ref(null);
const bookToDelete = ref(null);

function openBookForm(book = null) {
    editingId.value = book?.id ?? null;
    bookForm.reset();
    bookForm.clearErrors();

    if (book) {
        for (const { name } of fields) {
            bookForm[name] = book[name];
        }
    }

    formOpen.value = true;
}

function saveBook() {
    const action = editingId.value === null ? store() : update(editingId.value);

    bookForm.submit(action, {
        preserveScroll: true,
        onSuccess: () => {
            formOpen.value = false;
        },
    });
}

function confirmDeletion(book) {
    bookToDelete.value = book;
    deleteForm.clearErrors();
    deleteOpen.value = true;
}

function deleteBook() {
    if (!bookToDelete.value) {
        return;
    }

    deleteForm.submit(destroy(bookToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Catalogo libri" />

    <section class="flex min-w-0 flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-semibold">Catalogo libri</h1>
            <Button @click="openBookForm()">Nuovo libro</Button>
        </header>

        <div class="rounded-xl border bg-card text-card-foreground">
            <CatalogSearch
                :endpoint="index.url()"
                :query="filters.q"
                placeholder="Cerca per titolo o autore"
            />
            <BooksDataTable
                :books="books"
                :search-active="Boolean(filters.q)"
                @edit="openBookForm"
                @remove="confirmDeletion"
            />
        </div>
    </section>

    <Dialog
        :open="formOpen"
        @update:open="!bookForm.processing && (formOpen = $event)"
    >
        <DialogContent :show-close-button="!bookForm.processing">
            <DialogHeader>
                <DialogTitle>{{
                    editingId === null ? 'Nuovo libro' : 'Modifica libro'
                }}</DialogTitle>
                <DialogDescription
                    >Compila tutti i campi del libro.</DialogDescription
                >
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="saveBook">
                <div
                    v-for="field in fields"
                    :key="field.name"
                    class="grid gap-1.5"
                >
                    <Label :for="field.name">{{ field.label }}</Label>
                    <Input
                        :id="field.name"
                        v-model="bookForm[field.name]"
                        :name="field.name"
                        :type="field.type"
                        :maxlength="field.maxlength"
                        :min="field.min"
                        :max="field.max"
                        :aria-invalid="Boolean(bookForm.errors[field.name])"
                        :aria-describedby="
                            bookForm.errors[field.name]
                                ? field.name + '-error'
                                : undefined
                        "
                        required
                    />
                    <InputError
                        :id="field.name + '-error'"
                        :message="bookForm.errors[field.name]"
                    />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="bookForm.processing"
                        @click="formOpen = false"
                    >
                        Annulla
                    </Button>
                    <Button type="submit" :disabled="bookForm.processing"
                        >Salva libro</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <Dialog
        :open="deleteOpen"
        @update:open="!deleteForm.processing && (deleteOpen = $event)"
    >
        <DialogContent :show-close-button="!deleteForm.processing">
            <DialogHeader>
                <DialogTitle>Elimina libro</DialogTitle>
                <DialogDescription>
                    Vuoi rimuovere «{{ bookToDelete?.title }}» dal catalogo? Lo
                    storico dei prestiti viene conservato.
                </DialogDescription>
            </DialogHeader>
            <InputError role="alert" :message="deleteForm.errors.book" />
            <DialogFooter>
                <Button
                    variant="outline"
                    :disabled="deleteForm.processing"
                    @click="deleteOpen = false"
                >
                    Annulla
                </Button>
                <Button
                    variant="destructive"
                    :disabled="deleteForm.processing"
                    @click="deleteBook"
                >
                    Elimina libro
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
