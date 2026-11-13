<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { ref } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import ConfirmDialog from "@/Components/ConfirmDialog.vue";
import { money } from "@/Composables/useMoney";
const props = defineProps({ store: Object, types: Array, orders: Object });
const form = useForm({
    name: props.store.name,
    store_type_id: props.store.store_type_id,
    status: props.store.status,
    tenant_status:
        props.store.tenant.status === "active" ? "active" : "suspended",
    reason: "",
    settings: Object.fromEntries(
        ["support_email", "phone", "address", "about"].map((key) => [
            key,
            props.store.settings?.[key] || "",
        ]),
    ),
});
const recovery = useForm({}),
    confirming = ref(false),
    confirmRecovery = ref(false);
</script>
<template>
    <div>
        <Head :title="store.name" /><WorkspaceLayout
            platform
            :title="store.name"
            :description="t(&quot;Store configuration, vendor access, and preserved order history.&quot;)"
            ><template #actions
                ><Link :href="route('admin.stores.index')" class="btn-secondary"
                    >{{ t('← All stores') }}</Link
                ><a
                    :href="store.storefront_url"
                    target="_blank"
                    rel="noopener"
                    class="btn-primary"
                    >{{ t('Visit storefront ↗') }}</a
                ></template
            >
            <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                <form
                    class="panel p-6 md:p-8"
                    @submit.prevent="confirming = true"
                >
                    <h2 class="text-lg font-semibold">{{ t('Store details') }}</h2>
                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
                        <div class="field sm:col-span-2">
                            <label for="admin-store-name">{{ t('Name') }}</label
                            ><input
                                id="admin-store-name"
                                v-model="form.name"
                                required
                                maxlength="160"
                            />
                        </div>
                        <div class="field">
                            <label for="admin-store-type">{{ t('Store type') }}</label
                            ><select
                                id="admin-store-type"
                                v-model="form.store_type_id"
                                required
                            >
                                <option
                                    v-for="type in types"
                                    :key="type.id"
                                    :value="type.id"
                                >
                                    {{ type.name }}
                                </option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="admin-store-status">{{ t('Store status') }}</label
                            ><select
                                id="admin-store-status"
                                v-model="form.status"
                            >
                                <option
                                    v-for="status in [
                                        'draft',
                                        'published',
                                        'maintenance',
                                        'suspended',
                                        'archived',
                                    ]"
                                    :key="status"
                                >
                                    {{ status }}
                                </option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="vendor-status">{{ t('Vendor access') }}</label
                            ><select
                                id="vendor-status"
                                v-model="form.tenant_status"
                            >
                                <option value="active">{{ t('Approved / active') }}</option>
                                <option value="suspended">{{ t('Suspended') }}</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="support-email">{{ t('Support email') }}</label
                            ><input
                                id="support-email"
                                v-model="form.settings.support_email"
                                type="email"
                            />
                        </div>
                        <div class="field">
                            <label for="contact-phone">{{ t('Phone') }}</label
                            ><input
                                id="contact-phone"
                                v-model="form.settings.phone"
                                maxlength="40"
                            />
                        </div>
                        <div class="field">
                            <label for="contact-address">{{ t('Address') }}</label
                            ><input
                                id="contact-address"
                                v-model="form.settings.address"
                                maxlength="1000"
                            />
                        </div>
                        <div class="field sm:col-span-2">
                            <label for="store-about">{{ t('About') }}</label
                            ><textarea
                                id="store-about"
                                v-model="form.settings.about"
                                rows="4"
                            ></textarea>
                        </div>
                        <div class="field sm:col-span-2">
                            <label for="change-reason"
                                >{{ t('Reason for this change') }}</label
                            ><textarea
                                id="change-reason"
                                v-model="form.reason"
                                required
                                minlength="3"
                                rows="2"
                                maxlength="2000"
                                :placeholder="t(&quot;Recorded in the audit trail&quot;)"
                            ></textarea>
                        </div>
                    </div>
                    <button
                        class="btn-primary mt-7"
                        :disabled="form.processing"
                    >{{ t('Review changes →') }}</button>
                </form>
                <aside class="space-y-6">
                    <section class="panel p-6">
                        <p
                            class="text-xs uppercase tracking-widest text-slate-500"
                        >{{ t('Store owner') }}</p>
                        <p class="mt-4 text-xl font-semibold">
                            {{ store.owner.name }}
                        </p>
                        <p class="mt-2 break-all text-sm text-slate-500">
                            {{ store.owner.email }}
                        </p>
                        <p class="mt-6 text-xs leading-6 text-slate-500">{{ t('The store address and owner are permanent. Account recovery sends a private link directly to the vendor.') }}</p>
                        <button
                            class="btn-secondary mt-5 w-full justify-center"
                            :disabled="recovery.processing"
                            @click="confirmRecovery = true"
                        >{{ t('Send password recovery') }}</button>
                    </section>
                    <section class="panel p-6">
                        <p
                            class="text-xs uppercase tracking-widest text-slate-500"
                        >{{ t('Business at a glance') }}</p>
                        <div class="mt-5 grid grid-cols-3 gap-3">
                            <div
                                v-for="key in [
                                    'products',
                                    'orders',
                                    'customers',
                                ]"
                                :key="key"
                            >
                                <p class="text-2xl font-semibold">
                                    {{ store[`${key}_count`] }}
                                </p>
                                <p
                                    class="mt-1 text-xs capitalize text-slate-500"
                                >
                                    {{ key }}
                                </p>
                            </div>
                        </div>
                    </section>
                </aside>
            </div>
            <section class="panel mt-6">
                <div class="panel-heading">
                    <h2 class="font-semibold">{{ t('Order history') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Order') }}</th>
                                <th>{{ t('Customer') }}</th>
                                <th>{{ t('Total') }}</th>
                                <th>{{ t('Payment') }}</th>
                                <th>{{ t('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="order in orders.data" :key="order.id">
                                <td>
                                    <Link
                                        :href="
                                            route('admin.orders.show', order.id)
                                        "
                                        class="font-semibold text-emerald-700"
                                        >{{ order.number }}</Link
                                    >
                                </td>
                                <td>{{ order.customer_name }}</td>
                                <td>
                                    {{
                                        money(order.total_minor, order.currency)
                                    }}
                                </td>
                                <td>
                                    <StatusBadge
                                        :value="order.payment_status"
                                    />
                                </td>
                                <td><StatusBadge :value="order.status" /></td>
                            </tr>
                        </tbody>
                    </DataTable>
                    <p
                        v-if="!orders.data.length"
                        class="p-6 text-sm text-slate-500"
                    >{{ t('No orders yet.') }}</p>
                </div>
                <Pagination :data="orders" /></section></WorkspaceLayout
        ><ConfirmDialog
            :show="confirming"
            :title="t(&quot;Apply store changes?&quot;)"
            message="Changes to access and store type take effect immediately. Your reason will be saved in the activity log."
            :busy="form.processing"
            @close="confirming = false"
            @confirm="
                form.patch(route('admin.stores.update', store.id), {
                    onSuccess: () => {
                        confirming = false;
                        form.reset('reason');
                    },
                    onError: () => (confirming = false),
                })
            "
        /><ConfirmDialog
            :show="confirmRecovery"
            :title="t(&quot;Send account recovery?&quot;)"
            :message="`A private password reset link will be sent to ${store.owner.email}.`"
            :busy="recovery.processing"
            @close="confirmRecovery = false"
            @confirm="
                recovery.post(route('admin.vendors.recovery', store.owner.id), {
                    onFinish: () => (confirmRecovery = false),
                })
            "
        />
    </div>
</template>
