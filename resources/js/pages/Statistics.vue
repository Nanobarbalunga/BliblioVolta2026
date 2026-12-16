<script setup>
import { Head } from '@inertiajs/vue3';
import { statistics } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Statistiche', href: statistics() }],
    },
});

defineProps({
    totalLoans: { type: Number, required: true },
    openCount: { type: Number, required: true },
    overdueCount: { type: Number, required: true },
    overduePercent: { type: Number, required: true },
    loanPeriodDays: { type: Number, required: true },
    topBooks: { type: Array, required: true },
    categories: { type: Array, required: true },
});

const percentage = new Intl.NumberFormat('it-IT', {
    style: 'percent',
    maximumFractionDigits: 1,
});
</script>

<template>
    <Head title="Statistiche" />

    <section class="flex min-w-0 flex-col gap-5 p-4 md:p-6">
        <h1 class="text-2xl font-semibold">Statistiche</h1>

        <div class="grid gap-4 sm:grid-cols-2">
            <section class="rounded-xl border bg-card p-5 text-card-foreground">
                <h2 class="text-sm font-medium">Prestiti registrati</h2>
                <p class="mt-2 text-3xl font-semibold tabular-nums">
                    {{ totalLoans }}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ openCount }} ancora aperti
                </p>
            </section>

            <section class="rounded-xl border bg-card p-5 text-card-foreground">
                <h2 class="text-sm font-medium">Prestiti aperti in ritardo</h2>
                <p class="mt-2 text-3xl font-semibold tabular-nums">
                    {{ percentage.format(overduePercent / 100) }}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ overdueCount }} su {{ openCount }} prestiti aperti. Il
                    ritardo scatta dopo {{ loanPeriodDays }} giorni.
                </p>
            </section>
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-2">
            <section
                class="min-w-0 rounded-xl border bg-card p-5 text-card-foreground"
            >
                <h2 class="font-semibold">I 10 libri più prestati</h2>
                <p
                    v-if="!topBooks.length"
                    class="mt-3 text-sm text-muted-foreground"
                >
                    Nessun prestito registrato.
                </p>
                <ol
                    v-else
                    class="mt-2 list-decimal divide-y ps-6 marker:text-sm marker:text-muted-foreground"
                >
                    <li v-for="book in topBooks" :key="book.id" class="ps-1">
                        <div
                            class="flex items-start justify-between gap-3 py-3"
                        >
                            <div class="min-w-0 wrap-break-word">
                                <p class="text-sm font-medium">
                                    {{ book.title }}
                                </p>
                                <p class="text-sm text-muted-foreground">
                                    {{ book.author }}
                                </p>
                            </div>
                            <span class="shrink-0 text-sm tabular-nums">
                                {{ book.loanCount }}
                                {{
                                    book.loanCount === 1
                                        ? 'prestito'
                                        : 'prestiti'
                                }}
                            </span>
                        </div>
                    </li>
                </ol>
            </section>

            <section
                class="min-w-0 rounded-xl border bg-card p-5 text-card-foreground"
            >
                <h2 class="font-semibold">Prestiti per categoria</h2>
                <p
                    v-if="!categories.length"
                    class="mt-3 text-sm text-muted-foreground"
                >
                    Nessun prestito registrato.
                </p>
                <template v-else>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Quota sul totale dei prestiti registrati, incluse le
                        restituzioni.
                    </p>
                    <ul class="mt-4 space-y-4">
                        <li
                            v-for="category in categories"
                            :key="category.genre"
                        >
                            <div
                                class="flex items-start justify-between gap-3 text-sm"
                            >
                                <span
                                    class="min-w-0 font-medium wrap-break-word"
                                    >{{ category.genre }}</span
                                >
                                <span class="shrink-0 tabular-nums">
                                    {{
                                        percentage.format(
                                            category.percentage / 100,
                                        )
                                    }}
                                    · {{ category.loanCount }}
                                </span>
                            </div>
                            <div
                                aria-hidden="true"
                                class="mt-2 h-2 overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    class="h-full rounded-full bg-primary"
                                    :style="{
                                        width: category.percentage + '%',
                                    }"
                                />
                            </div>
                        </li>
                    </ul>
                </template>
            </section>
        </div>
    </section>
</template>
