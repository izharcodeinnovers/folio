<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { Head, Link } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
defineProps({ type: Object, stores: Object });
</script>
<template>
    <div>
        <Head :title="type.name" /><WorkspaceLayout
            platform
            :title="type.name"
            :description="type.description"
            ><template #actions
                ><Link
                    :href="route('admin.store-types.index')"
                    class="btn-secondary"
                    >{{ t('← Store types') }}</Link
                ></template
            >
            <section class="panel mb-6 p-6">
                <div class="flex flex-wrap items-center gap-3">
                    <StatusBadge
                        :value="type.is_active ? 'active' : 'archived'"
                    /><span class="text-sm text-slate-500"
                        >{{ type.stores_count }}{{ t('stores') }}</span
                    >
                </div>
                <div class="mt-5 flex flex-wrap gap-2">
                    <span
                        v-for="(enabled, key) in type.features"
                        :key="key"
                        class="rounded-lg px-3 py-2 text-xs capitalize"
                        :class="
                            enabled
                                ? 'bg-emerald-50 text-emerald-700'
                                : 'bg-slate-100 text-slate-500'
                        "
                        >{{ key }} ·
                        {{ enabled ? t('enabled') : t('disabled') }}</span
                    >
                </div>
            </section>
            <section class="panel">
                <div class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Store') }}</th>
                                <th>{{ t('Owner') }}</th>
                                <th>{{ t('Status') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="store in stores.data" :key="store.id">
                                <td>{{ store.name }}</td>
                                <td>{{ store.owner?.email }}</td>
                                <td><StatusBadge :value="store.status" /></td>
                                <td>
                                    <Link
                                        :href="
                                            route('admin.stores.show', store.id)
                                        "
                                        class="text-emerald-700"
                                        >{{ t('Manage →') }}</Link
                                    >
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                    <p
                        v-if="!stores.data.length"
                        class="p-6 text-sm text-slate-500"
                    >{{ t('No stores use this type yet.') }}</p>
                </div>
                <Pagination :data="stores" /></section
        ></WorkspaceLayout>
    </div>
</template>
