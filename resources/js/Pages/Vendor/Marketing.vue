<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { ref } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Modal from "@/Components/Modal.vue";
import ConfirmDialog from "@/Components/ConfirmDialog.vue";
import Pagination from "@/Components/Pagination.vue";
import EmptyState from "@/Components/EmptyState.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import { date } from "@/Composables/useMoney";
const props = defineProps({
    store: Object,
    campaigns: Array,
    subscribers: Object,
});
const dialog = ref(false);
const selected = ref(null);
const launch = ref(null);
const deleting = ref(null);
const busy = ref(false);
const form = useForm({ name: "", subject: "", body: "", scheduled_at: "" });
function edit(c = null) {
    selected.value = c;
    form.reset();
    form.clearErrors();
    if (c) for (const key of Object.keys(form.data())) form[key] = c[key] || "";
    if (c?.scheduled_at) form.scheduled_at = c.scheduled_at.slice(0, 16);
    dialog.value = true;
}
function save() {
    form.transform((data) => ({
        ...data,
        scheduled_at: data.scheduled_at
            ? new Date(data.scheduled_at).toISOString()
            : null,
    })).submit(
        selected.value ? "patch" : "post",
        selected.value
            ? route("vendor.marketing.update", [
                  props.store.slug,
                  selected.value.id,
              ])
            : route("vendor.marketing.store", props.store.slug),
        { preserveScroll: true, onSuccess: () => (dialog.value = false) },
    );
}
function send() {
    busy.value = true;
    router.post(
        route("vendor.marketing.launch", [props.store.slug, launch.value.id]),
        { confirmed: true },
        {
            preserveScroll: true,
            onSuccess: () => (launch.value = null),
            onFinish: () => (busy.value = false),
        },
    );
}
function remove() {
    router.delete(
        route("vendor.marketing.destroy", [
            props.store.slug,
            deleting.value.id,
        ]),
        { onSuccess: () => (deleting.value = null) },
    );
}
</script>
<template>
    <div>
        <Head :title="t(&quot;Email campaigns&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;Email campaigns&quot;)"
            :description="t(&quot;Thoughtful email for the people who asked to hear from you.&quot;)"
            ><template #actions
                ><button class="btn-primary" @click="edit()">{{ t('Create campaign') }}</button></template
            >
            <section class="panel">
                <div class="panel-heading">
                    <h2 class="text-sm font-semibold">{{ t('Your campaigns') }}</h2>
                    <span class="text-xs text-slate-500"
                        >{{ t('Consent-aware delivery') }}</span
                    >
                </div>
                <div v-if="campaigns.length" class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Campaign') }}</th>
                                <th>{{ t('Status') }}</th>
                                <th>{{ t('Delivery') }}</th>
                                <th>{{ t('Scheduled') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="c in campaigns" :key="c.id">
                                <td class="font-semibold">
                                    {{ c.name }}
                                    <p
                                        class="mt-2 text-xs font-normal text-slate-500"
                                    >
                                        {{ c.subject }}
                                    </p>
                                </td>
                                <td><StatusBadge :value="c.status" /></td>
                                <td>
                                    {{ c.sent_count }} /
                                    {{ c.deliveries_count }}{{ t('sent') }}<p
                                        v-if="c.failed_count"
                                        class="mt-1 text-red-700"
                                    >
                                        {{ c.failed_count }}{{ t('failed') }}</p>
                                </td>
                                <td>{{ date(c.scheduled_at) }}</td>
                                <td class="space-x-4 whitespace-nowrap">
                                    <button
                                        v-if="c.status === 'draft'"
                                        class="text-emerald-700"
                                        @click="edit(c)"
                                    >{{ t('Edit') }}</button
                                    ><button
                                        v-if="c.status === 'draft'"
                                        class="text-emerald-700"
                                        @click="launch = c"
                                    >
                                        {{
                                            c.scheduled_at
                                                ? t('Schedule')
                                                : t('Queue emails')
                                        }}</button
                                    ><button
                                        v-if="c.status !== 'queued'"
                                        class="text-red-700"
                                        @click="deleting = c"
                                    >{{ t('Delete') }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;A good conversation starts here&quot;)"
                    :description="t(&quot;Write your first campaign. Emails are sent only to opted-in subscribers, with an unsubscribe link in every message.&quot;)"
                />
            </section>
            <section class="panel mt-7">
                <div class="panel-heading">
                    <h2 class="text-sm font-semibold">{{ t('Newsletter audience') }}</h2>
                </div>
                <div v-if="subscribers.data.length" class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Email') }}</th>
                                <th>{{ t('Status') }}</th>
                                <th>{{ t('Consent') }}</th>
                                <th>{{ t('Granted') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="s in subscribers.data" :key="s.id">
                                <td>{{ s.email }}</td>
                                <td><StatusBadge :value="s.status" /></td>
                                <td>{{ s.consent_version }}</td>
                                <td>{{ date(s.consented_at) }}</td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;Let your community find you&quot;)"
                    :description="t(&quot;Customers can subscribe through the newsletter form in your storefront footer.&quot;)"
                /><Pagination :data="subscribers" />
            </section>
            <Modal :show="dialog" @close="dialog = false"
                ><form class="p-7" @submit.prevent="save">
                    <h2 class="mb-6 text-xl font-semibold">
                        {{ selected ? t('Edit campaign') : t('New campaign') }}
                    </h2>
                    <div class="space-y-5">
                        <div
                            v-for="key in ['name', 'subject']"
                            :key="key"
                            class="field"
                        >
                            <label :for="key" class="capitalize">{{
                                key
                            }}</label
                            ><input :id="key" v-model="form[key]" required />
                        </div>
                        <div class="field">
                            <label for="body">{{ t('Email message') }}</label
                            ><textarea
                                id="body"
                                v-model="form.body"
                                rows="8"
                                required
                            ></textarea>
                            <p class="text-xs text-slate-500">{{ t('Plain text email. Store branding and a secure unsubscribe link are added automatically.') }}</p>
                        </div>
                        <div class="field">
                            <label for="scheduled"
                                >{{ t('Optional schedule (your browser\'s local time)') }}</label
                            ><input
                                id="scheduled"
                                v-model="form.scheduled_at"
                                type="datetime-local"
                            />
                        </div>
                        <p
                            v-for="(error, key) in form.errors"
                            :key="key"
                            class="text-xs text-red-700"
                        >
                            {{ error }}
                        </p>
                    </div>
                    <button
                        class="btn-primary mt-7"
                        :disabled="form.processing"
                    >{{ t('Save draft') }}</button>
                </form></Modal
            ><ConfirmDialog
                :show="!!launch"
                :title="t(&quot;Send this campaign?&quot;)"
                message="This queues emails to your opted-in subscribers, now or at the scheduled time. Review the subject and message before confirming."
                :busy="busy"
                @close="launch = null"
                @confirm="send" /><ConfirmDialog
                :show="!!deleting"
                :title="t(&quot;Remove this campaign?&quot;)"
                message="This removes the draft or scheduled campaign before delivery. Sent delivery history is preserved."
                @close="deleting = null"
                @confirm="remove"
        /></WorkspaceLayout>
    </div>
</template>
