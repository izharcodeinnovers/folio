<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DisplayPreferences from "@/Components/DisplayPreferences.vue";
import VisitFeedback from "@/Components/VisitFeedback.vue";
import { ref, watch } from "vue";
import { Head, Link, useForm, usePage, router } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import NotificationToast from "@/Components/NotificationToast.vue";
import { useStorePresentation } from "@/Composables/useStorePresentation";
const props = defineProps({
    store: Object,
    preview: Boolean,
    themeOverride: Object,
});
const page = usePage();
const form = useForm({ email: "", consent: false });
const open = ref(false);
const { presentation } = useStorePresentation(
    () => props.store,
    () => props.themeOverride,
);
const search = ref("");
watch(
    () => page.url,
    () => {
        open.value = false;
    },
);
</script>
<template>
    <div
        class="storefront min-h-screen bg-[#fdfdfb] text-slate-900"
        :data-theme="presentation.themeSlug"
        :data-theme-radius="presentation.radius"
        :data-button-style="presentation.buttonStyle"
        :data-header-layout="presentation.headerLayout"
        :data-footer-layout="presentation.footerLayout"
        :data-grid-density="presentation.gridDensity"
        @click.capture="
            preview &&
                !$event.target.closest('[data-preview-interactive]') &&
                ($event.preventDefault(), $event.stopPropagation())
        "
        :style="{
            '--brand': presentation.brand,
            '--wash': presentation.wash,
            '--brand-ink': presentation.brandInk,
            '--brand-text': presentation.brandText,
            '--brand-secondary': presentation.secondary,
            'font-family':
                presentation.font === 'serif'
                    ? 'Georgia, serif'
                    : presentation.font === 'sans'
                      ? 'Inter, Arial, sans-serif'
                      : 'inherit',
        }"
        :dir="store.locale === 'ar' ? 'rtl' : 'ltr'"
    >
        <Head v-if="presentation.faviconAssetId"
            ><link
                rel="icon"
                type="image/webp"
                :href="
                    preview
                        ? route('vendor.themes.assets.private', [
                              store.slug,
                              presentation.faviconAssetId,
                          ]) + '?variant=favicon'
                        : route('shop.theme.asset', [
                              store.slug,
                              presentation.faviconAssetId,
                              'favicon',
                          ])
                "
        /></Head>
        <VisitFeedback />
        <div class="flex justify-end px-4 py-2"><DisplayPreferences /></div>
        <a href="#store-content" class="skip-link">{{ t('Skip to content') }}</a>
        <div
            class="bg-[var(--brand)] px-5 py-2.5 text-center text-xs font-medium tracking-wide text-[var(--brand-ink)]"
        >
            {{ store.settings?.tagline || `Welcome to ${store.name}` }}
        </div>
        <header
            class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur"
        >
            <div
                class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6 sm:py-5"
            >
                <Link
                    :href="route('shop.home', store.slug)"
                    class="flex min-w-0 items-center gap-3"
                    ><img
                        v-if="presentation.logoAssetId"
                        :src="
                            preview
                                ? route('vendor.themes.assets.private', [
                                      store.slug,
                                      presentation.logoAssetId,
                                  ])
                                : route('shop.theme.asset', [
                                      store.slug,
                                      presentation.logoAssetId,
                                      'small',
                                  ])
                        "
                        :alt="`${store.name} logo`"
                        width="48"
                        height="48"
                        class="h-12 w-12 rounded-xl object-contain"
                    /><span
                        v-else
                        class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--wash)] text-[var(--brand-text)] sm:flex"
                        ><Icon :name="presentation.icon" /></span
                    ><span
                        class="max-w-[180px] break-words text-base font-semibold leading-6 tracking-tight sm:max-w-xs sm:text-xl"
                        >{{ store.name
                        }}<span class="text-[var(--brand-text)]">.</span></span
                    ></Link
                >
                <nav
                    class="hidden items-center gap-7 text-sm font-medium text-slate-600 lg:flex"
                    :aria-label="t(&quot;Store navigation&quot;)"
                        data-preview-interactive
                >
                    <template v-if="presentation.menus?.header?.length"
                        ><div
                            v-for="(item, index) in presentation.menus.header"
                            :key="index"
                            class="group relative"
                        >
                            <a
                                :href="preview && !page.props.publicThemePreview ? undefined : item.href"
                                :target="item.new_tab ? '_blank' : undefined"
                                :rel="
                                    item.external
                                        ? 'noopener noreferrer'
                                        : undefined
                                "
                                class="inline-flex min-h-10 items-center hover:text-[var(--brand-text)]"
                                >{{ item.label }}</a
                            >
                            <div
                                v-if="item.children?.length"
                                class="invisible absolute start-0 top-full min-w-48 rounded-xl border border-slate-200 bg-white p-2 opacity-0 shadow-lg transition group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100"
                            >
                                <div
                                    v-for="(child, childIndex) in item.children"
                                    :key="childIndex"
                                >
                                    <a
                                        :href="preview && !page.props.publicThemePreview ? undefined : child.href"
                                        class="block rounded-lg px-3 py-2 hover:bg-slate-50"
                                        >{{ child.label }}</a
                                    ><a
                                        v-for="(
                                            grandchild, grandIndex
                                        ) in child.children || []"
                                        :key="grandIndex"
                                        :href="
                                            preview
                                                ? undefined
                                                : grandchild.href
                                        "
                                        class="block rounded-lg py-2 ps-6 text-slate-600 hover:bg-slate-50"
                                        >{{ grandchild.label }}</a
                                    >
                                </div>
                            </div>
                        </div></template
                    >
                    <template v-else>
                        <Link :href="route('shop.home', store.slug)">{{
                            presentation.label
                        }}</Link
                        ><Link
                            v-if="page.props.storeFeatures?.content !== false"
                            :href="route('shop.content', store.slug)"
                            >{{ t('About & contact') }}</Link
                        >
                    </template>
                </nav>
                <div class="flex items-center gap-0.5 sm:gap-2">
                    <Link
                        v-if="page.props.storeFeatures?.catalog !== false"
                        :href="route('customer.wishlist.index', store.slug)"
                        class="icon-button relative"
                        :aria-label="`Wishlist, ${page.props.wishlistProductIds?.length || 0} items`"
                        ><Icon name="heart" :size="20" /><span
                            v-if="page.props.wishlistProductIds?.length > 0"
                            aria-hidden="true"
                            class="absolute -end-0.5 -top-0.5 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full border-2 border-white bg-[var(--brand)] px-1 text-[10px] font-bold leading-none text-[var(--brand-ink)] shadow-sm"
                            >{{ page.props.wishlistProductIds.length }}</span
                    ></Link>
                    <Link
                        :href="route('customer.account', store.slug)"
                        class="icon-button"
                        :aria-label="t(&quot;Your account&quot;)"
                        ><Icon name="people" :size="20" /></Link
                    ><Link
                        v-if="page.props.storeFeatures?.orders !== false"
                        :href="route('shop.cart', store.slug)"
                        class="icon-button relative"
                        :aria-label="`Shopping bag, ${page.props.cartCount || 0} items`"
                        ><Icon name="bag" :size="20" /><span
                            v-if="page.props.cartCount > 0"
                            aria-hidden="true"
                            class="absolute -end-0.5 -top-0.5 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full border-2 border-white bg-[var(--brand)] px-1 text-[10px] font-bold leading-none text-[var(--brand-ink)] shadow-sm"
                            >{{ page.props.cartCount }}</span
                        ></Link
                    ><button
                        type="button"
                        class="icon-button lg:hidden"
                        @click="open = !open"
                        :aria-expanded="open"
                        aria-controls="store-menu"
                        :aria-label="t(&quot;Store navigation&quot;)"
                        data-preview-interactive
                    >
                        <Icon :name="open ? 'close' : 'menu'" :size="20" />
                    </button>
                </div>
            </div>
            <div
                v-if="open"
                id="store-menu"
                class="border-t border-slate-100 px-5 py-5 lg:hidden"
                @keydown.esc="open = false"
            >
                <nav
                    class="flex flex-col gap-1 text-sm"
                    :aria-label="t(&quot;Mobile store navigation&quot;)"
                >
                    <template v-if="presentation.menus?.header?.length"
                        ><div
                            v-for="(item, index) in presentation.menus.header"
                            :key="index"
                        >
                            <a
                                :href="preview && !page.props.publicThemePreview ? undefined : item.href"
                                class="block rounded-lg py-3"
                                >{{ item.label }}</a
                            >
                            <div
                                v-if="item.children?.length"
                                class="border-s ps-4"
                            >
                                <div
                                    v-for="(child, childIndex) in item.children"
                                    :key="childIndex"
                                >
                                    <a
                                        :href="preview && !page.props.publicThemePreview ? undefined : child.href"
                                        class="block rounded-lg py-2 text-slate-600"
                                        >{{ child.label }}</a
                                    ><a
                                        v-for="(
                                            grandchild, grandIndex
                                        ) in child.children || []"
                                        :key="grandIndex"
                                        :href="
                                            preview
                                                ? undefined
                                                : grandchild.href
                                        "
                                        class="block rounded-lg py-2 ps-4 text-slate-500"
                                        >{{ grandchild.label }}</a
                                    >
                                </div>
                            </div>
                        </div></template
                    >
                    <template v-else>
                        <Link
                            :href="route('shop.home', store.slug)"
                            class="rounded-lg py-3"
                            >{{ presentation.label }}</Link
                        ><Link
                            v-if="page.props.storeFeatures?.content !== false"
                            :href="route('shop.content', store.slug)"
                            class="rounded-lg py-3"
                            >{{ t('About & contact') }}</Link
                        ><Link
                            :href="route('customer.account', store.slug)"
                            class="rounded-lg py-3"
                            >{{ t('Your account & orders') }}</Link
                        >
                    </template>
                </nav>
                <form
                    :data-preview-interactive="page.props.publicThemePreview ? '' : undefined"
                    class="mt-4 flex gap-2"
                    @submit.prevent="
                        !preview && router.get(route('shop.products', store.slug), {
                            search,
                        })
                    "
                >
                    <input
                        v-model="search"
                        type="search"
                        class="min-w-0 flex-1"
                        :placeholder="
                            presentation.restaurant
                                ? t('Search the menu')
                                : t('Search products')
                        "
                        :aria-label="t(&quot;Search store&quot;)"
                    /><button class="btn-primary" :aria-label="t(&quot;Search&quot;)">
                        <Icon name="search" :size="18" />
                    </button>
                </form>
            </div>
        </header>
        <div class="mx-auto max-w-7xl px-5 pt-5"><NotificationToast /></div>
        <main id="store-content" tabindex="-1"><slot /></main>
        <footer class="mt-16 border-t border-slate-200 bg-[var(--wash)]">
            <div
                class="mx-auto grid max-w-7xl gap-10 px-6 py-12 sm:grid-cols-2 lg:grid-cols-[1.2fr_1fr_1.2fr]"
            >
                <div>
                    <div
                        class="mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-white text-[var(--brand-text)]"
                    >
                        <Icon :name="presentation.icon" />
                    </div>
                    <h2 class="text-xl font-semibold tracking-tight">
                        {{ store.name }}
                    </h2>
                    <p
                        v-if="store.settings?.about || store.settings?.tagline"
                        class="mt-4 max-w-sm text-sm leading-7 text-slate-600"
                    >
                        {{ store.settings?.about || store.settings?.tagline }}
                    </p>
                    <p
                        v-if="store.settings?.address"
                        class="mt-4 text-sm leading-6 text-slate-600"
                    >
                        {{ store.settings.address }}
                    </p>
                </div>
                <div>
                    <h3 class="text-sm font-semibold">{{ t('At your service') }}</h3>
                    <div
                        class="mt-5 flex flex-col items-start gap-4 text-sm text-slate-600"
                    >
                        <template v-if="presentation.menus?.footer?.length"
                            ><a
                                v-for="(item, index) in presentation.menus
                                    .footer"
                                :key="index"
                                :href="preview && !page.props.publicThemePreview ? undefined : item.href"
                                :target="item.new_tab ? '_blank' : undefined"
                                :rel="
                                    item.external
                                        ? 'noopener noreferrer'
                                        : undefined
                                "
                                class="hover:text-[var(--brand-text)]"
                                >{{ item.label }}</a
                            ></template
                        >
                        <template v-else>
                            <Link :href="route('shop.home', store.slug)">{{
                                presentation.label
                            }}</Link
                            ><Link
                                v-if="
                                    page.props.storeFeatures?.content !== false
                                "
                                :href="route('shop.content', store.slug)"
                                >{{ t('Our story & policies') }}</Link
                            ><Link :href="route('customer.account', store.slug)"
                                >{{ t('Account & orders') }}</Link
                            ><a
                                v-if="store.settings?.support_email"
                                :href="`mailto:${store.settings.support_email}`"
                                class="break-all"
                                >{{ store.settings.support_email }}</a
                            ><a
                                v-if="store.settings?.phone"
                                :href="`tel:${store.settings.phone.replace(/[^+0-9]/g, '')}`"
                                >{{ store.settings.phone }}</a
                            >
                        </template>
                    </div>
                </div>
                <div
                    v-if="
                        page.props.storeFeatures?.marketing !== false &&
                        !preview
                    "
                >
                    <h3 class="text-sm font-semibold">{{ t('Stay in the know') }}</h3>
                    <p class="mt-3 text-sm leading-6 text-slate-600">{{ t('News and updates, directly from') }}{{ store.name }}.
                    </p>
                    <form
                        class="mt-5"
                        @submit.prevent="
                            form.post(route('shop.newsletter', store.slug), {
                                preserveScroll: true,
                                onSuccess: () => form.reset(),
                            })
                        "
                    >
                        <label for="newsletter-email" class="sr-only"
                            >{{ t('Email address') }}</label
                        >
                        <div class="flex gap-2">
                            <input
                                id="newsletter-email"
                                v-model="form.email"
                                type="email"
                                autocomplete="email"
                                :placeholder="t(&quot;Your email address&quot;)"
                                required
                                class="min-w-0 flex-1"
                            /><button
                                class="btn-primary !px-3"
                                :disabled="form.processing"
                                :aria-label="t(&quot;Subscribe to newsletter&quot;)"
                            >
                                <Icon
                                    :name="form.processing ? 'menu' : 'arrow'"
                                    :size="19"
                                />
                            </button>
                        </div>
                        <label
                            class="mt-4 flex items-start gap-3 text-xs leading-5 text-slate-600"
                            ><input
                                v-model="form.consent"
                                type="checkbox"
                                required
                                class="mt-0.5 rounded"
                            />{{ t('I agree to receive this store’s newsletter. I can unsubscribe at any time.') }}</label
                        >
                    </form>
                </div>
            </div>
            <div
                class="mx-auto flex max-w-7xl flex-wrap justify-between gap-3 border-t border-slate-300/50 px-6 py-6 text-xs text-slate-600"
            >
                <span>© {{ new Date().getFullYear() }} {{ store.name }}</span
                ><a :href="page.props.centralUrl"
                    >{{ t('Powered by Folio Commerce ↗') }}</a
                >
            </div>
        </footer>
    </div>
</template>
