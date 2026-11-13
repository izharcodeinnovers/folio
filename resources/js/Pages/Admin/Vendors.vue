<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import EmptyState from "@/Components/EmptyState.vue";
const props = defineProps({ vendors: Object, filters: Object });
const form = useForm({
    search: props.filters.search || "",
    status: props.filters.status || "",
});
</script>
<template>
    <div>
        <Head :title="t(&quot;Vendors&quot;)" /><WorkspaceLayout
            platform
            :title="t(&quot;Vendors&quot;)"
            :description="t(&quot;Review vendor accounts, store classifications, and business access.&quot;)"
            ><form
                class="mb-6 flex flex-wrap gap-3"
                @submit.prevent="
                    form.get(route('admin.vendors.index'), {
                        preserveState: true,
                        replace: true,
                    })
                "
            >
                <input
                    v-model="form.search"
                    :aria-label="t(&quot;Search vendors&quot;)"
                    :placeholder="t(&quot;Name or email…&quot;)"
                    class="rounded-xl border-slate-200 text-sm"
                /><select
                    v-model="form.status"
                    :aria-label="t(&quot;Vendor status&quot;)"
                    class="rounded-xl border-slate-200 text-sm"
                >
                    <option value="">{{ t('All vendors') }}</option>
                    <option value="active">{{ t('Active') }}</option>
                    <option value="suspended">{{ t('Suspended') }}</option></select
                ><button class="btn-primary" :disabled="form.processing">{{ t('Search') }}</button>
            </form>
            <section class="panel">
                <div class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Vendor') }}</th>
                                <th>{{ t('Store') }}</th>
                                <th>{{ t('Type') }}</th>
                                <th>{{ t('Access') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="vendor in vendors.data" :key="vendor.id">
                                <td>
                                    <p class="font-semibold">
                                        {{ vendor.name }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ vendor.email }}
                                    </p>
                                </td>
                                <td>{{ vendor.store?.name }}</td>
                                <td>{{ vendor.store?.store_type?.name }}</td>
                                <td>
                                    <StatusBadge
                                        :value="vendor.store?.tenant?.status"
                                    />
                                </td>
                                <td>
                                    <Link
                                        :href="
                                            route(
                                                'admin.vendors.show',
                                                vendor.id,
                                            )
                                        "
                                        class="text-xs font-semibold text-emerald-700"
                                        >{{ t('Review vendor →') }}</Link
                                    >
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-if="!vendors.data.length"
                    :title="t(&quot;No vendors found&quot;)"
                    :description="t(&quot;New vendor registrations appear here.&quot;)"
                /><Pagination :data="vendors" /></section
        ></WorkspaceLayout>
    </div>
</template>
