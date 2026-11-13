import { test } from "node:test";
import assert from "node:assert/strict";
import { reactive } from "vue";
import { useStorePresentation } from "../resources/js/Composables/useStorePresentation.js";

test("store presentation updates without sharing branding between tenants", () => {
    const restaurant = reactive({
        store_type: { slug: "restaurant" },
        theme: "fashion",
        settings: { accent: "#78452d" },
    });
    const grocery = reactive({
        store_type: { slug: "grocery" },
        theme: "grocery",
        settings: {},
    });
    const first = useStorePresentation(() => restaurant).presentation;
    const second = useStorePresentation(() => grocery).presentation;
    assert.equal(first.value.label, "Our menu");
    assert.equal(first.value.restaurant, true);
    assert.equal(second.value.restaurant, false);
    assert.equal(second.value.label, "Shop groceries");
    restaurant.settings.accent = "#112233";
    assert.equal(first.value.brand, "#112233");
    assert.equal(second.value.brand, "#356044");
});

test("invalid branding values use a safe theme palette", () => {
    for (const accent of [
        "url(https://example.test)",
        "red; color:white",
        "#xyzxyz",
        "",
        null,
    ]) {
        const { presentation } = useStorePresentation(() => ({
            theme: "electronics",
            settings: { accent },
        }));
        assert.equal(presentation.value.brand, "#334d70");
    }
});

test("light and dark merchant brand colors retain readable foregrounds", () => {
    const store = reactive({ settings: { accent: "#ffffff" } });
    const { presentation } = useStorePresentation(() => store);
    assert.equal(presentation.value.brandInk, "#14251f");
    assert.equal(presentation.value.brandText, "#14251f");
    store.settings.accent = "#000000";
    assert.equal(presentation.value.brandInk, "#ffffff");
    assert.equal(presentation.value.brandText, "#000000");
});

test("all existing theme selections remain available without changing store vocabulary", () => {
    for (const theme of [
        "electronics",
        "fashion",
        "furniture",
        "grocery",
        "kids",
        "manti",
    ]) {
        const { presentation } = useStorePresentation(() => ({
            theme,
            store_type: { slug: "fashion" },
        }));
        assert.equal(presentation.value.label, "The collection");
        assert.match(presentation.value.brand, /^#[a-f0-9]{6}$/);
        assert.match(presentation.value.wash, /^#[a-f0-9]{6}$/);
    }
});

test("custom business types have a functional generic storefront presentation", () => {
    const { presentation } = useStorePresentation(() => ({
        store_type: { slug: "custom-business" },
    }));
    assert.equal(presentation.value.restaurant, false);
    assert.equal(presentation.value.action, "Explore the collection");
});

test("empty serialized filters cannot select the Array.sort function", async () => {
    const { filterOption } =
        await import("../resources/js/Composables/useFilters.js");
    for (const filters of [
        [],
        {},
        null,
        { sort: "" },
        { sort: "unsupported" },
    ]) {
        assert.equal(
            filterOption(filters, "sort", ["latest", "name"], "latest"),
            "latest",
        );
        assert.equal(
            filterOption(
                filters,
                "sort",
                ["sort_order", "name", "stores_count"],
                "sort_order",
            ),
            "sort_order",
        );
    }
    assert.equal(
        filterOption({ sort: "name" }, "sort", ["latest", "name"], "latest"),
        "name",
    );
});
