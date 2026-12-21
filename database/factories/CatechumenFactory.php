<?php

namespace Database\Factories;

use App\Enums\Sex;
use App\Models\Catechumen;
use App\Models\User;
use App\Support\NameNormalizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Catechumen>
 */
class CatechumenFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $lastName = fake()->lastName();

        return [
            'user_id' => User::factory()->catechumene(),
            'last_name' => $lastName,
            'first_names' => fake()->firstName(),
            'normalized_last_name' => NameNormalizer::normalize($lastName),
            'birth_date' => fake()->dateTimeBetween('-16 years', '-7 years')->format('Y-m-d'),
            'birth_place' => fake()->city(),
            'sex' => fake()->randomElement(Sex::cases()),
            'guardian_contact' => fake()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'is_baptized' => false,
        ];
    }
}
