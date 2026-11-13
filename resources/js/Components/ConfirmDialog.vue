<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import Modal from "./Modal.vue";
defineProps({
    show: Boolean,
    title: { type: String, default: "Confirm this action" },
    message: String,
    busy: Boolean,
});
defineEmits(["close", "confirm"]);
</script>
<template>
    <Modal
        :label="title"
        :closeable="!busy"
        :show="show"
        max-width="md"
        @close="$emit('close')"
        ><div class="p-7">
            <h2 class="text-xl font-semibold">{{ t(title) }}</h2>
            <p class="mt-3 text-sm leading-6 text-slate-500">{{ t(message) }}</p>
            <div class="mt-7 flex justify-end gap-3">
                <button
                    class="btn-secondary"
                    :disabled="busy"
                    @click="$emit('close')"
                >{{ t('Cancel') }}</button
                ><button
                    class="btn-danger"
                    :disabled="busy"
                    @click="$emit('confirm')"
                >
                    {{ busy ? t('Working…') : t('Confirm') }}
                </button>
            </div>
        </div></Modal
    >
</template>
