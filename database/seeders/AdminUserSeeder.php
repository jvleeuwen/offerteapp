<?php

namespace Database\Seeders;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $orgs = Organisation::all();
        if ($orgs->isEmpty()) {
            return;
        }

        // 1. Super Admin (kan alle organisaties zien)
        User::firstOrCreate(
            ['email' => 'admin@test.nl'],
            [
                'organisation_id' => $orgs[0]->id,
                'name' => 'Hoofdbeheerder',
                'password' => Hash::make('admin123'),
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ]
        );

        // 2. Gebruiker voor De Veluwe Installatietechniek (BTW & BTW verlegd)
        if (isset($orgs[1])) {
            User::firstOrCreate(
                ['email' => 'gebruiker1@test.nl'],
                [
                    'organisation_id' => $orgs[1]->id,
                    'name' => 'Jan de Vries',
                    'password' => Hash::make('gebruiker123'),
                    'is_super_admin' => false,
                    'email_verified_at' => now(),
                ]
            );
        }

        // 3. Gebruiker voor Studio Gelderland (BTW-vrijgesteld)
        if (isset($orgs[2])) {
            User::firstOrCreate(
                ['email' => 'gebruiker2@test.nl'],
                [
                    'organisation_id' => $orgs[2]->id,
                    'name' => 'Lisa Bakker',
                    'password' => Hash::make('gebruiker123'),
                    'is_super_admin' => false,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
