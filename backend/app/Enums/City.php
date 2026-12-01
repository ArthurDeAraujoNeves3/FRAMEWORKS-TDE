<?php

namespace App\Enums;

/**
 * Municípios atendidos pelo Bloom.
 */
enum City: string
{
    case Barbalha = 'Barbalha';
    case Crato = 'Crato';
    case Oros = 'Orós';
    case Quitaius = 'Quitaiús';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
