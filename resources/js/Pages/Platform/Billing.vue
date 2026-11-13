<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { Head, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import EmptyState from "@/Components/EmptyState.vue";
import Modal from "@/Components/Modal.vue";
import { money, date } from "@/Composables/useMoney";
defineProps({ invoices: Object });
const selected = ref(null);
const form = useForm({ reference: "" });
const rejected = ref(null);
const rejection = useForm({ reason: "" });
</script>
<template>
    <div>
        <Head :title="t(&quot;Subscription billing&quot;)" /><WorkspaceLayout
            platform
            :title="t(&quot;Subscription billing&quot;)"
            :description="t(&quot;Verify settlement before granting paid access.&quot;)"
            ><section class="panel">
                <div v-if="invoices.data.length" class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Invoice') }}</th>
                                <th>{{ t('Organization') }}</th>
                                <th>{{ t('Plan / effective date') }}</th>
                                <th>{{ t('Amount') }}</th>
                                <th>{{ t('Status') }}</th>
                                <th>{{ t('Evidence') }}</th>
                                <th>{{ t('Settlement reference') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="i in invoices.data" :key="i.id">
                                <td>
                                    {{ i.number }}
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ date(i.created_at) }}
                                    </p>
                                </td>
                                <td>{{ i.tenant.name }}</td>
                                <td>
                                    {{ i.snapshot.name || i.subscription.terms.name }}
                                    <p class="mt-1 text-xs capitalize text-slate-500">
                                        {{ (i.subscription.intent || t('purchase')).replace("_", " ") }}
                                        {{ i.subscription.period_start ? `· begins ${date(i.subscription.period_start)}` : t('· starts after approval') }}
                                    </p>
                                </td>
                                <td>{{ money(i.amount_minor, i.currency) }}</td>
                                <td><StatusBadge :value="i.status" /></td>
                                <td>
                                    <a
                                        v-if="i.receipt_path"
                                        :href="
                                            route('admin.billing.receipt', i.id)
                                        "
                                        target="_blank"
                                        rel="noopener"
                                        class="text-emerald-700"
                                        >{{ t('View private receipt ↗') }}</a
                                    ><span v-else class="text-slate-500"
                                        >{{ t('Not uploaded') }}</span
                                    >
                                </td>
                                <td>{{ i.settlement_reference || "—" }}</td>
                                <td>
                                    <button
                                        v-if="i.status === 'pending'"
                                        class="btn-secondary"
                                        @click="
                                            selected = i;
                                            form.reset();
                                        "
                                    >{{ t('Approve settlement') }}</button
                                    ><button
                                        v-if="i.status === 'pending'"
                                        class="ms-4 text-xs text-red-700"
                                        @click="
                                            rejected = i;
                                            rejection.reset();
                                        "
                                    >{{ t('Reject evidence') }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;No subscription invoices&quot;)"
                /><Pagination :data="invoices" />
            </section>
            <Modal :show="!!selected" @close="selected = null"
                ><form
                    class="p-7"
                    @submit.prevent="
                        form.post(route('admin.billing.approve', selected.id), {
                            onSuccess: () => (selected = null),
                        })
                    "
                >
                    <h2 class="text-xl font-semibold">{{ t('Approve') }}{{ selected?.number }}
                    </h2>
                    <p class="mt-3 text-sm leading-6 text-slate-500">{{ t('Verify the amount and currency against your bank statement. This activates the organization\'s purchased plan.') }}</p>
                    <div class="field mt-6">
                        <label for="reference">{{ t('Bank settlement reference') }}</label
                        ><input
                            id="reference"
                            v-model="form.reference"
                            required
                        />
                    </div>
                    <div
                        v-if="Object.keys(form.errors).length"
                        role="alert"
                        class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-800"
                    >
                        <p v-for="(error, key) in form.errors" :key="key">
                            {{ error }}
                        </p>
                    </div>
                    <button
                        class="btn-primary mt-6"
                        :disabled="form.processing"
                    >{{ t('Confirm received funds') }}</button>
                </form></Modal
            ><Modal :show="!!rejected" @close="rejected = null"
                ><form
                    class="p-7"
                    @submit.prevent="
                        rejection.post(
                            route('admin.billing.reject', rejected.id),
                            { onSuccess: () => (rejected = null) },
                        )
                    "
                >
                    <h2 class="text-xl font-semibold">{{ t('Reject') }}{{ rejected?.number }}
                    </h2>
                    <div class="field mt-6">
                        <label for="reject-reason">{{ t('Reason') }}</label
                        ><textarea
                            id="reject-reason"
                            v-model="rejection.reason"
                            rows="4"
                            required
                        ></textarea>
                    </div>
                    <p
                        v-if="rejection.errors.reason"
                        class="mt-3 text-xs text-red-700"
                    >
                        {{ rejection.errors.reason }}
                    </p>
                    <button
                        class="btn-danger mt-6"
                        :disabled="rejection.processing"
                    >{{ t('Reject evidence') }}</button>
                </form></Modal
            ></WorkspaceLayout
        >
    </div>
</template>
