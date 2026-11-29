<?php

namespace CalculadoraCbsIbs\Responses\RegimeRegular;

use CalculadoraCbsIbs\Enums\Tributo;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Resultado de um tributo (CBS, IBS UF ou IBS Municipal) do item.
 */
final class TributoCalculado extends Serializavel
{
    const CAMPOS = [
        Tributo::CBS => ['pCBS', 'vCBS'],
        Tributo::IBS_UF => ['pIBSUF', 'vIBSUF'],
        Tributo::IBS_MUN => ['pIBSMun', 'vIBSMun'],
    ];

    /** @var int */
    private $tributo;
    /** @var Decimal alíquota em % */
    private $aliquota;
    /** @var Decimal */
    private $baseCalculo;
    /** @var Decimal */
    private $valorCalculado;
    /** @var Decimal */
    private $valor;
    /** @var GrupoReducao|null */
    private $reducao;
    /** @var GrupoDiferimento|null */
    private $diferimento;
    /** @var string|null */
    private $memoriaCalculo;

    /** @internal dados intermediários usados na consolidação (compra gov./tributação regular) */
    public $interno = [];

    public function __construct(int $tributo, Decimal $aliquota, Decimal $baseCalculo, Decimal $valorCalculado, Decimal $valor)
    {
        $this->tributo = $tributo;
        $this->aliquota = $aliquota;
        $this->baseCalculo = $baseCalculo;
        $this->valorCalculado = $valorCalculado;
        $this->valor = $valor;
    }

    /** Tributo::CBS, Tributo::IBS_UF ou Tributo::IBS_MUN */
    public function getTributo(): int
    {
        return $this->tributo;
    }

    /** Alíquota nominal em % (pCBS / pIBSUF / pIBSMun). */
    public function getAliquota(): Decimal
    {
        return $this->aliquota;
    }

    public function getBaseCalculo(): Decimal
    {
        return $this->baseCalculo;
    }

    /** Tributo calculado antes de diferimento. */
    public function getValorCalculado(): Decimal
    {
        return $this->valorCalculado;
    }

    /** Valor devido (vCBS / vIBSUF / vIBSMun). */
    public function getValor(): Decimal
    {
        return $this->valor;
    }

    /** @return GrupoReducao|null */
    public function getReducao()
    {
        return $this->reducao;
    }

    /** @return GrupoDiferimento|null */
    public function getDiferimento()
    {
        return $this->diferimento;
    }

    /** @return string|null */
    public function getMemoriaCalculo()
    {
        return $this->memoriaCalculo;
    }

    /** @internal */
    public function setValor(Decimal $valor)
    {
        $this->valor = $valor;
    }

    /** @internal */
    public function setReducao(?GrupoReducao $reducao = null)
    {
        $this->reducao = $reducao;
    }

    /** @internal */
    public function setDiferimento(?GrupoDiferimento $diferimento = null)
    {
        $this->diferimento = $diferimento;
    }

    /** @internal */
    public function setMemoriaCalculo(?string $memoria = null)
    {
        $this->memoriaCalculo = $memoria;
    }

    public function toArray(): array
    {
        list($campoAliquota, $campoValor) = self::CAMPOS[$this->tributo];
        return self::semNulos([
            $campoAliquota => self::aliquota($this->aliquota),
            'gDif' => $this->diferimento ? $this->diferimento->toArray() : null,
            'gRed' => $this->reducao ? $this->reducao->toArray() : null,
            $campoValor => self::moeda($this->valor),
        ]);
    }
}
