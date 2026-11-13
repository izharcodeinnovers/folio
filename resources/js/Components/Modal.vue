<script setup>
import { computed, ref, watch, onMounted, onUnmounted } from "vue";
const props = defineProps({
    show: { type: Boolean, default: false },
    maxWidth: { type: String, default: "2xl" },
    closeable: { type: Boolean, default: true },
    label: { type: String, default: "Dialog" },
});
const emit = defineEmits(["close"]);
const dialog = ref(null);
let previousOverflow = "";
const widths = {
    sm: "max-w-sm",
    md: "max-w-md",
    lg: "max-w-lg",
    xl: "max-w-xl",
    "2xl": "max-w-2xl",
};
const width = computed(() => widths[props.maxWidth] || widths["2xl"]);
function sync() {
    if (!dialog.value) return;
    if (props.show && !dialog.value.open) {
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = "hidden";
        dialog.value.showModal();
    } else if (!props.show && dialog.value.open) {
        dialog.value.close();
        document.body.style.overflow = previousOverflow;
    }
}
function close() {
    if (props.closeable) emit("close");
}
watch(() => props.show, sync, { flush: "post" });
onMounted(sync);
onUnmounted(() => {
    if (dialog.value?.open) document.body.style.overflow = previousOverflow;
});
</script>
<template>
    <dialog
        ref="dialog"
        :aria-label="label"
        class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/50 backdrop:backdrop-blur-sm"
        :class="width"
        @cancel.prevent="close"
        @click="
            (event) => {
                if (event.target === dialog) {
                    const box = dialog.getBoundingClientRect();
                    if (
                        event.clientX < box.left ||
                        event.clientX > box.right ||
                        event.clientY < box.top ||
                        event.clientY > box.bottom
                    )
                        close();
                }
            }
        "
    >
        <slot v-if="show" />
    </dialog>
</template>
