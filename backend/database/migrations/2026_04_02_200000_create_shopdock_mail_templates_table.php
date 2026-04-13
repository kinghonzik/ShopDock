<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopdock_mail_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->json('label');
            $table->json('subject');
            $table->json('heading');
            $table->json('intro');
            $table->json('footer')->nullable();
            $table->json('action_label')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopdock_mail_templates');
    }
};
