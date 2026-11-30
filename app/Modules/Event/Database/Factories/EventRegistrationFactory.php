<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Database\Factories;

use App\Modules\Event\Enums\EventRegistrationStatus;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EventRegistration>
 */
class EventRegistrationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'ticket_code' => Str::upper(Str::random(12)),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08'.fake()->numerify('##########'),
            'company_name' => fake()->company(),
            'job_title' => 'Safety Officer',
            'status' => EventRegistrationStatus::Registered,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EventRegistrationStatus::Cancelled,
        ]);
    }

    public function attended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EventRegistrationStatus::Attended,
            'checked_in_at' => now(),
        ]);
    }
}
