<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import ProductCard from "@/Components/ProductCard.vue";
import Icon from "@/Components/Icon.vue";
import { money } from "@/Composables/useMoney";

const props = defineProps({ section: Object, store: Object, preview: Boolean });
const page = usePage();
const settings = computed(() => props.section.settings || {});
const layout = computed(
    () =>
        settings.value.layout ||
        (["hero", "promotion", "text_image", "custom_content"].includes(
            props.section.key,
        )
            ? "split"
            : "standard"),
);
const mediaLayoutClass = computed(() =>
    layout.value === "standard" ? "grid-cols-1" : "md:grid-cols-2",
);
const slide = ref(0);
const slides = computed(() =>
    props.section.key === "slider"
        ? (settings.value.items || []).filter((item) => item.enabled !== false)
        : settings.value.items?.length
          ? settings.value.items
          : [settings.value],
);
const currentSlide = computed(() => slides.value[slide.value] || null);
const transitionDuration = computed(() =>
    Math.min(2000, Math.max(150, Number(settings.value.transition_duration) || 650)),
);
const transitionName = computed(() =>
    settings.value.transition === "slide" ? "banner-slide" : "banner-fade",
);
let autoplayTimer = null;
function nextSlide() {
    if (slides.value.length < 2) return;
    if (settings.value.infinite_loop === false && slide.value === slides.value.length - 1) return;
    slide.value = (slide.value + 1) % slides.value.length;
}
function previousSlide() {
    if (slides.value.length < 2) return;
    if (settings.value.infinite_loop === false && slide.value === 0) return;
    slide.value = (slide.value - 1 + slides.value.length) % slides.value.length;
}
function goToSlide(index) {
    slide.value = index;
}
function clearAutoplay() {
    if (autoplayTimer) {
        window.clearInterval(autoplayTimer);
        autoplayTimer = null;
    }
}
function startAutoplay() {
    clearAutoplay();
    if (typeof window === "undefined" || !settings.value.autoplay || slides.value.length < 2) return;
    if (window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const speed = Math.min(15000, Math.max(1500, Number(settings.value.autoplay_speed) || 5000));
    autoplayTimer = window.setInterval(nextSlide, speed);
}
watch(
    () => [settings.value.autoplay, settings.value.autoplay_speed, slides.value.length],
    startAutoplay,
);
watch(slides, (items) => {
    if (slide.value >= items.length) {
        slide.value = Math.max(0, items.length - 1);
    }
});
onMounted(startAutoplay);
onBeforeUnmount(clearAutoplay);
const desktopImageId = (item) =>
    item?.desktop_image_asset_id || item?.image_asset_id || item?.mobile_image_asset_id;
const mobileImageId = (item) => item?.mobile_image_asset_id || desktopImageId(item);
const safeDestination = (value) =>
    typeof value === "string" &&
    ((value.startsWith("/") && !value.startsWith("//")) || value.startsWith("https://"))
        ? value
        : null;
const textAlignmentClass = (item) => {
    const classes = {
        "left-left": ["text-left", "md:text-left"],
        "left-center": ["text-left", "md:text-center"],
        "left-right": ["text-left", "md:text-right"],
        "center-left": ["text-center", "md:text-left"],
        "center-center": ["text-center", "md:text-center"],
        "center-right": ["text-center", "md:text-right"],
        "right-left": ["text-right", "md:text-left"],
        "right-center": ["text-right", "md:text-center"],
        "right-right": ["text-right", "md:text-right"],
    };
    return classes[`${item.mobile_text_alignment || item.text_alignment || "left"}-${item.text_alignment || "left"}`] || classes["left-left"];
};
const textPositionClass = (item) => {
    const classes = {
        "left-left": ["justify-start", "md:justify-start"],
        "left-center": ["justify-start", "md:justify-center"],
        "left-right": ["justify-start", "md:justify-end"],
        "center-left": ["justify-center", "md:justify-start"],
        "center-center": ["justify-center", "md:justify-center"],
        "center-right": ["justify-center", "md:justify-end"],
        "right-left": ["justify-end", "md:justify-start"],
        "right-center": ["justify-end", "md:justify-center"],
        "right-right": ["justify-end", "md:justify-end"],
    };
    return classes[`${item.mobile_text_position || "center"}-${item.text_position || "left"}`] || classes["center-left"];
};
const verticalPositionClass = (item) =>
    ({ top: "items-start", center: "items-center", bottom: "items-end" })[
        item.vertical_position || "center"
    ] || "items-center";
const carouselStyle = () => ({
    "--banner-desktop-height": `${Math.min(900, Math.max(320, Number(settings.value.desktop_height) || 520))}px`,
    "--banner-mobile-height": `${Math.min(700, Math.max(260, Number(settings.value.mobile_height) || 420))}px`,
    "--banner-transition-duration": `${transitionDuration.value}ms`,
});
const slideStyle = (item) => ({
    backgroundColor: /^#[0-9a-f]{6}$/i.test(item.background_color || "")
        ? item.background_color
        : /^#[0-9a-f]{6}$/i.test(settings.value.background || "")
          ? settings.value.background
          : "#17231f",
});
const overlayStyle = (item) => ({
    backgroundColor: `rgba(0, 0, 0, ${Math.min(0.8, Math.max(0, Number(item.overlay_opacity ?? 0.22)))})`,
});
const sectionStyle = computed(() => ({
    backgroundColor: /^#[0-9a-f]{6}$/i.test(settings.value.background || "")
        ? settings.value.background
        : undefined,
    color: /^#[0-9a-f]{6}$/i.test(settings.value.foreground || "")
        ? settings.value.foreground
        : undefined,
}));
const columnClass = computed(
    () =>
        ({
            1: "lg:grid-cols-1",
            2: "lg:grid-cols-2",
            3: "lg:grid-cols-3",
            4: "lg:grid-cols-4",
            5: "lg:grid-cols-5",
            6: "lg:grid-cols-6",
        })[settings.value.columns] || "lg:grid-cols-4",
);
const textAlignment = computed(
    () =>
        ({ center: "text-center", right: "text-right", left: "text-left" })[
            settings.value.alignment
        ] || "text-left",
);
const products = computed(() => props.section.data?.products || []);
const categories = computed(() => props.section.data?.categories || []);
const media = (id, variant = "large") =>
    page.props.publicThemePreview
        ? page.props.demoMedia?.[id] || null
        : id
        ? props.preview
            ? route("vendor.themes.assets.private", [props.store.slug, id]) +
              `?variant=${encodeURIComponent(variant)}`
            : route("shop.theme.asset", [props.store.slug, id, variant])
        : null;
const safeButton = computed(() => {
    const link = settings.value.button_link || "";
    return (link.startsWith("/") && !link.startsWith("//")) ||
        link.startsWith("https://")
        ? link
        : null;
});
</script>

<template>
    <div
        class="theme-section"
        :class="[
            settings.spacing ? `theme-spacing-${settings.spacing}` : '',
            textAlignment,
        ]"
        :style="sectionStyle"
        :data-hide-mobile="!!section.responsive?.mobile?.hidden"
        :data-hide-tablet="!!section.responsive?.tablet?.hidden"
        :data-hide-desktop="!!section.responsive?.desktop?.hidden"
    >
        <section
            v-if="section.key === 'hero'"
            class="theme-hero mx-auto max-w-7xl px-4 py-5 sm:px-6"
            :aria-label="settings.title || store.name"
        >
            <div
                class="theme-hero-inner grid overflow-hidden rounded-3xl bg-[var(--wash)]"
                :class="mediaLayoutClass"
            >
                <div
                    class="theme-hero-copy flex flex-col justify-center px-7 sm:px-12"
                    :class="[
                        layout === 'grid' ? 'py-8 sm:py-12' : 'py-14 sm:py-20',
                        settings.alignment === 'center'
                            ? 'items-center'
                            : settings.alignment === 'right'
                              ? 'items-end'
                              : 'items-start',
                    ]"
                >
                    <p
                        class="mb-4 text-xs font-semibold uppercase tracking-[.2em] text-[var(--brand-text)]"
                    >
                        {{ settings.eyebrow || store.store_type?.name }}
                    </p>
                    <h1
                        class="max-w-2xl text-4xl font-medium leading-tight tracking-tight sm:text-6xl"
                    >
                        {{ settings.title || store.name }}
                    </h1>
                    <p
                        v-if="settings.description || store.settings?.tagline"
                        class="mt-5 max-w-xl text-base leading-7 text-slate-700"
                    >
                        {{ settings.description || store.settings?.tagline }}
                    </p>
                    <a
                        v-if="safeButton && (!preview || page.props.publicThemePreview)"
                        :href="safeButton"
                        class="btn-primary mt-8 w-fit"
                        >{{ settings.button_label || t('Explore') }}
                        <Icon name="arrow" :size="18"
                    /></a>
                    <span
                        v-else-if="preview && !page.props.publicThemePreview && settings.button_label"
                        class="btn-primary mt-8 w-fit"
                        >{{ settings.button_label }}</span
                    >
                </div>
                <img
                    v-if="settings.image_asset_id"
                    :src="media(settings.image_asset_id)"
                    :alt="settings.alt_text || ''"
                    width="800"
                    height="600"
                    fetchpriority="high"
                    class="theme-hero-image h-full max-h-[620px] w-full object-cover"
                />
                <div
                    v-else
                    class="hidden min-h-72 items-center justify-center bg-[var(--brand)] text-[var(--brand-ink)] md:flex"
                >
                    <Icon
                        :name="
                            store.store_type?.slug === 'restaurant'
                                ? 'utensils'
                                : 'bag'
                        "
                        :size="76"
                    />
                </div>
            </div>
        </section>

        <section
            v-else-if="section.key === 'slider' && slides.length"
            :class="settings.full_width ? '' : 'mx-auto max-w-7xl px-4 py-5 sm:px-6'"
            :style="carouselStyle()"
            :aria-label="settings.title || t('Banner carousel')"
        >
            <div class="relative isolate overflow-hidden bg-[var(--wash)]" :class="settings.full_width ? '' : 'rounded-3xl'">
                <Transition :name="transitionName" mode="out-in" :duration="transitionDuration">
                    <article
                        v-if="currentSlide"
                        :key="currentSlide.stable_key || slide"
                        class="banner-carousel-slide relative flex overflow-hidden"
                        :style="slideStyle(currentSlide)"
                        aria-live="off"
                    >
                        <picture v-if="desktopImageId(currentSlide)" class="absolute inset-0 block">
                            <source
                                v-if="mobileImageId(currentSlide)"
                                :srcset="media(mobileImageId(currentSlide), 'large')"
                                media="(max-width: 767px)"
                            />
                            <img
                                :src="media(desktopImageId(currentSlide), 'large')"
                                :alt="currentSlide.alt_text || ''"
                                width="1600"
                                height="900"
                                :loading="slide === 0 ? 'eager' : 'lazy'"
                                :fetchpriority="slide === 0 ? 'high' : 'auto'"
                                decoding="async"
                                class="h-full w-full object-cover"
                            />
                        </picture>
                        <div class="absolute inset-0" :style="overlayStyle(currentSlide)"></div>
                        <div
                            class="banner-carousel-copy relative z-10 flex w-full px-14 py-8 sm:px-20 sm:py-12"
                            :class="[textPositionClass(currentSlide), verticalPositionClass(currentSlide), textAlignmentClass(currentSlide)]"
                            :style="{ color: currentSlide.text_color || '#ffffff' }"
                        >
                            <div class="w-full max-w-3xl">
                                <p v-if="currentSlide.subtitle" class="mb-3 text-xs font-semibold uppercase tracking-[0.2em] opacity-90 sm:text-sm">
                                    {{ currentSlide.subtitle }}
                                </p>
                                <h2 class="text-3xl font-semibold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                                    {{ currentSlide.title || store.name }}
                                </h2>
                                <p v-if="currentSlide.description" class="mt-4 max-w-2xl text-sm leading-6 opacity-90 sm:mt-5 sm:text-base sm:leading-7">
                                    {{ currentSlide.description }}
                                </p>
                                <a
                                    v-if="safeDestination(currentSlide.button_link) && currentSlide.button_label && (!preview || page.props.publicThemePreview)"
                                    :href="safeDestination(currentSlide.button_link)"
                                    class="btn-primary mt-6 w-fit !border-white !bg-white !text-slate-950 hover:!bg-slate-100"
                                >
                                    {{ currentSlide.button_label }}
                                    <Icon name="arrow" :size="17" />
                                </a>
                                <span
                                    v-else-if="preview && safeDestination(currentSlide.button_link) && currentSlide.button_label"
                                    class="btn-primary mt-6 w-fit !border-white !bg-white !text-slate-950"
                                >{{ currentSlide.button_label }} <Icon name="arrow" :size="17" /></span>
                            </div>
                        </div>
                    </article>
                </Transition>
                <div v-if="slides.length > 1 && settings.show_arrows !== false" data-preview-interactive class="pointer-events-none absolute inset-x-0 top-1/2 z-20 flex -translate-y-1/2 justify-between px-3 sm:px-5">
                    <button type="button" class="pointer-events-auto flex size-10 items-center justify-center rounded-full border border-white/70 bg-white/90 text-slate-900 shadow-lg transition hover:bg-white disabled:opacity-40 sm:size-12" :aria-label="t(&quot;Previous banner&quot;)" :disabled="settings.infinite_loop === false && slide === 0" @click="previousSlide">
                        <Icon name="arrow" :size="19" class="rotate-180" />
                    </button>
                    <button type="button" class="pointer-events-auto flex size-10 items-center justify-center rounded-full border border-white/70 bg-white/90 text-slate-900 shadow-lg transition hover:bg-white disabled:opacity-40 sm:size-12" :aria-label="t(&quot;Next banner&quot;)" :disabled="settings.infinite_loop === false && slide === slides.length - 1" @click="nextSlide">
                        <Icon name="arrow" :size="19" />
                    </button>
                </div>
                <div v-if="slides.length > 1 && settings.show_dots !== false" data-preview-interactive class="absolute bottom-4 start-1/2 z-20 flex -translate-x-1/2 items-center gap-2 rounded-full bg-black/25 px-3 py-2 backdrop-blur-sm">
                    <button
                        v-for="(item, index) in slides"
                        :key="item.stable_key || index"
                        type="button"
                        class="size-2.5 rounded-full border border-white/80 transition sm:size-3"
                        :class="slide === index ? 'scale-110 bg-white' : 'bg-white/40 hover:bg-white/80'"
                        :aria-label="'Show banner ' + (index + 1)"
                        :aria-current="slide === index ? 'true' : undefined"
                        @click="goToSlide(index)"
                    ></button>
                </div>
            </div>
        </section>

        <section
            v-else-if="
                [
                    'featured_products',
                    'bestsellers',
                    'new_arrivals',
                    'restaurant_menu',
                ].includes(section.key)
            "
            class="theme-product-section mx-auto max-w-7xl px-4 py-12 sm:px-6"
            :aria-label="settings.title || section.key.replaceAll('_', ' ')"
        >
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p
                        class="text-xs font-semibold uppercase tracking-[.18em] text-[var(--brand-text)]"
                    >
                        {{ store.name }}
                    </p>
                    <h2
                        class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl"
                    >
                        {{ settings.title || section.key.replaceAll("_", " ") }}
                    </h2>
                    <p
                        v-if="settings.description"
                        class="mt-2 text-sm text-slate-600"
                    >
                        {{ settings.description }}
                    </p>
                </div>
                <Link
                    v-if="!preview"
                    :href="route('shop.products', store.slug)"
                    class="text-sm font-semibold text-[var(--brand-text)]"
                    >{{ t('View all →') }}</Link
                >
            </div>
            <div
                class="grid"
                :class="[
                    columnClass,
                    layout === 'split'
                        ? 'grid-cols-1 gap-5'
                        : layout === 'grid'
                          ? 'grid-cols-2 gap-3'
                          : 'grid-cols-2 gap-6 sm:gap-10',
                ]"
            >
                <ProductCard
                    v-for="product in products"
                    :key="product.id"
                    :product="product"
                    :store="store"
                    :preview="preview"
                    :display="layout === 'split' ? 'list' : 'card'"
                    :restaurant="store.store_type?.slug === 'restaurant'"
                />
            </div>
        </section>

        <section
            v-else-if="section.key === 'restaurant_offers'"
            class="mx-auto max-w-7xl px-4 py-12 sm:px-6"
        >
            <h2 class="mb-6 text-2xl font-semibold">
                {{ settings.title || t('Current offers') }}
            </h2>
            <div class="grid gap-4" :class="columnClass">
                <div
                    v-for="offer in section.data?.offers || []"
                    :key="offer.id"
                    class="rounded-2xl border border-slate-200 bg-[var(--wash)] p-6"
                >
                    <p
                        class="text-sm font-semibold uppercase tracking-widest text-[var(--brand-text)]"
                    >
                        {{ offer.code }}
                    </p>
                    <p class="mt-3 text-xl font-semibold">
                        {{
                            offer.type === "percent"
                                ? `${offer.value / 100}% off`
                                : `${money(offer.value, store.currency)} off`
                        }}
                    </p>
                    <p
                        v-if="offer.minimum_minor"
                        class="mt-2 text-sm text-slate-600"
                    >{{ t('Minimum order applies') }}</p>
                </div>
            </div>
        </section>

        <section
            v-else-if="section.key === 'categories'"
            class="theme-categories mx-auto max-w-7xl px-4 py-12 sm:px-6"
            :data-layout="layout"
        >
            <h2 class="mb-7 text-2xl font-semibold tracking-tight">
                {{ settings.title || t('Explore categories') }}
            </h2>
            <div
                class="grid gap-4"
                :class="[
                    columnClass,
                    layout === 'split'
                        ? 'grid-cols-1'
                        : 'grid-cols-2 sm:grid-cols-3',
                ]"
            >
                <Link
                    v-for="category in categories"
                    :key="category.id"
                    :href="
                        route('shop.products', {
                            store: store.slug,
                            category: category.id,
                        })
                    "
                    class="theme-category-card group overflow-hidden border border-slate-200 bg-white text-sm transition hover:border-[var(--brand)] hover:shadow-md"
                    ><img
                        v-if="category.image_url"
                        :src="category.image_url"
                        :alt="category.name"
                        width="560"
                        height="420"
                        loading="lazy"
                        class="theme-category-image aspect-[4/3] w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                    />
                    <div class="theme-category-copy p-5">
                        <span class="font-semibold"
                            >{{ category.name }}
                            <span aria-hidden="true">↗</span></span
                        >
                        <p
                            v-if="layout === 'split' && category.description"
                            class="mt-3 text-sm font-normal leading-6 text-slate-600"
                        >
                            {{ category.description }}
                        </p>
                    </div></Link
                >
            </div>
        </section>

        <section
            v-else-if="
                section.key === 'promotion' ||
                section.key === 'text_image' ||
                section.key === 'custom_content'
            "
            class="theme-editorial-section mx-auto max-w-7xl px-4 py-12 sm:px-6"
        >
            <div
                class="grid items-center gap-8 rounded-3xl bg-[var(--wash)] p-8"
                :class="[
                    mediaLayoutClass,
                    layout === 'grid' ? 'md:p-8' : 'md:p-12',
                ]"
            >
                <div>
                    <p
                        v-if="settings.eyebrow"
                        class="mb-3 text-xs font-semibold uppercase tracking-[.18em] text-[var(--brand-text)]"
                    >
                        {{ settings.eyebrow }}
                    </p>
                    <h2
                        class="text-2xl font-semibold tracking-tight sm:text-3xl"
                    >
                        {{ settings.title }}
                    </h2>
                    <p
                        v-if="settings.description || settings.body"
                        class="mt-4 whitespace-pre-line leading-7 text-slate-700"
                    >
                        {{ settings.description || settings.body }}
                    </p>
                    <a
                        v-if="safeButton && (!preview || page.props.publicThemePreview)"
                        :href="safeButton"
                        class="btn-primary mt-6 inline-flex"
                        >{{ settings.button_label || t('Learn more') }}</a
                    >
                </div>
                <img
                    v-if="settings.image_asset_id"
                    :src="media(settings.image_asset_id)"
                    :alt="settings.alt_text || ''"
                    width="720"
                    height="480"
                    loading="lazy"
                    class="max-h-96 w-full rounded-2xl object-cover"
                />
            </div>
        </section>

        <section
            v-else-if="section.key === 'gallery'"
            class="mx-auto max-w-7xl px-4 py-12 sm:px-6"
        >
            <h2 class="mb-6 text-2xl font-semibold">{{ settings.title }}</h2>
            <div class="grid grid-cols-2 gap-4" :class="columnClass">
                <template
                    v-for="(item, index) in settings.items || []"
                    :key="index"
                    ><img
                        v-if="item.image_asset_id"
                        :src="media(item.image_asset_id, 'medium')"
                        :alt="item.alt_text || ''"
                        width="480"
                        height="360"
                        loading="lazy"
                        class="aspect-[4/3] w-full rounded-2xl object-cover"
                /></template>
            </div>
        </section>

        <section
            v-else-if="section.key === 'testimonials'"
            class="mx-auto max-w-7xl px-4 py-12 sm:px-6"
        >
            <h2 class="mb-6 text-2xl font-semibold">
                {{ settings.title || t('Customer reviews') }}
            </h2>
            <div class="grid gap-4 md:grid-cols-3">
                <blockquote
                    v-for="review in section.data?.reviews || []"
                    :key="review.id"
                    class="rounded-2xl border border-slate-200 bg-white p-6"
                >
                    <p
                        class="text-[var(--brand-text)]"
                        :aria-label="`${review.rating} out of 5 stars`"
                    >
                        {{ "★".repeat(review.rating) }}
                    </p>
                    <p class="mt-3 text-sm leading-7 text-slate-700">
                        {{ review.body }}
                    </p>
                </blockquote>
            </div>
        </section>

        <section
            v-else-if="section.key === 'contact'"
            class="mx-auto max-w-7xl px-4 py-12 sm:px-6"
        >
            <h2 class="text-2xl font-semibold">
                {{ settings.title || t('Get in touch') }}
            </h2>
            <p v-if="settings.description" class="mt-3 text-slate-600">
                {{ settings.description }}
            </p>
            <div class="mt-6 flex flex-wrap gap-5 text-sm">
                <a
                    v-if="store.settings?.support_email"
                    :href="`mailto:${store.settings.support_email}`"
                    class="text-[var(--brand-text)] underline"
                    >{{ store.settings.support_email }}</a
                ><span v-if="store.settings?.phone">{{
                    store.settings.phone
                }}</span
                ><span v-if="store.settings?.address">{{
                    store.settings.address
                }}</span>
            </div>
        </section>

        <section
            v-else-if="section.key === 'faq'"
            class="mx-auto max-w-4xl px-4 py-12 sm:px-6"
        >
            <h2 class="mb-6 text-2xl font-semibold">
                {{ settings.title || t('Frequently asked questions') }}
            </h2>
            <details
                v-for="(item, index) in settings.items?.length
                    ? settings.items
                    : section.data?.faqs || []"
                :key="item.id || index"
                class="border-b border-slate-200 py-5"
            >
                <summary data-preview-interactive class="cursor-pointer font-medium">
                    {{ item.question }}
                </summary>
                <p
                    class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600"
                >
                    {{ item.answer }}
                </p>
            </details>
        </section>
    </div>
</template>
