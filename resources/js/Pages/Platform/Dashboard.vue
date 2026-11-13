<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import StatCard from "@/Components/StatCard.vue";
import DataTable from "@/Components/DataTable.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import EmptyState from "@/Components/EmptyState.vue";
import { money } from "@/Composables/useMoney";
const props = defineProps({
    metrics: Object,
    receipts: Array,
    tenants: Array,
    sales: Array,
    filters: Object,
});
const dates = useForm({ from: props.filters.from, to: props.filters.to });
</script>
<template>
    <div>
        <Head :title="t(&quot;Admin overview&quot;)" /><WorkspaceLayout
            platform
            :title="t(&quot;Platform overview&quot;)"
            :description="t(&quot;Your organizations, subscriptions, and platform at a glance.&quot;)"
            ><form
                class="filter-bar mb-6"
                @submit.prevent="
                    dates.get(route('admin.dashboard'), { preserveState: true })
                "
            >
                <div class="field">
                    <label for="dashboard-from">{{ t('From') }}</label
                    ><input
                        id="dashboard-from"
                        v-model="dates.from"
                        type="date"
                        required
                    />
                </div>
                <div class="field">
                    <label for="dashboard-to">{{ t('Through') }}</label
                    ><input
                        id="dashboard-to"
                        v-model="dates.to"
                        type="date"
                        required
                    />
                </div>
                <button class="btn-primary" :disabled="dates.processing">{{ t('Update') }}</button
                ><Link
                    :href="route('admin.reports', dates.data())"
                    class="btn-secondary"
                    >{{ t('Explore sales & export →') }}</Link
                >
            </form>
            <div class="mb-7 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    v-for="(value, key) in metrics"
                    :key="key"
                    :label="
                        key === 'active'
                            ? t('Effective subscriptions')
                            : key.replaceAll('_', ' ')
                    "
                    :value="value"
                    :icon="
                        key.includes('store')
                            ? 'bag'
                            : key.includes('customer') ||
                                key.includes('vendor') ||
                                key.includes('tenant')
                              ? 'people'
                              : 'chart'
                    "
                />
            </div>
            <section
                v-if="sales.length"
                class="panel mb-7 flex flex-wrap gap-10 p-6"
            >
                <div v-for="sale in sales" :key="sale.currency">
                    <p class="text-xs text-slate-500">{{ t('Store sales ·') }}{{ sale.currency }} ·
                        {{ sale.orders }}{{ t('paid orders') }}</p>
                    <p class="mt-3 text-2xl font-semibold">
                        {{ money(sale.total, sale.currency) }}
                    </p>
                </div>
            </section>
            <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_300px]">
                <section class="panel">
                    <div class="panel-heading">
                        <h2 class="text-sm font-semibold">{{ t('Recently joined organizations') }}</h2>
                        <Link
                            href="/admin/manage/tenants"
                            class="text-xs text-emerald-700"
                            >{{ t('View all →') }}</Link
                        >
                    </div>
                    <div v-if="tenants.length" class="overflow-x-auto">
                        <DataTable>
                            <thead>
                                <tr>
                                    <th>{{ t('Organization') }}</th>
                                    <th>{{ t('Owner') }}</th>
                                    <th>{{ t('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="tenant in tenants" :key="tenant.id">
                                    <td class="font-semibold">
                                        {{ tenant.name }}
                                    </td>
                                    <td>{{ tenant.owner?.email }}</td>
                                    <td>
                                        <StatusBadge :value="tenant.status" />
                                    </td>
                                </tr>
                            </tbody>
                        </DataTable>
                    </div>
                    <EmptyState
                        v-else
                        :title="t(&quot;A platform full of possibility&quot;)"
                        :description="t(&quot;Vendor organizations appear here after registration.&quot;)"
                    />
                </section>
                <section class="panel p-6">
                    <h2 class="text-sm font-semibold">{{ t('Subscription receipts') }}</h2>
                    <p class="mt-2 text-xs leading-5 text-slate-500">{{ t('Verified subscription payments, separated by settlement currency. Store sales are excluded.') }}</p>
                    <div
                        v-for="receipt in receipts"
                        :key="receipt.currency"
                        class="mt-6 border-t border-slate-100 pt-5"
                    >
                        <p class="text-xs text-slate-500">
                            {{ receipt.currency }}
                        </p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ money(receipt.total, receipt.currency) }}
                        </p>
                    </div>
                    <p
                        v-if="!receipts.length"
                        class="mt-8 text-sm text-slate-500"
                    >{{ t('No settled payments yet.') }}</p>
                </section>
            </div></WorkspaceLayout
        >
    </div>
</template>
