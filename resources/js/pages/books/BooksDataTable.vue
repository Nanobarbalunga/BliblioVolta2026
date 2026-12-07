<script setup>
import CatalogPagination from '@/components/CatalogPagination.vue';
import { Button } from '@/components/ui/button';

defineProps({
    books: { type: Object, required: true },
    searchActive: { type: Boolean, default: false },
});

defineEmits(['edit', 'remove']);
</script>

<template>
    <div v-if="books.data.length" class="overflow-x-auto">
        <table class="w-full text-sm">
            <caption class="sr-only">
                Libri nel catalogo
            </caption>
            <thead class="border-b bg-muted/50 text-left">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Titolo</th>
                    <th scope="col" class="px-4 py-3 font-medium">Autore</th>
                    <th scope="col" class="px-4 py-3 font-medium">Genere</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">
                        Anno
                    </th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">
                        Copie totali
                    </th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">
                        Azioni
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <tr v-for="book in books.data" :key="book.id">
                    <th scope="row" class="px-4 py-3 text-left font-medium">
                        {{ book.title }}
                    </th>
                    <td class="px-4 py-3">{{ book.author }}</td>
                    <td class="px-4 py-3">{{ book.genre }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        {{ book.publication_year }}
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        {{ book.total_copies }}
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-2">
                            <Button
                                size="sm"
                                variant="outline"
                                :aria-label="'Modifica ' + book.title"
                                @click="$emit('edit', book)"
                            >
                                Modifica
                            </Button>
                            <Button
                                size="sm"
                                variant="destructive"
                                :aria-label="'Elimina ' + book.title"
                                @click="$emit('remove', book)"
                            >
                                Elimina
                            </Button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <p v-else class="p-6 text-sm text-muted-foreground">
        {{
            searchActive
                ? 'Nessun libro corrisponde alla ricerca.'
                : 'Nessun libro da mostrare.'
        }}
    </p>

    <CatalogPagination :page="books" label="Paginazione del catalogo" />
</template>
