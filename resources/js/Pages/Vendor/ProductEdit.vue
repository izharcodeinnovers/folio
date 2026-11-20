<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, Link, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Icon from "@/Components/Icon.vue";
import { computed } from "vue";
const props = defineProps({
    store: Object,
    product: Object,
    categories: Array,
});
const variant = () => ({
    name: "Default",
    sku: "",
    price_minor: 0,
    weight_grams: null,
    initial_stock: 0,
    reorder_point: 5,
    active: true,
});
const existingVariants = props.product?.variants || [];
const selectedType = props.product?.type === "physical"
    ? (existingVariants.length ? "configurable" : "simple")
    : props.product?.type === "digital" && !existingVariants.length
      ? "downloadable"
      : props.product?.type || "";
const firstVariant = existingVariants.find((item) => item.active) || existingVariants[0];
const form = useForm({
    name: props.product?.name || "",
    slug: props.product?.slug || "",
    description: props.product?.description || "",
    category_ids: props.product?.categories?.map((category) => category.id) || [],
    type: selectedType,
    status: props.product?.status === "published" ? "published" : "draft",
    sku: props.product?.sku || firstVariant?.sku || "",
    price_minor: props.product?.price_minor ?? firstVariant?.price_minor ?? 0,
    weight_grams: props.product?.weight_grams ?? firstVariant?.weight_grams ?? null,
    initial_stock: 0,
    reorder_point: props.product?.reorder_point ?? firstVariant?.reorder_point ?? 5,
    featured: props.product?.featured || false,
    seo_title: props.product?.seo_title || "",
    seo_description: props.product?.seo_description || "",
    image: null,
    digital_file: null,
    variants: existingVariants.map((v) => ({ ...v, active: !!v.active, initial_stock: 0 })),
});
const hasVariants = computed(() => ["configurable", "physical", "digital"].includes(form.type));
const isPhysical = computed(() => ["simple", "configurable", "physical"].includes(form.type));
const isDigital = computed(() => ["downloadable", "digital"].includes(form.type));
const categoryTree = computed(() => {
    const categoriesByParent = new Map();
    const categoryIds = new Set(props.categories.map((category) => category.id));
    const visited = new Set();

    for (const category of props.categories) {
        const parentId = categoryIds.has(category.parent_id)
            ? category.parent_id
            : null;
        if (!categoriesByParent.has(parentId)) categoriesByParent.set(parentId, []);
        categoriesByParent.get(parentId).push(category);
    }

    const rows = [];
    function appendChildren(parentId, depth) {
        for (const category of categoriesByParent.get(parentId) || []) {
            if (visited.has(category.id)) continue;
            visited.add(category.id);
            rows.push({ ...category, depth });
            appendChildren(category.id, depth + 1);
        }
    }
    appendChildren(null, 0);
    for (const category of props.categories) {
        if (!visited.has(category.id)) {
            rows.push({ ...category, depth: 0 });
            visited.add(category.id);
            appendChildren(category.id, 1);
        }
    }
    return rows;
});
function submit() {
    form.transform((data) => {
        const payload = { ...data };
        if (hasVariants.value) {
            for (const field of ["sku", "price_minor", "weight_grams", "initial_stock", "reorder_point"]) delete payload[field];
        } else {
            delete payload.variants;
            if (props.product?.type === "simple") delete payload.initial_stock;
            if (!isPhysical.value) {
                for (const field of ["weight_grams", "initial_stock", "reorder_point"]) delete payload[field];
            }
        }
        if (!isDigital.value) delete payload.digital_file;
        return payload;
    });
    form.post(
        props.product
            ? route("vendor.products.update", [
                  props.store.slug,
                  props.product.id,
              ])
            : route("vendor.products.store", props.store.slug),
        { forceFormData: true },
    );
}
function selectType() {
    if (hasVariants.value && !form.variants.length) form.variants = [variant()];
    form.clearErrors();
}
function slugify() {
    if (!props.product)
        form.slug = form.name
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, "-")
            .replace(/^-|-$/g, "");
}
</script>
<template>
    <div>
        <Head
            :title="product ? t('Edit product') : t('New product')"
        /><WorkspaceLayout
            :store="store"
            :title="product ? t('Edit product') : t('Add product')"
            :description="t(&quot;Manage product information, pricing, variants, and availability.&quot;)"
            ><template #actions
                ><Link
                    :href="route('vendor.products.index', store.slug)"
                    class="btn-secondary"
                    >{{ t('Back to products') }}</Link
                ></template
            >
            <form
                @submit.prevent="submit"
                class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_300px]"
            >
                <div class="space-y-6">
                    <section v-if="!product" class="panel p-6">
                        <h2 class="mb-5 text-sm font-semibold">{{ t('Product type') }}</h2>
                        <div class="field">
                            <label for="product-type">{{ t('Choose a product type') }}</label>
                            <select id="product-type" v-model="form.type" required @change="selectType">
                                <option value="" disabled>{{ t('Select product type') }}</option>
                                <option value="simple">{{ t('Simple Product') }}</option>
                                <option value="configurable">{{ t('Configurable Product') }}</option>
                                <option value="downloadable">{{ t('Downloadable Product') }}</option>
                                <option value="virtual">{{ t('Virtual Product') }}</option>
                                <option v-if="product?.type === 'digital' && existingVariants.length" value="digital">{{ t('Digital Product with Variants') }}</option>
                            </select>
                        </div>
                        <p v-if="form.errors.type" class="mt-2 text-sm text-red-600">{{ form.errors.type }}</p>
                    </section>
                    <section class="panel p-6">
                        <h2 class="mb-6 text-sm font-semibold">{{ t('Product details') }}</h2>
                        <div class="grid gap-5">
                            <div class="field">
                                <label for="name">{{ t('Product name') }}</label
                                ><input
                                    id="name"
                                    v-model="form.name"
                                    required
                                    @input="slugify"
                                />
                            </div>
                            <div class="field">
                                <label for="slug">{{ t('URL slug') }}</label
                                ><input
                                    id="slug"
                                    v-model="form.slug"
                                    required
                                />
                            </div>
                            <div class="field">
                                <label for="description">{{ t('Description') }}</label
                                ><textarea
                                    id="description"
                                    v-model="form.description"
                                    rows="6"
                                    :placeholder="t(&quot;What makes this product special?&quot;)"
                                ></textarea>
                            </div>
                        </div>
                    </section>
                    <section v-if="form.type && !hasVariants" class="panel p-6">
                        <h2 class="mb-5 text-sm font-semibold">{{ t('Pricing and availability') }}</h2>
                        <p class="mb-5 text-xs leading-5 text-slate-500">{{ t('Prices use minor units:') }}{{ store.currency_exponent === 0 ? '1 = 1 ' + store.currency : 10 ** store.currency_exponent + ' = 1 ' + store.currency }}</p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="field">
                                <label for="product-sku">{{ t('SKU') }}</label>
                                <input id="product-sku" v-model="form.sku" required maxlength="120" />
                                <p v-if="form.errors.sku" class="text-sm text-red-600">{{ form.errors.sku }}</p>
                            </div>
                            <div class="field">
                                <label for="product-price">{{ t('Price (minor units)') }}</label>
                                <input id="product-price" v-model="form.price_minor" type="number" min="0" required />
                                <p v-if="form.errors.price_minor" class="text-sm text-red-600">{{ form.errors.price_minor }}</p>
                            </div>
                            <template v-if="isPhysical">
                                <div class="field">
                                    <label for="product-weight">{{ t('Weight (grams)') }}</label>
                                    <input id="product-weight" v-model="form.weight_grams" type="number" min="1" />
                                    <p v-if="form.errors.weight_grams" class="text-sm text-red-600">{{ form.errors.weight_grams }}</p>
                                </div>
                                <div v-if="!product || (product.type !== 'simple' && !existingVariants.length)" class="field">
                                    <label for="product-stock">{{ t('Opening stock') }}</label>
                                    <input id="product-stock" v-model="form.initial_stock" type="number" min="0" />
                                    <p v-if="form.errors.initial_stock" class="text-sm text-red-600">{{ form.errors.initial_stock }}</p>
                                </div>
                                <div v-else-if="product.type === 'simple'" class="text-sm text-slate-500">{{ product.on_hand - product.reserved }} {{ t('units available') }}</div>
                                <div v-else class="text-sm text-slate-500">{{ existingVariants.filter((item) => item.active).reduce((total, item) => total + item.on_hand, 0) }} {{ t('units move from active variants') }}</div>
                                <div class="field">
                                    <label for="product-reorder">{{ t('Reorder point') }}</label>
                                    <input id="product-reorder" v-model="form.reorder_point" type="number" min="0" />
                                    <p v-if="form.errors.reorder_point" class="text-sm text-red-600">{{ form.errors.reorder_point }}</p>
                                </div>
                            </template>
                        </div>
                    </section>
                    <section v-if="hasVariants" class="panel p-6">
                        <div class="mb-6 flex items-center justify-between">
                            <h2 class="text-sm font-semibold">{{ t('Variants, pricing & inventory') }}</h2>
                            <button
                                type="button"
                                class="text-xs font-semibold text-emerald-700"
                                @click="form.variants.push(variant())"
                            >{{ t('+ Add variant') }}</button>
                        </div>
                        <p class="mb-5 text-xs leading-5 text-slate-500">{{ t('Prices use minor units:') }}{{
                                store.currency_exponent === 0
                                    ? "1 = 1 " + store.currency
                                    : 10 ** store.currency_exponent +
                                      " = 1 " +
                                      store.currency
                            }}{{ t('. Adjust existing stock in Inventory to preserve its history.') }}</p>
                        <p v-if="product?.type === 'simple' && product.on_hand > 0" class="mb-5 text-xs leading-5 text-slate-500">{{ t('Allocate all existing stock across variant stock fields:') }} {{ product.on_hand }}</p>
                        <div
                            v-for="(v, i) in form.variants"
                            :key="i"
                            class="mb-5 rounded-xl border border-slate-200 bg-slate-50/50 p-4"
                        >
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <p class="text-xs font-semibold">{{ t('Variant') }}{{ i + 1 }}
                                </p>
                                <div class="flex items-center gap-3">
                                    <span class="text-xs font-medium" :class="v.active ? 'text-emerald-700' : 'text-slate-500'">{{ v.active ? t('Active') : t('Inactive') }}</span>
                                    <button
                                        type="button"
                                        role="switch"
                                        :aria-checked="v.active"
                                        :aria-label="`${t('Variant')} ${i + 1} ${t('Visibility')}`"
                                        class="relative h-6 w-11 shrink-0 rounded-full transition-colors"
                                        :class="v.active ? 'bg-emerald-700' : 'bg-slate-300'"
                                        @click="v.active = !v.active"
                                    ><span class="absolute start-1 top-1 h-4 w-4 rounded-full bg-white shadow-sm transition-transform" :class="v.active ? 'translate-x-5 rtl:-translate-x-5' : ''"></span></button>
                                    <button
                                        v-if="form.variants.length > 1"
                                        type="button"
                                        class="text-xs text-red-700"
                                        @click="form.variants.splice(i, 1)"
                                    >{{ t('Remove') }}</button>
                                </div>
                            </div>
                            <div class="grid gap-4 sm:grid-cols-3">
                                <div
                                    v-for="field in [
                                        'name',
                                        'sku',
                                        'price_minor',
                                        'weight_grams',
                                        'reorder_point',
                                    ]"
                                    :key="field"
                                    class="field"
                                >
                                    <label :for="`v${i}-${field}`">{{
                                        field.replaceAll("_", " ")
                                    }}</label
                                    ><input
                                        :id="`v${i}-${field}`"
                                        v-model="v[field]"
                                        :type="
                                            ['name', 'sku'].includes(field)
                                                ? 'text'
                                                : 'number'
                                        "
                                        :min="field === 'weight_grams' ? 1 : 0"
                                        :required="['name', 'sku', 'price_minor', 'reorder_point'].includes(field)"
                                    />
                                    <p v-if="form.errors[`variants.${i}.${field}`]" class="text-sm text-red-600">{{ form.errors[`variants.${i}.${field}`] }}</p>
                                </div>
                                <div v-if="!v.id || (product?.type === 'simple' && hasVariants)" class="field">
                                    <label :for="`v${i}-stock`"
                                        >{{ product?.type === 'simple' ? t('Stock to move') : t('Opening stock') }}</label
                                    ><input
                                        :id="`v${i}-stock`"
                                        v-model="v.initial_stock"
                                        type="number"
                                        min="0"
                                    />
                                </div>
                                <div
                                    v-else
                                    class="flex items-end text-xs text-slate-500"
                                >
                                    {{ v.on_hand - v.reserved }}{{ t('units available') }}</div>
                            </div>
                        </div>
                        <p v-if="form.errors.variants" class="text-sm text-red-600">{{ form.errors.variants }}</p>
                    </section>
                    <section class="panel p-6">
                        <h2 class="mb-5 text-sm font-semibold">{{ t('Search engine appearance') }}</h2>
                        <div class="grid gap-4">
                            <div class="field">
                                <label for="seo-title">{{ t('SEO title') }}</label
                                ><input
                                    id="seo-title"
                                    v-model="form.seo_title"
                                />
                            </div>
                            <div class="field">
                                <label for="seo-description"
                                    >{{ t('SEO description') }}</label
                                ><textarea
                                    id="seo-description"
                                    v-model="form.seo_description"
                                    rows="3"
                                ></textarea>
                            </div>
                        </div>
                    </section>
                </div>
                <div class="space-y-6">
                    <section class="panel p-6">
                        <h2 class="mb-5 text-sm font-semibold">{{ t('Organization') }}</h2>
                        <div class="space-y-5">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <p id="product-status-label" class="text-sm font-medium text-slate-700">{{ t('Status') }}</p>
                                    <p id="product-status-value" class="mt-1 text-sm text-slate-500">{{ form.status === 'published' ? t('Active') : t('Inactive') }}</p>
                                </div>
                                <button
                                    type="button"
                                    role="switch"
                                    :aria-checked="form.status === 'published'"
                                    aria-labelledby="product-status-label"
                                    aria-describedby="product-status-value"
                                    class="relative h-7 w-12 shrink-0 rounded-full transition-colors"
                                    :class="form.status === 'published' ? 'bg-emerald-700' : 'bg-slate-300'"
                                    @click="form.status = form.status === 'published' ? 'draft' : 'published'"
                                >
                                    <span
                                        class="absolute start-1 top-1 h-5 w-5 rounded-full bg-white shadow-sm transition-transform"
                                        :class="form.status === 'published' ? 'translate-x-5 rtl:-translate-x-5' : ''"
                                    ></span>
                                </button>
                            </div>
                            <fieldset class="field">
                                <legend>{{ t('Categories') }}</legend>
                                <div class="max-h-72 space-y-1 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-2">
                                    <label
                                        v-for="category in categoryTree"
                                        :key="category.id"
                                        class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-2 text-sm hover:bg-white"
                                        :style="{ paddingInlineStart: `${category.depth * 20 + 8}px` }"
                                    >
                                        <input
                                            v-model="form.category_ids"
                                            type="checkbox"
                                            :value="category.id"
                                            class="h-4 !w-4 shrink-0 rounded border-slate-300 text-emerald-700"
                                        />
                                        <span>{{ category.name }}</span>
                                    </label>
                                    <p v-if="!categoryTree.length" class="px-2 py-3 text-sm text-slate-500">{{ t('Uncategorized') }}</p>
                                </div>
                                <p v-if="form.errors.category_ids" class="text-sm text-red-600">{{ form.errors.category_ids }}</p>
                                <p v-if="form.errors['category_ids.0']" class="text-sm text-red-600">{{ form.errors['category_ids.0'] }}</p>
                            </fieldset>
                            <label class="flex items-center gap-2 text-xs"
                                ><input
                                    v-model="form.featured"
                                    type="checkbox"
                                    class="h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-700"
                                />{{ t('Feature this product') }}</label
                            >
                        </div>
                    </section>
                    <section class="panel p-6">
                        <h2 class="mb-5 text-sm font-semibold">{{ t('Product media') }}</h2>
                        <img
                            v-if="product?.image_path"
                            :src="`/storage/${product.image_path}`"
                            alt="Current product image"
                            class="mb-4 aspect-square rounded-xl object-cover"
                        /><label
                            for="image"
                            class="mb-3 block text-xs text-slate-500"
                            >{{ t('Cover image · JPEG, PNG, WebP') }}</label
                        ><input
                            id="image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="w-full text-xs"
                            @change="form.image = $event.target.files[0]"
                        />
                        <div v-if="isDigital" class="mt-6">
                            <label
                                for="digital"
                                class="mb-3 block text-xs text-slate-500"
                                >{{ t('Private download · PDF, ZIP, EPUB, MP3, MP4') }}</label
                            ><input
                                id="digital"
                                type="file"
                                accept=".pdf,.zip,.epub,.mp3,.mp4"
                                :required="form.status === 'published' && !product?.digital_path"
                                class="w-full text-xs"
                                @change="
                                    form.digital_file = $event.target.files[0]
                                "
                            />
                            <p v-if="form.errors.digital_file" class="mt-2 text-sm text-red-600">{{ form.errors.digital_file }}</p>
                        </div>
                    </section>
                    <button
                        class="btn-primary w-full"
                        :disabled="form.processing"
                    >
                        <Icon name="check" :size="16" />{{
                            form.processing ? t('Saving…') : t('Save product')
                        }}
                    </button>
                </div>
            </form></WorkspaceLayout
        >
    </div>
</template>
