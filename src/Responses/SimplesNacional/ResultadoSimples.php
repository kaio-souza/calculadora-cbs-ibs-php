<?php

namespace CalculadoraCbsIbs\Responses\SimplesNacional;

use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Resultado da operação do Simples Nacional, com totais (TotalSimplesDomain).
 */
final class ResultadoSimples extends Serializavel
{
    /** @var string */
    private $data;
    /** @var int */
    private $tpDoc;
    /** @var int|null */
    private $crt;
    /** @var int|null */
    private $tpRegimeIBSCBS;
    /** @var int|null */
    private $tpEnteGov;
    /** @var ResultadoItemSimples[] */
    private $itens;
    /** @var int|null */
    private $opSimpNac;
    /** @var int|null */
    private $regApIBSCBSSN;
    /** @var int|null */
    private $regApTribSN;
    /** @var string|null código do regime de apuração resolvido (SN_PLENO, PENDENTE...) */
    private $regime;
    /** @var array|null resolução das alíquotas (não assistido): fatorR, indSublimite, itens, avisos */
    private $resolucao;

    /**
     * @param ResultadoItemSimples[] $itens
     */
    public function __construct(string $data, int $tpDoc, ?int $crt, ?int $tpRegimeIBSCBS, ?int $tpEnteGov, array $itens)
    {
        $this->data = $data;
        $this->tpDoc = $tpDoc;
        $this->crt = $crt;
        $this->tpRegimeIBSCBS = $tpRegimeIBSCBS;
        $this->tpEnteGov = $tpEnteGov;
        usort($itens, function (ResultadoItemSimples $a, ResultadoItemSimples $b) {
            return $a->getNumero() <=> $b->getNumero();
        });
        $this->itens = $itens;
    }

    /**
     * @internal
     * @param ResolucaoAliquotaItem[] $itens
     */
    public function definirRegimeNfse(?int $opSimpNac, ?int $regApIBSCBSSN, ?int $regApTribSN)
    {
        $this->opSimpNac = $opSimpNac;
        $this->regApIBSCBSSN = $regApIBSCBSSN;
        $this->regApTribSN = $regApTribSN;
    }

    /** @internal */
    public function definirResolucao(?string $regime, ?bool $fatorR, ?bool $indSublimite, array $itens, array $avisos)
    {
        $this->regime = $regime;
        if ($indSublimite !== null) {
            $this->resolucao = ['fatorR' => $fatorR, 'indSublimite' => $indSublimite, 'itens' => $itens, 'avisos' => $avisos];
        }
    }

    /** @return string|null */
    public function getRegime()
    {
        return $this->regime;
    }

    /** Escolha do par de alíquotas de cada item (cálculo não assistido). @return ResolucaoAliquotaItem[] */
    public function getResolucaoItens(): array
    {
        return $this->resolucao ? $this->resolucao['itens'] : [];
    }

    /** @return string[] */
    public function getAvisos(): array
    {
        return $this->resolucao ? $this->resolucao['avisos'] : [];
    }

    /** @return ResultadoItemSimples[] */
    public function getItens(): array
    {
        return $this->itens;
    }

    /** @return ResultadoItemSimples|null */
    public function getItem(int $numero)
    {
        foreach ($this->itens as $item) {
            if ($item->getNumero() === $numero) {
                return $item;
            }
        }
        return null;
    }

    /** Algum item com inconsistência, não implementado ou falha? (NAO_CALCULADO não é erro) */
    public function possuiErros(): bool
    {
        foreach ($this->itens as $item) {
            if ($item->getErros()) {
                return true;
            }
        }
        return false;
    }

    /** vRBSNtot: soma da receita bruta (itens CALCULADO e NAO_CALCULADO). @return Decimal|null */
    public function getTotalReceitaBruta()
    {
        return $this->somar('getReceitaBruta');
    }

    /** @return Decimal|null */
    public function getTotalBaseCalculo()
    {
        return $this->somar('getBaseCalculo');
    }

    /** @return Decimal|null */
    public function getTotalIbs()
    {
        return $this->somar('getValorIbs');
    }

    /** @return Decimal|null */
    public function getTotalIbsPendenteSuspenso()
    {
        return $this->somar('getValorIbsPendenteSuspenso');
    }

    /** @return Decimal|null */
    public function getTotalCbs()
    {
        return $this->somar('getValorCbs');
    }

    /** @return Decimal|null */
    public function getTotalCbsPendenteSuspenso()
    {
        return $this->somar('getValorCbsPendenteSuspenso');
    }

    /** @return Decimal|null */
    public function getTotalImpostoSeletivo()
    {
        return $this->somar('getImpostoSeletivo');
    }

    /** IBS + CBS devidos + IS. @return Decimal|null */
    public function getTotalTributos()
    {
        $partes = array_filter([$this->getTotalIbs(), $this->getTotalCbs(), $this->getTotalImpostoSeletivo()]);
        if (!$partes) {
            return null;
        }
        $total = Decimal::zero();
        foreach ($partes as $p) {
            $total = $total->add($p);
        }
        return $total;
    }

    /** Soma o getter entre os itens que têm tribCalc; nulo se nenhum item tem o valor. */
    private function somar(string $getter)
    {
        $total = null;
        foreach ($this->itens as $item) {
            $tributos = $item->getTributos();
            if ($tributos === null) {
                continue;
            }
            $valor = $tributos->$getter();
            if ($valor !== null) {
                $total = $total === null ? $valor : $total->add($valor);
            }
        }
        return $total;
    }

    public function toArray(): array
    {
        $comTributos = array_filter($this->itens, function (ResultadoItemSimples $i) {
            return $i->getTributos() !== null;
        });
        return self::semNulos([
            'oper' => self::semNulos([
                'data' => $this->data,
                'tpDoc' => (string) $this->tpDoc,
                'CRT' => $this->crt === null ? null : (string) $this->crt,
                'tpRegimeIBSCBS' => $this->tpRegimeIBSCBS === null ? null : (string) $this->tpRegimeIBSCBS,
                'tpEnteGov' => $this->tpEnteGov === null ? null : (string) $this->tpEnteGov,
                'opSimpNac' => $this->opSimpNac === null ? null : (string) $this->opSimpNac,
                'regApIBSCBSSN' => $this->regApIBSCBSSN === null ? null : (string) $this->regApIBSCBSSN,
                'regApTribSN' => $this->regApTribSN === null ? null : (string) $this->regApTribSN,
                'regimeApuracao' => $this->regime,
            ]),
            'resolucaoAliquotas' => $this->resolucao === null ? null : [
                'fatorR' => $this->resolucao['fatorR'],
                'indSublimite' => $this->resolucao['indSublimite'],
                'itens' => array_map(function (ResolucaoAliquotaItem $i) {
                    return $i->toArray();
                }, $this->resolucao['itens']),
                'avisos' => $this->resolucao['avisos'],
            ],
            'objetos' => array_map(function (ResultadoItemSimples $i) {
                return $i->toArray();
            }, $this->itens),
            'total' => $comTributos ? self::semNulos([
                'vRBSNtot' => self::moeda($this->getTotalReceitaBruta()),
                'vBC' => self::moeda($this->getTotalBaseCalculo()),
                'vIBSSNtot' => self::moeda($this->getTotalIbs()),
                'vIBSSNtotPendSusp' => self::moeda($this->getTotalIbsPendenteSuspenso()),
                'vCBSSNtot' => self::moeda($this->getTotalCbs()),
                'vCBSSNtotPendSusp' => self::moeda($this->getTotalCbsPendenteSuspenso()),
                'totalIs' => self::moeda($this->getTotalImpostoSeletivo()),
                'totalTributos' => self::moeda($this->getTotalTributos()),
            ]) : null,
        ]);
    }
}
