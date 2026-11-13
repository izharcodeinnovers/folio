<script setup>
import { t } from "@/Composables/useDisplayPreferences";
const page = usePage();
import { Head, Link, usePage } from "@inertiajs/vue3";
import PublicNavigation from "@/Components/PublicNavigation.vue";
import PricingPlans from "@/Components/PricingPlans.vue";
import Icon from "@/Components/Icon.vue";
const props = defineProps({ plans: Array, stores: Array, pages: Array });
</script>
<template>
    <div>
        <Head :title="t(&quot;Folio — A home for your next big idea&quot;)" />
        <div class="min-h-screen bg-[#f8f9f5] text-[#172d26]">
            <PublicNavigation />
            <section
                class="mx-auto grid max-w-7xl items-center gap-16 px-6 py-16 lg:grid-cols-[1.1fr_1fr] lg:py-24"
            >
                <div>
                    <p
                        class="mb-7 text-xs font-semibold uppercase tracking-[.2em] text-emerald-700"
                    >{{ t('For people who make things happen') }}</p>
                    <h1
                        class="text-5xl font-medium leading-[1.08] tracking-tight sm:text-7xl"
                    >{{ t('Your ambition.') }}<br />{{ t('Your storefront.') }}<br /><span
                            class="font-serif italic text-emerald-700"
                            >{{ t('Your next chapter.') }}</span
                        >
                    </h1>
                    <p class="mt-8 max-w-md text-sm leading-7 text-slate-500">{{ t('Turn what you love into a business that feels like you. A thoughtfully connected home for your products, customers, and everything in between.') }}</p>
                    <div class="mt-9 flex flex-wrap items-center gap-6">
                        <Link
                            :href="route('vendor.register')"
                            class="btn-primary !px-6 !py-3.5"
                            >{{ t('Build your store') }}<Icon name="arrow" :size="16" /></Link
                        ><a href="#stores" class="text-xs font-semibold"
                            >{{ t('Explore the community ↗') }}</a
                        >
                    </div>
                </div>
                <div class="relative rounded-[32px] bg-[#dce8dc] p-7 sm:p-10">
                    <div
                        class="absolute -end-3 top-14 h-32 w-32 rounded-full bg-[#bfd8ad]/60 blur-2xl"
                    ></div>
                    <div
                        class="relative rounded-2xl border border-white bg-white/90 p-6 shadow-xl shadow-emerald-950/5"
                    >
                        <div
                            class="mb-8 flex items-center justify-between border-b border-slate-100 pb-5"
                        >
                            <span class="text-xs font-semibold"
                                >{{ t('Your business, beautifully connected.') }}</span
                            ><span
                                class="h-2 w-2 rounded-full bg-emerald-500"
                            ></span>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div
                                v-for="(item, i) in [
                                    ['box', 'A thoughtful catalog'],
                                    ['bag', 'Seamless checkout'],
                                    ['people', 'Lasting relationships'],
                                    ['chart', 'A clearer perspective'],
                                ]"
                                :key="i"
                                class="flex aspect-square flex-col justify-between rounded-xl p-5"
                                :class="
                                    [
                                        'bg-[#eef2e9]',
                                        'bg-[#faeedb]',
                                        'bg-[#e9eff2]',
                                        'bg-[#edeaf2]',
                                    ][i]
                                "
                            >
                                <Icon :name="item[0]" :size="28" />
                                <p class="text-sm font-medium leading-5">
                                    {{ item[1] }}
                                </p>
                            </div>
                        </div>
                        <div
                            class="mt-6 flex items-center justify-between text-xs text-slate-500"
                        >
                            <span>{{ t('Your ideas belong here.') }}</span
                            ><Icon name="arrow" :size="18" />
                        </div>
                    </div>
                    <div
                        class="relative ms-auto mt-5 w-fit rounded-xl bg-[#173c2d] px-5 py-4 text-xs text-white shadow-lg"
                    >{{ t('Everything you need. Room to grow. ✦') }}</div>
                </div>
            </section>
            <section id="possibilities" class="mx-auto max-w-7xl px-6 py-16">
                <div
                    class="mb-12 flex flex-wrap items-end justify-between gap-5"
                >
                    <h2 class="max-w-md text-3xl font-medium tracking-tight">{{ t('A little less complexity.') }}<br />{{ t('A lot more possibility.') }}</h2>
                    <p class="max-w-xs text-xs leading-6 text-slate-500">{{ t('The tools for running your business, brought together in one considered workspace.') }}</p>
                </div>
                <div class="grid gap-6 md:grid-cols-3">
                    <article
                        v-for="(feature, i) in [
                            [
                                'box',
                                'Make it yours',
                                'Bring your products to life with flexible variants, inventory, and a storefront that reflects your brand.',
                            ],
                            [
                                'bag',
                                'Care for every order',
                                'Keep your checkout, fulfillment, and returns connected from the first click to the final delivery.',
                            ],
                            [
                                'chart',
                                'See what matters',
                                'Understand your sales, keep your team aligned, and make space for what comes next.',
                            ],
                        ]"
                        :key="i"
                        class="rounded-2xl border border-slate-200/70 bg-white p-8"
                    >
                        <Icon
                            :name="feature[0]"
                            :size="28"
                            class="text-emerald-700"
                        />
                        <h3 class="mt-7 text-lg font-medium">
                            {{ feature[1] }}
                        </h3>
                        <p class="mt-3 text-xs leading-7 text-slate-500">
                            {{ feature[2] }}
                        </p>
                    </article>
                </div>
            </section>
            <PricingPlans :plans="plans" />
            <section id="stores" class="mx-auto max-w-7xl px-6 py-16">
                <h2 class="text-3xl font-medium tracking-tight">{{ t('Independent ideas. Remarkable stores.') }}</h2>
                <div class="mt-9 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <a
                        v-for="store in stores"
                        :key="store.id"
                        :href="route('shop.home', store.slug)"
                        class="group rounded-2xl border border-slate-200 bg-white p-7 transition hover:-translate-y-1 hover:shadow-lg"
                        ><div
                            class="mb-7 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-2xl font-serif text-emerald-700"
                        >
                            {{ store.name.slice(0, 1) }}
                        </div>
                        <h3 class="font-semibold">{{ store.name }}</h3>
                        <p class="mt-3 text-xs text-slate-500">
                            {{ store.settings?.tagline }}
                        </p>
                        <span
                            class="mt-6 inline-block text-xs font-medium text-emerald-700"
                            >{{ t('Explore store →') }}</span
                        ></a
                    >
                </div>
                <p v-if="!stores.length" class="mt-7 text-sm text-slate-500">{{ t('The community is taking shape. Your store could be the first.') }}</p>
            </section>
            <section
                v-for="page in pages"
                :key="page.id"
                class="mx-auto max-w-7xl px-6 py-8"
            >
                <h2 class="text-2xl font-medium">{{ page.title }}</h2>
                <p
                    class="mt-4 whitespace-pre-line text-sm leading-7 text-slate-500"
                >
                    {{ page.body }}
                </p>
            </section>
            <footer
                class="mx-auto mt-10 flex max-w-7xl flex-wrap items-center justify-between gap-6 border-t border-slate-200 px-6 py-9"
            >
                <span class="text-2xl font-bold tracking-tight">{{ t('folio.') }}</span>
                <p class="text-xs text-slate-500">{{ t('Made for your next chapter. ©') }}{{ new Date().getFullYear() }}
                </p>
                <a
                    v-if="page.props.platformSettings?.support_email"
                    :href="`mailto:${page.props.platformSettings.support_email}`"
                    class="text-xs text-slate-500"
                    >{{ t('Contact support') }}</a
                >
                <Link
                    :href="route('admin.login')"
                    class="text-xs text-slate-500"
                    >{{ t('Admin workspace') }}</Link
                >
            </footer>
        </div>
    </div>
</template>
