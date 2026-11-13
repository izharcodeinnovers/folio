<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, Link, useForm } from "@inertiajs/vue3";
import StorefrontLayout from "@/Layouts/StorefrontLayout.vue";
defineProps({ store: Object, token: String });
const form = useForm({ email: "", password: "", password_confirmation: "" });
</script>
<template>
    <div>
        <Head :title="t(&quot;Account recovery&quot;)" /><StorefrontLayout :store="store"
            ><div class="panel mx-auto my-10 max-w-md px-6 py-10 sm:px-8">
                <h1 class="text-3xl font-medium tracking-tight">
                    {{ token ? t('A fresh start.') : t('Let’s get you back in.') }}
                </h1>
                <p class="mt-5 text-sm leading-7 text-slate-500">
                    {{
                        token
                            ? t('Choose a new password for this store account.')
                            : t('Enter the email address for your store account. We’ll send a secure recovery link.')
                    }}
                </p>
                <form
                    class="mt-8 space-y-5"
                    @submit.prevent="
                        form.post(
                            token
                                ? route('customer.reset.store', [
                                      store.slug,
                                      token,
                                  ])
                                : route('customer.forgot.store', store.slug),
                        )
                    "
                >
                    <div v-if="!token" class="field">
                        <label for="email">{{ t('Email address') }}</label
                        ><input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            autocomplete="email"
                        />
                    </div>
                    <template v-else
                        ><div class="field">
                            <label for="password">{{ t('New password') }}</label
                            ><input
                                id="password"
                                v-model="form.password"
                                type="password"
                                autocomplete="new-password"
                                required
                            />
                        </div>
                        <div class="field">
                            <label for="confirmation">{{ t('Confirm password') }}</label
                            ><input
                                id="confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                required
                            /></div></template
                    ><button
                        class="btn-primary w-full"
                        :disabled="form.processing"
                    >
                        {{ token ? t('Reset password') : t('Send recovery link') }}
                    </button>
                </form>
                <Link
                    :href="route('customer.login', store.slug)"
                    class="mt-7 block text-center text-xs text-slate-500"
                    >{{ t('Back to sign in') }}</Link
                >
            </div></StorefrontLayout
        >
    </div>
</template>
