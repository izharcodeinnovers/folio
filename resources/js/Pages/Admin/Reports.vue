<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import StatCard from "@/Components/StatCard.vue";
import DashboardChart from "@/Components/DashboardChart.vue";
import { computed } from "vue";
import { Head, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import { money } from "@/Composables/useMoney";
const props = defineProps({
    filters: Object,
    totals: Array,
    series: Array,
    metrics: Object,
});
const form = useForm({ from: props.filters.from, to: props.filters.to });
const groups = computed(() =>
    props.totals.map((total) => {
        const rows = props.series.filter(
            (row) => row.currency === total.currency,
        );
        return {
            ...total,
            rows,
            max: Math.max(1, ...rows.map((row) => Number(row.total_minor))),
        };
    }),
);
</script>
<template>
    <div>
        <Head :title="t(&quot;Commerce reports&quot;)" /><WorkspaceLayout
            platform
            :title="t(&quot;Commerce analytics&quot;)"
            :description="t(&quot;Live store sales and business growth, with currencies kept separate.&quot;)"
            ><form
                class="filter-bar mb-7"
                @submit.prevent="
                    form.get(route('admin.reports'), { preserveState: true })
                "
            >
                <div class="field">
                    <label for="report-from">{{ t('From') }}</label
                    ><input
                        id="report-from"
                        v-model="form.from"
                        type="date"
                        required
                    />
                </div>
                <div class="field">
                    <label for="report-to">{{ t('Through') }}</label
                    ><input
                        id="report-to"
                        v-model="form.to"
                        type="date"
                        required
                    />
                </div>
                <button class="btn-primary" :disabled="form.processing">{{ t('Update report') }}</button
                ><a
                    :href="
                        route('admin.reports', {
                            from: filters.from,
                            to: filters.to,
                            export: 1,
                        })
                    "
                    class="btn-secondary"
                    >{{ t('Export CSV ↗') }}</a
                >
            </form>
            <div class="mb-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <StatCard
                    v-for="(value, key) in metrics"
                    :key="key"
                    :label="key.replaceAll('_', ' ')"
                    :value="value"
                />
            </div>
            <div class="grid gap-6 lg:grid-cols-2">
                <section
                    v-for="group in groups"
                    :key="group.currency"
                    class="panel p-6"
                >
                    <div class="flex justify-between">
                        <div>
                            <p class="text-xs text-slate-500">{{ t('Collected ·') }}{{ group.currency }}
                            </p>
                            <p class="mt-2 text-3xl font-semibold">
                                {{ money(group.total_minor, group.currency) }}
                            </p>
                        </div>
                        <p class="text-xs text-slate-500">
                            {{ group.orders }}{{ t('paid orders') }}</p>
                    </div>
                    <DashboardChart
                        class="mt-8"
                        :series="
                            group.rows.map((row) => ({
                                label: row.date,
                                value: Number(row.total_minor),
                            }))
                        "
                        :currency="group.currency"
                        :label="`Daily collected sales in ${group.currency}`"
                    />
                </section>
                <section
                    v-if="!groups.length"
                    class="panel p-10 text-center lg:col-span-2"
                >
                    <p class="font-semibold">{{ t('Your next chapter is still unfolding.') }}</p>
                    <p class="mt-3 text-sm text-slate-500">{{ t('Paid sales will appear here for the selected period.') }}</p>
                </section>
            </div></WorkspaceLayout
        >
    </div>
</template>
