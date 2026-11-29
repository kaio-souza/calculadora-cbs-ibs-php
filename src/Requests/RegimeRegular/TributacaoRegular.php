<?php

namespace CalculadoraCbsIbs\Requests\RegimeRegular;

use CalculadoraCbsIbs\Helpers\Validador;

/**
 * CST/cClassTrib da tributação regular, exigido em cenários de
 * desoneração/suspensão (grupo gTribRegular).
 */
final class TributacaoRegular
{
    /** @var string */
    private $cst;
    /** @var string */
    private $cClassTrib;

    public function __construct(string $cst, string $cClassTrib)
    {
        $this->cst = Validador::codigo($cst, 'tributacaoRegular.cst', 3);
        $this->cClassTrib = Validador::codigo($cClassTrib, 'tributacaoRegular.cClassTrib', 6);
    }

    public function getCst(): string
    {
        return $this->cst;
    }

    public function getCClassTrib(): string
    {
        return $this->cClassTrib;
    }
}
