<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head } from "@inertiajs/vue3";
import StorefrontLayout from "@/Layouts/StorefrontLayout.vue";
import ThemeSectionRenderer from "@/Components/ThemeSectionRenderer.vue";
defineProps({ store: Object, content: Object, preview: Boolean, previewTheme: Object });
</script>

<template>
    <div>
        <Head :title="content.seo_title || content.title || store.name">
            <meta v-if="content.seo_description" name="description" :content="content.seo_description" />
            <meta v-if="content.robots_noindex || preview" name="robots" content="noindex,nofollow" />
        </Head>
        <StorefrontLayout :store="store" :preview="preview" :theme-override="previewTheme">
            <div v-if="preview" class="sticky top-20 z-20 border-b border-amber-200 bg-amber-50 px-5 py-3 text-center text-xs font-semibold text-amber-900">{{ t('Private draft preview · Purchases and forms are disabled') }}</div>
            <template v-if="content.sections?.length"><ThemeSectionRenderer v-for="section in content.sections" :key="section.id" :section="section" :store="store" :preview="preview" /></template>
            <section v-else class="mx-auto max-w-5xl px-5 py-24 text-center"><h1 class="text-4xl font-semibold tracking-tight">{{ content.title || store.name }}</h1><p class="mt-4 text-slate-600">{{ store.settings?.tagline }}</p></section>
        </StorefrontLayout>
    </div>
</template>
