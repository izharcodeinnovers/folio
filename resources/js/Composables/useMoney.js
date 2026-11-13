import { displayPreferences, t } from "./useDisplayPreferences.js";

function rateFraction(value) {
    const text = String(value);
    if (!/^\d+(\.\d{1,12})?$/.test(text)) return null;
    const [whole, fraction = ""] = text.split(".");
    const numerator = BigInt(whole + fraction);
    return numerator > 0n ? [numerator, 10n ** BigInt(fraction.length)] : null;
}

export function currencyDigits(currency) {
    return new Intl.NumberFormat("en", { style: "currency", currency }).resolvedOptions().maximumFractionDigits;
}

export function convertedMinor(value, source, target, rates, exponent = currencyDigits(source)) {
    if (!Number.isSafeInteger(Number(value))) return null;
    if (source === target) return Number(value);
    const from = rateFraction(rates[source]);
    const to = rateFraction(rates[target]);
    if (!from || !to) return null;
    const input = BigInt(value);
    const numerator = (input < 0n ? -input : input) * to[0] * from[1] * 10n ** BigInt(currencyDigits(target));
    const denominator = to[1] * from[0] * 10n ** BigInt(exponent);
    const rounded = (numerator * 2n + denominator) / (2n * denominator);
    const result = Number(input < 0n ? -rounded : rounded);
    return Number.isSafeInteger(result) ? result : null;
}

export function money(value, currency = "USD", exponent) {
    const format = (amount, code, digits = currencyDigits(code)) => new Intl.NumberFormat(displayPreferences.language, {
        style: "currency", currency: code, currencyDisplay: "code",
    }).format(Number(amount || 0) / 10 ** digits);
    const original = format(value, currency, exponent);
    const target = displayPreferences.currency;
    if (target === currency) return original;
    const converted = convertedMinor(value, currency, target, displayPreferences.rates, exponent);
    return converted === null
        ? `${original} (${t("Conversion unavailable")})`
        : `${format(converted, target)} (≈ ${original} · ${t("estimate")})`;
}

export function date(value) {
    return value ? new Date(value).toLocaleDateString(displayPreferences.language, {
        year: "numeric", month: "short", day: "numeric",
    }) : "—";
}
