<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_schemes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_field_id')->constrained()->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 180);
            $table->string('name_en', 180)->nullable();
            $table->string('slug', 200)->unique();
            $table->string('summary', 300)->nullable();
            $table->string('summary_en', 300)->nullable();
            $table->longText('description')->nullable();
            $table->text('target_audience')->nullable();
            $table->json('requirements')->nullable();
            $table->json('learning_outcomes')->nullable();
            $table->json('facilities')->nullable();
            $table->unsignedTinyInteger('duration_days')->nullable();
            $table->unsignedSmallInteger('duration_hours')->nullable();
            $table->json('delivery_modes')->nullable();
            $table->string('certification_body', 20)->default('bnsp');
            $table->unsignedSmallInteger('certificate_validity_months')->nullable();
            $table->decimal('base_price', 12, 2)->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('brochure_path')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'is_featured']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_schemes');
    }
};
