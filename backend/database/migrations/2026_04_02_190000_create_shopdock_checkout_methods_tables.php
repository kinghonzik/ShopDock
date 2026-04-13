<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopdock_shipping_methods', function (Blueprint $table): void {
            $table->id();
            $table->string('handle')->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('shopdock_payment_methods', function (Blueprint $table): void {
            $table->id();
            $table->string('handle')->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->json('instructions')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('shopdock_payment_method_shipping_method', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('payment_method_id');
            $table->unsignedBigInteger('shipping_method_id');
            $table->timestamps();

            $table->foreign('payment_method_id', 'shopdock_payment_shipping_payment_fk')
                ->references('id')
                ->on('shopdock_payment_methods')
                ->cascadeOnDelete();
            $table->foreign('shipping_method_id', 'shopdock_payment_shipping_shipping_fk')
                ->references('id')
                ->on('shopdock_shipping_methods')
                ->cascadeOnDelete();
            $table->unique(
                ['payment_method_id', 'shipping_method_id'],
                'shopdock_payment_shipping_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopdock_payment_method_shipping_method');
        Schema::dropIfExists('shopdock_payment_methods');
        Schema::dropIfExists('shopdock_shipping_methods');
    }
};
