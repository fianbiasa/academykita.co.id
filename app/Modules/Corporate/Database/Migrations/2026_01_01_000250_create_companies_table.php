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
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 200);
            $table->string('slug', 210)->unique();
            $table->string('legal_name', 220)->nullable();
            $table->string('npwp', 30)->nullable();
            $table->string('industry', 120)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('phone', 25)->nullable();
            $table->string('email', 180)->nullable();
            $table->string('website')->nullable();
            $table->string('pic_name', 150)->nullable();
            $table->string('pic_position', 120)->nullable();
            $table->string('pic_phone', 25)->nullable();
            $table->string('pic_email', 180)->nullable();
            $table->string('logo_path')->nullable();
            $table->boolean('is_partner')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
