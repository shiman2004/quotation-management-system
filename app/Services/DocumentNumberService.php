<?php

namespace App\Services;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\DB;

/**
 * Issues unique, sequential year-based quotation numbers using a row lock on company_settings.
 *
 * Format: {optional prefix}{2-digit year}{sequence padded to at least 3 digits}
 * Example: 26001, 26002 in 2026 -> automatically resets to 27001 in 2027.
 * Sequence grows naturally past 999 (e.g. 261000). Changing the prefix only
 * affects new quotations; the counter resets automatically when the year changes.
 */
class DocumentNumberService
{
    public function nextNumber(): string
    {
        // Ensure the single settings row exists before acquiring a row lock.
        CompanySetting::current();

        return DB::transaction(function (): string {
            /** @var CompanySetting $settings */
            $settings = CompanySetting::query()
                ->lockForUpdate()
                ->firstOrFail();

            $currentYear = (int) now()->format('Y');
            $yearTwoDigit = now()->format('y');

            if ($settings->quotation_number_year !== $currentYear) {
                $settings->quotation_number_year = $currentYear;
                $settings->next_quotation_number = 1;
            }

            $sequence = $settings->next_quotation_number;
            $number = $settings->quotation_prefix.$yearTwoDigit.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);

            $settings->next_quotation_number = $sequence + 1;
            $settings->save();

            return $number;
        });
    }
}
