<?php

namespace CalculadoraCbsIbs\Responses\RegimeRegular;

use CalculadoraCbsIbs\Enums\Tributo;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Grupo de tributação regular (gTribRegular): o cálculo "como se não houvesse"
 * a desoneração/suspensão, informado em paralelo.
 */
final class TributacaoRegularCalculada extends Serializavel
{
    /** @var string */
    private $cst;
    /** @var string */
    private $cClassTrib;
    /** @var array<int, array{0: Decimal, 1: Decimal}> tributo => [alíquota efetiva %, valor] */
    private $valores = [];

    public function __construct(string $cst, string $cClassTrib)
    {
        $this->cst = $cst;
        $this->cClassTrib = $cClassTrib;
    }

    /** @internal */
    public function definir(int $tributo, Decimal $aliquotaEfetiva, Decimal $valor)
    {
        $this->valores[$tributo] = [$aliquotaEfetiva, $valor];
    }

    public function getCst(): string
    {
        return $this->cst;
    }

    public function getCClassTrib(): string
    {
        return $this->cClassTrib;
    }

    /** @return Decimal|null alíquota efetiva (%) da tributação regular */
    public function getAliquotaEfetiva(int $tributo)
    {
        return isset($this->valores[$tributo]) ? $this->valores[$tributo][0] : null;
    }

    /** @return Decimal|null */
    public function getValor(int $tributo)
    {
        return isset($this->valores[$tributo]) ? $this->valores[$tributo][1] : null;
    }

    public function toArray(): array
    {
        return self::semNulos([
            'CSTReg' => $this->cst,
            'cClassTribReg' => $this->cClassTrib,
            'pAliqEfetRegIBSUF' => self::aliquota($this->getAliquotaEfetiva(Tributo::IBS_UF)),
            'vTribRegIBSUF' => self::moeda($this->getValor(Tributo::IBS_UF)),
            'pAliqEfetRegIBSMun' => self::aliquota($this->getAliquotaEfetiva(Tributo::IBS_MUN)),
            'vTribRegIBSMun' => self::moeda($this->getValor(Tributo::IBS_MUN)),
            'pAliqEfetRegCBS' => self::aliquota($this->getAliquotaEfetiva(Tributo::CBS)),
            'vTribRegCBS' => self::moeda($this->getValor(Tributo::CBS)),
        ]);
    }
}
