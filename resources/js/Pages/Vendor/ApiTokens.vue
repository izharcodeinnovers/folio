<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { Head, useForm, router, usePage } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import EmptyState from "@/Components/EmptyState.vue";
import { date } from "@/Composables/useMoney";
defineProps({ store: Object, tokens: Array, newToken: String });
const page = usePage();
const form = useForm({ name: "", abilities: ["products.read"] });
</script>
<template>
    <div>
        <Head :title="t(&quot;API access&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;API access&quot;)"
            :description="t(&quot;Store-scoped API tokens with explicit permissions and a 90 day expiry.&quot;)"
            ><section
                v-if="newToken"
                class="panel mb-6 border-emerald-200 bg-emerald-50 p-6"
            >
                <h2 class="text-sm font-semibold">{{ t('Copy your token now') }}</h2>
                <p class="my-3 text-xs text-slate-500">{{ t('Store it securely. It will not be shown again.') }}</p>
                <code class="block break-all rounded-lg bg-white p-4 text-xs">{{
                    newToken
                }}</code>
            </section>
            <section class="panel p-6">
                <h2 class="mb-5 text-sm font-semibold">{{ t('Create a token') }}</h2>
                <form
                    @submit.prevent="
                        form.post(
                            route('vendor.api-tokens.store', store.slug),
                            {
                                onSuccess: () => form.reset(),
                            },
                        )
                    "
                    class="flex flex-wrap items-center gap-5"
                >
                    <input
                        v-model="form.name"
                        :placeholder="t(&quot;integration-name&quot;)"
                        :aria-label="t(&quot;Token name&quot;)"
                        required
                    /><label
                        v-for="ability in ['products.read', 'orders.read']"
                        :key="ability"
                        class="flex items-center gap-2 text-xs"
                        ><input
                            v-model="form.abilities"
                            type="checkbox"
                            :value="ability"
                        />{{ ability }}</label
                    ><button class="btn-primary" :disabled="form.processing">{{ t('Generate token') }}</button>
                </form>
                <div
                    class="mt-6 rounded-xl bg-slate-50 p-5 text-xs leading-7 text-slate-500"
                >
                    <p>{{ t('Authenticate with the Authorization: Bearer header.') }}</p>
                    <code class="block break-all"
                        >{{ t('GET') }}{{ page.props.centralUrl }}{{ t('api/v1/stores/') }}{{
                            store.id
                        }}/products</code
                    ><code class="block break-all"
                        >{{ t('GET') }}{{ page.props.centralUrl }}{{ t('api/v1/stores/') }}{{
                            store.id
                        }}/orders</code
                    >
                    <p>{{ t('Results use paginated data, links and meta fields. Requests are limited to 60 per minute.') }}</p>
                </div>
            </section>
            <section class="panel mt-6">
                <div class="overflow-x-auto" v-if="tokens.length">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Token') }}</th>
                                <th>{{ t('Permissions') }}</th>
                                <th>{{ t('Expires') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="t in tokens" :key="t.id">
                                <td>{{ t.name }}</td>
                                <td>{{ t.abilities.join(", ") }}</td>
                                <td>{{ date(t.expires_at) }}</td>
                                <td>
                                    <button
                                        class="text-red-700"
                                        @click="
                                            router.delete(
                                                route(
                                                    'vendor.api-tokens.destroy',
                                                    [store.slug, t.id],
                                                ),
                                            )
                                        "
                                    >{{ t('Revoke') }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;No active integrations&quot;)"
                    :description="t(&quot;Create a token when you're ready to connect an external application.&quot;)"
                /></section
        ></WorkspaceLayout>
    </div>
</template>
