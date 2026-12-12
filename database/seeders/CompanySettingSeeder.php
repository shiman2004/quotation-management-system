<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use Illuminate\Database\Seeder;

class CompanySettingSeeder extends Seeder
{
    /**
     * Ensure the single default company_settings row exists.
     */
    public function run(): void
    {
        if (CompanySetting::query()->exists()) {
            $this->command?->info('Company settings already exist; skipping.');

            return;
        }

        CompanySetting::current();

        $this->command?->info('Default company settings created.');
    }
}
