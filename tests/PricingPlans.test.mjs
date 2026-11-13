import { test } from "node:test";
import assert from "node:assert/strict";
import { ref } from "vue";
import { usePricingPlans } from "../resources/js/Composables/usePricingPlans.js";

test("pricing defaults to monthly and switches to configured yearly prices and back", () => {
    const monthly = { id: 1, interval: "month", amount_minor: 2900 };
    const yearly = { id: 2, interval: "year", amount_minor: 24900 };
    const { interval, visiblePlans } = usePricingPlans(() => [monthly, yearly]);

    assert.equal(interval.value, "month");
    assert.deepEqual(visiblePlans.value, [monthly]);
    interval.value = "year";
    assert.deepEqual(visiblePlans.value, [yearly]);
    interval.value = "month";
    assert.deepEqual(visiblePlans.value, [monthly]);
});

test("an unavailable period stays empty and refreshed plans update the selected period", () => {
    const plans = ref([{ id: 1, interval: "month", amount_minor: 2900 }]);
    const { interval, visiblePlans } = usePricingPlans(() => plans.value);
    interval.value = "year";
    assert.deepEqual(visiblePlans.value, []);
    plans.value = [{ id: 2, interval: "year", amount_minor: 24900 }];
    assert.deepEqual(visiblePlans.value.map((plan) => plan.id), [2]);
    plans.value = [];
    assert.deepEqual(visiblePlans.value, []);
    interval.value = "month";
    assert.deepEqual(visiblePlans.value, []);
});

test("tiers keep Basic Standard Premium order regardless of edited prices or incoming order", () => {
    const plans = [
        { id: 3, tier: "premium", interval: "month", amount_minor: 1000 },
        { id: 2, tier: "standard", interval: "month", amount_minor: 4900 },
        { id: 1, tier: "basic", interval: "month", amount_minor: 6000 },
        { id: 6, tier: "premium", interval: "year", amount_minor: 99000 },
        { id: 4, tier: "basic", interval: "year", amount_minor: 19000 },
        { id: 5, tier: "standard", interval: "year", amount_minor: 49000 },
    ];
    const { interval, visiblePlans } = usePricingPlans(() => plans);
    assert.deepEqual(visiblePlans.value.map(plan => plan.id), [1, 2, 3]);
    interval.value = "year";
    assert.deepEqual(visiblePlans.value.map(plan => plan.id), [4, 5, 6]);
    assert.deepEqual(plans.map(plan => plan.id), [3, 2, 1, 6, 4, 5]);
});
