<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, Link } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
defineProps({ store: Object });
</script>
<template>
    <div>
        <Head :title="t(&quot;Your store&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;One business. Your own space.&quot;)"
            :description="t(&quot;Your vendor account owns one store.&quot;)"
            ><section class="panel p-8">
                <h2 class="text-2xl font-semibold">{{ store.name }}</h2>
                <p class="mt-3 text-sm text-slate-500">
                    {{ store.storefront_url }}
                </p>
                <Link :href="route('dashboard')" class="btn-primary mt-6"
                    >{{ t('Open my workspace →') }}</Link
                >
            </section></WorkspaceLayout
        >
    </div>
</template>
