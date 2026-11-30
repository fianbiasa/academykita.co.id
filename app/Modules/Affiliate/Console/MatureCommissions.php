<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Console;

use App\Modules\Affiliate\Enums\CommissionStatus;
use App\Modules\Affiliate\Models\AffiliateCommission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Mematangkan komisi yang masa tahannya sudah lewat.
 *
 * Saldo afiliat TIDAK dihitung dari tanggal: ia dihitung dari kolom
 * status. Perbedaannya penting — bila saldo dihitung langsung dari
 * `matures_at <= now()`, komisi akan matang sendiri di tengah malam
 * tanpa jejak, dan tidak ada tempat untuk menahan satu komisi yang
 * sedang disengketakan.
 */
class MatureCommissions extends Command
{
    protected $signature = 'affiliate:mature-commissions {--dry-run : Tampilkan yang akan matang tanpa mengubahnya}';

    protected $description = 'Mematangkan komisi afiliasi yang masa tahannya sudah lewat';

    public function handle(): int
    {
        $due = AffiliateCommission::query()
            ->where('status', CommissionStatus::Pending->value)
            ->where('matures_at', '<=', now())
            ->get();

        if ($due->isEmpty()) {
            $this->info('Tidak ada komisi yang jatuh tempo.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            foreach ($due as $commission) {
                $this->line("[uji] komisi #{$commission->id} — Rp".number_format((float) $commission->amount, 0, ',', '.'));
            }

            $this->warn($due->count().' komisi AKAN dimatangkan.');

            return self::SUCCESS;
        }

        AffiliateCommission::query()
            ->whereIn('id', $due->pluck('id'))
            ->update([
                'status' => CommissionStatus::Matured->value,
                'updated_at' => now(),
            ]);

        Log::warning('Komisi afiliasi matang.', [
            'jumlah' => $due->count(),
            'nominal' => (string) $due->sum('amount'),
        ]);

        $this->info($due->count().' komisi dimatangkan.');

        return self::SUCCESS;
    }
}
