<?php

namespace App\Livewire\Settings;

use App\Models\CompanySetting;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use RuntimeException;

#[Title('Company settings')]
class CompanySettings extends Component
{
    use WithFileUploads;

    public string $company_name = '';

    public ?TemporaryUploadedFile $logo = null;

    #[Locked]
    public ?string $existing_logo_path = null;

    public string $address = '';

    public string $phone = '';

    public string $email = '';

    public string $website = '';

    public string $tax_registration_no = '';

    public string $currency_code = 'LKR';

    public string $quotation_prefix = '';

    #[Locked]
    public int $next_quotation_number = 1;

    #[Locked]
    public ?int $quotation_number_year = null;

    public int|string $default_validity_days = 30;

    public string $default_terms = '';

    public bool $tax_enabled = false;

    public string $tax_name = 'VAT';

    public string $default_tax_rate = '0.00';

    public bool $allow_tax_override = true;

    public function mount(): void
    {
        $this->authorize('manage-settings');

        $settings = CompanySetting::current();

        $this->company_name = $settings->company_name;
        $this->existing_logo_path = $settings->logo_path;
        $this->address = $settings->address ?? '';
        $this->phone = $settings->phone ?? '';
        $this->email = $settings->email ?? '';
        $this->website = $settings->website ?? '';
        $this->tax_registration_no = $settings->tax_registration_no ?? '';
        $this->currency_code = $settings->currency_code;
        $this->quotation_prefix = $settings->quotation_prefix;
        $this->next_quotation_number = $settings->next_quotation_number;
        $this->quotation_number_year = $settings->quotation_number_year;
        $this->default_validity_days = $settings->default_validity_days;
        $this->default_terms = $settings->default_terms ?? '';
        $this->tax_enabled = $settings->tax_enabled;
        $this->tax_name = $settings->tax_name;
        $this->default_tax_rate = $settings->default_tax_rate;
        $this->allow_tax_override = $settings->allow_tax_override;
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'tax_registration_no' => ['nullable', 'string', 'max:100'],
            'currency_code' => ['required', 'string', 'size:3', 'alpha'],
            'quotation_prefix' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-_\/]+$/'],
            'default_validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'default_terms' => ['nullable', 'string', 'max:5000'],
            'tax_enabled' => ['boolean'],
            'tax_name' => ['required', 'string', 'max:30'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'allow_tax_override' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->authorize('manage-settings');

        $this->currency_code = strtoupper(trim($this->currency_code));
        $this->quotation_prefix = trim($this->quotation_prefix);
        $this->default_tax_rate = trim($this->default_tax_rate);

        $validated = $this->validate();

        $settings = CompanySetting::current();
        $logoPath = $settings->logo_path;

        if ($this->logo instanceof TemporaryUploadedFile) {
            $storedPath = $this->logo->store('logos', 'uploads');

            if ($storedPath === false) {
                throw new RuntimeException('Unable to store company logo.');
            }

            if (filled($logoPath) && $logoPath !== $storedPath) {
                Storage::disk('uploads')->delete($logoPath);
            }

            $logoPath = $storedPath;
        }

        $rawTaxRate = (string) $validated['default_tax_rate'];
        $formattedTaxRate = is_numeric($rawTaxRate) ? bcadd($rawTaxRate, '0', 2) : '0.00';

        $settings->fill([
            'company_name' => trim($validated['company_name']),
            'logo_path' => $logoPath,
            'address' => $this->nullableTrimmed($validated['address'] ?? null),
            'phone' => $this->nullableTrimmed($validated['phone'] ?? null),
            'email' => $this->nullableTrimmed($validated['email'] ?? null),
            'website' => $this->nullableTrimmed($validated['website'] ?? null),
            'tax_registration_no' => $this->nullableTrimmed($validated['tax_registration_no'] ?? null),
            'currency_code' => $this->currency_code,
            'quotation_prefix' => $this->quotation_prefix,
            'default_validity_days' => (int) $validated['default_validity_days'],
            'default_terms' => $this->nullableTrimmed($validated['default_terms'] ?? null),
            'tax_enabled' => (bool) $validated['tax_enabled'],
            'tax_name' => trim($validated['tax_name']),
            'default_tax_rate' => $formattedTaxRate,
            'allow_tax_override' => (bool) $validated['allow_tax_override'],
        ]);

        $settings->save();

        $this->existing_logo_path = $settings->logo_path;
        $this->default_tax_rate = $settings->default_tax_rate;
        $this->next_quotation_number = $settings->next_quotation_number;
        $this->quotation_number_year = $settings->quotation_number_year;
        $this->logo = null;

        Flux::toast(variant: 'success', text: __('Company settings saved.'));

        $this->redirect(route('company.settings'), navigate: true);
    }

    public function removeLogo(): void
    {
        $this->authorize('manage-settings');

        $settings = CompanySetting::current();

        if (filled($settings->logo_path)) {
            Storage::disk('uploads')->delete($settings->logo_path);
            $settings->logo_path = null;
            $settings->save();
        }

        $this->existing_logo_path = null;
        $this->logo = null;

        Flux::toast(variant: 'success', text: __('Company logo removed.'));

        $this->redirect(route('company.settings'), navigate: true);
    }

    #[Computed]
    public function existingLogoUrl(): ?string
    {
        if (blank($this->existing_logo_path)) {
            return null;
        }

        return Storage::disk('uploads')->url($this->existing_logo_path);
    }

    #[Computed]
    public function nextNumberPreview(): string
    {
        $currentYear = (int) now()->format('Y');
        $yearTwoDigit = now()->format('y');
        $sequence = $this->quotation_number_year === $currentYear
            ? $this->next_quotation_number
            : 1;

        return trim($this->quotation_prefix).$yearTwoDigit.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    public function render(): View
    {
        return view('livewire.settings.company-settings');
    }

    private function nullableTrimmed(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
