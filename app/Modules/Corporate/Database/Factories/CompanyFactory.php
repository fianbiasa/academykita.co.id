<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Corporate\Database\Factories;

use App\Modules\Corporate\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'industry' => fake()->randomElement(['Konstruksi', 'Migas', 'Pertambangan', 'Manufaktur', 'Logistik']),
            'city' => fake()->city(),
            'email' => fake()->companyEmail(),
            'phone' => fake()->e164PhoneNumber(),
            'pic_name' => fake()->name(),
            'pic_position' => 'HSE Manager',
            'pic_email' => fake()->safeEmail(),
            'pic_phone' => fake()->e164PhoneNumber(),
            'is_partner' => false,
        ];
    }

    public function partner(): static
    {
        return $this->state(fn (array $attributes): array => ['is_partner' => true]);
    }
}
