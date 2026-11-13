<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed, ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import WorkspaceLayout from "@/Layouts/WorkspaceLayout.vue";
import PageHeader from "@/Components/PageHeader.vue";
import ConfirmDialog from "@/Components/ConfirmDialog.vue";
import { uuid } from "@/Composables/useUuid";
const props = defineProps({
    store: Object,
    themes: Array,
    installations: Array,
    activeConfigurationId: Number,
    generation: Number,
    history: Array,
    previewProducts: Array,
});
const busy = ref(false);
const activatingInstallationId = ref(null);
const pendingArchive = ref(null);
const installationFor = (theme) =>
    props.installations.find(
        (item) => item.theme_id === theme.id && !item.archived_at,
    );
const active = computed(() => props.installations.find((item) => item.active));
function install(theme) {
    busy.value = true;
    router.post(
        route("vendor.themes.install", props.store.slug),
        { theme_id: theme.id },
        { onFinish: () => (busy.value = false) },
    );
}
function activate(installation) {
    if (
        !window.confirm(
            "Activate this theme using its current saved draft? It will replace the design currently shown on your storefront.",
        )
    ) {
        return;
    }

    activatingInstallationId.value = installation.id;
    router.post(
        route("vendor.themes.publish", [props.store.slug, installation.id]),
        {
            generation: props.generation,
            lock_version: installation.draft_lock_version,
            idempotency_key: uuid(),
        },
        { onFinish: () => (activatingInstallationId.value = null) },
    );
}
function archive() {
    if (!pendingArchive.value) return;
    router.delete(
        route("vendor.themes.archive", [
            props.store.slug,
            pendingArchive.value.id,
        ]),
        { onFinish: () => (pendingArchive.value = null) },
    );
}
function rollback(record) {
    if (
        !window.confirm(
            "Restore this previous release as a new publication? Your current live design will change.",
        )
    )
        return;
    router.post(
        route("vendor.themes.rollback", [
            props.store.slug,
            record.configuration_id,
        ]),
        { generation: props.generation, idempotency_key: uuid() },
    );
}
</script>

<template>
    <div>
        <Head :title="t(&quot;Storefront themes&quot;)" /><WorkspaceLayout
            :store="store"
            :title="t(&quot;Storefront themes&quot;)"
            :description="t(&quot;Choose a design, build your pages, and publish when everything is ready.&quot;)"
        >
            <div class="mx-auto max-w-7xl space-y-8">
                <PageHeader
                    :title="t(&quot;Design library&quot;)"
                    :description="t(&quot;Your storefront shows only the design you publish. Work on other themes safely in drafts.&quot;)"
                />
                <div
                    v-if="active"
                    class="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-emerald-200 bg-emerald-50 p-6"
                >
                    <div>
                        <p
                            class="text-xs font-bold uppercase tracking-widest text-emerald-700"
                        >{{ t('Live design') }}</p>
                        <h2 class="mt-1 text-xl font-semibold">
                            {{ active.name }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-600">{{ t('Your store status and subscription still control public availability.') }}</p>
                    </div>
                    <Link
                        :href="
                            route('vendor.themes.edit', [store.slug, active.id])
                        "
                        class="btn-primary"
                        >{{ t('Customize live design') }}</Link
                    >
                </div>
                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    <article
                        v-for="theme in themes"
                        :key="theme.id"
                        class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm transition hover:shadow-lg"
                    >
                        <div
                            class="relative h-52 overflow-hidden p-5"
                            :style="{
                                background:
                                    theme.default_tokens?.surface || '#f8fafc',
                            }"
                            :aria-label="`${theme.name} design preview using your store content`"
                        >
                            <div
                                class="h-full overflow-hidden rounded-xl bg-white shadow-lg"
                                :style="{
                                    '--preview-primary':
                                        theme.default_tokens?.primary ||
                                        '#155e75',
                                }"
                            >
                                <div
                                    class="flex items-center justify-between border-b border-slate-100 px-4 py-2 text-[10px] font-bold"
                                >
                                    <span class="max-w-[70%] truncate">{{
                                        store.name
                                    }}</span
                                    ><span
                                        class="h-2 w-10 rounded-full bg-[var(--preview-primary)]"
                                    ></span>
                                </div>
                                <div class="px-4 py-3">
                                    <p
                                        class="text-[9px] font-semibold uppercase tracking-widest text-slate-500"
                                    >
                                        {{ theme.family?.name }}
                                    </p>
                                    <p
                                        class="mt-1 line-clamp-1 text-sm font-bold"
                                        :style="{
                                            color: theme.default_tokens
                                                ?.primary,
                                        }"
                                    >
                                        {{ store.name }}
                                    </p>
                                    <p
                                        v-if="store.tagline"
                                        class="mt-1 line-clamp-1 text-[10px] text-slate-500"
                                    >
                                        {{ store.tagline }}
                                    </p>
                                </div>
                                <div
                                    v-if="previewProducts?.length"
                                    class="grid grid-cols-3 gap-2 px-4"
                                >
                                    <div
                                        v-for="product in previewProducts"
                                        :key="product.id"
                                        class="min-w-0"
                                    >
                                        <div
                                            class="aspect-[4/3] overflow-hidden rounded-md bg-slate-100"
                                        >
                                            <img
                                                v-if="product.image_path"
                                                :src="`/storage/${product.image_path}`"
                                                :alt="product.name"
                                                class="h-full w-full object-cover"
                                            />
                                        </div>
                                        <p
                                            class="mt-1 truncate text-[9px] font-medium"
                                        >
                                            {{ product.name }}
                                        </p>
                                    </div>
                                </div>
                                <p
                                    v-else
                                    class="mx-4 rounded-lg border border-dashed border-slate-200 p-2 text-[10px] text-slate-500"
                                >{{ t('Add products to see your catalog here.') }}</p>
                            </div>
                            <span
                                v-if="installationFor(theme)?.active"
                                class="absolute end-4 top-4 rounded-full bg-emerald-700 px-3 py-1 text-xs font-semibold text-white"
                                >{{ t('Live') }}</span
                            >
                        </div>
                        <div class="p-6">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-lg font-semibold">
                                        {{ theme.name }}
                                    </h3>
                                    <p class="mt-1 text-sm text-slate-500">
                                        {{ theme.family?.description }}
                                    </p>
                                </div>
                                <span
                                    class="rounded-full bg-slate-100 px-2 py-1 text-xs"
                                    >{{ t('v') }}{{ theme.version }}</span
                                >
                            </div>
                            <div class="mt-6 flex flex-wrap gap-2">
                                <Link
                                    v-if="installationFor(theme)"
                                    :href="
                                        route('vendor.themes.edit', [
                                            store.slug,
                                            installationFor(theme).id,
                                        ])
                                    "
                                    class="btn-primary"
                                    >{{ t('Customize') }}</Link
                                ><button
                                    v-else
                                    type="button"
                                    class="btn-primary"
                                    :disabled="busy"
                                    @click="install(theme)"
                                >{{ t('Add theme') }}</button
                                ><button
                                    v-if="
                                        installationFor(theme) &&
                                        !installationFor(theme).active
                                    "
                                    type="button"
                                    class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-100"
                                    :disabled="
                                        activatingInstallationId !== null ||
                                        busy
                                    "
                                    @click="activate(installationFor(theme))"
                                >
                                    {{
                                        activatingInstallationId ===
                                        installationFor(theme).id
                                            ? t('Activating…')
                                            : t('Activate')
                                    }}
                                </button
                                ><button
                                    v-if="
                                        installationFor(theme) &&
                                        !installationFor(theme).active
                                    "
                                    type="button"
                                    class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium hover:bg-slate-50"
                                    @click="
                                        pendingArchive = installationFor(theme)
                                    "
                                >{{ t('Archive') }}</button>
                            </div>
                        </div>
                    </article>
                </div>
                <section
                    v-if="history?.length"
                    class="rounded-3xl border border-slate-200 bg-white p-6"
                >
                    <h2 class="text-lg font-semibold">{{ t('Publication history') }}</h2>
                    <div class="mt-4 divide-y divide-slate-100">
                        <div
                            v-for="record in history"
                            :key="record.id"
                            class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
                        >
                            <span
                                ><strong class="capitalize">{{
                                    record.action
                                }}</strong>
                                ·
                                {{
                                    new Date(record.created_at).toLocaleString()
                                }}</span
                            ><button
                                v-if="
                                    record.configuration_id !==
                                    activeConfigurationId
                                "
                                type="button"
                                class="font-medium text-[var(--brand-text)] underline"
                                @click="rollback(record)"
                            >{{ t('Restore this release') }}</button
                            ><span v-else class="text-emerald-700"
                                >{{ t('Current') }}</span
                            >
                        </div>
                    </div>
                </section>
            </div>
            <ConfirmDialog
                :show="!!pendingArchive"
                :title="t(&quot;Archive theme?&quot;)"
                message="This hides the theme from your library. You can add it again later."
                confirm-text="Archive"
                @close="pendingArchive = null"
                @confirm="archive"
            />
        </WorkspaceLayout>
    </div>
</template>
