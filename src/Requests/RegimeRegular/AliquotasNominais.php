<?php

namespace CalculadoraCbsIbs\Requests\RegimeRegular;

use CalculadoraCbsIbs\Enums\Tributo;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Alíquotas nominais informadas pelo contribuinte (em pontos percentuais).
 * Proibidas antes de 2027; obrigatórias (CBS, IBS UF e IBS Mun) a partir de 2027
 * quando o CST exige o grupo IBS/CBS.
 */
final class AliquotasNominais
{
    /** @var Decimal|null */
    private $cbs;
    /** @var Decimal|null */
    private $ibsEstadual;
    /** @var Decimal|null */
    private $ibsMunicipal;
    /** @var Decimal|null */
    private $impostoSeletivoAdValorem;
    /** @var Decimal|null */
    private $impostoSeletivoAdRem;

    /**
     * @param Decimal|string|int|float|null $cbs
     * @param Decimal|string|int|float|null $ibsEstadual
     * @param Decimal|string|int|float|null $ibsMunicipal
     */
    public function __construct($cbs = null, $ibsEstadual = null, $ibsMunicipal = null)
    {
        $this->cbs = Validador::decimal($cbs, 'aliquotasNominais.cbs', false, 3);
        $this->ibsEstadual = Validador::decimal($ibsEstadual, 'aliquotasNominais.ibsEstadual', false, 3);
        $this->ibsMunicipal = Validador::decimal($ibsMunicipal, 'aliquotasNominais.ibsMunicipal', false, 3);
    }

    /**
     * Alíquotas do Imposto Seletivo (ad valorem em %, ad rem em R$ por unidade).
     *
     * @param Decimal|string|int|float|null $adValorem
     * @param Decimal|string|int|float|null $adRem
     */
    public function setImpostoSeletivo($adValorem = null, $adRem = null): self
    {
        $this->impostoSeletivoAdValorem = Validador::decimal($adValorem, 'aliquotasNominais.impostoSeletivo.adValorem', false, 3);
        $this->impostoSeletivoAdRem = Validador::decimal($adRem, 'aliquotasNominais.impostoSeletivo.adRem', false, 13);
        return $this;
    }

    /** @return Decimal|null */
    public function getCbs()
    {
        return $this->cbs;
    }

    /** @return Decimal|null */
    public function getIbsEstadual()
    {
        return $this->ibsEstadual;
    }

    /** @return Decimal|null */
    public function getIbsMunicipal()
    {
        return $this->ibsMunicipal;
    }

    /** @return Decimal|null */
    public function getImpostoSeletivoAdValorem()
    {
        return $this->impostoSeletivoAdValorem;
    }

    /** @return Decimal|null */
    public function getImpostoSeletivoAdRem()
    {
        return $this->impostoSeletivoAdRem;
    }

    /** @return Decimal|null */
    public function doTributo(int $tributo)
    {
        switch ($tributo) {
            case Tributo::CBS:
                return $this->cbs;
            case Tributo::IBS_UF:
                return $this->ibsEstadual;
            case Tributo::IBS_MUN:
                return $this->ibsMunicipal;
        }
        return null;
    }

    public function informouAlguma(): bool
    {
        return $this->cbs !== null || $this->ibsEstadual !== null || $this->ibsMunicipal !== null
            || $this->impostoSeletivoAdValorem !== null || $this->impostoSeletivoAdRem !== null;
    }

    public function informouCbsIbsCompletas(): bool
    {
        return $this->cbs !== null && $this->ibsEstadual !== null && $this->ibsMunicipal !== null;
    }

    public function informouImpostoSeletivo(): bool
    {
        return $this->impostoSeletivoAdValorem !== null || $this->impostoSeletivoAdRem !== null;
    }

    public static function fromArray(array $d): self
    {
        $a = new self(
            isset($d['cbs']) ? $d['cbs'] : null,
            isset($d['ibsEstadual']) ? $d['ibsEstadual'] : null,
            isset($d['ibsMunicipal']) ? $d['ibsMunicipal'] : null
        );
        if (isset($d['impostoSeletivo']) && is_array($d['impostoSeletivo'])) {
            $is = $d['impostoSeletivo'];
            $a->setImpostoSeletivo(
                isset($is['adValorem']) ? $is['adValorem'] : null,
                isset($is['adRem']) ? $is['adRem'] : null
            );
        }
        return $a;
    }
}
