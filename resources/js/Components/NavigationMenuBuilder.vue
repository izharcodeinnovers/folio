<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed } from "vue";
import NavigationItemEditor from "@/Components/NavigationItemEditor.vue";
const props = defineProps({ menus: Array, pages: Array, store: Object, section: String });
const visibleMenus = computed(() => props.section ? props.menus.filter((menu) => menu.key === props.section) : props.menus);
function addMenu() { props.menus.push({ key: props.section || `menu-${Date.now()}`, name: props.section === "header" ? "Header" : props.section === "footer" ? "Footer" : "New menu", items: [] }); }
function addItem(menu) { menu.items.push({ label: "New link", target_type: "route", target: { name: "home" }, enabled: true, open_in_new_tab: false, children: [] }); }
</script>
<template><section class="rounded-2xl border border-slate-200 bg-white p-5"><div class="mb-4 flex items-center justify-between"><h2 class="text-lg font-semibold">{{ section ? `${section === "header" ? t('Header') : t('Footer')} links` : t('Navigation menus') }}</h2><button v-if="!section || !visibleMenus.length" type="button" class="text-sm font-medium text-[var(--brand-text)]" @click="addMenu">{{ t('+ Add menu') }}</button></div><div class="grid gap-6 lg:grid-cols-2"><div v-for="menu in visibleMenus" :key="menu.key" class="rounded-2xl border p-4"><div class="flex items-center gap-2"><input v-model="menu.name" class="min-w-0 flex-1 font-semibold" :aria-label="`${menu.key} menu name`" /><button type="button" class="text-sm text-red-700" @click="menus.splice(menus.indexOf(menu),1)">{{ t('Remove') }}</button></div><NavigationItemEditor v-for="(item,index) in menu.items" :key="index" :item="item" :items="menu.items" :index="index" :pages="pages" :store="store" /><button type="button" class="mt-3 rounded-lg border px-3 py-2 text-sm" @click="addItem(menu)">{{ t('+ Add link') }}</button></div></div></section></template>
