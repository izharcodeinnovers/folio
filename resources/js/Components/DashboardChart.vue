<script setup>
import { t } from "@/Composables/useDisplayPreferences";
import { computed } from "vue";
import { money } from "@/Composables/useMoney";
const props = defineProps({
    series: { type: Array, default: () => [] },
    currency: String,
    label: { type: String, default: "Sales by date" },
});
const maximum = computed(() =>
    Math.max(1, ...props.series.map((row) => Number(row.value))),
);
const format = (value) =>
    props.currency
        ? money(value, props.currency)
        : Number(value).toLocaleString();
</script>
<template>
    <figure class="min-w-0">
        <figcaption class="sr-only">{{ label }}</figcaption>
        <div
            v-if="series.length"
            class="overflow-x-auto pb-2"
            tabindex="0"
            :aria-label="label"
        >
            <div
                class="relative flex h-52 min-w-[280px] items-end gap-3 border-b border-slate-200 pt-8"
            >
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0 flex flex-col justify-between"
                >
                    <div
                        v-for="n in 4"
                        :key="n"
                        class="border-t border-dashed border-slate-200"
                    ></div>
                </div>
                <p
                    v-if="series.every((row) => Number(row.value) === 0)"
                    class="pointer-events-none absolute inset-0 flex items-center justify-center px-4 text-center text-sm text-slate-500"
                >{{ t('No sales recorded in this period.') }}</p>
                <div
                    v-for="(row, index) in series"
                    :key="index"
                    class="group relative flex h-full min-w-5 flex-1 items-end justify-center"
                    tabindex="0"
                    :aria-label="`${row.label}: ${format(row.value)}`"
                >
                    <span
                        class="absolute bottom-full z-10 mb-2 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs text-white group-hover:block group-focus:block"
                        >{{ format(row.value) }}</span
                    >
                    <div
                        aria-hidden="true"
                        class="w-full max-w-10 rounded-t-md bg-[#3e8064] group-hover:bg-[#23634e] group-focus:bg-[#23634e]"
                        :style="{
                            height: `${Number(row.value) ? Math.max((Number(row.value) / maximum) * 100, 2) : 0}%`,
                        }"
                    ></div>
                </div>
            </div>
            <div class="mt-3 flex min-w-[280px] gap-3">
                <span
                    v-for="(row, index) in series"
                    :key="index"
                    class="min-w-5 flex-1 text-center text-[11px] text-slate-500"
                    >{{ row.label }}</span
                >
            </div>
        </div>
        <p v-else class="py-12 text-center text-sm text-slate-500">{{ t('No sales recorded for this period.') }}</p>
        <details v-if="series.length" class="mt-5 text-xs text-slate-600">
            <summary class="py-2">{{ t('View chart data') }}</summary>
            <dl class="mt-2 grid grid-cols-2 gap-2">
                <template v-for="(row, index) in series" :key="index"
                    ><dt>{{ row.label }}</dt>
                    <dd class="text-end tabular-nums">
                        {{ format(row.value) }}
                    </dd></template
                >
            </dl>
        </details>
    </figure>
</template>
