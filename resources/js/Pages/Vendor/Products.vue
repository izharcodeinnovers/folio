<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { ref } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Icon from "@/Components/Icon.vue";
import Pagination from "@/Components/Pagination.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import EmptyState from "@/Components/EmptyState.vue";
import ConfirmDialog from "@/Components/ConfirmDialog.vue";
import Modal from "@/Components/Modal.vue";
import { money } from "@/Composables/useMoney";
const props = defineProps({ store: Object, products: Object, filters: Object });
const importing = ref(false);
const upload = useForm({ file: null, dry_run: true });
const search = ref(props.filters.search || "");
const status = ref(props.filters.status || "");
const selected = ref(null);
function filter() {
    router.get(
        route("vendor.products.index", props.store.slug),
        { search: search.value, status: status.value },
        { preserveState: true, replace: true },
    );
}
</script>
<template>
    <div>
        <Head :title="t(&quot;Products&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;Products&quot;)"
            :description="t(&quot;Thoughtfully curated. Ready to be discovered.&quot;)"
            ><template #actions
                ><a
                    :href="route('vendor.catalog.export', store.slug)"
                    class="btn-secondary"
                    >{{ t('Export CSV') }}</a
                ><button class="btn-secondary" @click="importing = true">{{ t('Import CSV') }}</button
                ><Link
                    :href="route('vendor.products.create', store.slug)"
                    class="btn-primary"
                    ><Icon name="plus" :size="16" />{{ t('Add product') }}</Link
                ></template
            >
            <section class="panel">
                <form class="flex flex-wrap gap-3 p-5" @submit.prevent="filter">
                    <input
                        v-model="search"
                        :placeholder="t(&quot;Search products…&quot;)"
                        :aria-label="t(&quot;Search products&quot;)"
                        class="min-w-0 flex-1"
                    /><select
                        v-model="status"
                        :aria-label="t(&quot;Filter status&quot;)"
                        @change="filter"
                    >
                        <option value="">{{ t('All statuses') }}</option>
                        <option>{{ t('published') }}</option>
                        <option>{{ t('draft') }}</option>
                        <option>{{ t('archived') }}</option></select
                    ><button class="btn-secondary">{{ t('Search') }}</button>
                </form>
                <div v-if="products.data.length" class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Product') }}</th>
                                <th>{{ t('Status') }}</th>
                                <th>{{ t('Category') }}</th>
                                <th>{{ t('Price') }}</th>
                                <th>{{ t('Stock') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="product in products.data"
                                :key="product.id"
                            >
                                <td>
                                    <Link
                                        :href="
                                            route('vendor.products.edit', [
                                                store.slug,
                                                product.id,
                                            ])
                                        "
                                        class="flex items-center gap-3"
                                        ><img
                                            v-if="product.image_path"
                                            :src="`/storage/${product.image_path}`"
                                            :alt="product.name"
                                            class="h-12 w-12 rounded-lg object-cover"
                                        /><span
                                            v-else
                                            class="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-50 text-slate-300"
                                            ><Icon name="box" /></span
                                        ><span
                                            ><span class="font-semibold">{{
                                                product.name
                                            }}</span
                                            ><span
                                                class="mt-1 block text-xs text-slate-500"
                                                >{{ product.type }} ·
                                                {{ product.variants.length }}{{ t('variant(s)') }}</span
                                            ></span
                                        ></Link
                                    >
                                </td>
                                <td><StatusBadge :value="product.status" /></td>
                                <td>
                                    {{
                                        product.category?.name ||
                                        t('Uncategorized')
                                    }}
                                </td>
                                <td>
                                    {{
                                        money(
                                            product.variants[0]?.price_minor,
                                            store.currency,
                                        )
                                    }}
                                </td>
                                <td>
                                    {{
                                        product.variants.reduce(
                                            (total, v) =>
                                                total + v.on_hand - v.reserved,
                                            0,
                                        )
                                    }}{{ t('available') }}</td>
                                <td class="whitespace-nowrap">
                                    <Link
                                        :href="
                                            route('vendor.products.edit', [
                                                store.slug,
                                                product.id,
                                            ])
                                        "
                                        class="me-4 font-medium text-emerald-700"
                                        >{{ t('Edit') }}</Link
                                    ><button
                                        @click="selected = product"
                                        class="text-slate-500 hover:text-red-600"
                                    >{{ t('Archive') }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;Every great store starts with a product&quot;)"
                    :description="t(&quot;Add your first product, set its price and stock, then share it with your customers.&quot;)"
                /><Pagination :data="products" />
            </section>
            <Modal :show="importing" @close="importing = false"
                ><form
                    class="p-7"
                    @submit.prevent="
                        upload.post(
                            route('vendor.catalog.import', store.slug),
                            {
                                forceFormData: true,
                                onSuccess: () => (importing = false),
                            },
                        )
                    "
                >
                    <h2 class="text-xl font-semibold">{{ t('Import your catalog') }}</h2>
                    <p class="my-5 text-xs leading-6 text-slate-500">{{ t('CSV headers: name, slug, sku, price_minor, weight_grams, stock, description. Maximum 500 products. Existing SKUs and slugs are rejected. Imported products start as drafts.') }}</p>
                    <input
                        type="file"
                        accept=".csv"
                        required
                        :aria-label="t(&quot;Catalog CSV&quot;)"
                        @change="upload.file = $event.target.files[0]"
                    /><label class="my-5 flex items-center gap-2 text-xs"
                        ><input
                            v-model="upload.dry_run"
                            type="checkbox"
                        />{{ t('Validate only (make no changes)') }}</label
                    >
                    <p
                        v-for="(error, key) in upload.errors"
                        :key="key"
                        class="my-3 text-xs text-red-600"
                    >
                        {{ error }}
                    </p>
                    <button class="btn-primary" :disabled="upload.processing">
                        {{
                            upload.dry_run ? t('Validate file') : t('Import products')
                        }}
                    </button>
                </form></Modal
            ><ConfirmDialog
                :show="!!selected"
                :title="t(&quot;Archive this product?&quot;)"
                message="It will be removed from your storefront. Historical orders stay available."
                @close="selected = null"
                @confirm="
                    router.delete(
                        route('vendor.products.destroy', [
                            store.slug,
                            selected.id,
                        ]),
                        { onSuccess: () => (selected = null) },
                    )
                "
        /></WorkspaceLayout>
    </div>
</template>
