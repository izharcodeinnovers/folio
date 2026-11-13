import { test } from "node:test";
import assert from "node:assert/strict";
import fs from "node:fs";
import { reactive, nextTick } from "vue";
import { applyDisplayPreferences, watchDisplayPreferences, displayPreferences, t, tc } from "../resources/js/Composables/useDisplayPreferences.js";
import { convertedMinor, money } from "../resources/js/Composables/useMoney.js";

test("conversion respects currency exponents, rounding and original amounts", () => {
    const rates = { USD: "1", EUR: "0.9", JPY: "150", KWD: "0.3" };
    assert.equal(convertedMinor(1000, "USD", "EUR", rates), 900);
    assert.equal(convertedMinor(900, "EUR", "USD", rates), 1000);
    assert.equal(convertedMinor(1000, "USD", "JPY", rates), 1500);
    assert.equal(convertedMinor(1000, "USD", "KWD", rates), 3000);
    assert.equal(convertedMinor(3000, "KWD", "USD", rates), 1000);
    assert.equal(convertedMinor(1, "USD", "EUR", rates), 1);
    assert.equal(convertedMinor(-1, "USD", "EUR", rates), -1);
    assert.equal(convertedMinor(1000, "USD", "USD", rates), 1000);
    assert.equal(convertedMinor(1000, "USD", "GBP", rates), null);
    assert.equal(convertedMinor(1000, "USD", "EUR", { USD: "1", EUR: "0" }), null);
    applyDisplayPreferences({ language: "en", currency: "EUR", rates });
    assert.match(money(1000, "USD"), /EUR.*9\.00.*USD.*10\.00.*estimate/);
    assert.match(money(1000, "GBP"), /GBP.*Conversion unavailable/);
});

test("translations have matching keys and support fallback, interpolation and plural forms", () => {
    const read = locale => JSON.parse(fs.readFileSync(new URL(`../resources/lang/${locale}.json`, import.meta.url)));
    const en = read("en");
    for (const locale of ["ar", "he"]) {
        const translated = read(locale);
        assert.deepEqual(Object.keys(translated).sort(), Object.keys(en).sort());
        assert.notEqual(translated.Monthly, "Monthly");
        assert.ok(Object.values(translated).every(value => typeof value === "string" && value.length));
    }
    applyDisplayPreferences({ language: "en", translations: { "Hello :name": "Welcome :name", items: ":count item|:count items" } });
    assert.equal(t("Hello :name", { name: "Sam" }), "Welcome Sam");
    assert.equal(t("Missing key"), "Missing key");
    assert.equal(tc("items", 1), "1 item");
    assert.equal(tc("items", 2), "2 items");
    const originalDocument = globalThis.document;
    globalThis.document = { documentElement: {} };
    applyDisplayPreferences({ language: "ar", direction: "rtl" });
    assert.equal(document.documentElement.dir, "rtl");
    applyDisplayPreferences({ language: "en", direction: "ltr" });
    assert.equal(document.documentElement.dir, "ltr");
    globalThis.document = originalDocument;
});


test("preferences initialize before Inertia page props exist and update after reload", async () => {
    const page = reactive({});
    const stop = watchDisplayPreferences(page, { language: "ar", direction: "rtl", currency: "USD" });
    assert.equal(displayPreferences.language, "ar");
    assert.equal(displayPreferences.direction, "rtl");
    page.props = { display: { language: "en", direction: "ltr", currency: "EUR" } };
    await nextTick();
    assert.equal(displayPreferences.language, "en");
    assert.equal(displayPreferences.currency, "EUR");
    assert.equal(displayPreferences.direction, "ltr");
    stop();
});
