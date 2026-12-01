<?php

namespace App\Enums;

/**
 * Parentesco de um membro em relação ao responsável pela família.
 */
enum Relationship: string
{
    case Responsible = 'Responsável';
    case Spouse = 'Cônjuge';
    case Son = 'Filho';
    case Daughter = 'Filha';
    case Father = 'Pai';
    case Mother = 'Mãe';
    case Grandparent = 'Avô/Avó';
    case Grandchild = 'Neto(a)';
    case Sibling = 'Irmão(ã)';
    case Nephew = 'Sobrinho(a)';
    case Other = 'Outro';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
