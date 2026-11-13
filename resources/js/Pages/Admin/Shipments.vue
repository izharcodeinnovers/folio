<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, Link, router } from "@inertiajs/vue3";
import { reactive } from "vue";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import DataTable from "@/Components/DataTable.vue";
import Pagination from "@/Components/Pagination.vue";
import EmptyState from "@/Components/EmptyState.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import { date } from "@/Composables/useMoney";

const props = defineProps({ shipments: Object, filters: Object });
const filters = reactive({
    search: props.filters.search || "",
    status: props.filters.status || "",
    store_id: props.filters.store_id || "",
});
const apply = () =>
    router.get(route("admin.shipments.index"), filters, {
        preserveState: true,
        replace: true,
    });
const reset = () => {
    Object.keys(filters).forEach((key) => (filters[key] = ""));
    apply();
};
</script>

<template>
    <div>
        <Head :title="t(&quot;All shipments&quot;)" />
        <WorkspaceLayout
            platform
            :title="t(&quot;All shipments&quot;)"
            :description="t(&quot;Fulfillment and delivery across every vendor store.&quot;)"
        >
            <template #actions
                ><Link :href="route('admin.orders.index')" class="btn-secondary"
                    >{{ t('View orders') }}</Link
                ></template
            >
            <form
                class="panel mb-6 grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-5"
                @submit.prevent="apply"
            >
                <input
                    v-model="filters.search"
                    :aria-label="t(&quot;Search shipments&quot;)"
                    :placeholder="t(&quot;Tracking, carrier, order, store, or vendor…&quot;)"
                    class="rounded-lg border-slate-200 text-sm sm:col-span-2"
                />
                <select
                    v-model="filters.status"
                    :aria-label="t(&quot;Shipment status&quot;)"
                    class="rounded-lg border-slate-200 text-sm"
                >
                    <option value="">{{ t('All statuses') }}</option>
                    <option value="shipped">{{ t('Shipped') }}</option>
                    <option value="delivered">{{ t('Delivered') }}</option>
                </select>
                <input
                    v-model="filters.store_id"
                    :aria-label="t(&quot;Store ID&quot;)"
                    type="number"
                    min="1"
                    :placeholder="t(&quot;Store ID&quot;)"
                    class="rounded-lg border-slate-200 text-sm"
                />
                <div class="flex gap-2">
                    <button class="btn-primary">{{ t('Apply') }}</button
                    ><button type="button" class="btn-secondary" @click="reset">{{ t('Reset') }}</button>
                </div>
            </form>
            <section class="panel">
                <div v-if="shipments.data.length" class="overflow-x-auto">
                    <DataTable
                        ><thead>
                            <tr>
                                <th>{{ t('Shipment') }}</th>
                                <th>{{ t('Order') }}</th>
                                <th>{{ t('Store / vendor') }}</th>
                                <th>{{ t('Customer') }}</th>
                                <th>{{ t('Shipped') }}</th>
                                <th>{{ t('Delivered') }}</th>
                                <th>{{ t('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="shipment in shipments.data"
                                :key="shipment.id"
                            >
                                <td>
                                    <Link
                                        :href="
                                            route(
                                                'admin.shipments.show',
                                                shipment.id,
                                            )
                                        "
                                        class="font-semibold text-emerald-700"
                                        >{{ shipment.carrier }}</Link
                                    >
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ shipment.tracking_number }}
                                    </p>
                                </td>
                                <td>
                                    <Link
                                        :href="
                                            route(
                                                'admin.orders.show',
                                                shipment.order.id,
                                            )
                                        "
                                        class="font-medium"
                                        >{{ shipment.order.number }}</Link
                                    >
                                </td>
                                <td>
                                    <Link
                                        :href="
                                            route(
                                                'admin.stores.show',
                                                shipment.order.store.id,
                                            )
                                        "
                                        class="font-medium"
                                        >{{ shipment.order.store.name }}</Link
                                    >
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ shipment.order.store.owner?.name }}
                                    </p>
                                </td>
                                <td>{{ shipment.order.customer_name }}</td>
                                <td>{{ date(shipment.shipped_at) }}</td>
                                <td>{{ date(shipment.delivered_at) }}</td>
                                <td>
                                    <StatusBadge :value="shipment.status" />
                                </td>
                            </tr></tbody
                    ></DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;No shipments found&quot;)"
                    :description="t(&quot;Try another search or filter.&quot;)"
                />
                <Pagination :data="shipments" />
            </section>
        </WorkspaceLayout>
    </div>
</template>
