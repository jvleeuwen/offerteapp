<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Organisation;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $orgs = Organisation::all();

        foreach ($orgs as $org) {
            $customers = [
                [
                    'company_name' => 'Bakkerij De Gouden Korenaar',
                    'contact_name' => 'Pieter Bakker',
                    'email' => 'pieter@goudenkorenaar.nl',
                    'phone' => '06-11223344',
                    'address' => 'Hoofdstraat 88',
                    'postal_code' => '3901 AM',
                    'city' => 'Veenendaal',
                    'btw_number' => 'NL112233445B01',
                ],
                [
                    'company_name' => 'Jansen & Zn. Logistics B.V.',
                    'contact_name' => 'Sanne Jansen',
                    'email' => 'sanne@jansenlogistics.nl',
                    'phone' => '06-99887766',
                    'address' => 'Transportweg 4',
                    'postal_code' => '3905 NS',
                    'city' => 'Veenendaal',
                    'btw_number' => 'NL998877665B01',
                ],
            ];

            foreach ($customers as $customer) {
                Customer::firstOrCreate(
                    [
                        'organisation_id' => $org->id,
                        'company_name' => $customer['company_name'],
                    ],
                    $customer
                );
            }
        }
    }
}
