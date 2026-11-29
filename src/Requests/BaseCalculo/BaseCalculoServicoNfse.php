<?php

namespace CalculadoraCbsIbs\Requests\BaseCalculo;

use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Base de cálculo simplificada de serviço na NFS-e (POST /calculadora/nfse/base-calculo):
 * valorServico - descontoIncondicional - vCalcReeRepRes - vCalcDedRedIBSCBS - iss - pis - cofins.
 */
final class BaseCalculoServicoNfse extends ConjuntoValores
{
    const NAO_INTEGRAM = ['descontoIncondicional', 'vCalcReeRepRes', 'vCalcDedRedIBSCBS', 'pis', 'cofins', 'iss'];
    const CAMPOS = ['valorServico', 'descontoIncondicional', 'vCalcReeRepRes', 'vCalcDedRedIBSCBS', 'iss', 'pis', 'cofins'];

    /** @var int */
    private $anoFatoGerador;

    /**
     * @param Decimal|string|int|float $valorServico
     */
    public function __construct(int $anoFatoGerador = 2026, $valorServico = null)
    {
        $this->anoFatoGerador = $anoFatoGerador;
        if ($valorServico !== null) {
            $this->definir('valorServico', $valorServico);
        }
    }

    public function getAnoFatoGerador(): int
    {
        return $this->anoFatoGerador;
    }

    public function getValorServico(): Decimal
    {
        $valor = $this->obter('valorServico');
        if ($valor === null || !$valor->isPositive()) {
            throw new ValidacaoException('O valor do serviço é obrigatório e deve ser maior que zero.', 'VAL-012', 'valorServico');
        }
        return $valor;
    }

    public static function fromArray(array $dados)
    {
        $objeto = parent::fromArray($dados);
        $objeto->anoFatoGerador = (int) (isset($dados['anoFatoGerador']) ? $dados['anoFatoGerador'] : 0);
        return $objeto;
    }
}
