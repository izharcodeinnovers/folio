export function filterOption(filters, key, allowed, fallback) {
    const value = filters?.[key];
    return typeof value === "string" && allowed.includes(value)
        ? value
        : fallback;
}
