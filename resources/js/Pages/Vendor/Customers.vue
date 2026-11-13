<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { ref } from "vue";
import { Head, router } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import EmptyState from "@/Components/EmptyState.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import { date } from "@/Composables/useMoney";
const props = defineProps({
    store: Object,
    customers: Object,
    filters: Object,
});
const search = ref(props.filters.search || "");
</script>
<template>
    <div>
        <Head :title="t(&quot;Customers&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;Customers&quot;)"
            :description="t(&quot;Build relationships that bring people back.&quot;)"
            ><section class="panel">
                <form
                    class="flex gap-3 p-5"
                    @submit.prevent="
                        router.get(
                            route('vendor.customers', store.slug),
                            { search },
                            { preserveState: true },
                        )
                    "
                >
                    <input
                        v-model="search"
                        :placeholder="t(&quot;Search name or email…&quot;)"
                        :aria-label="t(&quot;Search customers&quot;)"
                        class="min-w-0 flex-1"
                    /><button class="btn-secondary">{{ t('Search') }}</button>
                </form>
                <div v-if="customers.data.length" class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Customer') }}</th>
                                <th>{{ t('Email') }}</th>
                                <th>{{ t('Status') }}</th>
                                <th>{{ t('Joined') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="c in customers.data" :key="c.id">
                                <td class="font-semibold">{{ c.name }}</td>
                                <td>{{ c.email }}</td>
                                <td><StatusBadge :value="c.status" /></td>
                                <td>{{ date(c.created_at) }}</td>
                                <td>
                                    <button
                                        class="text-xs text-emerald-700"
                                        @click="
                                            router.patch(
                                                route(
                                                    'vendor.customers.update',
                                                    [store.slug, c.id],
                                                ),
                                                {
                                                    status:
                                                        c.status === 'active'
                                                            ? 'blocked'
                                                            : 'active',
                                                },
                                            )
                                        "
                                    >
                                        {{
                                            c.status === "active"
                                                ? t('Block account')
                                                : t('Restore access')
                                        }}
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;Your community starts here&quot;)"
                    :description="t(&quot;Registered customers appear here when they create an account in your store.&quot;)"
                /><Pagination :data="customers" /></section
        ></WorkspaceLayout>
    </div>
</template>
