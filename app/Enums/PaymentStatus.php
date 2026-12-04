<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Paid = 'paid';
    case Open = 'open';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Betaald',
            self::Open => 'Openstaand',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Paid => 'bg-success text-white',
            self::Open => 'bg-warning text-dark',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }
        return $options;
    }
}
