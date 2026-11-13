<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { ref, watch } from "vue";
const props = defineProps({ item: Object, items: Array, index: Number, depth: { type: Number, default: 1 }, pages: Array, store: Object });
defineOptions({ name: "NavigationItemEditor" });
const search = ref("");
const results = ref([]);
const loading = ref(false);
let timer;
watch(() => props.item.target_type, () => { results.value = []; search.value = ""; });
function typeChanged() {
    props.item.target = props.item.target_type === "route" ? { name: "home" } : props.item.target_type === "external" ? { url: "https://" } : ["email", "phone"].includes(props.item.target_type) ? { value: "" } : { id: null };
}
function move(offset) {
    const next = props.index + offset;
    if (next < 0 || next >= props.items.length) return;
    [props.items[props.index], props.items[next]] = [props.items[next], props.items[props.index]];
}
function addChild() {
    if (!props.item.children) props.item.children = [];
    props.item.children.push({ label: "New link", target_type: "route", target: { name: "home" }, enabled: true, open_in_new_tab: false, children: [] });
}
async function lookup() {
    if (!["product", "category"].includes(props.item.target_type)) return;
    loading.value = true;
    try {
        const url = route("vendor.themes.lookup", props.store.slug) + `?type=${props.item.target_type}&search=${encodeURIComponent(search.value)}`;
        const response = await fetch(url, { credentials: "same-origin", headers: { Accept: "application/json" } });
        if (!response.ok) throw new Error("Lookup unavailable");
        results.value = await response.json();
    } catch { results.value = []; }
    finally { loading.value = false; }
}
watch(search, () => { clearTimeout(timer); timer = setTimeout(lookup, 250); });
</script>
<template>
<div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3"><div class="flex items-center justify-between gap-2 text-xs text-slate-500"><span>{{ t('Link') }}{{ index+1 }}</span><div class="flex items-center"><button type="button" class="min-h-9 px-2" :disabled="index===0" :aria-label="`Move ${item.label} up`" @click="move(-1)">↑</button><button type="button" class="min-h-9 px-2" :disabled="index===items.length-1" :aria-label="`Move ${item.label} down`" @click="move(1)">↓</button><button type="button" class="min-h-9 px-2 text-red-700" :aria-label="`Remove ${item.label}`" @click="items.splice(index,1)">{{ t('Remove') }}</button></div></div><div class="grid gap-2 sm:grid-cols-2"><label class="text-xs">{{ t('Label') }}<input v-model="item.label" maxlength="120" class="mt-1 w-full" /></label><label class="text-xs">{{ t('Link type') }}<select v-model="item.target_type" class="mt-1 w-full" @change="typeChanged"><option value="route">{{ t('Store route') }}</option><option value="page">{{ t('Custom page') }}</option><option value="product">{{ t('Product') }}</option><option value="category">{{ t('Category') }}</option><option value="external">{{ t('External website') }}</option><option value="email">{{ t('Email') }}</option><option value="phone">{{ t('Phone') }}</option></select></label></div><label v-if="item.target_type==='route'" class="mt-2 block text-xs">{{ t('Destination') }}<select v-model="item.target.name" class="mt-1 w-full"><option value="home">{{ t('Home') }}</option><option value="products">{{ t('Products') }}</option><option value="cart">{{ t('Cart') }}</option><option value="journal">{{ t('Journal') }}</option></select></label><label v-else-if="item.target_type==='page'" class="mt-2 block text-xs">{{ t('Page') }}<select v-model="item.target.id" class="mt-1 w-full"><option :value="null">{{ t('Choose page') }}</option><option v-for="page in pages.filter(page=>page.page_id && page.slug!=='__home__')" :key="page.page_id" :value="page.page_id">{{ page.title }}</option></select></label><div v-else-if="['product','category'].includes(item.target_type)" class="mt-2"><label class="text-xs">{{ t('Search') }}{{ item.target_type }}<input v-model="search" class="mt-1 w-full" @focus="lookup" /></label><select v-model="item.target.id" class="mt-2 w-full" :aria-label="`Select ${item.target_type}`"><option :value="null">{{ loading ? t('Searching…') : t('Choose result') }}</option><option v-for="result in results" :key="result.id" :value="result.id">{{ result.name }}</option><option v-if="item.target.id && !results.some(result=>result.id===item.target.id)" :value="item.target.id">{{ t('Selected #') }}{{ item.target.id }}</option></select></div><label v-else class="mt-2 block text-xs">{{ item.target_type==='external'?t('HTTPS URL'):item.target_type==='email'?t('Email address'):t('Phone number') }}<input v-model="item.target[item.target_type==='external'?'url':'value']" class="mt-1 w-full" /></label><div class="mt-3 flex flex-wrap items-center justify-between gap-2"><label class="flex items-center gap-2 text-xs"><input v-model="item.enabled" type="checkbox" />{{ t('Enabled') }}</label><label class="flex items-center gap-2 text-xs"><input v-model="item.open_in_new_tab" type="checkbox" />{{ t('New tab') }}</label><button v-if="depth<3" type="button" class="text-xs font-semibold text-[var(--brand-text)]" @click="addChild">{{ t('+ Add sublink') }}</button></div><div v-if="item.children?.length" class="mt-3 border-s-2 border-slate-200 ps-3"><NavigationItemEditor v-for="(child,childIndex) in item.children" :key="childIndex" :item="child" :items="item.children" :index="childIndex" :depth="depth+1" :pages="pages" :store="store" /></div></div>
</template>
