<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legacy_brands', function (Blueprint $table): void {
            $table->id();
            $table->string('legacy_id')->unique();
            $table->string('name');
            $table->json('source_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('legacy_usages', function (Blueprint $table): void {
            $table->id();
            $table->string('legacy_id')->unique();
            $table->string('name');
            $table->json('source_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('legacy_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('legacy_id')->unique();
            $table->foreignId('brand_id')->nullable()->constrained('legacy_brands')->nullOnDelete();
            $table->string('name');
            $table->longText('description_html')->nullable();
            $table->json('source_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('legacy_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('title');
            $table->longText('content_html');
            $table->timestamps();
        });

        Schema::create('legacy_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('value_type', 32);
            $table->longText('value_text')->nullable();
            $table->json('value_json')->nullable();
            $table->timestamps();
        });

        Schema::create('legacy_shipping_options', function (Blueprint $table): void {
            $table->id();
            $table->string('legacy_id')->unique();
            $table->string('name');
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('allowed')->default(true);
            $table->longText('hint')->nullable();
            $table->json('source_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('legacy_payment_options', function (Blueprint $table): void {
            $table->id();
            $table->string('legacy_id')->unique();
            $table->string('name');
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('allowed')->default(true);
            $table->longText('hint')->nullable();
            $table->json('source_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('legacy_products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('source_row_id');
            $table->json('source_row_ids')->nullable();
            $table->unsignedInteger('duplicate_count')->default(1);
            $table->string('legacy_slug')->unique();
            $table->string('title');
            $table->foreignId('brand_id')->nullable()->constrained('legacy_brands')->nullOnDelete();
            $table->longText('description_short_html')->nullable();
            $table->longText('description_html')->nullable();
            $table->decimal('base_price', 12, 2)->nullable();
            $table->string('stock_status', 64)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('source_created_at')->nullable();
            $table->string('primary_image_path')->nullable();
            $table->json('source_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('legacy_product_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('legacy_product_id')->constrained('legacy_products')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('title')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->string('stock_status', 64)->nullable();
            $table->json('source_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('legacy_product_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('legacy_product_id')->constrained('legacy_products')->cascadeOnDelete();
            $table->string('kind', 32);
            $table->unsignedInteger('position')->default(0);
            $table->string('path');
            $table->string('status', 64)->nullable();
            $table->boolean('saved_on_server')->nullable();
            $table->json('source_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('legacy_product_specifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('legacy_product_id')->constrained('legacy_products')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('attribute');
            $table->longText('value')->nullable();
            $table->json('source_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('legacy_product_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('legacy_product_id')->constrained('legacy_products')->cascadeOnDelete();
            $table->foreignId('legacy_category_id')->constrained('legacy_categories')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['legacy_product_id', 'legacy_category_id'], 'legacy_prod_cat_unique');
        });

        Schema::create('legacy_product_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('legacy_product_id')->constrained('legacy_products')->cascadeOnDelete();
            $table->foreignId('legacy_usage_id')->constrained('legacy_usages')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['legacy_product_id', 'legacy_usage_id'], 'legacy_prod_usage_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_product_usages');
        Schema::dropIfExists('legacy_product_categories');
        Schema::dropIfExists('legacy_product_specifications');
        Schema::dropIfExists('legacy_product_media');
        Schema::dropIfExists('legacy_product_variants');
        Schema::dropIfExists('legacy_products');
        Schema::dropIfExists('legacy_payment_options');
        Schema::dropIfExists('legacy_shipping_options');
        Schema::dropIfExists('legacy_settings');
        Schema::dropIfExists('legacy_documents');
        Schema::dropIfExists('legacy_categories');
        Schema::dropIfExists('legacy_usages');
        Schema::dropIfExists('legacy_brands');
    }
};
