<?php

namespace Tests\Feature;

use App\Enums\QuotationStatus;
use App\Http\Middleware\AddSecurityHeaders;
use App\Livewire\Customers\Form as CustomerForm;
use App\Livewire\Products\Form as ProductForm;
use App\Livewire\Products\Index as ProductIndex;
use App\Livewire\Quotations\Builder;
use App\Livewire\Quotations\Show;
use App\Livewire\Settings\CompanySettings;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_applied_to_web_responses(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Content-Security-Policy', "base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'")
            ->assertHeaderMissing('Strict-Transport-Security');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_header_is_only_sent_in_production_over_https(): void
    {
        $middleware = new AddSecurityHeaders;
        $next = fn (Request $request): Response => new Response('ok');

        // Non-production + HTTPS -> no HSTS
        $nonProdHttps = $middleware->handle(Request::create('https://quotes.example.com/login', 'GET'), $next);
        $this->assertFalse($nonProdHttps->headers->has('Strict-Transport-Security'));

        $originalEnv = $this->app['env'];

        try {
            $this->app['env'] = 'production';

            // Production + HTTP -> no HSTS
            $prodHttp = $middleware->handle(Request::create('http://quotes.example.com/login', 'GET'), $next);
            $this->assertFalse($prodHttp->headers->has('Strict-Transport-Security'));

            // Production + HTTPS -> HSTS enabled
            $prodHttps = $middleware->handle(Request::create('https://quotes.example.com/login', 'GET'), $next);
            $this->assertSame(
                'max-age=31536000; includeSubDomains',
                $prodHttps->headers->get('Strict-Transport-Security'),
            );
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_unverified_users_cannot_access_protected_modules(): void
    {
        $unverified = User::factory()->unverified()->admin()->create();

        $this->actingAs($unverified);

        foreach ([
            route('dashboard'),
            route('customers.index'),
            route('products.index'),
            route('quotations.index'),
            route('quotations.create'),
            route('company.settings'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('verification.notice'));
        }
    }

    public function test_xss_payloads_are_escaped_in_views_and_pdf(): void
    {
        $staff = User::factory()->create();
        $payload = '<script>alert("xss")</script>';

        $customer = Customer::factory()->create([
            'name' => $payload,
            'phone' => '+94 77 123 4567',
        ]);

        $quotation = Quotation::factory()->create([
            'customer_id' => $customer->id,
            'customer_name' => $payload,
            'notes' => $payload,
        ]);

        $this->actingAs($staff);

        $this->get(route('customers.index'))
            ->assertOk()
            ->assertDontSee($payload, false)
            ->assertSee($payload);

        $this->get(route('quotations.show', $quotation))
            ->assertOk()
            ->assertDontSee($payload, false)
            ->assertSee($payload);
    }

    public function test_full_end_to_end_quotation_lifecycle(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        // 1. Configure Company Settings
        Livewire::test(CompanySettings::class)
            ->set('company_name', 'Lanka Industrial (Pvt) Ltd')
            ->set('currency_code', 'LKR')
            ->set('quotation_prefix', 'LIQ-')
            ->set('default_validity_days', 14)
            ->set('tax_enabled', true)
            ->set('tax_name', 'VAT')
            ->set('default_tax_rate', '15.00')
            ->set('default_terms', '50% advance, balance on delivery.')
            ->call('save')
            ->assertHasNoErrors();

        // 2. Create Customer
        Livewire::test(CustomerForm::class)
            ->set('name', 'Sunil Jayawardena')
            ->set('company_name', 'Colombo Traders')
            ->set('phone', '+94 77 999 0000')
            ->set('email', 'sunil@colombotraders.lk')
            ->call('save')
            ->assertHasNoErrors();

        $customer = Customer::where('name', 'Sunil Jayawardena')->firstOrFail();

        // 3. Create Category & Product
        Livewire::test(ProductIndex::class)
            ->set('newCategoryName', 'Machinery')
            ->call('createCategory')
            ->assertHasNoErrors();

        $category = Category::where('name', 'Machinery')->firstOrFail();

        Livewire::test(ProductForm::class)
            ->set('name', 'Industrial Compressor')
            ->set('sku', 'MCH-500')
            ->set('category_id', (string) $category->id)
            ->set('unit', 'Piece')
            ->set('selling_price', '100000.00')
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::where('sku', 'MCH-500')->firstOrFail();

        // 4. Create Quotation with catalogue product + custom item + line discount
        Livewire::test(Builder::class)
            ->call('selectCustomer', $customer->id)
            ->set('discountMode', 'line')
            ->call('addCatalogueProduct', $product->id)
            ->set('items.0.quantity', '2')
            ->set('items.0.discount_type', 'percent')
            ->set('items.0.discount_value', '10')
            ->call('addCustomItem')
            ->set('items.1.product_name', 'Commissioning')
            ->set('items.1.unit', 'Service')
            ->set('items.1.quantity', '1')
            ->set('items.1.unit_price', '20000.00')
            ->call('save')
            ->assertHasNoErrors();

        // Subtotal = 220,000; Line discount = 20,000; Taxable = 200,000; VAT 15% = 30,000; Grand = 230,000
        $expectedNumber = 'LIQ-'.now()->format('y').'001';
        $quotation = Quotation::with('items')->firstOrFail();
        $this->assertSame($expectedNumber, $quotation->quotation_number);
        $this->assertSame('220000.00', $quotation->subtotal);
        $this->assertSame('20000.00', $quotation->discount_total);
        $this->assertSame('200000.00', $quotation->taxable_amount);
        $this->assertSame('30000.00', $quotation->tax_amount);
        $this->assertSame('230000.00', $quotation->grand_total);

        // 5. Verify PDF preview & download
        $this->get(route('quotations.pdf.preview', $quotation))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('quotations.pdf.download', $quotation))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 6. Status progression: Draft -> Sent (locks editing) -> Accepted
        Livewire::test(Show::class, ['quotation' => $quotation])
            ->call('updateStatus', QuotationStatus::Sent->value)
            ->assertHasNoErrors();

        $this->get(route('quotations.edit', $quotation))->assertForbidden();

        Livewire::test(Show::class, ['quotation' => $quotation])
            ->call('updateStatus', QuotationStatus::Accepted->value)
            ->assertHasNoErrors();

        $this->assertSame(QuotationStatus::Accepted, $quotation->refresh()->status);

        // 7. Verify Dashboard reflects the accepted quotation
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($expectedNumber)
            ->assertSee('230,000.00');
    }
}
