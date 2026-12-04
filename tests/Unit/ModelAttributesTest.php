<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Models\Organisation;
use PHPUnit\Framework\TestCase;

class ModelAttributesTest extends TestCase
{
    public function test_organisation_formats_full_address_cleanly(): void
    {
        $org = new Organisation([
            'address'     => 'Kerkewijk 45',
            'postal_code' => '3901 EC',
            'city'        => 'Veenendaal',
        ]);

        $this->assertEquals('Kerkewijk 45, 3901 EC Veenendaal', $org->full_address);

        $partialOrg = new Organisation([
            'address' => null,
            'city'    => 'Ede',
        ]);

        $this->assertEquals('Ede', $partialOrg->full_address);
    }

    public function test_customer_formats_full_address_cleanly(): void
    {
        $customer = new Customer([
            'address'     => 'Hoofdstraat 88',
            'postal_code' => '3901 AM',
            'city'        => 'Veenendaal',
        ]);

        $this->assertEquals('Hoofdstraat 88, 3901 AM Veenendaal', $customer->full_address);

        $emptyCustomer = new Customer();
        $this->assertEquals('', $emptyCustomer->full_address);
    }

    public function test_organisation_returns_null_when_no_logo_is_set(): void
    {
        $org = new Organisation(['logo' => null]);

        $this->assertNull($org->logo_base64);
    }
}
