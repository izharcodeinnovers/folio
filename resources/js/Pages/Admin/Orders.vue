<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, Link, router } from "@inertiajs/vue3";
import { reactive } from "vue";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import DataTable from "@/Components/DataTable.vue";
import Pagination from "@/Components/Pagination.vue";
import EmptyState from "@/Components/EmptyState.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import { money, date } from "@/Composables/useMoney";

const props = defineProps({ orders: Object, filters: Object });
const filters = reactive({
    search: props.filters.search || "",
    status: props.filters.status || "",
    payment_status: props.filters.payment_status || "",
    fulfillment_status: props.filters.fulfillment_status || "",
    store_id: props.filters.store_id || "",
});
const apply = () =>
    router.get(route("admin.orders.index"), filters, {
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
        <Head :title="t(&quot;All orders&quot;)" />
        <WorkspaceLayout
            platform
            :title="t(&quot;All orders&quot;)"
            :description="t(&quot;Customer orders from every vendor store.&quot;)"
        >
            <template #actions
                ><Link
                    :href="route('admin.shipments.index')"
                    class="btn-secondary"
                    >{{ t('View shipments') }}</Link
                ></template
            >
            <form
                class="panel mb-6 grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-6"
                @submit.prevent="apply"
            >
                <input
                    v-model="filters.search"
                    :aria-label="t(&quot;Search orders&quot;)"
                    :placeholder="t(&quot;Order, customer, store, or vendor…&quot;)"
                    class="rounded-lg border-slate-200 text-sm xl:col-span-2"
                />
                <select
                    v-model="filters.status"
                    :aria-label="t(&quot;Order status&quot;)"
                    class="rounded-lg border-slate-200 text-sm"
                >
                    <option value="">{{ t('All order statuses') }}</option>
                    <option
                        v-for="status in [
                            'pending_payment',
                            'confirmed',
                            'processing',
                            'completed',
                            'cancelled',
                        ]"
                        :key="status"
                        :value="status"
                    >
                        {{ status.replaceAll("_", " ") }}
                    </option>
                </select>
                <select
                    v-model="filters.payment_status"
                    :aria-label="t(&quot;Payment status&quot;)"
                    class="rounded-lg border-slate-200 text-sm"
                >
                    <option value="">{{ t('All payment statuses') }}</option>
                    <option
                        v-for="status in [
                            'pending',
                            'paid',
                            'failed',
                            'refunded',
                        ]"
                        :key="status"
                        :value="status"
                    >
                        {{ status }}
                    </option>
                </select>
                <select
                    v-model="filters.fulfillment_status"
                    :aria-label="t(&quot;Fulfillment status&quot;)"
                    class="rounded-lg border-slate-200 text-sm"
                >
                    <option value="">{{ t('All fulfillment statuses') }}</option>
                    <option
                        v-for="status in [
                            'unfulfilled',
                            'partial',
                            'fulfilled',
                        ]"
                        :key="status"
                        :value="status"
                    >
                        {{ status }}
                    </option>
                </select>
                <input
                    v-model="filters.store_id"
                    :aria-label="t(&quot;Store ID&quot;)"
                    type="number"
                    min="1"
                    :placeholder="t(&quot;Store ID&quot;)"
                    class="rounded-lg border-slate-200 text-sm"
                />
                <div class="flex gap-2 sm:col-span-2 xl:col-span-6">
                    <button class="btn-primary">{{ t('Apply filters') }}</button
                    ><button type="button" class="btn-secondary" @click="reset">{{ t('Reset') }}</button>
                </div>
            </form>
            <section class="panel">
                <div v-if="orders.data.length" class="overflow-x-auto">
                    <DataTable
                        ><thead>
                            <tr>
                                <th>{{ t('Order') }}</th>
                                <th>{{ t('Store / vendor') }}</th>
                                <th>{{ t('Customer') }}</th>
                                <th>{{ t('Total') }}</th>
                                <th>{{ t('Payment') }}</th>
                                <th>{{ t('Fulfillment') }}</th>
                                <th>{{ t('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="order in orders.data" :key="order.id">
                                <td>
                                    <Link
                                        :href="
                                            route('admin.orders.show', order.id)
                                        "
                                        class="font-semibold text-emerald-700"
                                        >{{ order.number }}</Link
                                    >
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ date(order.created_at) }}
                                    </p>
                                </td>
                                <td>
                                    <Link
                                        :href="
                                            route(
                                                'admin.stores.show',
                                                order.store.id,
                                            )
                                        "
                                        class="font-medium"
                                        >{{ order.store.name }}</Link
                                    >
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ order.store.owner?.name }}
                                    </p>
                                </td>
                                <td>
                                    {{ order.customer_name }}
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ order.email }}
                                    </p>
                                </td>
                                <td>
                                    {{
                                        money(order.total_minor, order.currency)
                                    }}
                                </td>
                                <td>
                                    <StatusBadge
                                        :value="order.payment_status"
                                    />
                                </td>
                                <td>
                                    <StatusBadge
                                        :value="order.fulfillment_status"
                                    />
                                </td>
                                <td><StatusBadge :value="order.status" /></td>
                            </tr></tbody
                    ></DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;No orders found&quot;)"
                    :description="t(&quot;Try another search or filter.&quot;)"
                />
                <Pagination :data="orders" />
            </section>
        </WorkspaceLayout>
    </div>
</template>
