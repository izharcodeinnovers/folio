<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import StorefrontLayout from "@/Layouts/StorefrontLayout.vue";
import EmptyState from "@/Components/EmptyState.vue";
import { money } from "@/Composables/useMoney";
const props = defineProps({ store: Object, cart: Object });
const subtotal = computed(() =>
    props.cart.lines.reduce(
        (total, l) => total + (l.variant?.price_minor ?? l.product?.price_minor ?? 0) * l.quantity,
        0,
    ),
);
function quantity(line, value) {
    router.patch(
        route("shop.cart.update", [props.store.slug, line.id]),
        {
            product_variant_id: line.product_variant_id,
            product_id: line.product_id,
            quantity: Number(value),
        },
        { preserveScroll: true },
    );
}
</script>
<template>
    <div>
        <Head :title="t(&quot;Your bag&quot;)" /><StorefrontLayout :store="store"
            ><div class="mx-auto max-w-7xl px-6 py-14">
                <h1 class="text-4xl font-medium tracking-tight">{{ t('Your shopping bag') }}</h1>
                <p class="mt-4 text-sm text-slate-500">{{ t('Review your items before continuing to checkout.') }}</p>
                <div
                    v-if="cart.lines.length"
                    class="mt-10 grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_340px]"
                >
                    <section class="space-y-4">
                        <article
                            v-for="line in cart.lines"
                            :key="line.id"
                            class="flex gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:gap-5 sm:p-6"
                        >
                            <div
                                class="h-28 w-24 shrink-0 overflow-hidden rounded-lg bg-[var(--wash)]"
                            >
                                <img
                                    v-if="(line.variant?.product ?? line.product)?.image_path"
                                    :src="`/storage/${(line.variant?.product ?? line.product).image_path}`"
                                    :alt="(line.variant?.product ?? line.product).name"
                                    class="h-full w-full object-cover"
                                />
                            </div>
                            <div
                                class="flex flex-1 flex-wrap justify-between gap-4"
                            >
                                <div>
                                    <h2 class="text-sm font-medium">
                                        {{
                                            (line.variant?.product ?? line.product)?.name ||
                                            t('Unavailable product')
                                        }}
                                    </h2>
                                    <p class="mt-2 text-xs text-slate-500">
                                        {{ line.variant?.name || t(line.product?.type === 'downloadable' ? 'Downloadable Product' : line.product?.type === 'virtual' ? 'Virtual Product' : 'Simple Product') }} ·
                                        {{ line.variant?.sku ?? line.product?.sku }}
                                    </p>
                                    <div class="mt-5 flex items-center gap-5">
                                        <label
                                            class="sr-only"
                                            :for="`qty-${line.id}`"
                                            >{{ t('Quantity') }}</label
                                        ><input
                                            :id="`qty-${line.id}`"
                                            type="number"
                                            :value="line.quantity"
                                            min="1"
                                            max="999"
                                            class="w-20"
                                            @change="
                                                quantity(
                                                    line,
                                                    $event.target.value,
                                                )
                                            "
                                        /><button
                                            class="text-xs text-slate-500 underline"
                                            @click="
                                                router.delete(
                                                    route('shop.cart.destroy', [
                                                        store.slug,
                                                        line.id,
                                                    ]),
                                                    { preserveScroll: true },
                                                )
                                            "
                                        >{{ t('Remove') }}</button>
                                    </div>
                                </div>
                                <p class="text-sm font-medium">
                                    {{
                                        money(
                                            (line.variant?.price_minor ?? line.product?.price_minor ?? 0) *
                                                line.quantity,
                                            store.currency,
                                        )
                                    }}
                                </p>
                            </div>
                        </article>
                    </section>
                    <aside class="commerce-summary rounded-2xl p-6 sm:p-7">
                        <h2 class="text-lg font-medium">{{ t('The details') }}</h2>
                        <div class="my-7 flex justify-between text-sm">
                            <span class="text-slate-500">{{ t('Subtotal') }}</span
                            ><span>{{ money(subtotal, store.currency) }}</span>
                        </div>
                        <p class="mb-7 text-xs leading-6 text-slate-500">{{ t('Shipping, discounts and taxes are calculated at checkout. Prices and availability are confirmed before your order is placed.') }}</p>
                        <Link
                            :href="route('shop.checkout', store.slug)"
                            class="btn-primary w-full !border-[var(--brand)] !bg-[var(--brand)]"
                            >{{ t('Continue to checkout →') }}</Link
                        ><Link
                            :href="route('shop.home', store.slug)"
                            class="mt-5 block text-center text-xs text-slate-500"
                            >{{ t('Keep exploring') }}</Link
                        >
                    </aside>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;A little room for something lovely&quot;)"
                    :description="t(&quot;Your bag is empty. Explore the collection to find your next favorite.&quot;)"
                    ><Link
                        :href="route('shop.home', store.slug)"
                        class="btn-primary mt-4"
                        >{{ t('Explore the collection') }}</Link
                    ></EmptyState
                >
            </div></StorefrontLayout
        >
    </div>
</template>
