<?php

namespace CalculadoraCbsIbs\Responses\RegimeRegular;

use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Grupo de redução de alíquota (gRed): percentual de redução e alíquota efetiva, em %.
 */
final class GrupoReducao extends Serializavel
{
    /** @var Decimal */
    private $percentualReducao;
    /** @var Decimal */
    private $aliquotaEfetiva;

    public function __construct(Decimal $percentualReducao, Decimal $aliquotaEfetiva)
    {
        $this->percentualReducao = $percentualReducao;
        $this->aliquotaEfetiva = $aliquotaEfetiva;
    }

    /** pRedAliq */
    public function getPercentualReducao(): Decimal
    {
        return $this->percentualReducao;
    }

    /** pAliqEfet */
    public function getAliquotaEfetiva(): Decimal
    {
        return $this->aliquotaEfetiva;
    }

    /** @internal ajuste de compra governamental */
    public function comValores(Decimal $percentualReducao, Decimal $aliquotaEfetiva): self
    {
        return new self($percentualReducao, $aliquotaEfetiva);
    }

    public function toArray(): array
    {
        return [
            'pRedAliq' => self::aliquota($this->percentualReducao),
            'pAliqEfet' => self::aliquota($this->aliquotaEfetiva),
        ];
    }
}
