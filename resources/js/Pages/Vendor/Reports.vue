<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import StatCard from "@/Components/StatCard.vue";
import { Head, router } from "@inertiajs/vue3";
import { reactive } from "vue";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import { money } from "@/Composables/useMoney";
const props = defineProps({ store: Object, totals: Object, filters: Object });
const dates = reactive({ ...props.filters });
</script>
<template>
    <div>
        <Head :title="t(&quot;Reports&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;Sales reports&quot;)"
            :description="t(&quot;Confirmed commerce payments by payment date, in your store's settlement currency.&quot;)"
            ><template #actions
                ><a
                    :href="route('vendor.reports.export', store.slug)"
                    class="btn-secondary"
                    >{{ t('Export all orders CSV') }}</a
                ></template
            >
            <form
                class="filter-bar mb-6"
                @submit.prevent="
                    router.get(route('vendor.reports', store.slug), dates)
                "
            >
                <div class="field">
                    <label for="from">{{ t('From') }}</label
                    ><input id="from" type="date" v-model="dates.from" />
                </div>
                <div class="field">
                    <label for="to">{{ t('Through') }}</label
                    ><input id="to" type="date" v-model="dates.to" />
                </div>
                <button class="btn-primary">{{ t('Apply dates') }}</button>
            </form>
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    v-for="(value, key) in totals"
                    :key="key"
                    :label="key.replaceAll('_', ' ')"
                    :value="
                        key === 'orders' ? value : money(value, store.currency)
                    "
                />
            </div>
            <p class="mt-6 text-xs leading-6 text-slate-500">{{ t('Tax shows tax added at checkout. Inclusive tax is retained in order snapshots. Refunds use their completion date. Subscription payments are excluded from this report.') }}</p></WorkspaceLayout
        >
    </div>
</template>
