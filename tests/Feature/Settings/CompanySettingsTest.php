<?php

namespace Tests\Feature\Settings;

use App\Livewire\Settings\CompanySettings;
use App\Models\CompanySetting;
use App\Models\User;
use Database\Seeders\CompanySettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class CompanySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('company.settings'))
            ->assertRedirect(route('login'));
    }

    public function test_staff_users_can_access_company_settings(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('company.settings'))
            ->assertOk()
            ->assertSee('Company settings');

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Company Settings');
    }

    public function test_admin_users_can_view_company_settings_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('company.settings'))
            ->assertOk()
            ->assertSee('Company settings')
            ->assertSee('Quotation defaults')
            ->assertSee('Tax configuration');
    }

    public function test_admin_can_update_company_settings_without_altering_sequence(): void
    {
        $admin = User::factory()->admin()->create();

        $settings = CompanySetting::current();
        $settings->quotation_number_year = (int) now()->format('Y');
        $settings->next_quotation_number = 42;
        $settings->save();

        $this->actingAs($admin);

        Livewire::test(CompanySettings::class)
            ->set('company_name', 'Acme Trading (Pvt) Ltd')
            ->set('address', '123 Galle Road, Colombo 03')
            ->set('phone', '+94 11 234 5678')
            ->set('email', 'sales@acmetrading.lk')
            ->set('website', 'https://acmetrading.lk')
            ->set('tax_registration_no', 'VAT-998877')
            ->set('currency_code', 'usd')
            ->set('quotation_prefix', 'INV-')
            ->set('default_validity_days', 45)
            ->set('default_terms', '50% advance on confirmation.')
            ->set('tax_enabled', true)
            ->set('tax_name', 'VAT')
            ->set('default_tax_rate', '18')
            ->set('allow_tax_override', false)
            ->call('save')
            ->assertHasNoErrors();

        $settings->refresh();

        $this->assertSame('Acme Trading (Pvt) Ltd', $settings->company_name);
        $this->assertSame('123 Galle Road, Colombo 03', $settings->address);
        $this->assertSame('+94 11 234 5678', $settings->phone);
        $this->assertSame('sales@acmetrading.lk', $settings->email);
        $this->assertSame('https://acmetrading.lk', $settings->website);
        $this->assertSame('VAT-998877', $settings->tax_registration_no);
        $this->assertSame('USD', $settings->currency_code);
        $this->assertSame('INV-', $settings->quotation_prefix);
        $this->assertSame(42, $settings->next_quotation_number);
        $this->assertSame('INV-'.now()->format('y').'042', $settings->nextQuotationNumberPreview());
        $this->assertSame(45, $settings->default_validity_days);
        $this->assertSame('50% advance on confirmation.', $settings->default_terms);
        $this->assertTrue($settings->tax_enabled);
        $this->assertSame('VAT', $settings->tax_name);
        $this->assertSame('18.00', $settings->default_tax_rate);
        $this->assertFalse($settings->allow_tax_override);
    }

    public function test_admin_can_upload_replace_and_remove_company_logo(): void
    {
        Storage::fake('uploads');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $firstLogo = UploadedFile::fake()->image('brand-logo.png', 300, 120);

        Livewire::test(CompanySettings::class)
            ->set('company_name', 'Logo Co')
            ->set('logo', $firstLogo)
            ->call('save')
            ->assertHasNoErrors();

        $settings = CompanySetting::current();
        $firstPath = $settings->logo_path;

        $this->assertNotNull($firstPath);
        $this->assertStringStartsWith('logos/', $firstPath);
        $this->assertStringNotContainsString('brand-logo', $firstPath);
        Storage::disk('uploads')->assertExists($firstPath);
        $this->assertNotNull($settings->logoUrl());
        $this->assertNotNull($settings->logoAbsolutePath());

        $secondLogo = UploadedFile::fake()->image('new-logo.jpg', 400, 200);

        Livewire::test(CompanySettings::class)
            ->set('logo', $secondLogo)
            ->call('save')
            ->assertHasNoErrors();

        $settings->refresh();
        $secondPath = $settings->logo_path;

        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('uploads')->assertMissing($firstPath);
        Storage::disk('uploads')->assertExists($secondPath);

        Livewire::test(CompanySettings::class)
            ->call('removeLogo')
            ->assertHasNoErrors();

        $settings->refresh();
        $this->assertNull($settings->logo_path);
        Storage::disk('uploads')->assertMissing($secondPath);
    }

    public function test_svg_logo_upload_is_rejected(): void
    {
        Storage::fake('uploads');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $svg = UploadedFile::fake()->createWithContent(
            'logo.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        );

        Livewire::test(CompanySettings::class)
            ->set('company_name', 'SVG Test Co')
            ->set('logo', $svg)
            ->call('save')
            ->assertHasErrors(['logo']);

        $this->assertNull(CompanySetting::current()->logo_path);
    }

    public function test_validation_rejects_invalid_settings_values(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(CompanySettings::class)
            ->set('company_name', '')
            ->set('email', 'not-an-email')
            ->set('website', 'not-a-url')
            ->set('currency_code', 'LKR1')
            ->set('quotation_prefix', 'QT @#')
            ->set('default_validity_days', 0)
            ->set('default_tax_rate', '150.555')
            ->call('save')
            ->assertHasErrors([
                'company_name',
                'email',
                'website',
                'currency_code',
                'quotation_prefix',
                'default_validity_days',
                'default_tax_rate',
            ]);
    }

    public function test_staff_can_mount_company_settings_component(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Livewire::test(CompanySettings::class)
            ->assertOk();
    }

    public function test_company_setting_seeder_is_idempotent(): void
    {
        $this->seed(CompanySettingSeeder::class);

        $this->assertSame(1, CompanySetting::query()->count());

        $settings = CompanySetting::current();
        $settings->company_name = 'Custom Name';
        $settings->save();

        $this->seed(CompanySettingSeeder::class);

        $this->assertSame(1, CompanySetting::query()->count());
        $this->assertSame('Custom Name', CompanySetting::current()->company_name);
    }

    public function test_sidebar_displays_saved_company_name_and_logo(): void
    {
        Storage::fake('uploads');

        $logoPath = UploadedFile::fake()->image('brand.png', 100, 100)->store('logos', 'uploads');
        $this->assertIsString($logoPath);

        $settings = CompanySetting::current();
        $settings->company_name = 'CRAS';
        $settings->logo_path = $logoPath;
        $settings->save();

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('CRAS')
            ->assertSee($settings->logoUrl(), false);
    }

    public function test_locked_company_settings_properties_cannot_be_mutated_from_client(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        try {
            Livewire::test(CompanySettings::class)
                ->set('existing_logo_path', 'logos/tampered.png');
            $this->fail('Expected CannotUpdateLockedPropertyException for existing_logo_path.');
        } catch (CannotUpdateLockedPropertyException) {
            $this->addToAssertionCount(1);
        }

        try {
            Livewire::test(CompanySettings::class)
                ->set('next_quotation_number', 999);
            $this->fail('Expected CannotUpdateLockedPropertyException for next_quotation_number.');
        } catch (CannotUpdateLockedPropertyException) {
            $this->addToAssertionCount(1);
        }
    }
}
