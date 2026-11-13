<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import { useStorePresentation } from "@/Composables/useStorePresentation";
const props = defineProps({ store: Object });
const isRestaurant = computed(
    () => props.store.store_type?.slug === "restaurant",
);
const { presentation } = useStorePresentation(() => props.store);
const brand = computed(() => presentation.value.brand);
const phoneLink = computed(
    () => "tel:" + (props.store.settings?.phone || "").replace(/[^+0-9]/g, ""),
);
</script>
<template>
    <div
        class="flex min-h-screen flex-col bg-[#f8f8f3] text-slate-900"
        :style="{
            '--brand': brand,
            '--brand-ink': presentation.brandInk,
            '--brand-text': presentation.brandText,
        }"
        :dir="store.locale === 'ar' ? 'rtl' : 'ltr'"
    >
        <Head :title="`${store.name} — Opening soon`"
            ><meta name="robots" content="noindex, nofollow" /><meta
                name="description"
                :content="
                    store.settings?.tagline || `${store.name} is opening soon.`
                "
        /></Head>
        <header
            class="mx-auto flex w-full max-w-6xl items-center justify-between gap-5 px-6 py-7 sm:px-10"
        >
            <span class="flex min-w-0 items-center gap-3"
                ><span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--brand)] text-[var(--brand-ink)]"
                    ><Icon
                        :name="isRestaurant ? 'utensils' : 'bag'"
                        :size="21" /></span
                ><span
                    class="truncate text-sm font-semibold tracking-tight sm:text-base"
                    >{{ store.name }}</span
                ></span
            ><span
                class="shrink-0 rounded-full border border-[var(--brand)]/20 px-3 py-1.5 text-xs font-semibold uppercase tracking-widest text-[var(--brand-text)]"
                >{{ t('Opening soon') }}</span
            >
        </header>
        <main
            class="mx-auto grid w-full max-w-6xl flex-1 items-center gap-12 px-6 py-12 sm:px-10 sm:py-20 lg:grid-cols-[1.2fr_0.8fr] lg:gap-20"
        >
            <section>
                <p
                    class="mb-6 text-xs font-semibold uppercase tracking-[0.2em] text-[var(--brand-text)]"
                >
                    {{ store.store_type?.name }}{{ t('· A new chapter') }}</p>
                <h1
                    class="break-words text-4xl font-semibold leading-tight tracking-tight sm:text-6xl"
                >
                    {{ store.name }}
                </h1>
                <p
                    class="mt-6 max-w-xl font-serif text-2xl leading-relaxed text-[var(--brand-text)] sm:text-3xl"
                >
                    {{
                        store.settings?.tagline ||
                        (isRestaurant
                            ? t('Something delicious is on its way.')
                            : t('Something wonderful is taking shape.'))
                    }}
                </p>
                <p
                    v-if="store.settings?.about"
                    class="mt-6 max-w-lg whitespace-pre-line text-sm leading-7 text-slate-500"
                >
                    {{ store.settings.about }}
                </p>
                <div
                    class="mt-9 max-w-lg rounded-2xl border border-slate-200/70 bg-white/70 p-5 sm:p-6"
                >
                    <h2 class="text-sm font-semibold">
                        {{
                            isRestaurant
                                ? t('We’re getting the menu ready.')
                                : t('We’re preparing to welcome you.')
                        }}
                    </h2>
                    <p class="mt-3 text-sm leading-7 text-slate-500">
                        {{
                            isRestaurant
                                ? t('Our menu and online ordering will be available here when we open. We look forward to welcoming you.')
                                : t('Our collection and online shopping will be available here when we open. Please check back soon.')
                        }}
                    </p>
                </div>
                <div
                    v-if="
                        store.settings?.phone || store.settings?.support_email
                    "
                    class="mt-7 flex flex-wrap gap-3"
                >
                    <a
                        v-if="store.settings.phone"
                        :href="phoneLink"
                        class="inline-flex items-center gap-3 rounded-xl bg-[var(--brand)] px-5 py-3 text-sm font-medium text-[var(--brand-ink)]"
                        >{{ t('Call us') }}<Icon name="arrow" :size="16" /></a
                    ><a
                        v-if="store.settings.support_email"
                        :href="`mailto:${store.settings.support_email}`"
                        class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-medium"
                        >{{ t('Get in touch') }}</a
                    >
                </div>
            </section>
            <aside
                class="relative overflow-hidden rounded-[2rem] bg-[var(--brand)] p-8 text-[var(--brand-ink)] sm:p-10"
            >
                <div
                    class="pointer-events-none absolute -end-20 -top-20 h-64 w-64 rounded-full border border-white/10"
                ></div>
                <div
                    class="pointer-events-none absolute -bottom-28 -start-12 h-72 w-72 rounded-full border border-white/10"
                ></div>
                <Icon
                    :name="isRestaurant ? 'utensils' : 'bag'"
                    :size="60"
                    class="relative opacity-90"
                />
                <p
                    class="relative mt-14 text-xs font-semibold uppercase tracking-[0.2em] opacity-90"
                >
                    {{
                        isRestaurant
                            ? t('Good food. Great company.')
                            : t('Thoughtfully made for you.')
                    }}
                </p>
                <p
                    class="relative mt-5 break-words text-3xl font-medium leading-tight tracking-tight"
                >
                    {{
                        isRestaurant
                            ? t('Your next favourite place.')
                            : t('Your next favourite discovery.')
                    }}
                </p>
                <div
                    v-if="
                        store.settings?.address ||
                        store.settings?.phone ||
                        store.settings?.support_email
                    "
                    class="relative mt-10 space-y-4 border-t border-white/15 pt-7"
                >
                    <p
                        v-if="store.settings.address"
                        class="flex items-start gap-3 text-sm leading-6 opacity-90"
                    >
                        <Icon
                            name="globe"
                            :size="18"
                            class="mt-1 shrink-0"
                        /><span class="whitespace-pre-line break-words">{{
                            store.settings.address
                        }}</span>
                    </p>
                    <a
                        v-if="store.settings.support_email"
                        :href="`mailto:${store.settings.support_email}`"
                        class="block break-all text-sm opacity-90"
                        >{{ store.settings.support_email }}</a
                    ><a
                        v-if="store.settings.phone"
                        :href="phoneLink"
                        class="block text-sm opacity-90"
                        >{{ store.settings.phone }}</a
                    >
                </div>
            </aside>
        </main>
        <footer
            class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-4 border-t border-slate-200/70 px-6 py-6 text-xs text-slate-500 sm:px-10"
        >
            <span>© {{ new Date().getFullYear() }} {{ store.name }}</span
            ><Link
                :href="route('vendor.login', store.slug)"
                class="font-medium text-[var(--brand-text)]"
                >{{ t('Store owner? Sign in →') }}</Link
            >
        </footer>
    </div>
</template>
