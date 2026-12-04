<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Organisation;
use App\Models\Quote;

class DocumentNumberGenerator
{
    public static function forQuote(?int $organisationId = null): string
    {
        return self::generate(Quote::class, 'quote_number', $organisationId, 'OFF', '');
    }

    public static function forOrder(?int $organisationId = null): string
    {
        return self::generate(Order::class, 'order_number', $organisationId, 'ORD', '-ORD');
    }

    /**
     * @param class-string<Quote|Order> $modelClass
     */
    protected static function generate(
        string $modelClass,
        string $numberColumn,
        ?int $organisationId,
        string $fallbackPrefix,
        string $typeSegment
    ): string {
        $orgId = $organisationId ?? backpack_user()?->organisation_id;
        $org = $orgId ? Organisation::find($orgId) : null;

        $rawPrefix = $org?->prefix
            ? preg_replace('/[^A-Za-z0-9\-]/', '', $org->prefix)
            : ($org ? substr((string) preg_replace('/[^A-Za-z0-9]/', '', $org->name), 0, 3) : $fallbackPrefix);

        $prefix = strtoupper(trim((string) $rawPrefix, '-')) ?: $fallbackPrefix;

        $year = date('Y');
        $datePart = date('Ymd');

        $existingNumbers = $modelClass::withoutGlobalScopes()
            ->where('organisation_id', $orgId)
            ->whereYear('created_at', $year)
            ->pluck($numberColumn);

        $maxSequence = 0;
        foreach ($existingNumbers as $number) {
            if (preg_match('/-(\d+)$/', (string) $number, $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $maxSequence) {
                    $maxSequence = $seq;
                }
            }
        }

        $sequence = str_pad((string) ($maxSequence + 1), 4, '0', STR_PAD_LEFT);

        return "{$prefix}{$typeSegment}-{$datePart}-{$sequence}";
    }
}
