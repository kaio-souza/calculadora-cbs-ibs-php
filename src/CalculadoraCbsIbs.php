<?php

namespace CalculadoraCbsIbs;

use CalculadoraCbsIbs\Entities\ClassificacaoTributaria;
use CalculadoraCbsIbs\Entities\Municipio;
use CalculadoraCbsIbs\Entities\Nomenclatura;
use CalculadoraCbsIbs\Entities\SimplesNacional\AtividadeSimples;
use CalculadoraCbsIbs\Entities\SituacaoTributaria;
use CalculadoraCbsIbs\Entities\TratamentoTributario;
use CalculadoraCbsIbs\Enums\Tributo;
use CalculadoraCbsIbs\Exceptions\CalculadoraException;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Repositories\BaseDados;
use CalculadoraCbsIbs\Requests\BaseCalculo\BaseCalculoCibs;
use CalculadoraCbsIbs\Requests\BaseCalculo\BaseCalculoIsMercadorias;
use CalculadoraCbsIbs\Requests\BaseCalculo\BaseCalculoNfse;
use CalculadoraCbsIbs\Requests\BaseCalculo\ComponentesBaseCalculo;
use CalculadoraCbsIbs\Responses\BaseCalculo\ResultadoBaseCalculo;
use CalculadoraCbsIbs\Services\AtividadeSimplesService;
use CalculadoraCbsIbs\Services\BaseCalculoService;
use CalculadoraCbsIbs\Services\DadosAbertosService;
use CalculadoraCbsIbs\Services\XmlService;
use CalculadoraCbsIbs\Services\PedagioService;
use CalculadoraCbsIbs\Requests\Pedagio\OperacaoPedagio;
use CalculadoraCbsIbs\Services\NfseService;
use CalculadoraCbsIbs\Requests\BaseCalculo\BaseCalculoServicoNfse;
use CalculadoraCbsIbs\Requests\RegimeRegular\Operacao;
use CalculadoraCbsIbs\Requests\SimplesNacional\OperacaoSimples;
use CalculadoraCbsIbs\Requests\SimplesNacional\OperacaoSimplesNaoAssistida;
use CalculadoraCbsIbs\Responses\RegimeRegular\ResultadoOperacao;
use CalculadoraCbsIbs\Responses\SimplesNacional\ResultadoSimples;
use CalculadoraCbsIbs\Services\CalculoRegimeRegularService;
use CalculadoraCbsIbs\Services\CalculoSimplesNacionalService;

/**
 * Ponto de entrada da biblioteca: cálculo de CBS/IBS/IS (regime regular),
 * CBS/IBS do Simples Nacional e consultas às tabelas oficiais embarcadas.
 *
 *   $calc = new CalculadoraCbsIbs();
 *   $resultado = $calc->calcularRegimeRegular($operacao);
 *   echo $resultado->getTotalCbs();
 */
class CalculadoraCbsIbs
{
    /** @var BaseDados */
    private $base;
    /** @var CalculoRegimeRegularService|null */
    private $regimeRegular;
    /** @var CalculoSimplesNacionalService|null */
    private $simplesNacional;

    /**
     * @param BaseDados|null $base use para apontar outro diretório de dados (ex.: tabelas mais novas)
     */
    public function __construct(?BaseDados $base = null)
    {
        $this->base = $base ?: BaseDados::padrao();
    }

    // =================================================================== cálculo

    /**
     * CBS, IBS (UF/Mun) e Imposto Seletivo no regime regular.
     * Itens com problema não interrompem os demais: veja ResultadoItem::getEstado().
     *
     * @throws CalculadoraException erro global da operação (município, UF, tpDoc...)
     */
    public function calcularRegimeRegular(Operacao $operacao): ResultadoOperacao
    {
        if ($this->regimeRegular === null) {
            $this->regimeRegular = new CalculoRegimeRegularService($this->base);
        }
        return $this->regimeRegular->calcular($operacao);
    }

    /**
     * CBS e IBS de optante do Simples Nacional.
     *
     * @throws CalculadoraException erro global da operação (tpDoc, regime, parametrização...)
     */
    public function calcularSimplesNacional(OperacaoSimples $operacao): ResultadoSimples
    {
        if ($this->simplesNacional === null) {
            $this->simplesNacional = new CalculoSimplesNacionalService($this->base);
        }
        return $this->simplesNacional->calcular($operacao);
    }

    /**
     * CBS e IBS do Simples Nacional no cálculo NÃO ASSISTIDO: a linha de
     * alíquotas efetivas do contribuinte é informada e o par de cada item é
     * escolhido automaticamente (anexo, fator "r", sublimite, ISS). Aceita NFS-e.
     */
    public function calcularSimplesNacionalNaoAssistido(OperacaoSimplesNaoAssistida $operacao): ResultadoSimples
    {
        if ($this->simplesNacional === null) {
            $this->simplesNacional = new CalculoSimplesNacionalService($this->base);
        }
        return $this->simplesNacional->calcularNaoAssistido($operacao);
    }

    /** Atalho: JSON/array no formato da API oficial (OperacaoSimplesNaoAssistidaInput). */
    public function calcularSimplesNacionalNaoAssistidoDeArray(array $dados, bool $tolerante = true): ResultadoSimples
    {
        return $this->calcularSimplesNacionalNaoAssistido(OperacaoSimplesNaoAssistida::fromArray($dados, $tolerante));
    }

    /** Atalho: recebe o JSON/array no formato da API oficial (OperacaoInput). */
    public function calcularRegimeRegularDeArray(array $dados, bool $tolerante = true): ResultadoOperacao
    {
        return $this->calcularRegimeRegular(Operacao::fromArray($dados, $tolerante));
    }

    /** Atalho: recebe o JSON/array no formato da API oficial (OperacaoSimplesInput). */
    public function calcularSimplesNacionalDeArray(array $dados, bool $tolerante = true): ResultadoSimples
    {
        return $this->calcularSimplesNacional(OperacaoSimples::fromArray($dados, $tolerante));
    }

    // =================================================================== bases de cálculo

    /**
     * Base unificada de NF-e/NFC-e a partir dos componentes (baseRG, baseIS, baseSN).
     *
     * @param string|null $natureza ComponentesBaseCalculo::BEM ou ::SERVICO
     */
    public function calcularBaseUnificada(ComponentesBaseCalculo $componentes, int $anoFatoGerador, ?string $natureza, int $tpDoc = 55): ResultadoBaseCalculo
    {
        return (new BaseCalculoService())->unificada($componentes, $anoFatoGerador, $natureza, $tpDoc);
    }

    /** Atalho no formato da API (anoFatoGerador, tipoDocumento, natureza + componentes no mesmo nível). */
    public function calcularBaseUnificadaDeArray(array $dados): ResultadoBaseCalculo
    {
        return $this->calcularBaseUnificada(
            ComponentesBaseCalculo::fromArray($dados),
            (int) (isset($dados['anoFatoGerador']) ? $dados['anoFatoGerador'] : 0),
            isset($dados['natureza']) ? strtoupper((string) $dados['natureza']) : null,
            (int) (isset($dados['tipoDocumento']) ? $dados['tipoDocumento'] : 0)
        );
    }

    /** Base unificada da NFS-e (baseRG e baseSN). */
    public function calcularBaseNfse(BaseCalculoNfse $entrada): ResultadoBaseCalculo
    {
        return (new BaseCalculoService())->nfse($entrada);
    }

    /** Base de CBS/IBS por valores que integram/não integram (art. 12 da LC 214/2025). */
    public function calcularBaseCibs(BaseCalculoCibs $entrada): Decimal
    {
        return (new BaseCalculoService())->cibs($entrada);
    }

    /** Base do Imposto Seletivo sobre mercadorias. */
    public function calcularBaseImpostoSeletivo(BaseCalculoIsMercadorias $entrada): Decimal
    {
        return (new BaseCalculoService())->impostoSeletivoMercadorias($entrada);
    }

    // =================================================================== XML dos DF-e

    /**
     * Gera o XML dos grupos de tributação (IS/IBSCBS/totais/gCompraGov) no
     * leiaute do documento: nfe, nfce, cte, cte-simplificado, bpe, bpe-tm, nf3e.
     *
     * @param ResultadoOperacao|array $resultado resultado do cálculo (ou ROC em array)
     */
    public function gerarXml($resultado, string $documento): string
    {
        return (new XmlService())->gerar($resultado, $documento);
    }

    /**
     * Valida um XML contra o XSD oficial (subtipo 'grupo' ou 'nota'). Requer ext-dom.
     * Documentos: nfe, nfce, nfse, cte, cte-simplificado, bpe, bpe-tm, nf3e.
     */
    public function validarXml(string $xml, string $documento, string $subtipo = XmlService::GRUPO): bool
    {
        return (new XmlService())->validar($xml, $documento, $subtipo);
    }

    // =================================================================== pedágio

    /** CBS/IBS de pedágio rateados por trecho. */
    public function calcularPedagio(OperacaoPedagio $operacao): \CalculadoraCbsIbs\Responses\Pedagio\ResultadoPedagio
    {
        return (new PedagioService($this->base))->calcular($operacao);
    }

    // =================================================================== NFS-e

    /** Serviço com as funcionalidades específicas da NFS-e (base de serviço, cIndOp, locais...). */
    public function nfse(): NfseService
    {
        return new NfseService($this->base);
    }

    /** Base de cálculo de serviço na NFS-e. */
    public function calcularBaseServicoNfse(BaseCalculoServicoNfse $entrada): Decimal
    {
        return $this->nfse()->baseCalculo($entrada);
    }

    // =================================================================== consultas ("dados abertos")

    /**
     * Todas as consultas de /calculadora/dados-abertos/* (UFs, municípios, CSTs,
     * cClassTrib, NCM/NBS, fundamentações, alíquotas, redutores, grupos de DF-e,
     * atores, nomenclatura...), no formato JSON da API oficial.
     */
    public function dadosAbertos(): DadosAbertosService
    {
        return new DadosAbertosService($this->base);
    }

    public function getBaseDados(): BaseDados
    {
        return $this->base;
    }

    /** Versão das tabelas embarcadas (ex.: ['versao' => 'V0074', 'data' => '2026-11-26', ...]). */
    public function versaoBaseDados(): array
    {
        return $this->base->versao();
    }

    /** @return ClassificacaoTributaria|null */
    public function classificacaoTributaria(string $cClassTrib, string $data, int $tributo = Tributo::CBS)
    {
        return $this->base->classificacaoTributaria($cClassTrib, $tributo, $data);
    }

    /** @return ClassificacaoTributaria[] */
    public function classificacoesTributarias(string $data, int $tributo = Tributo::CBS): array
    {
        return $this->base->classificacoesVigentes($data, $tributo);
    }

    /** @return TratamentoTributario|null */
    public function tratamentoTributario(string $cClassTrib, string $data, int $tributo = Tributo::CBS)
    {
        $classificacao = $this->classificacaoTributaria($cClassTrib, $data, $tributo);
        return $classificacao ? $this->base->tratamentoDaClassificacao($classificacao->getId(), $data) : null;
    }

    /** @return SituacaoTributaria|null */
    public function situacaoTributaria(string $cst, string $data, int $tributo = Tributo::CBS)
    {
        return $this->base->situacaoTributaria($cst, $tributo, $data);
    }

    /** @return Nomenclatura|null */
    public function ncm(string $codigo, ?string $data = null)
    {
        return $this->base->ncm($codigo, $data);
    }

    /** @return Nomenclatura|null */
    public function nbs(string $codigo, ?string $data = null)
    {
        return $this->base->nbs($codigo, $data);
    }

    /** @return Municipio|null */
    public function municipio(int $codigoIbge, ?string $data = null)
    {
        return $this->base->municipio($codigoIbge, $data);
    }

    /** Alíquota de referência (%) do tributo na data. @return Decimal|null */
    public function aliquotaReferencia(int $tributo, string $data)
    {
        return $this->base->aliquotaReferencia($tributo, $data);
    }

    /** Percentual de redução (%) do cClassTrib para o tributo. @return Decimal|null */
    public function percentualReducao(string $cClassTrib, string $data, int $tributo = Tributo::CBS)
    {
        $classificacao = $this->classificacaoTributaria($cClassTrib, $data);
        return $classificacao ? $this->base->percentualReducao($classificacao->getId(), $tributo, $data) : null;
    }

    /** @return AtividadeSimples[] */
    public function atividadesSimplesNacional(string $data): array
    {
        return $this->base->atividadesSimples($data);
    }

    /**
     * Consulta de atividades do Simples com disponibilidade (GET /simples-nacional/atividades).
     *
     * @param string[]|null $anexosConfigurados
     */
    public function consultarAtividadesSimplesNacional(string $data, ?array $anexosConfigurados = null, ?int $tpDoc = null, ?string $cClassTrib = null): array
    {
        return (new AtividadeSimplesService($this->base))->listar($data, $anexosConfigurados, $tpDoc, $cClassTrib);
    }
}
