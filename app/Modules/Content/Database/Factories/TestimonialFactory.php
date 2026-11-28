<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Database\Factories;

use App\Modules\Content\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'job_title' => fake()->randomElement(['Safety Officer', 'HSE Supervisor', 'Operator', 'Site Manager']),
            'company_name' => fake()->company(),
            'content' => fake()->paragraph(4),
            'rating' => fake()->numberBetween(4, 5),
            'is_published' => true,
        ];
    }
}
