<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { exportCsv, index, store } from '@/routes/loans';
import LoanDataTable from './LoanDataTable.vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Prestiti', href: index() }],
    },
});

defineProps({
    loans: { type: Object, required: true },
    filters: { type: Object, required: true },
    books: { type: Array, required: true },
    students: { type: Array, required: true },
});

const open = ref(false);
const form = useForm({ book_id: '', student_id: '' });

function openForm() {
    form.reset();
    form.clearErrors();
    open.value = true;
}

function saveLoan() {
    form.submit(store(), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}
</script>

<template>
    <Head title="Prestiti" />

    <section class="flex min-w-0 flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-semibold">Prestiti</h1>
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline">
                    <a
                        :href="
                            exportCsv.url({
                                query: {
                                    q: filters.q || null,
                                    prestito: filters.prestito,
                                },
                            })
                        "
                    >
                        <Download aria-hidden="true" />
                        Esporta CSV
                    </a>
                </Button>
                <Button
                    :disabled="!books.length || !students.length"
                    @click="openForm"
                    >Nuovo prestito</Button
                >
            </div>
        </header>

        <p v-if="!books.length" class="text-sm text-muted-foreground">
            Nessun libro con copie disponibili.
        </p>
        <p v-if="!students.length" class="text-sm text-muted-foreground">
            Aggiungi almeno uno studente per registrare un prestito.
        </p>

        <div class="rounded-xl border bg-card text-card-foreground">
            <CatalogSearch
                :endpoint="index.url()"
                :query="filters.q"
                placeholder="Cerca per libro o studente"
            />
            <LoanDataTable
                :loans="loans"
                :search-active="Boolean(filters.q)"
                :selected-loan-id="filters.prestito"
            />
        </div>
    </section>

    <Dialog :open="open" @update:open="!form.processing && (open = $event)">
        <DialogContent :show-close-button="!form.processing">
            <DialogHeader>
                <DialogTitle>Nuovo prestito</DialogTitle>
                <DialogDescription
                    >Seleziona il libro e lo studente. Il prestito verrà
                    registrato con la data di oggi.</DialogDescription
                >
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="saveLoan">
                <div class="grid gap-1.5">
                    <Label for="loan-book">Libro</Label>
                    <Select v-model="form.book_id">
                        <SelectTrigger
                            id="loan-book"
                            class="w-full"
                            :aria-invalid="Boolean(form.errors.book_id)"
                        >
                            <SelectValue placeholder="Seleziona un libro" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="book in books"
                                :key="book.id"
                                :value="String(book.id)"
                            >
                                {{ book.title }} · {{ book.author }} ({{
                                    book.available_copies
                                }}
                                disp.)
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.book_id" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="loan-student">Studente</Label>
                    <Select v-model="form.student_id">
                        <SelectTrigger
                            id="loan-student"
                            class="w-full"
                            :aria-invalid="Boolean(form.errors.student_id)"
                        >
                            <SelectValue placeholder="Seleziona uno studente" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="student in students"
                                :key="student.id"
                                :value="String(student.id)"
                            >
                                {{ student.last_name }}
                                {{ student.first_name }} ({{
                                    student.school_class
                                }})
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.student_id" />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                        @click="open = false"
                        >Annulla</Button
                    >
                    <Button
                        type="submit"
                        :disabled="
                            form.processing || !form.book_id || !form.student_id
                        "
                        >Registra prestito</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
