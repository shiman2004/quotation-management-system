<?php

namespace Tests\Feature\Quotations;

use App\Enums\QuotationStatus;
use App\Livewire\Quotations\Index;
use App\Livewire\Quotations\Show;
use App\Models\Quotation;
use App\Models\User;
use App\Services\DocumentNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QuotationHistoryAndStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_quotations_index(): void
    {
        $this->get(route('quotations.index'))
            ->assertRedirect(route('login'));
    }

    public function test_quotations_can_be_searched_and_filtered_by_status_and_date(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);

        Quotation::factory()->status(QuotationStatus::Draft)->create([
            'quotation_number' => 'QT-00101',
            'customer_name' => 'Alpha Corp',
            'quotation_date' => '2026-11-10',
        ]);

        Quotation::factory()->status(QuotationStatus::Sent)->create([
            'quotation_number' => 'QT-00102',
            'customer_name' => 'Beta Logistics',
            'quotation_date' => '2026-12-05',
        ]);

        Quotation::factory()->status(QuotationStatus::Accepted)->create([
            'quotation_number' => 'QT-00103',
            'customer_name' => 'Gamma Imports',
            'quotation_date' => '2026-12-12',
        ]);

        Livewire::test(Index::class)
            ->set('search', 'QT-00102')
            ->assertSee('Beta Logistics')
            ->assertDontSee('Alpha Corp')
            ->set('search', '')
            ->set('statusFilter', 'accepted')
            ->assertSee('Gamma Imports')
            ->assertDontSee('Beta Logistics')
            ->set('statusFilter', 'all')
            ->set('dateFrom', '2026-12-01')
            ->set('dateTo', '2026-12-10')
            ->assertSee('Beta Logistics')
            ->assertDontSee('Alpha Corp')
            ->assertDontSee('Gamma Imports');
    }

    public function test_valid_status_transitions_succeed_and_terminal_statuses_lock_editing(): void
    {
        $staff = User::factory()->create();
        $quotation = Quotation::factory()->status(QuotationStatus::Draft)->create();

        $this->actingAs($staff);

        Livewire::test(Show::class, ['quotation' => $quotation])
            ->call('updateStatus', QuotationStatus::Sent->value)
            ->assertHasNoErrors();

        $this->assertSame(QuotationStatus::Sent, $quotation->refresh()->status);

        // Sent can be reverted to Draft or moved to Accepted/Rejected/Expired
        Livewire::test(Index::class)
            ->call('updateStatus', $quotation->id, QuotationStatus::Accepted->value)
            ->assertHasNoErrors();

        $this->assertSame(QuotationStatus::Accepted, $quotation->refresh()->status);
        $this->assertFalse($quotation->isEditable());

        // Accepted is terminal — cannot transition back to Draft
        Livewire::test(Show::class, ['quotation' => $quotation])
            ->call('updateStatus', QuotationStatus::Draft->value)
            ->assertHasErrors(['status']);

        $this->assertSame(QuotationStatus::Accepted, $quotation->refresh()->status);
    }

    public function test_draft_cannot_jump_directly_to_accepted(): void
    {
        $staff = User::factory()->create();
        $quotation = Quotation::factory()->status(QuotationStatus::Draft)->create();

        $this->actingAs($staff);

        Livewire::test(Index::class)
            ->call('updateStatus', $quotation->id, QuotationStatus::Accepted->value)
            ->assertHasErrors(['status']);

        $this->assertSame(QuotationStatus::Draft, $quotation->refresh()->status);
    }

    public function test_staff_cannot_delete_quotations(): void
    {
        $staff = User::factory()->create();
        $quotation = Quotation::factory()->create();

        $this->actingAs($staff);

        Livewire::test(Index::class)
            ->call('deleteQuotation', $quotation->id)
            ->assertForbidden();

        Livewire::test(Show::class, ['quotation' => $quotation])
            ->call('deleteQuotation')
            ->assertForbidden();

        $this->assertNotSoftDeleted('quotations', ['id' => $quotation->id]);
    }

    public function test_admin_can_soft_delete_quotation_and_number_is_never_reused(): void
    {
        $admin = User::factory()->admin()->create();
        $numberService = app(DocumentNumberService::class);

        $firstNumber = $numberService->nextNumber();
        $quotation = Quotation::factory()->create(['quotation_number' => $firstNumber]);

        $this->actingAs($admin);

        Livewire::test(Show::class, ['quotation' => $quotation])
            ->call('deleteQuotation')
            ->assertHasNoErrors()
            ->assertRedirect(route('quotations.index'));

        $this->assertSoftDeleted('quotations', ['id' => $quotation->id]);

        // Next generated number must continue sequence and never reuse deleted number
        $nextNumber = $numberService->nextNumber();
        $this->assertSame('QT-00001', $firstNumber);
        $this->assertSame('QT-00002', $nextNumber);
    }
}
