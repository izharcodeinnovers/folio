<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, Link, useForm } from "@inertiajs/vue3";
import GuestLayout from "@/Layouts/GuestLayout.vue";
import Icon from "@/Components/Icon.vue";
const props = defineProps({
    panel: String,
    title: String,
    postUrl: String,
    store: Object,
});
const form = useForm({ email: "", password: "", name: "", register: false });
</script>
<template>
    <GuestLayout
        :brand="store?.name"
        :store-home="store ? route('shop.home', store.slug) : undefined"
        :heading="
            store ? t('Good to see you again.') : t('A clear view of your platform.')
        "
        :description="
            store
                ? t('Keep your orders, favourites, and account details together in one place.')
                : t('Manage your stores, vendors, and subscriptions from one connected workspace.')
        "
    >
        <Head :title="title" />
        <h2 class="text-3xl font-semibold tracking-tight">
            {{ title }}
        </h2>
        <p class="mt-3 text-sm text-slate-500">
            {{
                form.register
                    ? t('Create your store account.')
                    : t('Sign in to continue.')
            }}
        </p>
        <form
            class="mt-8 space-y-5"
            @submit.prevent="
                form.post(postUrl, {
                    onFinish: () => form.reset('password'),
                })
            "
        >
            <div v-if="form.register" class="field">
                <label for="name">{{ t('Your name') }}</label
                ><input
                    id="name"
                    v-model="form.name"
                    autocomplete="name"
                    required
                />
            </div>
            <div class="field">
                <label for="email">{{ t('Email address') }}</label
                ><input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    required
                />
            </div>
            <div class="field">
                <label for="password">{{ t('Password') }}</label
                ><input
                    id="password"
                    v-model="form.password"
                    type="password"
                    :autocomplete="
                        form.register ? 'new-password' : 'current-password'
                    "
                    required
                />
            </div>
            <div
                v-for="(error, key) in form.errors"
                :key="key"
                role="alert"
                class="text-xs text-red-600"
            >
                {{ error }}
            </div>
            <button class="btn-primary w-full" :disabled="form.processing">
                {{
                    form.processing
                        ? t('Please wait…')
                        : form.register
                          ? t('Create account')
                          : t('Sign in')
                }}<Icon name="arrow" :size="16" />
            </button>
        </form>
        <Link
            v-if="panel === 'customer' && !form.register"
            :href="route('customer.forgot', store.slug)"
            class="mt-5 block text-xs text-slate-500"
            >{{ t('Forgot your password?') }}</Link
        ><button
            v-if="panel === 'customer'"
            class="mt-6 text-sm text-emerald-700"
            @click="form.register = !form.register"
        >
            {{
                form.register
                    ? t('Already have an account? Sign in')
                    : t('New here? Create an account')
            }}
        </button>
    </GuestLayout>
</template>
