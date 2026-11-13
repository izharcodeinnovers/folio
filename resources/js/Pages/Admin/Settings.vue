<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, useForm } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import InputError from "@/Components/InputError.vue";
const props = defineProps({ settings: Object });
const currencies = ["USD", "EUR", "GBP", "INR", "JPY", "KWD", "CAD", "AUD", "AED"];
const form = useForm({
    exchange_rates: { USD: "1", ...props.settings.exchange_rates },
    brand_name: props.settings.brand_name,
    support_email: props.settings.support_email,
    vendor_registration_enabled: props.settings.vendor_registration_enabled,
    notifications_enabled: props.settings.notifications_enabled,
    email_verification_enabled:
        props.settings.email_verification_enabled ?? true,
});
</script>
<template>
    <div>
        <Head :title="t(&quot;Platform settings&quot;)" /><WorkspaceLayout
            platform
            :title="t(&quot;Platform settings&quot;)"
            :description="t(&quot;Manage your public identity, registration availability, and scheduled email delivery.&quot;)"
            ><form
                class="panel max-w-3xl space-y-7 p-6 md:p-9"
                @submit.prevent="form.transform(data => ({ ...data, exchange_rates: Object.fromEntries(Object.entries(data.exchange_rates).filter(([, value]) => value !== '' && value != null)) })).patch(route('admin.settings.update'))"
            >
                <div class="field">
                    <label for="platform-name">{{ t('Business name') }}</label
                    ><input
                        id="platform-name"
                        v-model="form.brand_name"
                        required
                        maxlength="120"
                    /><InputError :message="form.errors.brand_name" />
                </div>
                <div class="field">
                    <label for="platform-email">{{ t('Support email') }}</label
                    ><input
                        id="platform-email"
                        v-model="form.support_email"
                        type="email"
                        required
                        maxlength="255"
                    /><InputError :message="form.errors.support_email" />
                </div>
                <section class="rounded-xl border border-slate-200 p-5">
                    <h2 class="font-semibold">{{ t('Display exchange rates') }}</h2>
                    <p class="mt-2 text-sm text-slate-500">{{ t('Units per US dollar. Leave a rate empty to disable that display currency. Payments keep their original currency.') }}</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div v-for="currency in currencies" :key="currency" class="field">
                            <label :for="`rate-${currency}`">{{ currency }}</label>
                            <input :id="`rate-${currency}`" v-model="form.exchange_rates[currency]" type="text" inputmode="decimal" dir="ltr" :readonly="currency === 'USD'" />
                            <InputError :message="form.errors[`exchange_rates.${currency}`]" />
                        </div>
                    </div>
                    <InputError :message="form.errors.exchange_rates" />
                </section>
                <section class="rounded-xl border border-slate-200 p-5">
                    <div class="flex items-start justify-between gap-5">
                        <div>
                            <h2 id="verification-label" class="font-semibold">{{ t('Email verification') }}</h2>
                            <p
                                id="verification-help"
                                class="mt-2 text-sm leading-6 text-slate-500"
                            >{{ t('Send verification emails after registration and require verification for protected features. Disabling this allows unverified accounts to use those features without changing their verification status.') }}</p>
                        </div>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.email_verification_enabled"
                            aria-labelledby="verification-label"
                            aria-describedby="verification-help"
                            class="relative h-7 w-12 shrink-0 rounded-full transition-colors"
                            :class="
                                form.email_verification_enabled
                                    ? 'bg-emerald-700'
                                    : 'bg-slate-300'
                            "
                            @click="
                                form.email_verification_enabled =
                                    !form.email_verification_enabled
                            "
                        >
                            <span
                                class="absolute start-1 top-1 h-5 w-5 rounded-full bg-white shadow-sm transition-transform"
                                :class="
                                    form.email_verification_enabled
                                        ? 'translate-x-5'
                                        : ''
                                "
                            ></span>
                        </button>
                    </div>
                    <p class="mt-3 text-xs font-semibold text-slate-600">
                        {{
                            form.email_verification_enabled
                                ? t('Enabled')
                                : t('Disabled')
                        }}{{ t('· Save settings to apply') }}</p>
                    <InputError
                        :message="form.errors.email_verification_enabled"
                    />
                </section>
                <label
                    class="flex cursor-pointer items-start gap-4 rounded-xl border border-slate-200 p-5"
                    ><input
                        v-model="form.vendor_registration_enabled"
                        type="checkbox"
                        class="mt-1 rounded text-emerald-700"
                    /><span
                        ><span class="block font-semibold"
                            >{{ t('Welcome new vendors') }}</span
                        ><span
                            class="mt-2 block text-sm leading-6 text-slate-500"
                            >{{ t('Allow new store registrations. Existing vendors can continue managing their stores when registration is closed.') }}</span
                        ></span
                    ></label
                ><label
                    class="flex cursor-pointer items-start gap-4 rounded-xl border border-slate-200 p-5"
                    ><input
                        v-model="form.notifications_enabled"
                        type="checkbox"
                        class="mt-1 rounded text-emerald-700"
                    /><span
                        ><span class="block font-semibold"
                            >{{ t('Deliver scheduled email') }}</span
                        ><span
                            class="mt-2 block text-sm leading-6 text-slate-500"
                            >{{ t('Send queued commerce notifications and marketing email. Pausing retains pending messages; account recovery remains available. Verification is controlled separately above.') }}</span
                        ></span
                    ></label
                ><button class="btn-primary" :disabled="form.processing">
                    {{ form.processing ? t('Saving…') : t('Save settings') }}
                </button>
            </form></WorkspaceLayout
        >
    </div>
</template>
