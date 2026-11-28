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
        Schema::create('batch_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->date('session_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('type', 20)->default('teori');
            $table->foreignId('mentor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('room', 120)->nullable();
            $table->string('online_meeting_url')->nullable();
            $table->string('material_path')->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['batch_id', 'session_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_sessions');
    }
};
