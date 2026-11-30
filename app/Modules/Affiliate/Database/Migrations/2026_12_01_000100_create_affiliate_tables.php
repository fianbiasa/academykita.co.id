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

/**
 * Program afiliasi: akun, atribusi, komisi, dan pencairan.
 *
 * Tidak ada satu pun kolom yang ditambahkan ke tabel modul lain.
 * Atribusi disimpan polimorfik di `affiliate_referrals`, bukan sebagai
 * `affiliate_id` di `enrollments` dan `event_registrations` — modul
 * Affiliate tidak boleh menancapkan kolom ke tabel milik Enrollment
 * maupun Event.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliates', function (Blueprint $table): void {
            $table->id();

            /*
             * Afiliat selalu menempel pada satu akun yang bisa masuk, dan
             * satu akun hanya boleh punya satu profil afiliat. Sengaja
             * bukan peran kelima: `users.role` hanya menampung satu nilai,
             * sehingga mentor yang juga merujuk peserta akan terpaksa
             * memilih salah satu.
             */
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('code', 32)->unique();
            $table->string('business_name', 150)->nullable();

            // Tarif khusus afiliat ini. Null berarti ikut tarif per item
            // atau tarif global. Lihat CommissionRateResolver.
            $table->decimal('commission_rate', 5, 2)->nullable();

            $table->string('status', 20)->default('active');

            /*
             * NPWP dan nomor rekening dienkripsi, mengikuti perlakuan NIK
             * peserta. Keduanya tidak pernah dikirim ke peramban kecuali
             * kepada pemiliknya sendiri.
             */
            $table->text('npwp')->nullable();
            $table->string('bank_name', 60)->nullable();
            $table->text('bank_account_number')->nullable();
            $table->string('bank_account_holder', 120)->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('affiliate_referrals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->morphs('referrable');
            $table->string('landing_path', 255)->nullable();
            $table->timestamp('attributed_at');
            $table->timestamps();

            /*
             * Satu transaksi hanya boleh dimiliki satu afiliat. Tanpa
             * batasan ini, pemuatan ulang halaman dengan tautan rujukan
             * lain akan melahirkan komisi ganda atas satu pendaftaran.
             */
            $table->unique(['referrable_type', 'referrable_id']);
        });

        Schema::create('affiliate_commission_rates', function (Blueprint $table): void {
            $table->id();

            /*
             * Null berarti tarif ini berlaku untuk SEMUA afiliat — itulah
             * lapis "tarif per skema". Terisi berarti tarif khusus satu
             * afiliat untuk satu item.
             */
            $table->foreignId('affiliate_id')->nullable()->constrained()->cascadeOnDelete();

            /*
             * Nama indeksnya ditulis sendiri. Nama bawaan Laravel untuk
             * morphs di tabel ini — affiliate_commission_rates_
             * commissionable_type_commissionable_id_index — panjangnya 70
             * huruf, sedangkan MariaDB membatasi pengenal pada 64. SQLite
             * di mesin pengembang tidak punya batas itu, sehingga
             * migrasinya lolos di lokal dan gagal di produksi.
             */
            $table->morphs('commissionable', 'affiliate_rates_item_idx');
            $table->decimal('rate', 5, 2);
            $table->timestamps();

            $table->unique(['affiliate_id', 'commissionable_type', 'commissionable_id'], 'affiliate_rate_unik');
        });

        Schema::create('affiliate_payouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 40)->unique();

            $table->decimal('gross_amount', 14, 2);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('net_amount', 14, 2);

            $table->string('status', 20)->default('requested');

            /*
             * Rekening disalin saat pengajuan, bukan dibaca dari profil
             * afiliat saat transfer. Afiliat boleh mengganti rekeningnya
             * kapan saja, dan bukti transfer harus cocok dengan rekening
             * yang berlaku pada hari pengajuan.
             */
            $table->string('bank_name', 60)->nullable();
            $table->text('bank_account_number')->nullable();
            $table->string('bank_account_holder', 120)->nullable();

            $table->string('proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['affiliate_id', 'status']);
        });

        Schema::create('affiliate_commissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('affiliate_referral_id')->constrained()->cascadeOnDelete();

            // Item yang dikomisikan (skema pelatihan atau acara), disimpan
            // demi laporan: dari sinilah "komisi per skema" dihitung.
            $table->nullableMorphs('commissionable', 'affiliate_commissions_item_idx');

            $table->decimal('base_amount', 14, 2);
            $table->decimal('rate', 5, 2);
            $table->decimal('amount', 14, 2);

            $table->string('status', 20)->default('pending');
            $table->timestamp('matures_at');
            $table->string('cancelled_reason', 160)->nullable();

            $table->foreignId('affiliate_payout_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['affiliate_id', 'status']);
            $table->index(['status', 'matures_at']);

            /*
             * Satu rujukan menghasilkan paling banyak satu komisi. Pagar
             * terakhir terhadap pendengar event yang terpanggil dua kali —
             * misalnya webhook Duitku yang dikirim ulang.
             */
            $table->unique('affiliate_referral_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_commissions');
        Schema::dropIfExists('affiliate_payouts');
        Schema::dropIfExists('affiliate_commission_rates');
        Schema::dropIfExists('affiliate_referrals');
        Schema::dropIfExists('affiliates');
    }
};
