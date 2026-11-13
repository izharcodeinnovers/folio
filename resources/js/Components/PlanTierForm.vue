<script setup>
import { useForm } from "@inertiajs/vue3";
import { t } from "@/Composables/useDisplayPreferences";
import InputError from "@/Components/InputError.vue";

const props = defineProps({ tier: String, plans: Array, modules: Array });
const monthly = props.plans.find(plan => plan.interval === "month");
const yearly = props.plans.find(plan => plan.interval === "year");
const form = useForm({
    monthly_price: (monthly.amount_minor / 100).toFixed(2),
    yearly_price: (yearly.amount_minor / 100).toFixed(2),
    trial_days: monthly.trial_days,
    product_limit: monthly.entitlements.products,
    order_limit: monthly.entitlements.orders,
    staff_limit: monthly.entitlements.staff,
    active: monthly.active,
    features: { ...monthly.features },
});
const limits = [
    ["product_limit", "Products", 0, 1000000],
    ["order_limit", "Orders per month", 0, 10000000],
    ["staff_limit", "Team seats (including owner)", 1, 1000],
    ["trial_days", "Trial days", 0, 90],
];
function save() {
    form.transform(({ monthly_price, yearly_price, ...data }) => ({
        ...data,
        monthly_amount_minor: Math.round(Number(monthly_price) * 100),
        yearly_amount_minor: Math.round(Number(yearly_price) * 100),
    })).patch(route("admin.plans.update", props.tier), { preserveScroll: true });
}
</script>
<template>
    <form class="panel space-y-6 p-6" @submit.prevent="save">
        <h2 class="text-xl font-semibold">{{ monthly.name }}</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="field">{{ t('Monthly price (USD)') }}
                <input v-model="form.monthly_price" type="number" min="0" max="1000000" step="0.01" required dir="ltr" />
                <InputError :message="form.errors.monthly_amount_minor" />
            </label>
            <label class="field">{{ t('Yearly price (USD)') }}
                <input v-model="form.yearly_price" type="number" min="0" max="1000000" step="0.01" required dir="ltr" />
                <InputError :message="form.errors.yearly_amount_minor" />
            </label>
            <label v-for="[key, label, min, max] in limits" :key="key" class="field">{{ t(label) }}
                <input v-model.number="form[key]" type="number" :min="min" :max="max" step="1" required />
                <InputError :message="form.errors[key]" />
            </label>
        </div>
        <p class="text-xs text-slate-500">{{ t('One store per subscription. Monthly and yearly billing share these features and limits.') }}</p>
        <fieldset class="grid gap-3 sm:grid-cols-2">
            <legend class="mb-3 font-semibold">{{ t('Included features') }}</legend>
            <label v-for="module in modules" :key="module" class="flex items-center gap-2 text-sm capitalize">
                <input v-model="form.features[module]" type="checkbox" />{{ t(module) }}
                <InputError :message="form.errors[`features.${module}`]" />
            </label>
        </fieldset>
        <InputError :message="form.errors.features" />
        <label class="flex items-center gap-2 text-sm"><input v-model="form.active" type="checkbox" />{{ t('Available for new purchases') }}</label>
        <InputError :message="form.errors.active" />
        <p class="text-xs text-slate-500">{{ t('Existing subscriptions keep their purchased terms. Changes apply to new purchases and plan changes.') }}</p>
        <button class="btn-primary" :disabled="form.processing">{{ form.processing ? t('Saving…') : t('Save changes') }}</button>
        <p v-if="form.recentlySuccessful" role="status" class="text-sm text-emerald-700">{{ t('Subscription tier saved.') }}</p>
    </form>
</template>
