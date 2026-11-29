<?php

namespace CalculadoraCbsIbs\Services;

use CalculadoraCbsIbs\Entities\SimplesNacional\AtividadeSimples;
use CalculadoraCbsIbs\Entities\SimplesNacional\RegimeApuracao;
use CalculadoraCbsIbs\Entities\SimplesNacional\TipoReceitaBruta;
use CalculadoraCbsIbs\Enums\EstadoItem;
use CalculadoraCbsIbs\Enums\RegimeSimplesNacional as R;
use CalculadoraCbsIbs\Exceptions\CalculoException;
use CalculadoraCbsIbs\Exceptions\NaoImplementadoException;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Arredondamento as A;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Repositories\BaseDados;
use CalculadoraCbsIbs\Requests\SimplesNacional\AliquotasEfetivas;
use CalculadoraCbsIbs\Requests\SimplesNacional\ItemSimples;
use CalculadoraCbsIbs\Requests\SimplesNacional\OperacaoSimples;
use CalculadoraCbsIbs\Requests\SimplesNacional\OperacaoSimplesNaoAssistida;
use CalculadoraCbsIbs\Responses\SimplesNacional\ResolucaoAliquotaItem;
use CalculadoraCbsIbs\Responses\SimplesNacional\ResultadoItemSimples;
use CalculadoraCbsIbs\Responses\SimplesNacional\ResultadoSimples;
use CalculadoraCbsIbs\Responses\SimplesNacional\TributosSimples;

/**
 * Cálculo de CBS e IBS no Simples Nacional (LC 214/2025, LC 123/2006, NT 2026.005).
 *
 * Porte de calculadora-rtc-simples-nacional: SimplesNacionalObservabilidadeService
 * (contrato clássico), CalculoSimplesUnificadoService/SimplesNacionalNaoAssistidoService
 * (contrato não assistido, com escolha do par de alíquotas - EscolhaParAliquotasService),
 * ProcessadorItemSimples, ValidacaoNomenclaturaAdapter e SimplesNacionalCalculoService.
 */
class CalculoSimplesNacionalService
{
    const MOTIVO_REGIME_SOMENTE_RECEITA = 'O optante apura o IBS e a CBS pelo regime regular, fora do Simples Nacional; o item leva ao Simples apenas a receita bruta.';
    const MOTIVO_CATIVSN_AUSENTE = 'O código de atividade do Simples Nacional (cAtivSN) não foi informado; sem ele o IBS e a CBS do item não são calculados (NT 2026.005, §5.3.3).';
    const MOTIVO_CATIVSN_DESCONHECIDO = "O código de atividade '%s' não existe ou não está vigente na data do fato gerador; o IBS e a CBS do item não são calculados.";
    const MOTIVO_CATIVSN_INADMISSIVEL = "A atividade '%s' não é admitida no tipo de documento %s (tpDoc %s); o IBS e a CBS do item não são calculados.";

    const VOCABULARIO_CRT = 'CRT';
    const VOCABULARIO_NFSE = 'NFSE';

    /** Tradução dos erros de nomenclatura do regime regular para o catálogo do Simples. */
    const NOMENCLATURA_REG_PARA_VSN = [
        'REG-001' => 'VSN-041', 'REG-002' => 'VSN-049', 'REG-003' => 'VSN-050', 'REG-015' => 'VSN-042',
        'REG-016' => 'VSN-043', 'REG-033' => 'VSN-044', 'REG-030' => 'VSN-045', 'REG-031' => 'VSN-046',
        'REG-011' => 'VSN-047', 'REG-012' => 'VSN-048',
    ];

    /** @var BaseDados */
    private $base;
    /** @var ValidacaoNomenclaturaService */
    private $nomenclatura;

    public function __construct(?BaseDados $base = null)
    {
        $this->base = $base ?: BaseDados::padrao();
        $this->nomenclatura = new ValidacaoNomenclaturaService($this->base);
    }

    // =================================================================== contrato clássico

    /**
     * Contrato clássico: alíquotas efetivas (pCBSSN/pIBSSN) informadas por item.
     */
    public function calcular(OperacaoSimples $operacao): ResultadoSimples
    {
        $data = $operacao->getData();
        if (!$operacao->getItens() && !$operacao->getItensRejeitados()) {
            throw new ValidacaoException('A lista de itens é obrigatória e não pode estar vazia.', 'VSN-011', 'itens');
        }
        $documento = $this->documento($operacao->getTpDoc(), $data);
        $crt = $operacao->getCrt();
        $regime = $this->base->regimeApuracaoSimples(self::VOCABULARIO_CRT, $crt, $crt === R::CRT_REGIME_NORMAL ? R::TP_REGIME_SIMPLES : null, null, null, $data);
        if ($regime === null) {
            throw new ValidacaoException("Não há parametrização de regime de apuração do Simples Nacional vigente para CRT={$crt} e tpRegimeIBSCBS={$operacao->getTpRegimeIBSCBS()} na data '{$data}'.", 'VSN-026', 'CRT');
        }
        $ctx = $this->contexto($data, $operacao->getTpDoc(), $regime, $operacao->getTpEnteGov(), $documento) + [
            'vocabularioTipoReceita' => null,
            'normalizarCAtivSN' => false,
            'admiteIS' => true,
            'casasAliquota' => null,
            'linha' => null,
        ];
        $resultados = [];
        foreach ($operacao->getItens() as $indice => $item) {
            $resultados[] = $this->processarItemSeguro($item, $indice, $ctx)[0];
        }
        foreach ($operacao->getItensRejeitados() as $rejeitado) {
            $resultados[] = $this->itemRejeitado($rejeitado, $data);
        }
        $resultado = new ResultadoSimples($data, $operacao->getTpDoc(), $crt, $operacao->getTpRegimeIBSCBS(), $operacao->getTpEnteGov(), $resultados);
        $resultado->definirResolucao($regime->getCodigo(), null, null, [], []);
        return $resultado;
    }

    // =================================================================== contrato não assistido

    /**
     * Contrato não assistido: a linha de alíquotas efetivas do contribuinte é
     * informada uma vez e o par de cada item é escolhido pela atividade,
     * fator "r", sublimite e situação do ISS. Aceita documentos com CRT e NFS-e.
     */
    public function calcularNaoAssistido(OperacaoSimplesNaoAssistida $operacao): ResultadoSimples
    {
        $data = $operacao->getData();
        if (!$operacao->getItens() && !$operacao->getItensRejeitados()) {
            throw new ValidacaoException('A lista de itens é obrigatória e não pode estar vazia.', 'VSN-011', 'itens');
        }
        $documento = $this->documento($operacao->getTpDoc(), $data);
        $vocabulario = $documento['vocabulario'];
        $this->validarRegimeNaoAssistido($operacao, $vocabulario);
        if ($documento['maximoItens'] !== null && count($operacao->getItens()) > $documento['maximoItens']) {
            $max = $documento['maximoItens'];
            throw new ValidacaoException("O documento {$operacao->getTpDoc()} admite " . ($max === 1 ? 'exatamente 1 item' : "no máximo {$max} itens") . ', recebidos ' . count($operacao->getItens()) . '.', 'VSN-034', 'itens');
        }

        $regime = $vocabulario === self::VOCABULARIO_NFSE
            ? $this->base->regimeApuracaoSimples($vocabulario, null, null, $operacao->getOpSimpNac(), $operacao->getRegApIBSCBSSN(), $data)
            : $this->base->regimeApuracaoSimples($vocabulario, $operacao->getCrt(), $operacao->getTpRegimeIBSCBS(), null, null, $data);
        if ($regime === null) {
            throw $this->erroForaDoEscopo($operacao, $vocabulario, $data);
        }

        $linha = null;
        $situacoes = [];
        if ($regime->calculaTributos()) {
            $linha = $operacao->getAliquotasEfetivas();
            if ($linha === null) {
                throw new ValidacaoException('A linha de alíquotas efetivas do contribuinte (aliquotasEfetivas) é obrigatória no cálculo não assistido quando o regime calcula tributos.', 'VSN-039', 'aliquotasEfetivas');
            }
            $situacoes = $this->base->situacoesIssParAliquotaSimples($data);
        }

        $avisos = [];
        if ($linha !== null && $regime->geraIbs() === $linha->isImpedimentoSublimite()) {
            $avisos[] = "Regime de apuração {$regime->getCodigo()} (" . $this->descreverRegime($operacao, $vocabulario) . ') diverge do indicador de impedimento por sublimite da linha de alíquotas (' . ($linha->isImpedimentoSublimite() ? 'true' : 'false') . ')';
        }
        if ($operacao->getRegApIBSCBSSN() === 2 && $operacao->getRegApTribSN() === 1) {
            $avisos[] = 'regApIBSCBSSN 2 (excesso de sublimite) com regApTribSN 1: incoerente — quem excede o sublimite tem o ISS fora do Simples Nacional';
        }

        $fatos = array_filter([
            'CRT' => $operacao->getCrt(),
            'regApIBSCBSSN' => $operacao->getRegApIBSCBSSN(),
            'regApTribSN' => $operacao->getRegApTribSN(),
        ], function ($v) {
            return $v !== null;
        });
        $ctx = $this->contexto($data, $operacao->getTpDoc(), $regime, $operacao->getTpEnteGov(), $documento) + [
            'vocabularioTipoReceita' => $vocabulario,
            'normalizarCAtivSN' => true,
            'admiteIS' => $documento['admiteIS'],
            'casasAliquota' => $documento['casasAliquota'],
            'vocabulario' => $vocabulario,
            'linha' => $linha,
            'situacoes' => $situacoes,
            'fatos' => $fatos,
        ];

        $resultados = [];
        $resolucoes = [];
        foreach ($operacao->getItens() as $indice => $item) {
            list($resultado, $resolucao) = $this->processarItemSeguro($item, $indice, $ctx);
            $resultados[] = $resultado;
            if ($resolucao !== null) {
                $resolucoes[] = $resolucao;
            }
        }
        foreach ($operacao->getItensRejeitados() as $rejeitado) {
            $resultados[] = $this->itemRejeitado($rejeitado, $data);
        }
        $resultado = new ResultadoSimples($data, $operacao->getTpDoc(), $operacao->getCrt(), $operacao->getTpRegimeIBSCBS(), $operacao->getTpEnteGov(), $resultados);
        $resultado->definirRegimeNfse($operacao->getOpSimpNac(), $operacao->getRegApIBSCBSSN(), $operacao->getRegApTribSN());
        $resultado->definirResolucao(
            $regime->getCodigo(),
            $linha ? $linha->getFatorR() : null,
            $linha ? $linha->isImpedimentoSublimite() : null,
            $resolucoes,
            $avisos
        );
        return $resultado;
    }

    private function validarRegimeNaoAssistido(OperacaoSimplesNaoAssistida $op, string $vocabulario)
    {
        if ($vocabulario === self::VOCABULARIO_NFSE) {
            foreach (['CRT' => $op->getCrt(), 'tpRegimeIBSCBS' => $op->getTpRegimeIBSCBS()] as $campo => $valor) {
                if ($valor !== null) {
                    throw new ValidacaoException("O campo {$campo} não pertence ao vocabulário de regime do NFS-e, recebido: '{$valor}'.", 'VSN-033', $campo);
                }
            }
            $opSimpNac = $op->getOpSimpNac();
            if ($opSimpNac === null || $opSimpNac < 1 || $opSimpNac > 4) {
                throw new ValidacaoException("A situação perante o Simples Nacional (opSimpNac) é obrigatória na NFS-e e deve ser 1, 2, 3 ou 4, recebido: '{$opSimpNac}'.", 'VSN-030', 'opSimpNac');
            }
            $optante = in_array($opSimpNac, [3, 4], true);
            foreach ([['regApIBSCBSSN', $op->getRegApIBSCBSSN(), 'VSN-031', 'regra 313 da NFS-e'], ['regApTribSN', $op->getRegApTribSN(), 'VSN-032', 'regra E0166 da NFS-e, estendida pela NT 009']] as $c) {
                list($campo, $valor, $codigo, $regra) = $c;
                if ($valor !== null) {
                    if ($valor < 1 || $valor > 3) {
                        throw new ValidacaoException("O {$campo} deve ser 1, 2 ou 3, recebido: '{$valor}'.", $codigo, $campo);
                    }
                    if (!$optante) {
                        throw new ValidacaoException("O {$campo} não pode ser informado com opSimpNac={$opSimpNac} (não optante ou MEI)" . ($campo === 'regApTribSN' ? ' (regra E0162 da NFS-e)' : '') . '.', $codigo, $campo);
                    }
                } elseif ($optante) {
                    throw new ValidacaoException("O {$campo} é obrigatório com opSimpNac={$opSimpNac} ({$regra}).", $codigo, $campo);
                }
            }
            return;
        }
        foreach (['opSimpNac' => $op->getOpSimpNac(), 'regApIBSCBSSN' => $op->getRegApIBSCBSSN(), 'regApTribSN' => $op->getRegApTribSN()] as $campo => $valor) {
            if ($valor !== null) {
                throw new ValidacaoException("O campo {$campo} não pertence ao vocabulário de regime do documento com CRT, recebido: '{$valor}'.", 'VSN-033', $campo);
            }
        }
        $crt = $op->getCrt();
        if ($crt === null || $crt < 1 || $crt > 4) {
            throw new ValidacaoException("O Código de Regime Tributário (CRT) é obrigatório e deve ser 1, 2, 3 ou 4, recebido: '{$crt}'.", 'VSN-016', 'CRT');
        }
        $tp = $op->getTpRegimeIBSCBS();
        if ($tp === null) {
            return;
        }
        if ($tp !== 1 && $tp !== 2) {
            throw new ValidacaoException("Tipo de regime de apuração do IBS/CBS inválido, recebido: '{$tp}' (esperado 1 ou 2).", 'VSN-017', 'tpRegimeIBSCBS');
        }
        if ($crt === 4) {
            throw new ValidacaoException('CRT=4 (MEI) não admite tpRegimeIBSCBS algum (' . ($tp === 2 ? 'regras C21a-10 e C21a-30' : 'regra C21a-30') . ' da NT 2026.005).', 'VSN-018', 'tpRegimeIBSCBS');
        }
        if (($crt === 1 || $crt === 2) && $tp === 2) {
            throw new ValidacaoException("CRT={$crt} não admite tpRegimeIBSCBS=2 (regra C21a-10 da NT 2026.005).", 'VSN-018', 'tpRegimeIBSCBS');
        }
        if ($crt === 3 && $tp === 1) {
            throw new ValidacaoException('CRT=3 não admite tpRegimeIBSCBS=1 (regra C21a-20 da NT 2026.005).', 'VSN-018', 'tpRegimeIBSCBS');
        }
    }

    private function erroForaDoEscopo(OperacaoSimplesNaoAssistida $op, string $vocabulario, string $data): ValidacaoException
    {
        if ($vocabulario === self::VOCABULARIO_NFSE) {
            $campo = 'opSimpNac';
            if ($op->getOpSimpNac() === 1) {
                $motivo = 'prestador não optante pelo Simples Nacional (opSimpNac=1)';
            } elseif ($op->getOpSimpNac() === 2) {
                $motivo = 'MEI (opSimpNac=2) está fora do cálculo do IBS e da CBS pelo Simples Nacional';
            } else {
                $motivo = "não há enquadramento vigente na data '{$data}' para opSimpNac={$op->getOpSimpNac()} e regApIBSCBSSN={$op->getRegApIBSCBSSN()}";
            }
        } else {
            $campo = 'CRT';
            if ($op->getCrt() === 4) {
                $motivo = 'MEI (CRT=4) está fora do Evento de Tributação do Simples Nacional';
            } elseif ($op->getCrt() === 3 && $op->getTpRegimeIBSCBS() === null) {
                $motivo = 'CRT=3 sem tpRegimeIBSCBS=2 (regime normal puro) não é Simples Nacional';
            } else {
                $motivo = "não há enquadramento vigente na data '{$data}' para " . $this->descreverRegime($op, $vocabulario);
            }
        }
        return new ValidacaoException("Operação fora do escopo do cálculo do Simples Nacional: {$motivo}.", 'VSN-019', $campo);
    }

    private function descreverRegime(OperacaoSimplesNaoAssistida $op, string $vocabulario): string
    {
        if ($vocabulario === self::VOCABULARIO_NFSE) {
            return "opSimpNac={$op->getOpSimpNac()}, regApIBSCBSSN={$op->getRegApIBSCBSSN()}";
        }
        return $op->getTpRegimeIBSCBS() === null ? "CRT={$op->getCrt()}" : "CRT={$op->getCrt()}, tpRegimeIBSCBS={$op->getTpRegimeIBSCBS()}";
    }

    // =================================================================== infraestrutura comum

    /** Documento habilitado no cálculo do Simples (TIPO_DFE_CALCULO_SIMPLES_NACIONAL). */
    private function documento(int $tpDoc, string $data): array
    {
        $tipoDfe = $this->base->tipoDfePorModelo($tpDoc, $data);
        if ($tipoDfe !== null && !$tipoDfe->possuiTratamentoCalculadora()) {
            throw new ValidacaoException("Tipo de documento fiscal (tpDoc) de código {$tpDoc} ainda não possui tratamento implementado no cálculo do Simples Nacional.", 'VSN-015', 'tpDoc');
        }
        $documento = $this->base->tipoDfeCalculoSimples($tpDoc, $data);
        if ($documento === null) {
            throw new ValidacaoException("Tipo de documento não suportado pelo cálculo do Simples Nacional em {$data}, recebido: '{$tpDoc}'.", 'VSN-015', 'tpDoc');
        }
        return $documento;
    }

    private function contexto(string $data, int $tpDoc, RegimeApuracao $regime, ?int $tpEnteGov, array $documento): array
    {
        $fator = null;
        if ($tpEnteGov !== null && $tpEnteGov !== 1) {
            $fator = $this->base->fatorTransicaoCompraGovSimples($data);
            if ($fator === null) {
                throw new ValidacaoException("Não há parametrização de transição de compra governamental vigente para a data '{$data}'.", 'VSN-025', 'tpEnteGov');
            }
        }
        return [
            'data' => $data,
            'tpDoc' => $tpDoc,
            'regime' => $regime,
            'tpEnteGov' => $tpEnteGov,
            'fatorTransicao' => $fator,
            'tipoDfe' => $documento['tipoDfe'],
            'siglaDfe' => $documento['tipoDfe']->getSigla(),
            'permiteNcmZero' => $documento['tipoDfe']->permiteNcmZero(),
        ];
    }

    /** @return array{0: ResultadoItemSimples, 1: ?ResolucaoAliquotaItem} */
    private function processarItemSeguro(ItemSimples $item, int $indice, array $ctx): array
    {
        try {
            return $this->processarItem($item, $indice, $ctx);
        } catch (\Throwable $e) {
            return [new ResultadoItemSimples($item->getNumero(), EstadoItem::FALHA_TECNICA, null, null, [
                new CalculoException('Falha técnica no cálculo do item: ' . $e->getMessage(), 'VSN-999', "itens[{$indice}]", $e),
            ]), null];
        }
    }

    /** Item recusado na montagem: NAO_IMPLEMENTADO tem prioridade sobre as demais validações. */
    private function itemRejeitado(array $rejeitado, string $data): ResultadoItemSimples
    {
        $cClassTrib = isset($rejeitado['dados']['cClassTrib']) ? trim((string) $rejeitado['dados']['cClassTrib']) : '';
        if ($cClassTrib !== '' && $this->base->classificacaoSimplesNaoImplementada($cClassTrib, $data)) {
            $campo = preg_replace('/\.[^.]*$/', '.cClassTrib', (string) $rejeitado['erro']->getCampo());
            return new ResultadoItemSimples($rejeitado['numero'], EstadoItem::NAO_IMPLEMENTADO, null, null, [
                new NaoImplementadoException("A classificação tributária '{$cClassTrib}' ainda não possui tratamento implementado no cálculo do Simples Nacional na data '{$data}'.", 'VSN-027', $campo),
            ]);
        }
        return new ResultadoItemSimples($rejeitado['numero'], EstadoItem::INCONSISTENCIA_ENTRADA, null, null, [$rejeitado['erro']]);
    }

    // =================================================================== item (ProcessadorItemSimples)

    /** @return array{0: ResultadoItemSimples, 1: ?ResolucaoAliquotaItem} */
    private function processarItem(ItemSimples $item, int $indice, array $ctx): array
    {
        $data = $ctx['data'];
        /** @var RegimeApuracao $regime */
        $regime = $ctx['regime'];
        $naoAssistido = $ctx['linha'] !== null || isset($ctx['vocabulario']);
        $erros = [];
        $erro = function (string $codigo, ?string $campo, string $mensagem) use (&$erros, $indice) {
            $ponteiro = $campo !== null && strpos($campo, 'aliquotasEfetivas') === 0 ? $campo : "itens[{$indice}]" . ($campo ? ".{$campo}" : '');
            $erros[] = new ValidacaoException($mensagem, $codigo, $ponteiro);
        };

        // cClassTrib sem tratamento implementado: nada mais é validado nem calculado.
        if ($this->base->classificacaoSimplesNaoImplementada($item->getCClassTrib(), $data)) {
            $resolucao = $naoAssistido ? new ResolucaoAliquotaItem($item->getNumero(), $this->normalizarCAtivSN($item->getCAtivSN(), true), null, null, null, null, null, 'ITEM_NAO_IMPLEMENTADO') : null;
            return [new ResultadoItemSimples($item->getNumero(), EstadoItem::NAO_IMPLEMENTADO, null, null, [
                new NaoImplementadoException("A classificação tributária '{$item->getCClassTrib()}' ainda não possui tratamento implementado no cálculo do Simples Nacional na data '{$data}'. Essa funcionalidade está prevista no roadmap e será disponibilizada em versão futura.", 'VSN-027', "itens[{$indice}].cClassTrib"),
            ]), $resolucao];
        }

        // nomenclatura estrutural
        $ncm = $item->getNcm();
        $nbs = $item->getNbs();
        if ($ctx['permiteNcmZero'] && in_array($ncm, ['00', '00000000'], true)) {
            $ncm = null;
        }
        $estruturaValida = true;
        if ($ncm !== null && $nbs !== null) {
            $erro('VSN-041', 'ncm', 'Informe NCM ou NBS, nunca ambos.');
            $estruturaValida = false;
        } elseif ($ncm !== null && !preg_match('/^\d{8}$/', $ncm)) {
            $erro('VSN-051', 'ncm', 'O NCM deve conter exclusivamente 8 dígitos ASCII, sem espaços ou símbolos.');
            $estruturaValida = false;
        } elseif ($nbs !== null && !preg_match('/^\d{9}$/', $nbs)) {
            $erro('VSN-051', 'nbs', 'O NBS deve conter exclusivamente 9 dígitos ASCII, sem espaços ou símbolos.');
            $estruturaValida = false;
        } elseif ($ncm !== null && $this->base->ncm($ncm, $data) === null) {
            $erro('VSN-049', 'ncm', "NCM {$ncm} não encontrada ou não vigente em {$data}.");
            $estruturaValida = false;
        } elseif ($nbs !== null && $this->base->nbs($nbs, $data) === null) {
            $erro('VSN-050', 'nbs', "NBS {$nbs} não encontrada ou não vigente em {$data}.");
            $estruturaValida = false;
        }

        // Imposto Seletivo (repasse)
        $valorIs = $item->getValorImpostoSeletivo();
        if (!$ctx['admiteIS']) {
            if ($valorIs !== null && !$valorIs->isZero()) {
                $erro('VSN-035', 'valorImpostoSeletivo', "O documento não tem Imposto Seletivo: o valor deve ser zero ou não ser informado, recebido: '{$valorIs}'.");
            }
            $valorIs = null;
        }

        // tipo de receita bruta pelo cClassTrib
        $tipoReceita = null;
        $classificacao = null;
        $classificacoes = $this->base->classificacoesSimples($item->getCClassTrib(), $data);
        if (!$classificacoes) {
            $erro('VSN-021', 'cClassTrib', "O cClassTrib '{$item->getCClassTrib()}' não existe ou não está vigente na data '{$data}': o tpRBSN não pôde ser determinado.");
        } elseif (!$this->base->classificacaoSimplesAdmiteTpDoc($item->getCClassTrib(), $ctx['tpDoc'], $data)) {
            $erro('VSN-022', 'cClassTrib', "O cClassTrib '{$item->getCClassTrib()}' não é admissível para o tipo de documento fiscal {$ctx['tpDoc']}.");
        } else {
            $classificacao = $classificacoes[0];
            $tpRBSN = $classificacao->getTpRBSN();
            $tipoReceita = $tpRBSN === null ? null : $this->base->tipoReceitaBruta($tpRBSN, $data, $ctx['vocabularioTipoReceita']);
            if ($tipoReceita === null) {
                $erro('VSN-026', 'cClassTrib', 'Não há parametrização de efeito vigente para o tipo de receita bruta tpRBSN=' . var_export($tpRBSN, true) . " na data '{$data}'.");
            }
        }

        // nomenclatura x classificação x documento (ValidacaoNomenclaturaAdapter)
        if ($estruturaValida && !$erros && $classificacao !== null) {
            try {
                $this->nomenclatura->validarComDocumento($ctx['tipoDfe'], $classificacao, $ncm, $nbs, $data);
            } catch (ValidacaoException $e) {
                $codigo = isset(self::NOMENCLATURA_REG_PARA_VSN[$e->getCodigo()]) ? self::NOMENCLATURA_REG_PARA_VSN[$e->getCodigo()] : 'VSN-000';
                $erro($codigo, $e->getCampo(), $e->getMessage());
            }
        }

        // atividade e alíquotas
        $atividade = ['codigo' => null, 'atividade' => null, 'admissivel' => false];
        $aliquotas = ['pIBSSN' => null, 'pCBSSN' => null, 'resolucao' => null];
        if ($regime->calculaTributos()) {
            $atividade = $this->validarCAtivSN($item->getCAtivSN(), $tipoReceita, $ctx, $erro);
            $exigidas = $atividade['atividade'] !== null && $atividade['admissivel'] && $tipoReceita !== null && $tipoReceita->exigeAliquota();
            $exigidaIbs = $exigidas && $regime->geraIbs();
            if ($ctx['linha'] instanceof AliquotasEfetivas) {
                $aliquotas = $this->resolverParNaoAssistido($item, $atividade, $ctx, $exigidas, $exigidaIbs, $erro);
            } else {
                if ($exigidas && $item->getPCBSSN() === null) {
                    $erro('VSN-004', 'pCBSSN', 'A alíquota é exigida para o cálculo do item e não foi informada.');
                }
                if ($exigidaIbs && $item->getPIBSSN() === null) {
                    $erro('VSN-006', 'pIBSSN', 'A alíquota é exigida para o cálculo do item e não foi informada.');
                }
                $aliquotas = ['pIBSSN' => $item->getPIBSSN(), 'pCBSSN' => $item->getPCBSSN(), 'resolucao' => null];
            }
        } elseif ($naoAssistido) {
            $aliquotas['resolucao'] = null;
        }

        if ($erros) {
            return [new ResultadoItemSimples($item->getNumero(), EstadoItem::INCONSISTENCIA_ENTRADA, null, null, $erros), $aliquotas['resolucao']];
        }

        $motivo = null;
        if ($regime->calculaTributos()) {
            if ($atividade['codigo'] === null) {
                $motivo = self::MOTIVO_CATIVSN_AUSENTE;
            } elseif ($atividade['atividade'] === null) {
                $motivo = sprintf(self::MOTIVO_CATIVSN_DESCONHECIDO, $atividade['codigo']);
            } elseif (!$atividade['admissivel']) {
                $motivo = sprintf(self::MOTIVO_CATIVSN_INADMISSIVEL, $atividade['codigo'], $ctx['siglaDfe'] ?: 'informado', $ctx['tpDoc']);
            }
        }
        $resultado = $this->calcularItem($item, $valorIs, $regime, $tipoReceita, $motivo, $ctx['tpEnteGov'], $ctx['fatorTransicao'], $aliquotas['pIBSSN'], $aliquotas['pCBSSN'], $ctx['casasAliquota']);
        return [$resultado, $aliquotas['resolucao']];
    }

    private function normalizarCAtivSN(?string $cAtivSN, bool $completarZero)
    {
        if ($cAtivSN === null || trim($cAtivSN) === '') {
            return null;
        }
        $codigo = trim($cAtivSN);
        return $completarZero && preg_match('/^\d$/', $codigo) ? '0' . $codigo : $codigo;
    }

    /**
     * @return array{codigo: ?string, atividade: ?AtividadeSimples, admissivel: bool}
     */
    private function validarCAtivSN(?string $cAtivSN, ?TipoReceitaBruta $tipoReceita, array $ctx, callable $erro): array
    {
        $codigo = $this->normalizarCAtivSN($cAtivSN, $ctx['normalizarCAtivSN']);
        if ($codigo === null) {
            return ['codigo' => null, 'atividade' => null, 'admissivel' => false];
        }
        $atividade = $this->base->atividadeSimples($codigo, $ctx['data']);
        if ($atividade === null) {
            return ['codigo' => $codigo, 'atividade' => null, 'admissivel' => false];
        }
        if (!$this->base->atividadeSimplesAdmiteTpDoc($atividade->getId(), $ctx['tpDoc'], $ctx['data'])) {
            return ['codigo' => $codigo, 'atividade' => $atividade, 'admissivel' => false];
        }
        if ($atividade->isNaoTributavel() && $tipoReceita !== null && $tipoReceita->isVedadoNaoTributavel()) {
            $erro('VSN-023', 'cAtivSN', "O código de atividade '{$codigo}' (Operações não Tributáveis) é incompatível com cClassTrib de tpRBSN={$tipoReceita->getCodigo()}.");
        }
        return ['codigo' => $codigo, 'atividade' => $atividade, 'admissivel' => true];
    }

    // =================================================================== escolha do par (EscolhaParAliquotasService)

    private function resolverParNaoAssistido(ItemSimples $item, array $atividade, array $ctx, bool $exigidaCbs, bool $exigidaIbs, callable $erro): array
    {
        $cAtivSN = $atividade['codigo'];
        /** @var AtividadeSimples|null $ativ */
        $ativ = $atividade['atividade'];
        if ($ativ === null) {
            return ['pIBSSN' => null, 'pCBSSN' => null, 'resolucao' => new ResolucaoAliquotaItem($item->getNumero(), $cAtivSN, null, null, null, null, null, 'ATIVIDADE_DESCONHECIDA')];
        }
        $avisos = [];
        $fatos = $ctx['fatos'];
        if ($atividade['admissivel']) {
            $iss = $this->avaliarCamposIss($ctx['vocabulario'], $ativ, $item, $erro);
            $avisos = array_merge($avisos, $iss['avisos']);
            foreach (['tribISSQN', 'tpRetISSQN', 'tpBM'] as $campo) {
                if ($iss[$campo] !== null) {
                    $fatos[$campo] = $iss[$campo];
                }
            }
        }
        $escolha = $this->escolherPar($ativ, $atividade['admissivel'], $ctx['linha'], $fatos, $ctx['situacoes']);
        if ($escolha['motivo'] === 'FATOR_R_AUSENTE') {
            $erros = "O fatorR é exigido: a atividade {$cAtivSN} é sujeita ao fator \"r\" (Anexo III ou V).";
            $erro('VSN-040', 'aliquotasEfetivas.fatorR', $erros);
        }
        if ($escolha['semAusente']) {
            $avisos[] = "Par sem redistribuição do ISS ausente no anexo {$escolha['anexo']}; aplicado o par com redistribuição, igual quando o ISS não passa do teto.";
        }
        $pCbs = $escolha['par'] === null ? null : $escolha['par'][0];
        $pIbs = $escolha['par'] === null ? null : $escolha['par'][1];
        if ($escolha['caminho'] !== null) {
            foreach ([['pCBSSN', $exigidaCbs, $pCbs, 'VSN-004'], ['pIBSSN', $exigidaIbs, $pIbs, 'VSN-006']] as $c) {
                list($campo, $exigida, $valor, $codigo) = $c;
                if (!$exigida || $valor !== null) {
                    continue;
                }
                $par = $escolha['tipo'] === 'SEM_REDISTRIBUICAO' && !$escolha['semAusente'] ? 'sem' : 'com';
                $detalhe = $escolha['tipo'] === 'PAR_UNICO'
                    ? "A alíquota {$campo} do anexo {$escolha['anexo']} é exigida para o cálculo do item e não está na linha de alíquotas."
                    : "A alíquota {$campo} do anexo {$escolha['anexo']} (par {$par} redistribuição do ISS, regra {$escolha['regra']}) é exigida para o cálculo do item e não está na linha de alíquotas.";
                $erro($codigo, 'aliquotasEfetivas.' . str_replace('/', '.', $escolha['caminho']) . '.' . $campo, $detalhe);
            }
        }
        return ['pIBSSN' => $pIbs, 'pCBSSN' => $pCbs, 'resolucao' => new ResolucaoAliquotaItem(
            $item->getNumero(), $cAtivSN, $escolha['anexo'], $escolha['tipo'], $escolha['regra'], $pIbs, $pCbs, $escolha['motivo'], $avisos
        )];
    }

    private function avaliarCamposIss(string $vocabulario, AtividadeSimples $atividade, ItemSimples $item, callable $erro): array
    {
        $avisos = [];
        $trib = $item->getTribISSQN();
        $ret = $item->getTpRetISSQN();
        $bm = $item->getTpBM();
        if ($vocabulario !== self::VOCABULARIO_NFSE) {
            $desconsiderados = array_keys(array_filter(['tribISSQN' => $trib, 'tpRetISSQN' => $ret, 'tpBM' => $bm], function ($v) {
                return $v !== null;
            }));
            if ($desconsiderados) {
                $avisos[] = implode(', ', $desconsiderados) . ' desconsiderado(s): os campos do ISS só valem na NFS-e.';
            }
            return ['tribISSQN' => null, 'tpRetISSQN' => null, 'tpBM' => null, 'avisos' => $avisos];
        }
        $cAtivSN = $atividade->getCodigo();
        $inteiro = function ($v) {
            return $v !== null && preg_match('/^\d+$/', $v) ? (int) $v : null;
        };
        $tribISSQN = $inteiro($trib);
        if ($trib !== null && !in_array($tribISSQN, [1, 2, 3, 4], true)) {
            $erro('VSN-036', 'tribISSQN', "A tributação do ISSQN (tribISSQN) deve ser 1, 2, 3 ou 4, recebido: '{$trib}'.");
            $tribISSQN = null;
        } elseif ($trib === null && $atividade->isIssNoSimples()) {
            $erro('VSN-036', 'tribISSQN', "A tributação do ISSQN (tribISSQN) é obrigatória para a atividade {$cAtivSN}, que tem ISS no Simples Nacional.");
        }
        $tpRet = null;
        if ($ret !== null && $tribISSQN !== null && $tribISSQN !== 1) {
            $avisos[] = "tpRetISSQN desconsiderado: não há retenção do ISS com tribISSQN {$tribISSQN} (a NFS-e recusaria a combinação: regra E0580).";
        } elseif ($ret !== null) {
            $tpRet = $inteiro($ret);
            if (!in_array($tpRet, [1, 2, 3], true)) {
                $erro('VSN-037', 'tpRetISSQN', "O tipo de retenção do ISSQN (tpRetISSQN) deve ser 1, 2 ou 3, recebido: '{$ret}'.");
                $tpRet = null;
            }
        } elseif ($atividade->isIssNoSimples() && $tribISSQN === 1) {
            $erro('VSN-037', 'tpRetISSQN', "O tipo de retenção do ISSQN (tpRetISSQN) é obrigatório com tribISSQN = 1 na atividade {$cAtivSN}, que tem ISS no Simples Nacional.");
        }
        $tpBM = null;
        if ($bm !== null && !$atividade->admiteBeneficioMunicipal()) {
            $avisos[] = "tpBM desconsiderado: a atividade {$cAtivSN} não admite benefício municipal do ISS (regra E0536 da NFS-e: só os subitens 7.02 e 7.05, atividades 12 e 13).";
        } elseif ($bm !== null) {
            $tpBM = $inteiro($bm);
            if (!in_array($tpBM, [1, 2, 3, 4], true)) {
                $erro('VSN-038', 'tpBM', "O tipo de benefício municipal (tpBM) deve ser 1, 2, 3 ou 4, recebido: '{$bm}'.");
                $tpBM = null;
            }
        }
        if ($tpBM === 1 && in_array($tpRet, [2, 3], true)) {
            $avisos[] = "tpBM 1 (isenção) com tpRetISSQN {$tpRet}: combinação recusada pela NFS-e (regra E0594); vale a isenção municipal (par sem redistribuição).";
        }
        return ['tribISSQN' => $tribISSQN, 'tpRetISSQN' => $tpRet, 'tpBM' => $tpBM, 'avisos' => $avisos];
    }

    /**
     * @return array{anexo: ?string, tipo: ?string, regra: ?string, par: ?array, semAusente: bool, caminho: ?string, motivo: string}
     */
    private function escolherPar(AtividadeSimples $atividade, bool $admissivel, AliquotasEfetivas $linha, array $fatos, array $situacoes): array
    {
        if (!$admissivel) {
            return ['anexo' => null, 'tipo' => null, 'regra' => 'DOCUMENTO', 'par' => null, 'semAusente' => false, 'caminho' => null, 'motivo' => 'ATIVIDADE_INADMISSIVEL_NO_DOCUMENTO'];
        }
        $comFatorR = $atividade->getAnexoComFatorR();
        $semFatorR = $atividade->getAnexoSemFatorR();
        if ($comFatorR === null && $semFatorR === null) {
            return ['anexo' => null, 'tipo' => 'SEM_ALIQUOTA', 'regra' => 'ATIVIDADE_NAO_TRIBUTADA', 'par' => [Decimal::zero(), Decimal::zero()], 'semAusente' => false, 'caminho' => null, 'motivo' => 'ATIVIDADE_SEM_ANEXO'];
        }
        $anexo = $semFatorR;
        if ($comFatorR !== null) {
            if ($linha->getFatorR() === null) {
                return ['anexo' => null, 'tipo' => null, 'regra' => null, 'par' => null, 'semAusente' => false, 'caminho' => null, 'motivo' => 'FATOR_R_AUSENTE'];
            }
            $anexo = $linha->getFatorR() ? $comFatorR : $semFatorR;
        }
        $parAnexo = $linha->getPar($anexo);
        $caminho = 'anexo' . $anexo;
        if (!in_array($anexo, AliquotasEfetivas::ANEXOS_COM_ISS, true)) {
            return $this->parEscolhido($anexo, 'PAR_UNICO', 'ANEXO_SEM_ISS', $parAnexo, false, $caminho);
        }
        $regra = 'PADRAO';
        $tipo = 'COM_REDISTRIBUICAO';
        if ($linha->isImpedimentoSublimite()) {
            $regra = 'ISS_FORA_DO_SIMPLES';
            $tipo = 'SEM_REDISTRIBUICAO';
        } elseif (($s = $this->situacaoIss('ISS_FORA_DO_SIMPLES', $fatos, $situacoes)) !== null) {
            list($regra, $tipo) = $s;
        } elseif (!$atividade->isIssNoSimples()) {
            $regra = 'ATIVIDADE_SEM_ISS';
            $tipo = 'SEM_REDISTRIBUICAO';
        } else {
            foreach (['ISS_NAO_INCIDE', 'ISENCAO_MUNICIPAL', 'ISS_RETIDO'] as $candidata) {
                if (($s = $this->situacaoIss($candidata, $fatos, $situacoes)) !== null) {
                    list($regra, $tipo) = $s;
                    break;
                }
            }
        }
        if ($tipo !== 'SEM_REDISTRIBUICAO') {
            return $this->parEscolhido($anexo, $tipo, $regra, $parAnexo, false, $caminho);
        }
        $sem = $linha->getParSemRedistribuicao($anexo);
        if ($sem === null) {
            return $this->parEscolhido($anexo, $tipo, $regra, $parAnexo, true, $caminho);
        }
        return $this->parEscolhido($anexo, $tipo, $regra, $sem, false, $caminho . '/semRedistribuicaoISS');
    }

    private function parEscolhido(string $anexo, string $tipo, string $regra, ?array $par, bool $semAusente, string $caminho): array
    {
        $motivo = $par === null || $par[0] === null ? 'ANEXO_SEM_ALIQUOTA' : 'RESOLVIDA';
        return ['anexo' => $anexo, 'tipo' => $tipo, 'regra' => $regra, 'par' => $par, 'semAusente' => $semAusente, 'caminho' => $caminho, 'motivo' => $motivo];
    }

    /** @return array|null [regra, tipo] */
    private function situacaoIss(string $regra, array $fatos, array $situacoes)
    {
        foreach ($situacoes as $s) {
            if ($s['regra'] === $regra && isset($fatos[$s['campo']]) && $fatos[$s['campo']] === $s['valor']) {
                return [$s['regra'], $s['tipo']];
            }
        }
        return null;
    }

    // =================================================================== cálculo puro (SimplesNacionalCalculoService)

    private function calcularItem(ItemSimples $item, ?Decimal $valorIs, RegimeApuracao $regime, TipoReceitaBruta $tipoReceita, ?string $motivo, ?int $tpEnteGov, ?Decimal $fator, ?Decimal $pIbs, ?Decimal $pCbs, ?int $casasAliquota): ResultadoItemSimples
    {
        $receitaBruta = Decimal::zero()->setScale(2);
        if ($tipoReceita->compoeReceita()) {
            $receitaBruta = $item->getBaseCalculo();
            if ($tipoReceita->impostoSeletivoCompoeReceita() && $valorIs !== null) {
                $receitaBruta = $receitaBruta->add($valorIs);
            }
            $receitaBruta = A::valorFiscal($receitaBruta);
        }
        $tributos = new TributosSimples($receitaBruta, $tipoReceita->getCodigo(), $tipoReceita->getDescricao());

        if (!$regime->calculaTributos()) {
            $motivo = self::MOTIVO_REGIME_SOMENTE_RECEITA;
        }
        if ($motivo !== null) {
            return new ResultadoItemSimples($item->getNumero(), EstadoItem::NAO_CALCULADO, $tributos, $motivo);
        }

        list($pIbs, $pCbs) = $this->deslocarAliquotasCompraGov($pIbs, $pCbs, $tpEnteGov, $fator);
        if ($casasAliquota !== null) {
            $pIbs = $pIbs === null ? null : $pIbs->setScale($casasAliquota);
            $pCbs = $pCbs === null ? null : $pCbs->setScale($casasAliquota);
        }

        $fatorReceita = $tipoReceita->getFatorReceita();
        $pendenteSuspenso = $tipoReceita->isPendenteSuspenso();
        $vBC = A::valorFiscal($receitaBruta->mul($fatorReceita));
        $valorIbs = A::valorFiscal($this->valorTributo($receitaBruta, $fatorReceita, $pIbs));
        $valorCbs = A::valorFiscal($this->valorTributo($receitaBruta, $fatorReceita, $pCbs));

        $ibs = $regime->geraIbs() ? $this->repartirPorRegime($regime, $valorIbs, $pendenteSuspenso) : null;
        $cbs = $this->repartirPorRegime($regime, $valorCbs, $pendenteSuspenso);

        $total = $cbs[0];
        if ($ibs !== null) {
            $total = $total->add($ibs[0]);
        }
        if ($valorIs !== null) {
            $total = $total->add($valorIs);
        }
        $tributos->definirCalculo(
            $vBC,
            $pCbs,
            $cbs[0],
            $cbs[1],
            $regime->geraIbs() ? $pIbs : null,
            $ibs !== null ? $ibs[0] : null,
            $ibs !== null ? $ibs[1] : null,
            $valorIs,
            $total,
            $this->memoriaCalculo($tipoReceita, $receitaBruta, $vBC, $pCbs, $cbs),
            $ibs !== null ? $this->memoriaCalculo($tipoReceita, $receitaBruta, $vBC, $pIbs, $ibs) : null
        );
        return new ResultadoItemSimples($item->getNumero(), EstadoItem::CALCULADO, $tributos);
    }

    /**
     * Compras governamentais (arts. 372 e 473 da LC 214/2025; NT 2026.005 §5.3.3):
     *  - União: pCBS' = pCBS + pIBS; pIBS' = 0
     *  - Estado/DF/Município: pIBS' = pIBS + f × pCBS; pCBS' = (1 − f) × pCBS
     * O redutor de compra governamental do regime regular NÃO se aplica ao Simples.
     */
    private function deslocarAliquotasCompraGov(?Decimal $pIbs, ?Decimal $pCbs, ?int $tpEnteGov, ?Decimal $fator): array
    {
        if ($tpEnteGov === null || ($pIbs === null && $pCbs === null)) {
            return [$pIbs, $pCbs];
        }
        $pIbs = $pIbs ?: Decimal::zero();
        $pCbs = $pCbs ?: Decimal::zero();
        if ($tpEnteGov === 1) {
            return [Decimal::zero(), $pCbs->add($pIbs)];
        }
        if ($fator === null) {
            throw new CalculoException("Fator de transição de compra governamental não resolvido para tpEnteGov {$tpEnteGov}.");
        }
        return [$pIbs->add($fator->mul($pCbs)), Decimal::one()->sub($fator)->mul($pCbs)];
    }

    private function valorTributo(Decimal $receitaBruta, Decimal $fatorReceita, ?Decimal $aliquota): Decimal
    {
        if ($aliquota === null || $fatorReceita->isZero()) {
            return Decimal::zero();
        }
        return $receitaBruta->mul($fatorReceita)->mul(A::percentualParaFracao($aliquota));
    }

    /** @return Decimal[] [devido, pendenteSuspenso] */
    private function repartirPorRegime(RegimeApuracao $regime, Decimal $valor, bool $pendenteSuspenso): array
    {
        $zero = Decimal::zero()->setScale(2);
        $destino = $pendenteSuspenso ? $regime->getDestinoPendenteSuspenso() : $regime->getDestinoDevido();
        switch ($destino) {
            case RegimeApuracao::DESTINO_DEVIDO:
                return [$valor, $zero];
            case RegimeApuracao::DESTINO_PENDENTE_SUSPENSO:
                return [$zero, $valor];
            case RegimeApuracao::DESTINO_ZERO:
                return [$zero, $zero];
        }
        throw new CalculoException("Destino de valor não tratado no regime {$regime->getCodigo()}: " . var_export($destino, true));
    }

    private function memoriaCalculo(TipoReceitaBruta $tipo, Decimal $receitaBruta, Decimal $vBC, ?Decimal $aliquota, array $valor): string
    {
        return sprintf(
            'Receita bruta do Simples Nacional de R$ %s (%s). A base de cálculo utilizada é de R$ %s, com alíquota efetiva de %s%%. Valor devido de R$ %s e pendente/suspenso de R$ %s.',
            A::formatarBr($receitaBruta),
            $tipo->getDescricao(),
            A::formatarBr($vBC),
            A::formatarBr($aliquota ?: Decimal::zero(), 2, 4),
            A::formatarBr($valor[0]),
            A::formatarBr($valor[1])
        );
    }
}
