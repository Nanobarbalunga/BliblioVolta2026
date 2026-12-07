<script setup>
import CatalogPagination from '@/components/CatalogPagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

defineProps({
    loans: { type: Object, required: true },
    searchActive: { type: Boolean, default: false },
    showReturnAction: { type: Boolean, default: false },
});

defineEmits(['return-loan']);

function formatDate(value) {
    return value.split('-').reverse().join('/');
}
</script>

<template>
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
                    <th
                        v-if="showReturnAction"
                        scope="col"
                        class="px-4 py-3 text-right font-medium"
                    >
                        Azioni
                    </th>
                    <th v-else scope="col" class="px-4 py-3 font-medium">
                        Restituzione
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
                    <td v-if="showReturnAction" class="px-4 py-3 text-right">
                        <Button
                            size="sm"
                            variant="outline"
                            @click="$emit('return-loan', loan)"
                        >
                            Registra restituzione
                        </Button>
                    </td>
                    <td v-else class="px-4 py-3">
                        <time
                            v-if="loan.returned_on"
                            :datetime="loan.returned_on"
                            >{{ formatDate(loan.returned_on) }}</time
                        >
                        <Badge v-else variant="secondary">In prestito</Badge>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <p v-else class="p-6 text-sm text-muted-foreground">
        <template v-if="searchActive"
            >Nessun prestito corrisponde alla ricerca.</template
        >
        <template v-else-if="showReturnAction"
            >Nessun prestito da restituire.</template
        >
        <template v-else>Nessun prestito registrato.</template>
    </p>

    <CatalogPagination :page="loans" label="Paginazione dei prestiti" />
</template>
