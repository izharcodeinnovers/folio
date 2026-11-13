<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DataTable from "@/Components/DataTable.vue";
import { Head, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import EmptyState from "@/Components/EmptyState.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
import Modal from "@/Components/Modal.vue";
const props = defineProps({
    store: Object,
    suppliers: Array,
    variants: Array,
    purchaseOrders: Object,
});
const create = ref(false);
const selected = ref(null);
const line = () => ({
    product_variant_id: props.variants[0]?.id || "",
    quantity: 1,
    unit_cost_minor: 0,
});
const form = useForm({
    supplier_id: props.suppliers[0]?.id || "",
    number: "",
    notes: "",
    lines: [line()],
});
const receipt = useForm({ reference: "", lines: [] });
function receive(order) {
    selected.value = order;
    receipt.reference = "";
    receipt.clearErrors();
    receipt.lines = order.lines.map((l) => ({
        id: l.id,
        quantity: l.quantity - l.received,
    }));
}
</script>
<template>
    <div>
        <Head :title="t(&quot;Purchase orders&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;Purchase orders&quot;)"
            :description="t(&quot;Purchase orders and partial receipts, connected to your stock ledger.&quot;)"
            ><template #actions
                ><button class="btn-primary" @click="create = true">{{ t('Create purchase order') }}</button></template
            >
            <section class="panel">
                <div v-if="purchaseOrders.data.length" class="overflow-x-auto">
                    <DataTable>
                        <thead>
                            <tr>
                                <th>{{ t('Purchase order') }}</th>
                                <th>{{ t('Supplier') }}</th>
                                <th>{{ t('Status') }}</th>
                                <th>{{ t('Received / ordered') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="order in purchaseOrders.data"
                                :key="order.id"
                            >
                                <td>{{ order.number }}</td>
                                <td>{{ order.supplier.name }}</td>
                                <td><StatusBadge :value="order.status" /></td>
                                <td>
                                    {{
                                        order.lines.reduce(
                                            (s, l) => s + l.received,
                                            0,
                                        )
                                    }}
                                    /
                                    {{
                                        order.lines.reduce(
                                            (s, l) => s + l.quantity,
                                            0,
                                        )
                                    }}
                                </td>
                                <td>
                                    <button
                                        v-if="
                                            ['ordered', 'partial'].includes(
                                                order.status,
                                            )
                                        "
                                        class="text-emerald-700"
                                        @click="receive(order)"
                                    >{{ t('Receive goods') }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </DataTable>
                </div>
                <EmptyState
                    v-else
                    :title="t(&quot;Plan your next restock&quot;)"
                    :description="t(&quot;Add suppliers first, then create a purchase order for the inventory you need.&quot;)"
                /><Pagination :data="purchaseOrders" />
            </section>
            <Modal :show="create" @close="create = false"
                ><form
                    @submit.prevent="
                        form.post(
                            route('vendor.procurement.store', store.slug),
                            {
                                onSuccess: () => {
                                    create = false;
                                    form.reset();
                                },
                            },
                        )
                    "
                    class="p-7"
                >
                    <h2 class="mb-6 text-xl font-semibold">{{ t('New purchase order') }}</h2>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="field">
                            <label for="po-number">{{ t('PO number') }}</label
                            ><input
                                id="po-number"
                                v-model="form.number"
                                required
                            />
                        </div>
                        <div class="field">
                            <label for="supplier">{{ t('Supplier') }}</label
                            ><select
                                id="supplier"
                                v-model="form.supplier_id"
                                required
                            >
                                <option
                                    v-for="s in suppliers"
                                    :key="s.id"
                                    :value="s.id"
                                >
                                    {{ s.name }}
                                </option>
                            </select>
                        </div>
                        <div class="field sm:col-span-2">
                            <label for="po-notes">{{ t('Notes') }}</label
                            ><textarea
                                id="po-notes"
                                v-model="form.notes"
                                rows="2"
                            ></textarea>
                        </div>
                    </div>
                    <div
                        v-for="(l, i) in form.lines"
                        :key="i"
                        class="mt-5 grid gap-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-3"
                    >
                        <div class="field">
                            <label :for="`variant-${i}`">{{ t('Variant') }}</label
                            ><select
                                :id="`variant-${i}`"
                                v-model="l.product_variant_id"
                            >
                                <option
                                    v-for="v in variants"
                                    :key="v.id"
                                    :value="v.id"
                                >
                                    {{ v.sku }} · {{ v.name }}
                                </option>
                            </select>
                        </div>
                        <div class="field">
                            <label :for="`qty-${i}`">{{ t('Quantity') }}</label
                            ><input
                                :id="`qty-${i}`"
                                v-model="l.quantity"
                                type="number"
                                min="1"
                            />
                        </div>
                        <div class="field">
                            <label :for="`cost-${i}`">{{ t('Unit cost (minor)') }}</label
                            ><input
                                :id="`cost-${i}`"
                                v-model="l.unit_cost_minor"
                                type="number"
                                min="0"
                            />
                        </div>
                        <button
                            v-if="form.lines.length > 1"
                            type="button"
                            class="text-start text-xs text-red-700"
                            @click="form.lines.splice(i, 1)"
                        >{{ t('Remove line') }}</button>
                    </div>
                    <div class="mt-6 flex justify-between gap-3">
                        <button
                            type="button"
                            class="btn-secondary"
                            @click="form.lines.push(line())"
                        >{{ t('+ Add line') }}</button
                        ><button
                            class="btn-primary"
                            :disabled="form.processing"
                        >{{ t('Create purchase order') }}</button>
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
                </form></Modal
            ><Modal :show="!!selected" @close="selected = null"
                ><form
                    @submit.prevent="
                        receipt.post(
                            route('vendor.procurement.receive', [
                                store.slug,
                                selected.id,
                            ]),
                            { onSuccess: () => (selected = null) },
                        )
                    "
                    class="p-7"
                >
                    <h2 class="mb-6 text-xl font-semibold">{{ t('Receive') }}{{ selected?.number }}
                    </h2>
                    <div class="field">
                        <label for="receipt-ref">{{ t('Goods receipt reference') }}</label
                        ><input
                            id="receipt-ref"
                            v-model="receipt.reference"
                            required
                        />
                    </div>
                    <div
                        v-for="(l, i) in receipt.lines"
                        :key="l.id"
                        class="mt-5 flex items-center justify-between gap-4"
                    >
                        <label :for="`receive-${l.id}`" class="text-xs">{{
                            variants.find(
                                (v) =>
                                    v.id ===
                                    selected.lines[i].product_variant_id,
                            )?.sku
                        }}</label
                        ><input
                            :id="`receive-${l.id}`"
                            v-model="l.quantity"
                            type="number"
                            min="0"
                            :max="
                                selected.lines[i].quantity -
                                selected.lines[i].received
                            "
                            class="w-24"
                        />
                    </div>
                    <p
                        v-for="(error, key) in receipt.errors"
                        :key="key"
                        class="mt-3 text-xs text-red-600"
                    >
                        {{ error }}
                    </p>
                    <button
                        class="btn-primary mt-7"
                        :disabled="receipt.processing"
                    >{{ t('Confirm received goods') }}</button>
                </form></Modal
            ></WorkspaceLayout
        >
    </div>
</template>
