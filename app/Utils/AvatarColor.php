<?php

namespace App\Utils;

class AvatarColor
{
    private const PALETTE = ['#1a5f7a', '#c2410c', '#15803d', '#7c3aed', '#be123c', '#0f766e'];

    /**
     * Deterministically pick a brand-palette color for an avatar badge based on a name.
     */
    public static function forName(string $name): string
    {
        $initial = strtoupper(trim($name)[0] ?? 'S');
        $index = ord($initial) % count(self::PALETTE);

        return self::PALETTE[$index];
    }
}
