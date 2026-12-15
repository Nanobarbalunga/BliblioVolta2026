<script setup>
import { Head } from '@inertiajs/vue3';
import CatalogSearch from '@/components/CatalogSearch.vue';
import { overdue } from '@/routes/loans';
import LoanDataTable from './LoanDataTable.vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Ritardi', href: overdue() }],
    },
});

defineProps({
    loans: { type: Object, required: true },
    filters: { type: Object, required: true },
    loanPeriodDays: { type: Number, required: true },
});
</script>

<template>
    <Head title="Ritardi" />

    <section class="flex min-w-0 flex-col gap-5 p-4 md:p-6">
        <header class="space-y-1">
            <h1 class="text-2xl font-semibold">Prestiti in ritardo</h1>
            <p class="text-sm text-muted-foreground">
                Prestiti aperti da più di {{ loanPeriodDays }} giorni.
            </p>
        </header>

        <div class="rounded-xl border bg-card text-card-foreground">
            <CatalogSearch
                :endpoint="overdue.url()"
                :query="filters.q"
                placeholder="Cerca per libro o studente"
            />
            <LoanDataTable
                :loans="loans"
                :search-active="Boolean(filters.q)"
                show-overdue-days
            />
        </div>
    </section>
</template>
