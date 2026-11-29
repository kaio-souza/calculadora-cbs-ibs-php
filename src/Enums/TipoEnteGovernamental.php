<?php

namespace CalculadoraCbsIbs\Enums;

use CalculadoraCbsIbs\Exceptions\ValidacaoException;

/**
 * Tipo de ente governamental adquirente (gCompraGov/tpEnteGov).
 *
 * No regime regular, DF equivale a Estado; Consórcio Público e Comitê Gestor
 * equivalem a Município. No Simples Nacional só 1 a 4 são aceitos.
 */
final class TipoEnteGovernamental
{
    const UNIAO = 1;
    const ESTADO = 2;
    const DISTRITO_FEDERAL = 3;
    const MUNICIPIO = 4;
    const CONSORCIO_PUBLICO = 5;
    const COMITE_GESTOR_IBS = 6;

    const DESCRICOES = [
        self::UNIAO => 'União',
        self::ESTADO => 'Estado',
        self::DISTRITO_FEDERAL => 'Distrito Federal',
        self::MUNICIPIO => 'Município',
        self::CONSORCIO_PUBLICO => 'Consórcio Público',
        self::COMITE_GESTOR_IBS => 'Comitê Gestor do IBS',
    ];

    private function __construct()
    {
    }

    public static function validar(int $valor, int $maximo = self::COMITE_GESTOR_IBS): int
    {
        if ($valor < self::UNIAO || $valor > $maximo) {
            throw new ValidacaoException("Tipo de ente governamental inválido: {$valor}. Valores aceitos: 1 a {$maximo}.", 'REG-024', 'tpEnteGov');
        }
        return $valor;
    }

    public static function isUniao(int $valor): bool
    {
        return $valor === self::UNIAO;
    }

    public static function isEstado(int $valor): bool
    {
        return $valor === self::ESTADO || $valor === self::DISTRITO_FEDERAL;
    }

    public static function isMunicipio(int $valor): bool
    {
        return $valor === self::MUNICIPIO || $valor === self::CONSORCIO_PUBLICO || $valor === self::COMITE_GESTOR_IBS;
    }
}
