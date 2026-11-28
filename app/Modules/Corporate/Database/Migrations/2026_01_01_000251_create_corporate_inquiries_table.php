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
        Schema::create('corporate_inquiries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('company_name', 200);
            $table->string('contact_name', 150);
            $table->string('contact_email', 180);
            $table->string('contact_phone', 25);
            $table->string('contact_position', 120)->nullable();
            $table->foreignId('training_scheme_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('participant_count')->nullable();
            $table->date('preferred_start_date')->nullable();
            $table->string('preferred_location', 180)->nullable();
            $table->string('delivery_mode', 20)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('new');
            $table->decimal('quoted_amount', 12, 2)->nullable();
            $table->string('lost_reason', 250)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corporate_inquiries');
    }
};
