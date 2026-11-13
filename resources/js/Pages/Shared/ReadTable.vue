<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { Head } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import EmptyState from "@/Components/EmptyState.vue";
defineProps({
    store: Object,
    platform: Boolean,
    title: String,
    columns: Array,
    records: Object,
});
</script>
<template>
    <div>
        <Head :title="title" /><WorkspaceLayout
            :store="store"
            :platform="platform"
            :title="title"
            :description="t(&quot;A traceable history of workspace activity.&quot;)"
            ><section class="panel">
                <div class="overflow-x-auto" v-if="records.data.length">
                    <DataTable>
                        <thead>
                            <tr>
                                <th v-for="column in columns" :key="column">
                                    {{ column.replaceAll("_", " ") }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in records.data" :key="row.id">
                                <td v-for="column in columns" :key="column">
                                    {{ row[column] }}
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState v-else :title="t(&quot;No activity yet&quot;)" /><Pagination
                    :data="records"
                /></section
        ></WorkspaceLayout>
    </div>
</template>
