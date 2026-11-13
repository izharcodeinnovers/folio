<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Link, router, useForm, usePage } from "@inertiajs/vue3";
import Icon from "./Icon.vue";
import { money } from "@/Composables/useMoney";
import { computed, ref } from "vue";
const props = defineProps({
    product: Object,
    store: Object,
    restaurant: Boolean,
    preview: Boolean,
    display: { type: String, default: "card" },
});
const page = usePage();
const preview = computed(() => props.preview || page.props.preview);
const cartForm = useForm({ product_variant_id: null, quantity: 1 });
const wishlistOverride = ref(null);
const wishlistProcessing = ref(false);
const ratio = computed(
    () =>
        (page?.props?.preview
            ? page.props.previewTheme
            : page?.props?.publishedTheme
        )?.tokens?.product_ratio || "portrait",
);
const price = computed(() =>
    props.product.variants?.length
        ? Math.min(
              ...props.product.variants.map((variant) =>
                  Number(variant.price_minor),
              ),
          )
        : null,
);
const available = computed(() =>
    props.product.variants?.some(
        (variant) => Number(variant.on_hand) - Number(variant.reserved) > 0,
    ),
);
const addableVariant = computed(() =>
    props.product.variants?.find(
        (variant) =>
            Number(variant.on_hand) - Number(variant.reserved) > 0,
    ),
);
const wishlisted = computed(
    () =>
        wishlistOverride.value ??
        (page.props.wishlistProductIds || []).includes(
            Number(props.product.id),
        ),
);

function addToCart() {
    if (!addableVariant.value || cartForm.processing || preview.value) {
        return;
    }

    cartForm.product_variant_id = addableVariant.value.id;
    cartForm.quantity = 1;
    cartForm.post(route("shop.cart.store", props.store.slug), {
        preserveScroll: true,
    });
}

function toggleWishlist() {
    if (wishlistProcessing.value || preview.value) {
        return;
    }

    if (page.props.auth?.customer?.status !== "active") {
        router.visit(route("customer.login", props.store.slug));

        return;
    }

    wishlistOverride.value = !wishlisted.value;
    wishlistProcessing.value = true;
    router.post(
        route("customer.wishlist", [props.store.slug, props.product.id]),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                wishlistOverride.value = null;
            },
            onError: () => {
                wishlistOverride.value = null;
            },
            onFinish: () => {
                wishlistProcessing.value = false;
            },
        },
    );
}
</script>
<template>
    <article
        class="theme-product-card group min-w-0"
        :class="
            display === 'list'
                ? 'flex items-center gap-4 rounded-2xl border border-slate-200 p-3 text-left'
                : ''
        "
    >
        <Link
            :href="route('shop.product', [store.slug, product.slug])"
            class="relative block overflow-hidden rounded-2xl border border-black/5 bg-[var(--wash)]"
            :class="[
                ratio === 'landscape'
                    ? 'aspect-[4/3]'
                    : ratio === 'square'
                      ? 'aspect-square'
                      : 'aspect-[4/5]',
                display === 'list' ? 'w-24 shrink-0 sm:w-32' : '',
            ]"
            :aria-label="product.name"
        >
            <img
                v-if="product.image_url || product.image_path"
                :src="product.image_url || `/storage/${product.image_path}`"
                :alt="product.name"
                loading="lazy"
                decoding="async"
                width="480"
                height="600"
                class="h-full w-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-[1.03]"
            />
            <div
                v-else
                class="flex h-full flex-col items-center justify-center gap-3 px-4 text-center text-slate-500"
            >
                <Icon :name="restaurant ? 'utensils' : 'box'" :size="36" /><span
                    class="text-xs"
                    >{{ t('Image coming soon') }}</span
                >
            </div>
            <span
                v-if="!available"
                class="absolute start-3 top-3 rounded-full bg-white px-3 py-1.5 text-xs font-medium text-slate-600"
                >{{ t('Unavailable') }}</span
            >
            <span
                v-else-if="product.featured"
                class="absolute start-3 top-3 rounded-full bg-white px-3 py-1.5 text-xs font-medium text-slate-800"
                >{{ t('Featured') }}</span
            >
            <span
                aria-hidden="true"
                class="absolute bottom-3 end-3 flex h-9 w-9 items-center justify-center rounded-full bg-white text-slate-800 shadow-sm"
                ><Icon name="arrow" :size="17"
            /></span>
        </Link>
        <div
            class="min-w-0 px-0.5"
            :class="display === 'list' ? 'flex-1 py-2' : 'pt-4'"
        >
            <p
                class="text-[11px] font-medium uppercase tracking-wider text-slate-500"
            >
                {{ product.category?.name || product.type }}
            </p>
            <Link
                :href="route('shop.product', [store.slug, product.slug])"
                class="mt-1.5 block text-sm font-semibold leading-6 text-slate-900 sm:text-base"
                >{{ product.name }}</Link
            >
            <p class="mt-1.5 text-sm text-slate-600">
                <template v-if="price !== null"
                    ><span v-if="product.variants.length > 1" class="text-xs"
                        >{{ t('From') }}</span
                    >{{ money(price, store.currency) }}</template
                ><template v-else>{{ t('Currently unavailable') }}</template>
            </p>
            <div
                v-if="page.props.storeFeatures?.orders !== false || page.props.storeFeatures?.catalog !== false"
                class="mt-4 flex items-center gap-2"
            >
                <button
                    v-if="page.props.storeFeatures?.orders !== false"
                    type="button"
                    class="btn-primary flex-1 !min-h-10 !rounded-xl !px-2.5 !py-2 !text-xs !shadow-sm !border-[var(--brand)] !bg-[var(--brand)] !text-[var(--brand-ink)] hover:!opacity-90 disabled:cursor-not-allowed disabled:!opacity-50 sm:!px-3 sm:!text-sm"
                    :disabled="!available || cartForm.processing || preview"
                    :aria-label="available ? `Add ${product.name} to cart` : `${product.name} is unavailable`"
                    @click="addToCart"
                >
                    <Icon name="bag" :size="16" />
                    <span>{{ cartForm.processing ? t('Adding…') : t('Add to cart') }}</span>
                </button>
                <button
                    v-if="page.props.storeFeatures?.catalog !== false"
                    type="button"
                    class="btn-secondary inline-flex !size-10 shrink-0 items-center justify-center !rounded-xl !p-0 transition-colors"
                    :class="wishlisted ? '!border-rose-200 !bg-rose-50 !text-rose-700' : 'hover:!border-rose-200 hover:!text-rose-700'"
                    :disabled="wishlistProcessing || preview"
                    :aria-label="wishlisted ? `Remove ${product.name} from wishlist` : `Add ${product.name} to wishlist`"
                    :aria-pressed="wishlisted"
                    :title="page.props.auth?.customer?.status === 'active' ? (wishlisted ? t('Remove from wishlist') : t('Add to wishlist')) : t('Sign in to save this item')"
                    @click="toggleWishlist"
                >
                    <Icon name="heart" :size="17" :class="wishlisted ? 'fill-current' : ''" />
                </button>
            </div>
            <p v-if="cartForm.errors.quantity" class="mt-2 text-xs text-rose-700" role="alert">
                {{ cartForm.errors.quantity }}
            </p>
        </div>
    </article>
</template>
