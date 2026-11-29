<?php

namespace CalculadoraCbsIbs\Entities\SimplesNacional;

use CalculadoraCbsIbs\Entities\Vigencia;
use CalculadoraCbsIbs\Helpers\Decimal;

/**
 * tpRBSN - efeito do tipo de receita bruta (TIPO_RECEITA_BRUTA_SIMPLES_NACIONAL).
 */
final class TipoReceitaBruta
{
    /** @var int */
    private $id;
    /** @var int */
    private $codigo;
    /** @var string */
    private $descricao;
    /** @var bool */
    private $compoeReceita;
    /** @var bool */
    private $impostoSeletivoCompoeReceita;
    /** @var Decimal 1.0, 0.5 ou 0.0 */
    private $fatorReceita;
    /** @var bool */
    private $pendenteSuspenso;
    /** @var bool */
    private $exigeAliquota;
    /** @var bool */
    private $vedadoNaoTributavel;
    /** @var string|null */
    private $vocabularioRegime;
    /** @var Vigencia */
    private $vigencia;

    public static function fromRow(array $r): self
    {
        $t = new self();
        $t->id = (int) $r['TRBS_ID'];
        $t->codigo = (int) $r['TRBS_CD'];
        $t->descricao = (string) $r['TRBS_DESCRICAO'];
        $t->compoeReceita = (bool) $r['TRBS_IN_COMPOE_RECEITA'];
        $t->impostoSeletivoCompoeReceita = (bool) $r['TRBS_IN_IS_COMPOE_RECEITA'];
        $t->fatorReceita = Decimal::of((string) $r['TRBS_FATOR_RECEITA']);
        $t->pendenteSuspenso = (bool) $r['TRBS_IN_PENDENTE_SUSPENSO'];
        $t->exigeAliquota = (bool) $r['TRBS_IN_EXIGE_ALIQUOTA'];
        $t->vedadoNaoTributavel = (bool) $r['TRBS_IN_VEDADO_NAO_TRIBUTAVEL'];
        $t->vocabularioRegime = $r['TRBS_VOCABULARIO_REGIME'];
        $t->vigencia = new Vigencia($r['TRBS_INICIO_VIGENCIA'], $r['TRBS_FIM_VIGENCIA']);
        return $t;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getCodigo(): int
    {
        return $this->codigo;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    public function compoeReceita(): bool
    {
        return $this->compoeReceita;
    }

    public function impostoSeletivoCompoeReceita(): bool
    {
        return $this->impostoSeletivoCompoeReceita;
    }

    public function getFatorReceita(): Decimal
    {
        return $this->fatorReceita;
    }

    public function isPendenteSuspenso(): bool
    {
        return $this->pendenteSuspenso;
    }

    public function exigeAliquota(): bool
    {
        return $this->exigeAliquota;
    }

    public function isVedadoNaoTributavel(): bool
    {
        return $this->vedadoNaoTributavel;
    }

    /** @return string|null */
    public function getVocabularioRegime()
    {
        return $this->vocabularioRegime;
    }

    public function getVigencia(): Vigencia
    {
        return $this->vigencia;
    }
}
