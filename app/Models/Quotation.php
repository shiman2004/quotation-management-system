<?php

namespace App\Models;

use App\Enums\DiscountMode;
use App\Enums\DiscountType;
use App\Enums\QuotationStatus;
use Carbon\CarbonInterface;
use Database\Factories\QuotationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property string $quotation_number
 * @property int $customer_id
 * @property int $created_by
 * @property QuotationStatus $status
 * @property CarbonInterface $quotation_date
 * @property CarbonInterface $valid_until
 * @property string $customer_name
 * @property string|null $customer_company
 * @property string $customer_phone
 * @property string|null $customer_email
 * @property string|null $customer_address
 * @property string $currency_code
 * @property DiscountMode $discount_mode
 * @property DiscountType|null $overall_discount_type
 * @property string $overall_discount_value
 * @property string $subtotal
 * @property string $discount_total
 * @property string $taxable_amount
 * @property bool $tax_enabled
 * @property string|null $tax_name
 * @property string $tax_rate
 * @property string $tax_amount
 * @property string $grand_total
 * @property string|null $notes
 * @property string|null $terms
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read Customer $customer
 * @property-read User $creator
 * @property-read Collection<int, QuotationItem> $items
 */
#[Fillable([
    'quotation_number',
    'customer_id',
    'created_by',
    'status',
    'quotation_date',
    'valid_until',
    'customer_name',
    'customer_company',
    'customer_phone',
    'customer_email',
    'customer_address',
    'currency_code',
    'discount_mode',
    'overall_discount_type',
    'overall_discount_value',
    'subtotal',
    'discount_total',
    'taxable_amount',
    'tax_enabled',
    'tax_name',
    'tax_rate',
    'tax_amount',
    'grand_total',
    'notes',
    'terms',
])]
class Quotation extends Model
{
    /** @use HasFactory<QuotationFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => QuotationStatus::class,
            'quotation_date' => 'date',
            'valid_until' => 'date',
            'discount_mode' => DiscountMode::class,
            'overall_discount_type' => DiscountType::class,
            'overall_discount_value' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'tax_enabled' => 'boolean',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<QuotationItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('sort_order');
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    /**
     * Validate and apply a manual status transition.
     *
     * @throws ValidationException
     */
    public function transitionStatus(string $nextStatusValue): QuotationStatus
    {
        $nextStatus = QuotationStatus::tryFrom($nextStatusValue);

        if (! $nextStatus instanceof QuotationStatus || ! $this->status->canTransitionTo($nextStatus)) {
            throw ValidationException::withMessages([
                'status' => __('Cannot change quotation status from :from to :to.', [
                    'from' => $this->status->label(),
                    'to' => $nextStatus instanceof QuotationStatus ? $nextStatus->label() : $nextStatusValue,
                ]),
            ]);
        }

        $this->status = $nextStatus;
        $this->save();

        return $nextStatus;
    }

    /**
     * Filter quotations by number or snapshotted customer details.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $trimmed = trim((string) $term);

        if ($trimmed === '') {
            return $query;
        }

        $escaped = addcslashes($trimmed, '%_\\');
        $like = "%{$escaped}%";

        return $query->where(function (Builder $sub) use ($like): void {
            $sub->where('quotation_number', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('customer_company', 'like', $like)
                ->orWhere('customer_phone', 'like', $like);
        });
    }
}
