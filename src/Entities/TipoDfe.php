<?php

namespace CalculadoraCbsIbs\Entities;

/**
 * Tipo de documento fiscal eletrônico (tabela TIPO_DFE).
 */
final class TipoDfe
{
    /** @var int */
    private $id;
    /** @var string */
    private $sigla;
    /** @var string */
    private $descricao;
    /** @var int modelo do documento (55, 65, 91...) */
    private $tipo;
    /** @var bool */
    private $permiteNcmZero;
    /** @var bool */
    private $possuiTratamentoCalculadora;
    /** @var Vigencia */
    private $vigencia;

    public static function fromRow(array $r): self
    {
        $t = new self();
        $t->id = (int) $r['TPDF_ID'];
        $t->sigla = (string) $r['TPDF_SIGLA'];
        $t->descricao = trim((string) $r['TPDF_DESCRICAO']);
        $t->tipo = (int) $r['TPDF_TIPO'];
        $t->permiteNcmZero = (bool) $r['TPDF_B_PERMITE_NCM_ZERO'];
        $t->possuiTratamentoCalculadora = (bool) $r['TPDF_B_POSSUI_TRATAMENTO_CALCULADORA'];
        $t->vigencia = new Vigencia($r['TPDF_INICIO_VIGENCIA'], $r['TPDF_FIM_VIGENCIA']);
        return $t;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getSigla(): string
    {
        return $this->sigla;
    }

    /** Sigla normalizada (sem espaços, hífens e sublinhados, maiúscula): "NFSE", "CTEOS"... */
    public function getSiglaNormalizada(): string
    {
        return strtoupper(str_replace([' ', '-', '_'], '', $this->sigla));
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    public function getTipo(): int
    {
        return $this->tipo;
    }

    public function permiteNcmZero(): bool
    {
        return $this->permiteNcmZero;
    }

    public function possuiTratamentoCalculadora(): bool
    {
        return $this->possuiTratamentoCalculadora;
    }

    public function getVigencia(): Vigencia
    {
        return $this->vigencia;
    }
}
