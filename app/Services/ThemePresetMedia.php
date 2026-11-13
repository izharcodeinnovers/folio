<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Theme;
use App\Models\ThemeAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ThemePresetMedia
{
    /** @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public function settings(Store $store, Theme $theme, string $section, array $settings): array
    {
        foreach ($theme->default_blueprint['media'][$section] ?? [] as $index => $filename) {
            $asset = $this->asset($store, $filename);
            if ($section === 'gallery') {
                $settings['items'][$index]['image_asset_id'] = $asset->id;
            } else {
                $settings['image_asset_id'] = $asset->id;
            }
        }

        return $settings;
    }

    public function asset(Store $store, string $filename): ThemeAsset
    {
        $path = $this->path($filename);
        $checksum = hash_file('sha256', $path);
        $existing = $store->themeAssets()->where('checksum', $checksum)->where('processing_status', 'ready')->first();
        if ($existing && Storage::disk('local')->exists($existing->original_path)) {
            return $existing;
        }

        return app(ThemeAssetService::class)->upload($store, new UploadedFile($path, $filename, 'image/jpeg', null, true), $store->user_id, $store->name);
    }

    public function productImage(Store $store, string $filename): string
    {
        $path = 'stores/'.$store->id.'/demo/'.$filename;
        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, file_get_contents($this->path($filename)));
        }

        return $path;
    }

    private function path(string $filename): string
    {
        if (! preg_match('/^[a-z0-9-]+\.jpg$/', $filename) || ! is_file($path = database_path('seeders/assets/themes/'.$filename))) {
            throw new RuntimeException('The bundled theme photograph is missing or invalid: '.$filename);
        }

        return $path;
    }
}
