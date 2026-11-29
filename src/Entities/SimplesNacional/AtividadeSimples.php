<?php

namespace CalculadoraCbsIbs\Entities\SimplesNacional;

use CalculadoraCbsIbs\Entities\Vigencia;

/**
 * cAtivSN - atividade do Simples Nacional (ATIVIDADE_SIMPLES_NACIONAL).
 */
final class AtividadeSimples
{
    /** @var int */
    private $id;
    /** @var string */
    private $codigo;
    /** @var string */
    private $descricao;
    /** @var string|null */
    private $anexoSemFatorR;
    /** @var string|null */
    private $anexoComFatorR;
    /** @var string */
    private $rotulo;
    /** @var string */
    private $rotuloCurto;
    /** @var int */
    private $ordem;
    /** @var bool */
    private $naoTributavel;
    /** @var bool */
    private $issNoSimples;
    /** @var bool */
    private $admiteBeneficioMunicipal;
    /** @var Vigencia */
    private $vigencia;

    public static function fromRow(array $r): self
    {
        $a = new self();
        $a->id = (int) $r['ATSN_ID'];
        $a->codigo = (string) $r['ATSN_CATIVSN'];
        $a->descricao = (string) $r['ATSN_DESCRICAO'];
        $a->anexoSemFatorR = $r['ATSN_ANEXO_SEM_FATOR_R'];
        $a->anexoComFatorR = $r['ATSN_ANEXO_COM_FATOR_R'];
        $a->rotulo = (string) $r['ATSN_ROTULO'];
        $a->rotuloCurto = (string) $r['ATSN_ROTULO_CURTO'];
        $a->ordem = (int) $r['ATSN_ORDEM'];
        $a->naoTributavel = (bool) $r['ATSN_IN_NAO_TRIBUTAVEL'];
        $a->issNoSimples = (bool) $r['ATSN_IN_ISS_NO_SIMPLES'];
        $a->admiteBeneficioMunicipal = (bool) $r['ATSN_IN_ADMITE_BENEFICIO_MUNICIPAL'];
        $a->vigencia = new Vigencia($r['ATSN_INICIO_VIGENCIA'], $r['ATSN_FIM_VIGENCIA']);
        return $a;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getCodigo(): string
    {
        return $this->codigo;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    /** @return string|null */
    public function getAnexoSemFatorR()
    {
        return $this->anexoSemFatorR;
    }

    /** @return string|null */
    public function getAnexoComFatorR()
    {
        return $this->anexoComFatorR;
    }

    public function getRotulo(): string
    {
        return $this->rotulo;
    }

    public function getRotuloCurto(): string
    {
        return $this->rotuloCurto;
    }

    public function getOrdem(): int
    {
        return $this->ordem;
    }

    public function isNaoTributavel(): bool
    {
        return $this->naoTributavel;
    }

    public function isIssNoSimples(): bool
    {
        return $this->issNoSimples;
    }

    /** Admite benefício municipal do ISS (tpBM)? Só subitens 7.02/7.05 (atividades 12 e 13). */
    public function admiteBeneficioMunicipal(): bool
    {
        return $this->admiteBeneficioMunicipal;
    }

    public function getVigencia(): Vigencia
    {
        return $this->vigencia;
    }
}
