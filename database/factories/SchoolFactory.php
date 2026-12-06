<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'SDN ' . fake()->unique()->numberBetween(1, 9999) . ' Contoh',
            'npsn' => fake()->unique()->numerify('########'),
            'education_level' => 'SD',
            'address' => 'Jl. Contoh No. 1',
            'regency' => 'Kab. Contoh',
            'province' => 'Prov. Contoh',
            'whatsapp_number' => '628' . fake()->numerify('#########'),
            'status' => School::STATUS_PENDING,
            'onboarding_completed_at' => now(),
        ];
    }

    public function verified(): static
    {
        return $this->state(fn() => [
            'status' => School::STATUS_VERIFIED,
            'verified_at' => now(),
        ]);
    }
}
