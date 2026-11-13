<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { ref, watch } from "vue";
const props = defineProps({ section: Object, store: Object });
const term = ref(""); const results = ref([]); const categories = ref([]); const loading = ref(false);
let timer;
async function load(type, search = "") {
    loading.value = true;
    try { const response = await fetch(route("vendor.themes.lookup", props.store.slug) + `?type=${type}&search=${encodeURIComponent(search)}`, { credentials: "same-origin", headers: { Accept: "application/json" } }); if (!response.ok) throw new Error("Lookup failed"); const data = await response.json(); if (type === "category") categories.value = data; else results.value = data; }
    catch { if (type === "category") categories.value = []; else results.value = []; }
    finally { loading.value = false; }
}
watch(term, () => { clearTimeout(timer); timer = setTimeout(() => load("product", term.value), 250); });
function add(id) { if (!id) return; const ids = props.section.settings.product_ids || (props.section.settings.product_ids = []); if (!ids.includes(id)) ids.push(id); }
</script>
<template><div v-if="['featured_products','new_arrivals','bestsellers','restaurant_menu','restaurant_offers'].includes(section.key)" class="space-y-3 border-t pt-4"><h3 class="text-sm font-semibold">{{ t('Real store data') }}</h3><p class="text-xs leading-5 text-slate-500">{{ t('Products and current prices are loaded from this store when visitors open the page.') }}</p><label v-if="section.key!=='restaurant_offers'" class="block text-xs">{{ t('Category filter') }}<input type="search" class="mt-1 w-full" :placeholder="t(&quot;Search categories&quot;)" @focus="load('category',$event.target.value)" @input="load('category',$event.target.value)" /><select v-model="section.settings.category_id" class="mt-2 w-full"><option :value="null">{{ t('All categories') }}</option><option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option><option v-if="section.settings.category_id && !categories.some(c=>c.id===section.settings.category_id)" :value="section.settings.category_id">{{ t('Selected #') }}{{ section.settings.category_id }}</option></select></label><div v-if="section.key!=='restaurant_offers'"><label class="block text-xs">{{ t('Pin specific products') }}<input v-model="term" type="search" class="mt-1 w-full" :placeholder="t(&quot;Search products&quot;)" @focus="load('product',term)" /></label><div v-if="results.length" class="mt-2 max-h-40 overflow-auto rounded-xl border"><button v-for="product in results" :key="product.id" type="button" class="block w-full border-b px-3 py-2 text-start text-xs hover:bg-slate-50" @click="add(product.id)">{{ product.name }}</button></div><div v-if="section.settings.product_ids?.length" class="mt-2 flex flex-wrap gap-2"><button v-for="id in section.settings.product_ids" :key="id" type="button" class="rounded-full bg-slate-100 px-3 py-1 text-xs" :aria-label="`Remove product ${id}`" @click="section.settings.product_ids.splice(section.settings.product_ids.indexOf(id),1)">{{ t('Product #') }}{{ id }} ×</button></div></div></div></template>
