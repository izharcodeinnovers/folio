<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed, watch } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import StorefrontLayout from "@/Layouts/StorefrontLayout.vue";
import { money } from "@/Composables/useMoney";
const props = defineProps({
    store: Object,
    cart: Object,
    customer: Object,
    shippingMethods: Array,
    quote: Object,
    idempotencyKey: String,
});
const form = useForm({
    name: props.customer?.name || "",
    email: props.customer?.email || "",
    address: {
        line1: "",
        city: "",
        region: "",
        postal_code: "",
        country: props.quote?.country || "",
        phone: "",
    },
    payment_method: props.store.settings?.payment_methods?.[0] || "offline",
    quote_token: props.quote?.token || "",
    idempotency_key: props.idempotencyKey,
});
const estimate = useForm({
    country: props.quote?.country || "",
    shipping_method_id:
        props.quote?.shipping_method_id || props.shippingMethods[0]?.id || "",
    coupon: "",
});
watch(
    () => props.quote,
    (q) => {
        form.quote_token = q?.token || "";
        form.idempotency_key = props.idempotencyKey;
    },
);
watch(
    () => form.address.country,
    (country) => (estimate.country = country.toUpperCase()),
);
const validQuote = computed(
    () =>
        props.quote &&
        props.quote.country === form.address.country.toUpperCase(),
);
</script>
<template>
    <div>
        <Head :title="t(&quot;Checkout&quot;)"
            ><meta name="robots" content="noindex,nofollow" /></Head
        ><StorefrontLayout :store="store"
            ><div class="mx-auto max-w-6xl px-6 py-14">
                <h1 class="text-4xl font-medium tracking-tight">{{ t('Checkout') }}</h1>
                <p class="mt-4 text-sm text-slate-500">{{ t('Confirm your contact details, delivery, and payment method.') }}</p>
                <div
                    class="mt-8 grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_360px]"
                >
                    <form
                        id="place-order"
                        class="panel space-y-8 p-5 sm:p-8"
                        @submit.prevent="
                            form.post(route('shop.place', store.slug))
                        "
                    >
                        <section>
                            <h2 class="mb-5 text-lg font-medium">{{ t('01 · Contact') }}</h2>
                            <p
                                v-if="!customer"
                                class="mb-5 text-xs text-slate-500"
                            >{{ t('Already have an account?') }}<Link
                                    :href="route('customer.login', store.slug)"
                                    class="text-slate-900 underline"
                                    >{{ t('Sign in') }}</Link
                                >
                            </p>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div class="field">
                                    <label for="name">{{ t('Full name') }}</label
                                    ><input
                                        id="name"
                                        v-model="form.name"
                                        autocomplete="name"
                                        required
                                    />
                                </div>
                                <div class="field">
                                    <label for="email">{{ t('Email address') }}</label
                                    ><input
                                        id="email"
                                        v-model="form.email"
                                        type="email"
                                        autocomplete="email"
                                        required
                                    />
                                </div>
                            </div>
                        </section>
                        <section class="border-t border-slate-100 pt-8">
                            <h2 class="mb-5 text-lg font-medium">{{ t('02 · Delivery & billing address') }}</h2>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div
                                    v-for="key in [
                                        'line1',
                                        'city',
                                        'region',
                                        'postal_code',
                                        'country',
                                        'phone',
                                    ]"
                                    :key="key"
                                    class="field"
                                    :class="
                                        key === 'line1' ? 'sm:col-span-2' : ''
                                    "
                                >
                                    <label :for="key">{{
                                        {
                                            line1: "Street address",
                                            city: "City",
                                            region: "State / region",
                                            postal_code: "Postal code",
                                            country:
                                                "Country (2 letter ISO code)",
                                            phone: "Phone",
                                        }[key]
                                    }}</label
                                    ><input
                                        :id="key"
                                        v-model="form.address[key]"
                                        :required="
                                            !['region', 'phone'].includes(key)
                                        "
                                        :maxlength="
                                            key === 'country' ? 2 : undefined
                                        "
                                        :autocomplete="
                                            {
                                                line1: 'address-line1',
                                                city: 'address-level2',
                                                region: 'address-level1',
                                                postal_code: 'postal-code',
                                                country: 'country',
                                                phone: 'tel',
                                            }[key]
                                        "
                                    />
                                </div>
                            </div>
                        </section>
                        <section class="border-t border-slate-100 pt-8">
                            <h2 class="mb-5 text-lg font-medium">{{ t('03 · Payment') }}</h2>
                            <label
                                v-for="method in store.settings
                                    ?.payment_methods || ['offline', 'cod']"
                                :key="method"
                                class="mb-3 flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-5 text-sm"
                                ><input
                                    v-model="form.payment_method"
                                    type="radio"
                                    :value="method"
                                    class="text-emerald-700"
                                />{{
                                    method === "offline"
                                        ? t('Bank transfer / manual payment')
                                        : t('Cash on delivery')
                                }}</label
                            >
                            <p
                                v-if="form.payment_method === 'offline'"
                                class="mt-4 whitespace-pre-line text-xs leading-6 text-slate-500"
                            >
                                {{
                                    store.settings?.payment_instructions ||
                                    t('Payment instructions will be available on your order confirmation.')
                                }}
                            </p>
                        </section>
                        <p
                            v-for="(error, key) in form.errors"
                            :key="key"
                            class="text-xs text-red-600"
                        >
                            {{ error }}
                        </p>
                    </form>
                    <aside class="commerce-summary rounded-2xl p-6 sm:p-7">
                        <h2 class="text-lg font-medium">{{ t('Your order') }}</h2>
                        <div
                            class="mt-5 space-y-3 border-b border-slate-300/40 pb-6"
                        >
                            <div
                                v-for="line in cart.lines"
                                :key="line.id"
                                class="flex justify-between gap-4 text-xs leading-5"
                            >
                                <span
                                    >{{ (line.variant?.product ?? line.product)?.name }} ×
                                    {{ line.quantity }}</span
                                ><span class="shrink-0">{{
                                    money(
                                        (line.variant?.price_minor ?? line.product?.price_minor ?? 0) *
                                            line.quantity,
                                        store.currency,
                                    )
                                }}</span>
                            </div>
                        </div>
                        <form
                            class="my-6 space-y-4"
                            @submit.prevent="
                                estimate.post(
                                    route('shop.quotes', store.slug),
                                    {
                                        preserveScroll: true,
                                    },
                                )
                            "
                        >
                            <div class="field" v-if="shippingMethods.length">
                                <label for="shipping-method"
                                    >{{ t('Delivery method') }}</label
                                ><select
                                    id="shipping-method"
                                    v-model="estimate.shipping_method_id"
                                >
                                    <option value="">{{ t('Choose delivery') }}</option>
                                    <option
                                        v-for="method in shippingMethods"
                                        :key="method.id"
                                        :value="method.id"
                                    >
                                        {{ method.name
                                        }}{{
                                            method.delivery_estimate
                                                ? " · " +
                                                  method.delivery_estimate
                                                : ""
                                        }}
                                    </option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="coupon">{{ t('Have a coupon?') }}</label
                                ><input
                                    id="coupon"
                                    v-model="estimate.coupon"
                                    :placeholder="t(&quot;Enter code&quot;)"
                                />
                            </div>
                            <button
                                class="btn-secondary w-full"
                                :disabled="
                                    estimate.processing || !estimate.country
                                "
                            >
                                {{
                                    estimate.processing
                                        ? t('Calculating…')
                                        : t('Calculate & confirm totals')
                                }}
                            </button>
                            <p class="text-xs leading-5 text-slate-500">{{ t('Enter your country first. Recalculate after changing delivery or coupon details.') }}</p>
                        </form>
                        <dl
                            v-if="quote"
                            class="mb-6 grid grid-cols-2 gap-3 border-t border-slate-300/40 pt-6 text-xs"
                        >
                            <template
                                v-for="[label, key] in [
                                    ['Subtotal', 'subtotal_minor'],
                                    ['Discount', 'discount_minor'],
                                    ['Delivery', 'shipping_minor'],
                                    ['Added tax', 'tax_minor'],
                                    ['Total', 'total_minor'],
                                ]"
                                :key="key"
                                ><dt
                                    :class="
                                        key === 'total_minor'
                                            ? 'font-semibold'
                                            : 'text-slate-500'
                                    "
                                >
                                    {{ label }}
                                </dt>
                                <dd class="text-end font-medium">
                                    {{ key === "discount_minor" ? "−" : ""
                                    }}{{ money(quote[key], store.currency) }}
                                </dd></template
                            >
                        </dl>
                        <button
                            form="place-order"
                            class="btn-primary w-full !border-[var(--brand)] !bg-[var(--brand)] !py-3.5"
                            :disabled="
                                form.processing ||
                                !validQuote ||
                                !cart.lines.length
                            "
                        >
                            {{
                                form.processing
                                    ? t('Placing order…')
                                    : t('Place order')
                            }}
                        </button>
                        <p class="mt-4 text-xs leading-5 text-slate-500">{{ t('Your order reserves stock. Bank transfers remain pending until the store confirms receipt.') }}</p>
                    </aside>
                </div>
            </div></StorefrontLayout
        >
    </div>
</template>
