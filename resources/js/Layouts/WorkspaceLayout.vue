<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import DisplayPreferences from "@/Components/DisplayPreferences.vue";
import VisitFeedback from "@/Components/VisitFeedback.vue";
import { computed, ref, watch, nextTick, onMounted, onUnmounted } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import Icon from "@/Components/Icon.vue";
import PageHeader from "@/Components/PageHeader.vue";
import NotificationToast from "@/Components/NotificationToast.vue";
import Dropdown from "@/Components/Dropdown.vue";
const props = defineProps({
    store: Object,
    platform: Boolean,
    title: String,
    description: String,
});
const page = usePage();
const open = ref(false);
const collapsed = ref(false);
const navigationSearch = ref("");
const sidebar = ref(null);
const menuButton = ref(null);
const desktop = ref(false);
let media;
const syncViewport = () => {
    desktop.value = media.matches;
    if (desktop.value) open.value = false;
};
onMounted(() => {
    media = window.matchMedia("(min-width: 1024px)");
    syncViewport();
    media.addEventListener("change", syncViewport);
    try {
        collapsed.value =
            localStorage.getItem("folio-sidebar-collapsed") === "true";
    } catch {}
});
onUnmounted(() => {
    media?.removeEventListener("change", syncViewport);
    document.body.style.overflow = "";
});
watch(collapsed, (value) => {
    try {
        localStorage.setItem("folio-sidebar-collapsed", String(value));
    } catch {}
});
watch(
    () => page.url,
    () => {
        open.value = false;
        navigationSearch.value = "";
    },
);
watch(open, async (value) => {
    document.body.style.overflow = value ? "hidden" : "";
    await nextTick();
    if (value) sidebar.value?.querySelector("button, a")?.focus();
    else menuButton.value?.focus();
});
function trapNavigation(event) {
    if (!open.value || desktop.value) return;
    if (event.key === "Escape") {
        open.value = false;
        return;
    }
    if (event.key !== "Tab") return;
    const nodes = [
        ...sidebar.value.querySelectorAll("a, button, input"),
    ].filter((el) => el.offsetParent !== null && !el.disabled);
    const first = nodes[0],
        last = nodes.at(-1);
    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last?.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first?.focus();
    }
}

const identity = computed(() =>
    props.platform ? page.props.auth.platform : page.props.auth.user,
);
const allowed = (permission) =>
    props.platform
        ? page.props.auth.platform?.role === "admin"
        : page.props.storeAccess?.features?.[permission] !== false &&
          (page.props.storeAccess?.role === "owner" ||
              permission === "read" ||
              page.props.storeAccess?.permissions?.includes(permission));
const base = computed(() =>
    props.platform ? "/admin" : props.store?.vendor_url,
);
const groups = computed(() =>
    props.platform
        ? [
              {
                  name: "WORKSPACE",
                  items: [
                      ["Overview", "grid", "dashboard", "dashboard"],
                      ["Stores", "bag", "stores", "stores"],
                      ["Orders", "bag", "orders", "stores"],
                      ["Shipments", "box", "shipments", "stores"],
                      ["Vendors", "people", "vendors", "tenants"],
                      ["Store types", "grid", "store-types", "store-types"],
                      ["Commerce reports", "chart", "reports", "reports"],
                      ["Organizations", "people", "manage/tenants", "tenants"],
                      ["Plans & pricing", "tag", "manage/plans", "billing"],
                      ["Subscription billing", "card", "billing", "billing"],
                  ],
              },
              {
                  name: "PLATFORM",
                  items: [
                      ["Admin accounts", "people", "manage/staff", "staff"],
                      ["Content studio", "file", "manage/content", "content"],
                      ["Themes", "grid", "themes", "content"],
                      ["Support desk", "help", "support", "support"],
                      ["Activity log", "chart", "operations", "operations"],
                      ["Gateway credentials", "card", "gateways", "billing"],
                      [
                          "Platform settings",
                          "settings",
                          "settings",
                          "operations",
                      ],
                  ],
              },
          ]
        : [
              {
                  name: "WORKSPACE",
                  items: [
                      ["Overview", "grid", "dashboard", "read"],
                      ["Orders", "bag", "orders", "orders"],
                      ["Products", "box", "products", "catalog"],
                      ["Categories", "tag", "manage/categories", "catalog"],
                      ["Attributes", "tag", "attributes", "catalog"],
                      ["Inventory", "box", "inventory", "inventory"],
                      ["Purchase orders", "box", "procurement", "inventory"],
                      ["Customers", "people", "customers", "customers"],
                  ],
              },
              {
                  name: "GROW YOUR BUSINESS",
                  items: [
                      ["Coupons", "tag", "manage/coupons", "marketing"],
                      ["Email campaigns", "file", "marketing", "marketing"],
                      ["Reviews", "heart", "manage/reviews", "marketing"],
                      ["Themes", "grid", "themes", "content"],
                      ["FAQs", "help", "manage/faqs", "content"],
                      ["Analytics & reports", "chart", "reports", "reports"],
                      ["Support desk", "help", "support", "support"],
                      ["Contact inbox", "file", "manage/contacts", "support"],
                      ["Suppliers", "box", "manage/suppliers", "inventory"],
                  ],
              },
              {
                  name: "Menus",
                  items: [
                      ["Header", "file", "menus/header", "content"],
                      ["Footer", "file", "menus/footer", "content"],
                  ],
              },
              {
                  name: "MANAGE",
                  items: [
                      ["Shipping", "globe", "manage/shipping", "settings"],
                      ["Taxes", "card", "manage/taxes", "settings"],
                      ["Team & access", "people", "team", "owner"],
                      ["API access", "globe", "api-tokens", "owner"],
                      ["Billing & plans", "card", "billing", "billing"],
                      ["Store settings", "settings", "settings", "settings"],
                      ["Activity log", "file", "activity", "settings"],
                  ],
              },
          ],
);
const active = (path) => {
    const current = page.url.split("?")[0];
    const target = `${props.platform ? "/admin" : "/vendor"}/${path}`;
    return current === target || current.startsWith(`${target}/`);
};
const can = (permission, path) =>
    !props.platform &&
    {
        team: "team",
        "api-tokens": "api",
        "manage/shipping": "shipping",
        "manage/taxes": "taxes",
    }[path] &&
    page.props.storeAccess?.features?.[
        {
            team: "team",
            "api-tokens": "api",
            "manage/shipping": "shipping",
            "manage/taxes": "taxes",
        }[path]
    ] === false
        ? false
        : permission === "owner"
          ? page.props.storeAccess?.role === "owner"
          : !props.platform &&
              permission === "content" &&
              ["themes", "menus/header", "menus/footer"].includes(path)
            ? page.props.storeAccess?.themeCustomization === true &&
              (page.props.storeAccess?.role === "owner" ||
                  page.props.storeAccess?.permissions?.includes("content"))
          : allowed(permission);

const visibleGroups = computed(() =>
    groups.value
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) =>
                    can(item[3], item[2]) &&
                    (t(group.name) + " " + t(item[0]))
                        .toLowerCase()
                        .includes(navigationSearch.value.toLowerCase()),
            ),
        }))
        .filter((group) => group.items.length),
);
const brandName = computed(() =>
    page.props.platformSettings?.brand_name &&
    page.props.platformSettings.brand_name !== "Laravel"
        ? page.props.platformSettings.brand_name
        : "Folio",
);
const logoutUrl = computed(() =>
    props.platform
        ? route("admin.logout")
        : props.store
          ? route("vendor.logout", props.store.slug)
          : route("logout"),
);
</script>
<template>
    <div class="workspace-shell" :class="{ 'is-collapsed': collapsed }">
        <VisitFeedback />
        <div class="flex justify-end px-4 py-2"><DisplayPreferences /></div>
        <a href="#workspace-main" class="skip-link">{{ t('Skip to content') }}</a>
        <div
            v-if="open"
            class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-sm lg:hidden"
            @click="open = false"
        ></div>
        <aside
            id="workspace-navigation"
            ref="sidebar"
            class="workspace-sidebar"
            :class="
                open ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full lg:translate-x-0 rtl:lg:translate-x-0'
            "
            :inert="!desktop && !open"
            :role="!desktop && open ? 'dialog' : undefined"
            :aria-modal="!desktop && open ? true : undefined"
            :aria-label="t(&quot;Workspace navigation&quot;)"
            @keydown="trapNavigation"
        >
            <div class="sidebar-brand flex items-center gap-3 px-5 py-6">
                <a
                    :href="$page.props.centralUrl || '/'"
                    class="flex min-w-0 items-center gap-3"
                    :aria-label="brandName + ' home'"
                >
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#d5e9dd] text-[#193d2d]"
                        ><Icon name="bag" :size="22"
                    /></span>
                    <span
                        class="sidebar-label truncate text-xl font-semibold tracking-tight"
                        >{{ brandName
                        }}<span class="text-emerald-300">.</span></span
                    >
                </a>
                <button
                    type="button"
                    class="ms-auto rounded-lg p-2 text-white lg:hidden"
                    @click="open = false"
                    :aria-label="t(&quot;Close navigation&quot;)"
                >
                    <Icon name="close" />
                </button>
            </div>
            <div
                class="sidebar-store mx-4 mb-5 rounded-xl border border-white/15 bg-white/5 p-3.5"
            >
                <p
                    class="text-[11px] font-medium uppercase tracking-wider text-[#b1c8bd]"
                >
                    {{
                        platform ? t('Platform administration') : t('Your workspace')
                    }}
                </p>
                <p class="mt-2 truncate text-sm font-semibold">
                    {{ store?.name || t('Commerce management') }}
                </p>
                <p v-if="store" class="mt-1 text-xs capitalize text-[#b1c8bd]">
                    {{ store.status }} · {{ store.currency }}
                </p>
            </div>
            <label class="sidebar-store relative mx-4 mb-5 block"
                ><span class="sr-only">{{ t('Find a workspace page') }}</span
                ><Icon
                    name="search"
                    :size="16"
                    class="pointer-events-none absolute start-3 top-3.5 text-slate-500" /><input
                    v-model="navigationSearch"
                    type="search"
                    :placeholder="t(&quot;Find a page…&quot;)"
                    class="w-full !min-h-10 !border-white/15 !bg-white/95 !ps-9 !text-xs"
            /></label>
            <nav
                class="min-h-0 flex-1 space-y-6 overflow-y-auto px-3 pb-6"
                :aria-label="t(&quot;Main navigation&quot;)"
            >
                <div v-for="group in visibleGroups" :key="group.name">
                    <p
                        class="sidebar-group-title mb-2 px-3 text-[10px] font-semibold tracking-[.16em] text-[#9ab4a7]"
                    >
                        {{ t(group.name) }}
                    </p>
                    <Link
                        v-for="item in group.items"
                        :key="item[2]"
                        :href="`${base}/${item[2]}`"
                        class="sidebar-link"
                        :class="{ selected: active(item[2]) }"
                        :aria-current="active(item[2]) ? 'page' : undefined"
                        :aria-label="t(item[0])"
                        :title="collapsed ? t(item[0]) : undefined"
                        ><Icon :name="item[1]" :size="19" /><span
                            class="sidebar-label"
                            >{{ t(item[0]) }}</span
                        ></Link
                    >
                </div>
                <p
                    v-if="!visibleGroups.length"
                    class="px-3 text-sm text-white/70"
                >{{ t('No matching pages.') }}</p>
            </nav>
            <div class="flex items-center gap-3 border-t border-white/10 p-4">
                <span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/10 font-semibold"
                    >{{ identity?.name?.slice(0, 1) }}</span
                >
                <div class="sidebar-identity min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">
                        {{ identity?.name }}
                    </p>
                    <p class="mt-1 truncate text-xs capitalize text-[#b1c8bd]">
                        {{
                            platform
                                ? t('Administrator')
                                : page.props.storeAccess?.role
                        }}
                    </p>
                </div>
                <Link
                    :href="logoutUrl"
                    method="post"
                    as="button"
                    class="sidebar-identity rounded-lg p-2 text-[#b1c8bd] hover:text-white"
                    :aria-label="t(&quot;Sign out&quot;)"
                    ><Icon name="logout" :size="18"
                /></Link>
            </div>
        </aside>
        <div class="workspace-content min-w-0">
            <header
                class="sticky top-0 z-30 flex min-h-[76px] items-center justify-between gap-3 border-b border-[#dce5e1] bg-white/95 px-4 backdrop-blur md:px-8"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        ref="menuButton"
                        type="button"
                        class="icon-button lg:hidden"
                        @click="open = !open"
                        :aria-expanded="open"
                        aria-controls="workspace-navigation"
                        :aria-label="t(&quot;Open navigation&quot;)"
                    >
                        <Icon name="menu" />
                    </button>
                    <button
                        type="button"
                        class="icon-button hidden lg:inline-flex"
                        @click="collapsed = !collapsed"
                        :aria-expanded="!collapsed"
                        aria-controls="workspace-navigation"
                        :aria-label="
                            collapsed ? t('Expand sidebar') : t('Collapse sidebar')
                        "
                    >
                        <Icon name="menu" />
                    </button>
                    <nav
                        :aria-label="t(&quot;Breadcrumb&quot;)"
                        class="min-w-0 truncate text-sm text-slate-500"
                    >
                        <Link
                            :href="`${base}/dashboard`"
                            class="hidden hover:text-emerald-800 sm:inline"
                            >{{
                                platform ? t('Administration') : t('Workspace')
                            }}</Link
                        ><span
                            class="mx-3 hidden text-slate-300 sm:inline"
                            aria-hidden="true"
                            >/</span
                        ><span class="font-medium text-slate-800">{{
                            title
                        }}</span>
                    </nav>
                </div>
                <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                    <a
                        v-if="store"
                        :href="store.storefront_url"
                        target="_blank"
                        rel="noopener"
                        class="btn-secondary !px-3"
                        ><Icon name="globe" :size="17" /><span
                            class="hidden sm:inline"
                            >{{ t('Visit store') }}</span
                        ><span class="sr-only">{{ t('(opens in a new tab)') }}</span></a
                    >
                    <Dropdown align="right" width="48"
                        ><template #trigger
                            ><button
                                class="flex h-11 items-center gap-2 rounded-xl px-1"
                                :aria-label="t(&quot;Account menu&quot;)"
                            >
                                <span
                                    class="flex h-9 w-9 items-center justify-center rounded-full bg-[#edf3ef] text-sm font-semibold text-emerald-900"
                                    >{{ identity?.name?.slice(0, 1) }}</span
                                >
                            </button></template
                        ><template #content
                            ><div class="border-b border-slate-100 px-4 py-3">
                                <p class="truncate text-sm font-semibold">
                                    {{ identity?.name }}
                                </p>
                                <p class="mt-1 truncate text-xs text-slate-500">
                                    {{ identity?.email }}
                                </p>
                            </div>
                            <a
                                v-if="!platform"
                                :href="route('profile.edit')"
                                class="block px-4 py-3 text-sm hover:bg-slate-50"
                                >{{ t('Profile & security') }}</a
                            ><Link
                                :href="logoutUrl"
                                method="post"
                                as="button"
                                class="block w-full px-4 py-3 text-start text-sm text-red-700 hover:bg-red-50"
                                >{{ t('Sign out') }}</Link
                            ></template
                        ></Dropdown
                    >
                </div>
            </header>
            <main
                id="workspace-main"
                tabindex="-1"
                class="mx-auto max-w-[1600px] px-4 py-7 sm:px-6 lg:px-8 lg:py-9"
            >
                <PageHeader
                    :title="title"
                    :description="description"
                    :eyebrow="
                        platform ? 'Commerce administration' : store?.name
                    "
                    ><slot name="actions"
                /></PageHeader>
                <NotificationToast />
                <slot />
                <footer
                    class="mt-12 flex flex-wrap justify-between gap-3 border-t border-slate-200 pt-5 text-xs text-slate-500"
                >
                    <span
                        >© {{ new Date().getFullYear() }}
                        {{ brandName }}{{ t('Commerce') }}</span
                    ><span>{{
                        platform ? t('Platform workspace') : store?.name
                    }}</span>
                </footer>
            </main>
        </div>
    </div>
</template>
