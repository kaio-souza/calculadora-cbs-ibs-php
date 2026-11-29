<?php

namespace CalculadoraCbsIbs\Responses\RegimeRegular;

use CalculadoraCbsIbs\Enums\Tributo;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Grupo de tributação em compras governamentais (gTribCompraGov).
 */
final class CompraGovernamentalCalculada extends Serializavel
{
    /** @var array<int, array{0: Decimal, 1: Decimal}> tributo => [alíquota %, valor] */
    private $valores;

    public function __construct()
    {
        $zero = Decimal::zero();
        $this->valores = [
            Tributo::CBS => [$zero, $zero],
            Tributo::IBS_UF => [$zero, $zero],
            Tributo::IBS_MUN => [$zero, $zero],
        ];
    }

    /** @internal */
    public function definir(int $tributo, Decimal $aliquota, Decimal $valor): self
    {
        $this->valores[$tributo] = [$aliquota, $valor];
        return $this;
    }

    public function getAliquota(int $tributo): Decimal
    {
        return $this->valores[$tributo][0];
    }

    public function getValor(int $tributo): Decimal
    {
        return $this->valores[$tributo][1];
    }

    /** @internal */
    public function zerar()
    {
        $this->__construct();
    }

    public function toArray(): array
    {
        return [
            'pAliqIBSUF' => self::aliquota($this->getAliquota(Tributo::IBS_UF)),
            'vTribIBSUF' => self::moeda($this->getValor(Tributo::IBS_UF)),
            'pAliqIBSMun' => self::aliquota($this->getAliquota(Tributo::IBS_MUN)),
            'vTribIBSMun' => self::moeda($this->getValor(Tributo::IBS_MUN)),
            'pAliqCBS' => self::aliquota($this->getAliquota(Tributo::CBS)),
            'vTribCBS' => self::moeda($this->getValor(Tributo::CBS)),
        ];
    }
}
