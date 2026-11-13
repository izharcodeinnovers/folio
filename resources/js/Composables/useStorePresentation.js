import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

const types = {
    restaurant: {
        label: "Our menu",
        action: "Explore the menu",
        heading: "A place at our table.",
        icon: "utensils",
        brand: "#8b482d",
        wash: "#f7f1e8",
        noun: "menu items",
    },
    grocery: {
        label: "Shop groceries",
        action: "Explore the aisles",
        heading: "Good things for every day.",
        icon: "bag",
        brand: "#356044",
        wash: "#f0f4e9",
        noun: "products",
    },
    "grocery-store": {
        label: "Shop groceries",
        action: "Explore the aisles",
        heading: "Good things for every day.",
        icon: "bag",
        brand: "#356044",
        wash: "#f0f4e9",
        noun: "products",
    },
    fashion: {
        label: "The collection",
        action: "Explore the collection",
        heading: "Find your own expression.",
        icon: "tag",
        brand: "#4b3935",
        wash: "#f5efeb",
        noun: "pieces",
    },
    electronics: {
        label: "Discover technology",
        action: "Explore the catalog",
        heading: "Made for what comes next.",
        icon: "box",
        brand: "#334d70",
        wash: "#edf2f7",
        noun: "products",
    },
};
const themes = {
    electronics: { brand: "#334d70", wash: "#edf2f7" },
    fashion: { brand: "#4b3935", wash: "#f5efeb" },
    furniture: { brand: "#635747", wash: "#f2ede5" },
    grocery: { brand: "#356044", wash: "#f0f4e9" },
    kids: { brand: "#664d86", wash: "#f4f0f7" },
    manti: { brand: "#713c31", wash: "#fbf4e9" },
};
const fallback = {
    label: "The collection",
    action: "Explore the collection",
    heading: "Everyday finds. Extra possibilities.",
    icon: "bag",
    brand: "#285747",
    wash: "#f0f4ef",
    noun: "products",
};
function luminance(hex) {
    const channels = hex
        .slice(1)
        .match(/.{2}/g)
        .map((channel) => parseInt(channel, 16) / 255)
        .map((value) =>
            value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4,
        );
    return channels[0] * 0.2126 + channels[1] * 0.7152 + channels[2] * 0.0722;
}
export function useStorePresentation(store, override = null) {
    const page = usePage();
    const presentation = computed(() => {
        const current = store();
        const published = override?.() || page?.props?.publishedTheme;
        const type = current.store_type?.slug;
        const theme = current.theme;
        const content = types[type] || fallback;
        const palette =
            type === "restaurant" && theme === "fashion"
                ? types.restaurant
                : themes[theme] || content;
        const design = { ...content, brand: palette.brand, wash: palette.wash };
        const brand =
            published?.tokens?.primary ||
            (/^#[0-9a-f]{6}$/i.test(current.settings?.accent || "")
                ? current.settings.accent
                : design.brand);
        design.wash = published?.tokens?.surface || design.wash;
        const lightContrast = 1.05 / (luminance(brand) + 0.05);
        const darkContrast =
            (luminance(brand) + 0.05) / (luminance("#14251f") + 0.05);
        return {
            ...design,
            restaurant: type === "restaurant",
            themeSlug: published?.theme?.slug || theme || "commerce",
            brand,
            brandInk: lightContrast >= darkContrast ? "#ffffff" : "#14251f",
            brandText: lightContrast >= 4.5 ? brand : "#14251f",
            logoAssetId: published?.tokens?.logo_asset_id,
            faviconAssetId: published?.tokens?.favicon_asset_id,
            font: published?.tokens?.font || "system",
            radius: published?.tokens?.radius || "rounded",
            menus: published?.menus || {},
            secondary: published?.tokens?.secondary || design.brand,
            buttonStyle: published?.tokens?.button_style || "solid",
            productRatio: published?.tokens?.product_ratio || "portrait",
            gridDensity: published?.tokens?.grid_density || "comfortable",
            headerLayout: published?.tokens?.header_layout || "standard",
            footerLayout: published?.tokens?.footer_layout || "standard",
        };
    });
    return { presentation };
}
