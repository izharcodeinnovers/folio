<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { filterOption } from "@/Composables/useFilters";
import { ref } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import Modal from "@/Components/Modal.vue";
import ConfirmDialog from "@/Components/ConfirmDialog.vue";
import EmptyState from "@/Components/EmptyState.vue";
import Icon from "@/Components/Icon.vue";
import InputError from "@/Components/InputError.vue";
const props = defineProps({ types: Object, modules: Array, filters: Object });
const filters = useForm({
    search: props.filters.search || "",
    status: props.filters.status || "",
    sort: filterOption(
        props.filters,
        "sort",
        ["sort_order", "name", "stores_count"],
        "sort_order",
    ),
});
const form = useForm({
    name: "",
    slug: "",
    description: "",
    icon: "bag",
    is_active: true,
    sort_order: 0,
    features: Object.fromEntries(props.modules.map((key) => [key, true])),
});
const editing = ref(null),
    opened = ref(false),
    archived = ref(null),
    archiveForm = useForm({});
function edit(type = null) {
    editing.value = type;
    form.reset();
    form.clearErrors();
    if (type)
        Object.keys(form.data()).forEach(
            (key) =>
                (form[key] =
                    key === "features" ? { ...type.features } : type[key]),
        );
    opened.value = true;
}
function save() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (opened.value = false),
    };
    if (editing.value)
        form.patch(
            route("admin.store-types.update", editing.value.id),
            options,
        );
    else form.post(route("admin.store-types.store"), options);
}
const search = () =>
    filters.get(route("admin.store-types.index"), {
        preserveState: true,
        replace: true,
    });
</script>
<template>
    <div>
        <Head :title="t(&quot;Store types&quot;)" /><WorkspaceLayout
            platform
            :title="t(&quot;Store types&quot;)"
            :description="t(&quot;Manage store categories and the capabilities available to each business.&quot;)"
            ><template #actions
                ><button class="btn-primary" @click="edit()">{{ t('+ New store type') }}</button></template
            >
            <form class="mb-6 flex flex-wrap gap-3" @submit.prevent="search">
                <input
                    v-model="filters.search"
                    :aria-label="t(&quot;Search store types&quot;)"
                    :placeholder="t(&quot;Search store types…&quot;)"
                    class="rounded-xl border-slate-200 text-sm"
                /><select
                    v-model="filters.status"
                    :aria-label="t(&quot;Filter status&quot;)"
                    class="rounded-xl border-slate-200 text-sm"
                    @change="search"
                >
                    <option value="">{{ t('All statuses') }}</option>
                    <option value="active">{{ t('Active') }}</option>
                    <option value="inactive">{{ t('Archived') }}</option></select
                ><select
                    v-model="filters.sort"
                    :aria-label="t(&quot;Sort types&quot;)"
                    class="rounded-xl border-slate-200 text-sm"
                    @change="search"
                >
                    <option value="sort_order">{{ t('Display order') }}</option>
                    <option value="name">{{ t('Name') }}</option>
                    <option value="stores_count">{{ t('Store count') }}</option></select
                ><button class="btn-secondary">{{ t('Search') }}</button>
            </form>
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="type in types.data"
                    :key="type.id"
                    class="panel flex flex-col p-6"
                >
                    <div class="flex items-start justify-between">
                        <span
                            class="rounded-xl bg-emerald-50 p-3 text-emerald-700"
                            ><Icon :name="type.icon || 'bag'" /></span
                        ><span
                            class="rounded-full px-3 py-1 text-xs font-semibold"
                            :class="
                                type.is_active
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : 'bg-slate-100 text-slate-500'
                            "
                            >{{ type.is_active ? t('Active') : t('Archived') }}</span
                        >
                    </div>
                    <Link
                        :href="route('admin.store-types.show', type.id)"
                        class="mt-5 text-lg font-semibold hover:text-emerald-700"
                        >{{ type.name }}</Link
                    >
                    <p class="mt-2 flex-1 text-sm leading-6 text-slate-500">
                        {{ type.description }}
                    </p>
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        <span
                            v-for="module in modules.filter(
                                (key) => type.features?.[key],
                            )"
                            :key="module"
                            class="rounded-md bg-slate-50 px-2 py-1 text-xs capitalize text-slate-500"
                            >{{ module }}</span
                        >
                    </div>
                    <div
                        class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4"
                    >
                        <span class="text-xs text-slate-500"
                            >{{ type.stores_count }}{{ t('stores · Order') }}{{ type.sort_order }}</span
                        >
                        <div class="flex gap-3">
                            <button
                                class="text-xs font-medium text-emerald-700"
                                @click="edit(type)"
                            >{{ t('Edit') }}</button
                            ><button
                                v-if="type.is_active"
                                class="text-xs text-red-600"
                                @click="archived = type"
                            >{{ t('Archive') }}</button>
                        </div>
                    </div>
                </article>
            </div>
            <EmptyState
                v-if="!types.data.length"
                :title="t(&quot;No store types found&quot;)"
                :description="t(&quot;Create a store type or adjust your search.&quot;)"
            /><Pagination :data="types" class="mt-6" /> </WorkspaceLayout
        ><Modal :show="opened" @close="opened = false"
            ><form class="p-6 md:p-8" @submit.prevent="save">
                <h2 class="text-2xl font-semibold">
                    {{ editing ? t('Edit store type') : t('A new kind of business') }}
                </h2>
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div
                        v-for="key in ['name', 'slug']"
                        :key="key"
                        class="field"
                    >
                        <label :for="`type-${key}`" class="capitalize">{{
                            key
                        }}</label
                        ><input
                            :id="`type-${key}`"
                            v-model="form[key]"
                            required
                            maxlength="120"
                        /><InputError :message="form.errors[key]" />
                    </div>
                    <div class="field sm:col-span-2">
                        <label for="type-description">{{ t('Description') }}</label
                        ><textarea
                            id="type-description"
                            v-model="form.description"
                            rows="3"
                        ></textarea
                        ><InputError :message="form.errors.description" />
                    </div>
                    <div class="field">
                        <label for="type-icon">{{ t('Icon') }}</label
                        ><select id="type-icon" v-model="form.icon">
                            <option
                                v-for="icon in [
                                    'bag',
                                    'box',
                                    'tag',
                                    'globe',
                                    'heart',
                                    'grid',
                                ]"
                                :key="icon"
                            >
                                {{ icon }}
                            </option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="type-order">{{ t('Display order') }}</label
                        ><input
                            id="type-order"
                            v-model="form.sort_order"
                            type="number"
                            min="0"
                            max="10000"
                            required
                        /><InputError :message="form.errors.sort_order" />
                    </div>
                </div>
                <fieldset class="mt-6">
                    <legend class="text-sm font-semibold">{{ t('Available modules') }}</legend>
                    <p class="mt-2 text-xs leading-5 text-amber-700">{{ t('Changes apply immediately to every store using this type. Archived types remain available to their existing stores.') }}</p>
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <label
                            v-for="module in modules"
                            :key="module"
                            class="flex items-center gap-2 text-sm capitalize"
                            ><input
                                v-model="form.features[module]"
                                type="checkbox"
                                class="rounded border-slate-300 text-emerald-700"
                            />{{ module }}</label
                        >
                    </div>
                    <InputError
                        v-for="(error, key) in Object.fromEntries(
                            Object.entries(form.errors).filter(([key]) =>
                                key.startsWith('features'),
                            ),
                        )"
                        :key="key"
                        :message="error"
                    />
                </fieldset>
                <label class="mt-6 flex items-center gap-2 text-sm"
                    ><input
                        v-model="form.is_active"
                        type="checkbox"
                        class="rounded text-emerald-700"
                    />{{ t('Available to new vendors') }}</label
                >
                <div class="mt-8 flex justify-end gap-3">
                    <button
                        type="button"
                        class="btn-secondary"
                        @click="opened = false"
                    >{{ t('Cancel') }}</button
                    ><button class="btn-primary" :disabled="form.processing">
                        {{ form.processing ? t('Saving…') : t('Save store type') }}
                    </button>
                </div>
            </form></Modal
        ><ConfirmDialog
            :show="!!archived"
            :title="t(&quot;Archive this store type?&quot;)"
            message="New vendors will no longer see this type. Existing stores and their capabilities are preserved."
            :busy="archiveForm.processing"
            @close="archived = null"
            @confirm="
                archiveForm.delete(
                    route('admin.store-types.destroy', archived.id),
                    { onSuccess: () => (archived = null) },
                )
            "
        />
    </div>
</template>
