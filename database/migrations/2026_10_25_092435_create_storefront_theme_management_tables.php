<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_families', function (Blueprint $t): void {
            $t->id();
            $t->string('slug', 80)->unique();
            $t->string('name', 120);
            $t->text('description')->nullable();
            $t->string('preview_asset_path')->nullable();
            $t->boolean('is_available')->default(true);
            $t->timestamps();
        });
        Schema::create('themes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('theme_family_id')->constrained()->restrictOnDelete();
            $t->string('version', 32);
            $t->string('name', 120);
            $t->string('renderer_key', 80);
            $t->unsignedInteger('schema_version')->default(1);
            $t->json('default_tokens');
            $t->json('default_blueprint');
            $t->string('preview_asset_path')->nullable();
            $t->string('status')->default('available');
            $t->timestamp('released_at')->nullable();
            $t->unique(['theme_family_id', 'version']);
            $t->timestamps();
        });
        Schema::create('section_templates', function (Blueprint $t): void {
            $t->id();
            $t->string('key', 80);
            $t->unsignedInteger('version')->default(1);
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('renderer_key', 80);
            $t->unsignedInteger('schema_version')->default(1);
            $t->json('field_schema');
            $t->json('default_settings');
            $t->json('supported_page_kinds');
            $t->json('required_modules');
            $t->string('status')->default('available');
            $t->unique(['key', 'version']);
            $t->timestamps();
        });
        Schema::create('store_themes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->foreignId('theme_id')->constrained()->restrictOnDelete();
            $t->string('name', 120);
            $t->unsignedBigInteger('draft_configuration_id')->nullable();
            $t->foreignId('installed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('archived_at')->nullable();
            $t->unique(['store_id', 'theme_id']);
            $t->unique(['store_id', 'id']);
            $t->timestamps();
        });
        Schema::create('theme_configurations', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('store_theme_id');
            $t->unsignedBigInteger('revision');
            $t->unsignedInteger('schema_version')->default(1);
            $t->string('state')->default('draft');
            $t->json('tokens');
            $t->json('system_layouts');
            $t->json('manifest')->nullable();
            $t->char('content_hash', 64)->nullable();
            $t->unsignedBigInteger('lock_version')->default(1);
            $t->unsignedBigInteger('base_configuration_id')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('sealed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('sealed_at')->nullable();
            $t->unique(['store_theme_id', 'revision']);
            $t->unique(['store_id', 'id']);
            $t->unique(['store_id', 'store_theme_id', 'id'], 'tc_store_install_id');
            $t->foreign(['store_id', 'store_theme_id'], 'tc_install')->references(['store_id', 'id'])->on('store_themes')->restrictOnDelete();
            $t->foreign(['store_id', 'base_configuration_id'], 'tc_base')->references(['store_id', 'id'])->on('theme_configurations')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('storefront_states', function (Blueprint $t): void {
            $t->foreignId('store_id')->primary()->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('published_configuration_id');
            $t->unsignedBigInteger('generation')->default(1);
            $t->timestamp('published_at');
            $t->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreign(['store_id', 'published_configuration_id'], 'state_config')->references(['store_id', 'id'])->on('theme_configurations')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('theme_publications', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('configuration_id');
            $t->unsignedBigInteger('previous_configuration_id')->nullable();
            $t->uuid('idempotency_key');
            $t->string('action');
            $t->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('reason')->nullable();
            $t->unique(['store_id', 'idempotency_key']);
            $t->foreign(['store_id', 'configuration_id'], 'pub_config')->references(['store_id', 'id'])->on('theme_configurations')->restrictOnDelete();
            $t->foreign(['store_id', 'previous_configuration_id'], 'pub_previous')->references(['store_id', 'id'])->on('theme_configurations')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('storefront_pages', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->string('stable_key', 80);
            $t->string('kind');
            $t->foreignId('legacy_page_id')->nullable()->unique()->constrained('pages')->restrictOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('archived_at')->nullable();
            $t->unique(['store_id', 'stable_key']);
            $t->unique(['store_id', 'id']);
            $t->timestamps();
        });
        Schema::create('theme_assets', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->uuid('uuid')->unique();
            $t->string('disk')->default('local');
            $t->string('original_path');
            $t->string('original_name');
            $t->string('mime_type');
            $t->unsignedBigInteger('bytes');
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->char('checksum', 64);
            $t->string('alt_text', 250)->nullable();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('processing_status')->default('ready');
            $t->string('failure_code')->nullable();
            $t->softDeletes();
            $t->unique(['store_id', 'id']);
            $t->timestamps();
        });
        Schema::create('storefront_page_versions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('configuration_id');
            $t->unsignedBigInteger('storefront_page_id');
            $t->string('title', 200);
            $t->string('slug', 200);
            $t->string('visibility')->default('hidden');
            $t->timestamp('visible_from')->nullable();
            $t->string('seo_title', 200)->nullable();
            $t->string('seo_description', 500)->nullable();
            $t->unsignedBigInteger('og_asset_id')->nullable();
            $t->boolean('robots_noindex')->default(false);
            $t->string('locale', 10)->default('en');
            $t->string('layout_key', 80)->default('standard');
            $t->unique(['configuration_id', 'storefront_page_id'], 'pv_page');
            $t->unique(['configuration_id', 'slug']);
            $t->unique(['store_id', 'configuration_id', 'id'], 'pv_store_config_id');
            $t->foreign(['store_id', 'configuration_id'], 'pv_config')->references(['store_id', 'id'])->on('theme_configurations')->restrictOnDelete();
            $t->foreign(['store_id', 'storefront_page_id'], 'pv_identity')->references(['store_id', 'id'])->on('storefront_pages')->restrictOnDelete();
            $t->foreign(['store_id', 'og_asset_id'], 'pv_asset')->references(['store_id', 'id'])->on('theme_assets')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('page_sections', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('configuration_id');
            $t->unsignedBigInteger('page_version_id');
            $t->foreignId('section_template_id')->constrained()->restrictOnDelete();
            $t->uuid('stable_key');
            $t->unsignedInteger('position');
            $t->boolean('enabled')->default(true);
            $t->timestamp('visible_from')->nullable();
            $t->timestamp('visible_until')->nullable();
            $t->json('settings');
            $t->json('source');
            $t->json('responsive');
            $t->unique(['page_version_id', 'stable_key']);
            $t->index(['page_version_id', 'position', 'id']);
            $t->foreign(['store_id', 'configuration_id', 'page_version_id'], 'section_page')->references(['store_id', 'configuration_id', 'id'])->on('storefront_page_versions')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('page_redirects', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('configuration_id');
            $t->string('from_slug', 200);
            $t->unsignedBigInteger('target_page_id');
            $t->unique(['configuration_id', 'from_slug']);
            $t->foreign(['store_id', 'configuration_id'], 'redirect_config')->references(['store_id', 'id'])->on('theme_configurations')->restrictOnDelete();
            $t->foreign(['store_id', 'target_page_id'], 'redirect_page')->references(['store_id', 'id'])->on('storefront_pages')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('navigation_menus', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('configuration_id');
            $t->string('key', 80);
            $t->string('name', 120);
            $t->json('placement');
            $t->unique(['configuration_id', 'key']);
            $t->unique(['store_id', 'configuration_id', 'id'], 'menu_store_config_id');
            $t->foreign(['store_id', 'configuration_id'], 'menu_config')->references(['store_id', 'id'])->on('theme_configurations')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('navigation_menu_items', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('configuration_id');
            $t->unsignedBigInteger('navigation_menu_id');
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->string('label', 120);
            $t->unsignedInteger('position');
            $t->boolean('enabled')->default(true);
            $t->string('target_type');
            $t->json('target');
            $t->boolean('open_in_new_tab')->default(false);
            $t->unique(['store_id', 'configuration_id', 'navigation_menu_id', 'id'], 'item_parent_key');
            $t->foreign(['store_id', 'configuration_id', 'navigation_menu_id'], 'item_menu')->references(['store_id', 'configuration_id', 'id'])->on('navigation_menus')->restrictOnDelete();
            $t->foreign(['store_id', 'configuration_id', 'navigation_menu_id', 'parent_id'], 'item_parent')->references(['store_id', 'configuration_id', 'navigation_menu_id', 'id'])->on('navigation_menu_items')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('theme_asset_variants', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('theme_asset_id');
            $t->string('variant_key');
            $t->string('path');
            $t->string('mime_type');
            $t->unsignedBigInteger('bytes');
            $t->unsignedInteger('width');
            $t->unsignedInteger('height');
            $t->char('checksum', 64);
            $t->unique(['theme_asset_id', 'variant_key']);
            $t->foreign(['store_id', 'theme_asset_id'], 'variant_asset')->references(['store_id', 'id'])->on('theme_assets')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('theme_configuration_assets', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('store_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('configuration_id');
            $t->unsignedBigInteger('theme_asset_id');
            $t->unique(['configuration_id', 'theme_asset_id'], 'config_asset_unique');
            $t->foreign(['store_id', 'configuration_id'], 'asset_config')->references(['store_id', 'id'])->on('theme_configurations')->restrictOnDelete();
            $t->foreign(['store_id', 'theme_asset_id'], 'config_asset')->references(['store_id', 'id'])->on('theme_assets')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('theme_store_type', function (Blueprint $t): void {
            $t->foreignId('theme_id')->constrained()->restrictOnDelete();
            $t->foreignId('store_type_id')->constrained()->restrictOnDelete();
            $t->primary(['theme_id', 'store_type_id']);
        });
        Schema::create('store_type_theme_defaults', function (Blueprint $t): void {
            $t->foreignId('store_type_id')->primary()->constrained()->restrictOnDelete();
            $t->foreignId('theme_id')->constrained()->restrictOnDelete();
        });
        Schema::create('section_template_store_type', function (Blueprint $t): void {
            $t->foreignId('section_template_id')->constrained()->restrictOnDelete();
            $t->foreignId('store_type_id')->constrained()->restrictOnDelete();
            $t->primary(['section_template_id', 'store_type_id'], 'template_type_primary');
        });
        Schema::create('theme_section_template', function (Blueprint $t): void {
            $t->foreignId('theme_id')->constrained()->restrictOnDelete();
            $t->foreignId('section_template_id')->constrained()->restrictOnDelete();
            $t->json('allowed_layouts');
            $t->primary(['theme_id', 'section_template_id']);
        });
        Schema::table('store_themes', function (Blueprint $t): void {
            $t->foreign(['store_id', 'id', 'draft_configuration_id'], 'install_draft')->references(['store_id', 'store_theme_id', 'id'])->on('theme_configurations')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('store_themes', fn (Blueprint $t) => $t->dropForeign('install_draft'));
        Schema::dropIfExists('theme_section_template');
        Schema::dropIfExists('section_template_store_type');
        Schema::dropIfExists('store_type_theme_defaults');
        Schema::dropIfExists('theme_store_type');
        Schema::dropIfExists('theme_configuration_assets');
        Schema::dropIfExists('theme_asset_variants');
        Schema::dropIfExists('navigation_menu_items');
        Schema::dropIfExists('navigation_menus');
        Schema::dropIfExists('page_redirects');
        Schema::dropIfExists('page_sections');
        Schema::dropIfExists('storefront_page_versions');
        Schema::dropIfExists('theme_assets');
        Schema::dropIfExists('storefront_pages');
        Schema::dropIfExists('theme_publications');
        Schema::dropIfExists('storefront_states');
        Schema::dropIfExists('theme_configurations');
        Schema::dropIfExists('store_themes');
        Schema::dropIfExists('section_templates');
        Schema::dropIfExists('themes');
        Schema::dropIfExists('theme_families');
    }
};
