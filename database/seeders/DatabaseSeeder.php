<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Idempotent: veilig om bij elke deploy opnieuw te draaien.
 * Bestaande records (op e-mail) worden niet aangepast.
 * Lidmaatschapspakketten worden niet geseed; die beheer je in het portaal.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@babb.nl'],
            [
                'name'     => 'Beheerder',
                'password' => Hash::make('changeme'),
                'role'     => 'admin',
            ]
        );
    }
}
