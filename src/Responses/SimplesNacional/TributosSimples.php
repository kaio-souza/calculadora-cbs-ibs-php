<?php

namespace CalculadoraCbsIbs\Responses\SimplesNacional;

use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Tributos do item no Simples Nacional (tribCalc).
 * Campos de IBS ficam nulos quando o regime não gera IBS (CRT=2).
 */
final class TributosSimples extends Serializavel
{
    /** @var Decimal */
    private $receitaBruta;
    /** @var int */
    private $tpRBSN;
    /** @var string */
    private $tpRBSNDescricao;
    /** @var Decimal|null */
    private $baseCalculo;
    /** @var Decimal|null */
    private $pIBSSN;
    /** @var Decimal|null */
    private $vIBSSN;
    /** @var Decimal|null */
    private $vIBSPendSusp;
    /** @var Decimal|null */
    private $pCBSSN;
    /** @var Decimal|null */
    private $vCBSSN;
    /** @var Decimal|null */
    private $vCBSPendSusp;
    /** @var Decimal|null */
    private $impostoSeletivo;
    /** @var Decimal|null */
    private $totalItem;
    /** @var string|null */
    private $memoriaCalculoCbs;
    /** @var string|null */
    private $memoriaCalculoIbs;

    public function __construct(Decimal $receitaBruta, int $tpRBSN, string $tpRBSNDescricao)
    {
        $this->receitaBruta = $receitaBruta;
        $this->tpRBSN = $tpRBSN;
        $this->tpRBSNDescricao = $tpRBSNDescricao;
    }

    /** @internal */
    public function definirCalculo(
        Decimal $baseCalculo,
        ?Decimal $pCBSSN,
        Decimal $vCBSSN,
        Decimal $vCBSPendSusp,
        ?Decimal $pIBSSN,
        ?Decimal $vIBSSN,
        ?Decimal $vIBSPendSusp,
        ?Decimal $impostoSeletivo,
        Decimal $totalItem,
        ?string $memoriaCbs,
        ?string $memoriaIbs
    ) {
        $this->baseCalculo = $baseCalculo;
        $this->pCBSSN = $pCBSSN;
        $this->vCBSSN = $vCBSSN;
        $this->vCBSPendSusp = $vCBSPendSusp;
        $this->pIBSSN = $pIBSSN;
        $this->vIBSSN = $vIBSSN;
        $this->vIBSPendSusp = $vIBSPendSusp;
        $this->impostoSeletivo = $impostoSeletivo;
        $this->totalItem = $totalItem;
        $this->memoriaCalculoCbs = $memoriaCbs;
        $this->memoriaCalculoIbs = $memoriaIbs;
    }

    /** vRBSNitem - receita bruta do item */
    public function getReceitaBruta(): Decimal
    {
        return $this->receitaBruta;
    }

    public function getTpRBSN(): int
    {
        return $this->tpRBSN;
    }

    public function getTpRBSNDescricao(): string
    {
        return $this->tpRBSNDescricao;
    }

    /** vBC @return Decimal|null */
    public function getBaseCalculo()
    {
        return $this->baseCalculo;
    }

    /** @return Decimal|null */
    public function getAliquotaIbs()
    {
        return $this->pIBSSN;
    }

    /** vIBSSN @return Decimal|null */
    public function getValorIbs()
    {
        return $this->vIBSSN;
    }

    /** @return Decimal|null */
    public function getValorIbsPendenteSuspenso()
    {
        return $this->vIBSPendSusp;
    }

    /** @return Decimal|null */
    public function getAliquotaCbs()
    {
        return $this->pCBSSN;
    }

    /** vCBSSN @return Decimal|null */
    public function getValorCbs()
    {
        return $this->vCBSSN;
    }

    /** @return Decimal|null */
    public function getValorCbsPendenteSuspenso()
    {
        return $this->vCBSPendSusp;
    }

    /** @return Decimal|null */
    public function getImpostoSeletivo()
    {
        return $this->impostoSeletivo;
    }

    /** IBS + CBS devidos + IS repassado. @return Decimal|null */
    public function getTotalItem()
    {
        return $this->totalItem;
    }

    /** @return string|null */
    public function getMemoriaCalculoCbs()
    {
        return $this->memoriaCalculoCbs;
    }

    /** @return string|null */
    public function getMemoriaCalculoIbs()
    {
        return $this->memoriaCalculoIbs;
    }

    public function toArray(): array
    {
        return self::semNulos([
            'vRBSNitem' => self::moeda($this->receitaBruta),
            'tpRBSN' => $this->tpRBSN,
            'tpRBSNDescricao' => $this->tpRBSNDescricao,
            'vBC' => self::moeda($this->baseCalculo),
            'pIBSSN' => self::aliquota($this->pIBSSN),
            'vIBSSN' => self::moeda($this->vIBSSN),
            'vIBSPendSusp' => self::moeda($this->vIBSPendSusp),
            'pCBSSN' => self::aliquota($this->pCBSSN),
            'vCBSSN' => self::moeda($this->vCBSSN),
            'vCBSPendSusp' => self::moeda($this->vCBSPendSusp),
            'IS' => $this->impostoSeletivo === null ? null : ['valor' => self::moeda($this->impostoSeletivo)],
            'totalItem' => self::moeda($this->totalItem),
            'memoriaCalculo' => self::semNulos(['cbs' => $this->memoriaCalculoCbs, 'ibs' => $this->memoriaCalculoIbs]),
        ]);
    }
}
