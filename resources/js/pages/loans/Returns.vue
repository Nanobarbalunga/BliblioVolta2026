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
import { index, update } from '@/routes/returns';
import LoanDataTable from './LoanDataTable.vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Restituzioni', href: index() }],
    },
});

const props = defineProps({
    loans: { type: Object, required: true },
    filters: { type: Object, required: true },
    today: { type: String, required: true },
});

const open = ref(false);
const selectedLoan = ref(null);
const form = useForm({ returned_on: '' });

function openForm(loan) {
    selectedLoan.value = loan;
    form.returned_on = props.today;
    form.clearErrors();
    open.value = true;
}

function saveReturn() {
    if (!selectedLoan.value) {
        return;
    }

    const action = update(selectedLoan.value.id, {
        query: { prestito: props.filters.prestito },
    });

    form.submit(action, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}
</script>

<template>
    <Head title="Restituzioni" />

    <section class="flex min-w-0 flex-col gap-5 p-4 md:p-6">
        <h1 class="text-2xl font-semibold">Restituzioni</h1>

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
                show-return-action
                @return-loan="openForm"
            />
        </div>
    </section>

    <Dialog :open="open" @update:open="!form.processing && (open = $event)">
        <DialogContent :show-close-button="!form.processing">
            <DialogHeader>
                <DialogTitle>Registra restituzione</DialogTitle>
                <DialogDescription
                    >{{ selectedLoan?.book }} ·
                    {{ selectedLoan?.student }}</DialogDescription
                >
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="saveReturn">
                <div class="grid gap-1.5">
                    <Label for="returned-on">Data di restituzione</Label>
                    <Input
                        id="returned-on"
                        v-model="form.returned_on"
                        type="date"
                        :min="selectedLoan?.borrowed_on"
                        :max="today"
                        :aria-invalid="Boolean(form.errors.returned_on)"
                        required
                    />
                    <InputError :message="form.errors.returned_on" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                        @click="open = false"
                        >Annulla</Button
                    >
                    <Button type="submit" :disabled="form.processing"
                        >Conferma restituzione</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
