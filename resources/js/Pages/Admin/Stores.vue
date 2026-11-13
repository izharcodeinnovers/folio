<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import EmptyState from "@/Components/EmptyState.vue";
const props = defineProps({ stores: Object, types: Array, filters: Object });
const filters = useForm({
    search: props.filters.search || "",
    status: props.filters.status || "",
    store_type_id: props.filters.store_type_id || "",
    vendor: props.filters.vendor || "",
    from: props.filters.from || "",
    to: props.filters.to || "",
});
const search = () =>
    filters.get(route("admin.stores.index"), {
        preserveState: true,
        replace: true,
    });
</script>
<template>
    <div>
        <Head :title="t(&quot;Stores&quot;)" /><WorkspaceLayout
            platform
            :title="t(&quot;Stores&quot;)"
            :description="t(&quot;Review your businesses, manage access, and keep commerce moving.&quot;)"
            ><form
                class="panel mb-6 grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-6"
                @submit.prevent="search"
            >
                <input
                    v-model="filters.search"
                    :placeholder="t(&quot;Name or subdomain…&quot;)"
                    :aria-label="t(&quot;Search stores&quot;)"
                    class="rounded-lg border-slate-200 text-sm xl:col-span-2"
                /><select
                    v-model="filters.status"
                    :aria-label="t(&quot;Store status&quot;)"
                    class="rounded-lg border-slate-200 text-sm"
                >
                    <option value="">{{ t('All statuses') }}</option>
                    <option
                        v-for="status in [
                            'draft',
                            'published',
                            'maintenance',
                            'suspended',
                            'archived',
                        ]"
                        :key="status"
                    >
                        {{ status }}
                    </option></select
                ><select
                    v-model="filters.store_type_id"
                    :aria-label="t(&quot;Store type&quot;)"
                    class="rounded-lg border-slate-200 text-sm"
                >
                    <option value="">{{ t('All store types') }}</option>
                    <option
                        v-for="type in types"
                        :key="type.id"
                        :value="type.id"
                    >
                        {{ type.name }}
                    </option></select
                ><label class="field"
                    ><span class="sr-only">{{ t('Registration from') }}</span
                    ><input
                        v-model="filters.from"
                        type="date"
                        :aria-label="t(&quot;Registration from&quot;)" /></label
                ><label class="field"
                    ><span class="sr-only">{{ t('Registration until') }}</span
                    ><input
                        v-model="filters.to"
                        type="date"
                        :aria-label="t(&quot;Registration until&quot;)" /></label
                ><button
                    class="btn-primary justify-center"
                    :disabled="filters.processing"
                >{{ t('Apply filters') }}</button
                ><button
                    type="button"
                    class="btn-secondary justify-center"
                    @click="
                        filters.reset();
                        Object.keys(filters.data()).forEach(
                            (key) => (filters[key] = ''),
                        );
                        search();
                    "
                >{{ t('Reset') }}</button>
            </form>
            <section class="panel">
                <div class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Store') }}</th>
                                <th>{{ t('Vendor') }}</th>
                                <th>{{ t('Type') }}</th>
                                <th>{{ t('Status') }}</th>
                                <th>{{ t('Orders') }}</th>
                                <th>{{ t('Customers') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="store in stores.data" :key="store.id">
                                <td>
                                    <Link
                                        :href="
                                            route('admin.stores.show', store.id)
                                        "
                                        class="font-semibold text-slate-800"
                                        >{{ store.name }}</Link
                                    ><a
                                        :href="store.storefront_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="mt-1 block text-xs text-emerald-700"
                                        >{{ store.storefront_url }} ↗</a
                                    >
                                </td>
                                <td>
                                    <p>{{ store.owner?.name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ store.owner?.email }}
                                    </p>
                                </td>
                                <td>{{ store.store_type?.name }}</td>
                                <td>
                                    <StatusBadge :value="store.status" />
                                    <p
                                        v-if="store.tenant?.status !== 'active'"
                                        class="mt-2 text-xs text-red-700"
                                    >{{ t('Vendor') }}{{ store.tenant?.status }}
                                    </p>
                                </td>
                                <td>{{ store.orders_count }}</td>
                                <td>{{ store.customers_count }}</td>
                                <td>
                                    <Link
                                        :href="
                                            route('admin.stores.show', store.id)
                                        "
                                        class="text-xs font-semibold text-emerald-700"
                                        >{{ t('Manage →') }}</Link
                                    >
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-if="!stores.data.length"
                    :title="t(&quot;No stores match&quot;)"
                    :description="t(&quot;Try another search or adjust the filters.&quot;)"
                /><Pagination :data="stores" />
            </section>
        </WorkspaceLayout>
    </div>
</template>
