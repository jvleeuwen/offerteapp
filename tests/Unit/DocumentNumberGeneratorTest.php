<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Models\Organisation;
use App\Models\Quote;
use App\Services\DocumentNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentNumberGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_numbers_never_collide_even_after_deleting_earlier_records(): void
    {
        $org = Organisation::create(['name' => 'Veluwe Techniek', 'prefix' => 'VLW-']);
        $customer = Customer::create(['organisation_id' => $org->id, 'company_name' => 'Klant A']);

        $firstNumber = DocumentNumberGenerator::forQuote($org->id);
        $this->assertMatchesRegularExpression('/^VLW-\d{8}-0001$/', $firstNumber);

        $quote1 = Quote::create([
            'organisation_id' => $org->id,
            'customer_id'     => $customer->id,
            'quote_number'    => $firstNumber,
            'quote_date'      => now()->toDateString(),
            'status'          => 'draft',
        ]);

        $secondNumber = DocumentNumberGenerator::forQuote($org->id);
        $this->assertMatchesRegularExpression('/^VLW-\d{8}-0002$/', $secondNumber);

        $quote2 = Quote::create([
            'organisation_id' => $org->id,
            'customer_id'     => $customer->id,
            'quote_number'    => $secondNumber,
            'quote_date'      => now()->toDateString(),
            'status'          => 'draft',
        ]);

        // Verwijder de eerste offerte: het volgende nummer MOET 0003 zijn (niet opnieuw 0002!)
        $quote1->delete();

        $thirdNumber = DocumentNumberGenerator::forQuote($org->id);
        $this->assertMatchesRegularExpression('/^VLW-\d{8}-0003$/', $thirdNumber);
        $this->assertNotEquals($quote2->quote_number, $thirdNumber);

        // Controleer ook het ordernummerformaat
        $orderNumber = DocumentNumberGenerator::forOrder($org->id);
        $this->assertMatchesRegularExpression('/^VLW-ORD-\d{8}-0001$/', $orderNumber);
    }
}
