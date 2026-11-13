<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Link } from '@inertiajs/vue3';
import PublicNavigation from '@/Components/PublicNavigation.vue';
</script>
<template>
    <div class="min-h-screen bg-[#f8f9f5] text-[#172d26]">
        <PublicNavigation />
        <main><slot /></main>
        <footer class="mx-auto mt-16 flex max-w-7xl flex-wrap items-center justify-between gap-4 border-t border-emerald-900/10 px-6 py-8 text-sm text-slate-500">
            <p>{{ t('A home for your next big idea.') }}</p>
            <div class="flex gap-6"><Link :href="route('home')">{{ t('Home') }}</Link><Link :href="route('themes')">{{ t('Themes') }}</Link><Link :href="route('vendor.register')">{{ t('Build your store') }}</Link></div>
        </footer>
    </div>
</template>
