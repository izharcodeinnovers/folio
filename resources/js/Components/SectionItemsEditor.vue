<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { uuid } from "@/Composables/useUuid";
import { router } from "@inertiajs/vue3";
import { ref } from "vue";

const props = defineProps({ section: Object, assets: Array, store: Object });
const uploading = ref(false);
const draggedIndex = ref(null);

function add() {
    const items = props.section.settings.items || (props.section.settings.items = []);
    if (props.section.key === "faq") {
        items.push({ question: "", answer: "" });
    } else if (props.section.key === "gallery") {
        items.push({ image_asset_id: null, alt_text: "" });
    } else {
        items.push({
            stable_key: uuid(),
            enabled: true,
            title: "",
            subtitle: "",
            description: "",
            image_asset_id: null,
            desktop_image_asset_id: null,
            mobile_image_asset_id: null,
            alt_text: "",
            button_label: "",
            button_link: "",
            text_alignment: "left",
            text_position: "left",
            vertical_position: "center",
            mobile_text_alignment: "left",
            mobile_text_position: "center",
            background_color: "#17231f",
            text_color: "#ffffff",
            overlay_opacity: 0.22,
        });
    }
}

function move(index, target) {
    const items = props.section.settings.items;
    if (target < 0 || target >= items.length || target === index) return;
    const [item] = items.splice(index, 1);
    items.splice(target, 0, item);
}

function drop(index) {
    if (draggedIndex.value !== null) {
        move(draggedIndex.value, index);
    }
    draggedIndex.value = null;
}

function desktopImage(item) {
    return item.desktop_image_asset_id ?? item.image_asset_id ?? null;
}

function setDesktopImage(item, value) {
    item.desktop_image_asset_id = value ? Number(value) : null;
    item.image_asset_id = item.desktop_image_asset_id;
}

function setMobileImage(item, value) {
    item.mobile_image_asset_id = value ? Number(value) : null;
}

function previewUrl(assetId) {
    return assetId
        ? `${route("vendor.themes.assets.private", [props.store.slug, assetId])}?variant=small`
        : null;
}

function uploadImage(event, item, field) {
    const file = event.target.files?.[0];
    if (!file || uploading.value) return;

    const data = new FormData();
    data.append("image", file);
    data.append("alt_text", item.alt_text || file.name);
    uploading.value = true;
    router.post(route("vendor.themes.assets.upload", props.store.slug), data, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: (page) => {
            const asset = page.props.assets?.[0];
            if (!asset) return;

            item[field] = asset.id;
            if (field === "desktop_image_asset_id") {
                item.image_asset_id = asset.id;
            }
            item.alt_text ||= asset.alt_text || asset.original_name;
        },
        onFinish: () => {
            uploading.value = false;
            event.target.value = "";
        },
    });
}
</script>

<template>
    <section v-if="section.key === 'slider'" class="space-y-4 border-t pt-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold">{{ t('Banner slides') }}</h3>
                <p class="mt-1 text-xs leading-5 text-slate-500">{{ t('Drag slides to set their display order. Only enabled slides appear on the storefront.') }}</p>
            </div>
            <button type="button" class="btn-secondary !min-h-9 !px-3 !py-2 !text-xs" @click="add">{{ t('+ Add New Slide') }}</button>
        </div>

        <article
            v-for="(item, index) in section.settings.items || []"
            :key="item.stable_key || index"
            class="space-y-4 rounded-xl border border-slate-200 bg-white p-3 sm:p-4"
        >
            <div
                class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2"
                draggable="true"
                @dragstart="draggedIndex = index"
                @dragover.prevent
                @drop.stop.prevent="drop(index)"
                @dragend="draggedIndex = null"
            >
                <span class="cursor-grab text-xs font-semibold text-slate-600 active:cursor-grabbing">{{ t('⠿ Slide') }}{{ index + 1 }} <span class="font-normal text-slate-400">{{ t('· drag to reorder') }}</span>
                </span>
                <div class="flex items-center gap-1">
                    <button type="button" class="rounded px-2 py-1 text-xs" :disabled="index === 0" :aria-label="`Move slide ${index + 1} up`" @click="move(index, index - 1)">↑</button>
                    <button type="button" class="rounded px-2 py-1 text-xs" :disabled="index === section.settings.items.length - 1" :aria-label="`Move slide ${index + 1} down`" @click="move(index, index + 1)">↓</button>
                    <button type="button" class="rounded px-2 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50" :aria-label="`Delete slide ${index + 1}`" @click="section.settings.items.splice(index, 1)">{{ t('Delete') }}</button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
                <input
                    type="checkbox"
                    :checked="item.enabled !== false"
                    @change="item.enabled = $event.target.checked"
                />{{ t('Slide enabled') }}</label>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="space-y-2 rounded-lg border border-slate-100 p-2.5">
                    <label class="block text-xs font-medium text-slate-700">{{ t('Desktop banner image') }}</label>
                    <img v-if="previewUrl(desktopImage(item))" :src="previewUrl(desktopImage(item))" :alt="item.alt_text || 'Desktop banner preview'" class="aspect-[16/7] w-full rounded-md bg-slate-100 object-cover" />
                    <div v-else class="flex aspect-[16/7] items-center justify-center rounded-md bg-slate-100 text-xs text-slate-500">{{ t('Choose or upload an image') }}</div>
                    <select class="w-full" :value="desktopImage(item)" @change="setDesktopImage(item, $event.target.value)">
                        <option value="">{{ t('Choose from media library') }}</option>
                        <option v-for="asset in assets" :key="asset.id" :value="asset.id">{{ asset.original_name }}</option>
                    </select>
                    <input type="file" accept="image/jpeg,image/png,image/webp" class="w-full text-xs" :disabled="uploading" :aria-label="t(&quot;Upload desktop banner image&quot;)" @change="uploadImage($event, item, 'desktop_image_asset_id')" />
                </div>
                <div class="space-y-2 rounded-lg border border-slate-100 p-2.5">
                    <label class="block text-xs font-medium text-slate-700">{{ t('Mobile banner image') }}<span class="font-normal text-slate-400">{{ t('(optional)') }}</span></label>
                    <img v-if="previewUrl(item.mobile_image_asset_id)" :src="previewUrl(item.mobile_image_asset_id)" :alt="item.alt_text || 'Mobile banner preview'" class="aspect-[16/7] w-full rounded-md bg-slate-100 object-cover" />
                    <div v-else class="flex aspect-[16/7] items-center justify-center rounded-md bg-slate-100 text-xs text-slate-500">{{ t('Uses desktop image when empty') }}</div>
                    <select class="w-full" :value="item.mobile_image_asset_id || ''" @change="setMobileImage(item, $event.target.value)">
                        <option value="">{{ t('Use desktop image') }}</option>
                        <option v-for="asset in assets" :key="asset.id" :value="asset.id">{{ asset.original_name }}</option>
                    </select>
                    <input type="file" accept="image/jpeg,image/png,image/webp" class="w-full text-xs" :disabled="uploading" :aria-label="t(&quot;Upload mobile banner image&quot;)" @change="uploadImage($event, item, 'mobile_image_asset_id')" />
                </div>
            </div>

            <label class="block text-xs">{{ t('Image description') }}<input v-model="item.alt_text" class="mt-1 w-full" maxlength="250" /></label>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block text-xs">{{ t('Title') }}<input v-model="item.title" class="mt-1 w-full" maxlength="200" /></label>
                <label class="block text-xs">{{ t('Subtitle') }}<input v-model="item.subtitle" class="mt-1 w-full" maxlength="200" /></label>
            </div>
            <label class="block text-xs">{{ t('Description') }}<textarea v-model="item.description" class="mt-1 w-full" rows="3" maxlength="2000"></textarea></label>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block text-xs">{{ t('Button text') }}<input v-model="item.button_label" class="mt-1 w-full" maxlength="100" /></label>
                <label class="block text-xs">{{ t('Destination URL') }}<input v-model="item.button_link" class="mt-1 w-full" :placeholder="t(&quot;/products or https://…&quot;)" maxlength="300" /></label>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block text-xs">{{ t('Desktop text alignment') }}<select :value="item.text_alignment || 'left'" class="mt-1 w-full" @change="item.text_alignment = $event.target.value"><option value="left">{{ t('Left aligned') }}</option><option value="center">{{ t('Centered') }}</option><option value="right">{{ t('Right aligned') }}</option></select></label>
                <label class="block text-xs">{{ t('Desktop text position') }}<select :value="item.text_position || 'left'" class="mt-1 w-full" @change="item.text_position = $event.target.value"><option value="left">{{ t('Left') }}</option><option value="center">{{ t('Center') }}</option><option value="right">{{ t('Right') }}</option></select></label>
                <label class="block text-xs">{{ t('Vertical position') }}<select :value="item.vertical_position || 'center'" class="mt-1 w-full" @change="item.vertical_position = $event.target.value"><option value="top">{{ t('Top') }}</option><option value="center">{{ t('Center') }}</option><option value="bottom">{{ t('Bottom') }}</option></select></label>
                <label class="block text-xs">{{ t('Mobile text alignment') }}<select :value="item.mobile_text_alignment || item.text_alignment || 'left'" class="mt-1 w-full" @change="item.mobile_text_alignment = $event.target.value"><option value="left">{{ t('Left aligned') }}</option><option value="center">{{ t('Centered') }}</option><option value="right">{{ t('Right aligned') }}</option></select></label>
                <label class="block text-xs">{{ t('Mobile text position') }}<select :value="item.mobile_text_position || 'center'" class="mt-1 w-full" @change="item.mobile_text_position = $event.target.value"><option value="left">{{ t('Left') }}</option><option value="center">{{ t('Center') }}</option><option value="right">{{ t('Right') }}</option></select></label>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <label class="block text-xs">{{ t('Background color') }}<input type="color" class="mt-1 h-10 w-full" :value="item.background_color || '#17231f'" @input="item.background_color = $event.target.value" /></label>
                <label class="block text-xs">{{ t('Text color') }}<input type="color" class="mt-1 h-10 w-full" :value="item.text_color || '#ffffff'" @input="item.text_color = $event.target.value" /></label>
            </div>
            <label class="block text-xs">{{ t('Image overlay strength') }}<input type="range" min="0" max="0.8" step="0.05" class="mt-2 w-full" :value="item.overlay_opacity ?? 0.22" @input="item.overlay_opacity = Number($event.target.value)" />
                <span class="text-slate-500">{{ Math.round((item.overlay_opacity ?? 0.22) * 100) }}%</span>
            </label>
        </article>

        <div v-if="!section.settings.items?.length" class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 text-center">
            <p class="text-sm font-medium text-slate-700">{{ t('No banner slides yet') }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ t('Add a slide and upload desktop or mobile imagery to get started.') }}</p>
        </div>
    </section>

    <section v-else-if="['gallery', 'faq'].includes(section.key)" class="border-t pt-4">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-semibold">{{ section.key === 'faq' ? t('Questions') : t('Images') }}</h3>
            <button type="button" class="text-sm font-semibold text-[var(--brand-text)]" @click="add">{{ t('+ Add') }}</button>
        </div>
        <div v-for="(item, index) in section.settings.items || []" :key="index" class="mt-3 space-y-2 rounded-xl border border-slate-200 p-3">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>{{ t('Item') }}{{ index + 1 }}</span>
                <div>
                    <button type="button" class="px-2" :disabled="index === 0" :aria-label="`Move item ${index + 1} up`" @click="move(index, index - 1)">↑</button>
                    <button type="button" class="px-2" :disabled="index === section.settings.items.length - 1" :aria-label="`Move item ${index + 1} down`" @click="move(index, index + 1)">↓</button>
                    <button type="button" class="px-2 text-rose-700" :aria-label="`Remove item ${index + 1}`" @click="section.settings.items.splice(index, 1)">{{ t('Remove') }}</button>
                </div>
            </div>
            <template v-if="section.key === 'faq'">
                <label class="block text-xs">{{ t('Question') }}<input v-model="item.question" class="mt-1 w-full" maxlength="500" /></label>
                <label class="block text-xs">{{ t('Answer') }}<textarea v-model="item.answer" class="mt-1 w-full" maxlength="5000" rows="3"></textarea></label>
            </template>
            <template v-else>
                <label class="block text-xs">{{ t('Image') }}<select v-model="item.image_asset_id" class="mt-1 w-full"><option :value="null">{{ t('Choose an image') }}</option><option v-for="asset in assets" :key="asset.id" :value="asset.id">{{ asset.original_name }}</option></select></label>
                <label class="block text-xs">{{ t('Image description') }}<input v-model="item.alt_text" class="mt-1 w-full" maxlength="250" /></label>
            </template>
        </div>
    </section>
</template>
