<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class AuditLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $administrator = User::query()->where('matricule', 'USR-0001')->firstOrFail();

        AuditLog::query()->firstOrCreate(
            [
                'user_id' => $administrator->id,
                'action' => 'seed.initialized',
                'route' => 'database/seeders',
                'message' => 'Données de démonstration initialisées.',
            ],
            [
                'color' => 'info',
                'entity_type' => User::class,
                'entity_id' => $administrator->id,
                'method' => 'SEED',
                'status_code' => 200,
                'metadata' => ['source' => 'database_seeder'],
            ],
        );
    }
}
