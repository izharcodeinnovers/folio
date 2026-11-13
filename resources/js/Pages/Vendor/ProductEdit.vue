<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, Link, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import Icon from "@/Components/Icon.vue";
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
});
const form = useForm({
    name: props.product?.name || "",
    slug: props.product?.slug || "",
    description: props.product?.description || "",
    category_id: props.product?.category_id || "",
    type: props.product?.type || "physical",
    status: props.product?.status || "draft",
    featured: props.product?.featured || false,
    seo_title: props.product?.seo_title || "",
    seo_description: props.product?.seo_description || "",
    image: null,
    digital_file: null,
    variants: props.product?.variants
        .filter((v) => v.active)
        .map((v) => ({ ...v, initial_stock: 0 })) || [variant()],
});
function submit() {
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
                    <section class="panel p-6">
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
                        <div
                            v-for="(v, i) in form.variants"
                            :key="i"
                            class="mb-5 rounded-xl border border-slate-200 bg-slate-50/50 p-4"
                        >
                            <div class="mb-4 flex justify-between">
                                <p class="text-xs font-semibold">{{ t('Variant') }}{{ i + 1 }}
                                </p>
                                <button
                                    v-if="form.variants.length > 1"
                                    type="button"
                                    class="text-xs text-red-700"
                                    @click="form.variants.splice(i, 1)"
                                >{{ t('Remove') }}</button>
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
                                        :min="0"
                                    />
                                </div>
                                <div v-if="!v.id" class="field">
                                    <label :for="`v${i}-stock`"
                                        >{{ t('Opening stock') }}</label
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
                            <div class="field">
                                <label for="status">{{ t('Status') }}</label
                                ><select id="status" v-model="form.status">
                                    <option>{{ t('draft') }}</option>
                                    <option>{{ t('published') }}</option>
                                    <option>{{ t('archived') }}</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="category">{{ t('Category') }}</label
                                ><select
                                    id="category"
                                    v-model="form.category_id"
                                >
                                    <option value="">{{ t('Uncategorized') }}</option>
                                    <option
                                        v-for="c in categories"
                                        :key="c.id"
                                        :value="c.id"
                                    >
                                        {{ c.name }}
                                    </option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="type">{{ t('Product type') }}</label
                                ><select id="type" v-model="form.type">
                                    <option>{{ t('physical') }}</option>
                                    <option>{{ t('digital') }}</option>
                                </select>
                            </div>
                            <label class="flex items-center gap-2 text-xs"
                                ><input
                                    v-model="form.featured"
                                    type="checkbox"
                                    class="rounded text-emerald-700"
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
                        <div v-if="form.type === 'digital'" class="mt-6">
                            <label
                                for="digital"
                                class="mb-3 block text-xs text-slate-500"
                                >{{ t('Private download · PDF, ZIP, EPUB, MP3, MP4') }}</label
                            ><input
                                id="digital"
                                type="file"
                                class="w-full text-xs"
                                @change="
                                    form.digital_file = $event.target.files[0]
                                "
                            />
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
