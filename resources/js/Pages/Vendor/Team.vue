<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
const props = defineProps({
    store: Object,
    members: Array,
    invitations: Array,
    roles: Array,
});
const form = useForm({ email: "", role: "readonly" });
const page = usePage();
</script>
<template>
    <div>
        <Head :title="t(&quot;Team &amp; access&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;Team &amp; access&quot;)"
            :description="t(&quot;Give your team the access they need to do their best work.&quot;)"
            ><section class="panel p-6">
                <h2 class="mb-5 text-sm font-semibold">{{ t('Invite a teammate') }}</h2>
                <form
                    class="flex flex-wrap gap-3"
                    @submit.prevent="
                        form.post(route('vendor.team.invite', store.slug), {
                            onSuccess: () => form.reset(),
                        })
                    "
                >
                    <input
                        v-model="form.email"
                        type="email"
                        :placeholder="t(&quot;teammate@company.com&quot;)"
                        :aria-label="t(&quot;Invitation email&quot;)"
                        required
                    /><select v-model="form.role" :aria-label="t(&quot;Team role&quot;)">
                        <option v-for="role in roles" :key="role">
                            {{ role }}
                        </option></select
                    ><button class="btn-primary" :disabled="form.processing">{{ t('Send invitation') }}</button>
                </form>
                <p
                    v-if="page.props.flash?.invitationUrl"
                    class="mt-4 break-all rounded-lg bg-emerald-50 p-4 text-xs text-emerald-700"
                >{{ t('Invitation link:') }}{{ page.props.flash.invitationUrl }}
                </p>
            </section>
            <section class="panel mt-6">
                <div class="panel-heading">
                    <h2 class="text-sm font-semibold">{{ t('Team members') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Name') }}</th>
                                <th>{{ t('Email') }}</th>
                                <th>{{ t('Role') }}</th>
                                <th>{{ t('Status') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="m in members" :key="m.id">
                                <td>{{ m.user.name }}</td>
                                <td>{{ m.user.email }}</td>
                                <td class="capitalize">{{ m.role }}</td>
                                <td><StatusBadge :value="m.status" /></td>
                                <td>
                                    <button
                                        v-if="
                                            m.role !== 'owner' &&
                                            m.status === 'active'
                                        "
                                        class="text-red-700"
                                        @click="
                                            router.delete(
                                                route('vendor.team.destroy', [
                                                    store.slug,
                                                    m.id,
                                                ]),
                                            )
                                        "
                                    >{{ t('Revoke access') }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
            </section>
            <section v-if="invitations.length" class="panel mt-6 p-6">
                <h2 class="mb-5 text-sm font-semibold">{{ t('Pending invitations') }}</h2>
                <div
                    v-for="i in invitations"
                    :key="i.id"
                    class="flex flex-wrap justify-between gap-3 border-t border-slate-100 py-4 text-xs"
                >
                    <span>{{ i.email }}</span
                    ><span class="text-slate-500"
                        >{{ i.role }}{{ t('· expires') }}{{ new Date(i.expires_at).toLocaleDateString() }}</span
                    >
                </div>
            </section></WorkspaceLayout
        >
    </div>
</template>
