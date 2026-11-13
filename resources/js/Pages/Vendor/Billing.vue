<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import PlanBenefits from "@/Components/PlanBenefits.vue";
import { usePricingPlans } from "@/Composables/usePricingPlans";
import DataTable from "@/Components/DataTable.vue";
import EmptyState from "@/Components/EmptyState.vue";
import Modal from "@/Components/Modal.vue";
import Pagination from "@/Components/Pagination.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import { money, date } from "@/Composables/useMoney";
import { Head, router, useForm } from "@inertiajs/vue3";
import { ref } from "vue";

const props = defineProps({
    store: Object,
    plans: Array,
    subscriptions: Array,
    currentSubscription: Object,
    pendingChange: Object,
    trialEligible: Boolean,
    usage: Object,
    invoices: Object,
});

const { interval, visiblePlans } = usePricingPlans(() => props.plans);
const purchase = useForm({ plan_id: null, trial: false });
const change = useForm({ intent: "plan_change", plan_id: null, plan_version: null });
const receipt = useForm({ receipt: null });
const selectedPlan = ref(null);

function choose(plan) {
    if (props.currentSubscription) {
        selectedPlan.value = plan;
        change.plan_id = plan.id;
        change.plan_version = plan.version;
        change.clearErrors();

        return;
    }

    purchase.plan_id = plan.id;
    purchase.trial = false;
    purchase.post(route("vendor.billing.subscribe", props.store.slug));
}

function startTrial(plan) {
    purchase.plan_id = plan.id;
    purchase.trial = true;
    purchase.post(route("vendor.billing.subscribe", props.store.slug));
}

function requestChange() {
    change.intent = "plan_change";
    change.post(
        route("vendor.billing.change", [props.store.slug, props.currentSubscription.id]),
        { preserveScroll: true, onSuccess: () => (selectedPlan.value = null) },
    );
}

function renew() {
    change.intent = "renewal";
    change.plan_id = null;
    change.plan_version = null;
    change.clearErrors();
    change.post(
        route("vendor.billing.change", [props.store.slug, props.currentSubscription.id]),
        { preserveScroll: true },
    );
}

function cancel(subscription) {
    router.post(
        route("vendor.billing.cancel", [props.store.slug, subscription.id]),
        { preserveScroll: true },
    );
}
</script>

<template>
    <div>
        <Head :title="t(&quot;Billing&quot;)" />
        <WorkspaceLayout
            :store="store"
            :title="t(&quot;Subscription &amp; billing&quot;)"
            :description="t(&quot;Review your current plan, usage, and upcoming charges.&quot;)"
        >
            <section v-if="currentSubscription" class="panel mb-6 space-y-5 p-6">
                <div>
                    <p class="text-sm font-semibold">{{ t('Current plan:') }}{{ currentSubscription.terms.name }}
                        <StatusBadge :value="currentSubscription.status" />
                    </p>
                    <p class="mt-3 text-xs text-slate-500">
                        <template v-if="currentSubscription.status === 'trialing'">{{ t('Trial access runs through') }}{{ date(currentSubscription.period_end) }}{{ t('. A plan change begins after settlement approval.') }}</template>
                        <template v-else>{{ t('Access through') }}{{ date(currentSubscription.period_end) }}{{ t('. Changes begin after this paid period.') }}</template>
                    </p>
                </div>
                <p v-if="currentSubscription.status === 'trialing' && currentSubscription.terms.onboarding_trial" class="text-sm text-emerald-800">{{ t('Your first month of Basic is free') }}. {{ t('Free access ends :date. Then :price per month; renew manually.', { date: date(currentSubscription.period_end), price: money(currentSubscription.terms.amount_minor, currentSubscription.terms.currency) }) }}</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div
                        v-for="(limit, key) in currentSubscription.terms.entitlements"
                        :key="key"
                        class="rounded-xl bg-slate-50 p-4"
                    >
                        <p class="text-xs capitalize text-slate-500">{{ key }}</p>
                        <p class="mt-2 text-sm font-semibold">
                            {{ usage[key] ?? 0 }}{{ t('used ·') }}{{ key === "stores" ? 1 : (limit === null ? t('Unlimited') : limit) }}
                        </p>
                    </div>
                </div>
                <p class="text-xs text-slate-500">{{ t('Billing uses manual settlement. Renewing or changing a plan creates an invoice; no automatic charge is made.') }}</p>
                <div v-if="!pendingChange" class="flex flex-wrap gap-3">
                    <button class="btn-primary" :disabled="change.processing" @click="renew">{{ t('Renew current plan ·') }}{{ money(currentSubscription.terms.amount_minor, currentSubscription.terms.currency) }}
                    </button>
                    <button
                        v-if="!currentSubscription.cancel_at_period_end"
                        class="btn-secondary"
                        @click="cancel(currentSubscription)"
                    >{{ t('End after this period') }}</button>
                </div>
            </section>

            <section v-if="pendingChange" class="panel mb-6 p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold">
                            {{ pendingChange.status === "scheduled" ? t('Upcoming plan') : t('Plan request awaiting settlement') }}
                        </p>
                        <p class="mt-2 text-sm">
                            {{ pendingChange.terms.name }} · {{ money(pendingChange.terms.amount_minor, pendingChange.terms.currency) }} / {{ pendingChange.terms.interval }}
                        </p>
                        <p class="mt-2 text-xs text-slate-500">
                            {{ pendingChange.status === "scheduled" ? `Begins ${date(pendingChange.period_start)} after the current paid period.` : t('Upload payment evidence on its invoice below. Your current plan stays active until approval.') }}
                        </p>
                    </div>
                    <StatusBadge :value="pendingChange.status" />
                    <button
                        v-if="pendingChange.status === 'incomplete'"
                        class="btn-secondary"
                        @click="cancel(pendingChange)"
                    >{{ t('Cancel unpaid request') }}</button>
                </div>
            </section>

            <div class="mb-5 flex gap-2" role="group" :aria-label="t('Billing period')">
                <button v-for="period in ['month', 'year']" :key="period" type="button" :aria-pressed="interval === period" :class="interval === period ? 'btn-primary' : 'btn-secondary'" @click="interval = period">{{ period === 'month' ? t('Monthly') : t('Yearly') }}</button>
            </div>
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                <section v-for="plan in visiblePlans" :key="plan.id" class="panel flex flex-col p-7">
                    <h2 class="text-lg font-semibold">{{ plan.name }}</h2>
                    <p class="mt-4 text-3xl font-semibold">
                        {{ money(plan.amount_minor, plan.currency) }}
                        <span class="text-xs font-normal text-slate-500">/ {{ plan.interval === "year" ? t("year") : t("month") }}</span>
                    </p>
                    <PlanBenefits :plan="plan" />
                    <button
                        class="btn-primary"
                        :disabled="purchase.processing || change.processing || !!pendingChange || (currentSubscription && currentSubscription.plan_id === plan.id && currentSubscription.terms.version === plan.version)"
                        @click="choose(plan)"
                    >
                        {{ currentSubscription && currentSubscription.status !== 'trialing' ? t('Change at renewal') : t('Select plan') }}
                    </button>
                    <button
                        v-if="!currentSubscription && trialEligible && plan.trial_days"
                        class="mt-4 text-xs text-emerald-700"
                        :disabled="purchase.processing"
                        @click="startTrial(plan)"
                    >{{ t('Start') }}{{ plan.trial_days }}{{ t('day trial') }}</button>
                </section>
            </div>

            <EmptyState
                v-if="!visiblePlans.length"
                :title="t(&quot;Plans are being prepared&quot;)"
                :description="t(&quot;Your platform administrator can configure pricing and limits in Plans &amp; pricing.&quot;)"
            />

            <section class="panel mt-7">
                <div class="panel-heading">
                    <h2 class="text-sm font-semibold">{{ t('Subscription invoices') }}</h2>
                </div>
                <div v-if="invoices.data.length" class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Invoice') }}</th>
                                <th>{{ t('Date') }}</th>
                                <th>{{ t('Amount') }}</th>
                                <th>{{ t('Status') }}</th>
                                <th>{{ t('Payment evidence') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="invoice in invoices.data" :key="invoice.id">
                                <td>{{ invoice.number }}</td>
                                <td>{{ date(invoice.created_at) }}</td>
                                <td>{{ money(invoice.amount_minor, invoice.currency) }}</td>
                                <td>
                                    <StatusBadge :value="invoice.status" />
                                    <p v-if="invoice.settlement_reference" class="mt-2 text-xs text-slate-500">{{ t('Settlement') }}{{ invoice.settlement_reference }}
                                    </p>
                                    <p v-if="invoice.rejection_reason" class="mt-2 max-w-xs text-xs text-red-700">
                                        {{ invoice.rejection_reason }}
                                    </p>
                                </td>
                                <td>
                                    <form
                                        v-if="invoice.status === 'pending'"
                                        class="flex flex-wrap gap-2"
                                        @submit.prevent="receipt.post(route('vendor.billing.receipt', [store.slug, invoice.id]), { forceFormData: true })"
                                    >
                                        <input
                                            type="file"
                                            required
                                            accept="image/png,image/jpeg,application/pdf"
                                            :aria-label="t(&quot;Payment receipt&quot;)"
                                            class="max-w-[180px] text-xs"
                                            @change="receipt.receipt = $event.target.files[0]"
                                        />
                                        <button class="text-emerald-700" :disabled="receipt.processing">
                                            {{ invoice.receipt_path ? t('Replace receipt') : t('Upload receipt') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;All clear&quot;)"
                    :description="t(&quot;Your subscription invoices will appear here.&quot;)"
                />
                <Pagination :data="invoices" />
            </section>

            <Modal :show="!!selectedPlan" @close="selectedPlan = null">
                <form class="space-y-5 p-7" @submit.prevent="requestChange">
                    <h2 class="text-xl font-semibold">{{ t('Change to') }}{{ selectedPlan?.name }}?</h2>
                    <p class="text-sm leading-6 text-slate-600">{{ t('This creates a full') }}{{ selectedPlan?.interval }}{{ t('invoice for') }}{{ selectedPlan ? money(selectedPlan.amount_minor, selectedPlan.currency) : "" }}{{ t('. No proration applies. After settlement approval, the plan begins') }}{{ currentSubscription?.status === "trialing" ? t('immediately') : `on ${date(currentSubscription?.period_end)}` }}{{ t('. Existing products and orders remain available; lower limits may block additions until usage falls below the new limits.') }}</p>
                    <div
                        v-if="Object.keys(change.errors).length"
                        role="alert"
                        class="rounded-xl bg-red-50 p-4 text-sm text-red-800"
                    >
                        <p v-for="(error, key) in change.errors" :key="key">{{ error }}</p>
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="button" class="btn-secondary" @click="selectedPlan = null">{{ t('Keep current plan') }}</button>
                        <button class="btn-primary" :disabled="change.processing">{{ t('Create invoice') }}</button>
                    </div>
                </form>
            </Modal>
        </WorkspaceLayout>
    </div>
</template>
