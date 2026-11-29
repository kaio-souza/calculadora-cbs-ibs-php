<?php

namespace CalculadoraCbsIbs\Services;

use CalculadoraCbsIbs\Entities\ClassificacaoTributaria;
use CalculadoraCbsIbs\Enums\Tributo;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Repositories\BaseDados;

/**
 * Consultas "dados abertos" da calculadora oficial (DadosAbertosController).
 * Os retornos seguem o formato JSON dos endpoints /calculadora/dados-abertos/*,
 * para facilitar a migração de quem já consome a API.
 */
class DadosAbertosService
{
    /** @var BaseDados */
    private $base;
    /** @var ValidacaoNomenclaturaService */
    private $nomenclatura;

    public function __construct(?BaseDados $base = null)
    {
        $this->base = $base ?: BaseDados::padrao();
        $this->nomenclatura = new ValidacaoNomenclaturaService($this->base);
    }

    // ------------------------------------------------------------------ localidade

    /** GET /ufs */
    public function ufs(): array
    {
        $r = [];
        foreach ($this->base->tabela('UF') as $uf) {
            $r[] = ['sigla' => $uf['UF_SIGLA'], 'nome' => $uf['UF_NOME'], 'codigo' => (int) $uf['UF_CD']];
        }
        return $r;
    }

    /** GET /ufs/municipios?siglaUf= */
    public function municipiosPorUf(string $siglaUf): array
    {
        $codigoUf = $this->base->codigoUf($siglaUf);
        $r = [];
        foreach ($codigoUf === null ? [] : $this->base->linhasPor('MUNICIPIO', 'MUNI_UF_CD', $codigoUf) as $m) {
            $r[] = ['codigo' => (int) $m['MUNI_CD'], 'nome' => $m['MUNI_NOME']];
        }
        return $r;
    }

    // ------------------------------------------------------------------ CST / cClassTrib

    /** GET /situacoes-tributarias/imposto-seletivo (idTributo 1) e afins. */
    public function situacoesTributarias(int $idTributo, string $data): array
    {
        $r = [];
        foreach ($this->base->linhasPor('TRIBUTO_SITUACAO_TRIBUTARIA', 'TRST_TBTO_ID', $idTributo) as $tst) {
            if (!self::vigente($tst['TRST_INICIO_VIGENCIA'], $tst['TRST_FIM_VIGENCIA'], $data)) {
                continue;
            }
            $s = $this->base->tabela('SITUACAO_TRIBUTARIA')[$tst['TRST_SITR_ID']];
            if (!self::vigente($s['SITR_INICIO_VIGENCIA'], $s['SITR_FIM_VIGENCIA'], $data)) {
                continue;
            }
            $r[] = ['id' => (int) $s['SITR_ID'], 'codigo' => $s['SITR_CD'], 'descricao' => $s['SITR_DESCRICAO']];
        }
        return $r;
    }

    /** GET /situacoes-tributarias/cbs-ibs?siglaDfe= : CSTs com suas classificações. */
    public function cstsComClassificacoesCbsIbs(string $data, ?string $siglaDfe = null): array
    {
        $sigla = $siglaDfe === null || trim($siglaDfe) === '' ? null : self::normalizarSigla($siglaDfe);
        return $this->cstsComClassificacoes($data, false, $sigla);
    }

    /** GET /situacoes-tributarias/is?siglaDfe= */
    public function cstsComClassificacoesIs(string $data, ?string $siglaDfe = null): array
    {
        if ($siglaDfe !== null && trim($siglaDfe) !== '' && !in_array(self::normalizarSigla($siglaDfe), ['NFE', 'NFCE'], true)) {
            return [];
        }
        return $this->cstsComClassificacoes($data, true, null);
    }

    private function cstsComClassificacoes(string $data, bool $impostoSeletivo, ?string $sigla): array
    {
        $situacoes = $this->base->tabela('SITUACAO_TRIBUTARIA');
        $linhas = [];
        foreach ($this->base->tabela('CLASSIFICACAO_TRIBUTARIA') as $ct) {
            $s = $situacoes[$ct['CLTR_SITR_ID']];
            $doTributo = false;
            foreach ($this->base->linhasPor('TRIBUTO_SITUACAO_TRIBUTARIA', 'TRST_SITR_ID', $s['SITR_ID']) as $tst) {
                $ehIs = (int) $tst['TRST_TBTO_ID'] === Tributo::IS;
                if ($ehIs === $impostoSeletivo && self::vigente($tst['TRST_INICIO_VIGENCIA'], $tst['TRST_FIM_VIGENCIA'], $data)) {
                    $doTributo = true;
                }
            }
            if (!$doTributo) {
                continue;
            }
            if ($sigla !== null) {
                $vinculado = false;
                foreach ($this->base->linhasPor('TIPO_DFE_CLASSIFICACAO', 'TDCL_CLTR_ID', $ct['CLTR_ID']) as $v) {
                    $tipo = $this->base->tabela('TIPO_DFE')[$v['TDCL_TPDF_ID']];
                    if (self::normalizarSigla($tipo['TPDF_SIGLA']) === $sigla && self::vigente($v['TDCL_INICIO_VIGENCIA'], $v['TDCL_FIM_VIGENCIA'], $data)) {
                        $vinculado = true;
                    }
                }
                if (!$vinculado) {
                    continue;
                }
            }
            $linhas[$s['SITR_CD'] . '|' . $ct['CLTR_CD']] = [$s, $ct];
        }
        ksort($linhas);
        $resultado = [];
        foreach ($linhas as list($s, $ct)) {
            if (!isset($resultado[$s['SITR_CD']])) {
                $resultado[$s['SITR_CD']] = ['id' => (int) $s['SITR_ID'], 'codigo' => $s['SITR_CD'], 'descricao' => $s['SITR_DESCRICAO'], 'classificacoesTributarias' => []];
            }
            $resultado[$s['SITR_CD']]['classificacoesTributarias'][] = ['codigo' => $ct['CLTR_CD'], 'descricao' => $ct['CLTR_DESCRICAO']];
        }
        return array_values($resultado);
    }

    /** GET /classificacoes-tributarias/{idSituacaoTributaria} */
    public function classificacoesPorIdSituacao(int $idSituacao, string $data): array
    {
        $r = [];
        foreach ($this->classificacoesComTratamento($data) as $c) {
            if ($c['ct']->getIdSituacaoTributaria() === $idSituacao) {
                $r[] = $this->saidaClassificacao($c, $data, false);
            }
        }
        return $r;
    }

    /** GET /classificacoes-tributarias/cbs-ibs/{cst} e /imposto-seletivo/{cst} */
    public function classificacoesPorCst(string $cst, int $tributo, string $data): array
    {
        $r = [];
        foreach ($this->classificacoesComTratamento($data) as $c) {
            $s = $this->base->situacaoTributariaPorId($c['ct']->getIdSituacaoTributaria());
            if ($s->getCst() !== $cst || !$this->situacaoDoGrupo($s->getId(), $tributo === Tributo::IS, $data)) {
                continue;
            }
            $r[] = $this->saidaClassificacao($c, $data, false);
        }
        return $r;
    }

    /** GET /classificacoes-tributarias/cbs-ibs (todas, com percentuais de redução) */
    public function classificacoesCbsIbs(string $data): array
    {
        $r = [];
        foreach ($this->classificacoesComTratamento($data, Tributo::CBS) as $c) {
            $r[] = $this->saidaClassificacao($c, $data, true);
        }
        return $r;
    }

    /** GET /classificacoes-tributarias/imposto-seletivo */
    public function classificacoesImpostoSeletivo(string $data): array
    {
        $r = [];
        foreach ($this->classificacoesComTratamento($data, Tributo::IS) as $c) {
            $r[] = $this->saidaClassificacao($c, $data, false);
        }
        return $r;
    }

    /** GET /classificacoes-tributarias/cbs-ibs/class-trib/{cClassTrib} */
    public function classificacaoCbsIbs(string $cClassTrib, string $data): array
    {
        foreach ($this->classificacoesComTratamento($data, Tributo::CBS) as $c) {
            if ($c['ct']->getCodigo() === $cClassTrib) {
                return $this->saidaClassificacao($c, $data, true) + ['tipoReceitaBrutaSimplesNacional' => $c['ct']->getTpRBSN()];
            }
        }
        throw new ValidacaoException("Classificação tributária {$cClassTrib} não encontrada para CBS e IBS em {$data}.", 'REG-005', 'cClassTrib');
    }

    /** GET /classificacoes-tributarias/is/class-trib/{cClassTrib} */
    public function classificacaoImpostoSeletivo(string $cClassTrib, string $data): array
    {
        foreach ($this->classificacoesComTratamento($data, Tributo::IS) as $c) {
            if ($c['ct']->getCodigo() === $cClassTrib) {
                return $this->saidaClassificacao($c, $data, false);
            }
        }
        throw new ValidacaoException("Classificação tributária {$cClassTrib} não encontrada para IS em {$data}.", 'REG-005', 'cClassTrib');
    }

    /**
     * GET /classificacoes-tributarias/cbs-ibs/por-atores: classificações admitidas para
     * o fornecedor/adquirente (ATOR_ID) e/ou documento. Sem vínculo de ator no papel = aplicável a qualquer ator.
     */
    public function classificacoesPorAtores(string $data, ?int $fornecedor = null, ?int $adquirente = null, ?string $siglaDfe = null): array
    {
        $todas = $this->classificacoesCbsIbs($data);
        if ($fornecedor === null && $adquirente === null && $siglaDfe === null) {
            return $todas;
        }
        $sigla = $siglaDfe === null ? null : self::normalizarSigla($siglaDfe);
        $admitidos = [];
        foreach ($this->base->tabela('CLASSIFICACAO_TRIBUTARIA') as $ct) {
            if (!self::vigente($ct['CLTR_INICIO_VIGENCIA'], $ct['CLTR_FIM_VIGENCIA'], $data)) {
                continue;
            }
            if (!$this->admiteAtor((int) $ct['CLTR_ID'], 'Fornecedor', $fornecedor, $data) || !$this->admiteAtor((int) $ct['CLTR_ID'], 'Adquirente', $adquirente, $data)) {
                continue;
            }
            if ($sigla !== null) {
                $ok = false;
                foreach ($this->base->linhasPor('TIPO_DFE_CLASSIFICACAO', 'TDCL_CLTR_ID', $ct['CLTR_ID']) as $v) {
                    $tipo = $this->base->tabela('TIPO_DFE')[$v['TDCL_TPDF_ID']];
                    if (self::normalizarSigla($tipo['TPDF_SIGLA']) === $sigla && self::vigente($v['TDCL_INICIO_VIGENCIA'], $v['TDCL_FIM_VIGENCIA'], $data)) {
                        $ok = true;
                    }
                }
                if (!$ok) {
                    continue;
                }
            }
            $admitidos[$ct['CLTR_CD']] = true;
        }
        return array_values(array_filter($todas, function ($c) use ($admitidos) {
            return isset($admitidos[$c['codigo']]);
        }));
    }

    private function admiteAtor(int $idClassificacao, string $papel, ?int $ator, string $data): bool
    {
        if ($ator === null) {
            return true;
        }
        $temVinculo = false;
        foreach ($this->base->linhasPor('ATOR_CLASSIFICACAO', 'ATCL_CLTR_ID', $idClassificacao) as $ac) {
            if ($ac['ATCL_IN_PAPEL'] !== $papel || !self::vigente($ac['ATCL_INICIO_VIGENCIA'], $ac['ATCL_FIM_VIGENCIA'], $data)) {
                continue;
            }
            $temVinculo = true;
            if ((int) $ac['ATCL_ATOR_ID'] === $ator) {
                return true;
            }
        }
        return !$temVinculo;
    }

    /** GET /classificacoes-tributarias/cbs-ibs/{siglaDfe}/{cClassTrib} */
    public function validadeDfeClassificacao(string $siglaDfe, string $cClassTrib, string $data): array
    {
        $ct = $this->base->classificacaoTributaria($cClassTrib, Tributo::CBS, $data);
        $tratamento = $ct ? $this->base->tratamentoDaClassificacao($ct->getId(), $data) : null;
        if ($ct === null || $tratamento === null) {
            throw new ValidacaoException("Classificação tributária {$cClassTrib} não encontrada para {$siglaDfe} em {$data}.", 'REG-005', 'cClassTrib');
        }
        $s = $this->base->situacaoTributariaPorId($ct->getIdSituacaoTributaria());
        $sigla = self::normalizarSigla($siglaDfe);
        $valido = false;
        foreach ($this->tiposDfe($ct->getId(), $data) as $t) {
            if (self::normalizarSigla($t['sigla']) === $sigla) {
                $valido = true;
            }
        }
        return [
            'siglaDfeInformado' => $siglaDfe,
            'validoParaSiglaDfeInformado' => $valido,
            'nomenclatura' => $ct->getNomenclatura(),
            'exigeGrupoTributacaoRegular' => $tratamento->exigeGrupoDesoneracao(),
            'permiteDiferimento' => $s->exigeGrupoDiferimento(),
            'possibilidadeCreditoPresumido' => $ct->possuiCreditoPresumidoOperacao(),
            'exigeGrupoIbsCbs' => $s->exigeGrupoIbsCbs(),
        ];
    }

    /** GET /nomenclatura/{siglaDfe}/{cClassTrib}: NCM, NBS, MISTO, EXCECAO_* ou SEM. */
    public function nomenclatura(string $siglaDfe, string $cClassTrib, string $data): array
    {
        $ct = $this->base->classificacaoTributaria($cClassTrib, Tributo::CBS, $data);
        if ($ct === null) {
            throw new ValidacaoException("Classificação tributária {$cClassTrib} não encontrada em {$data}.", 'REG-005', 'cClassTrib');
        }
        $sigla = self::normalizarSigla($siglaDfe);
        $resultado = $this->nomenclatura->determinarNomenclatura($sigla, $ct, $data);
        if (in_array($cClassTrib, ValidacaoNomenclaturaService::CLASSIFICACOES_EXCECAO, true) && $resultado !== ValidacaoNomenclaturaService::SEM) {
            $resultado = 'EXCECAO_' . $resultado;
        }
        $sem = $resultado === ValidacaoNomenclaturaService::SEM;
        return [
            'siglaDfe' => $siglaDfe,
            'cClassTrib' => $cClassTrib,
            'data' => $data,
            'nomenclatura' => $resultado,
            'obrigatorio' => !$sem,
            'ncmOpcional' => $sem && in_array($sigla, ['NFE', 'NFCE'], true),
            'nbsOpcional' => $sem && $sigla === 'NFSE',
        ];
    }

    // ------------------------------------------------------------------ NCM / NBS

    /** GET /ncm?ncm=&data= : descrições hierárquicas e incidência de IS. */
    public function ncm(string $ncm, string $data): array
    {
        if (!preg_match('/^\d+$/', $ncm)) {
            throw new ValidacaoException('O campo NCM deve conter somente dígitos.', 'VAL-009', 'ncm');
        }
        if ($this->base->ncm($ncm, $data) === null) {
            throw new ValidacaoException("NCM {$ncm} não encontrada em {$data}.", 'REG-002', 'ncm');
        }
        $adValorem = $this->base->aliquotaAdValoremProduto($ncm, Tributo::IS, $data);
        $adRem = $this->base->aliquotaAdRemProduto($ncm, Tributo::IS, $data);
        return [
            'tributadoPeloImpostoSeletivo' => $adValorem !== null || $adRem !== null,
            'temAliquotaAdValorem' => $adValorem !== null,
            'temAliquotaAdRem' => $adRem !== null,
            'aliquotaAdValorem' => $adValorem ? self::texto($adValorem['valor']) : null,
            'aliquotaAdRem' => $adRem ? self::texto($adRem['valor']) : null,
            'capitulo' => $this->descricao('NCM', $ncm, 2, $data),
            'posicao' => $this->descricao('NCM', $ncm, 4, $data),
            'subposicao' => $this->descricao('NCM', $ncm, 6, $data),
            'item' => $this->descricao('NCM', $ncm, 7, $data),
            'subitem' => $this->descricao('NCM', $ncm, 8, $data),
            'unidade' => $adRem ? $adRem['unidade'] : null,
        ];
    }

    /** GET /ncm/vigentes : NCMs completas (8 dígitos) vigentes. */
    public function ncmsVigentes(string $data): array
    {
        return $this->listarNomenclatura('NCM', 8, $data);
    }

    /** GET /nbs?nbs=&data= */
    public function nbs(string $nbs, string $data): array
    {
        if (!preg_match('/^\d+$/', $nbs)) {
            throw new ValidacaoException('O campo NBS deve conter somente dígitos.', 'VAL-009', 'nbs');
        }
        if ($this->base->nbs($nbs, $data) === null) {
            throw new ValidacaoException("NBS {$nbs} não encontrada em {$data}.", 'REG-003', 'nbs');
        }
        $adValorem = $this->base->aliquotaAdValoremServico($nbs, Tributo::IS, $data);
        return [
            'tributadoPeloImpostoSeletivo' => $adValorem !== null,
            'temAliquotaAdValorem' => $adValorem !== null,
            'aliquotaAdValorem' => $adValorem ? self::texto($adValorem['valor']) : null,
            'capitulo' => $this->descricao('NBS', $nbs, 5, $data),
            'posicao' => $this->descricao('NBS', $nbs, 6, $data),
            'subposicao1' => $this->descricao('NBS', $nbs, 7, $data),
            'subposicao2' => $this->descricao('NBS', $nbs, 8, $data),
            'item' => $this->descricao('NBS', $nbs, 9, $data),
        ];
    }

    /** GET /nbs/lista : NBS completas (9 dígitos) vigentes. */
    public function listarNbs(string $data): array
    {
        return $this->listarNomenclatura('NBS', 9, $data);
    }

    /** GET /nbs-aplicaveis?cClassTrib= */
    public function nbsAplicaveis(string $cClassTrib, string $data): array
    {
        $ct = $this->base->classificacaoTributaria($cClassTrib, Tributo::CBS, $data);
        if ($ct === null) {
            throw new ValidacaoException("Classificação tributária {$cClassTrib} não encontrada em {$data}.", 'REG-005', 'cClassTrib');
        }
        if (strpos((string) $ct->getNomenclatura(), 'NBS') === false) {
            return [];
        }
        $vinculos = $this->base->linhasPor('NBS_APLICAVEL', 'NBSA_CLTR_ID', $ct->getId());
        if (!$vinculos) {
            return $this->listarNbs($data);
        }
        $nbs = $this->base->tabela('NBS');
        $r = [];
        foreach ($vinculos as $n) {
            $codigo = (string) $n['NBSA_NBS_CD'];
            if (strlen($codigo) !== 9 || !isset($nbs[$codigo]) || !self::vigente($n['NBSA_INICIO_VIGENCIA'], $n['NBSA_FIM_VIGENCIA'], $data)
                || !self::vigente($nbs[$codigo]['NBS_INICIO_VIGENCIA'], $nbs[$codigo]['NBS_FIM_VIGENCIA'], $data)) {
                continue;
            }
            foreach ($this->base->linhasPor('EXCECAO_NBS_APLICAVEL', 'ENBS_NBSA_ID', $n['NBSA_ID']) as $e) {
                if (self::vigente($e['ENBS_INICIO_VIGENCIA'], $e['ENBS_FIM_VIGENCIA'], $data)) {
                    continue 2;
                }
            }
            $r[$codigo] = ['codigo' => $codigo, 'descricao' => $nbs[$codigo]['NBS_DESCRICAO']];
        }
        ksort($r);
        return array_values($r);
    }

    /** GET /classificacoes-tributarias/nbs?nbs= : códigos de cClassTrib aplicáveis à NBS. */
    public function classificacoesPorNbs(string $nbs, string $data): array
    {
        if ($this->base->nbs($nbs, $data) === null) {
            throw new ValidacaoException("NBS {$nbs} não encontrada em {$data}.", 'REG-003', 'nbs');
        }
        $classificacoes = $this->base->tabela('CLASSIFICACAO_TRIBUTARIA');
        $r = [];
        foreach ($this->base->linhasPor('NBS_APLICAVEL', 'NBSA_NBS_CD', $nbs) as $n) {
            $ct = $classificacoes[$n['NBSA_CLTR_ID']];
            if (!self::vigente($n['NBSA_INICIO_VIGENCIA'], $n['NBSA_FIM_VIGENCIA'], $data) || !self::vigente($ct['CLTR_INICIO_VIGENCIA'], $ct['CLTR_FIM_VIGENCIA'], $data)) {
                continue;
            }
            foreach ($this->base->linhasPor('EXCECAO_NBS_APLICAVEL', 'ENBS_NBSA_ID', $n['NBSA_ID']) as $e) {
                if (self::vigente($e['ENBS_INICIO_VIGENCIA'], $e['ENBS_FIM_VIGENCIA'], $data)) {
                    continue 2;
                }
            }
            $r[] = $ct['CLTR_CD'];
        }
        foreach ($classificacoes as $ct) {
            if (strpos((string) $ct['CLTR_NOMENCLATURA'], 'NBS') === false || !self::vigente($ct['CLTR_INICIO_VIGENCIA'], $ct['CLTR_FIM_VIGENCIA'], $data)) {
                continue;
            }
            $temVinculo = false;
            foreach ($this->base->linhasPor('NBS_APLICAVEL', 'NBSA_CLTR_ID', $ct['CLTR_ID']) as $n) {
                if (self::vigente($n['NBSA_INICIO_VIGENCIA'], $n['NBSA_FIM_VIGENCIA'], $data)) {
                    $temVinculo = true;
                }
            }
            if (!$temVinculo) {
                $r[] = $ct['CLTR_CD'];
            }
        }
        return $r;
    }

    /** GET /classificacoes-tributarias/ncm-aplicavel e nbs-aplicavel */
    public function codigoAplicavel(string $tipo, string $cClassTrib, string $codigo, string $data): array
    {
        $tamanho = $tipo === 'NCM' ? 8 : 9;
        if (!preg_match('/^\d{' . $tamanho . '}$/', $codigo)) {
            throw new ValidacaoException("O campo {$tipo} deve ter exatamente {$tamanho} dígitos.", 'VAL-009', strtolower($tipo));
        }
        $ct = $this->base->classificacaoTributaria($cClassTrib, Tributo::CBS, $data);
        if ($ct === null) {
            throw new ValidacaoException("Classificação tributária {$cClassTrib} não encontrada em {$data}.", 'REG-005', 'cClassTrib');
        }
        $valido = !$this->base->classificacaoPossuiAnexo($tipo, $ct->getId(), $data) || $this->base->codigoAplicavelAoAnexo($tipo, $codigo, $ct->getId(), $data);
        return ['cClassTrib' => $cClassTrib, strtolower($tipo) => $codigo, 'dataOcorrenciaFatoGerador' => $data, 'valido' => $valido];
    }

    // ------------------------------------------------------------------ fundamentações, alíquotas, parâmetros

    /** GET /fundamentacoes-legais (CBS e IBS) */
    public function fundamentacoesLegais(string $data): array
    {
        $legais = $this->base->tabela('FUNDAMENTACAO_LEGAL');
        $classificacoes = $this->base->tabela('CLASSIFICACAO_TRIBUTARIA');
        $situacoes = $this->base->tabela('SITUACAO_TRIBUTARIA');
        $r = [];
        foreach ($this->base->tabela('FUNDAMENTACAO_CLASSIFICACAO') as $fc) {
            if (!self::vigente($fc['FDCL_INICIO_VIGENCIA'], $fc['FDCL_FIM_VIGENCIA'], $data)) {
                continue;
            }
            $ct = $classificacoes[$fc['FDCL_CLTR_ID']];
            $s = $situacoes[$ct['CLTR_SITR_ID']];
            if ($this->situacaoDoGrupo((int) $s['SITR_ID'], true, $data)) {
                continue;
            }
            $f = $legais[$fc['FDCL_FDLG_ID']];
            $r[] = [
                'codigoClassificacaoTributaria' => $ct['CLTR_CD'],
                'descricaoClassificacaoTributaria' => $ct['CLTR_DESCRICAO'],
                'codigoSituacaoTributaria' => $s['SITR_CD'],
                'descricaoSituacaoTributaria' => $s['SITR_DESCRICAO'],
                'conjuntoTributo' => 'CBS e IBS',
                'texto' => $f['FDLG_TEXTO'],
                'textoCurto' => $f['FDLG_TEXTO_CURTO'],
                'referenciaNormativa' => $f['FDLG_REFERENCIA_NORMATIVA'],
            ];
        }
        usort($r, function ($a, $b) {
            return strcmp($a['codigoClassificacaoTributaria'], $b['codigoClassificacaoTributaria']);
        });
        return $r;
    }

    /** Texto curto da fundamentação legal vigente da classificação (usado na memória de cálculo). @return string|null */
    public function fundamentacaoTextoCurto(int $idClassificacao, string $data)
    {
        foreach ($this->base->linhasPor('FUNDAMENTACAO_CLASSIFICACAO', 'FDCL_CLTR_ID', $idClassificacao) as $fc) {
            if (self::vigente($fc['FDCL_INICIO_VIGENCIA'], $fc['FDCL_FIM_VIGENCIA'], $data)) {
                $legais = $this->base->tabela('FUNDAMENTACAO_LEGAL');
                return isset($legais[$fc['FDCL_FDLG_ID']]) ? $legais[$fc['FDCL_FDLG_ID']]['FDLG_TEXTO_CURTO'] : null;
            }
        }
        return null;
    }

    /**
     * GET /aliquota-uniao | /aliquota-uf?codigoUf= | /aliquota-municipio?codigoMunicipio=
     */
    public function aliquota(int $tributo, string $data, ?int $codigoUf = null, ?int $codigoMunicipio = null): array
    {
        $referencia = $this->base->aliquotaReferencia($tributo, $data);
        if ($referencia === null) {
            throw new ValidacaoException('Alíquota de referência não encontrada em ' . $data . '.', 'CAL-003');
        }
        $aplicavel = $this->base->aliquotaPadrao($tributo, $codigoUf, $codigoMunicipio, $data);
        $propria = $aplicavel !== null && !$aplicavel->equals($referencia) ? $aplicavel : null;
        return ['aliquotaReferencia' => (string) $referencia, 'aliquotaPropria' => $propria === null ? null : (string) $propria, 'formaAplicacao' => null];
    }

    /** GET /redutores-compra-governamental */
    public function redutoresCompraGovernamental(): array
    {
        return $this->vigencias('REDUTOR_COMPRA_GOVERNAMENTAL', 'RCGO');
    }

    /** GET /transferencias-cbs */
    public function transferenciasCbs(): array
    {
        return $this->vigencias('TRANSFERENCIA_CBS_ENTE_GOV', 'TCEG');
    }

    /** GET /transferencias-ibs (valores fixos da calculadora oficial) */
    public function transferenciasIbs(): array
    {
        return [
            ['valor' => '0', 'inicioVigencia' => '2026-01-01', 'fimVigencia' => '2026-12-31'],
            ['valor' => '100', 'inicioVigencia' => '2027-01-01', 'fimVigencia' => null],
        ];
    }

    /** GET /dfe/grupos */
    public function tiposDfeAgrupados(?string $data = null): array
    {
        $data = $data ?: date('Y-m-d');
        $grupos = $this->base->tabela('GRUPO_DFE');
        $r = [];
        foreach ($this->base->tabela('TIPO_DFE') as $t) {
            $g = isset($grupos[$t['TPDF_GRDF_ID']]) ? $grupos[$t['TPDF_GRDF_ID']] : null;
            if ($g === null || !self::vigente($t['TPDF_INICIO_VIGENCIA'], $t['TPDF_FIM_VIGENCIA'], $data) || !self::vigente($g['GRDF_INICIO_VIGENCIA'], $g['GRDF_FIM_VIGENCIA'], $data)) {
                continue;
            }
            $id = (int) $g['GRDF_ID'];
            if (!isset($r[$id])) {
                $r[$id] = ['id' => (string) $id, 'titulo' => $g['GRDF_DESCRICAO'], 'tipos' => []];
            }
            $r[$id]['tipos'][] = [
                'codigo' => self::normalizarSigla($t['TPDF_SIGLA']),
                'titulo' => trim($t['TPDF_DESCRICAO']),
                'modelo' => (string) $t['TPDF_TIPO'],
                'ordem' => count($r[$id]['tipos']) + 1,
                'suportado' => (bool) $t['TPDF_B_POSSUI_TRATAMENTO_CALCULADORA'],
                'permiteNcmZero' => (bool) $t['TPDF_B_PERMITE_NCM_ZERO'],
            ];
        }
        ksort($r);
        $ordem = 1;
        foreach ($r as &$g) {
            $g['ordem'] = $ordem++;
        }
        return array_values($r);
    }

    /** GET /ator/grupos?papel=Fornecedor|Adquirente */
    public function atoresAgrupados(string $data, ?string $papel = null): array
    {
        if ($papel !== null && !in_array(strtoupper($papel), ['FORNECEDOR', 'ADQUIRENTE'], true)) {
            throw new ValidacaoException("Papel inválido: '{$papel}' (Fornecedor ou Adquirente).", 'VAL-009', 'papel');
        }
        $grupos = $this->base->tabela('GRUPO_ATOR');
        $linhas = [];
        foreach ($this->base->tabela('ATOR') as $a) {
            $g = isset($grupos[$a['ATOR_GRAT_ID']]) ? $grupos[$a['ATOR_GRAT_ID']] : null;
            if ($g === null || !self::vigente($a['ATOR_INICIO_VIGENCIA'], $a['ATOR_FIM_VIGENCIA'], $data) || !self::vigente($g['GRAT_INICIO_VIGENCIA'], $g['GRAT_FIM_VIGENCIA'], $data)) {
                continue;
            }
            if ($papel !== null) {
                $ok = false;
                foreach ($this->base->linhasPor('ATOR_CLASSIFICACAO', 'ATCL_ATOR_ID', $a['ATOR_ID']) as $ac) {
                    if (strcasecmp($ac['ATCL_IN_PAPEL'], $papel) === 0 && self::vigente($ac['ATCL_INICIO_VIGENCIA'], $ac['ATCL_FIM_VIGENCIA'], $data)) {
                        $ok = true;
                    }
                }
                if (!$ok) {
                    continue;
                }
            }
            $linhas[] = [$g, $a];
        }
        usort($linhas, function ($x, $y) {
            return [(int) $x[0]['GRAT_ORDEM'], (int) $x[1]['ATOR_ORDEM']] <=> [(int) $y[0]['GRAT_ORDEM'], (int) $y[1]['ATOR_ORDEM']];
        });
        $r = [];
        foreach ($linhas as list($g, $a)) {
            $id = (int) $g['GRAT_ID'];
            if (!isset($r[$id])) {
                $r[$id] = ['id' => $id, 'descricao' => $g['GRAT_DESCRICAO'], 'ordem' => (int) $g['GRAT_ORDEM'], 'atores' => []];
            }
            $r[$id]['atores'][] = ['id' => (int) $a['ATOR_ID'], 'descricao' => $a['ATOR_DESCRICAO'], 'ordem' => (int) $a['ATOR_ORDEM']];
        }
        return array_values($r);
    }

    // ------------------------------------------------------------------ auxiliares

    /**
     * Classificações vigentes com tratamento vigente.
     *
     * @return array[] [['ct' => ClassificacaoTributaria, 'tratamento' => TratamentoTributario]]
     */
    private function classificacoesComTratamento(string $data, ?int $tributo = null): array
    {
        $r = [];
        foreach ($this->base->tabela('CLASSIFICACAO_TRIBUTARIA') as $linha) {
            if (!self::vigente($linha['CLTR_INICIO_VIGENCIA'], $linha['CLTR_FIM_VIGENCIA'], $data)) {
                continue;
            }
            $s = $this->base->situacaoTributariaPorId((int) $linha['CLTR_SITR_ID']);
            if ($s === null || !$s->getVigencia()->vigenteEm($data)) {
                continue;
            }
            if ($tributo !== null && !$this->situacaoDoGrupo($s->getId(), $tributo === Tributo::IS, $data, $tributo === Tributo::CBS ? Tributo::CBS : null)) {
                continue;
            }
            $t = $this->base->tratamentoDaClassificacao((int) $linha['CLTR_ID'], $data);
            if ($t === null || !$t->getVigencia()->vigenteEm($data)) {
                continue;
            }
            $r[$linha['CLTR_CD'] . '|' . $linha['CLTR_ID']] = ['ct' => ClassificacaoTributaria::fromRow($linha), 'tratamento' => $t, 'situacao' => $s];
        }
        ksort($r);
        return array_values($r);
    }

    private function situacaoDoGrupo(int $idSituacao, bool $impostoSeletivo, string $data, ?int $tributoExato = null): bool
    {
        foreach ($this->base->linhasPor('TRIBUTO_SITUACAO_TRIBUTARIA', 'TRST_SITR_ID', $idSituacao) as $tst) {
            $id = (int) $tst['TRST_TBTO_ID'];
            $ok = $tributoExato !== null ? $id === $tributoExato : (($id === Tributo::IS) === $impostoSeletivo);
            if ($ok && self::vigente($tst['TRST_INICIO_VIGENCIA'], $tst['TRST_FIM_VIGENCIA'], $data)) {
                return true;
            }
        }
        return false;
    }

    private function saidaClassificacao(array $c, string $data, bool $completo): array
    {
        /** @var ClassificacaoTributaria $ct */
        $ct = $c['ct'];
        $linha = $this->base->tabela('CLASSIFICACAO_TRIBUTARIA')[$ct->getId()];
        $saida = [
            'codigo' => $ct->getCodigo(),
            'descricao' => $ct->getDescricao(),
            'tipoAliquota' => $ct->getTipoAliquota(),
            'nomenclatura' => $ct->getNomenclatura(),
            'descricaoTratamentoTributario' => $c['tratamento']->getDescricao(),
            'incompativelComSuspensao' => $c['tratamento']->isIncompativelComSuspensao(),
            'exigeGrupoDesoneracao' => $c['tratamento']->exigeGrupoDesoneracao(),
            'possuiPercentualReducao' => $c['situacao']->exigeGrupoReducao(),
        ];
        if ($completo) {
            $reducao = function ($tributo) use ($ct, $data) {
                $v = $this->base->percentualReducao($ct->getId(), $tributo, $data);
                return $v === null ? null : (string) $v;
            };
            $saida += [
                'indicaApropriacaoCreditoAdquirenteCbs' => (bool) $linha['CLTR_IN_APROPRIACAO_CREDITOS_ADQUIRENTES_CBS'],
                'indicaApropriacaoCreditoAdquirenteIbs' => (bool) $linha['CLTR_IN_APROPRIACAO_CREDITOS_ADQUIRENTES_IBS'],
                'indicaCreditoPresumidoFornecedor' => (bool) $linha['CLTR_IN_CREDITO_PRESUMIDO_FORNECEDOR'],
                'indicaCreditoPresumidoAdquirente' => (bool) $linha['CLTR_IN_CREDITO_PRESUMIDO_ADQUIRENTE'],
                'creditoOperacaoAntecedente' => $linha['CLTR_CREDITO_OPERACAO_ANTECEDENTE'],
                'percentualReducaoCbs' => $reducao(Tributo::CBS),
                'percentualReducaoIbsUf' => $reducao(Tributo::IBS_UF),
                'percentualReducaoIbsMun' => $reducao(Tributo::IBS_MUN),
            ];
        }
        $saida['tiposDfeClassificacao'] = $this->tiposDfe($ct->getId(), $data);
        $saida['dataAtualizacao'] = $linha['CLTR_DATA_ATUALIZACAO'] === null ? null : substr($linha['CLTR_DATA_ATUALIZACAO'], 0, 10);
        return $saida;
    }

    private function tiposDfe(int $idClassificacao, string $data): array
    {
        $r = [];
        foreach ($this->base->linhasPor('TIPO_DFE_CLASSIFICACAO', 'TDCL_CLTR_ID', $idClassificacao) as $v) {
            if (!self::vigente($v['TDCL_INICIO_VIGENCIA'], $v['TDCL_FIM_VIGENCIA'], $data)) {
                continue;
            }
            $t = $this->base->tabela('TIPO_DFE')[$v['TDCL_TPDF_ID']];
            $r[] = ['tipo' => (int) $t['TPDF_TIPO'], 'sigla' => $t['TPDF_SIGLA'], 'descricao' => trim($t['TPDF_DESCRICAO'])];
        }
        return $r;
    }

    /** @return string|null */
    private function descricao(string $tabela, string $codigo, int $limite, string $data)
    {
        if (strlen($codigo) < $limite) {
            return null;
        }
        $linhas = $this->base->tabela($tabela);
        $parte = substr($codigo, 0, $limite);
        if (!isset($linhas[$parte]) || !self::vigente($linhas[$parte][$tabela . '_INICIO_VIGENCIA'], $linhas[$parte][$tabela . '_FIM_VIGENCIA'], $data)) {
            return null;
        }
        return ltrim(rtrim($linhas[$parte][$tabela . '_DESCRICAO'], ' '), ' -');
    }

    private function listarNomenclatura(string $tabela, int $tamanho, string $data): array
    {
        $r = [];
        foreach ($this->base->tabela($tabela) as $codigo => $linha) {
            $codigo = (string) $codigo;
            if (strlen($codigo) === $tamanho && self::vigente($linha[$tabela . '_INICIO_VIGENCIA'], $linha[$tabela . '_FIM_VIGENCIA'], $data)) {
                $r[$codigo] = ['codigo' => $codigo, 'descricao' => $linha[$tabela . '_DESCRICAO']];
            }
        }
        ksort($r, SORT_STRING);
        return array_values($r);
    }

    private function vigencias(string $tabela, string $prefixo): array
    {
        $r = [];
        foreach ($this->base->tabela($tabela) as $l) {
            $r[] = ['valor' => (string) $l[$prefixo . '_VALOR'], 'inicioVigencia' => $l[$prefixo . '_INICIO_VIGENCIA'], 'fimVigencia' => $l[$prefixo . '_FIM_VIGENCIA']];
        }
        usort($r, function ($a, $b) {
            return strcmp($a['inicioVigencia'], $b['inicioVigencia']);
        });
        return $r;
    }

    private static function texto(?Decimal $v)
    {
        return $v === null ? null : (string) $v;
    }

    private static function vigente($inicio, $fim, string $data): bool
    {
        return substr((string) $inicio, 0, 10) <= $data && ($fim === null || $fim === '' || substr((string) $fim, 0, 10) >= $data);
    }

    const SIGLAS_DFE = ['NFEABI', 'NFE', 'NFCE', 'CTE', 'CTEOS', 'CTESIMPLIFICADO', 'BPE', 'BPETA', 'BPETM', 'NF3E', 'NFSE', 'NFSEVIA', 'NFCOM', 'DERE', 'DIR', 'DUIMP', 'NFAG', 'NFGAS'];

    /** Normaliza e valida a sigla do DF-e ("nf-e " => "NFE"). */
    private static function normalizarSigla(string $sigla): string
    {
        $normalizada = strtoupper(preg_replace('/[\s\-_]/', '', $sigla));
        if (!in_array($normalizada, self::SIGLAS_DFE, true)) {
            throw new ValidacaoException("Sigla de DF-e não encontrada: '{$sigla}'.", 'REG-024', 'siglaDfe');
        }
        return $normalizada;
    }
}
