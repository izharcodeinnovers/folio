<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveThemeDraftRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'lock_version' => ['required', 'integer', 'min:1'],
            'tokens' => ['required', 'array:primary,secondary,surface,font,radius,header_layout,footer_layout,logo_asset_id,favicon_asset_id,button_style,product_ratio,grid_density'],
            'tokens.primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tokens.secondary' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tokens.surface' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tokens.font' => ['required', Rule::in(['system', 'serif', 'sans'])],
            'tokens.radius' => ['required', Rule::in(['sharp', 'rounded', 'soft'])],
            'tokens.header_layout' => ['required', Rule::in(['standard', 'centered'])],
            'tokens.footer_layout' => ['required', Rule::in(['standard', 'columns'])],
            'tokens.logo_asset_id' => ['nullable', 'integer'],
            'tokens.favicon_asset_id' => ['nullable', 'integer'],
            'tokens.button_style' => ['nullable', Rule::in(['solid', 'outline'])],
            'tokens.product_ratio' => ['nullable', Rule::in(['square', 'portrait', 'landscape'])],
            'tokens.grid_density' => ['nullable', Rule::in(['comfortable', 'compact'])],
            'system_layouts' => ['nullable', 'array:header,footer,product,cart,checkout,account'],
            'pages' => ['required', 'array', 'min:1', 'max:150'],
            'pages.*' => ['required', 'array:page_id,title,slug,visibility,visible_from,seo_title,seo_description,robots_noindex,layout_key,sections'],
            'pages.*.page_id' => ['nullable', 'integer'],
            'pages.*.title' => ['required', 'string', 'max:200'],
            'pages.*.slug' => ['required', 'string', 'max:200'],
            'pages.*.visibility' => ['required', Rule::in(['published', 'hidden'])],
            'pages.*.visible_from' => ['nullable', 'date'],
            'pages.*.seo_title' => ['nullable', 'string', 'max:200'],
            'pages.*.seo_description' => ['nullable', 'string', 'max:500'],
            'pages.*.robots_noindex' => ['nullable', 'boolean'],
            'pages.*.layout_key' => ['nullable', Rule::in(['standard', 'wide', 'narrow'])],
            'pages.*.sections' => ['nullable', 'array', 'max:100'],
            'pages.*.sections.*.template_id' => ['required', 'integer'],
            'pages.*.sections.*.stable_key' => ['nullable', 'uuid'],
            'pages.*.sections.*.enabled' => ['nullable', 'boolean'],
            'pages.*.sections.*.visible_from' => ['nullable', 'date'],
            'pages.*.sections.*.visible_until' => ['nullable', 'date'],
            'pages.*.sections.*.settings' => ['nullable', 'array:title,eyebrow,description,body,button_label,button_link,image_asset_id,layout,columns,limit,category_id,product_ids,items,background,foreground,spacing,alignment,alt_text,autoplay,autoplay_speed,transition,transition_duration,show_arrows,show_dots,infinite_loop,desktop_height,mobile_height,full_width'],
            'pages.*.sections.*.settings.title' => ['nullable', 'string', 'max:200'],
            'pages.*.sections.*.settings.eyebrow' => ['nullable', 'string', 'max:100'],
            'pages.*.sections.*.settings.description' => ['nullable', 'string', 'max:2000'],
            'pages.*.sections.*.settings.body' => ['nullable', 'string', 'max:10000'],
            'pages.*.sections.*.settings.button_label' => ['nullable', 'string', 'max:100'],
            'pages.*.sections.*.settings.button_link' => ['nullable', 'string', 'max:300', 'regex:/^(\/(?!\/)|https:\/\/)/'],
            'pages.*.sections.*.settings.image_asset_id' => ['nullable', 'integer'],
            'pages.*.sections.*.settings.product_ids' => ['nullable', 'array', 'max:50'],
            'pages.*.sections.*.settings.product_ids.*' => ['integer', 'distinct'],
            'pages.*.sections.*.settings.layout' => ['nullable', Rule::in(['standard', 'split', 'grid'])],
            'pages.*.sections.*.settings.columns' => ['nullable', 'integer', 'between:1,6'],
            'pages.*.sections.*.settings.limit' => ['nullable', 'integer', 'between:1,24'],
            'pages.*.sections.*.settings.spacing' => ['nullable', Rule::in(['small', 'medium', 'large'])],
            'pages.*.sections.*.settings.alignment' => ['nullable', Rule::in(['left', 'center', 'right'])],
            'pages.*.sections.*.settings.autoplay' => ['nullable', 'boolean'],
            'pages.*.sections.*.settings.autoplay_speed' => ['nullable', 'integer', 'between:1500,15000'],
            'pages.*.sections.*.settings.transition' => ['nullable', Rule::in(['fade', 'slide'])],
            'pages.*.sections.*.settings.transition_duration' => ['nullable', 'integer', 'between:150,2000'],
            'pages.*.sections.*.settings.show_arrows' => ['nullable', 'boolean'],
            'pages.*.sections.*.settings.show_dots' => ['nullable', 'boolean'],
            'pages.*.sections.*.settings.infinite_loop' => ['nullable', 'boolean'],
            'pages.*.sections.*.settings.desktop_height' => ['nullable', 'integer', 'between:320,900'],
            'pages.*.sections.*.settings.mobile_height' => ['nullable', 'integer', 'between:260,700'],
            'pages.*.sections.*.settings.full_width' => ['nullable', 'boolean'],
            'pages.*.sections.*.settings.items' => ['nullable', 'array'],
            'pages.*.sections.*.settings.items.*' => ['array:stable_key,enabled,title,subtitle,description,image_asset_id,desktop_image_asset_id,mobile_image_asset_id,alt_text,button_label,button_link,text_alignment,text_position,vertical_position,mobile_text_alignment,mobile_text_position,background_color,text_color,overlay_opacity,question,answer'],
            'pages.*.sections.*.settings.items.*.stable_key' => ['nullable', 'uuid'],
            'pages.*.sections.*.settings.items.*.enabled' => ['nullable', 'boolean'],
            'pages.*.sections.*.settings.items.*.title' => ['nullable', 'string', 'max:200'],
            'pages.*.sections.*.settings.items.*.subtitle' => ['nullable', 'string', 'max:200'],
            'pages.*.sections.*.settings.items.*.description' => ['nullable', 'string', 'max:2000'],
            'pages.*.sections.*.settings.items.*.image_asset_id' => ['nullable', 'integer'],
            'pages.*.sections.*.settings.items.*.desktop_image_asset_id' => ['nullable', 'integer'],
            'pages.*.sections.*.settings.items.*.mobile_image_asset_id' => ['nullable', 'integer'],
            'pages.*.sections.*.settings.items.*.alt_text' => ['nullable', 'string', 'max:250'],
            'pages.*.sections.*.settings.items.*.button_label' => ['nullable', 'string', 'max:100'],
            'pages.*.sections.*.settings.items.*.button_link' => ['nullable', 'string', 'max:300', 'regex:/^(\/(?!\/)|https:\/\/)/'],
            'pages.*.sections.*.settings.items.*.text_alignment' => ['nullable', Rule::in(['left', 'center', 'right'])],
            'pages.*.sections.*.settings.items.*.text_position' => ['nullable', Rule::in(['left', 'center', 'right'])],
            'pages.*.sections.*.settings.items.*.vertical_position' => ['nullable', Rule::in(['top', 'center', 'bottom'])],
            'pages.*.sections.*.settings.items.*.mobile_text_alignment' => ['nullable', Rule::in(['left', 'center', 'right'])],
            'pages.*.sections.*.settings.items.*.mobile_text_position' => ['nullable', Rule::in(['left', 'center', 'right'])],
            'pages.*.sections.*.settings.items.*.background_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'pages.*.sections.*.settings.items.*.text_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'pages.*.sections.*.settings.items.*.overlay_opacity' => ['nullable', 'numeric', 'between:0,0.8'],
            'pages.*.sections.*.settings.items.*.question' => ['nullable', 'string', 'max:500'],
            'pages.*.sections.*.settings.items.*.answer' => ['nullable', 'string', 'max:5000'],
            'pages.*.sections.*.settings.background' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'pages.*.sections.*.settings.foreground' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'pages.*.sections.*.source' => ['nullable', 'array:kind,ids,category_id,sort'],
            'pages.*.sections.*.responsive' => ['nullable', 'array:desktop,tablet,mobile'],
            'pages.*.sections.*.responsive.desktop' => ['nullable', 'array:hidden'],
            'pages.*.sections.*.responsive.tablet' => ['nullable', 'array:hidden'],
            'pages.*.sections.*.responsive.mobile' => ['nullable', 'array:hidden'],
            'pages.*.sections.*.responsive.*.hidden' => ['nullable', 'boolean'],
            'menus' => ['nullable', 'array', 'max:10'],
            'menus.*.key' => ['required', 'alpha_dash', 'max:80'],
            'menus.*.name' => ['required', 'string', 'max:120'],
            'menus.*.items' => ['nullable', 'array', 'max:30'],
            'menus.*.items.*.label' => ['required', 'string', 'max:120'],
            'menus.*.items.*.target_type' => ['required', Rule::in(['page', 'product', 'category', 'route', 'external', 'email', 'phone'])],
            'menus.*.items.*.target' => ['required', 'array'],
            'menus.*.items.*.children' => ['nullable', 'array', 'max:20'],
            'menus.*.items.*.children.*.label' => ['required', 'string', 'max:120'],
            'menus.*.items.*.children.*.target_type' => ['required', Rule::in(['page', 'product', 'category', 'route', 'external', 'email', 'phone'])],
            'menus.*.items.*.children.*.target' => ['required', 'array'],
            'menus.*.items.*.children.*.children' => ['nullable', 'array', 'max:20'],
            'menus.*.items.*.children.*.children.*.label' => ['required', 'string', 'max:120'],
            'menus.*.items.*.children.*.children.*.target_type' => ['required', Rule::in(['page', 'product', 'category', 'route', 'external', 'email', 'phone'])],
            'menus.*.items.*.children.*.children.*.target' => ['required', 'array'],
        ];
    }
}
