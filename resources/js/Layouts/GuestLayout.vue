<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DisplayPreferences from "@/Components/DisplayPreferences.vue";
import VisitFeedback from "@/Components/VisitFeedback.vue";
import { usePage } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
const page = usePage();
defineProps({
    brand: String,
    heading: String,
    description: String,
    storeHome: String,
});
</script>
<template>
    <div class="grid min-h-screen bg-[#f4f6f3] lg:grid-cols-2">
        <VisitFeedback />
        <div class="fixed end-3 top-3 z-50"><DisplayPreferences /></div>
        <aside
            class="relative hidden flex-col justify-between overflow-hidden bg-[#182d29] p-10 text-white lg:flex xl:p-16"
        >
            <a
                :href="storeHome || page.props.centralUrl || '/'"
                class="relative z-10 flex items-center gap-3 text-2xl font-semibold tracking-tight"
                ><span
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#d5e9dd] text-[#182d29]"
                    ><Icon name="bag" :size="23" /></span
                >{{
                    brand ||
                    (page.props.platformSettings?.brand_name !== "Laravel"
                        ? page.props.platformSettings?.brand_name
                        : null) ||
                    t('Folio Commerce')
                }}</a
            >
            <div class="relative z-10 py-16">
                <p
                    class="mb-6 text-xs font-semibold uppercase tracking-[.2em] text-[#bad8c8]"
                >
                    {{
                        storeHome
                            ? t('Welcome to your store account')
                            : t('A connected home for your business')
                    }}
                </p>
                <h1
                    class="max-w-xl text-5xl font-medium leading-[1.12] tracking-tight xl:text-6xl"
                >
                    {{ heading || t('Your business. Beautifully connected.') }}
                </h1>
                <p class="mt-7 max-w-md text-base leading-8 text-[#c1d4c9]">
                    {{
                        description ||
                        t('From your first product to your next order. A clear view of your business, with everything in its place.')
                    }}
                </p>
                <div
                    class="mt-12 flex items-center gap-4 border-t border-white/15 pt-7 text-sm text-[#c1d4c9]"
                >
                    <Icon
                        :name="storeHome ? 'heart' : 'grid'"
                        :size="22"
                    /><span>{{
                        storeHome
                            ? t('Orders, saved favourites, and personal details.')
                            : t('Your store. Your customers. Your next chapter.')
                    }}</span>
                </div>
            </div>
            <p class="relative z-10 text-xs text-[#bad8c8]">
                © {{ new Date().getFullYear() }} {{ brand || t('Folio Commerce') }}
            </p>
            <div
                aria-hidden="true"
                class="pointer-events-none absolute -bottom-64 -end-64 h-[600px] w-[600px] rounded-full border border-white/10"
            ></div>
        </aside>
        <main
            class="flex min-w-0 flex-col items-center justify-center px-5 py-10 sm:px-10"
        >
            <a
                :href="storeHome || page.props.centralUrl || '/'"
                class="mb-8 flex items-center gap-2 text-sm font-semibold text-slate-600"
                ><Icon name="bag" :size="19" />{{
                    brand || t('Folio Commerce')
                }}</a
            >
            <div
                class="w-full max-w-md rounded-3xl border border-[#dce5e1] bg-white p-6 shadow-sm sm:p-10"
            >
                <slot />
            </div>
            <a
                :href="storeHome || page.props.centralUrl || '/'"
                class="mt-7 text-sm text-slate-600"
                >← {{ storeHome ? t('Back to store') : t('Back to home') }}</a
            >
        </main>
    </div>
</template>
