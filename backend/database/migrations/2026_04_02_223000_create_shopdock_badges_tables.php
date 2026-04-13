<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopdock_badges', function (Blueprint $table): void {
            $table->id();
            $table->string('handle')->unique();
            $table->json('name');
            $table->boolean('is_public')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('shopdock_badge_product', function (Blueprint $table): void {
            $lunarProductTable = config('lunar.database.table_prefix', 'lunar_').'products';

            $table->id();
            $table->foreignId('badge_id')->constrained('shopdock_badges')->cascadeOnDelete();
            $table->unsignedBigInteger('product_id');
            $table->timestamps();

            $table->foreign('product_id')
                ->references('id')
                ->on($lunarProductTable)
                ->cascadeOnDelete();

            $table->unique(['badge_id', 'product_id'], 'shopdock_badge_product_unique');
            $table->index('product_id', 'shopdock_badge_product_product_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopdock_badge_product');
        Schema::dropIfExists('shopdock_badges');
    }
};
