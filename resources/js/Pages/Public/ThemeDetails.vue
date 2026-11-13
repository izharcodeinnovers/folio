<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Icon from '@/Components/Icon.vue';
defineProps({ theme: Object });
</script>
<template>
    <PublicLayout>
        <Head :title="`${theme.name} storefront theme`" />
        <section class="mx-auto max-w-7xl px-5 py-10 sm:px-6">
            <Link :href="route('themes')" class="text-sm text-slate-500">{{ t('← All themes') }}</Link>
            <div class="mt-8 grid items-start gap-10 lg:grid-cols-[1.4fr_1fr]">
                <Link :href="theme.preview_url" class="overflow-hidden rounded-3xl border border-emerald-900/10 bg-white shadow-sm">
                    <img v-if="theme.thumbnail" :src="theme.thumbnail" :alt="`${theme.name} theme collection`" width="1000" height="750" class="aspect-[4/3] w-full object-cover" />
                    <div v-else class="flex aspect-[4/3] items-center justify-center bg-emerald-50 text-4xl font-serif">{{ theme.name }}</div>
                    <div class="flex items-center justify-between p-6 text-sm font-semibold">{{ t('Explore the live storefront') }}<Icon name="arrow" :size="20" /></div>
                </Link>
                <div class="py-3">
                    <p class="text-xs uppercase tracking-widest text-emerald-700">{{ t('Storefront theme ·') }}{{ theme.version }}</p>
                    <h1 class="mt-4 text-5xl font-medium tracking-tight">{{ theme.name }}</h1>
                    <p class="mt-5 text-base leading-8 text-slate-500">{{ theme.description }}</p>
                    <div class="mt-6 flex flex-wrap gap-2"><span v-for="type in theme.store_types" :key="type.slug" class="rounded-full border border-emerald-900/10 px-3 py-1.5 text-xs">{{ type.name }}</span></div>
                    <div class="mt-8 flex flex-wrap gap-3"><Link :href="theme.preview_url" class="btn-primary">{{ t('Live Preview') }}<Icon name="arrow" :size="17" /></Link><Link :href="route('vendor.register', { theme_id: theme.id })" class="btn-secondary">{{ t('Create your store') }}</Link></div>
                    <p class="mt-4 text-xs leading-6 text-slate-500">{{ t('Preview with sample content in desktop, tablet, and mobile sizes. Customize your theme after creating a store.') }}</p>
                    <h2 class="mt-10 text-lg font-semibold">{{ t('Make every section your own') }}</h2>
                    <div class="mt-4 flex flex-wrap gap-2"><span v-for="section in theme.sections" :key="section" class="rounded-lg bg-white px-3 py-2 text-xs text-slate-600">{{ section }}</span></div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
