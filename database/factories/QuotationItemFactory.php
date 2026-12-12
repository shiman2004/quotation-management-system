<?php

namespace Database\Factories;

use App\Models\Quotation;
use App\Models\QuotationItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuotationItem>
 */
class QuotationItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quotation_id' => Quotation::factory(),
            'product_id' => null,
            'sort_order' => 0,
            'product_name' => fake()->words(3, true),
            'product_code' => null,
            'description' => fake()->optional()->sentence(),
            'unit' => 'Piece',
            'quantity' => '2.00',
            'unit_price' => '500.00',
            'discount_type' => null,
            'discount_value' => '0.00',
            'line_gross' => '1000.00',
            'line_discount' => '0.00',
            'line_total' => '1000.00',
        ];
    }
}
