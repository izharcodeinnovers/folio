<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import Icon from "@/Components/Icon.vue";
import { useStorePresentation } from "@/Composables/useStorePresentation";
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import StatusBadge from "@/Components/StatusBadge.vue";
const props = defineProps({ store: Object, domains: Array });
const form = useForm({
    name: props.store.name,
    slug: props.store.slug,
    status: props.store.status,
    currency: props.store.currency,
    locale: props.store.locale,
    timezone: props.store.timezone,
    theme: props.store.theme,
    settings: {
        tagline: "",
        about: "",
        support_email: "",
        phone: "",
        address: "",
        accent: "#059669",
        guest_checkout: true,
        minimum_order_minor: 0,
        return_days: 30,
        payment_methods: ["offline", "cod"],
        payment_instructions: "",
        ...props.store.settings,
    },
});
const { presentation } = useStorePresentation(() => ({
    ...props.store,
    theme: form.theme,
    settings: form.settings,
}));
const domain = useForm({ host: "" });
</script>
<template>
    <div>
        <Head :title="t(&quot;Store settings&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;Store settings&quot;)"
            :description="t(&quot;Shape your brand, your experience, and the way you do business.&quot;)"
            ><form
                @submit.prevent="
                    form.patch(route('vendor.settings.update', store.slug))
                "
                class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]"
            >
                <div class="space-y-6">
                    <section class="panel p-6">
                        <h2 class="mb-6 text-sm font-semibold">{{ t('Store identity') }}</h2>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div
                                v-for="key in [
                                    'name',
                                    'slug',
                                    'currency',
                                    'locale',
                                    'timezone',
                                ]"
                                :key="key"
                                class="field"
                            >
                                <label :for="key" class="capitalize">{{
                                    key
                                }}</label
                                ><input
                                    :id="key"
                                    v-model="form[key]"
                                    :readonly="key === 'slug'"
                                    required
                                />
                            </div>
                            <div class="field sm:col-span-2">
                                <label for="tagline">{{ t('Tagline') }}</label
                                ><input
                                    id="tagline"
                                    v-model="form.settings.tagline"
                                />
                            </div>
                            <div class="field sm:col-span-2">
                                <label for="about">{{ t('About your brand') }}</label
                                ><textarea
                                    id="about"
                                    v-model="form.settings.about"
                                    rows="4"
                                ></textarea>
                            </div>
                        </div>
                    </section>
                    <section class="panel p-6">
                        <h2 class="mb-6 text-sm font-semibold">{{ t('Business & contact details') }}</h2>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div
                                v-for="key in [
                                    'support_email',
                                    'phone',
                                    'address',
                                ]"
                                :key="key"
                                class="field"
                            >
                                <label :for="key" class="capitalize">{{
                                    key.replaceAll("_", " ")
                                }}</label
                                ><input
                                    :id="key"
                                    v-model="form.settings[key]"
                                />
                            </div>
                        </div>
                    </section>
                    <section class="panel p-6">
                        <h2 class="mb-6 text-sm font-semibold">{{ t('Checkout & payments') }}</h2>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="field">
                                <label for="minimum"
                                    >{{ t('Minimum order (minor units)') }}</label
                                ><input
                                    id="minimum"
                                    v-model="form.settings.minimum_order_minor"
                                    type="number"
                                    min="0"
                                />
                            </div>
                            <div class="field">
                                <label for="return-days"
                                    >{{ t('Return window (days after payment)') }}</label
                                ><input
                                    id="return-days"
                                    v-model="form.settings.return_days"
                                    type="number"
                                    min="0"
                                />
                            </div>
                            <label class="flex items-center gap-2 text-xs"
                                ><input
                                    v-model="form.settings.guest_checkout"
                                    type="checkbox"
                                />{{ t('Allow guest checkout') }}</label
                            >
                            <div class="space-y-3">
                                <label
                                    v-for="method in ['offline', 'cod']"
                                    :key="method"
                                    class="flex items-center gap-2 text-xs"
                                    ><input
                                        v-model="form.settings.payment_methods"
                                        type="checkbox"
                                        :value="method"
                                    />{{
                                        method === "offline"
                                            ? t('Bank transfer / manual payment')
                                            : t('Cash on delivery')
                                    }}</label
                                >
                            </div>
                            <div class="field sm:col-span-2">
                                <label for="payment-instructions"
                                    >{{ t('Bank transfer instructions') }}</label
                                ><textarea
                                    id="payment-instructions"
                                    v-model="form.settings.payment_instructions"
                                    rows="4"
                                    :placeholder="t(&quot;Account details and instructions shown to customers&quot;)"
                                ></textarea>
                            </div>
                        </div>
                    </section>
                </div>
                <div class="space-y-6">
                    <section class="panel p-5">
                        <h2 class="mb-4 text-sm font-semibold">{{ t('Brand preview') }}</h2>
                        <div
                            class="overflow-hidden rounded-xl border border-slate-200"
                            :style="{
                                '--preview-brand': presentation.brand,
                                '--preview-wash': presentation.wash,
                            }"
                        >
                            <div
                                :style="{ color: presentation.brandInk }"
                                class="bg-[var(--preview-brand)] px-4 py-2 text-center text-[11px] text-white"
                            >
                                {{ form.settings.tagline || form.name }}
                            </div>
                            <div class="bg-[var(--preview-wash)] p-5">
                                <Icon
                                    :name="presentation.icon"
                                    class="mb-6 text-[var(--preview-brand)]"
                                />
                                <p
                                    class="break-words text-xl font-semibold tracking-tight"
                                >
                                    {{ form.name }}
                                </p>
                                <p
                                    class="mt-3 text-xs leading-6 text-slate-600"
                                >
                                    {{
                                        form.settings.about ||
                                        t('Your brand story will appear here.')
                                    }}
                                </p>
                            </div>
                        </div>
                        <p class="mt-3 text-xs leading-5 text-slate-500">{{ t('Preview your changes before saving.') }}</p>
                    </section>
                    <section class="panel p-6">
                        <h2 class="mb-5 text-sm font-semibold">{{ t('Store visibility') }}</h2>
                        <div class="field">
                            <label for="status">{{ t('Status') }}</label
                            ><select id="status" v-model="form.status">
                                <option
                                    v-for="s in [
                                        'draft',
                                        'published',
                                        'maintenance',
                                    ]"
                                    :key="s"
                                >
                                    {{ s }}
                                </option>
                            </select>
                        </div>
                        <p class="mt-4 text-xs leading-6 text-slate-500">{{ t('Publishing requires an active plan or trial and at least one published product.') }}</p>
                    </section>
                    <section class="panel p-6">
                        <h2 class="text-sm font-semibold">{{ t('Storefront design') }}</h2>
                        <p class="mt-2 text-sm text-slate-600">{{ t('Colors, logo, pages and layouts are edited and published from Themes.') }}</p>
                        <Link :href="route('vendor.themes.index', store.slug)" class="btn-secondary mt-4 inline-flex">{{ t('Open Themes') }}</Link>
                    </section>
                    <button
                        class="btn-primary w-full"
                        :disabled="form.processing"
                    >
                        {{
                            form.processing ? t('Saving…') : t('Save store settings')
                        }}
                    </button>
                </div>
            </form>
            <section class="panel mt-6 p-6">
                <h2 class="mb-3 text-sm font-semibold">{{ t('Custom domain ownership') }}</h2>
                <p class="mb-5 text-xs text-slate-500">{{ t('Verify your domain with a DNS TXT record. Activation also requires hosting and a valid TLS certificate.') }}</p>
                <form
                    class="flex flex-wrap gap-3"
                    @submit.prevent="
                        domain.post(route('vendor.domains.store', store.slug), {
                            onSuccess: () => domain.reset(),
                        })
                    "
                >
                    <input
                        v-model="domain.host"
                        :placeholder="t(&quot;shop.yourbrand.com&quot;)"
                        :aria-label="t(&quot;Custom domain&quot;)"
                        required
                    /><button
                        class="btn-secondary"
                        :disabled="domain.processing"
                    >{{ t('Add domain') }}</button>
                </form>
                <div
                    v-for="d in domains"
                    :key="d.id"
                    class="mt-5 rounded-xl border border-slate-200 p-4"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <strong class="text-xs">{{ d.host }}</strong
                        ><StatusBadge :value="d.status" />
                    </div>
                    <p class="mt-3 break-all text-xs text-slate-500">{{ t('TXT _commerce.') }}{{ d.host }} → {{ d.verification_token }}
                    </p>
                    <button
                        class="btn-secondary mt-4"
                        @click="
                            router.post(
                                route('vendor.domains.verify', [
                                    store.slug,
                                    d.id,
                                ]),
                            )
                        "
                    >{{ t('Check DNS proof') }}</button>
                </div>
            </section></WorkspaceLayout
        >
    </div>
</template>
