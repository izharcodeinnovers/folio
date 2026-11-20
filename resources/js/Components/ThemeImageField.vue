<script setup>
import { computed, onBeforeUnmount, ref, useId } from "vue";
import { t } from "@/Composables/useDisplayPreferences";

const props = defineProps({
    store: Object,
    label: String,
    assetId: Number,
    emptyText: String,
    guidance: String,
    variant: { type: String, default: "small" },
    removable: { type: Boolean, default: true },
    disabled: Boolean,
});
const emit = defineEmits(["upload", "remove"]);
const inputId = useId();
const pendingPreview = ref(null);
const error = ref(null);
const imageUrl = computed(() => pendingPreview.value ?? (
    props.assetId
        ? route("vendor.themes.assets.private", [props.store.slug, props.assetId]) + "?variant=" + props.variant
        : null
));

function clearPreview() {
    if (pendingPreview.value) URL.revokeObjectURL(pendingPreview.value);
    pendingPreview.value = null;
}

onBeforeUnmount(clearPreview);

function upload(event) {
    const input = event.target;
    const file = input.files?.[0];
    input.value = "";
    if (!file || props.disabled || pendingPreview.value) return;

    error.value = null;
    pendingPreview.value = URL.createObjectURL(file);
    emit("upload", file, (message) => {
        error.value = message;
        clearPreview();
    });
}
</script>

<template>
    <div class="space-y-2 rounded-xl border border-slate-200 p-3" role="group" :aria-label="t(label)">
        <label :for="inputId" class="block text-sm font-medium">{{ t(label) }}</label>
        <img
            v-if="imageUrl"
            :src="imageUrl"
            :alt="t(label)"
            class="max-h-40 w-full rounded-lg bg-slate-50 object-contain"
            :class="{ 'h-12 max-w-12': variant === 'favicon', 'h-16': variant === 'medium' }"
        />
        <p v-else-if="emptyText" class="text-xs text-slate-500">{{ t(emptyText) }}</p>
        <div class="flex flex-wrap items-center gap-2">
            <input
                :id="inputId"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="block min-w-0 max-w-full text-xs"
                :disabled="disabled || !!pendingPreview"
                :aria-describedby="guidance ? inputId + '-guidance' : undefined"
                :aria-invalid="!!error"
                @change="upload"
            />
            <button v-if="removable && assetId" type="button" class="btn-secondary" :disabled="disabled" @click="error = null; $emit('remove')">{{ t('Remove image') }}</button>
        </div>
        <p v-if="guidance" :id="inputId + '-guidance'" class="text-xs leading-5 text-slate-500">{{ t(guidance) }}</p>
        <p v-if="pendingPreview" role="status" class="text-xs text-slate-600">{{ t('Uploading image…') }}</p>
        <p v-if="error" role="alert" class="text-xs text-rose-700">{{ t(error) }}</p>
    </div>
</template>
