<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Organisation;
use App\Models\Quote;

class DocumentNumberGenerator
{
    public static function forQuote(?int $organisationId = null): string
    {
        return self::generate(Quote::class, $organisationId, 'OFF', '');
    }

    public static function forOrder(?int $organisationId = null): string
    {
        return self::generate(Order::class, $organisationId, 'ORD', '-ORD');
    }

    /**
     * @param class-string<Quote|Order> $modelClass
     */
    protected static function generate(string $modelClass, ?int $organisationId, string $fallbackPrefix, string $typeSegment): string
    {
        $orgId = $organisationId ?? backpack_user()?->organisation_id;
        $org = $orgId ? Organisation::find($orgId) : null;

        $rawPrefix = $org?->prefix
            ? preg_replace('/[^A-Za-z0-9\-]/', '', $org->prefix)
            : ($org ? substr((string) preg_replace('/[^A-Za-z0-9]/', '', $org->name), 0, 3) : $fallbackPrefix);

        $prefix = strtoupper(trim((string) $rawPrefix, '-')) ?: $fallbackPrefix;

        $year = date('Y');
        $datePart = date('Ymd');

        $countThisYear = $modelClass::withoutGlobalScopes()
            ->where('organisation_id', $orgId)
            ->whereYear('created_at', $year)
            ->count();

        $sequence = str_pad((string) ($countThisYear + 1), 4, '0', STR_PAD_LEFT);

        return "{$prefix}{$typeSegment}-{$datePart}-{$sequence}";
    }
}
