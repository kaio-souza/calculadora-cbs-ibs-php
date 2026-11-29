<?php

namespace CalculadoraCbsIbs\Requests\BaseCalculo;

use CalculadoraCbsIbs\Exceptions\ValidacaoException;

/**
 * Entrada da base de cálculo do Imposto Seletivo sobre mercadorias.
 */
final class BaseCalculoIsMercadorias extends ConjuntoValores
{
    const INTEGRAM = ['valorBem', 'ajusteAcrescimos', 'juros', 'multas', 'encargos', 'freteCobrado', 'outrosTributos', 'demaisImportancias'];
    const NAO_INTEGRAM = ['cosip', 'ipi', 'descontoIncondicional', 'bonificacao', 'devolucaoVendas', 'icms', 'iss'];
    const CAMPOS = ['valorBem', 'ajusteAcrescimos', 'juros', 'multas', 'encargos', 'freteCobrado', 'outrosTributos', 'demaisImportancias', 'cosip', 'ipi', 'descontoIncondicional', 'bonificacao', 'devolucaoVendas', 'icms', 'iss'];

    /** @var int */
    private $anoFatoGerador;

    public function __construct(int $anoFatoGerador = 2027)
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
