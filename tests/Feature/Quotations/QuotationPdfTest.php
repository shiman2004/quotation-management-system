<?php

namespace Tests\Feature\Quotations;

use App\Enums\DiscountMode;
use App\Enums\DiscountType;
use App\Models\CompanySetting;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuotationPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_preview_or_download_quotation_pdf(): void
    {
        $quotation = Quotation::factory()->create();

        $this->get(route('quotations.pdf.preview', $quotation))
            ->assertRedirect(route('login'));

        $this->get(route('quotations.pdf.download', $quotation))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_preview_quotation_pdf_inline(): void
    {
        $staff = User::factory()->create();
        $quotation = Quotation::factory()->create([
            'quotation_number' => 'QT-00077',
            'tax_enabled' => true,
            'tax_name' => 'VAT',
            'tax_rate' => '18.00',
            'subtotal' => '1000.00',
            'taxable_amount' => '1000.00',
            'tax_amount' => '180.00',
            'grand_total' => '1180.00',
        ]);
        QuotationItem::factory()->create(['quotation_id' => $quotation->id]);

        $response = $this->actingAs($staff)
            ->get(route('quotations.pdf.preview', $quotation));

        $response
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('inline', $disposition);
        $this->assertStringContainsString('QT-00077.pdf', $disposition);
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_authenticated_user_can_download_quotation_pdf_with_logo_and_line_discounts(): void
    {
        Storage::fake('uploads');

        $logoPath = UploadedFile::fake()->image('company-logo.png', 200, 80)->store('logos', 'uploads');
        $this->assertIsString($logoPath);

        $company = CompanySetting::current();
        $company->company_name = 'Ceylon Solutions (Pvt) Ltd';
        $company->logo_path = $logoPath;
        $company->address = '42 Duplication Road, Colombo 04';
        $company->phone = '+94 11 555 1234';
        $company->tax_registration_no = 'VAT-123456';
        $company->save();

        $staff = User::factory()->create();
        $quotation = Quotation::factory()->create([
            'quotation_number' => 'QT-00088',
            'discount_mode' => DiscountMode::Line,
            'subtotal' => '2000.00',
            'discount_total' => '200.00',
            'taxable_amount' => '1800.00',
            'tax_enabled' => true,
            'tax_name' => 'VAT',
            'tax_rate' => '18.00',
            'tax_amount' => '324.00',
            'grand_total' => '2124.00',
            'notes' => 'Thank you for your inquiry.',
            'terms' => 'Valid for 30 days.',
        ]);

        QuotationItem::factory()->create([
            'quotation_id' => $quotation->id,
            'product_name' => 'Enterprise Router',
            'product_code' => 'RTR-900',
            'quantity' => '2.00',
            'unit_price' => '1000.00',
            'discount_type' => DiscountType::Percent,
            'discount_value' => '10.00',
            'line_gross' => '2000.00',
            'line_discount' => '200.00',
            'line_total' => '1800.00',
        ]);

        $response = $this->actingAs($staff)
            ->get(route('quotations.pdf.download', $quotation));

        $response
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('QT-00088.pdf', $disposition);
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_quotation_show_page_displays_pdf_and_print_actions(): void
    {
        $staff = User::factory()->create();
        $quotation = Quotation::factory()->create();

        $this->actingAs($staff)
            ->get(route('quotations.show', $quotation))
            ->assertOk()
            ->assertSee('Preview PDF')
            ->assertSee('Download PDF')
            ->assertSee('Print')
            ->assertSee(route('quotations.pdf.preview', $quotation), false)
            ->assertSee(route('quotations.pdf.download', $quotation), false);
    }

    public function test_pdf_template_includes_staff_name_and_omits_customer_acceptance(): void
    {
        $staff = User::factory()->create(['name' => 'Amara Staff']);
        $company = CompanySetting::current();
        $company->company_name = 'College of Royal Aesthetic of Sri Lanka';
        $company->save();

        $quotation = Quotation::factory()->create([
            'created_by' => $staff->id,
        ]);
        QuotationItem::factory()->create(['quotation_id' => $quotation->id]);

        $html = view('pdf.quotation', [
            'quotation' => $quotation->load(['items', 'creator']),
            'company' => $company,
            'logoDataUri' => null,
        ])->render();

        $this->assertStringContainsString('Authorized Signature', $html);
        $this->assertStringContainsString('Amara Staff', $html);
        $this->assertStringContainsString('College of Royal Aesthetic of Sri Lanka', $html);
        $this->assertStringNotContainsString('Customer Acceptance', $html);
    }
}
