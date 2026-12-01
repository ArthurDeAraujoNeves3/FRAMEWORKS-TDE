<?php

namespace App\Enums;

enum Education: string
{
    case None = 'Não se aplica';
    case Illiterate = 'Não alfabetizado';
    case Preschool = 'Educação infantil';
    case Elementary = 'Ensino fundamental';
    case HighSchool = 'Ensino médio';
    case Technical = 'Ensino técnico';
    case Higher = 'Ensino superior';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
