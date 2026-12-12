<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Dashboard') }}</flux:heading>
            <flux:text class="mt-1">
                {{ __('Welcome back, :name.', ['name' => auth()->user()->name]) }}
            </flux:text>
        </div>

        <flux:button variant="primary" icon="plus" disabled>
            {{ __('Create Quotation') }}
        </flux:button>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
                <div class="flex items-center justify-between gap-3">
                    <flux:text class="text-sm font-medium">{{ $stat['label'] }}</flux:text>
                    <div class="flex size-9 items-center justify-center rounded-lg bg-[#1e3a5f]/10 text-[#1e3a5f] dark:bg-blue-500/15 dark:text-blue-300">
                        <flux:icon :icon="$stat['icon']" class="size-5" />
                    </div>
                </div>

                <div class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">
                    {{ $stat['value'] ?? '—' }}
                </div>

                <flux:text class="mt-1 text-xs">
                    {{ __('Available once quotations are enabled') }}
                </flux:text>
            </div>
        @endforeach
    </div>

    <div class="flex flex-1 flex-col rounded-xl border border-slate-200 bg-white shadow-2xs dark:border-zinc-700 dark:bg-zinc-800/60">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-zinc-700">
            <flux:heading size="lg" level="2">{{ __('Recent Quotations') }}</flux:heading>
        </div>

        <div class="flex flex-1 flex-col items-center justify-center px-6 py-14 text-center">
            <div class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-500 dark:bg-zinc-700 dark:text-zinc-300">
                <flux:icon icon="document-text" class="size-6" />
            </div>

            <flux:heading size="md" class="mt-4">{{ __('No quotations yet') }}</flux:heading>
            <flux:text class="mt-1 max-w-md">
                {{ __('Recent quotations and live summary statistics will appear here once the quotation builder is added.') }}
            </flux:text>
        </div>
    </div>
</div>
