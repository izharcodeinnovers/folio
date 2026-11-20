<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import StorefrontLayout from "@/Layouts/StorefrontLayout.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import { money, date } from "@/Composables/useMoney";
const props = defineProps({ store: Object, order: Object });
const receipt = useForm({ receipt: null });
const returns = useForm({
    reason: "",
    lines: props.order.lines
        .filter((l) => l.fulfilled_quantity > l.returned_quantity)
        .map((l) => ({
            id: l.id,
            quantity: l.fulfilled_quantity - l.returned_quantity,
        })),
});
function print() {
    window.print();
}
</script>
<template>
    <div>
        <Head :title="order.number"
            ><meta name="robots" content="noindex,nofollow" /></Head
        ><StorefrontLayout :store="store"
            ><div class="mx-auto max-w-4xl px-6 py-14">
                <p
                    class="mb-5 text-xs uppercase tracking-widest text-slate-500"
                >{{ t('Your order') }}</p>
                <h1 class="text-3xl font-medium tracking-tight">
                    {{
                        order.status === "cancelled"
                            ? t('Order cancelled.')
                            : "Thank you, " + order.customer_name + "."
                    }}
                </h1>
                <p class="mt-4 text-sm text-slate-500">
                    {{ order.number }} · {{ date(order.created_at) }}
                </p>
                <div class="my-7 flex flex-wrap items-center gap-3">
                    <StatusBadge :value="order.status" /><StatusBadge
                        :value="order.payment_status"
                    /><StatusBadge :value="order.fulfillment_status" /><button
                        class="ms-auto text-xs text-slate-500 underline"
                        @click="print"
                    >{{ t('Print order summary') }}</button>
                </div>
                <div
                    v-if="
                        order.payment_status !== 'paid' &&
                        order.status !== 'cancelled'
                    "
                    class="mb-8 rounded-xl bg-amber-50 p-6"
                >
                    <h2 class="text-sm font-medium text-amber-900">
                        {{
                            order.payment_method === "cod"
                                ? t('Payment is due on delivery.')
                                : t('Your payment is awaiting confirmation.')
                        }}
                    </h2>
                    <p
                        class="mt-3 whitespace-pre-line text-xs leading-6 text-amber-800"
                    >
                        {{ store.settings?.payment_instructions }}
                    </p>
                    <form
                        v-if="order.payment_method === 'offline'"
                        class="mt-5 flex flex-wrap gap-3"
                        @submit.prevent="
                            receipt.post(
                                route('shop.receipt', [
                                    store.slug,
                                    order.number,
                                ]),
                                { forceFormData: true },
                            )
                        "
                    >
                        <input
                            type="file"
                            accept="image/png,image/jpeg,application/pdf"
                            :aria-label="t(&quot;Payment receipt&quot;)"
                            required
                            class="max-w-full text-xs"
                            @change="receipt.receipt = $event.target.files[0]"
                        /><button
                            class="btn-secondary"
                            :disabled="receipt.processing"
                        >{{ t('Upload payment evidence') }}</button>
                    </form>
                </div>
                <section class="panel">
                    <div class="overflow-x-auto">
                        <DataTable>
                            <thead>
                                <tr>
                                    <th>{{ t('Item') }}</th>
                                    <th>{{ t('Quantity') }}</th>
                                    <th>{{ t('Total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="line in order.lines" :key="line.id">
                                    <td class="font-medium">
                                        {{ line.name }}
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ line.sku }}
                                        </p>
                                        <a
                                            v-if="
                                                ['digital', 'downloadable'].includes(line.type) &&
                                                order.payment_status === 'paid'
                                            "
                                            :href="
                                                route('shop.download', [
                                                    store.slug,
                                                    order.number,
                                                    line.id,
                                                ])
                                            "
                                            class="mt-3 inline-block text-emerald-700"
                                            >{{ t('Download purchase ↓') }}</a
                                        >
                                    </td>
                                    <td>{{ line.quantity }}</td>
                                    <td>
                                        {{
                                            money(
                                                line.price_minor *
                                                    line.quantity,
                                                order.currency,
                                            )
                                        }}
                                    </td>
                                </tr>
                            </tbody>
                        </DataTable>
                    </div>
                    <dl
                        class="ms-auto grid max-w-sm grid-cols-2 gap-3 p-6 text-xs"
                    >
                        <template
                            v-for="[label, key] in [
                                ['Subtotal', 'subtotal_minor'],
                                ['Discount', 'discount_minor'],
                                ['Shipping', 'shipping_minor'],
                                ['Added tax', 'tax_minor'],
                                ['Total', 'total_minor'],
                            ]"
                            :key="key"
                            ><dt>{{ label }}</dt>
                            <dd class="text-end font-semibold">
                                {{ money(order[key], order.currency) }}
                            </dd></template
                        >
                    </dl>
                </section>
                <div class="mt-7 grid gap-6 sm:grid-cols-2">
                    <section class="rounded-xl border border-slate-200 p-6">
                        <h2 class="text-sm font-medium">{{ t('Delivery details') }}</h2>
                        <p class="mt-4 text-xs leading-6 text-slate-500">
                            {{ order.address.line1 }}<br />{{
                                order.address.city
                            }}
                            {{ order.address.region }}<br />{{
                                order.address.postal_code
                            }}
                            · {{ order.address.country }}
                        </p>
                    </section>
                    <section class="rounded-xl border border-slate-200 p-6">
                        <h2 class="text-sm font-medium">{{ t('Tracking') }}</h2>
                        <p
                            v-if="!order.shipments.length"
                            class="mt-4 text-xs text-slate-500"
                        >{{ t('Your store will add tracking here after dispatch.') }}</p>
                        <div
                            v-for="s in order.shipments"
                            :key="s.id"
                            class="mt-4 text-xs leading-6 text-slate-500"
                        >
                            {{ s.carrier }}<br />{{ s.tracking_number }} ·
                            {{ s.status }}
                        </div>
                    </section>
                </div>
                <form
                    v-if="
                        order.payment_status === 'paid' && returns.lines.length
                    "
                    class="panel mt-7 p-6"
                    @submit.prevent="
                        returns.post(
                            route('shop.returns', [store.slug, order.number]),
                        )
                    "
                >
                    <h2 class="mb-4 text-sm font-medium">{{ t('Need to request a return?') }}</h2>
                    <div class="space-y-3">
                        <div
                            v-for="line in returns.lines"
                            :key="line.id"
                            class="flex items-center justify-between gap-4"
                        >
                            <label :for="`return-${line.id}`" class="text-xs">{{
                                order.lines.find((l) => l.id === line.id)?.name
                            }}</label
                            ><input
                                :id="`return-${line.id}`"
                                v-model="line.quantity"
                                type="number"
                                min="1"
                                class="w-20"
                            />
                        </div>
                        <textarea
                            v-model="returns.reason"
                            :aria-label="t(&quot;Return reason&quot;)"
                            required
                            rows="3"
                            :placeholder="t(&quot;Tell us how we can help…&quot;)"
                            class="w-full"
                        ></textarea
                        ><button
                            class="btn-secondary"
                            :disabled="returns.processing"
                        >{{ t('Submit return request') }}</button>
                    </div>
                </form>
                <div v-if="order.returns.length" class="mt-7 space-y-3">
                    <div
                        v-for="r in order.returns"
                        :key="r.id"
                        class="flex justify-between rounded-xl bg-slate-50 p-5 text-xs"
                    >
                        <span>{{ r.reason }}</span
                        ><StatusBadge :value="r.status" />
                    </div>
                </div>
                <button
                    v-if="
                        order.payment_status !== 'paid' &&
                        order.fulfillment_status === 'unfulfilled' &&
                        order.status !== 'cancelled'
                    "
                    class="mt-7 text-xs text-red-700 underline"
                    @click="
                        router.post(
                            route('shop.cancel', [store.slug, order.number]),
                        )
                    "
                >{{ t('Cancel this unpaid order') }}</button
                ><Link
                    :href="route('shop.home', store.slug)"
                    class="mt-10 block text-xs text-slate-500"
                    >{{ t('← Back to the collection') }}</Link
                >
            </div></StorefrontLayout
        >
    </div>
</template>
