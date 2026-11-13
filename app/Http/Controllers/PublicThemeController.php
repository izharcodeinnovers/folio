<?php

namespace App\Http\Controllers;

use App\Models\Theme;
use App\Services\PublicThemePreview;
use App\Services\ThemeRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicThemeController extends Controller
{
    public function index(PublicThemePreview $preview): Response
    {
        return Inertia::render('Public/Themes', [
            'themes' => $this->available()->orderBy('name')->orderByDesc('released_at')->get()->map(fn (Theme $theme) => $preview->card($theme)),
        ]);
    }

    public function show(Request $request, string $slug, PublicThemePreview $preview): Response
    {
        return Inertia::render('Public/ThemeDetails', ['theme' => $preview->card($this->resolve($request, $slug))]);
    }

    public function preview(Request $request, string $slug, PublicThemePreview $preview): Response
    {
        return Inertia::render('Public/ThemePreview', ['theme' => $preview->card($this->resolve($request, $slug))]);
    }

    public function frame(Request $request, string $slug, PublicThemePreview $preview): Response
    {
        $theme = $this->resolve($request, $slug);

        return Inertia::render('Public/ThemePreviewFrame', ['theme' => $preview->card($theme)] + $preview->render($theme));
    }

    public function media(Request $request, string $slug, string $filename, PublicThemePreview $preview): BinaryFileResponse
    {
        $theme = $this->resolve($request, $slug);
        abort_unless(in_array($filename, $preview->images($theme), true), 404);

        return response()->file(database_path('seeders/assets/themes/'.$filename), ['Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function available(): Builder
    {
        return Theme::query()->with(['family', 'storeTypes', 'sectionTemplates'])
            ->where('status', 'available')->whereIn('renderer_key', ThemeRegistry::RENDERERS)
            ->whereHas('family', fn (Builder $query) => $query->where('is_available', true));
    }

    private function resolve(Request $request, string $slug): Theme
    {
        $data = $request->validate(['version' => ['nullable', 'string', 'max:80']]);

        return $this->available()->whereHas('family', fn (Builder $query) => $query->where('slug', $slug))
            ->when($data['version'] ?? null, fn (Builder $query, string $version) => $query->where('version', $version))
            ->orderByDesc('released_at')->orderByDesc('id')->firstOrFail();
    }
}
