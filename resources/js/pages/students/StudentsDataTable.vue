<script setup>
import CatalogPagination from '@/components/CatalogPagination.vue';
import { Button } from '@/components/ui/button';

defineProps({
    students: { type: Object, required: true },
    searchActive: { type: Boolean, default: false },
});

defineEmits(['edit', 'remove']);
</script>

<template>
    <div v-if="students.data.length" class="overflow-x-auto">
        <table class="w-full text-sm">
            <caption class="sr-only">
                Elenco degli studenti
            </caption>
            <thead class="border-b bg-muted/50 text-left">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Cognome</th>
                    <th scope="col" class="px-4 py-3 font-medium">Nome</th>
                    <th scope="col" class="px-4 py-3 font-medium">Classe</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">
                        Azioni
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <tr v-for="student in students.data" :key="student.id">
                    <th scope="row" class="px-4 py-3 text-left font-medium">
                        {{ student.last_name }}
                    </th>
                    <td class="px-4 py-3">{{ student.first_name }}</td>
                    <td class="px-4 py-3">{{ student.school_class }}</td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-2">
                            <Button
                                size="sm"
                                variant="outline"
                                :aria-label="
                                    'Modifica ' +
                                    student.first_name +
                                    ' ' +
                                    student.last_name
                                "
                                @click="$emit('edit', student)"
                            >
                                Modifica
                            </Button>
                            <Button
                                size="sm"
                                variant="destructive"
                                :aria-label="
                                    'Elimina ' +
                                    student.first_name +
                                    ' ' +
                                    student.last_name
                                "
                                @click="$emit('remove', student)"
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
                ? 'Nessuno studente corrisponde alla ricerca.'
                : 'Nessuno studente da mostrare.'
        }}
    </p>

    <CatalogPagination :page="students" label="Paginazione degli studenti" />
</template>
