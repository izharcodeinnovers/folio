<script setup>
defineProps({ name: String, size: { type: Number, default: 20 } });
const paths = {
    utensils: "M4 3v5a3 3 0 0 0 6 0V3M7 3v18M20 3c-4 0-5 4-5 8h5M20 3v18",
    grid: "M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z",
    bag: "M5 7h14l2 14H3L5 7zM9 7V5a3 3 0 0 1 6 0v2",
    box: "m12 3 9 5v8l-9 5-9-5V8l9-5zM3 8l9 5 9-5M12 13v8M7.5 5.5l9 5",
    people: "M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75",
    chart: "M3 3v18h18M7 16v-4M12 16V8M17 16V5",
    settings:
        "M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2",
    arrow: "M5 12h14M13 6l6 6-6 6",
    plus: "M12 5v14M5 12h14",
    search: "M21 21l-5-5M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16",
    globe: "M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0M3 12h18M12 3a17 17 0 0 1 0 18 17 17 0 0 1 0-18",
    tag: "M20 13 11 22 2 13V3h10l9 9zM7 7h.01",
    card: "M3 5h18v14H3zM3 9h18M7 15h3",
    file: "M14 2H5v20h14V7l-5-5zM14 2v6h5M8 12h8M8 16h8",
    help: "M9 9a3 3 0 0 1 6 0c0 2-3 2-3 5M12 17h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0",
    menu: "M4 6h16M4 12h16M4 18h16",
    close: "m6 6 12 12M6 18 18 6",
    check: "m5 12 4 4L19 6",
    logout: "M9 4H3v16h6M10 12h11M16 7l5 5-5 5",
    heart: "M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z",
};
</script>
<template>
    <svg
        :class="{ 'rtl:scale-x-[-1]': ['arrow', 'logout'].includes(name) }"
        :width="size"
        :height="size"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.65"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <path :d="paths[name] || paths.grid" />
    </svg>
</template>
