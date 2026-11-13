<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import EmptyState from "@/Components/EmptyState.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import { money, date } from "@/Composables/useMoney";
const props = defineProps({ store: Object, orders: Object, filters: Object });
const search = ref(props.filters.search || "");
const status = ref(props.filters.status || "");
function filter() {
    router.get(
        route("vendor.orders.index", props.store.slug),
        { search: search.value, status: status.value },
        { preserveState: true, replace: true },
    );
}
</script>
<template>
    <div>
        <Head :title="t(&quot;Orders&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;Orders&quot;)"
            :description="t(&quot;From the first click to the final delivery.&quot;)"
            ><section class="panel">
                <form class="flex flex-wrap gap-3 p-5" @submit.prevent="filter">
                    <input
                        v-model="search"
                        :placeholder="t(&quot;Search order number or email…&quot;)"
                        :aria-label="t(&quot;Search orders&quot;)"
                        class="min-w-0 flex-1"
                    /><select
                        v-model="status"
                        :aria-label="t(&quot;Filter orders&quot;)"
                        @change="filter"
                    >
                        <option value="">{{ t('All statuses') }}</option>
                        <option
                            v-for="s in [
                                'pending_payment',
                                'confirmed',
                                'processing',
                                'completed',
                                'cancelled',
                            ]"
                            :key="s"
                        >
                            {{ s }}
                        </option></select
                    ><button class="btn-secondary">{{ t('Search') }}</button>
                </form>
                <div v-if="orders.data.length" class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Order') }}</th>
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
                                        class="font-semibold text-emerald-700"
                                        :href="
                                            route('vendor.orders.show', [
                                                store.slug,
                                                order.id,
                                            ])
                                        "
                                        >{{ order.number }}</Link
                                    >
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ date(order.created_at) }}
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
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;Ready for your next order&quot;)"
                    :description="t(&quot;Customer orders will appear here. Try a different filter if you're looking for something specific.&quot;)"
                /><Pagination :data="orders" /></section
        ></WorkspaceLayout>
    </div>
</template>
