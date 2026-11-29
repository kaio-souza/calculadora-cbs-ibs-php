<?php

namespace CalculadoraCbsIbs\Enums;

/**
 * Tributos (TBTO_ID da tabela TRIBUTO).
 */
final class Tributo
{
    const IS = 1;
    const CBS = 2;
    const IBS_UF = 3;
    const IBS_MUN = 4;

    const NOMES = [
        self::IS => 'Imposto Seletivo',
        self::CBS => 'CBS',
        self::IBS_UF => 'IBS Estadual',
        self::IBS_MUN => 'IBS Municipal',
    ];

    private function __construct()
    {
    }

    public static function nome(int $tributo): string
    {
        return isset(self::NOMES[$tributo]) ? self::NOMES[$tributo] : (string) $tributo;
    }
}
