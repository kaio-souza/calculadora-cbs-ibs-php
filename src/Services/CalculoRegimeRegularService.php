<?php

namespace CalculadoraCbsIbs\Services;

use CalculadoraCbsIbs\Entities\ClassificacaoTributaria;
use CalculadoraCbsIbs\Entities\Municipio;
use CalculadoraCbsIbs\Entities\TipoDfe;
use CalculadoraCbsIbs\Entities\TratamentoTributario;
use CalculadoraCbsIbs\Enums\EstadoItem;
use CalculadoraCbsIbs\Enums\TipoEnteGovernamental;
use CalculadoraCbsIbs\Enums\Tributo;
use CalculadoraCbsIbs\Exceptions\CalculadoraException;
use CalculadoraCbsIbs\Exceptions\CalculoException;
use CalculadoraCbsIbs\Exceptions\NaoImplementadoException;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Arredondamento as A;
use CalculadoraCbsIbs\Helpers\AvaliadorExpressao;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Repositories\BaseDados;
use CalculadoraCbsIbs\Requests\BaseCalculo\ComponentesBaseCalculo;
use CalculadoraCbsIbs\Requests\RegimeRegular\Item;
use CalculadoraCbsIbs\Requests\RegimeRegular\Operacao;
use CalculadoraCbsIbs\Responses\RegimeRegular\CompraGovernamentalCalculada;
use CalculadoraCbsIbs\Responses\RegimeRegular\GrupoDiferimento;
use CalculadoraCbsIbs\Responses\RegimeRegular\GrupoReducao;
use CalculadoraCbsIbs\Responses\RegimeRegular\IbsCbsCalculado;
use CalculadoraCbsIbs\Responses\RegimeRegular\ImpostoSeletivoCalculado;
use CalculadoraCbsIbs\Responses\RegimeRegular\ResultadoItem;
use CalculadoraCbsIbs\Responses\RegimeRegular\ResultadoOperacao;
use CalculadoraCbsIbs\Responses\RegimeRegular\TributacaoRegularCalculada;
use CalculadoraCbsIbs\Responses\RegimeRegular\TributoCalculado;

/**
 * Cálculo de CBS, IBS e Imposto Seletivo no regime regular (LC 214/2025).
 *
 * Porte de calculadora-rtc-regime-regular (ProcessamentoItemService,
 * CalculoTributoService, CalculoCbsIbsService, CalculoImpostoSeletivoService):
 * as fórmulas vêm das expressões de TRATAMENTO_TRIBUTARIO; a política numérica
 * é a do ADR003 (conta exata, base com 2 casas, alíquotas com 4, HALF_EVEN).
 */
class CalculoRegimeRegularService
{
    const ANO_ALIQUOTAS_NOMINAIS = 2027;
    const SIGLAS_DFE_COM_IS = ['NFE', 'NFCE'];

    /** @var BaseDados */
    private $base;
    /** @var ValidacaoNomenclaturaService */
    private $nomenclatura;
    /** @var BaseCalculoService */
    private $bases;
    /** @var DadosAbertosService|null */
    private $dadosAbertos;

    public function __construct(?BaseDados $base = null)
    {
        $this->base = $base ?: BaseDados::padrao();
        $this->nomenclatura = new ValidacaoNomenclaturaService($this->base);
        $this->bases = new BaseCalculoService();
    }

    /**
     * Calcula todos os itens. Erros de um item não derrubam os demais
     * (modo "observabilidade"): consulte o estado de cada ResultadoItem.
     * Erros globais (município, tpDoc...) lançam ValidacaoException.
     */
    public function calcular(Operacao $operacao): ResultadoOperacao
    {
        $data = $operacao->getData();
        $municipio = $this->validarLocalidade($operacao, $data);
        $tipoDfe = $this->resolverTipoDfe($operacao, $data);
        if (!$operacao->getItens() && !$operacao->getItensRejeitados()) {
            throw new ValidacaoException('A operação deve possuir ao menos um item.', 'VAL-003', 'itens');
        }
        $pRedutor = Decimal::zero();
        if ($operacao->getTpEnteGov() !== null) {
            $pRedutor = $this->base->redutorCompraGovernamental($data);
            if ($pRedutor === null) {
                throw new CalculoException("Redutor de compra governamental não encontrado em {$data}.");
            }
        }

        $resultados = [];
        foreach ($operacao->getItens() as $indice => $item) {
            try {
                $resultados[] = $this->processarItem($operacao, $item, $data, $municipio, $tipoDfe, $pRedutor);
            } catch (ValidacaoException $e) {
                $resultados[] = new ResultadoItem($item->getNumero(), EstadoItem::INCONSISTENCIA_ENTRADA, null, null, [$this->comCampoDoItem($e, $indice)]);
            } catch (NaoImplementadoException $e) {
                $resultados[] = new ResultadoItem($item->getNumero(), EstadoItem::NAO_IMPLEMENTADO, null, null, [$this->comCampoDoItem($e, $indice)]);
            } catch (CalculadoraException $e) {
                $resultados[] = new ResultadoItem($item->getNumero(), EstadoItem::FALHA_TECNICA, null, null, [$this->comCampoDoItem($e, $indice)]);
            } catch (\Throwable $e) {
                $resultados[] = new ResultadoItem($item->getNumero(), EstadoItem::FALHA_TECNICA, null, null, [
                    new CalculoException('Falha técnica no cálculo do item: ' . $e->getMessage(), 'CAL-999', "itens[{$indice}]", $e),
                ]);
            }
        }
        foreach ($operacao->getItensRejeitados() as $rejeitado) {
            $resultados[] = new ResultadoItem($rejeitado['numero'], EstadoItem::INCONSISTENCIA_ENTRADA, null, null, [$rejeitado['erro']]);
        }
        usort($resultados, function (ResultadoItem $a, ResultadoItem $b) {
            return $a->getNumero() <=> $b->getNumero();
        });
        $resultado = new ResultadoOperacao($operacao->getId(), $operacao->getVersao(), $operacao->getDataFatoGerador()->format(DATE_ATOM), $resultados);
        if ($operacao->getTpEnteGov() !== null) {
            $resultado->definirCompraGovernamental($operacao->getTpEnteGov(), $pRedutor, $operacao->getTpOperGov());
        }
        return $resultado;
    }

    private function comCampoDoItem(CalculadoraException $e, int $indice): CalculadoraException
    {
        $campo = $e->getCampo();
        if ($campo !== null && strpos($campo, 'itens[') === 0) {
            return $e;
        }
        return $e->comCampo("itens[{$indice}]" . ($campo ? '.' . $campo : ''));
    }

    // =================================================================== validações globais

    private function validarLocalidade(Operacao $operacao, string $data): Municipio
    {
        $municipio = $this->base->municipio($operacao->getMunicipio(), $data);
        if ($municipio === null) {
            throw new ValidacaoException("Município {$operacao->getMunicipio()} não encontrado ou não vigente em {$data}.", 'REG-019', 'municipio');
        }
        if ($operacao->getUf() !== null && $this->base->codigoUf($operacao->getUf()) === null) {
            throw new ValidacaoException("UF {$operacao->getUf()} não encontrada.", 'REG-020', 'uf');
        }
        if ($operacao->getUf() !== null && $operacao->getUf() !== $municipio->getSiglaUf()) {
            throw new ValidacaoException("O município {$municipio->getCodigo()} ({$municipio->getNome()}) não pertence à UF {$operacao->getUf()}.", 'REG-018', 'uf');
        }
        return $municipio;
    }

    /** @return TipoDfe|null */
    private function resolverTipoDfe(Operacao $operacao, string $data)
    {
        if ($operacao->getTpDoc() === null) {
            return null;
        }
        $tipo = $this->base->tipoDfePorModelo($operacao->getTpDoc(), $data);
        if ($tipo === null) {
            throw new ValidacaoException("Tipo de documento fiscal {$operacao->getTpDoc()} inexistente ou não vigente em {$data}.", 'REG-028', 'tpDoc');
        }
        if (!$tipo->possuiTratamentoCalculadora()) {
            throw new ValidacaoException("O tipo de documento fiscal {$tipo->getSigla()} ({$tipo->getTipo()}) não possui tratamento na calculadora.", 'REG-038', 'tpDoc');
        }
        return $tipo;
    }

    // =================================================================== item

    private function processarItem(Operacao $operacao, Item $item, string $data, Municipio $municipio, ?TipoDfe $tipoDfe, Decimal $pRedutor): ResultadoItem
    {
        $ncm = $item->getNcm();
        $nbs = $item->getNbs();
        if ($tipoDfe !== null && $tipoDfe->permiteNcmZero() && in_array($ncm, ['00', '00000000'], true)) {
            $ncm = null;
        }
        $baseIs = $item->getImpostoSeletivo() ? $item->getImpostoSeletivo()->getBaseCalculo() : null;
        $componentes = $item->getComponentesBaseCalculo();
        if ($componentes !== null && $componentes->possuiValores()) {
            list($baseCalculo, $baseIs) = $this->resolverBaseCalculoPorComponentes($operacao, $item, $data);
        } else {
            $baseCalculo = $this->resolverBaseCalculo($item);
        }
        $this->validarNcmNbs($ncm, $nbs, $data);
        $this->validarCst($item->getCst(), Tributo::CBS, $data, 'cst');
        $this->validarAliquotasNominais($item, $data);

        // ------------------------------------------------ classificação / tratamento CBS-IBS
        $classificacao = $this->buscarClassificacao($item->getCClassTrib(), Tributo::CBS, $data, 'cClassTrib');
        $this->validarClassificacaoCst($classificacao, $item->getCst(), $ncm, $nbs, 'CBS e IBS');
        $this->validarVinculoTipoDfe($tipoDfe, $classificacao, $data);
        $tratamento = $this->buscarTratamento($classificacao, $data);
        $classificacaoMemoria = $classificacao;
        $tratamentoMemoria = $tratamento;

        $temDesoneracao = false;
        if ($tratamento->exigeGrupoDesoneracao()) {
            $regular = $item->getTributacaoRegular();
            if ($regular === null) {
                throw new ValidacaoException("A classificação tributária {$item->getCClassTrib()} (CST {$item->getCst()}) exige o grupo de tributação regular (tributacaoRegular).", 'REG-009', 'tributacaoRegular');
            }
            $classificacao = $this->buscarClassificacao($regular->getCClassTrib(), Tributo::CBS, $data, 'tributacaoRegular.cClassTrib');
            $this->validarClassificacaoCst($classificacao, $regular->getCst(), $ncm, $nbs, 'CBS e IBS');
            $this->validarVinculoTipoDfe($tipoDfe, $classificacao, $data);
            $tratamento = $this->buscarTratamento($classificacao, $data);
            if ($tratamento->isIncompativelComSuspensao()) {
                throw new ValidacaoException("A classificação tributária {$regular->getCClassTrib()} (CST {$regular->getCst()}) é incompatível com suspensão.", 'REG-010', 'tributacaoRegular.cClassTrib');
            }
            $temDesoneracao = true;
        } elseif ($item->getTributacaoRegular() !== null && $tipoDfe !== null) {
            $outra = $this->buscarClassificacao($item->getTributacaoRegular()->getCClassTrib(), Tributo::CBS, $data, 'tributacaoRegular.cClassTrib');
            $this->validarVinculoTipoDfe($tipoDfe, $outra, $data);
        }

        // ------------------------------------------------ nomenclatura (NCM/NBS x cClassTrib x documento)
        if ($tipoDfe !== null) {
            $this->nomenclatura->validarComDocumento($tipoDfe, $classificacao, $ncm, $nbs, $data);
        } else {
            $this->nomenclatura->validarSemDocumento($classificacao, $ncm, $nbs, $data);
        }

        // ------------------------------------------------ Imposto Seletivo
        $classificacaoIs = null;
        if ($item->getImpostoSeletivo() !== null) {
            $is = $item->getImpostoSeletivo();
            $this->validarCst($is->getCst(), Tributo::IS, $data, 'impostoSeletivo.cst');
            $classificacaoIs = $this->buscarClassificacao($is->getCClassTrib(), Tributo::IS, $data, 'impostoSeletivo.cClassTrib');
            if ($this->base->cstDaClassificacao($classificacaoIs) !== $is->getCst()) {
                throw new ValidacaoException("A classificação tributária {$is->getCClassTrib()} não está vinculada ao CST {$is->getCst()} (Imposto Seletivo).", 'REG-006', 'impostoSeletivo.cClassTrib');
            }
        }
        $aliquotaIs = $this->analisarAliquotaImpostoSeletivo($item, $ncm, $nbs, $data);
        $nomenclatura = $ncm !== null ? 'NCM' : 'NBS';
        $codigoNomenclatura = $ncm !== null ? $ncm : $nbs;
        if ($tipoDfe !== null && $aliquotaIs !== null && !in_array($tipoDfe->getSiglaNormalizada(), self::SIGLAS_DFE_COM_IS, true)) {
            throw new ValidacaoException("O Imposto Seletivo não é admitido no documento {$tipoDfe->getSigla()} ({$nomenclatura} {$codigoNomenclatura}).", 'REG-032', 'impostoSeletivo');
        }
        if ($aliquotaIs === null && (int) substr($data, 0, 4) >= self::ANO_ALIQUOTAS_NOMINAIS && $this->existeIncidenciaImpostoSeletivo($ncm, $nbs, $data)) {
            if ($item->getImpostoSeletivo() === null) {
                throw new ValidacaoException("Há incidência de Imposto Seletivo para a {$nomenclatura} {$codigoNomenclatura} em {$data}: informe o grupo impostoSeletivo.", 'REG-013', 'impostoSeletivo');
            }
            throw new ValidacaoException("A alíquota do Imposto Seletivo para a {$nomenclatura} {$codigoNomenclatura} não está definida na base: informe aliquotasNominais.impostoSeletivo.", 'REG-035', 'aliquotasNominais.impostoSeletivo');
        }
        $tratamentoIs = null;
        if ($aliquotaIs !== null) {
            if ($item->getImpostoSeletivo() === null) {
                throw new ValidacaoException("Há incidência de Imposto Seletivo para a {$nomenclatura} {$codigoNomenclatura}: informe o grupo impostoSeletivo.", 'REG-013', 'impostoSeletivo');
            }
            $this->validarQuantidadeEUnidade($item, $aliquotaIs);
            $tratamentoIs = $this->buscarTratamento($classificacaoIs, $data);
        }

        $impostoSeletivo = null;
        if ($tratamentoIs !== null) {
            $impostoSeletivo = $this->calcularImpostoSeletivo($item, $tratamentoIs, $aliquotaIs, $baseIs);
            $impostoSeletivo->setMemoriaCalculo($this->memoriaCalculoImpostoSeletivo($classificacaoIs, $tratamentoIs, $impostoSeletivo, $data));
        }

        // ------------------------------------------------ CBS / IBS
        $impostoSeletivoCalculado = $impostoSeletivo ? $impostoSeletivo->getValor() : Decimal::zero();
        $contexto = [
            'item' => $item,
            'baseCalculo' => $baseCalculo,
            'classificacao' => $classificacao,
            'tratamento' => $tratamento,
            'classificacaoMemoria' => $classificacaoMemoria,
            'tratamentoMemoria' => $tratamentoMemoria,
            'impostoSeletivoCalculado' => $impostoSeletivoCalculado,
            'temTributacaoRegular' => $temDesoneracao,
            'data' => $data,
            'tpEnteGov' => $operacao->getTpEnteGov(),
            'pRedutor' => $pRedutor,
        ];
        $cbs = $this->calcularCbsIbs(Tributo::CBS, null, null, $contexto);
        $ibsUf = $this->calcularCbsIbs(Tributo::IBS_UF, $municipio->getCodigoUf(), null, $contexto);
        $ibsMun = $this->calcularCbsIbs(Tributo::IBS_MUN, null, $municipio->getCodigo(), $contexto);

        $ibsCbs = $this->consolidar($item, $cbs, $ibsUf, $ibsMun, $operacao->getTpEnteGov(), $data);
        $memorias = [];
        foreach (['cbs' => [Tributo::CBS, $cbs], 'ibsUF' => [Tributo::IBS_UF, $ibsUf], 'ibsMun' => [Tributo::IBS_MUN, $ibsMun]] as $chave => $par) {
            $tributo = $par[1] ?: new TributoCalculado($par[0], Decimal::zero(), $baseCalculo, Decimal::zero(), Decimal::zero());
            $memorias[$chave] = $this->memoriaCalculo($classificacaoMemoria, $tratamentoMemoria, $tributo, $item, $data);
            if ($par[1] !== null) {
                $par[1]->setMemoriaCalculo($memorias[$chave]);
            }
        }
        $ibsCbs->setMemoriaCalculo($memorias);
        return new ResultadoItem($item->getNumero(), EstadoItem::CALCULADO, $ibsCbs, $impostoSeletivo);
    }

    /**
     * Base calculada a partir de gComponentesBC (NF-e/NFC-e): confere com a
     * base declarada ou a preenche (ProcessamentoItemService.validarBaseCalculoComComponentes).
     *
     * @return array{0: Decimal, 1: ?Decimal} [base CBS/IBS, base IS]
     */
    private function resolverBaseCalculoPorComponentes(Operacao $operacao, Item $item, string $data): array
    {
        $natureza = null;
        if ($item->getNcm() !== null && $item->getNbs() === null) {
            $natureza = ComponentesBaseCalculo::BEM;
        } elseif ($item->getNbs() !== null && $item->getNcm() === null) {
            $natureza = ComponentesBaseCalculo::SERVICO;
        }
        $resultado = $this->bases->unificada($item->getComponentesBaseCalculo(), (int) substr($data, 0, 4), $natureza, $operacao->getTpDoc(), false);
        $is = $item->getImpostoSeletivo();
        if ($is !== null) {
            $calculada = $resultado->getBaseIS();
            if ($calculada->isNegative()) {
                throw new ValidacaoException('A base de cálculo do Imposto Seletivo calculada a partir dos componentes é negativa', 'REG-023', 'gComponentesBC');
            }
            if ($is->getBaseCalculo() !== null && !$is->getBaseCalculo()->equals($calculada)) {
                throw new ValidacaoException("A base de cálculo do IS informada ({$is->getBaseCalculo()}) difere da calculada pelos componentes ({$calculada}).", 'REG-034', 'impostoSeletivo.baseCalculo');
            }
            $base = $item->getBaseCalculo() ?: $resultado->getBaseRG();
            return [$base, $is->getBaseCalculo() ?: $calculada];
        }
        $calculada = $resultado->getBaseRG();
        if ($calculada->isNegative()) {
            throw new ValidacaoException('A base de cálculo calculada a partir dos componentes é negativa', 'REG-023', 'gComponentesBC');
        }
        $declarada = $item->getBaseCalculo();
        if ($declarada !== null && !$declarada->equals($calculada)) {
            throw new ValidacaoException("A base de cálculo informada ({$declarada}) difere da calculada pelos componentes ({$calculada}).", 'REG-034', 'baseCalculo');
        }
        return [$declarada ?: $calculada, null];
    }

    /** Base de cálculo CBS/IBS (regra "legada": informada ou derivada do IS). */
    private function resolverBaseCalculo(Item $item): Decimal
    {
        $is = $item->getImpostoSeletivo();
        $base = $item->getBaseCalculo();
        if ($is === null) {
            if ($base === null) {
                throw new ValidacaoException('A base de cálculo deve ser informada.', 'REG-025', 'baseCalculo');
            }
            return $base;
        }
        $baseIs = $is->getBaseCalculo();
        if ($baseIs === null) {
            throw new ValidacaoException('A base de cálculo do Imposto Seletivo deve ser informada quando o grupo de Imposto Seletivo é informado.', 'REG-023', 'impostoSeletivo.baseCalculo');
        }
        if ($base === null) {
            return $baseIs->add($is->getImpostoInformadoOuZero());
        }
        if ($is->getImpostoInformado() !== null) {
            $esperada = $baseIs->add($is->getImpostoInformado());
            if (!$base->equals($esperada)) {
                throw new ValidacaoException("A base de cálculo ({$base}) deve ser igual à base do IS ({$baseIs}) somada ao IS informado ({$is->getImpostoInformado()}).", 'REG-026', 'baseCalculo');
            }
        } elseif ($base->compareTo($baseIs) < 0) {
            throw new ValidacaoException("A base de cálculo ({$base}) não pode ser menor que a base do Imposto Seletivo ({$baseIs}).", 'REG-027', 'baseCalculo');
        }
        return $base;
    }

    private function validarNcmNbs($ncm, $nbs, string $data)
    {
        if ($ncm !== null && $nbs !== null) {
            throw new ValidacaoException('NCM e NBS não podem ser informadas simultaneamente.', 'REG-001', 'ncm');
        }
        if ($ncm !== null && $this->base->ncm($ncm, $data) === null) {
            throw new ValidacaoException("NCM {$ncm} não encontrada ou não vigente em {$data}.", 'REG-002', 'ncm');
        }
        if ($nbs !== null && $this->base->nbs($nbs, $data) === null) {
            throw new ValidacaoException("NBS {$nbs} não encontrada ou não vigente em {$data}.", 'REG-003', 'nbs');
        }
    }

    private function validarCst(string $cst, int $tributo, string $data, string $campo)
    {
        if ($this->base->situacaoTributaria($cst, $tributo, $data) === null) {
            throw new ValidacaoException("CST {$cst} inexistente ou não vigente para " . Tributo::nome($tributo) . " em {$data}.", 'REG-004', $campo);
        }
    }

    private function validarAliquotasNominais(Item $item, string $data)
    {
        $aliquotas = $item->getAliquotasNominais();
        if ((int) substr($data, 0, 4) < self::ANO_ALIQUOTAS_NOMINAIS) {
            if ($aliquotas !== null && $aliquotas->informouAlguma()) {
                throw new ValidacaoException('Alíquotas nominais não podem ser informadas antes de 2027: a calculadora usa as alíquotas de teste vigentes.', 'REG-036', 'aliquotasNominais');
            }
            return;
        }
        $situacao = $this->base->situacaoTributaria($item->getCst(), Tributo::CBS, $data);
        if ($situacao === null || !$situacao->exigeGrupoIbsCbs()) {
            return;
        }
        if ($aliquotas === null || !$aliquotas->informouCbsIbsCompletas()) {
            throw new ValidacaoException('A partir de 2027 as alíquotas nominais (cbs, ibsEstadual e ibsMunicipal) são obrigatórias.', 'REG-037', 'aliquotasNominais');
        }
    }

    private function buscarClassificacao(string $codigo, int $tributo, string $data, string $campo): ClassificacaoTributaria
    {
        $classificacao = $this->base->classificacaoTributaria($codigo, $tributo, $data);
        if ($classificacao === null) {
            throw new ValidacaoException("Classificação tributária {$codigo} inexistente ou não vigente para " . Tributo::nome($tributo) . " em {$data}.", 'REG-005', $campo);
        }
        return $classificacao;
    }

    private function validarClassificacaoCst(ClassificacaoTributaria $classificacao, string $cst, $ncm, $nbs, string $tributos)
    {
        if ($ncm === null && $nbs === null) {
            return;
        }
        if ($this->base->cstDaClassificacao($classificacao) !== $cst) {
            throw new ValidacaoException("A classificação tributária {$classificacao->getCodigo()} não está vinculada ao CST {$cst} ({$tributos}).", 'REG-006', 'cClassTrib');
        }
    }

    private function validarVinculoTipoDfe(?TipoDfe $tipoDfe, ClassificacaoTributaria $classificacao, string $data)
    {
        if ($tipoDfe === null) {
            return;
        }
        if (!$this->base->classificacaoVinculadaAoTipoDfe($classificacao->getId(), $tipoDfe->getId(), $data)) {
            throw new ValidacaoException("A classificação tributária {$classificacao->getCodigo()} não é admitida no documento {$tipoDfe->getSigla()} ({$tipoDfe->getTipo()}).", 'REG-029', 'cClassTrib');
        }
    }

    private function buscarTratamento(ClassificacaoTributaria $classificacao, string $data): TratamentoTributario
    {
        $tratamento = $this->base->tratamentoDaClassificacao($classificacao->getId(), $data);
        if ($tratamento === null) {
            throw new ValidacaoException("Não há tratamento tributário vigente para a classificação {$classificacao->getCodigo()} em {$data}.", 'REG-008', 'cClassTrib');
        }
        return $tratamento;
    }

    // =================================================================== Imposto Seletivo

    /**
     * @return array|null ['adValorem' => Decimal|null (%), 'adRem' => Decimal|null, 'unidade' => string|null]
     */
    private function analisarAliquotaImpostoSeletivo(Item $item, $ncm, $nbs, string $data)
    {
        $is = $item->getImpostoSeletivo();
        $nominais = ($is !== null && $item->getAliquotasNominais() !== null) ? $item->getAliquotasNominais() : null;
        $adValorem = $nominais ? $nominais->getImpostoSeletivoAdValorem() : null;
        $adRem = $nominais ? $nominais->getImpostoSeletivoAdRem() : null;
        if ($adRem !== null && $is->getUnidade() === null) {
            throw new ValidacaoException('A unidade de medida do Imposto Seletivo deve ser informada quando a alíquota ad rem é informada.', 'REG-023', 'impostoSeletivo.unidade');
        }
        $unidade = $adRem !== null ? $is->getUnidade() : null;
        if ($ncm !== null && strlen($ncm) === 8) {
            if ($adValorem === null) {
                $registro = $this->base->aliquotaAdValoremProduto($ncm, Tributo::IS, $data);
                if ($registro !== null) {
                    $adValorem = $registro['valor'];
                }
            }
            if ($adRem === null) {
                $registro = $this->base->aliquotaAdRemProduto($ncm, Tributo::IS, $data);
                if ($registro !== null) {
                    $adRem = $registro['valor'];
                    $unidade = $registro['unidade'];
                }
            }
        } elseif ($nbs !== null && strlen($nbs) === 9 && $adValorem === null) {
            $registro = $this->base->aliquotaAdValoremServico($nbs, Tributo::IS, $data);
            if ($registro !== null) {
                $adValorem = $registro['valor'];
            }
        }
        if ($adValorem !== null || $adRem !== null) {
            return ['adValorem' => $adValorem, 'adRem' => $adRem, 'unidade' => $unidade];
        }
        return null;
    }

    private function existeIncidenciaImpostoSeletivo($ncm, $nbs, string $data): bool
    {
        if ($ncm !== null && strlen($ncm) === 8) {
            return $this->base->aliquotaAdValoremProduto($ncm, Tributo::IS, $data) !== null
                || $this->base->aliquotaAdRemProduto($ncm, Tributo::IS, $data) !== null;
        }
        if ($nbs !== null && strlen($nbs) === 9) {
            return $this->base->aliquotaAdValoremServico($nbs, Tributo::IS, $data) !== null;
        }
        return false;
    }

    private function validarQuantidadeEUnidade(Item $item, array $aliquotaIs)
    {
        $is = $item->getImpostoSeletivo();
        if ($aliquotaIs['adRem'] !== null && $is !== null) {
            if ($is->getQuantidade() === null) {
                throw new ValidacaoException('A quantidade do Imposto Seletivo deve ser informada para alíquota ad rem.', 'REG-023', 'impostoSeletivo.quantidade');
            }
            if (!$is->getQuantidade()->isPositive()) {
                throw new ValidacaoException('A quantidade do Imposto Seletivo deve ser maior do que zero para alíquota ad rem.', 'REG-023', 'impostoSeletivo.quantidade');
            }
            if ($is->getUnidade() === null) {
                throw new ValidacaoException('A unidade de medida do Imposto Seletivo deve ser informada para alíquota ad rem.', 'REG-023', 'impostoSeletivo.unidade');
            }
        }
    }

    private function calcularImpostoSeletivo(Item $item, TratamentoTributario $tratamento, array $aliquota, ?Decimal $baseIs): ImpostoSeletivoCalculado
    {
        $is = $item->getImpostoSeletivo();
        $adValoremPercentual = A::aliquotaPublicada($aliquota['adValorem']);
        $adValorem = A::percentualParaFracao($adValoremPercentual);
        $adRem = A::aliquotaPublicada($aliquota['adRem']);

        $variaveis = [
            'quantidade' => $is->getQuantidade(),
            'aliquota' => null,
            'aliquotaEfetiva' => null,
            'baseCalculoInformada' => $baseIs,
            'impostoSeletivoInformado' => $is->getImpostoInformadoOuZero(),
            'impostoSeletivoCalculado' => Decimal::zero(),
            'percentualReducao' => null,
            'aliquotaPadraoOuReferencia' => null,
            'aliquotaReferencia' => null,
            'aliquotaAdValorem' => $adValorem,
            'aliquotaAdRem' => $adRem,
            'ajuste' => null,
            'redutor' => null,
        ];
        $base = A::valorFiscal(AvaliadorExpressao::avaliar($tratamento->getExpressaoBaseCalculo(), $variaveis));
        $variaveis['baseCalculo'] = $base;
        $calculado = A::valorFiscal(AvaliadorExpressao::avaliar($tratamento->getExpressaoTributoCalculado(), $variaveis));
        $devido = $calculado;
        if ($tratamento->getExpressaoTributoDevido() !== null) {
            $variaveis['tributoCalculado'] = $calculado;
            $devido = A::valorFiscal(AvaliadorExpressao::avaliar($tratamento->getExpressaoTributoDevido(), $variaveis));
        }
        return new ImpostoSeletivoCalculado(
            $is->getCst(),
            $is->getCClassTrib(),
            $base,
            $devido,
            $adValorem === null ? null : A::fracaoParaPercentual($adValorem),
            $adRem,
            $is->getQuantidade(),
            $is->getUnidade()
        );
    }

    // =================================================================== CBS / IBS

    /**
     * Calcula um tributo (CBS, IBS UF ou IBS Mun). Retorna nulo quando o CST
     * não exige o grupo IBS/CBS.
     *
     * @return TributoCalculado|null
     */
    private function calcularCbsIbs(int $tributo, $codigoUf, $codigoMunicipio, array $ctx)
    {
        /** @var Item $item */
        $item = $ctx['item'];
        /** @var ClassificacaoTributaria $classificacao */
        $classificacao = $ctx['classificacao'];
        /** @var TratamentoTributario $tratamento */
        $tratamento = $ctx['tratamento'];
        $data = $ctx['data'];
        $temTributacaoRegular = $ctx['temTributacaoRegular'];

        if ($tratamento->possuiAjuste() || $tratamento->possuiMonofasia()) {
            throw new NaoImplementadoException("A classificação tributária {$classificacao->getCodigo()} ({$tratamento->getDescricao()}) ainda não possui cálculo implementado pela calculadora oficial.", 'CAL-007', 'cClassTrib');
        }
        $situacao = $this->base->situacaoTributaria($item->getCst(), $tributo, $data);
        if ($situacao === null) {
            $situacao = $this->base->situacaoTributaria($item->getCst(), Tributo::CBS, $data);
        }

        $percentualReducao = null;
        if ($tratamento->possuiPercentualReducao()) {
            $percentualReducao = A::percentualParaFracao($this->base->percentualReducao($classificacao->getId(), $tributo, $data));
        }

        $tipoAliquota = $classificacao->getCodigo() === '510001' ? ClassificacaoTributaria::TIPO_ALIQUOTA_PADRAO : $classificacao->getTipoAliquota();
        $aliquotaInformada = $item->getAliquotasNominais() ? $item->getAliquotasNominais()->doTributo($tributo) : null;
        $informadaAplicada = false;
        $divididaPorCem = false;
        $valorAliquota = null;
        switch ($tipoAliquota) {
            case ClassificacaoTributaria::TIPO_ALIQUOTA_PADRAO:
                if ($aliquotaInformada !== null) {
                    $valorAliquota = A::percentualParaFracao($aliquotaInformada);
                    $informadaAplicada = true;
                } else {
                    $padrao = $this->base->aliquotaPadrao($tributo, $codigoUf, $codigoMunicipio, $data);
                    if ($padrao === null) {
                        throw new CalculoException('Alíquota de referência de ' . Tributo::nome($tributo) . " não encontrada em {$data}.", 'CAL-003');
                    }
                    $valorAliquota = A::percentualParaFracao($padrao);
                }
                $divididaPorCem = true;
                break;
            case ClassificacaoTributaria::TIPO_ALIQUOTA_REFERENCIA:
                if ($aliquotaInformada !== null) {
                    $valorAliquota = A::percentualParaFracao($aliquotaInformada);
                    $informadaAplicada = true;
                } else {
                    $valorAliquota = A::percentualParaFracao($this->base->aliquotaReferencia($tributo, $data));
                }
                $divididaPorCem = true;
                break;
            case ClassificacaoTributaria::TIPO_ALIQUOTA_UNIFORME_SETORIAL:
                if ($aliquotaInformada !== null) {
                    $valorAliquota = A::percentualParaFracao($aliquotaInformada);
                    $informadaAplicada = true;
                } else {
                    $valorAliquota = A::percentualParaFracao($this->aliquotaUniformeSetorial($item->getNbs(), $tributo, $classificacao, $data));
                }
                $divididaPorCem = true;
                break;
            case ClassificacaoTributaria::TIPO_ALIQUOTA_FIXA:
                if ($aliquotaInformada !== null) {
                    $valorAliquota = A::percentualParaFracao($aliquotaInformada);
                    $informadaAplicada = true;
                } else {
                    $fixa = $this->base->aliquotaAdValoremPorClassificacao($tributo, $classificacao->getId(), $data);
                    if ($fixa === null) {
                        throw new ValidacaoException("Alíquota fixa não encontrada em {$data} para a classificação {$classificacao->getCodigo()}.", 'REG-023', 'cClassTrib');
                    }
                    $valorAliquota = A::percentualParaFracao($fixa);
                }
                $divididaPorCem = true;
                break;
            case ClassificacaoTributaria::TIPO_ALIQUOTA_SEM_ALIQUOTA:
                if ($aliquotaInformada !== null) {
                    $valorAliquota = A::percentualParaFracao($aliquotaInformada);
                    $informadaAplicada = true;
                    $divididaPorCem = true;
                } else {
                    $valorAliquota = Decimal::zero();
                }
                break;
            case ClassificacaoTributaria::TIPO_ALIQUOTA_COMBINADAS:
                break;
            default:
                throw new CalculoException("Tipo de alíquota desconhecido: '{$tipoAliquota}'.");
        }

        $variaveis = [
            'aliquota' => $valorAliquota,
            'quantidade' => $item->getQuantidade(),
            'percentualReducao' => $percentualReducao,
            'aliquotaPadraoOuReferencia' => null,
            'aliquotaReferencia' => null,
            'aliquotaAdValorem' => null,
            'aliquotaAdRem' => null,
            'ajuste' => null,
            'redutor' => null,
            'aliquotaAdRemPrincipal' => null,
            'aliquotaAdRemSecundaria' => null,
            'variacaoPontoPercentual' => null,
            'pBio' => null,
            'percentualDiferimento' => null,
        ];

        // alíquota
        $expressaoAliquota = $tratamento->getExpressaoAliquota();
        $aliquota = null;
        if ($informadaAplicada && ($expressaoAliquota === null || !AvaliadorExpressao::usaVariavel($expressaoAliquota, 'aliquota'))) {
            $aliquota = $valorAliquota;
        } elseif ($expressaoAliquota !== null) {
            $aliquota = AvaliadorExpressao::avaliar($expressaoAliquota, $variaveis);
        }
        if ($divididaPorCem) {
            $aliquota = A::publicarAliquotaFracao($aliquota);
        }

        // alíquota efetiva
        $variaveis['aliquota'] = $aliquota;
        $variaveis['pRedutorCompraGov'] = $ctx['pRedutor'];
        $aliquotaEfetiva = null;
        if ($tratamento->getExpressaoAliquotaEfetiva() !== null) {
            $aliquotaEfetiva = AvaliadorExpressao::avaliar($tratamento->getExpressaoAliquotaEfetiva(), $variaveis);
            if ($divididaPorCem) {
                $aliquotaEfetiva = A::publicarAliquotaFracao($aliquotaEfetiva);
            }
        }

        // base de cálculo
        $variaveis['aliquotaEfetiva'] = $aliquotaEfetiva;
        $variaveis['baseCalculoInformada'] = $ctx['baseCalculo'];
        $variaveis['impostoSeletivoInformado'] = $item->getImpostoSeletivo() ? $item->getImpostoSeletivo()->getImpostoInformadoOuZero() : null;
        $variaveis['impostoSeletivoCalculado'] = $ctx['impostoSeletivoCalculado'];
        $baseCalculo = A::valorFiscal(AvaliadorExpressao::avaliar($tratamento->getExpressaoBaseCalculo(), $variaveis));
        if ($baseCalculo->isNegative()) {
            $baseCalculo = Decimal::zero()->setScale(2);
        }

        // tributo calculado / devido
        $variaveis['baseCalculo'] = $baseCalculo;
        $tributoCalculadoExato = AvaliadorExpressao::avaliar($tratamento->getExpressaoTributoCalculado(), $variaveis);
        $tributoCalculado = A::valorFiscal($tributoCalculadoExato);
        $tributoDevido = $tributoCalculado;
        $variaveis['tributoCalculado'] = $tributoCalculado;
        if ($tratamento->getExpressaoTributoDevido() !== null) {
            $tributoDevido = A::valorFiscal(AvaliadorExpressao::avaliar($tratamento->getExpressaoTributoDevido(), $variaveis));
        }

        // diferimento
        $percentualDiferimento = null;
        $valorDiferimento = null;
        if ($tratamento->getExpressaoPercentualDiferimento() !== null && $tratamento->getExpressaoValorDiferimento() !== null) {
            $percentualDiferimento = A::publicarAliquotaFracao(AvaliadorExpressao::avaliar($tratamento->getExpressaoPercentualDiferimento(), $variaveis));
            $variaveisDif = $variaveis;
            $variaveisDif['percentualDiferimento'] = $percentualDiferimento;
            $variaveisDif['tributoCalculado'] = $tributoCalculadoExato;
            $valorDiferimento = A::valorFiscal(AvaliadorExpressao::avaliar($tratamento->getExpressaoValorDiferimento(), $variaveisDif));
            $tributoDevido = $tributoCalculado->sub($valorDiferimento);
            if ($tributoDevido->isNegative()) {
                $tributoDevido = Decimal::zero()->setScale(2);
            }
        }

        if ($situacao === null || !$situacao->exigeGrupoIbsCbs()) {
            return null;
        }

        $zero = Decimal::zero()->setScale(2);
        $aliquotaPublicada = $aliquota === null ? $zero : ($divididaPorCem ? A::fracaoParaPercentual($aliquota) : $aliquota);
        $resultado = new TributoCalculado(
            $tributo,
            $temTributacaoRegular ? $zero : $aliquotaPublicada,
            $baseCalculo,
            $temTributacaoRegular ? $zero : $tributoCalculado,
            $temTributacaoRegular ? $zero : $tributoDevido
        );

        // grupo de redução (gRed)
        $situacaoCalculo = $this->base->situacaoTributariaPorId($classificacao->getIdSituacaoTributaria());
        $exigeReducao = $situacaoCalculo !== null && $situacaoCalculo->exigeGrupoReducao();
        if ($exigeReducao && !($temTributacaoRegular && $ctx['tpEnteGov'] === null)
            && $percentualReducao !== null && $aliquotaEfetiva !== null) {
            $resultado->setReducao(new GrupoReducao(
                A::fracaoParaPercentual($percentualReducao),
                $divididaPorCem ? A::fracaoParaPercentual($aliquotaEfetiva) : $aliquotaEfetiva
            ));
        }

        // diferimento (gDif)
        if ($valorDiferimento !== null && $percentualDiferimento !== null) {
            $resultado->setDiferimento(new GrupoDiferimento(A::fracaoParaPercentual($percentualDiferimento), $valorDiferimento));
        }

        // compra governamental: alíquota efetiva e valor devido deste tributo
        if ($ctx['tpEnteGov'] !== null) {
            $resultado->interno['compraGov'] = [
                A::fracaoParaPercentual($aliquotaEfetiva ?: $zero),
                $tributoDevido,
            ];
        }

        // tributação regular (desoneração)
        if ($temTributacaoRegular) {
            $regular = $item->getTributacaoRegular();
            $aliquotaRegular = $aliquota ?: $zero;
            if ($tratamento->possuiPercentualReducao() && $percentualReducao !== null) {
                $aliquotaRegular = $aliquotaRegular->mul(Decimal::one()->sub($percentualReducao));
            }
            if ($divididaPorCem) {
                $aliquotaRegular = A::publicarAliquotaFracao($aliquotaRegular);
            }
            $resultado->interno['tributacaoRegular'] = [
                $regular->getCst(),
                $regular->getCClassTrib(),
                $divididaPorCem ? A::fracaoParaPercentual($aliquotaRegular) : $aliquotaRegular,
                A::valorFiscal($baseCalculo->mul($aliquotaRegular)),
            ];
        }

        return $resultado;
    }

    /** @return Decimal alíquota em % */
    private function aliquotaUniformeSetorial($nbs, int $tributo, ClassificacaoTributaria $classificacao, string $data): Decimal
    {
        $aliquota = null;
        if ($nbs !== null) {
            $registro = $this->base->aliquotaAdValoremServico($nbs, $tributo, $data, $classificacao->getId());
            $aliquota = $registro !== null ? $registro['valor'] : null;
        }
        if ($aliquota === null) {
            $aliquota = $this->base->aliquotaAdValoremPorClassificacao($tributo, $classificacao->getId(), $data);
        }
        if ($aliquota === null) {
            throw new ValidacaoException("Alíquota uniforme setorial não encontrada em {$data} para a classificação {$classificacao->getCodigo()}.", 'REG-023', 'cClassTrib');
        }
        return $aliquota;
    }

    // =================================================================== consolidação do item

    /**
     * @param TributoCalculado|null $cbs
     * @param TributoCalculado|null $ibsUf
     * @param TributoCalculado|null $ibsMun
     * @param int|null $tpEnteGov
     */
    private function consolidar(Item $item, $cbs, $ibsUf, $ibsMun, $tpEnteGov, string $data): IbsCbsCalculado
    {
        $tributos = array_filter([Tributo::CBS => $cbs, Tributo::IBS_UF => $ibsUf, Tributo::IBS_MUN => $ibsMun]);
        if (!$tributos) {
            return new IbsCbsCalculado($item->getCst(), $item->getCClassTrib());
        }
        $vBC = null;
        foreach ($tributos as $t) {
            $vBC = $t->getBaseCalculo();
            break;
        }

        // compra governamental
        $compraGov = null;
        $comCompraGov = array_filter($tributos, function (TributoCalculado $t) {
            return isset($t->interno['compraGov']);
        });
        if ($comCompraGov && count($comCompraGov) === 3) {
            $compraGov = new CompraGovernamentalCalculada();
            foreach ($tributos as $id => $t) {
                $compraGov->definir($id, $t->interno['compraGov'][0], $t->interno['compraGov'][1]);
            }
        } elseif ($comCompraGov) {
            throw new CalculoException('Erro ao consolidar valores de compras governamentais: algum dos tributos não calculou compra governamental.');
        }

        if ($compraGov !== null) {
            $pTransferencia = $this->base->transferenciaCbs($data);
            if ($pTransferencia === null) {
                throw new CalculoException("Percentual de transferência de CBS para ente federativo não encontrado em {$data}.");
            }
            $efetiva = $this->valoresEfetivosCompraGov($compraGov, $tpEnteGov, $pTransferencia, $data, $vBC);
            foreach ($tributos as $id => $t) {
                $this->aplicarImpactoCompraGov($t, $efetiva->getAliquota($id), $efetiva->getValor($id), $vBC);
            }
        }

        // tributação regular
        $tributacaoRegular = null;
        foreach ($tributos as $id => $t) {
            if (isset($t->interno['tributacaoRegular'])) {
                list($cst, $cClassTrib, $aliquotaEfetiva, $valor) = $t->interno['tributacaoRegular'];
                if ($tributacaoRegular === null) {
                    $tributacaoRegular = new TributacaoRegularCalculada($cst, $cClassTrib);
                }
                $tributacaoRegular->definir($id, $aliquotaEfetiva, $valor);
            }
        }
        if ($tributacaoRegular !== null && $compraGov !== null) {
            $compraGov->zerar();
        }

        return new IbsCbsCalculado($item->getCst(), $item->getCClassTrib(), $vBC, $cbs, $ibsUf, $ibsMun, $tributacaoRegular, $compraGov);
    }

    /**
     * Redistribuição das alíquotas em compras governamentais a partir de 2027
     * (TributacaoCompraGovernamentalDomain.getValoresEfetivos).
     */
    private function valoresEfetivosCompraGov(CompraGovernamentalCalculada $compraGov, int $tpEnteGov, Decimal $pTransferencia, string $data, Decimal $vBC): CompraGovernamentalCalculada
    {
        if ($data < '2027-01-01') {
            return $compraGov;
        }
        $soma = $compraGov->getAliquota(Tributo::CBS)
            ->add($compraGov->getAliquota(Tributo::IBS_UF))
            ->add($compraGov->getAliquota(Tributo::IBS_MUN));
        $zero = Decimal::zero()->setScale(2);
        if (TipoEnteGovernamental::isUniao($tpEnteGov)) {
            return $this->compraGovComAliquotas($soma, $zero, $zero, $vBC);
        }
        $pCbs = $compraGov->getAliquota(Tributo::CBS);
        $pCbsFinal = A::aliquotaPublicada($pCbs->sub($pCbs->mul(A::percentualParaFracao($pTransferencia))));
        $recebedor = $soma->sub($pCbsFinal);
        if (TipoEnteGovernamental::isEstado($tpEnteGov)) {
            return $this->compraGovComAliquotas($pCbsFinal, $recebedor, $zero, $vBC);
        }
        if (TipoEnteGovernamental::isMunicipio($tpEnteGov)) {
            return $this->compraGovComAliquotas($pCbsFinal, $zero, $recebedor, $vBC);
        }
        return $this->compraGovComAliquotas($pCbsFinal, $zero, $zero, $vBC);
    }

    private function compraGovComAliquotas(Decimal $pCbs, Decimal $pIbsUf, Decimal $pIbsMun, Decimal $vBC): CompraGovernamentalCalculada
    {
        $resultado = new CompraGovernamentalCalculada();
        foreach ([Tributo::CBS => $pCbs, Tributo::IBS_UF => $pIbsUf, Tributo::IBS_MUN => $pIbsMun] as $tributo => $aliquota) {
            $resultado->definir($tributo, $aliquota, A::valorFiscal($vBC->mul(A::percentualParaFracao($aliquota))));
        }
        return $resultado;
    }

    private function aplicarImpactoCompraGov(TributoCalculado $tributo, Decimal $aliquotaEfetiva, Decimal $valor, Decimal $vBC)
    {
        $zero = Decimal::zero()->setScale(2);
        $reducao = $tributo->getReducao() ?: new GrupoReducao($zero, $zero);
        if (isset($tributo->interno['tributacaoRegular'])) {
            $tributo->setReducao(new GrupoReducao($zero, $zero));
            $tributo->setValor($zero->setScale(2));
            $tributo->interno['tributacaoRegular'][2] = $aliquotaEfetiva;
            $tributo->interno['tributacaoRegular'][3] = $valor;
            return;
        }
        $tributo->setReducao(new GrupoReducao($reducao->getPercentualReducao(), $aliquotaEfetiva));
        $diferimento = $tributo->getDiferimento();
        if ($diferimento === null) {
            $tributo->setValor($valor);
            return;
        }
        $bruto = A::valorFiscal($vBC->mul(A::percentualParaFracao($aliquotaEfetiva)));
        $vDif = A::valorFiscal($vBC->mul(A::percentualParaFracao($aliquotaEfetiva))->mul(A::percentualParaFracao($diferimento->getPercentual())));
        $tributo->setDiferimento(new GrupoDiferimento($diferimento->getPercentual(), $vDif));
        $devido = $bruto->sub($vDif);
        $tributo->setValor($devido->isNegative() ? $zero->setScale(2) : $devido);
    }

    // =================================================================== memória de cálculo

    /** Memória de cálculo de CBS/IBS (MemoriaCalculoService.gerarMemoriaCalculoCbsIbs). */
    private function memoriaCalculo(ClassificacaoTributaria $classificacao, TratamentoTributario $tratamento, TributoCalculado $resultado, Item $item, string $data): string
    {
        $reducao = $resultado->getReducao();
        $diferimento = $resultado->getDiferimento();
        return $this->preencherMemoria($classificacao, $data, [
            'tratamento' => $tratamento->getDescricao(),
            'base_calculo' => A::formatarBr($resultado->getBaseCalculo()),
            'aliquota_ad_valorem' => A::formatarBr($resultado->getAliquota(), 2, 4),
            'aliquota_ad_rem' => A::formatarBr(Decimal::zero(), 2, 4),
            'quantidade' => (string) $item->getQuantidade(),
            'unidade' => $item->getUnidade(),
            'percentual_reducao' => A::formatarBr($reducao ? $reducao->getPercentualReducao() : Decimal::zero(), 2, 4),
            'percentual_diferimento' => A::formatarBr($diferimento ? $diferimento->getPercentual() : Decimal::zero(), 2, 4),
            'valor_diferimento' => A::formatarBr($diferimento ? $diferimento->getValor() : Decimal::zero()),
            'aliquota_desoneracao' => A::formatarBr(Decimal::zero(), 2, 4),
            'montante_desoneracao' => A::formatarBr(Decimal::zero()),
        ]);
    }

    /** Memória de cálculo do Imposto Seletivo. */
    private function memoriaCalculoImpostoSeletivo(ClassificacaoTributaria $classificacao, TratamentoTributario $tratamento, ImpostoSeletivoCalculado $is, string $data): string
    {
        return $this->preencherMemoria($classificacao, $data, [
            'tratamento' => $tratamento->getDescricao(),
            'base_calculo' => A::formatarBr($is->getBaseCalculo()),
            'aliquota_ad_valorem' => A::formatarBr($is->getAliquotaAdValorem() ?: Decimal::zero(), 2, 4),
            'aliquota_ad_rem' => A::formatarBr($is->getAliquotaAdRem() ?: Decimal::zero(), 2, 4),
            'quantidade' => $is->getQuantidade() === null ? '' : (string) $is->getQuantidade(),
            'unidade' => (string) $is->getUnidade(),
        ]);
    }

    private function preencherMemoria(ClassificacaoTributaria $classificacao, string $data, array $valores): string
    {
        $texto = $classificacao->getMemoriaCalculo();
        if ($texto === null || trim($texto) === '') {
            return 'Texto de memória de cálculo não encontrado';
        }
        if ($this->dadosAbertos === null) {
            $this->dadosAbertos = new DadosAbertosService($this->base);
        }
        $valores['norma'] = (string) $this->dadosAbertos->fundamentacaoTextoCurto($classificacao->getId(), $data);
        $troca = [];
        foreach ($valores as $chave => $valor) {
            $troca['[' . $chave . ']'] = $valor;
        }
        return strtr($texto, $troca);
    }
}
