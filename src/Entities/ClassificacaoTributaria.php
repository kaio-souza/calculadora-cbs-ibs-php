<?php

namespace CalculadoraCbsIbs\Entities;

/**
 * cClassTrib - Classificação Tributária (tabela CLASSIFICACAO_TRIBUTARIA).
 */
final class ClassificacaoTributaria
{
    const TIPO_ALIQUOTA_PADRAO = 'Padrão';
    const TIPO_ALIQUOTA_REFERENCIA = 'Uniforme nacional (referência)';
    const TIPO_ALIQUOTA_UNIFORME_SETORIAL = 'Uniforme setorial';
    const TIPO_ALIQUOTA_FIXA = 'Fixa';
    const TIPO_ALIQUOTA_SEM_ALIQUOTA = 'Sem alíquota';
    const TIPO_ALIQUOTA_COMBINADAS = 'Alíquotas Combinadas (Ad Valorem e Ad Rem)';

    /** @var int */
    private $id;
    /** @var string */
    private $codigo;
    /** @var string */
    private $descricao;
    /** @var string|null */
    private $memoriaCalculo;
    /** @var int */
    private $idSituacaoTributaria;
    /** @var string */
    private $tipoAliquota;
    /** @var string|null "NCM", "NBS", "NBS ou NCM"... */
    private $nomenclatura;
    /** @var int|null tipo de receita bruta do Simples Nacional */
    private $tpRBSN;
    /** @var bool */
    private $grupoMonofasiaPadrao;
    /** @var bool */
    private $grupoMonofasiaRetencao;
    /** @var bool */
    private $grupoMonofasiaRetido;
    /** @var bool */
    private $grupoMonofasiaDiferimento;
    /** @var bool */
    private $creditoPresumidoOperacao;
    /** @var Vigencia */
    private $vigencia;

    public static function fromRow(array $r): self
    {
        $c = new self();
        $c->id = (int) $r['CLTR_ID'];
        $c->codigo = (string) $r['CLTR_CD'];
        $c->descricao = (string) $r['CLTR_DESCRICAO'];
        $c->memoriaCalculo = $r['CLTR_MEMORIA_CALCULO'];
        $c->idSituacaoTributaria = (int) $r['CLTR_SITR_ID'];
        $c->tipoAliquota = (string) $r['CLTR_TIPO_ALIQUOTA'];
        $c->nomenclatura = $r['CLTR_NOMENCLATURA'];
        $c->tpRBSN = $r['CLTR_TPRBSN'] === null ? null : (int) $r['CLTR_TPRBSN'];
        $c->grupoMonofasiaPadrao = (bool) $r['CLTR_IND_GMONOPADRAO'];
        $c->grupoMonofasiaRetencao = (bool) $r['CLTR_IND_GMONORETEN'];
        $c->grupoMonofasiaRetido = (bool) $r['CLTR_IND_GMONORET'];
        $c->grupoMonofasiaDiferimento = (bool) $r['CLTR_IND_GMONODIF'];
        $c->creditoPresumidoOperacao = (bool) $r['CLTR_IND_GCREDPRESOPER'];
        $c->vigencia = new Vigencia($r['CLTR_INICIO_VIGENCIA'], $r['CLTR_FIM_VIGENCIA']);
        return $c;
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

    /** @return string|null modelo de memória de cálculo com marcadores [base_calculo], [aliquota_ad_valorem]... */
    public function getMemoriaCalculo()
    {
        return $this->memoriaCalculo;
    }

    public function getIdSituacaoTributaria(): int
    {
        return $this->idSituacaoTributaria;
    }

    public function getTipoAliquota(): string
    {
        return $this->tipoAliquota;
    }

    /** @return string|null */
    public function getNomenclatura()
    {
        return $this->nomenclatura;
    }

    /** @return int|null */
    public function getTpRBSN()
    {
        return $this->tpRBSN;
    }

    public function possuiMonofasia(): bool
    {
        return $this->grupoMonofasiaPadrao || $this->grupoMonofasiaRetencao
            || $this->grupoMonofasiaRetido || $this->grupoMonofasiaDiferimento;
    }

    public function possuiCreditoPresumidoOperacao(): bool
    {
        return $this->creditoPresumidoOperacao;
    }

    public function getVigencia(): Vigencia
    {
        return $this->vigencia;
    }
}
