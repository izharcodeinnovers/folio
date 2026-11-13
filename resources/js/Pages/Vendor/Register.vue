<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed, watch } from "vue";
import { money } from "@/Composables/useMoney";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import InputError from "@/Components/InputError.vue";
const props = defineProps({
    registrationEnabled: Boolean,
    types: Array,
    themes: Array,
    selectedThemeId: Number,
    introductoryPlan: Object,
    centralDomain: String,
    existingStore: Object,
});
const page = usePage();
const form = useForm({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    store_name: "",
    slug: "",
    store_type_id: null,
    theme_id: props.selectedThemeId ?? null,
    description: "",
    phone: "",
    address: "",
});
const selected = computed(() =>
    props.types.find((type) => type.id === form.store_type_id),
);
const preselectedTheme = props.themes.find(theme => theme.id === props.selectedThemeId);
if (preselectedTheme?.store_type_ids.length === 1) {
    form.store_type_id = preselectedTheme.store_type_ids[0];
}
const compatibleThemes = computed(() => props.themes.filter(theme => theme.store_type_ids.includes(form.store_type_id)));
watch(() => form.store_type_id, () => {
    if (!form.store_type_id) return;
    if (!compatibleThemes.value.some(theme => theme.id === form.theme_id)) {
        form.theme_id = compatibleThemes.value.find(theme => theme.id === Number(selected.value?.default_theme_id))?.id ?? null;
    }
}, { immediate: true });
const progress = computed(() => [
    {
        label: "Your account",
        done:
            !!page.props.auth.user ||
            (!!form.name &&
                !!form.email &&
                form.password.length >= 6 &&
                form.password === form.password_confirmation),
    },
    {
        label: "Store address",
        done:
            !!form.store_name &&
            /^[a-z0-9]+([a-z0-9-]*[a-z0-9])?$/.test(form.slug),
    },
    { label: "Business type", done: !!form.store_type_id },
    { label: "Theme", done: !!form.theme_id },
]);
const suggestSlug = () => {
    if (!form.isDirty || !form.slug)
        form.slug = form.store_name
            .normalize("NFKD")
            .replace(/[\u0300-\u036f]/g, "")
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, "-")
            .replace(/^-|-$/g, "")
            .slice(0, 63);
};
const submit = () =>
    form.post(route("vendor.register.store"), {
        onFinish: () => form.reset("password", "password_confirmation"),
    });
</script>
<template>
    <div class="min-h-screen bg-[#f5f7f6] text-slate-900">
        <Head :title="t(&quot;Create your store&quot;)" />
        <header
            class="mx-auto flex max-w-7xl items-center justify-between px-6 py-7"
        >
            <Link
                :href="route('home')"
                class="text-3xl font-bold tracking-tight"
                >{{ t('folio') }}<span class="text-emerald-500">.</span></Link
            ><Link
                :href="route('login')"
                class="text-sm font-medium text-slate-600"
                >{{ t('Already a vendor? Sign in →') }}</Link
            >
        </header>
        <main
            class="mx-auto grid max-w-7xl gap-10 px-6 pb-16 pt-8 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20"
        >
            <aside class="lg:sticky lg:top-12 lg:self-start">
                <span
                    class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold text-emerald-800"
                    >{{ t('YOUR BUSINESS, YOUR OWN ADDRESS') }}</span
                >
                <h1
                    class="mt-7 text-4xl font-semibold leading-tight tracking-tight md:text-6xl"
                >{{ t('Make room for') }}<br /><span class="text-emerald-700"
                        >{{ t('your next chapter.') }}</span
                    >
                </h1>
                <p class="mt-6 max-w-md text-base leading-7 text-slate-500">{{ t('A dedicated store, a connected workspace, and the tools to turn your everyday ideas into something extraordinary.') }}</p>
                <div class="mt-10 rounded-3xl bg-[#142c27] p-8 text-white">
                    <Icon
                        :name="selected?.icon || 'bag'"
                        :size="34"
                        class="text-emerald-300"
                    />
                    <p
                        class="mt-6 text-xs uppercase tracking-widest text-emerald-200/60"
                    >{{ t('Your future storefront') }}</p>
                    <p class="mt-3 break-all text-xl font-medium">
                        {{ form.slug || t('your-store')
                        }}<span class="text-emerald-300"
                            >.{{ centralDomain }}</span
                        >
                    </p>
                    <p class="mt-6 text-sm text-emerald-100/60">
                        {{
                            selected?.name ||
                            t('Choose the kind of business you are building.')
                        }}
                    </p>
                </div>
            </aside>
            <section v-if="existingStore" class="panel self-start p-8">
                <h2 class="text-2xl font-semibold">{{ t('Your store is already here.') }}</h2>
                <p class="mt-4 leading-7 text-slate-500">{{ t('Each vendor owns one store. Continue to') }}{{ existingStore.name }}{{ t('to manage your business.') }}</p>
                <Link :href="route('dashboard')" class="btn-primary mt-7"
                    >{{ t('Open my dashboard →') }}</Link
                >
            </section>
            <form
                v-else
                class="panel space-y-9 p-6 md:p-9"
                @submit.prevent="submit"
            >
                <ol
                    class="grid grid-cols-4 gap-2 border-b border-slate-200 pb-6"
                    :aria-label="t(&quot;Setup progress&quot;)"
                >
                    <li
                        v-for="(step, index) in progress"
                        :key="step.label"
                        class="text-center"
                    >
                        <span
                            class="mx-auto mb-2 flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold"
                            :class="
                                step.done
                                    ? 'bg-emerald-800 text-white'
                                    : 'bg-slate-100 text-slate-600'
                            "
                            ><Icon
                                v-if="step.done"
                                name="check"
                                :size="16"
                            /><template v-else>{{ index + 1 }}</template></span
                        ><span class="text-xs font-medium text-slate-600"
                            >{{ t(step.label)
                            }}<span class="sr-only">{{
                                step.done ? t(': complete') : t(': incomplete')
                            }}</span></span
                        >
                    </li>
                </ol>
                <section v-if="!page.props.auth.user">
                    <h2 class="text-xl font-semibold">{{ t('First, a little about you') }}</h2>
                    <p class="mt-2 text-sm text-slate-500">{{ t('These details are for your vendor account.') }}</p>
                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
                        <div class="field">
                            <label for="vendor-name">{{ t('Your name') }}</label
                            ><input
                                id="vendor-name"
                                v-model="form.name"
                                autocomplete="name"
                                required
                                maxlength="120"
                            /><InputError :message="form.errors.name" />
                        </div>
                        <div class="field">
                            <label for="vendor-email">{{ t('Email address') }}</label
                            ><input
                                id="vendor-email"
                                v-model="form.email"
                                type="email"
                                autocomplete="username"
                                required
                            /><InputError :message="form.errors.email" />
                        </div>
                        <div class="field">
                            <label for="vendor-password">{{ t('Password') }}</label
                            ><input
                                id="vendor-password"
                                v-model="form.password"
                                type="password"
                                autocomplete="new-password"
                                required
                                minlength="6"
                            /><InputError :message="form.errors.password" />
                            <p class="text-xs text-slate-500">{{ t('6+ characters.') }}</p>
                        </div>
                        <div class="field">
                            <label for="vendor-confirm">{{ t('Confirm password') }}</label
                            ><input
                                id="vendor-confirm"
                                v-model="form.password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                required
                            />
                        </div>
                    </div>
                </section>
                <section>
                    <h2 class="text-xl font-semibold">{{ t('Give your store a home') }}</h2>
                    <div class="mt-6 grid gap-5">
                        <div class="field">
                            <label for="store-name">{{ t('Store name') }}</label
                            ><input
                                id="store-name"
                                v-model="form.store_name"
                                required
                                maxlength="160"
                                @blur="suggestSlug"
                            /><InputError :message="form.errors.store_name" />
                        </div>
                        <div class="field">
                            <label for="store-slug">{{ t('Your subdomain') }}</label>
                            <div class="flex items-center gap-2">
                                <input
                                    id="store-slug"
                                    v-model="form.slug"
                                    required
                                    maxlength="63"
                                    pattern="[a-z0-9]+([a-z0-9-]*[a-z0-9])?"
                                    class="min-w-0 flex-1"
                                /><span class="text-xs text-slate-500"
                                    >.{{ centralDomain }}</span
                                >
                            </div>
                            <InputError :message="form.errors.slug" />
                            <p class="text-xs text-slate-500">{{ t('Choose carefully. This address is permanent.') }}</p>
                        </div>
                    </div>
                </section>
                <fieldset>
                    <legend class="text-xl font-semibold">{{ t('What are you building?') }}</legend>
                    <p class="mt-2 text-sm text-slate-500">{{ t('Choose a store type tailored to your business.') }}</p>
                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                        <label
                            v-for="type in types"
                            :key="type.id"
                            class="relative cursor-pointer rounded-2xl border p-5 transition hover:border-emerald-400 focus-within:ring-2 focus-within:ring-emerald-500"
                            :class="
                                form.store_type_id === type.id
                                    ? 'border-emerald-600 bg-emerald-50'
                                    : 'border-slate-200'
                            "
                            ><input
                                v-model="form.store_type_id"
                                type="radio"
                                name="store-type"
                                :value="type.id"
                                required
                                class="absolute end-4 top-4 text-emerald-700 focus:ring-emerald-500"
                            /><Icon
                                :name="type.icon || 'bag'"
                                class="text-emerald-700"
                            /><span class="mt-3 block font-semibold">{{
                                type.name
                            }}</span
                            ><span
                                class="mt-2 block text-xs leading-5 text-slate-500"
                                >{{ type.description }}</span
                            ><span
                                class="mt-3 block text-xs capitalize text-emerald-700"
                                >{{
                                    Object.entries(type.features || {})
                                        .filter(([, enabled]) => enabled)
                                        .slice(0, 4)
                                        .map(([key]) => key)
                                        .join(" · ")
                                }}</span
                            ></label
                        >
                    </div>
                    <p
                        v-if="!types.length || !registrationEnabled"
                        class="mt-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-800"
                    >{{ t('Store registration is temporarily unavailable. Please check back soon.') }}</p>
                    <InputError
                        class="mt-3"
                        :message="form.errors.store_type_id"
                    />
                </fieldset>
                <fieldset>
                    <legend class="text-xl font-semibold">{{ t('Choose your storefront theme') }}</legend>
                    <p class="mt-2 text-sm text-slate-500">{{ t('Your selected theme will be published automatically when you create your store.') }}</p>
                    <p v-if="!form.store_type_id" class="mt-4 text-sm text-slate-500">{{ t('Choose a business type to see compatible themes.') }}</p>
                    <div v-else class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div v-for="theme in compatibleThemes" :key="theme.id" class="overflow-hidden rounded-2xl border" :class="form.theme_id === theme.id ? 'border-emerald-600 bg-emerald-50' : 'border-slate-200'">
                            <label class="block cursor-pointer p-4">
                                <img v-if="theme.thumbnail" :src="theme.thumbnail" :alt="theme.name" loading="lazy" class="mb-4 aspect-[8/5] w-full rounded-lg object-cover" />
                                <span class="flex items-center gap-3">
                                    <input v-model="form.theme_id" type="radio" name="theme" :value="theme.id" required class="text-emerald-700 focus:ring-emerald-500" />
                                    <span class="font-semibold">{{ theme.name }} <span class="text-xs font-normal text-slate-500">{{ theme.version }}</span></span>
                                </span>
                                <span class="mt-2 block text-xs leading-5 text-slate-500">{{ theme.description }}</span>
                            </label>
                            <a :href="theme.preview_url" target="_blank" rel="noopener noreferrer" class="mx-4 mb-4 inline-block text-sm font-semibold text-emerald-800">{{ t('Live Preview') }}</a>
                        </div>
                    </div>
                    <p v-if="form.store_type_id && !compatibleThemes.length" class="mt-4 text-sm text-amber-800">{{ t('No compatible themes are currently available. Please choose another business type or try again later.') }}</p>
                    <InputError class="mt-3" :message="form.errors.theme_id" />
                </fieldset>
                <section v-if="introductoryPlan" class="rounded-2xl bg-emerald-50 p-5">
                    <h2 class="font-semibold text-emerald-900">{{ t('Your first month of Basic is free') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-emerald-800">{{ t('Free for your first calendar month. Then :price per month; renew manually.', { price: money(introductoryPlan.amount_minor, introductoryPlan.currency) }) }}</p>
                </section>
                <p v-else class="text-sm text-amber-800">{{ t('The introductory Basic plan is temporarily unavailable. Please try again later.') }}</p>
                <InputError :message="form.errors.subscription" />
                <div class="grid gap-5">
                    <div class="field">
                        <label for="store-description"
                            >{{ t('Tell your story') }}<span class="font-normal text-slate-500"
                                >{{ t('(optional)') }}</span
                            ></label
                        ><textarea
                            id="store-description"
                            v-model="form.description"
                            rows="3"
                            maxlength="2000"
                        ></textarea
                        ><InputError :message="form.errors.description" />
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="field">
                            <label for="store-phone"
                                >{{ t('Contact phone (optional)') }}</label
                            ><input
                                id="store-phone"
                                v-model="form.phone"
                                type="tel"
                                maxlength="40"
                            /><InputError :message="form.errors.phone" />
                        </div>
                        <div class="field">
                            <label for="store-address"
                                >{{ t('Business address (optional)') }}</label
                            ><input
                                id="store-address"
                                v-model="form.address"
                                maxlength="1000"
                            /><InputError :message="form.errors.address" />
                        </div>
                    </div>
                </div>
                <button
                    class="btn-primary w-full justify-center !py-4"
                    :disabled="
                        form.processing || !types.length || !registrationEnabled || !introductoryPlan || !form.theme_id || !compatibleThemes.length
                    "
                >
                    {{
                        form.processing
                            ? t('Creating your workspace…')
                            : t('Create my store →')
                    }}
                </button>
                <p class="text-center text-xs leading-5 text-slate-500">{{ t('Your store and selected theme go live automatically. Add your products when you are ready. No automatic charge is made.') }}</p>
            </form>
        </main>
    </div>
</template>
