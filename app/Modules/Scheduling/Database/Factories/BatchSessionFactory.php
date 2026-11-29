<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Database\Factories;

use App\Modules\Scheduling\Enums\SessionType;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BatchSession>
 */
class BatchSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'batch_id' => Batch::factory(),
            'title' => 'Sesi '.fake()->unique()->word(),
            'session_date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'type' => SessionType::cases()[0],
            'sort_order' => 0,
        ];
    }
}
