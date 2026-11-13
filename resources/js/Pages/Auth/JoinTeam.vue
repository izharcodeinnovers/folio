<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { Head, Link, useForm } from "@inertiajs/vue3";
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
const props = defineProps({
    token: String,
    email: String,
    existingAccount: Boolean,
});
const form = useForm({
    name: "",
    email: props.email,
    password: "",
    password_confirmation: "",
});
</script>
<template>
    <GuestLayout
        ><Head :title="t(&quot;Join your team&quot;)" />
        <h1 class="text-2xl font-semibold">{{ t('A place on the team.') }}</h1>
        <p class="mt-4 text-sm leading-6 text-slate-500">{{ t('You have been invited as') }}{{ email }}{{ t('. Your staff account accesses the assigned store without creating another store.') }}</p>
        <Link
            v-if="existingAccount"
            :href="route('login')"
            class="btn-primary mt-6"
            >{{ t('Sign in to accept →') }}</Link
        >
        <form
            v-else
            class="mt-6 space-y-5"
            @submit.prevent="
                form.post(route('invitations.join.store', token), {
                    onFinish: () =>
                        form.reset('password', 'password_confirmation'),
                })
            "
        >
            <div class="field">
                <label for="staff-name">{{ t('Your name') }}</label
                ><input
                    id="staff-name"
                    v-model="form.name"
                    autocomplete="name"
                    required
                    maxlength="120"
                /><InputError :message="form.errors.name" />
            </div>
            <div class="field">
                <label for="staff-email">{{ t('Invited email') }}</label
                ><input
                    id="staff-email"
                    v-model="form.email"
                    readonly
                    type="email"
                /><InputError :message="form.errors.email" />
            </div>
            <div class="field">
                <label for="staff-password">{{ t('Password') }}</label
                ><input
                    id="staff-password"
                    v-model="form.password"
                    type="password"
                    required
                    minlength="12"
                    autocomplete="new-password"
                /><InputError :message="form.errors.password" />
            </div>
            <div class="field">
                <label for="staff-confirm">{{ t('Confirm password') }}</label
                ><input
                    id="staff-confirm"
                    v-model="form.password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                />
            </div>
            <button
                class="btn-primary w-full justify-center"
                :disabled="form.processing"
            >
                {{
                    form.processing
                        ? t('Creating account…')
                        : t('Create staff account →')
                }}
            </button>
        </form></GuestLayout
    >
</template>
