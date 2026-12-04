<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Tikkie = 'tikkie';
    case Pin = 'pin';
    case Contant = 'contant';
    case Overboeking = 'overboeking';

    public function label(): string
    {
        return match ($this) {
            self::Tikkie      => 'Tikkie',
            self::Pin         => 'Pin',
            self::Contant     => 'Contant',
            self::Overboeking => 'Overboeking',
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
