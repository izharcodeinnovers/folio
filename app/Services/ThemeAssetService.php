<?php

namespace App\Services;

use App\Models\Store;
use App\Models\ThemeAsset;
use App\Models\ThemeConfiguration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ThemeAssetService
{
    public function referencedAssetIds(ThemeConfiguration $configuration): array
    {
        $configuration->load('pages.sections');
        $ids = [];
        $scan = function ($value) use (&$scan, &$ids): void {
            if (! is_array($value)) {
                return;
            }
            foreach ($value as $key => $item) {
                if (str_ends_with((string) $key, '_asset_id') && is_numeric($item) && (int) $item > 0) {
                    $ids[] = (int) $item;
                } elseif (is_array($item)) {
                    $scan($item);
                }
            }
        };
        $scan($configuration->tokens);
        foreach ($configuration->pages as $page) {
            if ($page->og_asset_id) {
                $ids[] = $page->og_asset_id;
            }
            foreach ($page->sections as $section) {
                $scan($section->settings);
            }
        }

        return array_values(array_unique($ids));
    }

    public function upload(Store $store, UploadedFile $file, ?int $userId, ?string $altText): ThemeAsset
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true) || $info[0] * $info[1] > 40_000_000 || $info[0] < 16 || $info[1] < 16) {
            throw ValidationException::withMessages(['image' => 'Choose a valid JPEG, PNG, or WebP image between 16 pixels and 40 megapixels.']);
        }
        $uuid = (string) Str::uuid();
        $path = $file->storeAs("themes/{$store->id}/{$uuid}", 'original.'.$file->guessExtension(), 'local');
        $asset = ThemeAsset::create(['store_id' => $store->id, 'uuid' => $uuid, 'disk' => 'local', 'original_path' => $path, 'original_name' => Str::limit($file->getClientOriginalName(), 250), 'mime_type' => $info['mime'], 'bytes' => $file->getSize(), 'width' => $info[0], 'height' => $info[1], 'checksum' => hash_file('sha256', $file->getRealPath()), 'alt_text' => $altText, 'uploaded_by' => $userId, 'processing_status' => 'ready']);
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $image) {
            $asset->update(['processing_status' => 'failed', 'failure_code' => 'decode_failed']);
            throw ValidationException::withMessages(['image' => 'This image could not be processed.']);
        }
        foreach (['thumbnail' => 240, 'small' => 480, 'medium' => 960, 'large' => 1600, 'favicon' => 64] as $key => $width) {
            $ratio = min(1, $width / max($info[0], $info[1]));
            $resized = imagescale($image, max(1, (int) round($info[0] * $ratio)), max(1, (int) round($info[1] * $ratio)));
            ob_start();
            imagewebp($resized, null, 82);
            $bytes = ob_get_clean();
            imagedestroy($resized);
            $variantPath = "themes/{$store->id}/{$uuid}/{$key}.webp";
            Storage::disk('local')->put($variantPath, $bytes);
            $asset->variants()->create(['store_id' => $store->id, 'variant_key' => $key, 'path' => $variantPath, 'mime_type' => 'image/webp', 'bytes' => strlen($bytes), 'width' => max(1, (int) round($info[0] * $ratio)), 'height' => max(1, (int) round($info[1] * $ratio)), 'checksum' => hash('sha256', $bytes)]);
        }
        imagedestroy($image);

        return $asset;
    }
}
