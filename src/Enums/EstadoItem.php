<?php

namespace CalculadoraCbsIbs\Enums;

/**
 * Estado de processamento de cada item (observabilidade).
 */
final class EstadoItem
{
    const CALCULADO = 'CALCULADO';
    const NAO_CALCULADO = 'NAO_CALCULADO';
    const INCONSISTENCIA_ENTRADA = 'INCONSISTENCIA_ENTRADA';
    const NAO_IMPLEMENTADO = 'NAO_IMPLEMENTADO';
    const FALHA_TECNICA = 'FALHA_TECNICA';

    private function __construct()
    {
    }
}
