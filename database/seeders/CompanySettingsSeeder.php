<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use Illuminate\Database\Seeder;

class CompanySettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        CompanySetting::query()->firstOrCreate(
            ['name' => 'AntaStock - Société de démonstration'],
            [
                'legal_name' => 'Société de démonstration',
                'address' => 'Adresse de démonstration',
                'city' => 'Antananarivo',
                'email' => 'contact@example.test',
                'currency' => 'MGA',
                'timezone' => 'Indian/Antananarivo',
            ],
        );
    }
}
