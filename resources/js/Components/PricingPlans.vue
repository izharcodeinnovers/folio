<script setup>
import { Link } from "@inertiajs/vue3";
import { t } from "@/Composables/useDisplayPreferences";
import { money } from "@/Composables/useMoney";
import { usePricingPlans } from "@/Composables/usePricingPlans";
import PlanBenefits from "@/Components/PlanBenefits.vue";
const props = defineProps({ plans: Array, standalone: Boolean });
const { interval, visiblePlans } = usePricingPlans(() => props.plans);
const billingPeriods = [
    { value: "month", label: "Monthly" },
    { value: "year", label: "Yearly" },
];

function navigateBillingTabs(event) {
    if (!["ArrowLeft", "ArrowRight", "Home", "End"].includes(event.key)) {
        return;
    }

    event.preventDefault();
    interval.value = event.key === "Home"
        ? "month"
        : event.key === "End"
          ? "year"
          : interval.value === "month" ? "year" : "month";
    event.currentTarget.querySelector(`#billing-${interval.value}`).focus();
}
</script>
<template>
            <section id="plans" class="mx-auto max-w-7xl px-6 py-16">
                <p
                    class="text-center text-xs font-semibold uppercase tracking-widest text-emerald-700"
                >{{ t('Your pace. Your plan.') }}</p>
                <component :is="standalone ? 'h1' : 'h2'"
                    class="mt-5 text-center text-4xl font-medium tracking-tight"
                >{{ standalone ? t('Plans & pricing') : t('A home for every stage of growth.') }}</component>
                <div class="mt-8 flex justify-center">
                    <div
                        role="tablist"
                        :aria-label="t(&quot;Billing period&quot;)"
                        class="inline-flex rounded-full border border-slate-200 bg-white p-1"
                        @keydown="navigateBillingTabs"
                    >
                        <button
                            v-for="period in billingPeriods"
                            :id="`billing-${period.value}`"
                            :key="period.value"
                            type="button"
                            role="tab"
                            :aria-selected="interval === period.value"
                            aria-controls="pricing-panel"
                            :tabindex="interval === period.value ? 0 : -1"
                            class="rounded-full px-6 py-2.5 text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700"
                            :class="interval === period.value ? 'bg-emerald-800 text-white' : 'text-slate-600 hover:bg-emerald-50'"
                            @click="interval = period.value"
                        >
                            {{ t(period.label) }}
                        </button>
                    </div>
                </div>
                <div
                    id="pricing-panel"
                    role="tabpanel"
                    :aria-labelledby="`billing-${interval}`"
                    tabindex="0"
                    class="mt-8 rounded-2xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-700"
                >
                    <div class="grid gap-6 md:grid-cols-3">
                        <article
                            v-for="plan in visiblePlans"
                            :key="plan.id"
                            class="rounded-2xl border border-slate-200 bg-white p-8"
                        >
                            <h3 class="text-lg font-semibold">{{ plan.name }}</h3>
                            <p class="mt-6 text-3xl font-medium">
                                {{ money(plan.amount_minor, plan.currency)
                                }}<span class="text-xs text-slate-500">
                                    / {{ plan.interval === "year" ? t("year") : t("month") }}</span
                                >
                            </p>
                            <PlanBenefits :plan="plan" />
                            <Link
                                :href="route('vendor.register')"
                                class="btn-primary w-full"
                                >{{ t('Get started') }}</Link
                            >
                            <p
                                v-if="plan.trial_days"
                                class="mt-4 text-center text-xs text-slate-500"
                            >
                                {{ plan.trial_days }}{{ t('day trial available') }}</p>
                        </article>
                    </div>
                    <p
                        v-if="!visiblePlans.length"
                        class="mt-10 text-center text-sm text-slate-500"
                    >{{ t('No') }}{{ interval === "month" ? t('monthly') : t('yearly') }}{{ t('plans are currently available.') }}</p>
                </div>
            </section>
</template>
