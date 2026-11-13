<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import EmptyState from "@/Components/EmptyState.vue";
import Icon from "@/Components/Icon.vue";
import { money } from "@/Composables/useMoney";
import StorefrontLayout from "@/Layouts/StorefrontLayout.vue";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";

const props = defineProps({ store: Object, items: Array });
const page = usePage();
const cartForm = useForm({ product_variant_id: null, quantity: 1 });
const addingProductId = ref(null);
const cartErrorProductId = ref(null);
const removingProductIds = ref([]);

const visibleItems = computed(() =>
    props.items.filter(
        (item) =>
            item.product &&
            !removingProductIds.value.includes(item.product_id) &&
            (page.props.wishlistProductIds || []).includes(
                Number(item.product_id),
            ),
    ),
);

function availableVariant(product) {
    return product.variants?.find(
        (variant) =>
            product.status === "published" &&
            Number(variant.on_hand) - Number(variant.reserved) > 0,
    );
}

function priceFor(product) {
    const variants = product.variants || [];
    const available = variants.filter(
        (variant) => Number(variant.on_hand) - Number(variant.reserved) > 0,
    );
    const prices = (available.length ? available : variants).map((variant) =>
        Number(variant.price_minor),
    );

    return prices.length ? Math.min(...prices) : null;
}

function addToCart(product) {
    const variant = availableVariant(product);
    if (!variant || cartForm.processing) {
        return;
    }

    cartForm.product_variant_id = variant.id;
    cartForm.quantity = 1;
    cartForm.clearErrors();
    addingProductId.value = product.id;
    cartErrorProductId.value = product.id;
    cartForm.post(route("shop.cart.store", props.store.slug), {
        preserveScroll: true,
        onSuccess: () => {
            cartErrorProductId.value = null;
        },
        onError: () => {
            cartErrorProductId.value = product.id;
        },
        onFinish: () => {
            addingProductId.value = null;
        },
    });
}

function removeFromWishlist(item) {
    if (removingProductIds.value.includes(item.product_id)) {
        return;
    }

    removingProductIds.value = [...removingProductIds.value, item.product_id];
    router.post(
        route("customer.wishlist", [props.store.slug, item.product_id]),
        {},
        {
            preserveScroll: true,
            onError: () => {
                removingProductIds.value = removingProductIds.value.filter(
                    (productId) => productId !== item.product_id,
                );
            },
        },
    );
}
</script>

<template>
    <div>
        <Head :title="t(&quot;Wishlist&quot;)" />
        <StorefrontLayout :store="store">
            <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12">
                <header class="mb-8 flex flex-col gap-5 sm:mb-10 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="mb-3 text-xs font-semibold uppercase tracking-[0.2em] text-[var(--brand-text)]">{{ t('Saved for later') }}</p>
                        <h1 class="text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">{{ t('Your wishlist') }}</h1>
                        <p class="mt-3 text-sm leading-6 text-slate-600 sm:text-base">{{ t('Keep the pieces you love close, and add them to your bag whenever you\'re ready.') }}</p>
                    </div>
                    <Link
                        :href="route('shop.products', store.slug)"
                        class="btn-secondary w-fit"
                    >
                        <Icon name="arrow" :size="17" class="rotate-180" />{{ t('Continue browsing') }}</Link>
                </header>

                <section
                    v-if="visibleItems.length"
                    class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-4"
                    :aria-label="t(&quot;Wishlist products&quot;)"
                >
                    <article
                        v-for="item in visibleItems"
                        :key="item.id"
                        class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md sm:rounded-2xl"
                    >
                        <Link
                            v-if="item.product.status === 'published'"
                            :href="route('shop.product', [store.slug, item.product.slug])"
                            class="relative block aspect-[4/3] overflow-hidden bg-[var(--wash)]"
                            :aria-label="`View ${item.product.name}`"
                        >
                            <img
                                v-if="item.product.image_path"
                                :src="`/storage/${item.product.image_path}`"
                                :alt="item.product.name"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                            />
                            <span v-else class="flex h-full items-center justify-center text-slate-400">
                                <Icon name="box" :size="38" />
                            </span>
                        </Link>
                        <div
                            v-else
                            class="flex aspect-[4/3] items-center justify-center overflow-hidden bg-[var(--wash)] text-slate-400"
                        >
                            <Icon name="box" :size="38" />
                        </div>

                        <div class="flex min-w-0 flex-1 flex-col p-3 sm:p-4">
                            <div class="min-w-0">
                                <p class="truncate text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-500 sm:text-[11px]">
                                    {{ item.product.category?.name || item.product.type || t('Product') }}
                                </p>
                                <Link
                                    v-if="item.product.status === 'published'"
                                    :href="route('shop.product', [store.slug, item.product.slug])"
                                    class="mt-1.5 block min-h-10 overflow-hidden text-sm font-semibold leading-5 tracking-tight text-slate-950 hover:text-[var(--brand-text)] [display:-webkit-box] [-webkit-box-orient:vertical] [-webkit-line-clamp:2] sm:text-base"
                                >
                                    {{ item.product.name }}
                                </Link>
                                <h2 v-else class="mt-1.5 min-h-10 overflow-hidden text-sm font-semibold leading-5 tracking-tight text-slate-950 [display:-webkit-box] [-webkit-box-orient:vertical] [-webkit-line-clamp:2] sm:text-base">
                                    {{ item.product.name }}
                                </h2>
                                <p class="mt-2 text-sm font-semibold text-slate-800 sm:text-base">
                                    <template v-if="priceFor(item.product) !== null">
                                        <span v-if="item.product.variants.length > 1" class="me-1 text-xs font-normal text-slate-500">{{ t('From') }}</span>
                                        {{ money(priceFor(item.product), store.currency) }}
                                    </template>
                                    <span v-else class="text-sm text-slate-500">{{ t('Price unavailable') }}</span>
                                </p>
                                <div class="mt-3 flex min-h-7 flex-wrap items-center gap-1.5 text-[10px] sm:gap-2 sm:text-xs">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full border px-2 py-1 font-medium sm:gap-1.5 sm:px-2.5"
                                        :class="availableVariant(item.product) ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-50 text-slate-600'"
                                    >
                                        <span class="size-1.5 shrink-0 rounded-full" :class="availableVariant(item.product) ? 'bg-emerald-600' : 'bg-slate-400'"></span>
                                        {{ availableVariant(item.product) ? t('In stock') : item.product.status === 'published' ? t('Out of stock') : t('No longer available') }}
                                    </span>
                                    <span v-if="item.product.variants?.length > 1" class="text-slate-500">
                                        {{ item.product.variants.length }}{{ t('options') }}</span>
                                </div>
                            </div>

                            <div class="mt-auto grid grid-cols-1 gap-2 pt-4 lg:grid-cols-[minmax(0,1fr)_auto]">
                                <button
                                    v-if="page.props.storeFeatures?.orders !== false"
                                    type="button"
                                    class="btn-primary w-full !min-h-10 !rounded-lg !px-2 !py-2 !text-[11px] !border-[var(--brand)] !bg-[var(--brand)] !text-[var(--brand-ink)] hover:!opacity-90 disabled:cursor-not-allowed disabled:!opacity-50 sm:!px-3 sm:!text-xs"
                                    :disabled="!availableVariant(item.product) || cartForm.processing"
                                    @click="addToCart(item.product)"
                                >
                                    <Icon name="bag" :size="15" />
                                    <span class="truncate">{{ addingProductId === item.product.id ? t('Adding…') : t('Add to cart') }}</span>
                                </button>
                                <button
                                    type="button"
                                    class="btn-secondary w-full !min-h-10 !rounded-lg !px-2 !py-2 !text-[11px] text-rose-700 hover:!border-eose-200 hover:!bg-rose-50 sm:!px-3 sm:!text-xs"
                                    :disabled="removingProductIds.includes(item.product_id)"
                                    :aria-label="`Remove ${item.product.name} from wishlist`"
                                    @click="removeFromWishlist(item)"
                                >
                                    <Icon name="close" :size="14" />
                                    <span class="truncate">{{ removingProductIds.includes(item.product_id) ? t('Removing…') : t('Remove from wishlist') }}</span>
                                </button>
                                <p v-if="cartForm.errors.quantity && cartErrorProductId === item.product.id" class="text-[11px] leading-4 text-rose-700 lg:col-span-2" role="alert">
                                    {{ t(cartForm.errors.quantity) }}
                                </p>
                            </div>
                        </div>
                    </article>
                </section>

                <EmptyState
                    v-else
                    :title="t(&quot;Your wishlist is ready for inspiration&quot;)"
                    :description="t(&quot;Save products you love and they’ll appear here for easy access.&quot;)"
                >
                    <Link :href="route('shop.products', store.slug)" class="btn-primary mt-4">{{ t('Explore products') }}</Link>
                </EmptyState>
            </main>
        </StorefrontLayout>
    </div>
</template>
