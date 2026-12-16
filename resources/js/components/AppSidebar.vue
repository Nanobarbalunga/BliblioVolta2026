<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BookDown,
    BookOpen,
    BookUp,
    ChartColumn,
    ClockAlert,
    FolderGit2,
    LayoutGrid,
    Users,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, statistics } from '@/routes';
import { index as booksIndex } from '@/routes/books';
import { index as loansIndex, overdue } from '@/routes/loans';
import { index as returnsIndex } from '@/routes/returns';
import { index as studentsIndex } from '@/routes/students';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Catalogo libri',
        href: booksIndex(),
        icon: BookOpen,
    },
    {
        title: 'Studenti',
        href: studentsIndex(),
        icon: Users,
    },
    {
        title: 'Prestiti',
        href: loansIndex(),
        icon: BookUp,
    },
    {
        title: 'Restituzioni',
        href: returnsIndex(),
        icon: BookDown,
    },
    {
        title: 'Ritardi',
        href: overdue(),
        icon: ClockAlert,
    },
    {
        title: 'Statistiche',
        href: statistics(),
        icon: ChartColumn,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
