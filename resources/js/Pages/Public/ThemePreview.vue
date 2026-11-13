<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
defineProps({ theme: Object });
const mode = ref('desktop');
const loaded = ref(false);
const width = computed(() => ({ desktop: '100%', tablet: '768px', mobile: '390px' })[mode.value]);
</script>
<template>
    <div class="flex h-dvh min-h-[400px] flex-col bg-slate-100">
        <Head :title="`${theme.name} — Live Preview`" />
        <header class="z-10 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 shadow-sm">
            <div class="flex items-center gap-4"><Link :href="route('themes')" class="text-sm text-slate-500" :aria-label="t(&quot;Back to themes&quot;)">{{ t('← Themes') }}</Link><Link :href="theme.details_url" class="text-sm font-semibold text-slate-900">{{ theme.name }}</Link></div>
            <div class="flex rounded-xl bg-slate-100 p-1" :aria-label="t(&quot;Preview device size&quot;)"><button v-for="device in ['desktop', 'tablet', 'mobile']" :key="device" class="rounded-lg px-3 py-2 text-xs capitalize transition" :class="mode === device ? 'bg-white font-semibold text-emerald-800 shadow-sm' : 'text-slate-500'" :aria-pressed="mode === device" @click="mode = device">{{ device }}</button></div>
            <Link :href="route('vendor.register', { theme_id: theme.id })" class="btn-primary !min-h-9 !px-3 !py-2 !text-xs">{{ t('Create your store') }}</Link>
        </header>
        <p class="px-4 py-2 text-center text-[11px] text-slate-500">{{ t('Interactive demo · Explore collections and products. Purchases and account actions are disabled.') }}</p>
        <main class="relative min-h-0 flex-1 px-0 pb-0 sm:px-4 sm:pb-4">
            <div v-if="!loaded" role="status" class="absolute inset-0 flex items-center justify-center text-sm text-slate-500">{{ t('Loading storefront…') }}</div>
            <iframe :src="theme.frame_url" :title="`${theme.name} ${mode} storefront preview`" class="relative mx-auto h-full max-w-full border-0 bg-white shadow-xl transition-[width] duration-300 motion-reduce:transition-none sm:rounded-xl" :style="{ width }" @load="loaded = true"></iframe>
        </main>
    </div>
</template>
