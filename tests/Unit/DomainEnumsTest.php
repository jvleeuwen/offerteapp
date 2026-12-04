<?php

namespace Tests\Unit;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use PHPUnit\Framework\TestCase;

class DomainEnumsTest extends TestCase
{
    public function test_quote_status_enum_returns_valid_labels_badges_and_options(): void
    {
        foreach (QuoteStatus::cases() as $status) {
            $this->assertNotEmpty($status->label());
            $this->assertStringStartsWith('bg-', $status->badgeClass());
        }

        $options = QuoteStatus::options();
        $this->assertCount(count(QuoteStatus::cases()), $options);
        $this->assertEquals('Concept', $options[QuoteStatus::Draft->value]);
        $this->assertEquals('Geaccepteerd', $options[QuoteStatus::Accepted->value]);
        $this->assertEquals('Omgezet naar order', $options[QuoteStatus::Converted->value]);
    }

    public function test_payment_method_enum_returns_valid_labels_and_options(): void
    {
        foreach (PaymentMethod::cases() as $method) {
            $this->assertNotEmpty($method->label());
        }

        $options = PaymentMethod::options();
        $this->assertCount(count(PaymentMethod::cases()), $options);
        $this->assertEquals('Tikkie', $options[PaymentMethod::Tikkie->value]);
        $this->assertEquals('Overboeking', $options[PaymentMethod::Overboeking->value]);
    }

    public function test_payment_status_enum_returns_valid_labels_badges_and_options(): void
    {
        foreach (PaymentStatus::cases() as $status) {
            $this->assertNotEmpty($status->label());
            $this->assertStringStartsWith('bg-', $status->badgeClass());
        }

        $options = PaymentStatus::options();
        $this->assertCount(count(PaymentStatus::cases()), $options);
        $this->assertEquals('Betaald', $options[PaymentStatus::Paid->value]);
        $this->assertEquals('Openstaand', $options[PaymentStatus::Open->value]);
    }
}
