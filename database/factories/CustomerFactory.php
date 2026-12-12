<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'company_name' => fake()->optional(0.7)->company(),
            'phone' => fake()->numerify('+94 7# ### ####'),
            'email' => fake()->optional(0.8)->safeEmail(),
            'address' => fake()->optional(0.7)->address(),
        ];
    }
}
