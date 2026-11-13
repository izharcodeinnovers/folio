<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { ref } from "vue";
import { Head, useForm, Link } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import Modal from "@/Components/Modal.vue";
import { money, date } from "@/Composables/useMoney";
const props = defineProps({ store: Object, order: Object });
const action = ref("");
const form = useForm({
    reference: "",
    reason: "",
    carrier: "",
    tracking_number: "",
    amount_minor: 0,
    lines: [],
});
function show(value) {
    action.value = value;
    form.clearErrors();
    form.lines = props.order.lines.map((l) => ({
        id: l.id,
        quantity: l.quantity - l.fulfilled_quantity,
    }));
}
function submit() {
    form.post(
        route("vendor.orders.action", [
            props.store.slug,
            props.order.id,
            action.value,
        ]),
        { preserveScroll: true, onSuccess: () => (action.value = "") },
    );
}
function print() {
    window.print();
}
const returnForm = useForm({
    status: "approved",
    resolution: "",
    restock: false,
});
const refundForm = useForm({ status: "succeeded", reference: "" });
</script>
<template>
    <div>
        <Head :title="order.number" /><WorkspaceLayout
            :store="store"
            :title="order.number"
            :description="`Placed ${date(order.created_at)} · ${order.email}`"
            ><template #actions
                ><Link
                    :href="route('vendor.orders.index', store.slug)"
                    class="btn-secondary"
                    >{{ t('Back to orders') }}</Link
                ><button class="btn-secondary" @click="print">{{ t('Print') }}</button></template
            >
            <div class="mb-6 flex flex-wrap gap-3">
                <StatusBadge :value="order.status" /><StatusBadge
                    :value="order.payment_status"
                /><StatusBadge :value="order.fulfillment_status" />
            </div>
            <div
                class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_320px]"
            >
                <div class="space-y-6">
                    <section class="panel">
                        <div class="panel-heading">
                            <h2 class="text-sm font-semibold">{{ t('Items') }}</h2>
                            <button
                                v-if="
                                    order.status !== 'cancelled' &&
                                    order.fulfillment_status !== 'fulfilled'
                                "
                                class="btn-primary"
                                @click="show('ship')"
                            >{{ t('Create fulfillment') }}</button>
                        </div>
                        <div class="overflow-x-auto">
                            <DataTable>
                                <thead>
                                    <tr>
                                        <th>{{ t('Product') }}</th>
                                        <th>{{ t('Price') }}</th>
                                        <th>{{ t('Ordered') }}</th>
                                        <th>{{ t('Fulfilled') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="line in order.lines"
                                        :key="line.id"
                                    >
                                        <td class="font-medium">
                                            {{ line.name }}
                                            <p
                                                class="mt-1 text-xs text-slate-500"
                                            >
                                                {{ line.sku }}
                                            </p>
                                        </td>
                                        <td>
                                            {{
                                                money(
                                                    line.price_minor,
                                                    order.currency,
                                                )
                                            }}
                                        </td>
                                        <td>{{ line.quantity }}</td>
                                        <td>{{ line.fulfilled_quantity }}</td>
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
                                ><dt
                                    :class="
                                        key === 'total_minor'
                                            ? 'font-bold'
                                            : 'text-slate-500'
                                    "
                                >
                                    {{ label }}
                                </dt>
                                <dd class="text-end font-semibold">
                                    {{ key === "discount_minor" ? "−" : ""
                                    }}{{ money(order[key], order.currency) }}
                                </dd></template
                            >
                        </dl>
                    </section>
                    <section class="panel p-6">
                        <h2 class="mb-5 text-sm font-semibold">{{ t('Payment') }}</h2>
                        <div
                            v-for="payment in order.payments"
                            :key="payment.id"
                            class="flex flex-wrap items-center justify-between gap-4"
                        >
                            <div>
                                <p class="text-xs capitalize">
                                    {{ payment.method }} ·
                                    {{
                                        money(
                                            payment.amount_minor,
                                            payment.currency,
                                        )
                                    }}
                                </p>
                                <p class="mt-2 text-xs text-slate-500">{{ t('Reference:') }}{{
                                        payment.reference ||
                                        t('Awaiting confirmation')
                                    }}
                                </p>
                            </div>
                            <StatusBadge :value="payment.status" />
                        </div>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <button
                                v-if="
                                    order.payment_status !== 'paid' &&
                                    order.status !== 'cancelled'
                                "
                                class="btn-primary"
                                @click="show('settle')"
                            >{{ t('Confirm received payment') }}</button
                            ><button
                                v-if="order.payment_status === 'paid'"
                                class="btn-secondary"
                                @click="show('refund')"
                            >{{ t('Request refund') }}</button
                            ><button
                                v-if="
                                    order.payment_status !== 'paid' &&
                                    order.fulfillment_status ===
                                        'unfulfilled' &&
                                    order.status !== 'cancelled'
                                "
                                class="btn-secondary text-red-600"
                                @click="show('cancel')"
                            >{{ t('Cancel order') }}</button>
                        </div>
                    </section>
                    <section v-if="order.shipments.length" class="panel p-6">
                        <h2 class="mb-5 text-sm font-semibold">{{ t('Fulfillments') }}</h2>
                        <div
                            v-for="s in order.shipments"
                            :key="s.id"
                            class="mb-3 flex justify-between gap-3 text-xs"
                        >
                            <div>
                                {{ s.carrier }} · {{ s.tracking_number }}
                                <p class="mt-1 text-slate-500">
                                    {{ date(s.shipped_at) }}
                                </p>
                            </div>
                            <StatusBadge :value="s.status" />
                        </div>
                    </section>
                    <section v-if="order.returns.length" class="panel p-6">
                        <h2 class="mb-5 text-sm font-semibold">{{ t('Return requests') }}</h2>
                        <div
                            v-for="r in order.returns"
                            :key="r.id"
                            class="mb-5 rounded-xl border border-slate-200 p-4"
                        >
                            <div class="mb-3 flex justify-between">
                                <p class="text-xs">{{ r.reason }}</p>
                                <StatusBadge :value="r.status" />
                            </div>
                            <form
                                v-if="
                                    !['resolved', 'rejected'].includes(r.status)
                                "
                                @submit.prevent="
                                    returnForm.patch(
                                        route('vendor.returns.update', [
                                            store.slug,
                                            r.id,
                                        ]),
                                    )
                                "
                                class="flex flex-wrap gap-3"
                            >
                                <select
                                    v-model="returnForm.status"
                                    :aria-label="t(&quot;Return status&quot;)"
                                >
                                    <option
                                        v-for="status in [
                                            'approved',
                                            'rejected',
                                            'received',
                                            'resolved',
                                        ]"
                                        :key="status"
                                    >
                                        {{ status }}
                                    </option></select
                                ><input
                                    v-model="returnForm.resolution"
                                    :placeholder="t(&quot;Inspection or decision notes&quot;)"
                                    :aria-label="t(&quot;Resolution&quot;)"
                                    required
                                /><label class="flex items-center gap-2 text-xs"
                                    ><input
                                        v-model="returnForm.restock"
                                        type="checkbox"
                                    />{{ t('Restock inspected items') }}</label
                                ><button
                                    class="btn-secondary"
                                    :disabled="returnForm.processing"
                                >{{ t('Update') }}</button>
                            </form>
                        </div>
                    </section>
                    <section v-if="order.refunds.length" class="panel p-6">
                        <h2 class="mb-5 text-sm font-semibold">{{ t('Refunds') }}</h2>
                        <div
                            v-for="r in order.refunds"
                            :key="r.id"
                            class="mb-5 rounded-xl border border-slate-200 p-4"
                        >
                            <div class="mb-3 flex justify-between text-xs">
                                <p>
                                    {{ money(r.amount_minor, order.currency) }}
                                    ·
                                    {{ r.reason }}
                                </p>
                                <StatusBadge :value="r.status" />
                            </div>
                            <form
                                v-if="r.status === 'requested'"
                                @submit.prevent="
                                    refundForm.patch(
                                        route('vendor.refunds.update', [
                                            store.slug,
                                            r.id,
                                        ]),
                                    )
                                "
                                class="flex flex-wrap gap-3"
                            >
                                <select
                                    v-model="refundForm.status"
                                    :aria-label="t(&quot;Refund outcome&quot;)"
                                >
                                    <option value="succeeded">{{ t('Transfer completed') }}</option>
                                    <option value="rejected">{{ t('Rejected') }}</option></select
                                ><input
                                    v-model="refundForm.reference"
                                    required
                                    :placeholder="t(&quot;Bank transfer / decision reference&quot;)"
                                    :aria-label="t(&quot;Refund reference&quot;)"
                                /><button
                                    class="btn-secondary"
                                    :disabled="refundForm.processing"
                                >{{ t('Record outcome') }}</button>
                            </form>
                        </div>
                    </section>
                    <section class="panel p-6">
                        <h2 class="mb-6 text-sm font-semibold">{{ t('Order timeline') }}</h2>
                        <div
                            v-for="event in [...order.events].reverse()"
                            :key="event.id"
                            class="relative ms-1 border-s border-slate-200 pb-7 ps-6"
                        >
                            <span
                                class="absolute -start-1 top-1 h-2 w-2 rounded-full bg-emerald-500"
                            ></span>
                            <p class="text-xs">{{ event.message }}</p>
                            <p class="mt-2 text-xs text-slate-500">
                                {{ date(event.created_at) }} · {{ event.actor }}
                            </p>
                        </div>
                    </section>
                </div>
                <section class="panel p-6">
                    <h2 class="mb-5 text-sm font-semibold">{{ t('Customer & delivery') }}</h2>
                    <p class="text-sm font-medium">{{ order.customer_name }}</p>
                    <p class="mt-2 break-all text-xs text-slate-500">
                        {{ order.email }}
                    </p>
                    <div
                        class="mt-6 border-t border-slate-100 pt-5 text-xs leading-6 text-slate-500"
                    >
                        <p>{{ order.address.line1 }}</p>
                        <p>
                            {{ order.address.city }}, {{ order.address.region }}
                        </p>
                        <p>
                            {{ order.address.postal_code }} ·
                            {{ order.address.country }}
                        </p>
                        <p>{{ order.address.phone }}</p>
                    </div>
                </section>
            </div>
            <Modal :show="!!action" @close="action = ''"
                ><form @submit.prevent="submit" class="p-7">
                    <h2 class="mb-6 text-xl font-semibold capitalize">
                        {{
                            action
                                .replace("settle", "Confirm payment")
                                .replace("ship", "Create fulfillment")
                        }}
                    </h2>
                    <div class="space-y-4">
                        <div v-if="action === 'settle'" class="field">
                            <label for="reference">{{ t('Settlement reference') }}</label
                            ><input
                                id="reference"
                                v-model="form.reference"
                                required
                            />
                            <p class="text-xs leading-5 text-slate-500">{{ t('Confirm only after verifying that funds reached your account.') }}</p>
                        </div>
                        <div
                            v-if="['cancel', 'refund'].includes(action)"
                            class="field"
                        >
                            <label for="reason">{{ t('Reason') }}</label
                            ><textarea
                                id="reason"
                                v-model="form.reason"
                                required
                            ></textarea>
                        </div>
                        <div v-if="action === 'refund'" class="field">
                            <label for="amount"
                                >{{ t('Refund amount in minor units') }}</label
                            ><input
                                id="amount"
                                v-model="form.amount_minor"
                                type="number"
                                min="1"
                                required
                            />
                            <p class="text-xs text-slate-500">{{ t('Creates a request. Complete the bank transfer before recording success.') }}</p>
                        </div>
                        <template v-if="action === 'ship'"
                            ><div class="field">
                                <label for="carrier"
                                    >{{ t('Carrier / fulfillment method') }}</label
                                ><input
                                    id="carrier"
                                    v-model="form.carrier"
                                    required
                                />
                            </div>
                            <div class="field">
                                <label for="tracking"
                                    >{{ t('Tracking / fulfillment reference') }}</label
                                ><input
                                    id="tracking"
                                    v-model="form.tracking_number"
                                    required
                                />
                            </div>
                            <div
                                v-for="(line, i) in form.lines"
                                :key="line.id"
                                class="flex items-center justify-between gap-3"
                            >
                                <label
                                    :for="`line-${line.id}`"
                                    class="text-xs"
                                    >{{ order.lines[i].name }}</label
                                ><input
                                    :id="`line-${line.id}`"
                                    type="number"
                                    v-model="line.quantity"
                                    min="0"
                                    :max="
                                        order.lines[i].quantity -
                                        order.lines[i].fulfilled_quantity
                                    "
                                    class="w-24"
                                /></div
                        ></template>
                        <p
                            v-for="(error, key) in form.errors"
                            :key="key"
                            class="text-xs text-red-600"
                        >
                            {{ error }}
                        </p>
                    </div>
                    <div class="mt-7 flex justify-end gap-3">
                        <button
                            type="button"
                            class="btn-secondary"
                            @click="action = ''"
                        >{{ t('Cancel') }}</button
                        ><button
                            class="btn-primary"
                            :disabled="form.processing"
                        >{{ t('Confirm') }}</button>
                    </div>
                </form></Modal
            ></WorkspaceLayout
        >
    </div>
</template>
