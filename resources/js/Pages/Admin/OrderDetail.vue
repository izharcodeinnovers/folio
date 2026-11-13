<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed, ref } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import DataTable from "@/Components/DataTable.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import { money, date } from "@/Composables/useMoney";

const props = defineProps({ order: Object });
const order = computed(() => props.order);
const action = ref("");
const actionForm = useForm({
    reference: "",
    reason: "",
    carrier: "",
    tracking_number: "",
    amount_minor: 0,
    lines: [],
});
const refundAmount = ref("");
const returnId = ref(null);
const returnForm = useForm({
    status: "approved",
    resolution: "",
    restock: false,
});
const refundId = ref(null);
const refundForm = useForm({ status: "succeeded", reference: "" });
const address = computed(() =>
    Object.values(order.value.address || {})
        .filter(Boolean)
        .join(", "),
);
const lineName = (id) =>
    order.value.lines.find((line) => line.id === id)?.name || `Item #${id}`;
const canShip = computed(
    () =>
        !["cancelled", "completed"].includes(order.value.status) &&
        (order.value.payment_status === "paid" ||
            order.value.payment_method === "cod") &&
        order.value.lines.some(
            (line) => line.quantity > line.fulfilled_quantity,
        ),
);
const print = () => window.print();
function openAction(next) {
    action.value = next;
    actionForm.clearErrors();
    actionForm.lines = order.value.lines.map((line) => ({
        id: line.id,
        quantity: line.quantity - line.fulfilled_quantity,
    }));
}
function submitAction() {
    if (action.value === "refund") {
        const digits = new Intl.NumberFormat(undefined, {
            style: "currency",
            currency: order.value.currency,
        }).resolvedOptions().maximumFractionDigits;
        actionForm.amount_minor = Math.round(
            Number(refundAmount.value) * 10 ** digits,
        );
    }
    actionForm.post(
        route("admin.orders.action", [order.value.id, action.value]),
        {
            preserveScroll: true,
            onSuccess: () => {
                action.value = "";
                actionForm.reset();
            },
        },
    );
}
function beginReturn(entry) {
    returnId.value = entry.id;
    returnForm.reset();
    returnForm.status =
        { requested: "approved", approved: "received", received: "resolved" }[
            entry.status
        ] || "approved";
}
</script>

<template>
    <div>
        <Head :title="`Order ${order.number}`" />
        <WorkspaceLayout
            platform
            :title="order.number"
            :description="`Placed ${date(order.created_at)} · ${order.email}`"
        >
            <template #actions
                ><Link :href="route('admin.orders.index')" class="btn-secondary"
                    >{{ t('← All orders') }}</Link
                ><button type="button" class="btn-secondary" @click="print">{{ t('Print') }}</button></template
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
                            <h2 class="font-semibold">{{ t('Items') }}</h2>
                            <button
                                v-if="canShip"
                                type="button"
                                class="btn-primary"
                                @click="openAction('ship')"
                            >{{ t('Create shipment') }}</button>
                        </div>
                        <div class="overflow-x-auto">
                            <DataTable
                                ><thead>
                                    <tr>
                                        <th>{{ t('Product') }}</th>
                                        <th>{{ t('Unit price') }}</th>
                                        <th>{{ t('Ordered') }}</th>
                                        <th>{{ t('Fulfilled') }}</th>
                                        <th>{{ t('Returned') }}</th>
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
                                            <p
                                                v-if="
                                                    line.options &&
                                                    Object.keys(line.options)
                                                        .length
                                                "
                                                class="mt-1 text-xs text-slate-500"
                                            >
                                                {{
                                                    Object.entries(line.options)
                                                        .map(
                                                            ([key, value]) =>
                                                                `${key}: ${value}`,
                                                        )
                                                        .join(" · ")
                                                }}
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
                                        <td>{{ line.returned_quantity }}</td>
                                    </tr>
                                </tbody></DataTable
                            >
                        </div>
                        <dl
                            class="ms-auto grid max-w-sm grid-cols-2 gap-3 p-6 text-sm"
                        >
                            <template
                                v-for="[label, key] in [
                                    ['Subtotal', 'subtotal_minor'],
                                    ['Discount', 'discount_minor'],
                                    ['Shipping', 'shipping_minor'],
                                    ['Tax', 'tax_minor'],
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
                                <dd class="text-end font-semibold">
                                    {{ key === "discount_minor" ? "−" : ""
                                    }}{{ money(order[key], order.currency) }}
                                </dd></template
                            >
                        </dl>
                    </section>
                    <section class="panel p-6">
                        <h2 class="mb-4 font-semibold">{{ t('Payments') }}</h2>
                        <div
                            v-for="payment in order.payments"
                            :key="payment.id"
                            class="mb-4 flex flex-wrap justify-between gap-3 border-b border-slate-100 pb-4 text-sm"
                        >
                            <div>
                                <p>
                                    {{ payment.method }} ·
                                    {{
                                        money(
                                            payment.amount_minor,
                                            payment.currency,
                                        )
                                    }}
                                </p>
                                <p class="mt-1 text-slate-500">{{ t('Reference:') }}{{
                                        payment.reference ||
                                        t('Awaiting confirmation')
                                    }}
                                </p>
                                <p
                                    v-if="payment.captured_at"
                                    class="mt-1 text-slate-500"
                                >{{ t('Captured') }}{{ date(payment.captured_at) }}
                                </p>
                            </div>
                            <StatusBadge :value="payment.status" />
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-if="
                                    order.payment_status !== 'paid' &&
                                    order.status !== 'cancelled'
                                "
                                type="button"
                                class="btn-primary"
                                @click="openAction('settle')"
                            >{{ t('Confirm payment') }}</button
                            ><button
                                v-if="order.payment_status === 'paid'"
                                type="button"
                                class="btn-secondary"
                                @click="openAction('refund')"
                            >{{ t('Request refund') }}</button
                            ><button
                                v-if="
                                    order.payment_status !== 'paid' &&
                                    order.fulfillment_status ===
                                        'unfulfilled' &&
                                    order.status !== 'cancelled'
                                "
                                type="button"
                                class="btn-secondary text-red-700"
                                @click="openAction('cancel')"
                            >{{ t('Cancel order') }}</button>
                        </div>
                    </section>
                    <section v-if="order.shipments.length" class="panel p-6">
                        <h2 class="mb-4 font-semibold">{{ t('Shipments') }}</h2>
                        <div
                            v-for="shipment in order.shipments"
                            :key="shipment.id"
                            class="mb-4 flex flex-wrap justify-between gap-3 rounded-xl border border-slate-200 p-4 text-sm"
                        >
                            <div>
                                <Link
                                    :href="
                                        route(
                                            'admin.shipments.show',
                                            shipment.id,
                                        )
                                    "
                                    class="font-semibold text-emerald-700"
                                    >{{ shipment.carrier }} ·
                                    {{ shipment.tracking_number }}</Link
                                >
                                <p class="mt-1 text-slate-500">{{ t('Shipped') }}{{ date(shipment.shipped_at) }}{{ t('· Delivered') }}{{ date(shipment.delivered_at) }}
                                </p>
                                <p
                                    v-for="line in shipment.lines"
                                    :key="line.id"
                                    class="mt-1 text-xs text-slate-600"
                                >
                                    {{ lineName(line.order_line_id) }} ×
                                    {{ line.quantity }}
                                </p>
                            </div>
                            <StatusBadge :value="shipment.status" />
                        </div>
                    </section>
                    <section v-if="order.returns.length" class="panel p-6">
                        <h2 class="mb-4 font-semibold">{{ t('Returns') }}</h2>
                        <div
                            v-for="entry in order.returns"
                            :key="entry.id"
                            class="mb-4 rounded-xl border border-slate-200 p-4"
                        >
                            <div
                                class="flex flex-wrap justify-between gap-3 text-sm"
                            >
                                <div>
                                    <p>{{ entry.reason }}</p>
                                    <p
                                        v-for="line in entry.lines"
                                        :key="line.id"
                                        class="mt-1 text-xs text-slate-600"
                                    >
                                        {{ lineName(line.order_line_id) }} ×
                                        {{ line.quantity }}
                                    </p>
                                    <p
                                        v-if="entry.resolution"
                                        class="mt-2 text-slate-600"
                                    >
                                        {{ entry.resolution }}
                                    </p>
                                </div>
                                <StatusBadge :value="entry.status" />
                            </div>
                            <button
                                v-if="
                                    [
                                        'requested',
                                        'approved',
                                        'received',
                                    ].includes(entry.status) &&
                                    returnId !== entry.id
                                "
                                type="button"
                                class="btn-secondary mt-4"
                                @click="beginReturn(entry)"
                            >{{ t('Decide return') }}</button>
                            <form
                                v-if="returnId === entry.id"
                                class="mt-4 grid gap-3 sm:grid-cols-2"
                                @submit.prevent="
                                    returnForm.patch(
                                        route('admin.returns.update', entry.id),
                                        {
                                            preserveScroll: true,
                                            onSuccess: () => (returnId = null),
                                        },
                                    )
                                "
                            >
                                <select
                                    v-model="returnForm.status"
                                    :aria-label="t(&quot;Return status&quot;)"
                                    class="rounded-lg border-slate-200"
                                >
                                    <option
                                        v-for="status in {
                                            requested: ['approved', 'rejected'],
                                            approved: ['received'],
                                            received: ['resolved'],
                                        }[entry.status] || []"
                                        :key="status"
                                        :value="status"
                                    >
                                        {{ status }}
                                    </option></select
                                ><input
                                    v-model="returnForm.resolution"
                                    :aria-label="t(&quot;Return resolution&quot;)"
                                    :placeholder="t(&quot;Decision or inspection notes&quot;)"
                                    required
                                    minlength="3"
                                    class="rounded-lg border-slate-200"
                                /><label class="flex items-center gap-2 text-sm"
                                    ><input
                                        v-model="returnForm.restock"
                                        type="checkbox"
                                        :disabled="
                                            returnForm.status !== 'resolved'
                                        "
                                    />{{ t('Restock inspected items') }}</label
                                ><button
                                    class="btn-primary"
                                    :disabled="returnForm.processing"
                                >{{ t('Save return decision') }}</button>
                                <p
                                    v-if="
                                        returnForm.errors.status ||
                                        returnForm.errors.restock
                                    "
                                    class="text-sm text-red-600 sm:col-span-2"
                                >
                                    {{
                                        returnForm.errors.status ||
                                        returnForm.errors.restock
                                    }}
                                </p>
                            </form>
                        </div>
                    </section>
                    <section v-if="order.refunds.length" class="panel p-6">
                        <h2 class="mb-4 font-semibold">{{ t('Refunds') }}</h2>
                        <div
                            v-for="refund in order.refunds"
                            :key="refund.id"
                            class="mb-4 rounded-xl border border-slate-200 p-4"
                        >
                            <div
                                class="flex flex-wrap justify-between gap-3 text-sm"
                            >
                                <div>
                                    <p>
                                        {{
                                            money(
                                                refund.amount_minor,
                                                order.currency,
                                            )
                                        }}
                                        · {{ refund.reason }}
                                    </p>
                                    <p
                                        v-if="refund.reference"
                                        class="mt-1 text-slate-500"
                                    >{{ t('Reference:') }}{{ refund.reference }}
                                    </p>
                                </div>
                                <StatusBadge :value="refund.status" />
                            </div>
                            <button
                                v-if="
                                    refund.status === 'requested' &&
                                    refundId !== refund.id
                                "
                                type="button"
                                class="btn-secondary mt-4"
                                @click="refundId = refund.id"
                            >{{ t('Record outcome') }}</button>
                            <form
                                v-if="refundId === refund.id"
                                class="mt-4 flex flex-wrap gap-3"
                                @submit.prevent="
                                    refundForm.patch(
                                        route(
                                            'admin.refunds.update',
                                            refund.id,
                                        ),
                                        {
                                            preserveScroll: true,
                                            onSuccess: () => (refundId = null),
                                        },
                                    )
                                "
                            >
                                <select
                                    v-model="refundForm.status"
                                    :aria-label="t(&quot;Refund outcome&quot;)"
                                    class="rounded-lg border-slate-200"
                                >
                                    <option value="succeeded">{{ t('Transfer completed') }}</option>
                                    <option value="rejected">{{ t('Rejected') }}</option></select
                                ><input
                                    v-model="refundForm.reference"
                                    :aria-label="t(&quot;Refund reference&quot;)"
                                    :placeholder="t(&quot;Transfer / decision reference&quot;)"
                                    required
                                    minlength="3"
                                    class="rounded-lg border-slate-200"
                                /><button
                                    class="btn-primary"
                                    :disabled="refundForm.processing"
                                >{{ t('Save outcome') }}</button>
                                <p
                                    v-if="refundForm.errors.status"
                                    class="text-sm text-red-600"
                                >
                                    {{ t(refundForm.errors.status) }}
                                </p>
                            </form>
                        </div>
                    </section>
                    <section class="panel p-6">
                        <h2 class="mb-4 font-semibold">{{ t('Order timeline') }}</h2>
                        <ol class="space-y-4">
                            <li
                                v-for="event in [...order.events].reverse()"
                                :key="event.id"
                                class="border-s-2 border-emerald-200 ps-4 text-sm"
                            >
                                <p class="font-medium">
                                    {{ event.action.replaceAll("_", " ") }}
                                </p>
                                <p class="mt-1">{{ event.message }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ date(event.created_at) }} ·
                                    {{ event.actor }}
                                </p>
                            </li>
                        </ol>
                    </section>
                </div>
                <aside class="space-y-6">
                    <section class="panel p-6">
                        <h2 class="font-semibold">{{ t('Store & vendor') }}</h2>
                        <Link
                            :href="route('admin.stores.show', order.store.id)"
                            class="mt-3 block font-medium text-emerald-700"
                            >{{ order.store.name }}</Link
                        >
                        <p class="mt-1 text-sm text-slate-600">
                            {{ order.store.owner?.name }} ·
                            {{ order.store.owner?.email }}
                        </p>
                    </section>
                    <section class="panel p-6">
                        <h2 class="font-semibold">{{ t('Customer & delivery') }}</h2>
                        <p class="mt-3 text-sm">{{ order.customer_name }}</p>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ order.email }}
                        </p>
                        <p class="mt-3 text-sm text-slate-600">
                            {{ address || t('No delivery address') }}
                        </p>
                        <p class="mt-4 text-xs text-slate-500">{{ t('Payment method:') }}{{ order.payment_method }}
                        </p>
                    </section>
                    <section v-if="action" class="panel p-6">
                        <h2 class="font-semibold capitalize">
                            {{
                                action === "ship" ? t('Create shipment') : action
                            }}{{ t('order') }}</h2>
                        <form
                            class="mt-4 space-y-3"
                            @submit.prevent="submitAction"
                        >
                            <input
                                v-if="action === 'settle'"
                                v-model="actionForm.reference"
                                required
                                minlength="3"
                                :aria-label="t(&quot;Payment reference&quot;)"
                                :placeholder="t(&quot;Payment reference&quot;)"
                                class="w-full rounded-lg border-slate-200"
                            /><textarea
                                v-if="
                                    action === 'cancel' || action === 'refund'
                                "
                                v-model="actionForm.reason"
                                required
                                minlength="3"
                                :aria-label="t(&quot;Reason&quot;)"
                                :placeholder="t(&quot;Reason&quot;)"
                                class="w-full rounded-lg border-slate-200"
                            /><label v-if="action === 'refund'" class="field"
                                ><span
                                    >{{ t('Refund amount (') }}{{ order.currency }})</span
                                ><input
                                    v-model="refundAmount"
                                    type="number"
                                    min="0.01"
                                    step="any"
                                    required
                                    class="w-full rounded-lg border-slate-200" /></label
                            ><template v-if="action === 'ship'"
                                ><input
                                    v-model="actionForm.carrier"
                                    required
                                    :aria-label="t(&quot;Carrier&quot;)"
                                    :placeholder="t(&quot;Carrier&quot;)"
                                    class="w-full rounded-lg border-slate-200" /><input
                                    v-model="actionForm.tracking_number"
                                    required
                                    :aria-label="t(&quot;Tracking number&quot;)"
                                    :placeholder="t(&quot;Tracking number&quot;)"
                                    class="w-full rounded-lg border-slate-200" /><label
                                    v-for="(line, index) in actionForm.lines"
                                    :key="line.id"
                                    class="field"
                                    ><span
                                        >{{ lineName(line.id) }} ({{
                                            order.lines.find(
                                                (item) => item.id === line.id,
                                            ).quantity -
                                            order.lines.find(
                                                (item) => item.id === line.id,
                                            ).fulfilled_quantity
                                        }}{{ t('left)') }}</span
                                    ><input
                                        v-model.number="
                                            actionForm.lines[index].quantity
                                        "
                                        type="number"
                                        min="0"
                                        :max="
                                            order.lines.find(
                                                (item) => item.id === line.id,
                                            ).quantity -
                                            order.lines.find(
                                                (item) => item.id === line.id,
                                            ).fulfilled_quantity
                                        "
                                        class="w-full rounded-lg border-slate-200" /></label
                            ></template>
                            <p
                                v-if="Object.keys(actionForm.errors).length"
                                class="text-sm text-red-600"
                            >
                                {{ Object.values(actionForm.errors)[0] }}
                            </p>
                            <div class="flex gap-2">
                                <button
                                    class="btn-primary"
                                    :disabled="actionForm.processing"
                                >{{ t('Submit') }}</button
                                ><button
                                    type="button"
                                    class="btn-secondary"
                                    @click="action = ''"
                                >{{ t('Close') }}</button>
                            </div>
                        </form>
                    </section>
                </aside>
            </div>
        </WorkspaceLayout>
    </div>
</template>
