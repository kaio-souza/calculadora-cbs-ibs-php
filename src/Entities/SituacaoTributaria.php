<?php

namespace CalculadoraCbsIbs\Entities;

/**
 * CST - Código de Situação Tributária (tabela SITUACAO_TRIBUTARIA).
 */
final class SituacaoTributaria
{
    /** @var int */
    private $id;
    /** @var string */
    private $cst;
    /** @var string */
    private $descricao;
    /** @var bool */
    private $exigeGrupoIbsCbs;
    /** @var bool */
    private $exigeGrupoReducao;
    /** @var bool */
    private $exigeGrupoDiferimento;
    /** @var bool */
    private $exigeGrupoMonofasia;
    /** @var Vigencia */
    private $vigencia;

    public static function fromRow(array $r): self
    {
        $s = new self();
        $s->id = (int) $r['SITR_ID'];
        $s->cst = (string) $r['SITR_CD'];
        $s->descricao = (string) $r['SITR_DESCRICAO'];
        $s->exigeGrupoIbsCbs = (bool) $r['SITR_IND_GIBSCBS'];
        $s->exigeGrupoReducao = (bool) $r['SITR_IND_GRED'];
        $s->exigeGrupoDiferimento = (bool) $r['SITR_IND_GDIF'];
        $s->exigeGrupoMonofasia = (bool) $r['SITR_IND_GIBSCBSMONO'];
        $s->vigencia = new Vigencia($r['SITR_INICIO_VIGENCIA'], $r['SITR_FIM_VIGENCIA']);
        return $s;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getCst(): string
    {
        return $this->cst;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    public function exigeGrupoIbsCbs(): bool
    {
        return $this->exigeGrupoIbsCbs;
    }

    public function exigeGrupoReducao(): bool
    {
        return $this->exigeGrupoReducao;
    }

    public function exigeGrupoDiferimento(): bool
    {
        return $this->exigeGrupoDiferimento;
    }

    public function exigeGrupoMonofasia(): bool
    {
        return $this->exigeGrupoMonofasia;
    }

    public function getVigencia(): Vigencia
    {
        return $this->vigencia;
    }
}
