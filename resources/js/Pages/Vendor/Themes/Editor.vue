<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import ConfirmDialog from "@/Components/ConfirmDialog.vue";
import SectionItemsEditor from "@/Components/SectionItemsEditor.vue";
import NavigationMenuBuilder from "@/Components/NavigationMenuBuilder.vue";
import SectionLayoutControls from "@/Components/SectionLayoutControls.vue";
import SectionSourcePicker from "@/Components/SectionSourcePicker.vue";
import { uuid } from "@/Composables/useUuid";
const props = defineProps({
    store: Object,
    installation: Object,
    draft: Object,
    templates: Array,
    assets: Array,
    generation: Number,
    canPublish: Boolean,
    menuSection: String,
});
const editorTitle = computed(() => props.menuSection ? `${props.menuSection === "header" ? "Header" : "Footer"} menu` : `Customize ${props.installation.name}`);
const inertiaPage = usePage();
const clone = (value) => JSON.parse(JSON.stringify(value));
const document = ref(clone(props.draft));
const media = ref(clone(props.assets));
const selectedPage = ref(0);
const selectedSection = ref(null);
const activePane = ref(props.menuSection ? "pages" : "inspector");
const width = ref("desktop");
const previewUrl = ref(null);
const busy = ref(false);
const errors = ref({});
const confirmAction = ref(null);
const dragFrom = ref(null);
const uploading = ref(false);
const pendingAsset = ref(null);
const currentPage = computed(() => document.value.pages[selectedPage.value]);
const currentSection = computed(
    () => currentPage.value?.sections[selectedSection.value] || null,
);
const dirty = computed(
    () => JSON.stringify(document.value) !== JSON.stringify(props.draft),
);
const previewWidth = computed(
    () => ({ mobile: "390px", tablet: "768px", desktop: "100%" })[width.value],
);
const pageHref = (page) =>
    page.slug === "__home__"
        ? route("shop.home", props.store.slug)
        : route("shop.page", [props.store.slug, page.slug]);
const templateLabel = (template) =>
    template?.key === "slider" ? "Banner Carousel" : template?.name;
watch(
    () => props.draft,
    (draft) => {
        document.value = clone(draft);
        selectedPage.value = Math.min(
            selectedPage.value,
            draft.pages.length - 1,
        );
        selectedSection.value = null;
        errors.value = {};
    },
);
watch(
    () => props.assets,
    (assets) => {
        media.value = clone(assets);
    },
);
watch(
    () => inertiaPage.props.flash?.previewUrl,
    (url) => {
        if (url) previewUrl.value = url;
    },
);
function beforeUnload(event) {
    if (dirty.value) {
        event.preventDefault();
        event.returnValue = "";
    }
}
window.addEventListener("beforeunload", beforeUnload);
onBeforeUnmount(() => window.removeEventListener("beforeunload", beforeUnload));
function payload() {
    return {
        lock_version: document.value.lock_version,
        tokens: document.value.tokens,
        system_layouts: document.value.system_layouts,
        pages: document.value.pages.map((page) => ({
            page_id: page.page_id || undefined,
            title: page.title,
            slug: page.slug,
            visibility: page.visibility,
            visible_from: page.visible_from || null,
            seo_title: page.seo_title || null,
            seo_description: page.seo_description || null,
            robots_noindex: !!page.robots_noindex,
            layout_key: page.layout_key || "standard",
            sections: page.sections.map((section) => ({
                template_id: section.template_id,
                stable_key: section.stable_key || undefined,
                enabled: section.enabled,
                visible_from: section.visible_from || null,
                visible_until: section.visible_until || null,
                settings: section.settings || {},
                source: section.source || {},
                responsive: section.responsive || {},
            })),
        })),
        menus: document.value.menus.map((menu) => ({
            key: menu.key,
            name: menu.name,
            items: menu.items,
        })),
    };
}
function save() {
    busy.value = true;
    router.put(
        route("vendor.themes.draft.save", [
            props.store.slug,
            props.installation.id,
        ]),
        payload(),
        {
            preserveScroll: true,
            onError: (issues) => (errors.value = issues),
            onFinish: () => (busy.value = false),
        },
    );
}
function preview() {
    busy.value = true;
    router.post(
        route("vendor.themes.preview.create", [
            props.store.slug,
            props.installation.id,
        ]),
        payload(),
        {
            preserveScroll: true,
            onError: (issues) => (errors.value = issues),
            onFinish: () => (busy.value = false),
        },
    );
}
function publish() {
    if (dirty.value) {
        errors.value = { document: "Save your changes before publishing." };
        return;
    }
    busy.value = true;
    router.post(
        route("vendor.themes.publish", [
            props.store.slug,
            props.installation.id,
        ]),
        {
            generation: props.generation,
            lock_version: document.value.lock_version,
            idempotency_key: uuid(),
        },
        {
            onError: (issues) => (errors.value = issues),
            onFinish: () => (busy.value = false),
        },
    );
}
function reset() {
    busy.value = true;
    router.post(
        route("vendor.themes.reset", [props.store.slug, props.installation.id]),
        {
            lock_version: document.value.lock_version,
            mode:
                confirmAction.value === "reset-default"
                    ? "defaults"
                    : "published",
        },
        {
            onFinish: () => {
                busy.value = false;
                confirmAction.value = null;
            },
        },
    );
}
function addPage() {
    document.value.pages.push({
        title: "New page",
        slug: `page-${document.value.pages.length + 1}`,
        visibility: "hidden",
        seo_title: "",
        seo_description: "",
        robots_noindex: false,
        layout_key: "standard",
        sections: [],
    });
    selectedPage.value = document.value.pages.length - 1;
    selectedSection.value = null;
    activePane.value = "inspector";
}
function removePage() {
    if (currentPage.value?.slug === "__home__") return;
    document.value.pages.splice(selectedPage.value, 1);
    selectedPage.value = 0;
    selectedSection.value = null;
    confirmAction.value = null;
}
function addSection(template) {
    const settings = clone(template.default_settings || {});
    if (template.key === "slider") {
        Object.assign(settings, {
            title: settings.title || "Banner Carousel",
            layout: settings.layout || "standard",
            spacing: settings.spacing || "medium",
            items: settings.items || [],
            autoplay: settings.autoplay ?? true,
            autoplay_speed: settings.autoplay_speed || 5000,
            transition: settings.transition || "fade",
            transition_duration: settings.transition_duration || 650,
            show_arrows: settings.show_arrows ?? true,
            show_dots: settings.show_dots ?? true,
            infinite_loop: settings.infinite_loop ?? true,
            desktop_height: settings.desktop_height || 520,
            mobile_height: settings.mobile_height || 420,
            full_width: settings.full_width ?? false,
        });
    }
    currentPage.value.sections.push({
        stable_key: uuid(),
        template_id: template.id,
        key: template.key,
        enabled: true,
        settings,
        source: {},
        responsive: {},
    });
    selectedSection.value = currentPage.value.sections.length - 1;
    activePane.value = "inspector";
}
function moveSection(index, direction) {
    const to = index + direction;
    if (to < 0 || to >= currentPage.value.sections.length) return;
    const sections = currentPage.value.sections;
    [sections[index], sections[to]] = [sections[to], sections[index]];
    selectedSection.value = to;
}
function dropSection(to) {
    const from = dragFrom.value;
    if (from === null || from === to) return;
    const [section] = currentPage.value.sections.splice(from, 1);
    currentPage.value.sections.splice(to, 0, section);
    selectedSection.value = to;
    dragFrom.value = null;
}
function addMenuItem(menu) {
    menu.items.push({
        label: "New link",
        target_type: "route",
        target: { name: "home" },
        enabled: true,
        open_in_new_tab: false,
    });
}
function targetChanged(item) {
    item.target =
        item.target_type === "route"
            ? { name: "home" }
            : item.target_type === "external"
              ? { url: "https://" }
              : item.target_type === "email" || item.target_type === "phone"
                ? { value: "" }
                : { id: null };
}
function upload(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    const form = new FormData();
    form.append("image", file);
    form.append("alt_text", file.name);
    uploading.value = true;
    router.post(route("vendor.themes.assets.upload", props.store.slug), form, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            uploading.value = false;
            event.target.value = "";
        },
    });
}
function saveAsset(asset) {
    router.patch(
        route("vendor.themes.assets.update", [props.store.slug, asset.id]),
        { alt_text: asset.alt_text || null },
        { preserveScroll: true },
    );
}
function removeAsset() {
    if (!pendingAsset.value) return;
    router.delete(
        route("vendor.themes.assets.destroy", [
            props.store.slug,
            pendingAsset.value.id,
        ]),
        {
            preserveScroll: true,
            onFinish: () => {
                pendingAsset.value = null;
            },
        },
    );
}
</script>

<template>
    <div>
        <Head :title="editorTitle" /><WorkspaceLayout
            :store="store"
            :title="editorTitle"
            :description="t(&quot;Changes stay private until you publish.&quot;)"
        >
            <div class="mx-auto max-w-[1800px] space-y-5">
                <div
                    class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
                >
                    <div class="flex items-center gap-3">
                        <Link
                            :href="route('vendor.themes.index', store.slug)"
                            class="rounded-lg px-2 py-2 text-sm text-slate-600 hover:bg-slate-100"
                            >{{ t('← Themes') }}</Link
                        ><span class="text-sm font-semibold">{{
                            installation.theme?.name
                        }}</span
                        ><span
                            class="rounded-full px-2.5 py-1 text-xs font-medium"
                            :class="
                                dirty
                                    ? 'bg-amber-100 text-amber-900'
                                    : 'bg-emerald-100 text-emerald-800'
                            "
                            >{{
                                dirty ? t('Unsaved changes') : t('Draft saved')
                            }}</span
                        >
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="btn-secondary"
                            :disabled="busy"
                            @click="preview"
                        >{{ t('Preview') }}</button
                        ><button
                            type="button"
                            class="btn-secondary"
                            :disabled="busy"
                            @click="confirmAction = 'reset'"
                        >{{ t('Reset draft') }}</button
                        ><button
                            type="button"
                            class="btn-secondary"
                            :disabled="busy"
                            @click="confirmAction = 'reset-default'"
                        >{{ t('Theme defaults') }}</button
                        ><button
                            type="button"
                            class="btn-secondary"
                            :disabled="busy || !dirty"
                            @click="save"
                        >
                            {{ busy ? t('Working…') : t('Save draft') }}</button
                        ><button
                            v-if="canPublish"
                            type="button"
                            class="btn-primary"
                            :disabled="busy || dirty"
                            @click="confirmAction = 'publish'"
                        >{{ t('Publish') }}</button>
                    </div>
                </div>
                <div
                    v-if="Object.keys(errors).length"
                    role="alert"
                    class="rounded-2xl border border-eed-200 bg-red-50 p-4 text-sm text-red-800"
                >
                    <p v-for="(message, key) in errors" :key="key">
                        <strong>{{ key }}</strong
                        >: {{ message }}
                    </p>
                </div>
                <section v-if="menuSection" class="rounded-2xl border border-slate-200 bg-white p-5">
                    <label class="block text-sm font-medium">
                        {{ menuSection === 'header' ? t('Header') : t('Footer') }}{{ t('layout') }}<select v-model="document.tokens[`${menuSection}_layout`]" class="mt-2 block w-full sm:w-64">
                            <option value="standard">{{ t('Standard') }}</option>
                            <option v-if="menuSection === 'header'" value="centered">{{ t('Centered') }}</option>
                            <option v-else value="columns">{{ t('Columns') }}</option>
                        </select>
                    </label>
                </section>
                <NavigationMenuBuilder
                    v-if="menuSection"
                    :section="menuSection"
                    :menus="document.menus"
                    :pages="document.pages"
                    :store="store"
                />
                <div
                    class="grid gap-5"
                    :class="menuSection ? 'xl:grid-cols-[280px_minmax(0,1fr)_330px]' : 'xl:grid-cols-[minmax(0,1fr)_330px]'"
                >
                    <aside
                        v-if="menuSection"
                        class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
                        :class="activePane === 'pages' ? '' : 'hidden xl:block'"
                    >
                        <div class="mb-5 flex items-center justify-between">
                            <h2 class="font-semibold">{{ t('Pages') }}</h2>
                            <button
                                type="button"
                                class="rounded-lg border px-2 py-1 text-xs font-semibold hover:bg-slate-50"
                                @click="addPage"
                            >{{ t('+ Add') }}</button>
                        </div>
                        <p class="mb-4 text-sm text-slate-500">{{ t('Pages are shared by the header and footer. Save a new page before choosing it as a menu link destination.') }}</p>
                        <div class="space-y-1">
                            <button
                                v-for="(item, index) in document.pages"
                                :key="item.page_id || item.slug"
                                type="button"
                                class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-start text-sm"
                                :class="
                                    selectedPage === index
                                        ? 'bg-[var(--wash)] font-semibold text-[var(--brand-text)]'
                                        : 'hover:bg-slate-50'
                                "
                                @click="
                                    selectedPage = index;
                                    selectedSection = null;
                                "
                            >
                                {{ item.title
                                }}<span class="text-xs opacity-60">{{
                                    item.visibility === "hidden" ? t('Draft') : ""
                                }}</span>
                            </button>
                        </div>
                        <div class="mt-7 border-t pt-5">
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="text-sm font-semibold">{{ t('Sections') }}</h3>
                                <span class="text-xs text-slate-500">{{
                                    currentPage?.sections.length || 0
                                }}</span>
                            </div>
                            <div
                                v-for="(
                                    section, index
                                ) in currentPage?.sections || []"
                                :key="section.stable_key"
                                draggable="true"
                                @dragstart="dragFrom = index"
                                @dragover.prevent
                                @drop.prevent="dropSection(index)"
                                class="mb-2 flex items-center gap-1 rounded-xl border p-2 text-sm"
                                :class="
                                    selectedSection === index
                                        ? 'border-[var(--brand)]'
                                        : 'border-slate-200'
                                "
                            >
                                <button
                                    type="button"
                                    class="min-w-0 flex-1 truncate text-start"
                                    @click="
                                        selectedSection = index;
                                        activePane = 'inspector';
                                    "
                                >
                                    {{
                                        templateLabel(templates.find(
                                            (t) => t.id === section.template_id,
                                        )) || section.key
                                    }}</button
                                ><button
                                    type="button"
                                    class="px-1"
                                    :disabled="index === 0"
                                    :aria-label="`Move section ${index + 1} up`"
                                    @click="moveSection(index, -1)"
                                >
                                    ↑</button
                                ><button
                                    type="button"
                                    class="px-1"
                                    :disabled="
                                        index ===
                                        currentPage.sections.length - 1
                                    "
                                    :aria-label="`Move section ${index + 1} down`"
                                    @click="moveSection(index, 1)"
                                >
                                    ↓
                                </button>
                            </div>
                            <details class="mt-4">
                                <summary
                                    class="cursor-pointer rounded-xl border border-dashed p-3 text-center text-sm font-medium"
                                >{{ t('+ Add a section') }}</summary>
                                <div
                                    class="mt-2 max-h-72 space-y-1 overflow-auto"
                                >
                                    <button
                                        v-for="template in templates"
                                        :key="template.id"
                                        type="button"
                                        class="block w-full rounded-lg px-3 py-2 text-start text-sm hover:bg-slate-100"
                                        @click="addSection(template)"
                                    >
                                        {{ templateLabel(template) }}
                                    </button>
                                </div>
                            </details>
                        </div>
                    </aside>
                    <section
                        class="min-w-0 rounded-2xl border border-slate-200 bg-slate-100 p-3 shadow-sm"
                        :class="
                            activePane === 'preview' ? '' : 'hidden xl:block'
                        "
                    >
                        <div
                            class="mb-3 flex flex-wrap items-center justify-between gap-3"
                        >
                            <p class="text-sm font-semibold text-slate-600">{{ t('Private preview') }}<span v-if="dirty" class="text-amber-700"
                                    >{{ t('· unsaved snapshot') }}</span
                                >
                            </p>
                            <div class="flex gap-1">
                                <button
                                    v-for="size in [
                                        'mobile',
                                        'tablet',
                                        'desktop',
                                    ]"
                                    :key="size"
                                    type="button"
                                    class="rounded-lg px-3 py-1.5 text-xs capitalize"
                                    :class="
                                        width === size
                                            ? 'bg-white shadow'
                                            : 'text-slate-600'
                                    "
                                    @click="width = size"
                                >
                                    {{ size }}
                                </button>
                            </div>
                        </div>
                        <div
                            class="mx-auto overflow-hidden rounded-xl bg-white shadow-lg"
                            :style="{ maxWidth: previewWidth }"
                        >
                            <iframe
                                v-if="previewUrl"
                                :key="previewUrl"
                                :src="`${previewUrl}?page=${encodeURIComponent(currentPage?.slug || '__home__')}`"
                                :title="t(&quot;Private storefront design preview&quot;)"
                                sandbox="allow-same-origin allow-scripts"
                                class="h-[730px] w-full border-0"
                            />
                            <div
                                v-else
                                class="flex h-[600px] flex-col items-center justify-center px-6 text-center"
                            >
                                <h2 class="text-xl font-semibold">{{ t('See your changes as customers will') }}</h2>
                                <p class="mt-3 max-w-sm text-sm text-slate-600">{{ t('Preview creates a private snapshot. Your live site stays unchanged.') }}</p>
                                <button
                                    type="button"
                                    class="btn-primary mt-5"
                                    @click="preview"
                                >{{ t('Open preview') }}</button>
                            </div>
                        </div>
                    </section>
                    <aside
                        class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                        :class="
                            activePane === 'inspector' ? '' : 'hidden xl:block'
                        "
                    >
                        <div class="mb-5 flex items-center justify-between">
                            <h2 class="font-semibold">
                                {{
                                    currentSection ? t('Section') : menuSection ? t('Page settings') : t('Design')
                                }}
                            </h2>
                            <button
                                v-if="currentSection"
                                type="button"
                                class="text-sm text-slate-500 underline"
                                @click="selectedSection = null"
                            >{{ t('Page settings') }}</button>
                        </div>
                        <div v-if="currentSection" class="space-y-4">
                            <label class="flex items-center gap-2 text-sm"
                                ><input
                                    v-model="currentSection.enabled"
                                    type="checkbox"
                                />{{ t('Enabled') }}</label
                            ><label class="block text-sm font-medium"
                                >{{ currentSection.key === 'slider' ? t('Carousel label') : t('Title') }}<input
                                    v-model="currentSection.settings.title"
                                    class="mt-1 w-full"
                                    maxlength="200" /></label
                            ><label v-if="currentSection.key !== 'slider'" class="block text-sm font-medium"
                                >{{ t('Eyebrow') }}<input
                                    v-model="currentSection.settings.eyebrow"
                                    class="mt-1 w-full"
                                    maxlength="100" /></label
                            ><label v-if="currentSection.key !== 'slider'" class="block text-sm font-medium"
                                >{{ t('Description') }}<textarea
                                    v-model="
                                        currentSection.settings.description
                                    "
                                    class="mt-1 w-full"
                                    rows="3"
                                    maxlength="2000"
                                ></textarea></label
                            ><label
                                v-if="
                                    [
                                        'text_image',
                                        'custom_content',
                                        'faq',
                                    ].includes(currentSection.key)
                                "
                                class="block text-sm font-medium"
                                >{{ t('Body') }}<textarea
                                    v-model="currentSection.settings.body"
                                    class="mt-1 w-full"
                                    rows="6"
                                    maxlength="10000"
                                ></textarea></label
                            ><template
                                v-if="
                                    [
                                        'hero',
                                        'promotion',
                                        'text_image',
                                        'gallery',
                                        'custom_content',
                                    ].includes(currentSection.key)
                                "
                                ><label class="block text-sm font-medium"
                                    >{{ t('Image') }}<select
                                        v-model="
                                            currentSection.settings
                                                .image_asset_id
                                        "
                                        class="mt-1 w-full"
                                    >
                                        <option :value="null">{{ t('No image') }}</option>
                                        <option
                                            v-for="asset in assets"
                                            :key="asset.id"
                                            :value="asset.id"
                                        >
                                            {{ asset.original_name }}
                                        </option>
                                    </select></label
                                ><label class="block text-sm font-medium"
                                    >{{ t('Image description') }}<input
                                        v-model="
                                            currentSection.settings.alt_text
                                        "
                                        class="mt-1 w-full"
                                        maxlength="250" /></label></template
                            ><label v-if="currentSection.key !== 'slider'" class="block text-sm font-medium"
                                >{{ t('Button label') }}<input
                                    v-model="
                                        currentSection.settings.button_label
                                    "
                                    class="mt-1 w-full"
                                    maxlength="100" /></label
                            ><label v-if="currentSection.key !== 'slider'" class="block text-sm font-medium"
                                >{{ t('Button link') }}<input
                                    v-model="
                                        currentSection.settings.button_link
                                    "
                                    class="mt-1 w-full"
                                    :placeholder="t(&quot;/products or https://…&quot;)"
                                    maxlength="300" /></label
                            ><label
                                v-if="
                                    [
                                        'featured_products',
                                        'new_arrivals',
                                        'bestsellers',
                                        'restaurant_menu',
                                    ].includes(currentSection.key)
                                "
                                class="block text-sm font-medium"
                                >{{ t('Maximum products') }}<input
                                    v-model.number="
                                        currentSection.settings.limit
                                    "
                                    type="number"
                                    min="1"
                                    max="24"
                                    class="mt-1 w-full" /></label
                            ><section
                                v-if="currentSection.key === 'slider'"
                                class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-3"
                            >
                                <h3 class="text-sm font-semibold">{{ t('Carousel settings') }}</h3>
                                <label class="flex items-center gap-2 text-xs">
                                    <input
                                        type="checkbox"
                                        :checked="currentSection.settings.autoplay ?? true"
                                        @change="currentSection.settings.autoplay = $event.target.checked"
                                    />{{ t('Autoplay slides') }}</label>
                                <label class="block text-xs">{{ t('Autoplay speed (milliseconds)') }}<input
                                        type="number"
                                        min="1500"
                                        max="15000"
                                        step="500"
                                        class="mt-1 w-full"
                                        :value="currentSection.settings.autoplay_speed || 5000"
                                        @input="currentSection.settings.autoplay_speed = Number($event.target.value)"
                                    />
                                </label>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="block text-xs">{{ t('Transition') }}<select
                                            class="mt-1 w-full"
                                            :value="currentSection.settings.transition || 'fade'"
                                            @change="currentSection.settings.transition = $event.target.value"
                                        >
                                            <option value="fade">{{ t('Fade') }}</option>
                                            <option value="slide">{{ t('Slide') }}</option>
                                        </select>
                                    </label>
                                    <label class="block text-xs">{{ t('Duration (ms)') }}<input
                                            type="number"
                                            min="150"
                                            max="2000"
                                            step="50"
                                            class="mt-1 w-full"
                                            :value="currentSection.settings.transition_duration || 650"
                                            @input="currentSection.settings.transition_duration = Number($event.target.value)"
                                        />
                                    </label>
                                </div>
                                <div class="grid grid-cols-2 gap-x-3 gap-y-2">
                                    <label class="flex items-center gap-2 text-xs">
                                        <input type="checkbox" :checked="currentSection.settings.show_arrows ?? true" @change="currentSection.settings.show_arrows = $event.target.checked" />{{ t('Navigation arrows') }}</label>
                                    <label class="flex items-center gap-2 text-xs">
                                        <input type="checkbox" :checked="currentSection.settings.show_dots ?? true" @change="currentSection.settings.show_dots = $event.target.checked" />{{ t('Pagination dots') }}</label>
                                    <label class="flex items-center gap-2 text-xs">
                                        <input type="checkbox" :checked="currentSection.settings.infinite_loop ?? true" @change="currentSection.settings.infinite_loop = $event.target.checked" />{{ t('Infinite loop') }}</label>
                                    <label class="flex items-center gap-2 text-xs">
                                        <input type="checkbox" :checked="currentSection.settings.full_width ?? false" @change="currentSection.settings.full_width = $event.target.checked" />{{ t('Full-width layout') }}</label>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="block text-xs">{{ t('Desktop height (px)') }}<input type="number" min="320" max="900" class="mt-1 w-full" :value="currentSection.settings.desktop_height || 520" @input="currentSection.settings.desktop_height = Number($event.target.value)" />
                                    </label>
                                    <label class="block text-xs">{{ t('Mobile height (px)') }}<input type="number" min="260" max="700" class="mt-1 w-full" :value="currentSection.settings.mobile_height || 420" @input="currentSection.settings.mobile_height = Number($event.target.value)" />
                                    </label>
                                </div>
                                <p class="text-[11px] leading-4 text-slate-500">{{ t('Mobile-specific images and text placement can be set on each slide. Reorder slides in the slide list below.') }}</p>
                            </section>
                            <SectionItemsEditor
                                :section="currentSection"
                                :assets="assets"
                                :store="store"
                            /><SectionSourcePicker
                                :section="currentSection"
                                :store="store"
                            /><SectionLayoutControls
                                :section="currentSection"
                                :allowed-layouts="
                                    templates.find(
                                        (template) =>
                                            template.id ===
                                            currentSection.template_id,
                                    )?.allowed_layouts || ['standard']
                                "
                            /><button
                                type="button"
                                class="btn-danger w-full"
                                @click="
                                    currentPage.sections.splice(
                                        selectedSection,
                                        1,
                                    );
                                    selectedSection = null;
                                "
                            >{{ t('Remove section') }}</button>
                        </div>
                        <div v-else class="space-y-6">
                            <div v-if="!menuSection" class="space-y-3">
                                <h3 class="text-sm font-semibold">{{ t('Appearance') }}</h3>
                                <label
                                    v-for="[key, label] in [
                                        ['primary', 'Primary color'],
                                        ['secondary', 'Secondary color'],
                                        ['surface', 'Surface color'],
                                    ]"
                                    :key="key"
                                    class="flex items-center justify-between gap-3 text-sm"
                                    >{{ label
                                    }}<input
                                        v-model="document.tokens[key]"
                                        type="color"
                                        class="h-10 w-16 cursor-pointer" /></label
                                ><label class="block text-sm"
                                    >{{ t('Font') }}<select
                                        v-model="document.tokens.font"
                                        class="mt-1 w-full"
                                    >
                                        <option value="system">{{ t('System sans') }}</option>
                                        <option value="serif">{{ t('Editorial serif') }}</option>
                                        <option value="sans">{{ t('Modern sans') }}</option>
                                    </select></label
                                ><label class="block text-sm"
                                    >{{ t('Corners') }}<select
                                        v-model="document.tokens.radius"
                                        class="mt-1 w-full"
                                    >
                                        <option value="sharp">{{ t('Sharp') }}</option>
                                        <option value="rounded">{{ t('Rounded') }}</option>
                                        <option value="soft">{{ t('Soft') }}</option>
                                    </select></label
                                ><label class="block text-sm"
                                    >{{ t('Button style') }}<select
                                        v-model="document.tokens.button_style"
                                        class="mt-1 w-full"
                                    >
                                        <option value="solid">{{ t('Solid') }}</option>
                                        <option value="outline">{{ t('Outline') }}</option>
                                    </select></label
                                ><label class="block text-sm"
                                    >{{ t('Product image shape') }}<select
                                        v-model="document.tokens.product_ratio"
                                        class="mt-1 w-full"
                                    >
                                        <option value="portrait">{{ t('Portrait') }}</option>
                                        <option value="square">{{ t('Square') }}</option>
                                        <option value="landscape">{{ t('Landscape') }}</option>
                                    </select></label
                                ><label class="block text-sm"
                                    >{{ t('Grid density') }}<select
                                        v-model="document.tokens.grid_density"
                                        class="mt-1 w-full"
                                    >
                                        <option value="comfortable">{{ t('Comfortable') }}</option>
                                        <option value="compact">{{ t('Compact') }}</option>
                                    </select></label
                                ><label class="block text-sm"
                                    >{{ t('Logo image') }}<select
                                        v-model="document.tokens.logo_asset_id"
                                        class="mt-1 w-full"
                                    >
                                        <option :value="null">{{ t('Use store name') }}</option>
                                        <option
                                            v-for="asset in assets"
                                            :key="asset.id"
                                            :value="asset.id"
                                        >
                                            {{ asset.original_name }}
                                        </option>
                                    </select></label
                                ><label class="block text-sm"
                                    >{{ t('Favicon') }}<select
                                        v-model="
                                            document.tokens.favicon_asset_id
                                        "
                                        class="mt-1 w-full"
                                    >
                                        <option :value="null">{{ t('Default') }}</option>
                                        <option
                                            v-for="asset in assets"
                                            :key="asset.id"
                                            :value="asset.id"
                                        >
                                            {{ asset.original_name }}
                                        </option>
                                    </select></label
                                ><label class="block text-sm"
                                    >{{ t('Upload image') }}<input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="mt-1 block w-full text-xs"
                                        :disabled="uploading"
                                        @change="upload"
                                /></label>
                            </div>
                            <div v-if="menuSection && currentPage">
                                <h3 class="mb-3 text-sm font-semibold">{{ t('Page settings') }}</h3>
                                <label class="block text-sm"
                                    >{{ t('Title') }}<input
                                        v-model="currentPage.title"
                                        class="mt-1 w-full"
                                        maxlength="200" /></label
                                ><label
                                    v-if="currentPage.slug !== '__home__'"
                                    class="mt-3 block text-sm"
                                    >{{ t('URL slug') }}<input
                                        v-model="currentPage.slug"
                                        class="mt-1 w-full"
                                        maxlength="200" /></label
                                ><label class="mt-3 block text-sm"
                                    >{{ t('Visibility') }}<select
                                        v-model="currentPage.visibility"
                                        class="mt-1 w-full"
                                    >
                                        <option value="published">{{ t('Published with theme') }}</option>
                                        <option value="hidden">{{ t('Hidden') }}</option>
                                    </select></label
                                ><label class="mt-3 block text-sm"
                                    >{{ t('Show after') }}<input
                                        v-model="currentPage.visible_from"
                                        type="datetime-local"
                                        class="mt-1 w-full" /></label
                                ><label class="mt-3 block text-sm"
                                    >{{ t('SEO title') }}<input
                                        v-model="currentPage.seo_title"
                                        class="mt-1 w-full"
                                        maxlength="200" /></label
                                ><label class="mt-3 block text-sm"
                                    >{{ t('SEO description') }}<textarea
                                        v-model="currentPage.seo_description"
                                        class="mt-1 w-full"
                                        maxlength="500"
                                        rows="3"
                                    ></textarea></label
                                ><button
                                    v-if="currentPage.slug !== '__home__'"
                                    type="button"
                                    class="btn-danger mt-4"
                                    @click="confirmAction = 'delete-page'"
                                >{{ t('Delete page') }}</button>
                            </div>
                        </div>
                    </aside>
                </div>
                <details
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                >
                    <summary class="cursor-pointer text-base font-semibold">{{ t('Media library') }}<span class="ms-2 text-sm font-normal text-slate-500"
                            >{{ media.length }}{{ t('images') }}</span
                        >
                    </summary>
                    <p class="mt-2 text-sm text-slate-600">{{ t('Images stay private until used by a published theme. Images in saved drafts or releases cannot be deleted.') }}</p>
                    <label v-if="menuSection" class="mt-4 block text-sm font-medium">{{ t('Upload image') }}<input type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm" :disabled="uploading" @change="upload" />
                    </label>
                    <div
                        v-if="media.length"
                        class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
                    >
                        <div
                            v-for="asset in media"
                            :key="asset.id"
                            class="min-w-0 rounded-xl border border-slate-200 p-3"
                        >
                            <img
                                :src="
                                    route('vendor.themes.assets.private', [
                                        store.slug,
                                        asset.id,
                                    ]) + '?variant=thumbnail'
                                "
                                :alt="asset.alt_text || asset.original_name"
                                class="aspect-[4/3] w-full rounded-lg bg-slate-100 object-cover"
                                loading="lazy"
                            />
                            <p
                                class="mt-2 truncate text-xs font-medium"
                                :title="asset.original_name"
                            >
                                {{ asset.original_name }}
                            </p>
                            <label
                                class="mt-2 block text-xs font-medium text-slate-600"
                                >{{ t('Image description') }}<input
                                    v-model="asset.alt_text"
                                    type="text"
                                    maxlength="250"
                                    class="mt-1 w-full text-sm"
                            /></label>
                            <div class="mt-2 flex items-center justify-between">
                                <button
                                    type="button"
                                    class="text-sm font-semibold text-[var(--brand-text)] hover:underline"
                                    @click="saveAsset(asset)"
                                >{{ t('Save description') }}</button
                                ><button
                                    type="button"
                                    class="text-sm text-red-700 hover:underline"
                                    @click="pendingAsset = asset"
                                >{{ t('Delete') }}</button>
                            </div>
                        </div>
                    </div>
                    <p
                        v-else
                        class="mt-4 rounded-xl border border-dashed border-slate-200 p-5 text-sm text-slate-500"
                    >{{ t('Upload an image to use in your pages or theme.') }}</p>
                </details>
                <nav
                    class="sticky bottom-0 z-20 flex justify-around rounded-2xl border bg-white p-2 shadow-xl xl:hidden"
                    :aria-label="t(&quot;Editor views&quot;)"
                >
                    <button
                        v-for="pane in menuSection ? ['pages', 'preview', 'inspector'] : ['preview', 'inspector']"
                        :key="pane"
                        type="button"
                        class="min-h-11 rounded-xl px-4 text-sm font-medium capitalize"
                        :class="
                            activePane === pane ? 'bg-slate-900 text-white' : ''
                        "
                        @click="activePane = pane"
                    >
                        {{ pane }}
                    </button>
                </nav>
            </div>
            <ConfirmDialog
                :show="!!confirmAction"
                :title="
                    confirmAction === 'publish'
                        ? t('Publish this theme?')
                        : confirmAction === 'reset'
                          ? t('Reset draft?')
                          : confirmAction === 'reset-default'
                            ? t('Restore theme defaults?')
                            : t('Delete this page?')
                "
                :message="
                    confirmAction === 'publish'
                        ? 'All published pages and sections in this draft will become live for this store.'
                        : confirmAction === 'reset'
                          ? 'Your current draft edits will be replaced by the prior release. Live content is unaffected.'
                          : confirmAction === 'reset-default'
                            ? 'Colors, fonts, homepage sections, layouts, and navigation return to this theme’s defaults for your store only. Your custom pages remain in this draft. Publish when you are ready to update your storefront.'
                            : 'The page will disappear only after the next publication.'
                "
                :busy="busy"
                @close="confirmAction = null"
                @confirm="
                    confirmAction === 'publish'
                        ? (publish(), (confirmAction = null))
                        : ['reset', 'reset-default'].includes(confirmAction)
                          ? reset()
                          : removePage()
                "
            />
            <ConfirmDialog
                :show="!!pendingAsset"
                :title="t(&quot;Delete image?&quot;)"
                message="This removes an unused image from your library. Images referenced by saved designs are protected."
                confirm-text="Delete image"
                @close="pendingAsset = null"
                @confirm="removeAsset"
            />
        </WorkspaceLayout>
    </div>
</template>
