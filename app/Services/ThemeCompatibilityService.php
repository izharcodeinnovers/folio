<?php

namespace App\Services;

use App\Models\SectionTemplate;
use App\Models\Store;
use App\Models\Theme;

class ThemeCompatibilityService
{
    public function canInstall(Store $store, Theme $theme): bool
    {
        return $theme->status === 'available'
            && $theme->family->is_available
            && in_array($theme->renderer_key, ThemeRegistry::RENDERERS, true)
            && $theme->storeTypes()->whereKey($store->store_type_id)->exists();
    }

    public function supportsSection(Store $store, Theme $theme, SectionTemplate $template, string $pageKind, ?string $layout = null): bool
    {
        if ($template->status !== 'available'
            || ! isset(ThemeRegistry::SECTIONS[$template->renderer_key])
            || ! in_array($pageKind, $template->supported_page_kinds ?? [], true)
            || ! $template->storeTypes()->whereKey($store->store_type_id)->exists()) {
            return false;
        }

        $pivot = $theme->sectionTemplates()->whereKey($template->id)->first();
        if (! $pivot) {
            return false;
        }

        $layouts = $pivot->pivot->allowed_layouts ?? null;
        $layouts = is_string($layouts) ? json_decode($layouts, true) : $layouts;

        return $layout === null || in_array($layout, is_array($layouts) ? $layouts : ['standard'], true);
    }
}
