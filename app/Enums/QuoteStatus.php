<?php

namespace App\Enums;

enum QuoteStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Converted = 'converted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft     => 'Concept',
            self::Sent      => 'Verzonden',
            self::Accepted  => 'Geaccepteerd',
            self::Converted => 'Omgezet naar order',
            self::Rejected  => 'Afgewezen',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft     => 'bg-secondary text-white',
            self::Sent      => 'bg-info text-white',
            self::Accepted  => 'bg-success text-white',
            self::Converted => 'bg-primary text-white',
            self::Rejected  => 'bg-danger text-white',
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
