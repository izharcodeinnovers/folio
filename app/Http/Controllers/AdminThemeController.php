<?php

namespace App\Http\Controllers;

use App\Models\SectionTemplate;
use App\Models\StoreType;
use App\Models\Theme;
use App\Models\ThemeFamily;
use App\Services\AccessService;
use App\Services\ThemeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminThemeController extends Controller
{
    public function index(): Response
    {
        app(AccessService::class)->platform('content');

        return Inertia::render('Admin/Themes', [
            'families' => ThemeFamily::with('themes.storeTypes')->orderBy('name')->get(),
            'storeTypes' => StoreType::orderBy('name')->get(['id', 'name', 'slug', 'is_active']),
            'templates' => SectionTemplate::with('storeTypes:id,name')->orderBy('name')->get(),
            'defaults' => DB::table('store_type_theme_defaults')->pluck('theme_id', 'store_type_id'),
            'renderers' => ThemeRegistry::RENDERERS,
            'sectionRenderers' => ThemeRegistry::SECTIONS,
        ]);
    }

    public function family(Request $request, ?ThemeFamily $family = null): RedirectResponse
    {
        app(AccessService::class)->platform('content');
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'slug' => ['required', 'alpha_dash', 'max:80', Rule::unique('theme_families', 'slug')->ignore($family?->id)], 'description' => ['nullable', 'string', 'max:2000'], 'is_available' => ['required', 'boolean']]);
        if ($family && ! $data['is_available'] && DB::table('store_type_theme_defaults')->join('themes', 'themes.id', '=', 'store_type_theme_defaults.theme_id')->where('themes.theme_family_id', $family->id)->exists()) {
            throw ValidationException::withMessages(['is_available' => 'Choose replacement defaults before retiring this family.']);
        }
        $family ? $family->update($data) : ThemeFamily::create($data);

        return back()->with('success', 'Theme family saved.');
    }

    public function release(Request $request, ?Theme $theme = null): RedirectResponse
    {
        app(AccessService::class)->platform('content');
        $data = $request->validate([
            'theme_family_id' => ['required', 'exists:theme_families,id'], 'version' => ['required', 'regex:/^\d+\.\d+\.\d+$/', 'max:32', Rule::unique('themes', 'version')->where('theme_family_id', $request->input('theme_family_id'))->ignore($theme?->id)],
            'name' => ['required', 'string', 'max:120'], 'renderer_key' => ['required', Rule::in(ThemeRegistry::RENDERERS)],
            'status' => ['required', Rule::in(['draft', 'available', 'retired'])],
            'default_tokens' => ['required', 'array'], 'default_tokens.primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'default_tokens.surface' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'default_blueprint' => ['required', 'array'], 'store_type_ids' => ['required', 'array', 'min:1'], 'store_type_ids.*' => ['required', 'integer', 'distinct', 'exists:store_types,id'],
            'template_ids' => ['required', 'array', 'min:1'], 'template_ids.*' => ['required', 'integer', 'distinct', 'exists:section_templates,id'],
        ]);
        if ($theme && $theme->status !== 'draft') {
            if ($data['status'] === 'retired' && $theme->status === 'available' && ! DB::table('store_type_theme_defaults')->where('theme_id', $theme->id)->exists()) {
                $theme->update(['status' => 'retired']);

                return back()->with('success', 'Release retired for new installations. Existing stores retain it.');
            }
            throw ValidationException::withMessages(['status' => 'Released versions are immutable. Create a new version to change the design.']);
        }

        return DB::transaction(function () use ($theme, $data) {
            $family = ThemeFamily::findOrFail($data['theme_family_id']);
            abort_unless($family->is_available, 422);
            $values = collect($data)->except(['store_type_ids', 'template_ids'])->all();
            $values['schema_version'] = 1;
            $values['released_at'] = $data['status'] === 'available' ? now() : null;
            $theme ? $theme->update($values) : $theme = Theme::create($values);
            $theme->storeTypes()->sync($data['store_type_ids']);
            $templates = SectionTemplate::whereIn('id', $data['template_ids'])->where('status', 'available')->get();
            abort_unless($templates->count() === count($data['template_ids']), 422);
            $theme->sectionTemplates()->sync($templates->mapWithKeys(fn ($template) => [$template->id => ['allowed_layouts' => json_encode(['standard', 'split', 'grid'])]])->all());

            return back()->with('success', 'Theme release saved.');
        });
    }

    public function template(Request $request, ?SectionTemplate $template = null): RedirectResponse
    {
        app(AccessService::class)->platform('content');
        $data = $request->validate(['key' => ['required', Rule::in(array_keys(ThemeRegistry::SECTIONS))], 'version' => ['required', 'integer', 'min:1', Rule::unique('section_templates', 'version')->where('key', $request->input('key'))->ignore($template?->id)], 'name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:2000'], 'status' => ['required', Rule::in(['available', 'retired'])], 'store_type_ids' => ['required', 'array', 'min:1'], 'store_type_ids.*' => ['integer', 'distinct', 'exists:store_types,id']]);
        if ($template && $template->themes()->exists() && $data['status'] !== 'retired') {
            throw ValidationException::withMessages(['status' => 'A template used by a release is immutable. Create a new version.']);
        }
        $values = collect($data)->except('store_type_ids')->all() + ['renderer_key' => $data['key'], 'schema_version' => 1, 'field_schema' => ['title' => 'string', 'description' => 'string'], 'default_settings' => [], 'supported_page_kinds' => ['home', 'custom', 'journal'], 'required_modules' => ThemeRegistry::SECTIONS[$data['key']][1]];
        $template ? $template->update($values) : $template = SectionTemplate::create($values);
        $template->storeTypes()->sync($data['store_type_ids']);

        return back()->with('success', 'Section template saved.');
    }

    public function defaultTheme(Request $request): RedirectResponse
    {
        app(AccessService::class)->platform('content');
        $data = $request->validate(['store_type_id' => ['required', 'exists:store_types,id'], 'theme_id' => ['required', 'exists:themes,id']]);
        $theme = Theme::whereKey($data['theme_id'])->where('status', 'available')->whereHas('family', fn ($query) => $query->where('is_available', true))->firstOrFail();
        abort_unless($theme->storeTypes()->whereKey($data['store_type_id'])->exists(), 422);
        DB::table('store_type_theme_defaults')->updateOrInsert(['store_type_id' => $data['store_type_id']], ['theme_id' => $theme->id]);

        return back()->with('success', 'New stores of this type will receive the selected theme.');
    }
}
