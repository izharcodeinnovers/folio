<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DisplayPreferences from "@/Components/DisplayPreferences.vue";
import VisitFeedback from "@/Components/VisitFeedback.vue";
import { Link, usePage } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import NotificationToast from "@/Components/NotificationToast.vue";
const page = usePage();
</script>
<template>
    <div class="min-h-screen bg-[#f4f6f5]">
        <VisitFeedback />
        <a href="#account-main" class="skip-link">{{ t('Skip to content') }}</a>
        <header class="border-b border-slate-200 bg-white">
            <div
                class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-5 py-5"
            >
                <Link
                    :href="route('dashboard')"
                    class="flex items-center gap-3 text-lg font-semibold"
                    ><span class="rounded-xl bg-[#edf3ef] p-2 text-emerald-900"
                        ><Icon name="bag" /></span
                    >Folio Commerce</Link
                >
                <div class="flex justify-end p-3"><DisplayPreferences /></div>
            <nav
                    class="flex items-center gap-4 text-sm"
                    :aria-label="t(&quot;Account navigation&quot;)"
                >
                    <Link :href="route('dashboard')" class="text-slate-600"
                        >{{ t('Workspace') }}</Link
                    ><Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="btn-secondary"
                        >{{ t('Sign out') }}</Link
                    >
                </nav>
            </div>
        </header>
        <main
            id="account-main"
            tabindex="-1"
            class="mx-auto max-w-6xl px-5 py-8 sm:py-12"
        >
            <div class="mb-8">
                <p class="eyebrow mb-3">{{ page.props.auth.user?.name }}</p>
                <slot name="header" />
            </div>
            <NotificationToast /><slot />
        </main>
    </div>
</template>
