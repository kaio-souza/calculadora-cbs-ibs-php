<?php

namespace CalculadoraCbsIbs\Responses\RegimeRegular;

use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Grupo de diferimento (gDif).
 */
final class GrupoDiferimento extends Serializavel
{
    /** @var Decimal em % */
    private $percentual;
    /** @var Decimal */
    private $valor;

    public function __construct(Decimal $percentual, Decimal $valor)
    {
        $this->percentual = $percentual;
        $this->valor = $valor;
    }

    /** pDif */
    public function getPercentual(): Decimal
    {
        return $this->percentual;
    }

    /** vDif */
    public function getValor(): Decimal
    {
        return $this->valor;
    }

    public function toArray(): array
    {
        return [
            'pDif' => self::aliquota($this->percentual),
            'vDif' => self::moeda($this->valor),
        ];
    }
}
