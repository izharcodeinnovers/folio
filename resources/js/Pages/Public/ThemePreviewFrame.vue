<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed, nextTick, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import ThemeSectionRenderer from '@/Components/ThemeSectionRenderer.vue';
import { money } from '@/Composables/useMoney';
const props = defineProps({ theme: Object, store: Object, previewTheme: Object, sections: Array, demoProducts: Array, demoCategories: Array });
const view = ref('home');
const category = ref('');
const search = ref('');
const notice = ref('');
const selectedProduct = ref(null);
const productDialog = ref(null);
const catalog = computed(() => ({ id: 'demo-catalog', key: 'featured_products', settings: { title: category.value ? props.demoCategories.find(item => String(item.id) === String(category.value))?.name : 'Explore the collection', columns: 4, layout: 'grid' }, data: { products: props.demoProducts.filter(item => (!category.value || String(item.category_id) === String(category.value)) && item.name.toLowerCase().includes(search.value.toLowerCase())) } }));
function searchCatalog(event) {
    search.value = event.target.querySelector('input[type="search"]')?.value || '';
    category.value = '';
    view.value = 'catalog';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
async function navigate(event) {
    const anchor = event.target.closest('a');
    if (!anchor) return;
    event.preventDefault();
    event.stopPropagation();
    const url = new URL(anchor.href, window.location.href);
    notice.value = '';
    if (url.hash === '#store-content') {
        document.getElementById('store-content')?.focus();
        return;
    }
    if (url.pathname.startsWith('/product/')) {
        selectedProduct.value = props.demoProducts.find(product => product.slug === decodeURIComponent(url.pathname.split('/').pop()));
        if (selectedProduct.value) {
            await nextTick();
            productDialog.value.showModal();
        }
        return;
    }
    if (url.pathname === '/products') {
        view.value = 'catalog';
        category.value = url.searchParams.get('category') || '';
    } else if (url.hash === '#demo-home' || url.pathname === '/') {
        view.value = 'home';
    } else {
        notice.value = 'This is a theme demo. Shopping and account actions become available in your own store.';
        return;
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>
<template>
    <div @click.capture="navigate" @submit.capture.prevent.stop="searchCatalog">
        <Head :title="`${theme.name} demo storefront`"><meta name="robots" content="noindex,nofollow" /></Head>
        <StorefrontLayout :store="store" :preview="true" :theme-override="previewTheme">
            <p v-if="notice" role="status" class="mx-auto max-w-7xl rounded-xl bg-amber-50 px-5 py-4 text-sm text-amber-900">{{ notice }}</p>
            <template v-if="view === 'home'"><ThemeSectionRenderer v-for="section in sections" :key="section.id" :section="section" :store="store" :preview="true" /></template>
            <div v-else>
                <div data-preview-interactive class="mx-auto flex max-w-7xl flex-wrap gap-4 px-5 pt-8">
                    <label class="min-w-0 flex-1 text-xs font-semibold">{{ t('Search the collection') }}<input v-model="search" class="mt-2 w-full rounded-xl border-slate-200" type="search" :placeholder="t(&quot;Find a product…&quot;)" /></label>
                    <label class="text-xs font-semibold">{{ t('Category') }}<select v-model="category" class="mt-2 w-full rounded-xl border-slate-200"><option value="">{{ t('All collections') }}</option><option v-for="item in demoCategories" :key="item.id" :value="item.id">{{ item.name }}</option></select></label>
                </div>
                <ThemeSectionRenderer :section="catalog" :store="store" :preview="true" />
                <p v-if="!catalog.data.products.length" class="p-10 text-center text-sm text-slate-500">{{ t('No matching products. Try another search or category.') }}</p>
            </div>
        </StorefrontLayout>
        <dialog ref="productDialog" class="max-h-[90dvh] w-[calc(100%-2rem)] max-w-3xl overflow-y-auto rounded-3xl bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/50" @click="event => { if (event.target === productDialog) productDialog.close(); }">
            <div v-if="selectedProduct" class="relative grid sm:grid-cols-2">
                <button type="button" :aria-label="t(&quot;Close product details&quot;)" class="absolute end-3 top-3 z-10 rounded-full bg-white px-3 py-2 text-lg shadow-sm" @click="productDialog.close()">×</button>
                <img v-if="selectedProduct.image_url" :src="selectedProduct.image_url" :alt="selectedProduct.name" class="aspect-square h-full max-h-[480px] w-full object-cover" />
                <div class="p-7 sm:py-12"><p class="text-xs uppercase tracking-widest text-slate-500">{{ t('Sample collection') }}</p><h1 class="mt-3 text-2xl font-semibold">{{ selectedProduct.name }}</h1><p class="mt-4 text-lg">{{ money(selectedProduct.variants[0].price_minor, store.currency) }}</p><p class="mt-5 text-sm leading-7 text-slate-600">{{ selectedProduct.description }}</p><p class="mt-6 rounded-xl bg-slate-50 p-4 text-xs leading-6 text-slate-500">{{ t('This is a demo product. Browse the design and collection; purchases are disabled.') }}</p><button type="button" class="btn-secondary mt-5" @click="productDialog.close()">{{ t('Continue exploring') }}</button></div>
            </div>
        </dialog>
    </div>
</template>
