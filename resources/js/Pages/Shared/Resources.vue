<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { ref } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Modal from "@/Components/Modal.vue";
import Pagination from "@/Components/Pagination.vue";
import EmptyState from "@/Components/EmptyState.vue";
import ConfirmDialog from "@/Components/ConfirmDialog.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import Icon from "@/Components/Icon.vue";
const props = defineProps({
    store: Object,
    platform: Boolean,
    title: String,
    resource: String,
    fields: Array,
    records: Object,
    baseUrl: String,
    readonly: Boolean,
    filters: Object,
});
const search = ref(props.filters.search || "");
const selected = ref(null);
const dialog = ref(false);
const deleting = ref(null);
const busy = ref(false);
const initial = () =>
    Object.fromEntries(
        props.fields.map((f) => [
            f.key,
            f.type === "checkbox"
                ? true
                : f.key === "parent_id"
                  ? null
                : f.type === "number"
                  ? 0
                  : f.options?.[0] || (f.key === "locale" ? "en" : ""),
        ]),
    );
const form = useForm(initial());
function edit(record = null) {
    selected.value = record;
    form.defaults(initial());
    form.reset();
    form.clearErrors();
    if (record) {
        for (const f of props.fields) {
            const value = record[f.key];
            form[f.key] =
                value ??
                (f.key.endsWith("_limit")
                    ? (record.entitlements?.[
                          {
                              product_limit: "products",
                              order_limit: "orders",
                              store_limit: "stores",
                              staff_limit: "staff",
                          }[f.key]
                      ] ?? 0)
                    : form[f.key]);
            if (f.type === "datetime-local" && value)
                form[f.key] = value.slice(0, 16);
        }
    }
    dialog.value = true;
}
function save() {
    form.transform((data) =>
        Object.fromEntries(
            Object.entries(data).map(([key, value]) => [
                key,
                value === "" ? null : value,
            ]),
        ),
    ).submit(
        selected.value ? "patch" : "post",
        props.baseUrl + (selected.value ? `/${selected.value.id}` : ""),
        { preserveScroll: true, onSuccess: () => (dialog.value = false) },
    );
}
function destroy() {
    busy.value = true;
    router.delete(`${props.baseUrl}/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => (deleting.value = null),
        onFinish: () => (busy.value = false),
    });
}
const columns = props.fields
    .filter(
        (f) =>
            ![
                "password",
                "body",
                "description",
                "answer",
                "address",
                "seo_description",
                "suspension_reason",
            ].includes(f.key),
    )
    .slice(0, 5);
</script>
<template>
    <div>
        <Head :title="title" /><WorkspaceLayout
            :store="store"
            :platform="platform"
            :title="title"
            :description="t(&quot;The details that make your business work.&quot;)"
            ><template #actions
                ><button v-if="!readonly" class="btn-primary" @click="edit()">
                    <Icon name="plus" :size="16" />{{ t('Create') }}{{ resource === "pages" ? t('content') : t('record') }}
                </button></template
            >
            <section class="panel">
                <form
                    class="flex items-center gap-3 border-b border-slate-100 p-5"
                    @submit.prevent="
                        router.get(
                            baseUrl,
                            { search },
                            { preserveState: true, replace: true },
                        )
                    "
                >
                    <div class="relative max-w-sm flex-1">
                        <Icon
                            class="absolute start-3 top-3 text-slate-500"
                            name="search"
                            :size="17"
                        /><input
                            v-model="search"
                            class="w-full !ps-10"
                            :placeholder="t(&quot;Search records…&quot;)"
                            :aria-label="t(&quot;Search records&quot;)"
                        />
                    </div>
                    <button class="btn-secondary">{{ t('Search') }}</button>
                </form>
                <div v-if="records.data.length" class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th v-for="field in columns" :key="field.key">
                                    {{ t(field.label) }}
                                </th>
                                <th class="text-end">{{ t('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="record in records.data" :key="record.id">
                                <td
                                    v-for="field in columns"
                                    :key="field.key"
                                    class="max-w-[280px] truncate"
                                >
                                    <StatusBadge
                                        v-if="
                                            ['status', 'active'].includes(
                                                field.key,
                                            )
                                        "
                                        :value="
                                            typeof record[field.key] ===
                                            'boolean'
                                                ? record[field.key]
                                                    ? 'active'
                                                    : 'inactive'
                                                : record[field.key]
                                        "
                                    /><span v-else>{{
                                        record[field.key] ?? "—"
                                    }}</span>
                                </td>
                                <td class="whitespace-nowrap text-end">
                                    <button
                                        @click="edit(record)"
                                        class="me-4 font-medium text-emerald-700"
                                    >{{ t('Edit') }}</button
                                    ><button
                                        v-if="
                                            !readonly &&
                                            (!platform ||
                                                resource === 'content')
                                        "
                                        class="text-slate-500 hover:text-red-600"
                                        @click="deleting = record"
                                    >{{ t('Delete') }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="search ? t('No matching records') : t('Make it your own')"
                    :description="
                        search
                            ? t('Try another search to find what you need.')
                            : t('Add your first record to get started.')
                    "
                /><Pagination :data="records" />
            </section>
            <Modal :show="dialog" @close="dialog = false"
                ><form @submit.prevent="save" class="p-7">
                    <div class="mb-7 flex items-center justify-between">
                        <div>
                            <h2 class="text-xl font-semibold">
                                {{ selected ? t('Edit record') : t('Create record') }}
                            </h2>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ title }}
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="dialog = false"
                            :aria-label="t(&quot;Close&quot;)"
                        >
                            <Icon name="close" />
                        </button>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div
                            v-for="field in fields"
                            :key="field.key"
                            class="field"
                            :class="{
                                'sm:col-span-2': field.type === 'textarea',
                            }"
                        >
                            <label :for="`field-${field.key}`"
                                >{{ t(field.label) }}{{ field.required ? " *" : "" }}</label
                            ><textarea
                                v-if="field.type === 'textarea'"
                                :id="`field-${field.key}`"
                                v-model="form[field.key]"
                                rows="4"
                            ></textarea
                            ><select
                                v-else-if="field.type === 'select'"
                                :id="`field-${field.key}`"
                                v-model="form[field.key]"
                            >
                                <option
                                    v-for="option in field.options"
                                    :key="option"
                                    :value="option"
                                >
                                    {{ t(option.replaceAll("_", " ")) }}
                                </option></select
                            ><input
                                v-else-if="field.type === 'checkbox'"
                                :id="`field-${field.key}`"
                                v-model="form[field.key]"
                                type="checkbox"
                                class="!w-5 rounded text-emerald-700"
                            /><input
                                v-else
                                :id="`field-${field.key}`"
                                v-model="form[field.key]"
                                :type="field.type"
                                :autocomplete="
                                    field.key === 'password'
                                        ? 'new-password'
                                        : undefined
                                "
                            />
                            <p
                                v-if="form.errors[field.key]"
                                class="text-xs text-red-600"
                            >
                                {{ t(form.errors[field.key]) }}
                            </p>
                            <p
                                v-if="field.key.includes('minor')"
                                class="text-xs text-slate-500"
                            >{{ t('Enter the amount in currency minor units.') }}</p>
                            <p
                                v-if="
                                    field.key === 'basis_points' ||
                                    (field.key === 'value' &&
                                        form.type === 'percent')
                                "
                                class="text-xs text-slate-500"
                            >{{ t('100 basis points = 1%') }}</p>
                        </div>
                    </div>
                    <div
                        class="mt-7 flex justify-end gap-3 border-t border-slate-100 pt-5"
                    >
                        <button
                            type="button"
                            class="btn-secondary"
                            @click="dialog = false"
                        >{{ t('Cancel') }}</button
                        ><button
                            class="btn-primary"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? t('Saving…') : t('Save changes') }}
                        </button>
                    </div>
                </form></Modal
            ><ConfirmDialog
                :show="!!deleting"
                :title="t(&quot;Delete this record?&quot;)"
                message="This permanently removes the record. This action cannot be undone."
                :busy="busy"
                @close="deleting = null"
                @confirm="destroy"
        /></WorkspaceLayout>
    </div>
</template>
