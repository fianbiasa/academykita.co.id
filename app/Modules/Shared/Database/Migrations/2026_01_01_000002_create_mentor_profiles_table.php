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
        Schema::create('mentor_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('academic_title', 50)->nullable();
            $table->string('headline', 180)->nullable();
            $table->text('bio')->nullable();
            $table->json('expertise')->nullable();
            $table->json('certifications')->nullable();
            $table->boolean('is_assessor')->default(false);
            $table->string('assessor_license_number', 80)->nullable();
            $table->string('linkedin_url')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->index(['is_published', 'is_assessor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mentor_profiles');
    }
};
