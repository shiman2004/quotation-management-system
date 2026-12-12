@props([
    'sidebar' => false,
])

@php
    $company = \Illuminate\Support\Facades\Schema::hasTable('company_settings')
        ? \App\Models\CompanySetting::query()->first()
        : null;
    $brandName = filled($company?->company_name) ? $company->company_name : config('app.name', 'Laravel');
    $logoUrl = $company?->logoUrl();
@endphp

@if($sidebar)
    <flux:sidebar.brand :name="$brandName" {{ $attributes }}>
        @if($logoUrl)
            <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-white p-0.5 dark:border-zinc-700">
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="size-full object-contain" />
            </x-slot>
        @else
            <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-md bg-accent-content text-accent-foreground">
                <x-app-logo-icon class="size-5 fill-current text-white dark:text-black" />
            </x-slot>
        @endif
    </flux:sidebar.brand>
@else
    <flux:brand :name="$brandName" {{ $attributes }}>
        @if($logoUrl)
            <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-white p-0.5 dark:border-zinc-700">
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="size-full object-contain" />
            </x-slot>
        @else
            <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-md bg-accent-content text-accent-foreground">
                <x-app-logo-icon class="size-5 fill-current text-white dark:text-black" />
            </x-slot>
        @endif
    </flux:brand>
@endif
