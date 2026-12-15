<script setup>
import { Link } from '@inertiajs/vue3';
import CatalogPagination from '@/components/CatalogPagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index as loansIndex } from '@/routes/loans';
import { index as returnsIndex } from '@/routes/returns';

defineProps({
    loans: { type: Object, required: true },
    searchActive: { type: Boolean, default: false },
    selectedLoanId: { type: Number, default: null },
    showReturnAction: { type: Boolean, default: false },
    showOverdueDays: { type: Boolean, default: false },
});

defineEmits(['return-loan']);

function formatDate(value) {
    return value.split('-').reverse().join('/');
}
</script>

<template>
    <div
        v-if="selectedLoanId"
        class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-2 text-sm"
    >
        <span>Prestito #{{ selectedLoanId }}</span>
        <Button as-child size="sm" variant="ghost">
            <Link :href="showReturnAction ? returnsIndex() : loansIndex()"
                >Azzera selezione</Link
            >
        </Button>
    </div>

    <div v-if="loans.data.length" class="overflow-x-auto">
        <table class="w-full text-sm">
            <caption class="sr-only">
                Elenco dei prestiti
            </caption>
            <thead class="border-b bg-muted/50 text-left">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Libro</th>
                    <th scope="col" class="px-4 py-3 font-medium">Studente</th>
                    <th scope="col" class="px-4 py-3 font-medium">Classe</th>
                    <th scope="col" class="px-4 py-3 font-medium">
                        Data prestito
                    </th>
                    <th scope="col" class="px-4 py-3 font-medium">
                        Restituzione
                    </th>
                    <th
                        v-if="showOverdueDays"
                        scope="col"
                        class="px-4 py-3 text-right font-medium"
                    >
                        Giorni di ritardo
                    </th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">
                        Azioni
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <tr v-for="loan in loans.data" :key="loan.id">
                    <th scope="row" class="px-4 py-3 text-left font-medium">
                        {{ loan.book }}
                    </th>
                    <td class="px-4 py-3">{{ loan.student }}</td>
                    <td class="px-4 py-3">{{ loan.school_class }}</td>
                    <td class="px-4 py-3 tabular-nums">
                        <time :datetime="loan.borrowed_on">{{
                            formatDate(loan.borrowed_on)
                        }}</time>
                    </td>
                    <td class="px-4 py-3">
                        <time
                            v-if="loan.returned_on"
                            :datetime="loan.returned_on"
                            >{{ formatDate(loan.returned_on) }}</time
                        >
                        <Badge v-else variant="secondary">In prestito</Badge>
                    </td>
                    <td
                        v-if="showOverdueDays"
                        class="px-4 py-3 text-right tabular-nums"
                    >
                        {{ loan.days_overdue }}
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap justify-end gap-2">
                            <Button
                                v-if="showReturnAction && !loan.returned_on"
                                size="sm"
                                variant="outline"
                                @click="$emit('return-loan', loan)"
                            >
                                Registra restituzione
                            </Button>
                            <Button as-child size="sm" variant="outline">
                                <Link
                                    v-if="showReturnAction"
                                    :href="
                                        loansIndex({
                                            query: { prestito: loan.id },
                                        })
                                    "
                                    >Vai al prestito</Link
                                >
                                <Link
                                    v-else
                                    :href="
                                        returnsIndex({
                                            query: { prestito: loan.id },
                                        })
                                    "
                                    >Vai alla restituzione</Link
                                >
                            </Button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <p v-else class="p-6 text-sm text-muted-foreground">
        <template v-if="searchActive || selectedLoanId"
            >Nessun prestito corrisponde alla ricerca.</template
        >
        <template v-else-if="showReturnAction"
            >Nessun prestito da restituire.</template
        >
        <template v-else-if="showOverdueDays"
            >Nessun prestito in ritardo.</template
        >
        <template v-else>Nessun prestito registrato.</template>
    </p>

    <CatalogPagination :page="loans" label="Paginazione dei prestiti" />
</template>
