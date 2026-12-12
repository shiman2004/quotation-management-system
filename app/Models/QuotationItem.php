<?php

namespace App\Models;

use App\Enums\DiscountType;
use Carbon\CarbonInterface;
use Database\Factories\QuotationItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $quotation_id
 * @property int|null $product_id
 * @property int $sort_order
 * @property string $product_name
 * @property string|null $product_code
 * @property string|null $description
 * @property string $unit
 * @property string $quantity
 * @property string $unit_price
 * @property DiscountType|null $discount_type
 * @property string $discount_value
 * @property string $line_gross
 * @property string $line_discount
 * @property string $line_total
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Quotation $quotation
 * @property-read Product|null $product
 */
#[Fillable([
    'quotation_id',
    'product_id',
    'sort_order',
    'product_name',
    'product_code',
    'description',
    'unit',
    'quantity',
    'unit_price',
    'discount_type',
    'discount_value',
    'line_gross',
    'line_discount',
    'line_total',
])]
class QuotationItem extends Model
{
    /** @use HasFactory<QuotationItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount_type' => DiscountType::class,
            'discount_value' => 'decimal:2',
            'line_gross' => 'decimal:2',
            'line_discount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Quotation, $this>
     */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function isCustom(): bool
    {
        return $this->product_id === null;
    }
}
