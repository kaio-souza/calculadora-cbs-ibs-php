<?php

namespace CalculadoraCbsIbs\Responses\RegimeRegular;

use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Resultado do Imposto Seletivo do item (grupo IS).
 */
final class ImpostoSeletivoCalculado extends Serializavel
{
    /** @var string */
    private $cst;
    /** @var string */
    private $cClassTrib;
    /** @var Decimal */
    private $baseCalculo;
    /** @var Decimal|null % */
    private $aliquotaAdValorem;
    /** @var Decimal|null R$ por unidade */
    private $aliquotaAdRem;
    /** @var string|null */
    private $unidade;
    /** @var Decimal|null */
    private $quantidade;
    /** @var Decimal */
    private $valor;
    /** @var string|null */
    private $memoriaCalculo;

    public function __construct(string $cst, string $cClassTrib, Decimal $baseCalculo, Decimal $valor, ?Decimal $aliquotaAdValorem = null, ?Decimal $aliquotaAdRem = null, ?Decimal $quantidade = null, ?string $unidade = null)
    {
        $this->cst = $cst;
        $this->cClassTrib = $cClassTrib;
        $this->baseCalculo = $baseCalculo;
        $this->valor = $valor;
        $this->aliquotaAdValorem = $aliquotaAdValorem;
        $this->aliquotaAdRem = $aliquotaAdRem;
        $this->quantidade = $quantidade;
        $this->unidade = $unidade;
    }

    public function getCst(): string
    {
        return $this->cst;
    }

    public function getCClassTrib(): string
    {
        return $this->cClassTrib;
    }

    /** vBCIS */
    public function getBaseCalculo(): Decimal
    {
        return $this->baseCalculo;
    }

    /** pIS @return Decimal|null */
    public function getAliquotaAdValorem()
    {
        return $this->aliquotaAdValorem;
    }

    /** adRemIS @return Decimal|null */
    public function getAliquotaAdRem()
    {
        return $this->aliquotaAdRem;
    }

    /** @return Decimal|null */
    public function getQuantidade()
    {
        return $this->quantidade;
    }

    /** @return string|null */
    public function getUnidade()
    {
        return $this->unidade;
    }

    /** vIS */
    public function getValor(): Decimal
    {
        return $this->valor;
    }

    /** @return string|null */
    public function getMemoriaCalculo()
    {
        return $this->memoriaCalculo;
    }

    /** @internal */
    public function setMemoriaCalculo(?string $memoria)
    {
        $this->memoriaCalculo = $memoria;
    }

    public function toArray(): array
    {
        return self::semNulos([
            'CSTIS' => $this->cst,
            'cClassTribIS' => $this->cClassTrib,
            'vBCIS' => self::moeda($this->baseCalculo),
            'pIS' => self::aliquota($this->aliquotaAdValorem),
            'pISEspec' => self::aliquota($this->aliquotaAdRem), // depreciado no leiaute; mantido por compatibilidade
            'adRemIS' => self::aliquota($this->aliquotaAdRem),
            'uTrib' => $this->unidade,
            'qTrib' => self::quantidade($this->quantidade),
            'vIS' => self::moeda($this->valor),
            'memoriaCalculo' => $this->memoriaCalculo,
        ]);
    }
}
