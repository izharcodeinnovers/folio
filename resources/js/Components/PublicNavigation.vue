<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DisplayPreferences from "@/Components/DisplayPreferences.vue";
import { Link, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import Icon from '@/Components/Icon.vue';
const page = usePage();
const open = ref(false);
</script>
<template>
    <header class="mx-auto max-w-7xl px-5 py-6 sm:px-6">
        <div class="flex items-center justify-between gap-4">
            <Link :href="route('home')" class="text-3xl font-bold tracking-tight">{{ page.props.platformSettings?.brand_name && page.props.platformSettings.brand_name !== 'Laravel' ? page.props.platformSettings.brand_name : t('folio') }}<span class="text-emerald-500">.</span></Link>
            <nav :aria-label="t(&quot;Main navigation&quot;)" class="hidden items-center gap-7 text-sm text-slate-600 lg:flex">
                <Link :href="route('home') + '#possibilities'">{{ t('The possibilities') }}</Link>
                <Link :href="route('themes')" :aria-current="page.url.startsWith('/themes') ? 'page' : undefined" class="font-semibold text-emerald-800">{{ t('Themes') }}</Link>
                <Link :href="route('plans')">{{ t('Plans & pricing') }}</Link>
                <Link :href="route('home') + '#stores'">{{ t('Our community') }}</Link>
            </nav>
            <div class="flex flex-wrap items-center gap-2 sm:gap-4">
                <DisplayPreferences />
                <Link :href="route('login')" class="hidden text-sm font-semibold sm:block">{{ t('Log in') }}</Link>
                <Link :href="route('vendor.register')" class="btn-primary !px-4 !text-xs sm:!text-sm">{{ t('Start your story') }}</Link>
                <button type="button" class="rounded-lg p-2 lg:hidden" :aria-expanded="open" aria-controls="public-navigation" :aria-label="t(&quot;Toggle navigation&quot;)" @click="open = !open"><Icon :name="open ? 'close' : 'menu'" :size="22" /></button>
            </div>
        </div>
        <nav v-if="open" id="public-navigation" :aria-label="t(&quot;Mobile navigation&quot;)" class="mt-5 grid gap-4 rounded-2xl border border-emerald-900/10 bg-white p-5 text-sm lg:hidden" @click="open = false">
            <Link :href="route('themes')" class="font-semibold text-emerald-800">{{ t('Themes') }}</Link>
            <Link :href="route('home') + '#possibilities'">{{ t('The possibilities') }}</Link>
            <Link :href="route('plans')">{{ t('Plans & pricing') }}</Link>
            <Link :href="route('home') + '#stores'">{{ t('Our community') }}</Link>
            <Link :href="route('login')">{{ t('Log in') }}</Link>
        </nav>
    </header>
</template>
