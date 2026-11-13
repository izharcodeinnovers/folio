<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { ref } from "vue";
import { Head, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import Modal from "@/Components/Modal.vue";
import ConfirmDialog from "@/Components/ConfirmDialog.vue";
import EmptyState from "@/Components/EmptyState.vue";
import InputError from "@/Components/InputError.vue";
const props = defineProps({ accounts: Object, filters: Object });
const search = useForm({ search: props.filters.search || "" });
const form = useForm({
    name: "",
    provider: "",
    environment: "sandbox",
    api_key: "",
    webhook_secret: "",
});
const opened = ref(false),
    editing = ref(null),
    deleting = ref(null),
    deletion = useForm({});
function edit(account = null) {
    editing.value = account;
    form.reset();
    form.clearErrors();
    if (account) {
        form.name = account.name;
        form.provider = account.provider;
        form.environment = account.environment;
    }
    opened.value = true;
}
function save() {
    const options = {
        onSuccess: () => {
            opened.value = false;
            form.reset("api_key", "webhook_secret");
        },
        onFinish: () => form.reset("api_key", "webhook_secret"),
    };
    if (editing.value)
        form.patch(route("admin.gateways.update", editing.value.id), options);
    else form.post(route("admin.gateways.store"), options);
}
</script>
<template>
    <div>
        <Head :title="t(&quot;Gateway credentials&quot;)" /><WorkspaceLayout
            platform
            :title="t(&quot;Payment credentials&quot;)"
            :description="t(&quot;Store and rotate encrypted provider secrets without displaying them in the browser.&quot;)"
            ><template #actions
                ><button class="btn-primary" @click="edit()">{{ t('+ Add credentials') }}</button></template
            >
            <p
                class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900"
            >{{ t('Saving credentials does not enable online payments. Checkout currently supports manual transfer and cash on delivery. A verified provider integration is required before processing online payments.') }}</p>
            <form
                class="mb-6 flex gap-3"
                @submit.prevent="
                    search.get(route('admin.gateways.index'), {
                        preserveState: true,
                    })
                "
            >
                <input
                    v-model="search.search"
                    :aria-label="t(&quot;Search gateway credentials&quot;)"
                    :placeholder="t(&quot;Search accounts…&quot;)"
                    class="min-w-0 rounded-xl border-slate-200 text-sm"
                /><button class="btn-secondary">{{ t('Search') }}</button>
            </form>
            <section class="panel">
                <div class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Account') }}</th>
                                <th>{{ t('Provider') }}</th>
                                <th>{{ t('Environment') }}</th>
                                <th>{{ t('Updated') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="account in accounts.data"
                                :key="account.id"
                            >
                                <td class="font-semibold">
                                    {{ account.name }}
                                </td>
                                <td>{{ account.provider }}</td>
                                <td class="capitalize">
                                    {{ account.environment }}
                                </td>
                                <td>
                                    {{
                                        new Date(
                                            account.updated_at,
                                        ).toLocaleDateString()
                                    }}
                                </td>
                                <td>
                                    <div class="flex gap-4">
                                        <button
                                            class="text-xs font-semibold text-emerald-700"
                                            @click="edit(account)"
                                        >{{ t('Edit / rotate') }}</button
                                        ><button
                                            class="text-xs text-red-600"
                                            @click="deleting = account"
                                        >{{ t('Delete') }}</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-if="!accounts.data.length"
                    :title="t(&quot;No stored credentials&quot;)"
                    :description="t(&quot;Add a provider account when preparing a payment integration.&quot;)"
                /><Pagination :data="accounts" /></section></WorkspaceLayout
        ><Modal
            :show="opened"
            @close="
                opened = false;
                form.reset('api_key', 'webhook_secret');
            "
            ><form class="space-y-5 p-7" @submit.prevent="save">
                <h2 class="text-xl font-semibold">
                    {{
                        editing
                            ? t('Update provider credentials')
                            : t('Store provider credentials')
                    }}
                </h2>
                <div
                    v-for="key in ['name', 'provider']"
                    :key="key"
                    class="field"
                >
                    <label :for="`gateway-${key}`" class="capitalize">{{
                        key
                    }}</label
                    ><input
                        :id="`gateway-${key}`"
                        v-model="form[key]"
                        required
                    /><InputError :message="form.errors[key]" />
                </div>
                <div class="field">
                    <label for="gateway-environment">{{ t('Environment') }}</label
                    ><select
                        id="gateway-environment"
                        v-model="form.environment"
                    >
                        <option value="sandbox">{{ t('Sandbox') }}</option>
                        <option value="live">{{ t('Live') }}</option>
                    </select>
                </div>
                <div
                    v-for="key in ['api_key', 'webhook_secret']"
                    :key="key"
                    class="field"
                >
                    <label :for="`gateway-${key}`">{{
                        key === "api_key"
                            ? t('API key')
                            : t('Webhook secret (optional)')
                    }}</label
                    ><input
                        :id="`gateway-${key}`"
                        v-model="form[key]"
                        type="password"
                        autocomplete="new-password"
                        :required="key === 'api_key' && !editing"
                    /><InputError :message="form.errors[key]" />
                </div>
                <p class="text-xs leading-6 text-slate-500">{{ t('Existing secrets are never returned. Leave a secret blank to retain its current value.') }}</p>
                <div class="flex justify-end gap-3">
                    <button
                        type="button"
                        class="btn-secondary"
                        @click="
                            opened = false;
                            form.reset('api_key', 'webhook_secret');
                        "
                    >{{ t('Cancel') }}</button
                    ><button class="btn-primary" :disabled="form.processing">
                        {{
                            form.processing
                                ? t('Saving…')
                                : t('Save encrypted credentials')
                        }}
                    </button>
                </div>
            </form></Modal
        ><ConfirmDialog
            :show="!!deleting"
            :title="t(&quot;Delete these credentials?&quot;)"
            message="This permanently removes the stored secrets. Keep a secure copy if you will need them again."
            :busy="deletion.processing"
            @close="deleting = null"
            @confirm="
                deletion.delete(route('admin.gateways.destroy', deleting.id), {
                    onSuccess: () => (deleting = null),
                })
            "
        />
    </div>
</template>
