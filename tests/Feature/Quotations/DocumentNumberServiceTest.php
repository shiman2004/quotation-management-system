<?php

namespace Tests\Feature\Quotations;

use App\Models\CompanySetting;
use App\Services\DocumentNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentNumberServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_issues_sequential_padded_numbers_and_preserves_counter_when_prefix_changes(): void
    {
        $service = app(DocumentNumberService::class);

        $this->assertSame('QT-00001', $service->nextNumber());
        $this->assertSame('QT-00002', $service->nextNumber());

        $settings = CompanySetting::current();
        $settings->quotation_prefix = 'EST-';
        $settings->save();

        $this->assertSame('EST-00003', $service->nextNumber());
        $this->assertSame(4, $settings->refresh()->next_quotation_number);
    }

    public function test_sequence_grows_naturally_past_five_digits(): void
    {
        $settings = CompanySetting::current();
        $settings->next_quotation_number = 99999;
        $settings->save();

        $service = app(DocumentNumberService::class);

        $this->assertSame('QT-99999', $service->nextNumber());
        $this->assertSame('QT-100000', $service->nextNumber());
    }
}
