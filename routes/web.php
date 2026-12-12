<?php

use App\Http\Controllers\QuotationPdfController;
use App\Livewire\Customers\Form as CustomerForm;
use App\Livewire\Customers\Index as CustomerIndex;
use App\Livewire\Dashboard\Dashboard;
use App\Livewire\Products\Form as ProductForm;
use App\Livewire\Products\Index as ProductIndex;
use App\Livewire\Quotations\Builder as QuotationBuilder;
use App\Livewire\Quotations\Index as QuotationIndex;
use App\Livewire\Quotations\Show as QuotationShow;
use App\Livewire\Users\Index as UserIndex;
use Illuminate\Support\Facades\Route;

// No public pages: the root URL sends guests to login and users to the dashboard.
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');

    Route::livewire('customers', CustomerIndex::class)->name('customers.index');
    Route::livewire('customers/create', CustomerForm::class)->name('customers.create');
    Route::livewire('customers/{customer}/edit', CustomerForm::class)->name('customers.edit');

    Route::livewire('products', ProductIndex::class)->name('products.index');
    Route::livewire('products/create', ProductForm::class)->name('products.create');
    Route::livewire('products/{product}/edit', ProductForm::class)->name('products.edit');

    Route::livewire('quotations', QuotationIndex::class)->name('quotations.index');
    Route::livewire('quotations/create', QuotationBuilder::class)->name('quotations.create');
    Route::livewire('quotations/{quotation}', QuotationShow::class)->name('quotations.show');
    Route::livewire('quotations/{quotation}/edit', QuotationBuilder::class)->name('quotations.edit');
    Route::get('quotations/{quotation}/pdf/preview', [QuotationPdfController::class, 'preview'])->name('quotations.pdf.preview');
    Route::get('quotations/{quotation}/pdf/download', [QuotationPdfController::class, 'download'])->name('quotations.pdf.download');

    Route::livewire('users', UserIndex::class)
        ->middleware(['can:manage-users'])
        ->name('users.index');
});

require __DIR__.'/settings.php';
