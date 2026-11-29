<?php

namespace CalculadoraCbsIbs\Responses\RegimeRegular;

use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Grupo IBSCBS do item (CST, cClassTrib e gIBSCBS).
 */
final class IbsCbsCalculado extends Serializavel
{
    /** @var string */
    private $cst;
    /** @var string */
    private $cClassTrib;
    /** @var Decimal|null */
    private $baseCalculo;
    /** @var TributoCalculado|null */
    private $cbs;
    /** @var TributoCalculado|null */
    private $ibsUf;
    /** @var TributoCalculado|null */
    private $ibsMun;
    /** @var TributacaoRegularCalculada|null */
    private $tributacaoRegular;
    /** @var CompraGovernamentalCalculada|null */
    private $compraGovernamental;
    /** @var array<string, string> ['cbs' => ..., 'ibsUF' => ..., 'ibsMun' => ...] */
    private $memoriaCalculo = [];

    public function __construct(
        string $cst,
        string $cClassTrib,
        ?Decimal $baseCalculo = null,
        ?TributoCalculado $cbs = null,
        ?TributoCalculado $ibsUf = null,
        ?TributoCalculado $ibsMun = null,
        ?TributacaoRegularCalculada $tributacaoRegular = null,
        ?CompraGovernamentalCalculada $compraGovernamental = null
    ) {
        $this->cst = $cst;
        $this->cClassTrib = $cClassTrib;
        $this->baseCalculo = $baseCalculo;
        $this->cbs = $cbs;
        $this->ibsUf = $ibsUf;
        $this->ibsMun = $ibsMun;
        $this->tributacaoRegular = $tributacaoRegular;
        $this->compraGovernamental = $compraGovernamental;
    }

    public function getCst(): string
    {
        return $this->cst;
    }

    public function getCClassTrib(): string
    {
        return $this->cClassTrib;
    }

    /** vBC @return Decimal|null */
    public function getBaseCalculo()
    {
        return $this->baseCalculo;
    }

    /** @return TributoCalculado|null */
    public function getCbs()
    {
        return $this->cbs;
    }

    /** @return TributoCalculado|null */
    public function getIbsUf()
    {
        return $this->ibsUf;
    }

    /** @return TributoCalculado|null */
    public function getIbsMun()
    {
        return $this->ibsMun;
    }

    /** vIBS = vIBSUF + vIBSMun */
    public function getValorIbs(): Decimal
    {
        $total = Decimal::zero();
        if ($this->ibsUf) {
            $total = $total->add($this->ibsUf->getValor());
        }
        if ($this->ibsMun) {
            $total = $total->add($this->ibsMun->getValor());
        }
        return $total;
    }

    public function getValorCbs(): Decimal
    {
        return $this->cbs ? $this->cbs->getValor() : Decimal::zero();
    }

    /** @return TributacaoRegularCalculada|null */
    public function getTributacaoRegular()
    {
        return $this->tributacaoRegular;
    }

    /** @return CompraGovernamentalCalculada|null */
    public function getCompraGovernamental()
    {
        return $this->compraGovernamental;
    }

    /** @internal */
    public function setMemoriaCalculo(array $memoria)
    {
        $this->memoriaCalculo = $memoria;
    }

    /** Memória de cálculo por tributo: ['cbs' => ..., 'ibsUF' => ..., 'ibsMun' => ...]. */
    public function getMemoriaCalculo(): array
    {
        return $this->memoriaCalculo;
    }

    /** Indica se há o grupo gIBSCBS (CSTs sem o grupo retornam apenas CST/cClassTrib). */
    public function possuiGrupoIbsCbs(): bool
    {
        return $this->cbs !== null || $this->ibsUf !== null || $this->ibsMun !== null;
    }

    public function toArray(): array
    {
        $grupo = null;
        if ($this->possuiGrupoIbsCbs()) {
            $grupo = self::semNulos([
                'vBC' => self::moeda($this->baseCalculo),
                'gIBSUF' => $this->ibsUf ? $this->ibsUf->toArray() : null,
                'gIBSMun' => $this->ibsMun ? $this->ibsMun->toArray() : null,
                'vIBS' => self::moeda($this->getValorIbs()),
                'gCBS' => $this->cbs ? $this->cbs->toArray() : null,
                'gTribRegular' => $this->tributacaoRegular ? $this->tributacaoRegular->toArray() : null,
                'gTribCompraGov' => $this->compraGovernamental ? $this->compraGovernamental->toArray() : null,
            ]);
        }
        return self::semNulos([
            'CST' => $this->cst,
            'cClassTrib' => $this->cClassTrib,
            'gIBSCBS' => $grupo,
            'memoriaCalculo' => $this->memoriaCalculo,
        ]);
    }
}
