<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed } from "vue";
const props = defineProps({ section: Object, allowedLayouts: { type: Array, default: () => ["standard"] } });
const layoutLabels = computed(() => {
    if (props.section.key === "categories") return { standard: "Category cards", grid: "Compact tiles", split: "Category details" };
    if (["featured_products", "new_arrivals", "bestsellers", "restaurant_menu"].includes(props.section.key)) return { standard: "Product cards", grid: "Compact grid", split: "Product list" };
    if (["hero", "promotion", "text_image", "custom_content"].includes(props.section.key)) return { standard: "Stacked", split: "Side by side", grid: "Compact split" };
    return {};
});
const layouts = computed(() => props.allowedLayouts.filter((layout) => layoutLabels.value[layout]));
const selectedLayout = computed({
    get: () => props.section.settings.layout || (["hero", "promotion", "text_image", "custom_content"].includes(props.section.key) ? "split" : "standard"),
    set: (value) => { props.section.settings.layout = value; },
});
function breakpoint(name) {
    if (!props.section.responsive) props.section.responsive = {};
    if (!props.section.responsive[name]) props.section.responsive[name] = { hidden: false };
    return props.section.responsive[name];
}
</script>
<template><div class="space-y-3 border-t pt-4"><h3 class="text-sm font-semibold">{{ t('Layout & visibility') }}</h3><label v-if="layouts.length" class="block text-xs">{{ t('Section layout') }}<select v-model="selectedLayout" class="mt-1 w-full"><option v-for="layout in layouts" :key="layout" :value="layout">{{ layoutLabels[layout] }}</option></select></label><label class="block text-xs">{{ t('Spacing') }}<select v-model="section.settings.spacing" class="mt-1 w-full"><option value="small">{{ t('Compact') }}</option><option value="medium">{{ t('Comfortable') }}</option><option value="large">{{ t('Spacious') }}</option></select></label><label class="block text-xs">{{ t('Text alignment') }}<select v-model="section.settings.alignment" class="mt-1 w-full"><option value="left">{{ t('Left') }}</option><option value="center">{{ t('Center') }}</option><option value="right">{{ t('Right') }}</option></select></label><label v-if="['featured_products','new_arrivals','bestsellers','restaurant_menu','restaurant_offers','categories','gallery'].includes(section.key)" class="block text-xs">{{ t('Desktop columns') }}<input v-model.number="section.settings.columns" type="number" min="1" max="6" class="mt-1 w-full" /></label><label v-if="section.key === 'categories'" class="block text-xs">{{ t('Maximum categories') }}<input v-model.number="section.settings.limit" type="number" min="1" max="24" class="mt-1 w-full" /></label><label v-if="section.key === 'restaurant_offers'" class="block text-xs">{{ t('Maximum offers') }}<input v-model.number="section.settings.limit" type="number" min="1" max="6" class="mt-1 w-full" /></label><div class="grid grid-cols-2 gap-2"><label class="block text-xs">{{ t('Background') }}<input v-model="section.settings.background" type="color" class="mt-1 h-10 w-full" /></label><label class="block text-xs">{{ t('Text') }}<input v-model="section.settings.foreground" type="color" class="mt-1 h-10 w-full" /></label></div><label class="block text-xs">{{ t('Show after') }}<input v-model="section.visible_from" type="datetime-local" class="mt-1 w-full" /></label><label class="block text-xs">{{ t('Hide after') }}<input v-model="section.visible_until" type="datetime-local" class="mt-1 w-full" /></label><fieldset class="rounded-xl border p-3"><legend class="px-1 text-xs font-semibold">{{ t('Hide on') }}</legend><label v-for="screen in ['mobile','tablet','desktop']" :key="screen" class="mt-2 flex items-center gap-2 text-xs capitalize"><input v-model="breakpoint(screen).hidden" type="checkbox" /> {{ screen }}</label></fieldset><p class="text-xs leading-5 text-slate-500">{{ t('Hidden sections stay in your draft. Visitors see only enabled sections for their screen size.') }}</p></div></template>
