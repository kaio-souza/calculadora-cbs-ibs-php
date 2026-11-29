<?php

namespace CalculadoraCbsIbs\Enums;

/**
 * Local de incidência do IBS/CBS do indicador de operação da NFS-e (cIndOp).
 */
final class LocalIncidencia
{
    const DESCRICOES = [
        1 => 'Endereço do Destinatário',
        2 => 'Endereço do Tomador/Adquirente',
        3 => 'Estabelecimento do Prestador/Fornecedor',
        4 => 'Local da Prestação',
        5 => 'Local do Evento',
        6 => 'Localidade do Imóvel',
        7 => 'Localização do Trecho',
    ];

    private function __construct()
    {
    }

    /** @return string|null */
    public static function descricao(?int $codigo)
    {
        return $codigo !== null && isset(self::DESCRICOES[$codigo]) ? self::DESCRICOES[$codigo] : null;
    }
}
