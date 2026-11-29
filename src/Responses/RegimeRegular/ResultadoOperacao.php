<?php

namespace CalculadoraCbsIbs\Responses\RegimeRegular;

use CalculadoraCbsIbs\Enums\Tributo;
use CalculadoraCbsIbs\Exceptions\CalculadoraException;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Resultado da operação no regime regular, com itens e totais (somente itens calculados).
 */
final class ResultadoOperacao extends Serializavel
{
    /** @var string */
    private $id;
    /** @var string */
    private $versao;
    /** @var string */
    private $data;
    /** @var ResultadoItem[] */
    private $itens;
    /** @var CalculadoraException[] erros globais da operação */
    private $erros;
    /** @var array|null ['tpEnteGov' => ..., 'pRedutor' => ..., 'tpOperGov' => ...] */
    private $compraGovernamental;

    /**
     * @param ResultadoItem[] $itens
     * @param CalculadoraException[] $erros
     */
    public function __construct(string $id, string $versao, string $data, array $itens, array $erros = [])
    {
        $this->id = $id;
        $this->versao = $versao;
        $this->data = $data;
        $this->itens = $itens;
        $this->erros = $erros;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getData(): string
    {
        return $this->data;
    }

    /** @return ResultadoItem[] */
    public function getItens(): array
    {
        return $this->itens;
    }

    /** @return ResultadoItem|null */
    public function getItem(int $numero)
    {
        foreach ($this->itens as $item) {
            if ($item->getNumero() === $numero) {
                return $item;
            }
        }
        return null;
    }

    /** @internal */
    public function definirCompraGovernamental(int $tpEnteGov, Decimal $pRedutor, ?int $tpOperGov)
    {
        $this->compraGovernamental = array_filter([
            'tpEnteGov' => (string) $tpEnteGov,
            'pRedutor' => self::aliquota($pRedutor),
            'tpOperGov' => $tpOperGov === null ? null : (string) $tpOperGov,
        ], function ($v) {
            return $v !== null;
        });
    }

    private function possuiImpostoSeletivo(): bool
    {
        foreach ($this->itens as $item) {
            if ($item->isCalculado() && $item->getImpostoSeletivo() !== null) {
                return true;
            }
        }
        return false;
    }

    /** @return CalculadoraException[] */
    public function getErros(): array
    {
        return $this->erros;
    }

    /** Há erro global ou algum item não calculado? */
    public function possuiErros(): bool
    {
        if ($this->erros) {
            return true;
        }
        foreach ($this->itens as $item) {
            if (!$item->isCalculado()) {
                return true;
            }
        }
        return false;
    }

    /** Soma da base de cálculo IBS/CBS (vBCIBSCBS). */
    public function getTotalBaseCalculo(): Decimal
    {
        return $this->somar(function (ResultadoItem $i) {
            return $i->getIbsCbs() ? $i->getIbsCbs()->getBaseCalculo() : null;
        });
    }

    public function getTotalCbs(): Decimal
    {
        return $this->somarTributo(Tributo::CBS);
    }

    public function getTotalIbsUf(): Decimal
    {
        return $this->somarTributo(Tributo::IBS_UF);
    }

    public function getTotalIbsMun(): Decimal
    {
        return $this->somarTributo(Tributo::IBS_MUN);
    }

    public function getTotalIbs(): Decimal
    {
        return $this->getTotalIbsUf()->add($this->getTotalIbsMun());
    }

    public function getTotalImpostoSeletivo(): Decimal
    {
        return $this->somar(function (ResultadoItem $i) {
            return $i->getImpostoSeletivo() ? $i->getImpostoSeletivo()->getValor() : null;
        });
    }

    /** Total diferido de um tributo. */
    public function getTotalDiferido(int $tributo): Decimal
    {
        return $this->somar(function (ResultadoItem $i) use ($tributo) {
            $t = self::tributo($i, $tributo);
            return $t && $t->getDiferimento() ? $t->getDiferimento()->getValor() : null;
        });
    }

    private function somarTributo(int $tributo): Decimal
    {
        return $this->somar(function (ResultadoItem $i) use ($tributo) {
            $t = self::tributo($i, $tributo);
            return $t ? $t->getValor() : null;
        });
    }

    /** @return TributoCalculado|null */
    private static function tributo(ResultadoItem $item, int $tributo)
    {
        $grupo = $item->getIbsCbs();
        if ($grupo === null) {
            return null;
        }
        switch ($tributo) {
            case Tributo::CBS:
                return $grupo->getCbs();
            case Tributo::IBS_UF:
                return $grupo->getIbsUf();
            default:
                return $grupo->getIbsMun();
        }
    }

    private function somar(callable $extrator): Decimal
    {
        $total = Decimal::zero();
        foreach ($this->itens as $item) {
            if (!$item->isCalculado()) {
                continue;
            }
            $valor = $extrator($item);
            if ($valor !== null) {
                $total = $total->add($valor);
            }
        }
        return $total;
    }

    public function toArray(): array
    {
        return self::semNulos([
            'id' => $this->id,
            'versao' => $this->versao,
            'dhFatoGerador' => $this->data,
            'oper' => $this->compraGovernamental ? ['gCompraGov' => $this->compraGovernamental] : null,
            'objetos' => array_map(function (ResultadoItem $i) {
                return $i->toArray();
            }, $this->itens),
            'total' => [
                'tribCalc' => self::semNulos([
                    'ISTot' => $this->possuiImpostoSeletivo() ? ['vIS' => self::moeda($this->getTotalImpostoSeletivo())] : null,
                    'IBSCBSTot' => [
                        'vBCIBSCBS' => self::moeda($this->getTotalBaseCalculo()),
                        'gIBS' => [
                            'gIBSUF' => ['vDif' => self::moeda($this->getTotalDiferido(Tributo::IBS_UF)), 'vDevTrib' => '0.00', 'vIBSUF' => self::moeda($this->getTotalIbsUf())],
                            'gIBSMun' => ['vDif' => self::moeda($this->getTotalDiferido(Tributo::IBS_MUN)), 'vDevTrib' => '0.00', 'vIBSMun' => self::moeda($this->getTotalIbsMun())],
                            'vIBS' => self::moeda($this->getTotalIbs()),
                            'vCredPres' => '0.00',
                            'vCredPresCondSus' => '0.00',
                        ],
                        'gCBS' => ['vDif' => self::moeda($this->getTotalDiferido(Tributo::CBS)), 'vDevTrib' => '0.00', 'vCBS' => self::moeda($this->getTotalCbs()), 'vCredPres' => '0.00', 'vCredPresCondSus' => '0.00'],
                        'gMono' => ['vIBSMono' => '0.00', 'vCBSMono' => '0.00', 'vIBSMonoReten' => '0.00', 'vCBSMonoReten' => '0.00', 'vIBSMonoRet' => '0.00', 'vCBSMonoRet' => '0.00'],
                    ],
                ]),
            ],
            'erros' => array_map(function (CalculadoraException $e) {
                return $e->toArray();
            }, $this->erros),
        ]);
    }
}
