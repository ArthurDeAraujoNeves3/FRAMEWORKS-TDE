<?php

namespace App\Enums;

/**
 * Função de um administrador dentro do Bloom.
 */
enum Position: string
{
    case GeneralCoordination = 'Coordenação geral';
    case SocialWorker = 'Assistente social';
    case SocialEducator = 'Educador social';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
