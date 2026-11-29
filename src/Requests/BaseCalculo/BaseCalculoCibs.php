<?php

namespace CalculadoraCbsIbs\Requests\BaseCalculo;

use CalculadoraCbsIbs\Exceptions\ValidacaoException;

/**
 * Entrada da base de cálculo de CBS/IBS (art. 12 da LC 214/2025): valores que
 * integram e que não integram a base.
 *
 *   $b = (new BaseCalculoCibs(2027))->definir('valorBem', 1000)->definir('icms', 180);
 */
final class BaseCalculoCibs extends ConjuntoValores
{
    const INTEGRAM = ['valorBem', 'ajusteAcrescimos', 'juros', 'multas', 'encargos', 'frete', 'impostoSeletivo', 'outrosTributos', 'demaisImportancias'];
    const NAO_INTEGRAM = ['cosip', 'ipi', 'descontoIncondicional', 'pis', 'pisImportacao', 'cofins', 'cofinsImportacao', 'icms', 'iss'];
    const CAMPOS = ['valorBem', 'ajusteAcrescimos', 'juros', 'multas', 'encargos', 'frete', 'impostoSeletivo', 'outrosTributos', 'demaisImportancias', 'cosip', 'ipi', 'descontoIncondicional', 'pis', 'pisImportacao', 'cofins', 'cofinsImportacao', 'icms', 'iss'];

    /** @var int */
    private $anoFatoGerador;

    public function __construct(int $anoFatoGerador = 2026)
    {
        if ($anoFatoGerador <= 0) {
            throw new ValidacaoException('O ano do fato gerador deve ser positivo.', 'VAL-012', 'anoFatoGerador');
        }
        $this->anoFatoGerador = $anoFatoGerador;
    }

    public function getAnoFatoGerador(): int
    {
        return $this->anoFatoGerador;
    }

    public static function fromArray(array $dados)
    {
        $objeto = parent::fromArray($dados);
        $objeto->anoFatoGerador = (int) (isset($dados['anoFatoGerador']) ? $dados['anoFatoGerador'] : 0);
        return $objeto;
    }
}
