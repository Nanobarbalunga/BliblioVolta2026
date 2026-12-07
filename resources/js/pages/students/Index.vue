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
import { destroy, index, store, update } from '@/routes/students';
import StudentsDataTable from './StudentsDataTable.vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Studenti', href: index() }],
    },
});

defineProps({
    students: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const fields = [
    { name: 'first_name', label: 'Nome' },
    { name: 'last_name', label: 'Cognome' },
    { name: 'school_class', label: 'Classe' },
];

const studentForm = useForm({
    first_name: '',
    last_name: '',
    school_class: '',
});
const deleteForm = useForm({});
const formOpen = ref(false);
const deleteOpen = ref(false);
const editingId = ref(null);
const studentToDelete = ref(null);

function openStudentForm(student = null) {
    editingId.value = student?.id ?? null;
    studentForm.reset();
    studentForm.clearErrors();

    if (student) {
        for (const { name } of fields) {
            studentForm[name] = student[name];
        }
    }

    formOpen.value = true;
}

function saveStudent() {
    const action = editingId.value === null ? store() : update(editingId.value);

    studentForm.submit(action, {
        preserveScroll: true,
        onSuccess: () => {
            formOpen.value = false;
        },
    });
}

function confirmDeletion(student) {
    studentToDelete.value = student;
    deleteForm.clearErrors();
    deleteOpen.value = true;
}

function deleteStudent() {
    if (!studentToDelete.value) {
        return;
    }

    deleteForm.submit(destroy(studentToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Studenti" />

    <section class="flex min-w-0 flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-semibold">Studenti</h1>
            <Button @click="openStudentForm()">Nuovo studente</Button>
        </header>

        <div class="rounded-xl border bg-card text-card-foreground">
            <CatalogSearch
                :endpoint="index.url()"
                :query="filters.q"
                placeholder="Cerca per nome, cognome o classe"
            />
            <StudentsDataTable
                :students="students"
                :search-active="Boolean(filters.q)"
                @edit="openStudentForm"
                @remove="confirmDeletion"
            />
        </div>
    </section>

    <Dialog
        :open="formOpen"
        @update:open="!studentForm.processing && (formOpen = $event)"
    >
        <DialogContent :show-close-button="!studentForm.processing">
            <DialogHeader>
                <DialogTitle>{{
                    editingId === null ? 'Nuovo studente' : 'Modifica studente'
                }}</DialogTitle>
                <DialogDescription
                    >Compila tutti i campi dello studente.</DialogDescription
                >
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="saveStudent">
                <div
                    v-for="field in fields"
                    :key="field.name"
                    class="grid gap-1.5"
                >
                    <Label :for="field.name">{{ field.label }}</Label>
                    <Input
                        :id="field.name"
                        v-model="studentForm[field.name]"
                        :name="field.name"
                        maxlength="255"
                        :aria-invalid="Boolean(studentForm.errors[field.name])"
                        :aria-describedby="
                            studentForm.errors[field.name]
                                ? field.name + '-error'
                                : undefined
                        "
                        required
                    />
                    <InputError
                        :id="field.name + '-error'"
                        :message="studentForm.errors[field.name]"
                    />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="studentForm.processing"
                        @click="formOpen = false"
                    >
                        Annulla
                    </Button>
                    <Button type="submit" :disabled="studentForm.processing"
                        >Salva studente</Button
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
                <DialogTitle>Elimina studente</DialogTitle>
                <DialogDescription>
                    Vuoi eliminare la scheda di
                    {{ studentToDelete?.first_name }}
                    {{ studentToDelete?.last_name }}?
                </DialogDescription>
            </DialogHeader>
            <InputError role="alert" :message="deleteForm.errors.student" />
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
                    @click="deleteStudent"
                >
                    Elimina studente
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
