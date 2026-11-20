<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { ref } from "vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import EmptyState from "@/Components/EmptyState.vue";
import Modal from "@/Components/Modal.vue";
const props = defineProps({
    store: Object,
    variants: Object,
    simpleProducts: Object,
    movements: Array,
    filters: Object,
});
const search = ref(props.filters.search || "");
const low = ref(!!props.filters.low);
const selected = ref(null);
const form = useForm({ quantity: 0, reason: "" });
function filter() {
    router.get(
        route("vendor.inventory", props.store.slug),
        { search: search.value, low: low.value ? 1 : "" },
        { preserveState: true },
    );
}
</script>
<template>
    <div>
        <Head :title="t(&quot;Inventory&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;Everything in stock&quot;)"
            :description="t(&quot;A clear view of what's available, reserved, and ready to move.&quot;)"
            ><section class="panel">
                <form
                    @submit.prevent="filter"
                    class="flex flex-wrap items-center gap-4 p-5"
                >
                    <input
                        v-model="search"
                        :placeholder="t(&quot;Search by SKU…&quot;)"
                        :aria-label="t(&quot;Search inventory&quot;)"
                        class="min-w-0 flex-1"
                    /><label class="flex items-center gap-2 text-xs"
                        ><input
                            v-model="low"
                            type="checkbox"
                            @change="filter"
                        />{{ t('Low stock only') }}</label
                    ><button class="btn-secondary">{{ t('Search') }}</button>
                </form>
                <div v-if="variants.data.length" class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Product / SKU') }}</th>
                                <th>{{ t('On hand') }}</th>
                                <th>{{ t('Reserved') }}</th>
                                <th>{{ t('Available') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="v in variants.data" :key="v.id">
                                <td class="font-medium">
                                    {{ v.product?.name || t('Archived product') }}
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ v.sku }} · {{ v.name }}
                                    </p>
                                </td>
                                <td>{{ v.on_hand }}</td>
                                <td>{{ v.reserved }}</td>
                                <td
                                    :class="
                                        v.on_hand - v.reserved <=
                                        v.reorder_point
                                            ? 'text-amber-600 font-semibold'
                                            : ''
                                    "
                                >
                                    {{ v.on_hand - v.reserved }}
                                </td>
                                <td>
                                    <button
                                        class="font-medium text-emerald-700"
                                        @click="
                                            selected = { ...v, kind: 'variant' };
                                            form.reset();
                                            form.clearErrors();
                                        "
                                    >{{ t('Adjust stock') }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState v-else :title="t(&quot;No inventory to show&quot;)" /><Pagination
                    :data="variants"
                />
            </section>
            <section class="panel mt-6">
                <div class="panel-heading"><h2 class="text-sm font-semibold">{{ t('Simple products') }}</h2></div>
                <div v-if="simpleProducts.data.length" class="overflow-x-auto">
                    <DataTable>
                        <thead><tr><th>{{ t('Product / SKU') }}</th><th>{{ t('On hand') }}</th><th>{{ t('Reserved') }}</th><th>{{ t('Available') }}</th><th></th></tr></thead>
                        <tbody>
                            <tr v-for="product in simpleProducts.data" :key="product.id">
                                <td class="font-medium">{{ product.name }}<p class="mt-1 text-xs text-slate-500">{{ product.sku }}</p></td>
                                <td>{{ product.on_hand }}</td>
                                <td>{{ product.reserved }}</td>
                                <td :class="product.on_hand - product.reserved <= product.reorder_point ? 'font-semibold text-amber-600' : ''">{{ product.on_hand - product.reserved }}</td>
                                <td><button class="font-medium text-emerald-700" @click="selected = { ...product, kind: 'product' }; form.reset(); form.clearErrors()">{{ t('Adjust stock') }}</button></td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState v-else :title="t('No simple products to show')" />
                <Pagination :data="simpleProducts" />
            </section>
            <section class="panel mt-6">
                <div class="panel-heading">
                    <h2 class="text-sm font-semibold">{{ t('Recent stock movements') }}</h2>
                </div>
                <div v-if="movements.length" class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('SKU') }}</th>
                                <th>{{ t('Quantity') }}</th>
                                <th>{{ t('Reason') }}</th>
                                <th>{{ t('Recorded') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="m in movements" :key="m.id">
                                <td>{{ m.variant?.sku ?? m.product?.sku }}</td>
                                <td
                                    :class="
                                        m.quantity > 0
                                            ? 'text-emerald-700'
                                            : 'text-amber-600'
                                    "
                                >
                                    {{ m.quantity > 0 ? "+" : ""
                                    }}{{ m.quantity }}
                                </td>
                                <td>{{ m.reason }}</td>
                                <td>
                                    {{
                                        new Date(m.created_at).toLocaleString()
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;A clean inventory history&quot;)"
                    :description="t(&quot;Every stock change will be recorded here with its reason.&quot;)"
                />
            </section>
            <Modal :show="!!selected" @close="selected = null"
                ><form
                    class="p-7"
                    @submit.prevent="
                        form.post(
                            route(selected.kind === 'product' ? 'vendor.inventory.products.adjust' : 'vendor.inventory.adjust', [
                                store.slug,
                                selected.id,
                            ]),
                            {
                                preserveScroll: true,
                                onSuccess: () => (selected = null),
                            },
                        )
                    "
                >
                    <h2 class="text-xl font-semibold">{{ t('Adjust') }}{{ selected?.sku }}
                    </h2>
                    <div class="mt-6 space-y-5">
                        <div class="field">
                            <label for="delta"
                                >{{ t('Quantity change (negative to remove stock)') }}</label
                            ><input
                                id="delta"
                                type="number"
                                v-model="form.quantity"
                                required
                            />
                        </div>
                        <div class="field">
                            <label for="reason">{{ t('Reason for adjustment') }}</label
                            ><input
                                id="reason"
                                v-model="form.reason"
                                required
                            />
                        </div>
                        <p
                            v-for="(error, key) in form.errors"
                            :key="key"
                            class="text-xs text-red-600"
                        >
                            {{ error }}
                        </p>
                    </div>
                    <button
                        class="btn-primary mt-7"
                        :disabled="form.processing"
                    >{{ t('Record adjustment') }}</button>
                </form></Modal
            ></WorkspaceLayout
        >
    </div>
</template>
