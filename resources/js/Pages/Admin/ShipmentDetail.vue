<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import DataTable from "@/Components/DataTable.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import { date } from "@/Composables/useMoney";

const props = defineProps({ shipment: Object });
const tracking = useForm({
    carrier: props.shipment.carrier,
    tracking_number: props.shipment.tracking_number,
});
const lineName = (id) =>
    props.shipment.lines.find((line) => line.order_line_id === id)?.order_line
        ?.name || `Item #${id}`;
const deliver = () =>
    router.post(
        route("admin.shipments.deliver", props.shipment.id),
        {},
        { preserveScroll: true },
    );
</script>

<template>
    <div>
        <Head :title="`Shipment ${shipment.id}`" />
        <WorkspaceLayout
            platform
            :title="`Shipment #${shipment.id}`"
            :description="`${shipment.carrier} · ${shipment.tracking_number}`"
        >
            <template #actions
                ><Link
                    :href="route('admin.shipments.index')"
                    class="btn-secondary"
                    >{{ t('← All shipments') }}</Link
                ><Link
                    :href="route('admin.orders.show', shipment.order.id)"
                    class="btn-secondary"
                    >{{ t('View order') }}</Link
                ></template
            >
            <div class="mb-6 flex flex-wrap gap-3">
                <StatusBadge :value="shipment.status" /><span
                    class="text-sm text-slate-600"
                    >{{ t('Shipped') }}{{ date(shipment.shipped_at) }}{{ t('· Delivered') }}{{ date(shipment.delivered_at) }}</span
                >
            </div>
            <div
                class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]"
            >
                <div class="space-y-6">
                    <section class="panel">
                        <div class="panel-heading">
                            <h2 class="font-semibold">{{ t('Shipped items') }}</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <DataTable
                                ><thead>
                                    <tr>
                                        <th>{{ t('Item') }}</th>
                                        <th>{{ t('SKU') }}</th>
                                        <th>{{ t('Quantity') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="line in shipment.lines"
                                        :key="line.id"
                                    >
                                        <td>
                                            {{ lineName(line.order_line_id) }}
                                        </td>
                                        <td>{{ line.order_line?.sku }}</td>
                                        <td>{{ line.quantity }}</td>
                                    </tr>
                                </tbody></DataTable
                            >
                        </div>
                    </section>
                    <section class="panel p-6">
                        <h2 class="font-semibold">{{ t('Order & customer') }}</h2>
                        <Link
                            :href="
                                route('admin.orders.show', shipment.order.id)
                            "
                            class="mt-3 block font-medium text-emerald-700"
                            >{{ shipment.order.number }}</Link
                        >
                        <p class="mt-2 text-sm">
                            {{ shipment.order.customer_name }} ·
                            {{ shipment.order.email }}
                        </p>
                        <p class="mt-2 text-sm text-slate-600">
                            {{
                                Object.values(shipment.order.address || {})
                                    .filter(Boolean)
                                    .join(", ")
                            }}
                        </p>
                    </section>
                </div>
                <aside class="space-y-6">
                    <section class="panel p-6">
                        <h2 class="font-semibold">{{ t('Store & vendor') }}</h2>
                        <Link
                            :href="
                                route(
                                    'admin.stores.show',
                                    shipment.order.store.id,
                                )
                            "
                            class="mt-3 block text-emerald-700"
                            >{{ shipment.order.store.name }}</Link
                        >
                        <p class="mt-1 text-sm text-slate-600">
                            {{ shipment.order.store.owner?.name }} ·
                            {{ shipment.order.store.owner?.email }}
                        </p>
                    </section>
                    <section class="panel p-6">
                        <h2 class="font-semibold">{{ t('Tracking') }}</h2>
                        <form
                            class="mt-4 space-y-3"
                            @submit.prevent="
                                tracking.patch(
                                    route(
                                        'admin.shipments.update',
                                        shipment.id,
                                    ),
                                    { preserveScroll: true },
                                )
                            "
                        >
                            <label class="field"
                                ><span>{{ t('Carrier') }}</span
                                ><input
                                    v-model="tracking.carrier"
                                    required
                                    maxlength="100"
                                    class="w-full rounded-lg border-slate-200" /></label
                            ><label class="field"
                                ><span>{{ t('Tracking number') }}</span
                                ><input
                                    v-model="tracking.tracking_number"
                                    required
                                    maxlength="200"
                                    class="w-full rounded-lg border-slate-200"
                            /></label>
                            <p
                                v-if="
                                    tracking.errors.carrier ||
                                    tracking.errors.tracking_number
                                "
                                class="text-sm text-red-600"
                            >
                                {{
                                    tracking.errors.carrier ||
                                    tracking.errors.tracking_number
                                }}
                            </p>
                            <button
                                class="btn-primary"
                                :disabled="tracking.processing"
                            >{{ t('Save tracking') }}</button>
                        </form>
                    </section>
                    <section
                        v-if="shipment.status === 'shipped'"
                        class="panel p-6"
                    >
                        <h2 class="font-semibold">{{ t('Delivery') }}</h2>
                        <p class="mt-2 text-sm text-slate-600">{{ t('Confirm that the carrier delivered this parcel.') }}</p>
                        <button
                            type="button"
                            class="btn-primary mt-4"
                            @click="deliver"
                        >{{ t('Mark delivered') }}</button>
                    </section>
                </aside>
            </div>
        </WorkspaceLayout>
    </div>
</template>
