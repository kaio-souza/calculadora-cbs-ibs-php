<?php

namespace CalculadoraCbsIbs\Services;

use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Arredondamento as A;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Requests\BaseCalculo\BaseCalculoCibs;
use CalculadoraCbsIbs\Requests\BaseCalculo\BaseCalculoIsMercadorias;
use CalculadoraCbsIbs\Requests\BaseCalculo\BaseCalculoNfse;
use CalculadoraCbsIbs\Requests\BaseCalculo\ComponentesBaseCalculo;
use CalculadoraCbsIbs\Responses\BaseCalculo\ResultadoBaseCalculo;

/**
 * Bases de cálculo (BaseCalculoUnificadaService, BaseCalculoUnificadaNfseService
 * e BaseCalculoService do regime regular).
 */
class BaseCalculoService
{
    const ANO_INICIO_CBS_IBS = 2026;
    const ANO_INICIO_IS = 2027;
    const ANO_EXTINCAO_PIS_COFINS = 2027;
    const ANO_EXTINCAO_ICMS_ISS = 2033;

    /**
     * Base unificada de NF-e (55) / NFC-e (65) a partir dos componentes.
     *
     * @param string|null $natureza ComponentesBaseCalculo::BEM ou ::SERVICO
     * @param bool $arredondar publica com 2 casas (o cálculo do item usa o valor exato)
     */
    public function unificada(ComponentesBaseCalculo $componentes, int $ano, ?string $natureza, ?int $tpDoc, bool $arredondar = true): ResultadoBaseCalculo
    {
        if ($tpDoc !== 55 && $tpDoc !== 65) {
            throw new ValidacaoException('Tipo de documento deve ser 55 (NF-e) ou 65 (NFC-e).', 'REG-024', 'tpDoc');
        }
        $somas = ['RG' => Decimal::zero(), 'IS' => Decimal::zero(), 'SN' => Decimal::zero()];
        $avisos = [];
        foreach (ComponentesBaseCalculo::ELEMENTOS as $campo => $regra) {
            list($operacao, $bases, $naturezaExclusiva, $anoInicio, $anoFim, $modelos) = $regra;
            $valor = $componentes->obter($campo);
            $anoValido = $ano >= $anoInicio && $ano <= $anoFim;
            $naturezaValida = $naturezaExclusiva === null || $naturezaExclusiva === $natureza;
            $modeloValido = in_array($tpDoc, $modelos, true);
            if (!($anoValido && $naturezaValida && $modeloValido)) {
                if ($valor !== null && !$valor->isZero()) {
                    if (!$anoValido) {
                        $avisos[] = "Campo {$campo} não compõe as bases para o ano {$ano} (vigência {$anoInicio}–{$anoFim}) e foi ignorado no cálculo";
                    } elseif (!$naturezaValida) {
                        $avisos[] = "Campo {$campo} não compõe as bases para a natureza " . ($natureza ?: 'null') . " (aplicável apenas a {$naturezaExclusiva}) e foi ignorado no cálculo";
                    } else {
                        $avisos[] = "Campo {$campo} não compõe as bases para o documento modelo {$tpDoc} e foi ignorado no cálculo";
                    }
                }
                continue;
            }
            if ($valor === null || $valor->isZero()) {
                continue;
            }
            foreach ($bases as $base) {
                $somas[$base] = $operacao === ComponentesBaseCalculo::SOMA ? $somas[$base]->add($valor) : $somas[$base]->sub($valor);
            }
        }
        $f = function (Decimal $v) use ($arredondar) {
            return $arredondar ? A::valorFiscal($v) : $v;
        };
        return new ResultadoBaseCalculo($f($somas['RG']), $f($somas['IS']), $f($somas['SN']), $avisos);
    }

    /** Base de CBS/IBS (art. 12 da LC 214/2025). */
    public function cibs(BaseCalculoCibs $entrada): Decimal
    {
        $ano = $entrada->getAnoFatoGerador();
        if ($ano < self::ANO_INICIO_CBS_IBS) {
            throw new ValidacaoException('Para CBS/IBS, o ano do fato gerador deve ser ' . self::ANO_INICIO_CBS_IBS . ' ou superior', 'REG-024', 'anoFatoGerador');
        }
        $this->validarExtintos($entrada, ['PIS' => 'pis', 'PIS Importação' => 'pisImportacao', 'COFINS' => 'cofins', 'COFINS Importação' => 'cofinsImportacao'], $ano, self::ANO_EXTINCAO_PIS_COFINS);
        $this->validarExtintos($entrada, ['ICMS' => 'icms', 'ISS' => 'iss'], $ano, self::ANO_EXTINCAO_ICMS_ISS);
        return $this->integrarMenosNaoIntegrar($entrada, BaseCalculoCibs::INTEGRAM, BaseCalculoCibs::NAO_INTEGRAM);
    }

    /** Base do Imposto Seletivo sobre mercadorias. */
    public function impostoSeletivoMercadorias(BaseCalculoIsMercadorias $entrada): Decimal
    {
        $ano = $entrada->getAnoFatoGerador();
        if ($ano < self::ANO_INICIO_IS) {
            throw new ValidacaoException('Para IS, o ano do fato gerador deve ser ' . self::ANO_INICIO_IS . ' ou superior', 'REG-024', 'anoFatoGerador');
        }
        $this->validarExtintos($entrada, ['ICMS' => 'icms', 'ISS' => 'iss'], $ano, self::ANO_EXTINCAO_ICMS_ISS);
        return $this->integrarMenosNaoIntegrar($entrada, BaseCalculoIsMercadorias::INTEGRAM, BaseCalculoIsMercadorias::NAO_INTEGRAM);
    }

    private function validarExtintos($entrada, array $campos, int $ano, int $anoExtincao)
    {
        if ($ano < $anoExtincao) {
            return;
        }
        $informados = [];
        foreach ($campos as $nome => $campo) {
            if (!$entrada->obterOuZero($campo)->isZero()) {
                $informados[] = $nome;
            }
        }
        sort($informados);
        if ($informados) {
            throw new ValidacaoException("Os seguintes campos não podem ser informados a partir de {$anoExtincao}: " . implode(', ', $informados), 'REG-024');
        }
    }

    private function integrarMenosNaoIntegrar($entrada, array $integram, array $naoIntegram): Decimal
    {
        $base = Decimal::zero();
        foreach ($integram as $campo) {
            $base = $base->add($entrada->obterOuZero($campo));
        }
        foreach ($naoIntegram as $campo) {
            $base = $base->sub($entrada->obterOuZero($campo));
        }
        if ($base->isNegative()) {
            throw new ValidacaoException('Base de cálculo não pode ser negativa. A soma dos valores que não integram a base é maior que a soma dos valores que integram a base.', 'REG-024');
        }
        return $base;
    }

    /** Base unificada da NFS-e (baseRG e baseSN). */
    public function nfse(BaseCalculoNfse $entrada): ResultadoBaseCalculo
    {
        $avisos = [];
        $erros = [];
        $op = $entrada->getOpSimpNac();
        $reg = $entrada->getRegApIBSCBSSN();
        $situacao = $entrada->getSituacao();
        $locacao = $situacao === BaseCalculoNfse::SITUACAO_LOCACAO;
        $optante = $op === BaseCalculoNfse::OPTANTE_ME_EPP || $op === BaseCalculoNfse::OPTANTE_PENDENTE;
        $documentos = $entrada->getDocumentos();

        if ($locacao && $entrada->getLocacao() === null) {
            throw new ValidacaoException('Campo locacao obrigatório quando situacao é locacao9903', 'REG-024', 'locacao');
        }
        if ($optante && $reg === null) {
            $erros[] = ['codigo' => 'EXXX-REGAP', 'mensagem' => 'Campo regApIBSCBSSN obrigatório para optante do Simples Nacional'];
        }
        if ($op === BaseCalculoNfse::NAO_OPTANTE && $reg !== null) {
            $erros[] = ['codigo' => 'EXXX-REGAP', 'mensagem' => 'Campo regApIBSCBSSN proibido para não optante do Simples Nacional'];
        }
        if (($op === BaseCalculoNfse::MEI || $op === BaseCalculoNfse::OPTANTE_ME_EPP) && $locacao) {
            $erros[] = ['codigo' => 'EXXX-LOC-SN', 'mensagem' => 'Locação de imóveis incompatível com optante do Simples Nacional'];
        }
        $validos = [];
        foreach ($documentos as $doc) {
            list($tipo, , $descricao) = $doc;
            if (!isset(BaseCalculoNfse::TIPOS_AJUSTE[$tipo])) {
                $avisos[] = "Tipo de ajuste '{$tipo}' desconhecido: documento ignorado";
                continue;
            }
            if (BaseCalculoNfse::TIPOS_AJUSTE[$tipo][2] && ($descricao === null || trim($descricao) === '')) {
                $erros[] = ['codigo' => 'LEIAUTE-XTP', 'mensagem' => 'Campo xTpAjusteBC obrigatório para tipo de ajuste 199'];
                continue;
            }
            $validos[] = $doc;
        }
        if ($op === BaseCalculoNfse::MEI) {
            $avisos[] = 'E1302: Operação MEI: bases de cálculo não aplicáveis';
            if ($documentos) {
                $erros[] = ['codigo' => 'E0436', 'mensagem' => 'Documentos de ajuste não são permitidos para MEI'];
            }
            return new ResultadoBaseCalculo(null, null, null, $avisos, $erros);
        }
        $ajusteIbsCbs = Decimal::zero();
        $ajusteParceiro = Decimal::zero();
        if (!$locacao) {
            foreach ($validos as $doc) {
                if (BaseCalculoNfse::TIPOS_AJUSTE[$doc[0]][0]) {
                    $ajusteIbsCbs = $ajusteIbsCbs->add($doc[1]);
                }
                if (BaseCalculoNfse::TIPOS_AJUSTE[$doc[0]][1]) {
                    $ajusteParceiro = $ajusteParceiro->add($doc[1]);
                }
            }
        }
        $vServ = $entrada->getVServ();
        if ($ajusteIbsCbs->isPositive() && $ajusteIbsCbs->compareTo($vServ) >= 0) {
            $erros[] = ['codigo' => 'E1534', 'mensagem' => 'Soma dos ajustes (' . A::formatarMoeda($ajusteIbsCbs) . ') excede ou iguala o valor do serviço (' . A::formatarMoeda($vServ) . ')'];
        }
        if ($locacao && $documentos) {
            $avisos[] = 'Documentos de ajuste ignorados em contexto de locação de imóveis';
        }
        if (!$locacao && $entrada->getLocacao() !== null) {
            $avisos[] = 'Grupo locacao ignorado fora de contexto de locação de imóveis';
        }
        $ano = $entrada->getAnoFatoGerador();
        $pisCofins = $ano < self::ANO_EXTINCAO_PIS_COFINS ? $entrada->getVPIS()->add($entrada->getVCOFINS()) : Decimal::zero();

        // base RG
        if ($locacao) {
            $l = $entrada->getLocacao();
            $fator = A::percentualParaFracao($l['pCopropriedade']);
            $baseRG = $fator->mul($l['vTotOper'])->sub($fator->mul($l['vDescIncondTot']))->sub($fator->mul($l['somaAjustesLocImoveis']))->sub($pisCofins);
        } else {
            $iss = $ano < self::ANO_EXTINCAO_ICMS_ISS ? $entrada->getVISSQN() : Decimal::zero();
            $baseRG = $vServ->sub($entrada->getVDescIncond())->sub($ajusteIbsCbs)->sub($iss)->sub($pisCofins);
        }

        // base SN
        $baseSN = null;
        if ($optante && $reg !== null) {
            if ($locacao) {
                $l = $entrada->getLocacao();
                $fator = A::percentualParaFracao($l['pCopropriedade']);
                $baseSN = $fator->mul($l['vTotOper'])->sub($fator->mul($l['vDescIncondTot']));
            } else {
                $baseSN = $vServ->sub($entrada->getVDescIncond());
            }
            $baseSN = $baseSN->sub($ajusteIbsCbs);
            if ($situacao === BaseCalculoNfse::SITUACAO_SALAO_PARCEIRO && $reg !== BaseCalculoNfse::AMBOS_REGULARES) {
                $baseSN = $baseSN->sub($ajusteParceiro);
            }
        }
        if ($op === BaseCalculoNfse::OPTANTE_PENDENTE) {
            $avisos[] = 'Optante pendente: cálculo realizado com ressalva';
        }
        $baseRG = A::valorFiscal($baseRG);
        $baseSN = A::valorFiscal($baseSN);
        if ($baseRG->isNegative()) {
            $erros[] = ['codigo' => 'BASE-NEGATIVA', 'mensagem' => 'Base de cálculo RG negativa: ' . A::formatarMoeda($baseRG)];
        }
        if ($baseSN !== null && $baseSN->isNegative()) {
            $erros[] = ['codigo' => 'BASE-NEGATIVA', 'mensagem' => 'Base de cálculo SN negativa: ' . A::formatarMoeda($baseSN)];
        }
        return new ResultadoBaseCalculo($baseRG, null, $baseSN, $avisos, $erros);
    }
}
