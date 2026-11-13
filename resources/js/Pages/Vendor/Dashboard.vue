<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import StatCard from "@/Components/StatCard.vue";
import DashboardChart from "@/Components/DashboardChart.vue";
import DataTable from "@/Components/DataTable.vue";
import { Link, Head } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Icon from "@/Components/Icon.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import EmptyState from "@/Components/EmptyState.vue";
import { money, date } from "@/Composables/useMoney";
const props = defineProps({
    store: Object,
    metrics: Object,
    recentOrders: Array,
    salesSeries: Array,
    topProducts: Array,
});
</script>
<template>
    <div>
        <Head :title="t(&quot;Overview&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;Your business, at a glance&quot;)"
            :description="t(&quot;Sales, orders, and the next things that need your attention.&quot;)"
            ><template #actions
                ><Link
                    v-if="$page.props.storeAccess?.features?.catalog !== false"
                    :href="route('vendor.products.create', store.slug)"
                    class="btn-primary"
                    ><Icon name="plus" :size="16" />{{ t('Add product') }}</Link
                ></template
            >
            <div class="mb-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    v-for="(card, i) in [
                        {
                            label: 'Sales this month',
                            value: money(metrics.sales, store.currency),
                            icon: 'chart',
                            note: 'Confirmed payments · ' + store.currency,
                        },
                        {
                            label: 'Orders this month',
                            value: metrics.orders,
                            icon: 'bag',
                            note: metrics.unfulfilled + ' ready to fulfill',
                        },
                        {
                            label: 'Customers',
                            value: metrics.customers,
                            icon: 'people',
                            note: 'Registered store accounts',
                        },
                        {
                            label: 'Active catalog',
                            value: metrics.products,
                            icon: 'box',
                            note: metrics.low_stock + ' variants running low',
                        },
                    ]"
                    :key="i"
                    v-bind="card"
                />
            </div>
            <div class="mb-7 grid gap-6 xl:grid-cols-[minmax(0,1fr)_310px]">
                <section class="panel">
                    <div class="panel-heading">
                        <div>
                            <h2 class="text-sm font-semibold">{{ t('Sales overview') }}</h2>
                            <p class="mt-1 text-xs text-slate-500">{{ t('Captured revenue over the last 7 days') }}</p>
                        </div>
                        <span
                            class="rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-500"
                            >{{ t('Last 7 days') }}</span
                        >
                    </div>
                    <div class="px-6 pb-5 pt-7">
                        <p class="text-2xl font-semibold">
                            {{
                                money(
                                    salesSeries.reduce(
                                        (sum, d) => sum + d.value,
                                        0,
                                    ),
                                    store.currency,
                                )
                            }}
                        </p>
                        <DashboardChart
                            class="mt-7"
                            :series="salesSeries"
                            :currency="store.currency"
                            :label="t(&quot;Captured revenue over the last seven days&quot;)"
                        />
                    </div>
                </section>
                <section class="rounded-2xl bg-[#182d29] p-6 text-white">
                    <p
                        class="text-xs font-semibold uppercase tracking-widest text-[#bad8c8]"
                    >{{ t('Store health') }}</p>
                    <h2
                        class="mt-5 break-words text-2xl font-semibold tracking-tight"
                    >
                        {{ store.name }}
                    </h2>
                    <div class="mt-6 space-y-4 text-sm">
                        <div
                            class="flex items-center justify-between gap-3 border-b border-white/15 pb-4"
                        >
                            <span class="text-[#bad8c8]">{{ t('Storefront') }}</span
                            ><StatusBadge :value="store.status" />
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-[#bad8c8]"
                                >{{ t('Awaiting fulfillment') }}</span
                            ><span class="font-semibold">{{
                                metrics.unfulfilled
                            }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-[#bad8c8]"
                                >{{ t('Low-stock variants') }}</span
                            ><span class="font-semibold">{{
                                metrics.low_stock
                            }}</span>
                        </div>
                    </div>
                    <Link
                        v-if="
                            $page.props.storeAccess?.role === 'owner' ||
                            $page.props.storeAccess?.permissions?.includes(
                                'settings',
                            )
                        "
                        :href="route('vendor.settings', store.slug)"
                        class="mt-8 inline-flex min-h-11 items-center gap-3 rounded-xl bg-white px-4 text-sm font-semibold text-[#182d29]"
                        >{{ t('Manage store') }}<Icon name="arrow" :size="17"
                    /></Link>
                </section>
            </div>
            <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_310px]">
                <section class="panel">
                    <div class="panel-heading">
                        <h2 class="text-sm font-semibold">{{ t('Recent orders') }}</h2>
                        <Link
                            :href="route('vendor.orders.index', store.slug)"
                            class="text-[11px] font-medium text-emerald-700"
                            >{{ t('View all orders →') }}</Link
                        >
                    </div>
                    <div v-if="recentOrders.length" class="overflow-x-auto">
                        <DataTable>
                            <thead>
                                <tr>
                                    <th>{{ t('Order') }}</th>
                                    <th>{{ t('Customer') }}</th>
                                    <th>{{ t('Status') }}</th>
                                    <th>{{ t('Amount') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="order in recentOrders"
                                    :key="order.id"
                                >
                                    <td>
                                        <Link
                                            :href="
                                                route('vendor.orders.show', [
                                                    store.slug,
                                                    order.id,
                                                ])
                                            "
                                            class="font-semibold text-slate-700"
                                            >{{ order.number }}</Link
                                        >
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ date(order.created_at) }}
                                        </p>
                                    </td>
                                    <td>{{ order.customer_name }}</td>
                                    <td>
                                        <StatusBadge :value="order.status" />
                                    </td>
                                    <td class="font-semibold">
                                        {{
                                            money(
                                                order.total_minor,
                                                order.currency,
                                            )
                                        }}
                                    </td>
                                </tr>
                            </tbody>
                        </DataTable>
                    </div>
                    <EmptyState
                        v-else
                        :title="t(&quot;Your first order starts here&quot;)"
                        :description="t(&quot;Publish your store and share it with the world. Orders will appear here as customers check out.&quot;)"
                        icon="bag"
                    />
                </section>
                <section class="panel">
                    <div class="panel-heading">
                        <h2 class="text-sm font-semibold">{{ t('Bestsellers') }}</h2>
                        <span class="text-xs text-slate-500">{{ t('All time') }}</span>
                    </div>
                    <div
                        v-if="topProducts.length"
                        class="divide-y divide-slate-100"
                    >
                        <div
                            v-for="(product, i) in topProducts"
                            :key="product.name"
                            class="flex items-center gap-3 px-5 py-5"
                        >
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-50 text-xs text-slate-500"
                                >0{{ i + 1 }}</span
                            >
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-medium">
                                    {{ product.name }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ product.units }}{{ t('sold') }}</p>
                            </div>
                            <p class="text-xs font-semibold">
                                {{ money(product.revenue, store.currency) }}
                            </p>
                        </div>
                    </div>
                    <EmptyState
                        v-else
                        :title="t(&quot;Room for a bestseller&quot;)"
                        :description="t(&quot;Your most popular products will appear after confirmed sales.&quot;)"
                    />
                </section>
            </div>
        </WorkspaceLayout>
    </div>
</template>
