<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Database\Factories;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = Carbon::instance(fake()->dateTimeBetween('+1 week', '+3 months'));

        return [
            'training_scheme_id' => TrainingScheme::factory(),
            'code' => Str::upper(fake()->unique()->bothify('BTC-####-??')),
            'delivery_mode' => DeliveryMode::Offline,
            'location_name' => 'TUK KITA Banguntapan',
            'address' => 'Km 6, Jl. Wonosari, Ruko Ketandan Timur No.47, Banguntapan, Bantul',
            'start_date' => $start,
            'end_date' => $start->copy()->addDays(4),
            'registration_closes_at' => $start->copy()->subDays(3),
            'quota' => fake()->numberBetween(10, 25),
            'min_participants' => 8,
            'price' => fake()->numberBetween(3_000_000, 9_000_000),
            'status' => BatchStatus::Open,
        ];
    }

    public function status(BatchStatus $status): static
    {
        return $this->state(fn (array $attributes): array => ['status' => $status]);
    }

    public function draft(): static
    {
        return $this->status(BatchStatus::Draft);
    }

    /**
     * Batch privat in-house untuk satu perusahaan — tidak tampil di jadwal publik.
     */
    public function forCompany(int $companyId): static
    {
        return $this->state(fn (array $attributes): array => ['company_id' => $companyId]);
    }

    public function withEarlyBird(): static
    {
        return $this->state(fn (array $attributes): array => [
            'early_bird_price' => (int) ($attributes['price'] * 0.85),
            'early_bird_until' => today()->addDays(14),
        ]);
    }

    public function past(): static
    {
        return $this->state(fn (array $attributes): array => [
            'start_date' => today()->subMonth(),
            'end_date' => today()->subMonth()->addDays(4),
            'status' => BatchStatus::Completed,
        ]);
    }
}
