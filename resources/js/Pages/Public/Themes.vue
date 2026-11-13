<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import Icon from '@/Components/Icon.vue';
const props = defineProps({ themes: Array });
const search = ref('');
const storeType = ref('');
const types = computed(() => [...new Map(props.themes.flatMap(theme => theme.store_types).map(type => [type.slug, type])).values()]);
const filtered = computed(() => props.themes.filter(theme => (!storeType.value || theme.store_types.some(type => type.slug === storeType.value)) && `${theme.name} ${theme.description || ''}`.toLowerCase().includes(search.value.toLowerCase())));
</script>
<template>
    <PublicLayout>
        <Head :title="t(&quot;Storefront themes&quot;)"><meta name="description" content="Find your storefront style. Explore our themes with interactive desktop, tablet, and mobile previews." /></Head>
        <section class="mx-auto max-w-7xl px-5 pb-12 pt-12 sm:px-6 sm:pt-20">
            <p class="text-xs font-semibold uppercase tracking-[.2em] text-emerald-700">{{ t('A look that feels like you') }}</p>
            <div class="mt-5 grid items-end gap-6 lg:grid-cols-[1.3fr_1fr]">
                <h1 class="text-4xl font-medium leading-tight tracking-tight sm:text-6xl">{{ t('Your products.') }}<br /><span class="font-serif italic text-emerald-800">{{ t('Their perfect setting.') }}</span></h1>
                <p class="max-w-lg text-base leading-8 text-slate-500">{{ t('From considered collections to everyday essentials, find a storefront made for your business. Take a look around before making it your own.') }}</p>
            </div>
            <div class="mt-10 flex flex-col gap-4 rounded-2xl border border-emerald-900/10 bg-white p-4 sm:flex-row sm:items-end">
                <label class="flex-1 text-xs font-semibold text-slate-600">{{ t('Find a theme') }}<input v-model="search" type="search" :placeholder="t(&quot;Search themes…&quot;)" class="mt-2 w-full rounded-xl border-slate-200" /></label>
                <label class="text-xs font-semibold text-slate-600 sm:w-64">{{ t('Your business') }}<select v-model="storeType" class="mt-2 w-full rounded-xl border-slate-200"><option value="">{{ t('All store types') }}</option><option v-for="type in types" :key="type.slug" :value="type.slug">{{ type.name }}</option></select></label>
            </div>
            <p class="mb-6 mt-7 text-sm text-slate-500" aria-live="polite">{{ filtered.length }} {{ filtered.length === 1 ? t('theme') : t('themes') }}{{ t('to explore') }}</p>
            <div class="grid gap-7 md:grid-cols-2 xl:grid-cols-3">
                <article v-for="theme in filtered" :key="theme.id" class="group overflow-hidden rounded-3xl border border-emerald-900/10 bg-white shadow-sm transition-shadow hover:shadow-lg">
                    <Link :href="theme.details_url" :aria-label="`Explore ${theme.name}`" class="block overflow-hidden border-b border-slate-100 bg-slate-50">
                        <div class="flex items-center gap-1.5 border-b border-black/5 bg-white px-4 py-3"><span v-for="dot in 3" :key="dot" class="h-2 w-2 rounded-full bg-slate-200"></span><span class="ms-2 text-[10px] uppercase tracking-wider text-slate-400">{{ theme.name }}</span></div>
                        <img v-if="theme.thumbnail" :src="theme.thumbnail" :alt="`${theme.name} storefront collection`" loading="lazy" width="640" height="400" class="aspect-[8/5] w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]" />
                        <div v-else class="flex aspect-[8/5] items-center justify-center bg-emerald-50 text-3xl font-serif">{{ theme.name }}</div>
                    </Link>
                    <div class="p-6">
                        <div class="flex items-center justify-between gap-3"><Link :href="theme.details_url" class="text-xl font-semibold">{{ theme.name }}</Link><div class="flex gap-1.5" :aria-label="t(&quot;Theme color palette&quot;)"><span v-for="(color, name) in theme.colors" :key="name" class="h-4 w-4 rounded-full border border-black/10" :style="{ backgroundColor: color }" :title="name"></span></div></div>
                        <p class="mt-3 min-h-12 text-sm leading-6 text-slate-500">{{ theme.description || t('A flexible storefront to make your own.') }}</p>
                        <div class="mt-4 flex flex-wrap gap-2"><span v-for="type in theme.store_types" :key="type.slug" class="rounded-full bg-[#f2f5ef] px-2.5 py-1 text-[11px] text-emerald-900">{{ type.name }}</span></div>
                        <div class="mt-6 flex items-center justify-between gap-3 border-t border-slate-100 pt-5"><span class="text-xs text-slate-400">{{ t('Version') }}{{ theme.version }}</span><Link :href="theme.preview_url" class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-800">{{ t('Live Preview') }}<Icon name="arrow" :size="16" /></Link></div>
                    </div>
                </article>
            </div>
            <div v-if="!filtered.length" class="rounded-3xl border border-dashed border-slate-300 p-14 text-center"><h2 class="text-xl font-semibold">{{ themes.length ? t('No matching themes') : t('New themes are on their way') }}</h2><p class="mt-3 text-sm text-slate-500">{{ themes.length ? t('Try another search or store type.') : t('Check back soon to explore the collection.') }}</p><button v-if="themes.length" class="btn-secondary mt-5" @click="search = ''; storeType = ''">{{ t('Clear filters') }}</button></div>
        </section>
    </PublicLayout>
</template>
