<?php

namespace App\Services;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\DB;

/**
 * Issues unique, sequential quotation numbers using a row lock on company_settings.
 *
 * Format: {prefix}{sequence padded to at least 5 digits} (e.g. QT-00001).
 * Sequence grows naturally past 99999 (QT-100000). Changing the prefix
 * only affects new quotations; the counter never resets.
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

            $sequence = $settings->next_quotation_number;
            $number = $settings->quotation_prefix.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);

            $settings->next_quotation_number = $sequence + 1;
            $settings->save();

            return $number;
        });
    }
}
