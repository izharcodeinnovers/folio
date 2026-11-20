<script setup>
import { requiresVariant, availableQuantity, priceFor } from "@/Composables/useProductPurchase";
import { t } from "@/Composables/useDisplayPreferences";
import { computed } from "vue";
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import StorefrontLayout from "@/Layouts/StorefrontLayout.vue";
import Icon from "@/Components/Icon.vue";
import { useStorePresentation } from "@/Composables/useStorePresentation";
import { money } from "@/Composables/useMoney";
const props = defineProps({ store: Object, product: Object });
const form = useForm({
    product_variant_id: null,
    product_id: props.product.id,
    quantity: 1,
});
const variant = computed(() =>
    props.product.variants.find(
        (v) => v.id === Number(form.product_variant_id),
    ),
);
const stock = computed(() => availableQuantity(props.product, variant.value));
const { presentation } = useStorePresentation(() => props.store);
const review = useForm({ rating: 5, body: "" });
</script>
<template>
    <div>
        <Head :title="product.seo_title || product.name"
            ><meta
                name="description"
                :content="
                    product.seo_description ||
                    product.description?.slice(0, 160)
                " /></Head
        ><StorefrontLayout :store="store"
            ><div class="mx-auto max-w-7xl px-6 py-10">
                <Link
                    :href="route('shop.home', store.slug)"
                    class="text-xs uppercase tracking-widest text-slate-500"
                    >← {{ presentation.label }}</Link
                >
                <section class="mt-8 grid gap-10 lg:grid-cols-2 lg:gap-20">
                    <div
                        class="overflow-hidden rounded-2xl bg-[var(--wash)]"
                        :class="
                            presentation.restaurant
                                ? 'aspect-square'
                                : 'aspect-[4/5]'
                        "
                    >
                        <img
                            v-if="product.image_path"
                            :src="`/storage/${product.image_path}`"
                            :alt="product.name"
                            class="h-full w-full object-cover"
                            width="640"
                            height="800"
                            fetchpriority="high"
                        />
                        <div
                            v-else
                            class="flex h-full items-center justify-center text-slate-300"
                        >
                            <Icon name="box" :size="80" />
                        </div>
                    </div>
                    <div
                        class="self-start rounded-2xl border border-slate-200 bg-white p-6 sm:p-8"
                    >
                        <p
                            class="mb-5 text-xs uppercase tracking-[.2em] text-slate-500"
                        >
                            {{ store.name }} · {{ product.type }}
                        </p>
                        <h1
                            class="text-4xl font-medium leading-tight tracking-tight"
                        >
                            {{ product.name }}
                        </h1>
                        <p class="mt-6 text-xl">
                            {{ money(variant?.price_minor ?? priceFor(product), store.currency) }}
                        </p>
                        <p
                            class="mt-8 whitespace-pre-line text-sm leading-8 text-slate-500"
                        >
                            {{ product.description }}
                        </p>
                        <form
                            class="mt-9 space-y-6"
                            @submit.prevent="
                                form.post(
                                    route('shop.cart.store', store.slug),
                                    {
                                        preserveScroll: true,
                                    },
                                )
                            "
                        >
                            <div
                                v-if="requiresVariant(product)"
                                class="field"
                            >
                                <label for="variant">{{ t('Choose your variant') }}</label
                                ><select
                                    id="variant"
                                    v-model="form.product_variant_id" required
                                >
                                    <option :value="null" disabled>{{ t('Choose your variant') }}</option>
                                    <option
                                        v-for="v in product.variants"
                                        :key="v.id"
                                        :value="v.id" :disabled="availableQuantity(product, v) === 0"
                                    >
                                        {{ v.name }} ·
                                        {{
                                            money(v.price_minor, store.currency)
                                        }}
                                    </option>
                                </select>
                            </div>
                            <div class="flex items-center gap-4">
                                <label class="sr-only" for="quantity"
                                    >{{ t('Quantity') }}</label
                                ><input
                                    id="quantity"
                                    v-model="form.quantity"
                                    type="number"
                                    min="1"
                                    :max="Math.min(stock, 999)" required
                                    class="w-20"
                                /><button
                                    class="btn-primary min-w-0 flex-1 !border-[var(--brand)] !bg-[var(--brand)] !py-3.5"
                                    :disabled="
                                        $page.props.storeFeatures?.orders ===
                                            false ||
                                        form.processing ||
                                        stock === 0
                                    "
                                >
                                    <Icon name="bag" :size="17" />{{
                                        $page.props.storeFeatures?.orders !==
                                            false &&
                                            (stock > 0 || (requiresVariant(product) && !variant))
                                            ? form.processing
                                                ? t('Adding…')
                                                : presentation.restaurant
                                                  ? t('Add to order')
                                                  : t('Add to bag')
                                            : t('Currently unavailable')
                                    }}</button
                                ><button
                                    type="button"
                                    class="btn-secondary !p-3.5"
                                    :aria-label="t(&quot;Toggle wishlist&quot;)"
                                    @click="
                                        router.post(
                                            route('customer.wishlist', [
                                                store.slug,
                                                product.id,
                                            ]),
                                        )
                                    "
                                >
                                    <Icon name="heart" :size="18" />
                                </button>
                            </div>
                            <p v-if="variant || product.type === 'simple'" class="text-xs text-slate-500">
                                {{ stock }} {{ t('available · SKU') }} {{ variant?.sku ?? product.sku }}
                            </p>
                            <p v-for="message in form.errors" :key="message" role="alert" class="text-sm text-rose-700">{{ t(message) }}</p>
                        </form>
                        <div
                            class="mt-10 space-y-4 border-t border-slate-200 pt-6 text-xs leading-6 text-slate-500"
                        >
                            <p v-if="['digital', 'downloadable'].includes(product.type)">{{ t('Private digital delivery after payment confirmation.') }}</p>
                            <p v-else-if="product.type !== 'virtual'">{{ t('Delivery options and final shipping costs are calculated at checkout.') }}</p>
                            <p>{{ t('Returns accepted under the store policy within') }}{{ store.settings?.return_days ?? 30 }}{{ t('days of payment.') }}</p>
                            <Link
                                v-if="
                                    $page.props.storeFeatures?.content !== false
                                "
                                :href="route('shop.content', store.slug)"
                                class="inline-block text-slate-900 underline underline-offset-4"
                                >{{ t('Need a little help?') }}</Link
                            >
                        </div>
                    </div>
                </section>
                <section
                    v-if="$page.props.storeFeatures?.marketing !== false"
                    class="mt-12 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8"
                >
                    <h2 class="text-2xl font-medium">{{ t('From our community') }}</h2>
                    <div
                        v-for="r in product.reviews"
                        :key="r.id"
                        class="mt-6 border-b border-slate-100 pb-6"
                    >
                        <p class="text-sm text-amber-700">
                            {{ "★".repeat(r.rating)
                            }}{{ "☆".repeat(5 - r.rating) }}
                        </p>
                        <p class="mt-3 text-sm leading-7 text-slate-500">
                            {{ r.body }}
                        </p>
                        <p class="mt-2 text-xs text-slate-500">{{ t('Verified purchase') }}</p>
                    </div>
                    <p
                        v-if="!product.reviews.length"
                        class="mt-5 text-sm text-slate-500"
                    >{{ t('No reviews yet. Share your experience after your purchase.') }}</p>
                    <form
                        @submit.prevent="
                            review.post(
                                route('customer.reviews', [
                                    store.slug,
                                    product.id,
                                ]),
                                { onSuccess: () => review.reset() },
                            )
                        "
                        class="mt-8 max-w-lg space-y-4"
                    >
                        <label class="text-xs font-medium" for="rating"
                            >{{ t('Your rating') }}</label
                        ><select
                            id="rating"
                            v-model="review.rating"
                            class="ms-4"
                        >
                            <option v-for="n in 5" :key="n" :value="n">
                                {{ n }}{{ t('stars') }}</option></select
                        ><textarea
                            v-model="review.body"
                            :aria-label="t(&quot;Your review&quot;)"
                            class="w-full"
                            rows="3"
                            :placeholder="t(&quot;Share your experience…&quot;)"
                            required
                        ></textarea
                        ><button
                            class="btn-secondary"
                            :disabled="review.processing"
                        >{{ t('Submit verified purchase review') }}</button>
                    </form>
                </section>
            </div></StorefrontLayout
        >
    </div>
</template>
