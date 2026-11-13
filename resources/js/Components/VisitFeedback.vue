<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { onMounted, onUnmounted, ref } from "vue";
import { router } from "@inertiajs/vue3";
const busy = ref(false);
let removeStart, removeFinish;
onMounted(() => {
    removeStart = router.on("start", () => {
        busy.value = true;
    });
    removeFinish = router.on("finish", () => {
        busy.value = false;
    });
});
onUnmounted(() => {
    removeStart?.();
    removeFinish?.();
});
</script>
<template>
    <div
        role="status"
        aria-live="polite"
        aria-atomic="true"
        class="pointer-events-none fixed bottom-5 start-1/2 z-[60] -translate-x-1/2"
    >
        <div
            v-if="busy"
            class="flex items-center gap-3 rounded-full border border-slate-200 bg-white px-5 py-3 text-sm font-medium text-slate-700 shadow-lg"
        >
            <span
                aria-hidden="true"
                class="h-4 w-4 rounded-full border-2 border-slate-200 border-t-emerald-700 motion-safe:animate-spin"
            ></span
            >{{ t('Updating…') }}</div>
    </div>
</template>
