<?php

namespace Database\Factories;

use App\Enums\DiscountMode;
use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quotation>
 */
class QuotationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quotationDate = now()->toDateString();
        $validUntil = now()->addDays(30)->toDateString();

        return [
            'quotation_number' => 'QT-'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'customer_id' => Customer::factory(),
            'created_by' => User::factory(),
            'status' => QuotationStatus::Draft,
            'quotation_date' => $quotationDate,
            'valid_until' => $validUntil,
            'customer_name' => fake()->name(),
            'customer_company' => fake()->optional()->company(),
            'customer_phone' => fake()->numerify('+94 7# ### ####'),
            'customer_email' => fake()->optional()->safeEmail(),
            'customer_address' => fake()->optional()->address(),
            'currency_code' => 'LKR',
            'discount_mode' => DiscountMode::None,
            'overall_discount_type' => null,
            'overall_discount_value' => '0.00',
            'subtotal' => '1000.00',
            'discount_total' => '0.00',
            'taxable_amount' => '1000.00',
            'tax_enabled' => false,
            'tax_name' => 'VAT',
            'tax_rate' => '0.00',
            'tax_amount' => '0.00',
            'grand_total' => '1000.00',
            'notes' => null,
            'terms' => null,
        ];
    }

    public function status(QuotationStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
