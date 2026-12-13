<?php

namespace Tests\Feature\Quotations;

use App\Models\CompanySetting;
use App\Services\DocumentNumberService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentNumberServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_issues_year_prefixed_sequential_numbers_and_resets_automatically_on_new_year(): void
    {
        $service = app(DocumentNumberService::class);

        CarbonImmutable::setTestNow('2026-12-13 12:00:00');

        $this->assertSame('26001', CompanySetting::current()->nextQuotationNumberPreview());
        $this->assertSame('26001', $service->nextNumber());
        $this->assertSame('26002', $service->nextNumber());
        $this->assertSame('26003', CompanySetting::current()->nextQuotationNumberPreview());

        // Year rolls over to 2027 -> preview and issued number automatically reset to 27001
        CarbonImmutable::setTestNow('2027-01-01 00:01:00');

        $this->assertSame('27001', CompanySetting::current()->nextQuotationNumberPreview());
        $this->assertSame('27001', $service->nextNumber());
        $this->assertSame('27002', $service->nextNumber());

        $settings = CompanySetting::current();
        $this->assertSame(2027, $settings->quotation_number_year);
        $this->assertSame(3, $settings->next_quotation_number);
    }

    public function test_optional_prefix_applies_without_resetting_current_year_counter(): void
    {
        $service = app(DocumentNumberService::class);

        CarbonImmutable::setTestNow('2026-06-15 10:00:00');

        $this->assertSame('26001', $service->nextNumber());

        $settings = CompanySetting::current();
        $settings->quotation_prefix = 'EST-';
        $settings->save();

        $this->assertSame('EST-26002', $service->nextNumber());
        $this->assertSame(3, $settings->refresh()->next_quotation_number);
    }

    public function test_sequence_grows_naturally_past_three_digits(): void
    {
        CarbonImmutable::setTestNow('2026-08-20 09:00:00');

        $settings = CompanySetting::current();
        $settings->quotation_number_year = 2026;
        $settings->next_quotation_number = 999;
        $settings->save();

        $service = app(DocumentNumberService::class);

        $this->assertSame('26999', $service->nextNumber());
        $this->assertSame('261000', $service->nextNumber());
    }
}
