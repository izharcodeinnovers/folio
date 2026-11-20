<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { uuid } from "@/Composables/useUuid";
import ThemeImageField from "@/Components/ThemeImageField.vue";
import { ref } from "vue";

const props = defineProps({ section: Object, store: Object, disabled: Boolean });
const emit = defineEmits(["upload"]);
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

function upload(file, finish, item, field) {
    emit("upload", file, finish, (id) => {
        if (field === "desktop_image_asset_id") {
            setDesktopImage(item, id);
        } else {
            item[field] = id;
        }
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
                <ThemeImageField
                    :store="store"
                    label="Desktop banner image"
                    :asset-id="desktopImage(item)"
                    :disabled="disabled"
                    @upload="(file, finish) => upload(file, finish, item, 'desktop_image_asset_id')"
                    @remove="setDesktopImage(item, null)"
                />
                <ThemeImageField
                    :store="store"
                    label="Mobile banner image"
                    :asset-id="item.mobile_image_asset_id"
                    empty-text="Uses desktop image when empty"
                    :disabled="disabled"
                    @upload="(file, finish) => upload(file, finish, item, 'mobile_image_asset_id')"
                    @remove="item.mobile_image_asset_id = null"
                />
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
                <ThemeImageField
                    :store="store"
                    label="Image"
                    :asset-id="item.image_asset_id"
                    :disabled="disabled"
                    @upload="(file, finish) => upload(file, finish, item, 'image_asset_id')"
                    @remove="item.image_asset_id = null"
                />
                <label class="block text-xs">{{ t('Image description') }}<input v-model="item.alt_text" class="mt-1 w-full" maxlength="250" /></label>
            </template>
        </div>
    </section>
</template>
