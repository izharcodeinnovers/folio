export function requiresVariant(product) {
    return ["configurable", "physical", "digital"].includes(product.type);
}

export function availableQuantity(product, variant = null) {
    if (product.type === "virtual") return 999;
    if (product.type === "downloadable") return product.has_download ? 999 : 0;
    const item = requiresVariant(product) ? variant : product;
    return item ? Math.max(0, Number(item.on_hand) - Number(item.reserved)) : 0;
}

export function isAvailable(product) {
    if (product.status !== "published") return false;
    return requiresVariant(product)
        ? product.variants.some((variant) => availableQuantity(product, variant) > 0)
        : availableQuantity(product) > 0;
}

export function priceFor(product) {
    if (!requiresVariant(product)) return product.price_minor;
    const available = product.variants.filter((variant) => availableQuantity(product, variant) > 0);
    const variants = available.length ? available : product.variants;
    return variants.length ? Math.min(...variants.map((variant) => variant.price_minor)) : null;
}
