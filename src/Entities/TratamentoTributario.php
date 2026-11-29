<?php

namespace CalculadoraCbsIbs\Entities;

/**
 * Tratamento tributário (tabela TRATAMENTO_TRIBUTARIO): as fórmulas do cálculo
 * ficam parametrizadas como expressões aritméticas.
 */
final class TratamentoTributario
{
    /** @var int */
    private $id;
    /** @var string */
    private $descricao;
    /** @var string|null */
    private $expressaoAliquota;
    /** @var string|null */
    private $expressaoAliquotaEfetiva;
    /** @var string */
    private $expressaoBaseCalculo;
    /** @var string */
    private $expressaoTributoCalculado;
    /** @var string|null */
    private $expressaoTributoDevido;
    /** @var string|null */
    private $expressaoPercentualDiferimento;
    /** @var string|null */
    private $expressaoValorDiferimento;
    /** @var bool */
    private $incompativelComSuspensao;
    /** @var bool */
    private $exigeGrupoDesoneracao;
    /** @var bool */
    private $possuiPercentualReducao;
    /** @var bool */
    private $possuiAjuste;
    /** @var bool */
    private $possuiRedutor;
    /** @var bool */
    private $possuiMonofasia;
    /** @var Vigencia */
    private $vigencia;

    public static function fromRow(array $r): self
    {
        $t = new self();
        $t->id = (int) $r['TRTR_ID'];
        $t->descricao = (string) $r['TRTR_DESCRICAO'];
        $t->expressaoAliquota = self::texto($r['TRTR_EXPRESSAO_ALIQUOTA']);
        $t->expressaoAliquotaEfetiva = self::texto($r['TRTR_EXPRESSAO_ALIQUOTA_EFETIVA']);
        $t->expressaoBaseCalculo = (string) $r['TRTR_EXPRESSAO_BASE_CALCULO'];
        $t->expressaoTributoCalculado = (string) $r['TRTR_EXPRESSAO_TRIBUTO_CALCULADO'];
        $t->expressaoTributoDevido = self::texto($r['TRTR_EXPRESSAO_TRIBUTO_DEVIDO']);
        $t->expressaoPercentualDiferimento = self::texto($r['TRTR_EXPRESSAO_PERCENTUAL_DIFERIMENTO']);
        $t->expressaoValorDiferimento = self::texto($r['TRTR_EXPRESSAO_VALOR_DIFERIMENTO']);
        $t->incompativelComSuspensao = (bool) $r['TRTR_IN_INCOMPATIVEL_COM_SUSPENSAO'];
        $t->exigeGrupoDesoneracao = (bool) $r['TRTR_IN_EXIGE_GRUPO_DESONERACAO'];
        $t->possuiPercentualReducao = (bool) $r['TRTR_IN_POSSUI_PERCENTUAL_REDUCAO'];
        $t->possuiAjuste = (bool) $r['TRTR_IN_POSSUI_AJUSTE'];
        $t->possuiRedutor = (bool) $r['TRTR_IN_POSSUI_REDUTOR'];
        $t->possuiMonofasia = (bool) $r['TRTR_IN_POSSUI_MONOFASIA'];
        $t->vigencia = new Vigencia($r['TRTR_INICIO_VIGENCIA'], $r['TRTR_FIM_VIGENCIA']);
        return $t;
    }

    /** @return string|null */
    private static function texto($valor)
    {
        return $valor === null || trim((string) $valor) === '' ? null : (string) $valor;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    /** @return string|null */
    public function getExpressaoAliquota()
    {
        return $this->expressaoAliquota;
    }

    /** @return string|null */
    public function getExpressaoAliquotaEfetiva()
    {
        return $this->expressaoAliquotaEfetiva;
    }

    public function getExpressaoBaseCalculo(): string
    {
        return $this->expressaoBaseCalculo;
    }

    public function getExpressaoTributoCalculado(): string
    {
        return $this->expressaoTributoCalculado;
    }

    /** @return string|null */
    public function getExpressaoTributoDevido()
    {
        return $this->expressaoTributoDevido;
    }

    /** @return string|null */
    public function getExpressaoPercentualDiferimento()
    {
        return $this->expressaoPercentualDiferimento;
    }

    /** @return string|null */
    public function getExpressaoValorDiferimento()
    {
        return $this->expressaoValorDiferimento;
    }

    public function isIncompativelComSuspensao(): bool
    {
        return $this->incompativelComSuspensao;
    }

    public function exigeGrupoDesoneracao(): bool
    {
        return $this->exigeGrupoDesoneracao;
    }

    public function possuiPercentualReducao(): bool
    {
        return $this->possuiPercentualReducao;
    }

    /** Tratamentos com ajuste ainda não são implementados pela calculadora oficial. */
    public function possuiAjuste(): bool
    {
        return $this->possuiAjuste;
    }

    public function possuiRedutor(): bool
    {
        return $this->possuiRedutor;
    }

    public function possuiMonofasia(): bool
    {
        return $this->possuiMonofasia;
    }

    public function getVigencia(): Vigencia
    {
        return $this->vigencia;
    }
}
