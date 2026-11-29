<?php

namespace CalculadoraCbsIbs\Repositories;

use CalculadoraCbsIbs\Entities\ClassificacaoTributaria;
use CalculadoraCbsIbs\Entities\Municipio;
use CalculadoraCbsIbs\Entities\Nomenclatura;
use CalculadoraCbsIbs\Entities\SimplesNacional\AtividadeSimples;
use CalculadoraCbsIbs\Entities\SimplesNacional\RegimeApuracao;
use CalculadoraCbsIbs\Entities\SimplesNacional\TipoReceitaBruta;
use CalculadoraCbsIbs\Entities\SituacaoTributaria;
use CalculadoraCbsIbs\Entities\TipoDfe;
use CalculadoraCbsIbs\Entities\TratamentoTributario;
use CalculadoraCbsIbs\Entities\Vigencia;
use CalculadoraCbsIbs\Enums\Tributo;
use CalculadoraCbsIbs\Exceptions\CalculoException;
use CalculadoraCbsIbs\Helpers\Decimal;

/**
 * Acesso às tabelas de referência da Receita Federal, exportadas do SQLite
 * oficial para arquivos PHP em src/Resources/dados (ver bin/gerar-dados.py).
 *
 * Os arquivos são carregados sob demanda (e ficam no OPcache); as consultas
 * reproduzem as queries dos repositórios Java, inclusive as regras de vigência.
 */
class BaseDados
{
    /** @var string */
    private $diretorio;
    /** @var array<string, array> */
    private $tabelas = [];
    /** @var array<string, array> */
    private $indices = [];
    /** @var array<string, mixed> */
    private $memo = [];

    /** @var BaseDados|null */
    private static $padrao;

    public function __construct(?string $diretorio = null)
    {
        $this->diretorio = rtrim($diretorio ?: __DIR__ . '/../Resources/dados', '/\\');
    }

    /** Instância compartilhada com os dados embarcados na biblioteca. */
    public static function padrao(): self
    {
        if (self::$padrao === null) {
            self::$padrao = new self();
        }
        return self::$padrao;
    }

    // =================================================================== infraestrutura

    /** Linhas brutas de uma tabela (chaveadas pela PK quando simples). */
    public function tabela(string $nome): array
    {
        if (!isset($this->tabelas[$nome])) {
            $arquivo = $this->diretorio . '/' . $nome . '.php';
            if (!is_file($arquivo)) {
                throw new CalculoException("Tabela de referência '{$nome}' não encontrada em {$this->diretorio}.");
            }
            $this->tabelas[$nome] = require $arquivo;
        }
        return $this->tabelas[$nome];
    }

    /** Linhas agrupadas pelo valor de uma coluna. */
    protected function indice(string $tabela, string $coluna): array
    {
        $chave = $tabela . '.' . $coluna;
        if (!isset($this->indices[$chave])) {
            $indice = [];
            foreach ($this->tabela($tabela) as $linha) {
                $indice[(string) $linha[$coluna]][] = $linha;
            }
            $this->indices[$chave] = $indice;
        }
        return $this->indices[$chave];
    }

    /** Linhas cujo valor da coluna é igual ao informado (usa índice em memória). */
    public function linhasPor(string $tabela, string $coluna, $valor): array
    {
        $indice = $this->indice($tabela, $coluna);
        $valor = (string) $valor;
        return isset($indice[$valor]) ? $indice[$valor] : [];
    }

    protected static function vigente(array $linha, string $prefixo, string $data): bool
    {
        $inicio = $linha[$prefixo . '_INICIO_VIGENCIA'];
        $fim = $linha[$prefixo . '_FIM_VIGENCIA'];
        return substr((string) $inicio, 0, 10) <= $data && ($fim === null || $fim === '' || substr((string) $fim, 0, 10) >= $data);
    }

    private function lembrar(string $chave, callable $fn)
    {
        if (!array_key_exists($chave, $this->memo)) {
            $this->memo[$chave] = $fn();
        }
        return $this->memo[$chave];
    }

    // =================================================================== versão

    /** Versão da base de dados embarcada (ex.: ['versao' => 'V0074', 'data' => '2026-11-26', ...]). */
    public function versao(): array
    {
        $linhas = $this->tabela('VERSAO_BASE_DADO');
        $ultima = end($linhas);
        return [
            'versao' => $ultima['VRBD_VERSAO_BASE_DADO'],
            'data' => substr($ultima['VRBD_DATA'], 0, 10),
            'descricao' => $ultima['VRBD_DESCRICAO'],
        ];
    }

    // =================================================================== localidade

    /** @return Municipio|null */
    public function municipio(int $codigo, ?string $data = null)
    {
        $linhas = $this->tabela('MUNICIPIO');
        if (!isset($linhas[$codigo])) {
            return null;
        }
        $linha = $linhas[$codigo];
        if ($data !== null && !self::vigente($linha, 'MUNI', $data)) {
            return null;
        }
        $ufs = $this->tabela('UF');
        $sigla = isset($ufs[$linha['MUNI_UF_CD']]) ? $ufs[$linha['MUNI_UF_CD']]['UF_SIGLA'] : null;
        return Municipio::fromRow($linha, $sigla);
    }

    /** @return int|null código IBGE da UF */
    public function codigoUf(string $sigla)
    {
        $linhas = $this->linhasPor('UF', 'UF_SIGLA', strtoupper(trim($sigla)));
        return $linhas ? (int) $linhas[0]['UF_CD'] : null;
    }

    // =================================================================== nomenclaturas

    /** @return Nomenclatura|null */
    public function ncm(string $codigo, ?string $data = null)
    {
        return $this->nomenclatura('NCM', 'NCM', $codigo, $data);
    }

    /** @return Nomenclatura|null */
    public function nbs(string $codigo, ?string $data = null)
    {
        return $this->nomenclatura('NBS', 'NBS', $codigo, $data);
    }

    private function nomenclatura(string $tabela, string $prefixo, string $codigo, ?string $data = null)
    {
        $linhas = $this->tabela($tabela);
        if (!isset($linhas[$codigo])) {
            return null;
        }
        $linha = $linhas[$codigo];
        if ($data !== null && !self::vigente($linha, $prefixo, $data)) {
            return null;
        }
        return new Nomenclatura(
            $tabela,
            (string) $linha[$prefixo . '_CD'],
            (string) $linha[$prefixo . '_DESCRICAO'],
            new Vigencia($linha[$prefixo . '_INICIO_VIGENCIA'], $linha[$prefixo . '_FIM_VIGENCIA'])
        );
    }

    // =================================================================== anexos (NCM/NBS aplicável)

    const ANEXO = [
        'NCM' => ['NCM_APLICAVEL', 'NCMA', 'NCMA_NCM_CD', 'NCMA_CLTR_ID', 'EXCECAO_NCM_APLICAVEL', 'ENCM', 'ENCM_NCM_CD', 'ENCM_NCMA_ID'],
        'NBS' => ['NBS_APLICAVEL', 'NBSA', 'NBSA_NBS_CD', 'NBSA_CLTR_ID', 'EXCECAO_NBS_APLICAVEL', 'ENBS', 'ENBS_NBS_CD', 'ENBS_NBSA_ID'],
    ];

    /** A classificação possui anexo de NCM/NBS vigente? ($tipo = 'NCM' ou 'NBS') */
    public function classificacaoPossuiAnexo(string $tipo, int $idClassificacao, string $data): bool
    {
        list($tabela, $prefixo, , $colCltr) = self::ANEXO[$tipo];
        foreach ($this->linhasPor($tabela, $colCltr, $idClassificacao) as $linha) {
            if (self::vigente($linha, $prefixo, $data)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Crítica do código contra o anexo da classificação (tabela-verdade de
     * NcmAplicavelService/NbsAplicavelService): aceita quando há vínculo vigente
     * cobrindo o código (por prefixo) e, se houver exceção vigente cobrindo-o,
     * quando existir vínculo sem exceção vigente.
     */
    public function codigoAplicavelAoAnexo(string $tipo, string $codigo, int $idClassificacao, string $data): bool
    {
        list($tabela, $prefixo, $colCodigo, $colCltr, $tabelaExc, $prefixoExc, $colCodigoExc, $colVinculoExc) = self::ANEXO[$tipo];
        $cobertos = [];
        foreach ($this->linhasPor($tabela, $colCltr, $idClassificacao) as $linha) {
            if (strpos($codigo, (string) $linha[$colCodigo]) === 0) {
                $cobertos[] = $linha;
            }
        }
        $temAplicavel = false;
        $temExcecao = false;
        $temSemExcecao = false;
        foreach ($cobertos as $vinculo) {
            $excecoes = $this->linhasPor($tabelaExc, $colVinculoExc, $vinculo[$prefixo . '_ID']);
            foreach ($excecoes as $e) {
                if (strpos($codigo, (string) $e[$colCodigoExc]) === 0 && self::vigente($e, $prefixoExc, $data)) {
                    $temExcecao = true;
                }
            }
            if (!self::vigente($vinculo, $prefixo, $data)) {
                continue;
            }
            $temAplicavel = true;
            if (!$excecoes) {
                $temSemExcecao = true;
            }
            foreach ($excecoes as $e) {
                if (!self::vigente($e, $prefixoExc, $data)) {
                    $temSemExcecao = true;
                }
            }
        }
        return $temAplicavel && !($temExcecao && !$temSemExcecao);
    }

    // =================================================================== documento fiscal

    /**
     * Tipo de DF-e pelo modelo (tpDoc: 55, 65, 91...).
     *
     * @return TipoDfe|null
     */
    public function tipoDfePorModelo(int $tpDoc, string $data)
    {
        foreach ($this->linhasPor('TIPO_DFE', 'TPDF_TIPO', $tpDoc) as $linha) {
            if (self::vigente($linha, 'TPDF', $data)) {
                return TipoDfe::fromRow($linha);
            }
        }
        return null;
    }

    public function classificacaoVinculadaAoTipoDfe(int $idClassificacao, int $idTipoDfe, string $data): bool
    {
        foreach ($this->linhasPor('TIPO_DFE_CLASSIFICACAO', 'TDCL_CLTR_ID', $idClassificacao) as $linha) {
            if ((int) $linha['TDCL_TPDF_ID'] === $idTipoDfe && self::vigente($linha, 'TDCL', $data)) {
                return true;
            }
        }
        return false;
    }

    // =================================================================== CST / cClassTrib

    /**
     * CST vigente para o tributo (TRIBUTO_SITUACAO_TRIBUTARIA).
     *
     * @return SituacaoTributaria|null
     */
    public function situacaoTributaria(string $cst, int $idTributo, string $data)
    {
        return $this->lembrar("sitr|$cst|$idTributo|$data", function () use ($cst, $idTributo, $data) {
            foreach ($this->linhasPor('SITUACAO_TRIBUTARIA', 'SITR_CD', $cst) as $linha) {
                if (self::vigente($linha, 'SITR', $data) && $this->situacaoPertenceAoTributo((int) $linha['SITR_ID'], $idTributo, $data)) {
                    return SituacaoTributaria::fromRow($linha);
                }
            }
            return null;
        });
    }

    /** @return SituacaoTributaria|null */
    public function situacaoTributariaPorId(int $id)
    {
        $linhas = $this->tabela('SITUACAO_TRIBUTARIA');
        return isset($linhas[$id]) ? SituacaoTributaria::fromRow($linhas[$id]) : null;
    }

    private function situacaoPertenceAoTributo(int $idSituacao, int $idTributo, string $data): bool
    {
        foreach ($this->linhasPor('TRIBUTO_SITUACAO_TRIBUTARIA', 'TRST_SITR_ID', $idSituacao) as $linha) {
            if ((int) $linha['TRST_TBTO_ID'] === $idTributo && self::vigente($linha, 'TRST', $data)) {
                $tributos = $this->tabela('TRIBUTO');
                return isset($tributos[$idTributo]) && self::vigente($tributos[$idTributo], 'TBTO', $data);
            }
        }
        return false;
    }

    /**
     * cClassTrib vigente para o tributo (CBS/IBS = 2, IS = 1).
     *
     * @return ClassificacaoTributaria|null
     */
    public function classificacaoTributaria(string $codigo, int $idTributo, string $data)
    {
        return $this->lembrar("cltr|$codigo|$idTributo|$data", function () use ($codigo, $idTributo, $data) {
            foreach ($this->linhasPor('CLASSIFICACAO_TRIBUTARIA', 'CLTR_CD', $codigo) as $linha) {
                if (!self::vigente($linha, 'CLTR', $data)) {
                    continue;
                }
                $situacoes = $this->tabela('SITUACAO_TRIBUTARIA');
                $idSituacao = (int) $linha['CLTR_SITR_ID'];
                if (!isset($situacoes[$idSituacao]) || !self::vigente($situacoes[$idSituacao], 'SITR', $data)) {
                    continue;
                }
                if ($this->situacaoPertenceAoTributo($idSituacao, $idTributo, $data)) {
                    return ClassificacaoTributaria::fromRow($linha);
                }
            }
            return null;
        });
    }

    /** @return ClassificacaoTributaria|null */
    public function classificacaoTributariaPorId(int $id)
    {
        $linhas = $this->tabela('CLASSIFICACAO_TRIBUTARIA');
        return isset($linhas[$id]) ? ClassificacaoTributaria::fromRow($linhas[$id]) : null;
    }

    /**
     * Todas as classificações vigentes (para montar combos/telas).
     *
     * @return ClassificacaoTributaria[]
     */
    public function classificacoesVigentes(string $data, int $idTributo = Tributo::CBS): array
    {
        $resultado = [];
        foreach ($this->tabela('CLASSIFICACAO_TRIBUTARIA') as $linha) {
            $c = $this->classificacaoTributaria((string) $linha['CLTR_CD'], $idTributo, $data);
            if ($c !== null && $c->getId() === (int) $linha['CLTR_ID']) {
                $resultado[$c->getCodigo()] = $c;
            }
        }
        ksort($resultado);
        return array_values($resultado);
    }

    /** CST (código) da classificação. */
    public function cstDaClassificacao(ClassificacaoTributaria $classificacao): string
    {
        $situacoes = $this->tabela('SITUACAO_TRIBUTARIA');
        return (string) $situacoes[$classificacao->getIdSituacaoTributaria()]['SITR_CD'];
    }

    /**
     * Tratamento tributário vigente vinculado à classificação.
     *
     * @return TratamentoTributario|null
     */
    public function tratamentoDaClassificacao(int $idClassificacao, string $data)
    {
        return $this->lembrar("trtr|$idClassificacao|$data", function () use ($idClassificacao, $data) {
            foreach ($this->linhasPor('TRATAMENTO_CLASSIFICACAO', 'TRCL_CLTR_ID', $idClassificacao) as $linha) {
                if (self::vigente($linha, 'TRCL', $data)) {
                    $tratamentos = $this->tabela('TRATAMENTO_TRIBUTARIO');
                    $id = (int) $linha['TRCL_TRTR_ID'];
                    return isset($tratamentos[$id]) ? TratamentoTributario::fromRow($tratamentos[$id]) : null;
                }
            }
            return null;
        });
    }

    // =================================================================== alíquotas

    /** Percentual de redução (em %) da classificação para o tributo. @return Decimal|null */
    public function percentualReducao(int $idClassificacao, int $idTributo, string $data)
    {
        foreach ($this->linhasPor('PERCENTUAL_REDUCAO', 'PERE_CLTR_ID', $idClassificacao) as $linha) {
            if ((int) $linha['PERE_TBTO_ID'] === $idTributo && self::vigente($linha, 'PERE', $data)) {
                return Decimal::ofNullable($linha['PERE_VALOR']);
            }
        }
        return null;
    }

    /** Alíquota de referência (em %). @return Decimal|null */
    public function aliquotaReferencia(int $idTributo, string $data)
    {
        foreach ($this->linhasPor('ALIQUOTA_REFERENCIA', 'ALRE_TBTO_ID', $idTributo) as $linha) {
            if (self::vigente($linha, 'ALRE', $data)) {
                return Decimal::ofNullable($linha['ALRE_VALOR']);
            }
        }
        return null;
    }

    /**
     * Alíquota padrão do ente (em %): referência ajustada pela ALIQUOTA_PADRAO
     * (acréscimo, decréscimo ou substituição) quando houver.
     *
     * @return Decimal|null nulo quando não há alíquota de referência vigente
     */
    public function aliquotaPadrao(int $idTributo, $codigoUf, $codigoMunicipio, string $data)
    {
        foreach ($this->linhasPor('ALIQUOTA_REFERENCIA', 'ALRE_TBTO_ID', $idTributo) as $referencia) {
            if (!self::vigente($referencia, 'ALRE', $data) || $referencia['ALRE_VALOR'] === null) {
                continue;
            }
            $valorReferencia = Decimal::of($referencia['ALRE_VALOR']);
            foreach ($this->linhasPor('ALIQUOTA_PADRAO', 'ALPA_ALRE_ID', $referencia['ALRE_ID']) as $padrao) {
                $munOk = $codigoMunicipio === null ? $padrao['ALPA_MUNI_CD'] === null : (int) $padrao['ALPA_MUNI_CD'] === (int) $codigoMunicipio;
                $ufOk = $codigoUf === null ? $padrao['ALPA_UF_CD'] === null : (int) $padrao['ALPA_UF_CD'] === (int) $codigoUf;
                if (!$munOk || !$ufOk || !self::vigente($padrao, 'ALPA', $data) || $padrao['ALPA_VALOR'] === null) {
                    continue;
                }
                $valor = Decimal::of($padrao['ALPA_VALOR']);
                switch (strtoupper((string) $padrao['ALPA_FORMA_APLICACAO'])) {
                    case 'ACRESCIMO':
                        $valor = $valorReferencia->add($valor);
                        break;
                    case 'DECRESCIMO':
                        $valor = $valorReferencia->sub($valor);
                        break;
                    case 'SUBSTITUICAO':
                        break;
                    default:
                        throw new CalculoException('Forma de aplicação da alíquota padrão não tratada: ' . $padrao['ALPA_FORMA_APLICACAO']);
                }
                if ($valor->isNegative()) {
                    throw new CalculoException('Alíquota padrão aplicável negativa.');
                }
                return $valor;
            }
            return $valorReferencia;
        }
        return null;
    }

    /** Alíquota ad valorem (em %) vinculada diretamente à classificação (fixa/setorial). @return Decimal|null */
    public function aliquotaAdValoremPorClassificacao(int $idTributo, int $idClassificacao, string $data)
    {
        foreach ($this->linhasPor('ALIQUOTA_AD_VALOREM', 'AADV_CLTR_ID', $idClassificacao) as $linha) {
            if ((int) $linha['AADV_TBTO_ID'] === $idTributo && self::vigente($linha, 'AADV', $data)) {
                return Decimal::ofNullable($linha['AADV_VALOR']);
            }
        }
        return null;
    }

    /**
     * Alíquota ad valorem por NCM (prefixo mais longo, respeitando exceções).
     *
     * @return array|null ['valor' => Decimal|null] ou nulo se não houver registro
     */
    public function aliquotaAdValoremProduto(string $ncm, int $idTributo, string $data)
    {
        $registro = $this->buscarPorPrefixo(
            $ncm, $idTributo, $data, 'NCM', 'ALIQUOTA_AD_VALOREM_PRODUTO', 'AAVP', 'AAVP_NCM_CD', 'AAVP_AADV_ID',
            'ALIQUOTA_AD_VALOREM', 'AADV', 'EXCECAO_AD_VALOREM_PRODUTO', 'EAVP', 'EAVP_NCM_CD', 'EAVP_AAVP_ID'
        );
        return $registro === null ? null : ['valor' => Decimal::ofNullable($registro['AADV_VALOR'])];
    }

    /**
     * Alíquota ad rem por NCM.
     *
     * @return array|null ['valor' => Decimal|null, 'unidade' => string|null]
     */
    public function aliquotaAdRemProduto(string $ncm, int $idTributo, string $data)
    {
        $registro = $this->buscarPorPrefixo(
            $ncm, $idTributo, $data, 'NCM', 'ALIQUOTA_AD_REM_PRODUTO', 'AARP', 'AARP_NCM_CD', 'AARP_AARE_ID',
            'ALIQUOTA_AD_REM', 'AARE', 'EXCECAO_AD_REM_PRODUTO', 'EARP', 'EARP_NCM_CD', 'EARP_AARP_ID'
        );
        if ($registro === null) {
            return null;
        }
        $unidades = $this->tabela('UNIDADE_MEDIDA');
        $idUnidade = $registro['AARE_UNMD_ID'];
        return [
            'valor' => Decimal::ofNullable($registro['AARE_VALOR']),
            'unidade' => isset($unidades[$idUnidade]) ? $unidades[$idUnidade]['UNMD_SIGLA'] : null,
        ];
    }

    /**
     * Alíquota ad valorem por NBS, opcionalmente filtrada pela classificação.
     *
     * @return array|null ['valor' => Decimal|null]
     */
    public function aliquotaAdValoremServico(string $nbs, int $idTributo, string $data, ?int $idClassificacao = null)
    {
        $registro = $this->buscarPorPrefixo(
            $nbs, $idTributo, $data, 'NBS', 'ALIQUOTA_AD_VALOREM_SERVICO', 'AAVS', 'AAVS_NBS_CD', 'AAVS_AADV_ID',
            'ALIQUOTA_AD_VALOREM', 'AADV', 'EXCECAO_AD_VALOREM_SERVICO', 'EAVS', 'EAVS_NBS_CD', 'EAVS_AAVS_ID',
            $idClassificacao
        );
        return $registro === null ? null : ['valor' => Decimal::ofNullable($registro['AADV_VALOR'])];
    }

    /**
     * Consulta genérica "código mais específico por prefixo" usada pelas
     * alíquotas por NCM/NBS (reproduz as queries JPQL com SUBSTRING/NOT EXISTS).
     */
    private function buscarPorPrefixo(
        string $codigo,
        int $idTributo,
        string $data,
        string $tabelaNomenclatura,
        string $tabelaVinculo,
        string $prefixoVinculo,
        string $colunaCodigo,
        string $colunaAliquota,
        string $tabelaAliquota,
        string $prefixoAliquota,
        string $tabelaExcecao,
        string $prefixoExcecao,
        string $colunaCodigoExcecao,
        string $colunaVinculoExcecao,
        ?int $idClassificacao = null
    ) {
        $nomenclaturas = $this->tabela($tabelaNomenclatura);
        if (!isset($nomenclaturas[$codigo])) {
            return null;
        }
        $aliquotas = $this->tabela($tabelaAliquota);
        $excecoes = $this->tabela($tabelaExcecao);
        $melhor = null;
        foreach ($this->tabela($tabelaVinculo) as $vinculo) {
            $codigoVinculo = (string) $vinculo[$colunaCodigo];
            if (strpos($codigo, $codigoVinculo) !== 0 || !self::vigente($vinculo, $prefixoVinculo, $data)) {
                continue;
            }
            $idAliquota = $vinculo[$colunaAliquota];
            if (!isset($aliquotas[$idAliquota]) || (int) $aliquotas[$idAliquota][$prefixoAliquota . '_TBTO_ID'] !== $idTributo) {
                continue;
            }
            if ($idClassificacao !== null && (int) $aliquotas[$idAliquota][$prefixoAliquota . '_CLTR_ID'] !== $idClassificacao) {
                continue;
            }
            $idVinculo = $vinculo[$prefixoVinculo . '_ID'];
            foreach ($excecoes as $excecao) {
                if ((string) $excecao[$colunaVinculoExcecao] !== (string) $idVinculo || !self::vigente($excecao, $prefixoExcecao, $data)) {
                    continue;
                }
                $codigoExcecao = (string) $excecao[$colunaCodigoExcecao];
                if (strpos($codigo, $codigoExcecao) === 0 || strpos($codigoVinculo, $codigoExcecao) === 0) {
                    continue 2;
                }
            }
            if ($melhor === null || strlen($codigoVinculo) > strlen($melhor[0])) {
                $melhor = [$codigoVinculo, $aliquotas[$idAliquota]];
            }
        }
        return $melhor === null ? null : $melhor[1];
    }

    // =================================================================== compras governamentais

    /** Percentual do redutor de compra governamental (em %). @return Decimal|null */
    public function redutorCompraGovernamental(string $data)
    {
        foreach ($this->tabela('REDUTOR_COMPRA_GOVERNAMENTAL') as $linha) {
            if (self::vigente($linha, 'RCGO', $data)) {
                return Decimal::ofNullable($linha['RCGO_VALOR']);
            }
        }
        return null;
    }

    /** Percentual de transferência da CBS para o ente comprador (em %). @return Decimal|null */
    public function transferenciaCbs(string $data)
    {
        foreach ($this->tabela('TRANSFERENCIA_CBS_ENTE_GOV') as $linha) {
            if (self::vigente($linha, 'TCEG', $data)) {
                return Decimal::ofNullable($linha['TCEG_VALOR']);
            }
        }
        return null;
    }

    // =================================================================== Simples Nacional

    /**
     * cClassTrib vigentes do grupo da CBS (mais recente primeiro).
     *
     * @return ClassificacaoTributaria[]
     */
    public function classificacoesSimples(string $codigo, string $data): array
    {
        $resultado = [];
        foreach ($this->linhasPor('CLASSIFICACAO_TRIBUTARIA', 'CLTR_CD', $codigo) as $linha) {
            if (self::vigente($linha, 'CLTR', $data) && $this->situacaoDoTributoQualquerVigencia((int) $linha['CLTR_SITR_ID'], Tributo::CBS)) {
                $resultado[] = $linha;
            }
        }
        usort($resultado, function ($a, $b) {
            return strcmp($b['CLTR_INICIO_VIGENCIA'], $a['CLTR_INICIO_VIGENCIA']);
        });
        return array_map([ClassificacaoTributaria::class, 'fromRow'], $resultado);
    }

    private function situacaoDoTributoQualquerVigencia(int $idSituacao, int $idTributo): bool
    {
        foreach ($this->linhasPor('TRIBUTO_SITUACAO_TRIBUTARIA', 'TRST_SITR_ID', $idSituacao) as $linha) {
            if ((int) $linha['TRST_TBTO_ID'] === $idTributo) {
                return true;
            }
        }
        return false;
    }

    /** cClassTrib (grupo CBS) admissível no modelo de documento (tpDoc). */
    public function classificacaoSimplesAdmiteTpDoc(string $codigo, int $tpDoc, string $data): bool
    {
        $tipos = $this->tabela('TIPO_DFE');
        foreach ($this->linhasPor('CLASSIFICACAO_TRIBUTARIA', 'CLTR_CD', $codigo) as $classificacao) {
            if (!$this->situacaoDoTributoQualquerVigencia((int) $classificacao['CLTR_SITR_ID'], Tributo::CBS)) {
                continue;
            }
            foreach ($this->linhasPor('TIPO_DFE_CLASSIFICACAO', 'TDCL_CLTR_ID', $classificacao['CLTR_ID']) as $vinculo) {
                $tipo = isset($tipos[$vinculo['TDCL_TPDF_ID']]) ? $tipos[$vinculo['TDCL_TPDF_ID']] : null;
                if ($tipo !== null && (int) $tipo['TPDF_TIPO'] === $tpDoc
                    && self::vigente($vinculo, 'TDCL', $data) && self::vigente($tipo, 'TPDF', $data)) {
                    return true;
                }
            }
        }
        return false;
    }

    /** cClassTrib com tratamento "possui ajuste" (não implementado pela calculadora oficial). */
    public function classificacaoSimplesNaoImplementada(string $codigo, string $data): bool
    {
        foreach ($this->linhasPor('CLASSIFICACAO_TRIBUTARIA', 'CLTR_CD', $codigo) as $classificacao) {
            if (!self::vigente($classificacao, 'CLTR', $data)
                || !$this->situacaoDoTributoQualquerVigencia((int) $classificacao['CLTR_SITR_ID'], Tributo::CBS)) {
                continue;
            }
            $tratamento = $this->tratamentoDaClassificacao((int) $classificacao['CLTR_ID'], $data);
            if ($tratamento !== null && $tratamento->possuiAjuste() && $tratamento->getVigencia()->vigenteEm($data)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Efeito do tpRBSN. Sem vocabulário: só as linhas padrão (endpoint clássico).
     * Com vocabulário (CRT/NFSE): a linha do vocabulário, se houver; senão a padrão.
     *
     * @return TipoReceitaBruta|null
     */
    public function tipoReceitaBruta(int $tpRBSN, string $data, ?string $vocabulario = null)
    {
        $padrao = null;
        foreach ($this->linhasPor('TIPO_RECEITA_BRUTA_SIMPLES_NACIONAL', 'TRBS_CD', $tpRBSN) as $linha) {
            if (!self::vigente($linha, 'TRBS', $data)) {
                continue;
            }
            if ($vocabulario !== null && $linha['TRBS_VOCABULARIO_REGIME'] === $vocabulario) {
                return TipoReceitaBruta::fromRow($linha);
            }
            if ($linha['TRBS_VOCABULARIO_REGIME'] === null && $padrao === null) {
                $padrao = TipoReceitaBruta::fromRow($linha);
            }
        }
        return $padrao;
    }

    /**
     * Situações do ISS que decidem o par de alíquotas do Simples (ordem de avaliação).
     *
     * @return array[] [['campo' => 'tribISSQN', 'valor' => 2, 'regra' => 'ISS_NAO_INCIDE', 'tipo' => 'SEM_REDISTRIBUICAO'], ...]
     */
    public function situacoesIssParAliquotaSimples(string $data): array
    {
        $linhas = [];
        foreach ($this->tabela('SITUACAO_ISS_PAR_ALIQUOTA_SIMPLES_NACIONAL') as $linha) {
            if (self::vigente($linha, 'SIPA', $data)) {
                $linhas[] = $linha;
            }
        }
        usort($linhas, function ($a, $b) {
            return [$a['SIPA_ORDEM'], $a['SIPA_ID']] <=> [$b['SIPA_ORDEM'], $b['SIPA_ID']];
        });
        return array_map(function ($l) {
            return ['campo' => $l['SIPA_CAMPO'], 'valor' => (int) $l['SIPA_VALOR'], 'regra' => $l['SIPA_REGRA'], 'tipo' => $l['SIPA_TIPO_ALIQUOTA']];
        }, $linhas);
    }

    /**
     * Regime de apuração pela matriz de enquadramento.
     *
     * @return RegimeApuracao|null
     */
    public function regimeApuracaoSimples(string $vocabulario, $crt, $tpRegimeIBSCBS, $opSimpNac, $regApIBSCBSSN, string $data)
    {
        $regimes = $this->tabela('REGIME_APURACAO_SIMPLES_NACIONAL');
        $candidatos = [];
        foreach ($this->tabela('ENQUADRAMENTO_REGIME_SIMPLES_NACIONAL') as $linha) {
            if ($linha['ERSN_VOCABULARIO_REGIME'] !== $vocabulario
                || !self::igualOuAmbosNulos($linha['ERSN_CRT'], $crt)
                || !self::igualOuAmbosNulos($linha['ERSN_TPREGIMEIBSCBS'], $tpRegimeIBSCBS)
                || !self::igualOuAmbosNulos($linha['ERSN_OPSIMPNAC'], $opSimpNac)
                || !self::igualOuAmbosNulos($linha['ERSN_REGAPIBSCBSSN'], $regApIBSCBSSN)
                || !self::vigente($linha, 'ERSN', $data)) {
                continue;
            }
            $regime = isset($regimes[$linha['ERSN_RASN_ID']]) ? $regimes[$linha['ERSN_RASN_ID']] : null;
            if ($regime !== null && self::vigente($regime, 'RASN', $data)) {
                $candidatos[] = [$linha['ERSN_INICIO_VIGENCIA'], $regime];
            }
        }
        if (!$candidatos) {
            return null;
        }
        usort($candidatos, function ($a, $b) {
            return strcmp($b[0], $a[0]);
        });
        return RegimeApuracao::fromRow($candidatos[0][1]);
    }

    private static function igualOuAmbosNulos($valorTabela, $valor): bool
    {
        if ($valor === null) {
            return $valorTabela === null;
        }
        return $valorTabela !== null && (int) $valorTabela === (int) $valor;
    }

    /** @return AtividadeSimples|null */
    public function atividadeSimples(string $cAtivSN, string $data)
    {
        foreach ($this->linhasPor('ATIVIDADE_SIMPLES_NACIONAL', 'ATSN_CATIVSN', $cAtivSN) as $linha) {
            if (self::vigente($linha, 'ATSN', $data)) {
                return AtividadeSimples::fromRow($linha);
            }
        }
        return null;
    }

    /**
     * Atividades do Simples vigentes.
     *
     * @return AtividadeSimples[]
     */
    public function atividadesSimples(string $data): array
    {
        $resultado = [];
        foreach ($this->tabela('ATIVIDADE_SIMPLES_NACIONAL') as $linha) {
            if (self::vigente($linha, 'ATSN', $data)) {
                $resultado[] = AtividadeSimples::fromRow($linha);
            }
        }
        return $resultado;
    }

    public function atividadeSimplesAdmiteTpDoc(int $idAtividade, int $tpDoc, string $data): bool
    {
        $tipos = $this->tabela('TIPO_DFE');
        foreach ($this->linhasPor('TIPO_DFE_ATIVIDADE_SIMPLES_NACIONAL', 'TDAS_ATSN_ID', $idAtividade) as $linha) {
            $tipo = isset($tipos[$linha['TDAS_TPDF_ID']]) ? $tipos[$linha['TDAS_TPDF_ID']] : null;
            if ($tipo !== null && (int) $tipo['TPDF_TIPO'] === $tpDoc && self::vigente($linha, 'TDAS', $data)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Parametrização do documento no cálculo do Simples (TIPO_DFE_CALCULO_SIMPLES_NACIONAL).
     *
     * @return array|null ['vocabulario' => string, 'casasAliquota' => int|null, 'maximoItens' => int|null, 'admiteIS' => bool]
     */
    public function tipoDfeCalculoSimples(int $tpDoc, string $data)
    {
        $tipo = $this->tipoDfePorModelo($tpDoc, $data);
        if ($tipo === null) {
            return null;
        }
        foreach ($this->linhasPor('TIPO_DFE_CALCULO_SIMPLES_NACIONAL', 'TDCS_TPDF_ID', $tipo->getId()) as $linha) {
            if (self::vigente($linha, 'TDCS', $data)) {
                return [
                    'tipoDfe' => $tipo,
                    'vocabulario' => $linha['TDCS_VOCABULARIO_REGIME'],
                    'casasAliquota' => $linha['TDCS_CASAS_ALIQUOTA_CALCULO'] === null ? null : (int) $linha['TDCS_CASAS_ALIQUOTA_CALCULO'],
                    'maximoItens' => $linha['TDCS_MAXIMO_ITENS'] === null ? null : (int) $linha['TDCS_MAXIMO_ITENS'],
                    'admiteIS' => (bool) $linha['TDCS_IN_ADMITE_IS'],
                ];
            }
        }
        return null;
    }

    /** Fator (fração) de deslocamento CBS→IBS em compras governamentais do Simples. @return Decimal|null */
    public function fatorTransicaoCompraGovSimples(string $data)
    {
        foreach ($this->tabela('TRANSICAO_ALIQUOTA_COMPRA_GOV_SIMPLES_NACIONAL') as $linha) {
            if (self::vigente($linha, 'TACG', $data)) {
                return Decimal::ofNullable($linha['TACG_FATOR']);
            }
        }
        return null;
    }
}
