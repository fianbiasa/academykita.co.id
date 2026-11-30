<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Database\Factories;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Event\Enums\EventStatus;
use App\Modules\Event\Enums\EventType;
use App\Modules\Event\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Seminar K3 '.fake()->unique()->numerify('####');
        $starts = Carbon::instance(fake()->dateTimeBetween('+1 week', '+2 months'));

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'type' => EventType::Seminar,
            'description' => '<p>'.fake()->paragraph().'</p>',
            'delivery_mode' => DeliveryMode::Offline,
            'location_name' => 'TUK KITA Banguntapan',
            'address' => 'Km 6, Jl. Wonosari, Ruko Ketandan Timur No.47, Banguntapan, Bantul',
            'starts_at' => $starts,
            'ends_at' => $starts->copy()->addHours(4),
            'registration_closes_at' => $starts->copy()->subDay(),
            'quota' => 50,
            'price' => 0,
            'status' => EventStatus::Published,
        ];
    }

    public function free(): static
    {
        return $this->state(fn (array $attributes): array => ['price' => 0]);
    }

    public function paid(int $price = 250_000): static
    {
        return $this->state(fn (array $attributes): array => ['price' => $price]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => EventStatus::Draft]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => EventStatus::Cancelled]);
    }

    /**
     * Tanpa batas kursi — bukan nol kursi.
     */
    public function unlimited(): static
    {
        return $this->state(fn (array $attributes): array => ['quota' => null]);
    }

    public function withQuota(int $quota): static
    {
        return $this->state(fn (array $attributes): array => ['quota' => $quota]);
    }

    public function online(): static
    {
        return $this->state(fn (array $attributes): array => [
            'delivery_mode' => DeliveryMode::Online,
            'online_url' => 'https://meet.example.test/'.fake()->bothify('???-????-???'),
            'location_name' => null,
            'address' => null,
        ]);
    }

    /**
     * Sudah berlalu — untuk menguji arsip.
     */
    public function past(): static
    {
        return $this->state(function (array $attributes): array {
            $starts = now()->subMonth();

            return [
                'starts_at' => $starts,
                'ends_at' => $starts->copy()->addHours(4),
                'registration_closes_at' => $starts->copy()->subDay(),
                'status' => EventStatus::Completed,
            ];
        });
    }
}
