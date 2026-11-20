<script setup>
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import EmptyState from "@/Components/EmptyState.vue";
import Pagination from "@/Components/Pagination.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import { attributeTypes } from "@/Composables/useAttributeTypes";
import { t } from "@/Composables/useDisplayPreferences";
import { reactive } from "vue";

const props = defineProps({ store: Object, attributes: Object, filters: Object });
const page = usePage();
const filters = reactive({ ...props.filters });

function search() {
    router.get(route("vendor.attributes.index", props.store.slug), filters, {
        preserveState: true,
        replace: true,
    });
}
</script>

<template>
    <div>
        <Head :title="t('Attributes')" />
        <WorkspaceLayout :store="store" :title="t('Attributes')" :description="t('Manage custom fields for products in this store.')">
            <template #actions>
                <Link v-if="page.props.storeAccess?.role !== 'readonly'" :href="route('vendor.attributes.create', store.slug)" class="btn-primary">{{ t('Add attribute') }}</Link>
            </template>
            <div class="panel overflow-hidden">
                <form class="flex flex-wrap items-end gap-3 p-5" @submit.prevent="search">
                    <div class="field">
                        <label for="attribute-search">{{ t('Search') }}</label>
                        <input id="attribute-search" v-model="filters.search" maxlength="120" type="search" />
                    </div>
                    <div class="field">
                        <label for="attribute-status">{{ t('Status') }}</label>
                        <select id="attribute-status" v-model="filters.status">
                            <option value="">{{ t('All statuses') }}</option>
                            <option value="active">{{ t('Active') }}</option>
                            <option value="inactive">{{ t('Inactive') }}</option>
                        </select>
                    </div>
                    <button class="btn-secondary">{{ t('Apply filters') }}</button>
                </form>
                <div v-if="attributes.data.length" class="overflow-x-auto">
                    <table class="w-full text-start text-sm">
                        <thead class="border-y border-slate-100 bg-slate-50 text-slate-600">
                            <tr>
                                <th v-for="column in ['Name', 'Code', 'Field type', 'Status']" :key="column" scope="col" class="px-5 py-3 text-start font-medium">{{ t(column) }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="attribute in attributes.data" :key="attribute.id">
                                <td class="px-5 py-3"><Link :href="route('vendor.attributes.show', [store.slug, attribute.id])" class="font-semibold text-emerald-800 hover:underline">{{ attribute.name }}</Link></td>
                                <td class="px-5 py-3 font-mono">{{ attribute.code }}</td>
                                <td class="px-5 py-3">{{ t(attributeTypes[attribute.type]) }}</td>
                                <td class="px-5 py-3"><StatusBadge :value="attribute.active ? 'active' : 'inactive'" :label="t(attribute.active ? 'Active' : 'Inactive')" /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState v-else :title="t('No attributes found')" />
                <Pagination v-if="attributes.last_page > 1" :data="attributes" />
            </div>
        </WorkspaceLayout>
    </div>
</template>
