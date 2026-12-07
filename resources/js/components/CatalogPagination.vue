<script setup>
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

defineProps({
    page: { type: Object, required: true },
    label: { type: String, required: true },
});
</script>

<template>
    <nav
        v-if="page.last_page > 1 || page.prev_page_url"
        :aria-label="label"
        class="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3 text-sm"
    >
        <span class="text-muted-foreground"
            >Pagina {{ page.current_page }} di {{ page.last_page }}</span
        >
        <div class="flex gap-2">
            <Button
                v-if="page.prev_page_url"
                as-child
                size="sm"
                variant="outline"
            >
                <Link :href="page.prev_page_url">Precedente</Link>
            </Button>
            <Button
                v-if="page.next_page_url"
                as-child
                size="sm"
                variant="outline"
            >
                <Link :href="page.next_page_url">Successiva</Link>
            </Button>
        </div>
    </nav>
</template>
