<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopdock_filter_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('handle')->unique();
            $table->json('name');
            $table->string('selection_mode', 16)->default('multiple');
            $table->boolean('is_public')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('shopdock_filter_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('filter_group_id')->constrained('shopdock_filter_groups')->cascadeOnDelete();
            $table->string('handle');
            $table->json('name');
            $table->boolean('is_public')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['filter_group_id', 'handle'], 'shopdock_filter_values_group_handle_unique');
        });

        Schema::create('shopdock_filter_value_product', function (Blueprint $table): void {
            $lunarProductTable = config('lunar.database.table_prefix', 'lunar_').'products';

            $table->id();
            $table->foreignId('filter_value_id')->constrained('shopdock_filter_values')->cascadeOnDelete();
            $table->unsignedBigInteger('product_id');
            $table->timestamps();

            $table->foreign('product_id')
                ->references('id')
                ->on($lunarProductTable)
                ->cascadeOnDelete();

            $table->unique(['filter_value_id', 'product_id'], 'shopdock_filter_value_product_unique');
            $table->index('product_id', 'shopdock_filter_value_product_product_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopdock_filter_value_product');
        Schema::dropIfExists('shopdock_filter_values');
        Schema::dropIfExists('shopdock_filter_groups');
    }
};
