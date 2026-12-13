<?php

namespace App\Site;

/** The kinds of partner, one of each shown below every page. */
final class PartnerType
{
    public const LABELS = [
        'accounting' => 'Accounting Partner',
        'remittance' => 'Remittance Partner',
        'migration' => 'Migration Agent Partner',
        'real-estate' => 'Australian Real Estate Partner',
    ];

    public const ICONS = [
        'accounting' => '🧾',
        'remittance' => '💸',
        'migration' => '🛂',
        'real-estate' => '🏡',
    ];

    public static function label(?string $type): string
    {
        return self::LABELS[$type] ?? 'Partner';
    }
}
