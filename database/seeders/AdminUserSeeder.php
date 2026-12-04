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

        User::firstOrCreate(
            ['email' => 'admin@test.nl'],
            [
                'organisation_id'       => null,
                'name'                  => 'Hoofdbeheerder',
                'password'              => Hash::make('admin123'),
                'is_platform_admin'     => true,
                'is_organisation_admin' => false,
                'email_verified_at'     => now(),
            ]
        );

        if ($orgs->get(1)) {
            User::firstOrCreate(
                ['email' => 'gebruiker1@test.nl'],
                [
                    'organisation_id'       => $orgs->get(1)->id,
                    'name'                  => 'Jan de Vries',
                    'password'              => Hash::make('gebruiker123'),
                    'is_platform_admin'     => false,
                    'is_organisation_admin' => true,
                    'email_verified_at'     => now(),
                ]
            );
        }

        if ($orgs->get(2)) {
            User::firstOrCreate(
                ['email' => 'gebruiker2@test.nl'],
                [
                    'organisation_id'       => $orgs->get(2)->id,
                    'name'                  => 'Lisa Bakker',
                    'password'              => Hash::make('gebruiker123'),
                    'is_platform_admin'     => false,
                    'is_organisation_admin' => false,
                    'email_verified_at'     => now(),
                ]
            );
        }
    }
}
