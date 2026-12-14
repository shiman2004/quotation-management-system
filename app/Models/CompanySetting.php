<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $company_name
 * @property string|null $logo_path
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $website
 * @property string|null $tax_registration_no
 * @property string $currency_code
 * @property string $quotation_prefix
 * @property int $next_quotation_number
 * @property int|null $quotation_number_year
 * @property int $default_validity_days
 * @property string|null $default_terms
 * @property bool $tax_enabled
 * @property string $tax_name
 * @property string $default_tax_rate
 * @property bool $allow_tax_override
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'company_name',
    'logo_path',
    'address',
    'phone',
    'email',
    'website',
    'tax_registration_no',
    'currency_code',
    'quotation_prefix',
    'default_validity_days',
    'default_terms',
    'tax_enabled',
    'tax_name',
    'default_tax_rate',
    'allow_tax_override',
])]
class CompanySetting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'next_quotation_number' => 'integer',
            'quotation_number_year' => 'integer',
            'default_validity_days' => 'integer',
            'tax_enabled' => 'boolean',
            'default_tax_rate' => 'decimal:2',
            'allow_tax_override' => 'boolean',
        ];
    }

    /**
     * Invalidate request-scoped settings cache whenever settings change.
     */
    protected static function booted(): void
    {
        $flush = static function (): void {
            app()->forgetInstance('company_settings.current');
        };

        static::saved($flush);
        static::deleted($flush);
    }

    /**
     * Return the single company settings row (memoized per request), creating sensible defaults if missing.
     */
    public static function current(): self
    {
        if (app()->bound('company_settings.current')) {
            /** @var self $cached */
            $cached = app('company_settings.current');

            return $cached;
        }

        $existing = self::query()->first();

        $settings = $existing instanceof self
            ? $existing
            : self::query()->create([
                'company_name' => (string) config('app.name', 'My Company'),
                'currency_code' => 'LKR',
                'quotation_prefix' => '',
                'default_validity_days' => 30,
                'tax_enabled' => false,
                'tax_name' => 'VAT',
                'default_tax_rate' => '0.00',
                'allow_tax_override' => true,
            ])->refresh();

        app()->instance('company_settings.current', $settings);

        return $settings;
    }

    /**
     * Resolve display name and logo URL for layouts without extra queries when current() is already loaded.
     *
     * @return array{name: string, logo_url: string|null}
     */
    public static function branding(): array
    {
        if (app()->bound('company_settings.current')) {
            /** @var self $company */
            $company = app('company_settings.current');
        } else {
            try {
                $company = self::query()
                    ->select(['company_name', 'logo_path'])
                    ->first();
            } catch (QueryException) {
                $company = null;
            }
        }

        $name = filled($company?->company_name)
            ? (string) $company->company_name
            : (string) config('app.name', 'Laravel');

        return [
            'name' => $name,
            'logo_url' => $company?->logoUrl(),
        ];
    }

    /**
     * Public URL for the uploaded company logo, if one exists.
     */
    public function logoUrl(): ?string
    {
        if (blank($this->logo_path)) {
            return null;
        }

        return Storage::disk('uploads')->url($this->logo_path);
    }

    /**
     * Absolute filesystem path for the company logo (used by DomPDF).
     */
    public function logoAbsolutePath(): ?string
    {
        if (blank($this->logo_path)) {
            return null;
        }

        $disk = Storage::disk('uploads');

        return $disk->exists($this->logo_path) ? $disk->path($this->logo_path) : null;
    }

    /**
     * Preview of the next quotation number to be issued (e.g. 26001 in 2026, 27001 in 2027).
     */
    public function nextQuotationNumberPreview(?string $prefix = null): string
    {
        $currentYear = (int) now()->format('Y');
        $yearTwoDigit = now()->format('y');
        $sequence = $this->quotation_number_year === $currentYear
            ? $this->next_quotation_number
            : 1;
        $effectivePrefix = $prefix ?? $this->quotation_prefix;

        return $effectivePrefix.$yearTwoDigit.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }
}
