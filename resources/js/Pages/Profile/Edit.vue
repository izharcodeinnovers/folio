<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import Icon from "@/Components/Icon.vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import DeleteUserForm from "./Partials/DeleteUserForm.vue";
import UpdatePasswordForm from "./Partials/UpdatePasswordForm.vue";
import UpdateProfileInformationForm from "./Partials/UpdateProfileInformationForm.vue";
import { Head, usePage } from "@inertiajs/vue3";

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;
const initials = user.name
    .split(/\s+/)
    .map((part) => part.charAt(0))
    .slice(0, 2)
    .join("")
    .toUpperCase();
</script>

<template>
    <div>
        <Head :title="t(&quot;Profile&quot;)" />

        <AuthenticatedLayout>
            <template #header>
                <div class="space-y-2">
                    <p class="eyebrow">{{ t('Account settings') }}</p>
                    <h1 class="text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">{{ t('Profile & security') }}</h1>
                    <p class="max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">{{ t('Manage your personal details, sign-in security, and account preferences.') }}</p>
                </div>
            </template>

            <div class="space-y-6 pb-10">
                <section class="overflow-hidden rounded-2xl border border-emerald-100 bg-gradient-to-br from-white via-white to-emerald-50 shadow-sm">
                    <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-7">
                        <div class="flex min-w-0 items-center gap-4">
                            <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-emerald-900 text-lg font-semibold text-white shadow-sm sm:size-16">
                                {{ initials }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-emerald-800">{{ t('Your account') }}</p>
                                <h2 class="mt-1 truncate text-xl font-semibold tracking-tight text-slate-950 sm:text-2xl">
                                    {{ user.name }}
                                </h2>
                                <p class="mt-1 truncate text-sm text-slate-600">{{ user.email }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="grid gap-6 xl:grid-cols-[minmax(0,1.25fr)_minmax(320px,0.75fr)]">
                    <section id="profile-information" class="panel scroll-mt-6 p-5 sm:p-7">
                        <div class="mb-6 flex items-start gap-3 border-b border-slate-100 pb-5">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-900">
                                <Icon name="people" class="size-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-semibold tracking-tight text-slate-950">{{ t('Personal information') }}</h2>
                                <p class="mt-1 text-sm leading-5 text-slate-500">{{ t('Update the name and email linked to your account.') }}</p>
                            </div>
                        </div>
                        <UpdateProfileInformationForm
                            :must-verify-email="mustVerifyEmail"
                            :status="status"
                            class="max-w-2xl"
                        />
                    </section>

                    <div class="space-y-6">
                        <section id="profile-security" class="panel scroll-mt-6 p-5 sm:p-7">
                            <div class="mb-6 flex items-start gap-3 border-b border-slate-100 pb-5">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-800">
                                    <Icon name="settings" class="size-5" />
                                </span>
                                <div>
                                    <h2 class="text-base font-semibold tracking-tight text-slate-950">{{ t('Password & security') }}</h2>
                                    <p class="mt-1 text-sm leading-5 text-slate-500">{{ t('Use a unique password to help keep your account secure.') }}</p>
                                </div>
                            </div>
                            <UpdatePasswordForm />
                        </section>

                        <section class="overflow-hidden rounded-2xl border border-eose-200 bg-white shadow-sm">
                            <div class="border-b border-eose-100 bg-rose-50/70 px-5 py-4 sm:px-6">
                                <div class="flex items-start gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white text-rose-700 ring-1 ring-rose-200">
                                        <Icon name="close" class="size-5" />
                                    </span>
                                    <div>
                                        <h2 class="text-base font-semibold tracking-tight text-rose-950">{{ t('Delete account') }}</h2>
                                        <p class="mt-1 text-sm leading-5 text-rose-800/80">{{ t('Permanently remove your account and its data.') }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="p-5 sm:p-6">
                                <DeleteUserForm />
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    </div>
</template>
