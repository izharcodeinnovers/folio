<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Link } from "@inertiajs/vue3";
defineProps({ data: Object });
function label(text) {
    return text.replace("&laquo;", "‹").replace("&raquo;", "›");
}
</script>
<template>
    <div
        class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4"
    >
        <p class="text-xs text-slate-500">
            {{ data.from || 0 }}–{{ data.to || 0 }}{{ t('of') }}{{ data.total }}{{ t('results') }}</p>
        <nav class="flex flex-wrap gap-1" :aria-label="t(&quot;Pagination&quot;)">
            <template v-for="(link, i) in data.links" :key="i"
                ><Link
                    v-if="link.url"
                    :href="link.url"
                    :aria-current="link.active ? 'page' : undefined"
                    preserve-scroll
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-slate-200 px-3 py-2 text-sm"
                    :class="
                        link.active
                            ? 'bg-[#23634e] text-white'
                            : 'text-slate-500 hover:bg-slate-100'
                    "
                    >{{ label(link.label) }}</Link
                ><span v-else class="px-3 py-2 text-xs text-slate-300">{{
                    label(link.label)
                }}</span></template
            >
        </nav>
    </div>
</template>
