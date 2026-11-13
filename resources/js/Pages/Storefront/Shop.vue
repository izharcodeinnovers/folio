<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { filterOption } from "@/Composables/useFilters";
import { computed, ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import StorefrontLayout from "@/Layouts/StorefrontLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import Icon from "@/Components/Icon.vue";
import EmptyState from "@/Components/EmptyState.vue";
import ProductCard from "@/Components/ProductCard.vue";
import CategoryCard from "@/Components/CategoryCard.vue";
import { useStorePresentation } from "@/Composables/useStorePresentation";
const props = defineProps({
    store: Object,
    products: Object,
    categories: Array,
    filters: Object,
    sections: Array,
});
const isRestaurant = computed(
    () => props.store.store_type?.slug === "restaurant",
);
const { presentation } = useStorePresentation(() => props.store);
const heroImage = computed(
    () =>
        props.products.data.find(
            (product) => product.featured && product.image_path,
        ) || props.products.data.find((product) => product.image_path),
);
const search = ref(props.filters.search || "");
const category = ref(props.filters.category || "");
const sort = ref(
    filterOption(props.filters, "sort", ["latest", "name"], "latest"),
);
function filter() {
    router.get(
        route("shop.products", props.store.slug),
        { search: search.value, category: category.value, sort: sort.value },
        { preserveState: true },
    );
}
</script>
<template>
    <div>
        <Head :title="store.name"
            ><meta
                name="description"
                :content="store.settings?.tagline || store.name" /></Head
        ><StorefrontLayout :store="store"
            ><section class="mx-auto max-w-7xl px-4 pb-8 sm:px-6">
                <div
                    class="grid overflow-hidden rounded-3xl bg-[var(--wash)]"
                    :class="heroImage ? 'md:grid-cols-[1.1fr_0.9fr]' : ''"
                >
                    <div
                        class="flex flex-col justify-center px-7 py-12 sm:px-12 sm:py-16"
                    >
                        <p
                            class="mb-5 text-xs font-semibold uppercase tracking-[.18em] text-[var(--brand-text)]"
                        >
                            {{ store.store_type?.name || store.name }}
                        </p>
                        <h1
                            class="max-w-2xl text-4xl font-medium leading-[1.1] tracking-tight sm:text-5xl lg:text-6xl"
                            :class="
                                ['restaurant', 'fashion'].includes(
                                    store.store_type?.slug,
                                )
                                    ? 'font-serif'
                                    : ''
                            "
                        >
                            {{
                                sections[0]?.title ||
                                store.settings?.tagline ||
                                presentation.heading
                            }}
                        </h1>
                        <p
                            v-if="sections[0]?.body || store.settings?.about"
                            class="mt-6 max-w-lg text-sm leading-7 text-slate-600"
                        >
                            {{ sections[0]?.body || store.settings?.about }}
                        </p>
                        <div class="mt-8">
                            <a href="#collection" class="btn-primary !px-6"
                                >{{ presentation.action
                                }}<Icon name="arrow" :size="18"
                            /></a>
                        </div>
                        <div
                            v-if="
                                isRestaurant &&
                                (store.settings?.address ||
                                    store.settings?.phone)
                            "
                            class="mt-8 border-t border-black/10 pt-5 text-sm leading-6 text-slate-600"
                        >
                            <p v-if="store.settings?.address">
                                {{ store.settings.address }}
                            </p>
                            <p v-if="store.settings?.phone">
                                {{ store.settings.phone }}
                            </p>
                        </div>
                    </div>
                    <Link
                        v-if="heroImage"
                        :href="
                            route('shop.product', [store.slug, heroImage.slug])
                        "
                        class="relative block min-h-64 bg-black/5"
                        :aria-label="heroImage.name"
                        ><img
                            :src="`/storage/${heroImage.image_path}`"
                            :alt="heroImage.name"
                            width="640"
                            height="640"
                            fetchpriority="high"
                            class="h-full max-h-[560px] w-full object-cover" /><span
                            class="absolute bottom-5 start-5 end-5 flex items-center justify-between gap-3 rounded-xl bg-white/95 p-4 text-sm font-medium backdrop-blur"
                            ><span>{{ heroImage.name }}</span
                            ><Icon name="arrow" :size="18" /></span
                    ></Link>
                </div>
            </section>
            <section
                v-if="categories.length"
                class="mx-auto max-w-7xl px-6 pb-8"
                :aria-label="t(&quot;Shop by category&quot;)"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-sm font-semibold">
                        {{
                            isRestaurant
                                ? t('Find your favourite')
                                : t('Shop by category')
                        }}
                    </h2>
                    <button
                        v-if="category"
                        type="button"
                        class="text-sm text-[var(--brand-text)] underline"
                        @click="
                            category = '';
                            filter();
                        "
                    >{{ t('View all') }}</button>
                </div>
                <div class="flex gap-3 overflow-x-auto pb-3">
                    <CategoryCard
                        v-for="item in categories"
                        :key="item.id"
                        :category="item"
                        :selected="String(category) === String(item.id)"
                        :icon="presentation.icon"
                        @select="
                            category = String(item.id);
                            filter();
                        "
                    />
                </div>
            </section>
            <section
                id="collection"
                class="mx-auto max-w-7xl px-4 py-6 sm:px-6"
            >
                <div
                    class="mb-8 flex flex-wrap items-end justify-between gap-5"
                >
                    <div>
                        <h2 class="text-2xl font-medium tracking-tight">
                            {{ presentation.label }}
                        </h2>
                        <p class="mt-2 text-xs text-slate-500">
                            {{ products.total }}
                            {{
                                isRestaurant
                                    ? t('menu items')
                                    : t('products to discover')
                            }}
                        </p>
                    </div>
                    <form
                        class="grid w-full gap-3 sm:grid-cols-[minmax(180px,1fr)_auto] lg:w-auto"
                        @submit.prevent="filter"
                    >
                        <div class="flex min-w-0 gap-2">
                            <input
                                v-model="search"
                                type="search"
                                :placeholder="
                                    isRestaurant
                                        ? t('Search the menu…')
                                        : t('Search products…')
                                "
                                :aria-label="t(&quot;Search store&quot;)"
                                class="min-w-0 flex-1"
                            /><button
                                class="btn-secondary !px-3"
                                :aria-label="t(&quot;Search&quot;)"
                            >
                                <Icon name="search" :size="18" />
                            </button>
                        </div>
                        <div class="grid min-w-0 grid-cols-2 gap-3">
                            <select
                                v-model="category"
                                :aria-label="t(&quot;Category&quot;)"
                                class="min-w-0 w-full"
                                @change="filter"
                            >
                                <option value="">{{ t('All categories') }}</option>
                                <option
                                    v-for="item in categories"
                                    :key="item.id"
                                    :value="item.id"
                                >
                                    {{ item.name }}
                                </option></select
                            ><select
                                v-model="sort"
                                :aria-label="t(&quot;Sort products&quot;)"
                                class="min-w-0 w-full"
                                @change="filter"
                            >
                                <option value="latest">{{ t('New arrivals') }}</option>
                                <option value="name">{{ t('Name A–Z') }}</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div
                    v-if="products.data.length"
                    class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4"
                >
                    <ProductCard
                        v-for="product in products.data"
                        :key="product.id"
                        :product="product"
                        :store="store"
                        :restaurant="isRestaurant"
                    />
                </div>
                <EmptyState
                    v-else
                    :title="
                        isRestaurant
                            ? t('Our menu is being prepared')
                            : t('Something wonderful is on its way')
                    "
                    :description="
                        isRestaurant
                            ? t('No dishes match this selection. Try another category or check back soon.')
                            : t('No products match this selection. Try another category or come back soon.')
                    "
                />
                <div class="mt-10">
                    <Pagination :data="products" />
                </div></section
        ></StorefrontLayout>
    </div>
</template>
