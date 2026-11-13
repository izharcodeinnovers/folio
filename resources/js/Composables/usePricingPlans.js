import { computed, ref } from "vue";

export function usePricingPlans(plans) {
    const interval = ref("month");
    const visiblePlans = computed(() =>
        (plans() ?? []).filter((plan) => plan.interval === interval.value)
            .sort((a, b) => (['basic', 'standard', 'premium'].indexOf(a.tier) + 1 || 4) - (['basic', 'standard', 'premium'].indexOf(b.tier) + 1 || 4)),
    );

    return { interval, visiblePlans };
}
